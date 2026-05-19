document.addEventListener('DOMContentLoaded', () => {
    const textEncoder = new TextEncoder();

    const arrayBufferToBase64 = (buffer) => {
        const bytes = new Uint8Array(buffer);
        let binary = '';

        for (let index = 0; index < bytes.length; index += 0x8000) {
            binary += String.fromCharCode(...bytes.subarray(index, index + 0x8000));
        }

        return window.btoa(binary);
    };

    const deriveWrappingKey = async (password, salt, iterations) => {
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
                salt,
                iterations,
                hash: 'SHA-256',
            },
            keyMaterial,
            {
                name: 'AES-GCM',
                length: 256,
            },
            false,
            ['encrypt']
        );
    };

    const buildChatKeyBundle = async (password) => {
        const iterations = 250000;
        const salt = window.crypto.getRandomValues(new Uint8Array(16));
        const iv = window.crypto.getRandomValues(new Uint8Array(12));
        const keyPair = await window.crypto.subtle.generateKey(
            {
                name: 'RSA-OAEP',
                modulusLength: 2048,
                publicExponent: new Uint8Array([1, 0, 1]),
                hash: 'SHA-256',
            },
            true,
            ['encrypt', 'decrypt']
        );

        const exportedPublicKey = await window.crypto.subtle.exportKey('spki', keyPair.publicKey);
        const exportedPrivateKey = await window.crypto.subtle.exportKey('pkcs8', keyPair.privateKey);
        const wrappingKey = await deriveWrappingKey(password, salt, iterations);
        const encryptedPrivateKey = await window.crypto.subtle.encrypt(
            {
                name: 'AES-GCM',
                iv,
            },
            wrappingKey,
            exportedPrivateKey
        );

        return {
            publicKey: arrayBufferToBase64(exportedPublicKey),
            privateKey: arrayBufferToBase64(encryptedPrivateKey),
            salt: arrayBufferToBase64(salt),
            iv: arrayBufferToBase64(iv),
            iterations,
        };
    };

    window.TalentFrameCrypto = {
        buildChatKeyBundle,
    };

    document.querySelectorAll('.needs-validation').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }

            form.classList.add('was-validated');
        });
    });

    document.querySelectorAll('[data-image-preview]').forEach((input) => {
        input.addEventListener('change', (event) => {
            const targetSelector = event.currentTarget.getAttribute('data-image-preview');
            const target = document.querySelector(targetSelector);
            const file = event.currentTarget.files?.[0];

            if (!target || !file) {
                return;
            }

            const reader = new FileReader();
            reader.onload = (loadEvent) => {
                const imageSrc = String(loadEvent.target?.result || '');
                if (!imageSrc) {
                    return;
                }

                if (target.tagName === 'IMG') {
                    target.src = imageSrc;
                    return;
                }

                target.innerHTML = `<img src="${imageSrc}" alt="Preview">`;
            };
            reader.readAsDataURL(file);
        });
    });

    document.querySelectorAll('[data-chat-registration="true"]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            if (form.dataset.cryptoReady === 'true' || !form.checkValidity()) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();

            const passwordInput = form.querySelector('input[name="password"]');
            const feedback = form.querySelector('[data-crypto-feedback]');
            const submitButton = form.querySelector('button[type="submit"]');
            const password = passwordInput?.value || '';

            if (!password) {
                return;
            }

            if (feedback) {
                feedback.textContent = 'Creating your end-to-end secure chat keys...';
            }

            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'Securing Account...';
            }

            try {
                const keyBundle = await buildChatKeyBundle(password);

                form.querySelector('input[name="chat_public_key"]').value = keyBundle.publicKey;
                form.querySelector('input[name="chat_private_key"]').value = keyBundle.privateKey;
                form.querySelector('input[name="chat_salt"]').value = keyBundle.salt;
                form.querySelector('input[name="chat_iv"]').value = keyBundle.iv;
                form.querySelector('input[name="chat_iterations"]').value = String(keyBundle.iterations);

                window.sessionStorage.setItem('talentframe_chat_passphrase', password);
                form.dataset.cryptoReady = 'true';
                form.submit();
            } catch (error) {
                console.error('Failed to prepare secure chat keys.', error);
                if (feedback) {
                    feedback.textContent = 'Unable to create secure chat keys in this browser. Please try again.';
                }
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.textContent = submitButton.dataset.defaultLabel || 'Create Account';
                }
            }
        });

        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton && !submitButton.dataset.defaultLabel) {
            submitButton.dataset.defaultLabel = submitButton.textContent;
        }
    });

    document.querySelectorAll('[data-chat-login="true"]').forEach((form) => {
        form.addEventListener('submit', () => {
            const passwordInput = form.querySelector('input[name="password"]');
            if (passwordInput?.value) {
                window.sessionStorage.setItem('talentframe_chat_passphrase', passwordInput.value);
            }
        });
    });
});
