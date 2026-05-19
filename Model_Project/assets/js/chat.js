(function () {
    const textEncoder = new TextEncoder();
    const textDecoder = new TextDecoder();

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value;
        return div.innerHTML;
    }

    function arrayBufferToBase64(buffer) {
        const bytes = new Uint8Array(buffer);
        let binary = '';

        for (let index = 0; index < bytes.length; index += 0x8000) {
            binary += String.fromCharCode(...bytes.subarray(index, index + 0x8000));
        }

        return window.btoa(binary);
    }

    function base64ToArrayBuffer(value) {
        const binary = window.atob(value);
        const bytes = new Uint8Array(binary.length);

        for (let index = 0; index < binary.length; index += 1) {
            bytes[index] = binary.charCodeAt(index);
        }

        return bytes.buffer;
    }

    async function deriveUnlockKey(password, saltBuffer, iterations) {
        const keyMaterial = await window.crypto.subtle.importKey(
            'raw',
            textEncoder.encode(password),
            'PBKDF2',
            false,
            ['deriveKey']
        );

        return window.crypto.subtle.deriveKey(
            {
                name: 'PBKDF2',
                salt: new Uint8Array(saltBuffer),
                iterations,
                hash: 'SHA-256',
            },
            keyMaterial,
            {
                name: 'AES-GCM',
                length: 256,
            },
            false,
            ['decrypt']
        );
    }

    class SecureChat {
        constructor(root) {
            this.root = root;
            this.fetchUrl = root.dataset.fetchUrl;
            this.sendUrl = root.dataset.sendUrl;
            this.keysUrl = root.dataset.keysUrl;
            this.provisionUrl = root.dataset.provisionUrl;
            this.peerId = root.dataset.peerId;
            this.csrfToken = root.dataset.csrfToken;
            this.messagesEl = document.getElementById('chatMessages');
            this.form = document.getElementById('chatForm');
            this.textarea = document.getElementById('chatMessage');
            this.pollHandle = null;
            this.isSending = false;
            this.privateKey = null;
            this.myPublicKey = null;
            this.peerPublicKey = null;
        }

        async init() {
            if (!this.messagesEl || !this.form || !this.textarea || !this.peerId || !this.keysUrl || !this.provisionUrl) {
                return;
            }

            this.setComposerEnabled(false);
            const unlocked = await this.unlockKeys();

            if (!unlocked) {
                return;
            }

            this.setComposerEnabled(true);
            await this.fetchMessages();

            this.pollHandle = window.setInterval(() => this.fetchMessages(), 4000);
            this.form.addEventListener('submit', (event) => this.handleSubmit(event));

            window.addEventListener('beforeunload', () => {
                if (this.pollHandle) {
                    window.clearInterval(this.pollHandle);
                }
            });
        }

        setComposerEnabled(enabled) {
            this.textarea.disabled = !enabled;
            const button = this.form.querySelector('button[type="submit"]');
            if (button) {
                button.disabled = !enabled;
            }
        }

        renderLocked(message) {
            this.messagesEl.innerHTML = `
                <div class="chat-empty-message">
                    <div>
                        <div class="mb-2">${escapeHtml(message)}</div>
                        <button type="button" class="btn btn-gold btn-sm" id="unlockSecureChat">Unlock Secure Chat</button>
                    </div>
                </div>
            `;

            const unlockButton = document.getElementById('unlockSecureChat');
            if (unlockButton) {
                unlockButton.addEventListener('click', async () => {
                    await this.unlockKeys(true);
                });
            }
        }

        async unlockKeys(forcePrompt = false) {
            try {
                const response = await fetch(`${this.keysUrl}?peer_id=${encodeURIComponent(this.peerId)}`, {
                    credentials: 'same-origin',
                });
                const data = await response.json();

                if (!data.success) {
                    this.renderLocked(data.message || 'Secure chat is unavailable right now.');
                    return false;
                }

                if (data.needs_provisioning) {
                    const provisioned = await this.provisionKeys(forcePrompt);
                    if (!provisioned) {
                        return false;
                    }

                    return this.unlockKeys(true);
                }

                if (data.peer_ready === false) {
                    this.renderLocked(data.message || 'The other participant needs to unlock secure chat first.');
                    return false;
                }

                let passphrase = forcePrompt ? '' : window.sessionStorage.getItem('talentframe_chat_passphrase');
                if (!passphrase) {
                    passphrase = window.prompt('Enter your login password to unlock end-to-end encrypted chat:') || '';
                }

                if (!passphrase) {
                    this.renderLocked('Unlock required to open this private conversation.');
                    return false;
                }

                await this.importKeys(data, passphrase);
                window.sessionStorage.setItem('talentframe_chat_passphrase', passphrase);
                return true;
            } catch (error) {
                console.error('Failed to unlock secure chat.', error);
                this.renderLocked('Unable to unlock this conversation right now.');
                return false;
            }
        }

        async provisionKeys(forcePrompt = false) {
            let passphrase = forcePrompt ? '' : window.sessionStorage.getItem('talentframe_chat_passphrase');
            if (!passphrase) {
                passphrase = window.prompt('Enter your login password to prepare private chat for this account:') || '';
            }

            if (!passphrase) {
                this.renderLocked('Unlock required to prepare private messaging for your account.');
                return false;
            }

            if (!window.TalentFrameCrypto?.buildChatKeyBundle) {
                this.renderLocked('Secure chat tools are unavailable in this browser.');
                return false;
            }

            try {
                const keyBundle = await window.TalentFrameCrypto.buildChatKeyBundle(passphrase);
                const formData = new FormData();
                formData.append('chat_public_key', keyBundle.publicKey);
                formData.append('chat_private_key', keyBundle.privateKey);
                formData.append('chat_salt', keyBundle.salt);
                formData.append('chat_iv', keyBundle.iv);
                formData.append('chat_iterations', String(keyBundle.iterations));
                formData.append('csrf_token', this.csrfToken);

                const response = await fetch(this.provisionUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData,
                });
                const data = await response.json();

                if (!data.success) {
                    this.renderLocked(data.message || 'Unable to prepare secure chat keys right now.');
                    return false;
                }

                window.sessionStorage.setItem('talentframe_chat_passphrase', passphrase);
                return true;
            } catch (error) {
                console.error('Failed to provision secure chat keys.', error);
                this.renderLocked('Unable to prepare secure chat keys right now.');
                return false;
            }
        }

        async importKeys(bundle, passphrase) {
            try {
                const saltBuffer = base64ToArrayBuffer(bundle.current_user.key_salt);
                const ivBuffer = base64ToArrayBuffer(bundle.current_user.key_iv);
                const encryptedPrivateKey = base64ToArrayBuffer(bundle.current_user.encrypted_private_key);
                const unlockKey = await deriveUnlockKey(passphrase, saltBuffer, bundle.current_user.key_iterations);
                const decryptedPrivateKey = await window.crypto.subtle.decrypt(
                    {
                        name: 'AES-GCM',
                        iv: new Uint8Array(ivBuffer),
                    },
                    unlockKey,
                    encryptedPrivateKey
                );

                this.privateKey = await window.crypto.subtle.importKey(
                    'pkcs8',
                    decryptedPrivateKey,
                    {
                        name: 'RSA-OAEP',
                        hash: 'SHA-256',
                    },
                    false,
                    ['decrypt']
                );

                this.myPublicKey = await window.crypto.subtle.importKey(
                    'spki',
                    base64ToArrayBuffer(bundle.current_user.public_key),
                    {
                        name: 'RSA-OAEP',
                        hash: 'SHA-256',
                    },
                    false,
                    ['encrypt']
                );

                this.peerPublicKey = await window.crypto.subtle.importKey(
                    'spki',
                    base64ToArrayBuffer(bundle.peer.public_key),
                    {
                        name: 'RSA-OAEP',
                        hash: 'SHA-256',
                    },
                    false,
                    ['encrypt']
                );
            } catch (error) {
                window.sessionStorage.removeItem('talentframe_chat_passphrase');
                throw error;
            }
        }

        async fetchMessages() {
            if (!this.privateKey) {
                return;
            }

            try {
                const response = await fetch(`${this.fetchUrl}?peer_id=${encodeURIComponent(this.peerId)}`, {
                    credentials: 'same-origin',
                });
                const data = await response.json();

                if (!data.success) {
                    return;
                }

                const decryptedMessages = await Promise.all((data.messages || []).map(async (message) => ({
                    direction: message.direction,
                    body: await this.decryptMessage(message),
                    sent_at: message.sent_at,
                })));

                this.renderMessages(decryptedMessages);
            } catch (error) {
                console.error('Failed to fetch chat messages.', error);
            }
        }

        async decryptMessage(message) {
            if (!message.encrypted_key || !message.encrypted_message || !message.iv) {
                return '[Message unavailable after privacy upgrade]';
            }

            try {
                const rawAesKey = await window.crypto.subtle.decrypt(
                    {
                        name: 'RSA-OAEP',
                    },
                    this.privateKey,
                    base64ToArrayBuffer(message.encrypted_key)
                );

                const aesKey = await window.crypto.subtle.importKey(
                    'raw',
                    rawAesKey,
                    {
                        name: 'AES-GCM',
                    },
                    false,
                    ['decrypt']
                );

                const plaintextBuffer = await window.crypto.subtle.decrypt(
                    {
                        name: 'AES-GCM',
                        iv: new Uint8Array(base64ToArrayBuffer(message.iv)),
                    },
                    aesKey,
                    base64ToArrayBuffer(message.encrypted_message)
                );

                return textDecoder.decode(plaintextBuffer);
            } catch (error) {
                console.error('Unable to decrypt chat message.', error);
                return '[Unable to decrypt message]';
            }
        }

        renderMessages(messages) {
            if (!messages.length) {
                this.messagesEl.innerHTML = '<div class="chat-empty-message">No messages yet. Start the conversation securely.</div>';
                return;
            }

            this.messagesEl.innerHTML = messages.map((message) => `
                <div class="chat-bubble ${message.direction}">
                    <div class="chat-bubble-content">${escapeHtml(message.body)}</div>
                    <div class="chat-timestamp">${escapeHtml(message.sent_at)}</div>
                </div>
            `).join('');

            this.messagesEl.scrollTop = this.messagesEl.scrollHeight;
        }

        async handleSubmit(event) {
            event.preventDefault();

            if (this.isSending || !this.privateKey || !this.myPublicKey || !this.peerPublicKey) {
                return;
            }

            const message = this.textarea.value.trim();
            if (!message) {
                return;
            }

            this.isSending = true;

            try {
                const aesKey = await window.crypto.subtle.generateKey(
                    {
                        name: 'AES-GCM',
                        length: 256,
                    },
                    true,
                    ['encrypt', 'decrypt']
                );

                const iv = window.crypto.getRandomValues(new Uint8Array(12));
                const encryptedMessage = await window.crypto.subtle.encrypt(
                    {
                        name: 'AES-GCM',
                        iv,
                    },
                    aesKey,
                    textEncoder.encode(message)
                );
                const rawAesKey = await window.crypto.subtle.exportKey('raw', aesKey);
                const senderEncryptedKey = await window.crypto.subtle.encrypt({ name: 'RSA-OAEP' }, this.myPublicKey, rawAesKey);
                const receiverEncryptedKey = await window.crypto.subtle.encrypt({ name: 'RSA-OAEP' }, this.peerPublicKey, rawAesKey);

                const formData = new FormData();
                formData.append('peer_id', this.peerId);
                formData.append('encrypted_message', arrayBufferToBase64(encryptedMessage));
                formData.append('iv', arrayBufferToBase64(iv));
                formData.append('sender_encrypted_key', arrayBufferToBase64(senderEncryptedKey));
                formData.append('receiver_encrypted_key', arrayBufferToBase64(receiverEncryptedKey));
                formData.append('csrf_token', this.csrfToken);

                const response = await fetch(this.sendUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData,
                });

                const data = await response.json();

                if (!data.success) {
                    window.alert(data.message || 'Unable to send message right now.');
                    return;
                }

                this.textarea.value = '';
                await this.fetchMessages();
            } catch (error) {
                console.error('Failed to send chat message.', error);
                window.alert('Unable to send message right now.');
            } finally {
                this.isSending = false;
            }
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const chatRoot = document.getElementById('chatApp');
        if (chatRoot) {
            const chat = new SecureChat(chatRoot);
            chat.init();
        }
    });
}());
