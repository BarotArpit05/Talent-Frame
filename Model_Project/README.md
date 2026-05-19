# TalentFrame

Premium freelance model and agency platform built with PHP, MySQL, Bootstrap, HTML, CSS, and JavaScript for XAMPP.

## Features

- Model registration and login
- Agency registration and login
- Separate secure admin login
- Model profile creation and editing
- Portfolio image uploads with secure file handling
- Previous work CRUD for models
- Agency model directory with search and filters
- Full model profile pages for agencies
- End-to-end encrypted internal chat that admin cannot read
- Admin management for models, agencies, portfolio images, chat records, and homepage settings
- Password hashing, prepared statements, PHP sessions, CSRF checks, and role-based access control

## Default Admin Login

- Email: `admin@talentframe.test`
- Password: `Admin@123`

## XAMPP Setup

1. Copy the project folder into `xampp/htdocs/`.
2. Start Apache and MySQL from the XAMPP control panel.
3. Open `phpMyAdmin`.
4. Import `database/model_management.sql`.
5. Confirm `config/config.php` database credentials match your XAMPP MySQL setup.
6. Visit `http://localhost/<your-folder-name>/`.
7. If you already had an older database import, run the updated SQL or update the live schema so `user_keys`, `sender_encrypted_key`, and `receiver_encrypted_key` exist.

## Folder Structure

```text
Model_Project/
├── admin/
│   ├── agencies.php
│   ├── dashboard.php
│   ├── login.php
│   ├── messages.php
│   ├── models.php
│   ├── portfolios.php
│   └── settings.php
├── agency/
│   ├── chat.php
│   ├── dashboard.php
│   ├── model_view.php
│   └── models.php
├── ajax/
│   ├── fetch_messages.php
│   └── send_message.php
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── img/
│   └── js/
│       ├── app.js
│       └── chat.js
├── config/
│   ├── config.php
│   └── database.php
├── database/
│   └── model_management.sql
├── includes/
│   ├── auth.php
│   ├── footer.php
│   ├── functions.php
│   └── header.php
├── model/
│   ├── chat.php
│   ├── dashboard.php
│   ├── portfolio.php
│   ├── previous_work.php
│   └── profile.php
├── uploads/
│   ├── .htaccess
│   ├── index.html
│   ├── portfolio/
│   └── profiles/
├── index.php
├── login.php
├── logout.php
├── register_agency.php
├── register_model.php
└── README.md
```

## Security Notes

- Passwords are stored with `password_hash()`
- All SQL operations use prepared statements
- Chat messages are encrypted in the browser before database storage
- Uploads accept only JPG, PNG, and WEBP under 5 MB
- User roles are enforced on every protected page
- Session cookies are configured with `HttpOnly` and `SameSite=Lax`
- Existing accounts created before the privacy upgrade will generate their chat keys the first time they open chat after logging in.

## Notes

- The UI uses Bootstrap and Google Fonts via CDN.
- Admin can moderate conversation records, but message bodies remain unreadable to admin.
- For production use, change database credentials and admin credentials, then rotate the seeded demo values after import.
