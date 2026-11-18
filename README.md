# Acropolis Student Registration Portal

A Core PHP, MySQL (PDO), HTML5, CSS3, Vanilla JavaScript, and Bootstrap 5 web application built for **Acropolis Institute of Technology and Research, Indore, Madhya Pradesh, India** and designed to run locally on **XAMPP**.
LIVE DEMO - https://acropolis-registration.rf.gd?utm_source=chatgpt.com
---

## 1. Project Folder Structure

```text
acropolis-portal/
├── index.php                     # Public landing page with Acropolis campus hero
├── register.php                  # Multi-section student registration & MySQL insert
├── forgot-password.php           # Student identity verification & password reset
├── README.md                     # Setup, configuration, and testing guide
├── config/
│   ├── config.php                # App constants, BASE_URL auto-detection, CSRF, sessions, guards
│   └── database.php              # MySQL PDO connection handler
├── includes/
│   ├── header.php                # Reusable HTML head, fonts, Bootstrap 5, custom CSS
│   ├── navbar.php                # Reusable 3-zone responsive navigation bar
│   └── footer.php                # Reusable institutional footer & JS includes
├── auth/
│   ├── student-login.php         # Student authentication (Email/Username, Show/Hide, Remember Me)
│   ├── admin-login.php           # Separate administrator authentication
│   └── logout.php                # Secure session teardown & remember-me revocation
├── student/
│   ├── dashboard.php             # Personalized student overview, profile & registration status
│   ├── edit-profile.php          # Student self-service personal & academic profile editor
│   └── change-password.php       # Current password verification & password update
├── admin/
│   ├── dashboard.php             # Live MySQL stats, course breakdown, recent registrations, search/filter
│   ├── view-student.php          # Full student details & registration status update
│   ├── edit-student.php          # Admin full record editor
│   └── delete-student.php        # POST-only CSRF-protected record deletion
├── assets/
│   ├── css/style.css             # Institutional Navy, White, Gold & Crimson design system
│   ├── js/main.js                # Client-side validation, course/branch sync, password strength, modal
│   └── images/
│       └── acropolis-campus.jpg  # Acropolis Institute campus photograph
└── sql/
    └── acropolis_registration.sql # Database, tables, constraints, and default admin account
```

---

## 2. Database Configuration

Default XAMPP MySQL settings are pre-configured in `config/config.php`:

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'acropolis_registration');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
```

If your local MySQL server uses a non-empty `root` password or a custom port (e.g., `3307`), update `DB_PASS` or `DB_PORT` inside `config/config.php`.

`BASE_URL` is auto-detected from `$_SERVER['DOCUMENT_ROOT']`, so all links and assets work automatically whether you place the folder at `htdocs/acropolis-portal/` or inside a custom virtual host.

---

## 3. XAMPP Installation & Execution Instructions

1. **Install XAMPP** (PHP 8.0+ recommended) and launch the **XAMPP Control Panel**.
2. **Start Services**: Click **Start** next to **Apache** and **MySQL**.
3. **Copy Project Files**:
   - Copy the entire `acropolis-portal` folder into your XAMPP web root:
     - Windows: `C:\xampp\htdocs\acropolis-portal`
     - macOS: `/Applications/XAMPP/htdocs/acropolis-portal`
     - Linux (LAMPP): `/opt/lampp/htdocs/acropolis-portal`
4. **Import the MySQL Database**:
   - Open your browser and visit `http://localhost/phpmyadmin`.
   - Click the **Import** tab at the top.
   - Click **Choose File** and select `acropolis-portal/sql/acropolis_registration.sql`.
   - Click **Import** (or **Go**) at the bottom.
   - Confirm that database `acropolis_registration` now exists with tables `students`, `admins`, and `password_resets`.
5. **Launch the Application**:
   - Open `http://localhost/acropolis-portal/` in your browser.

---

## 4. Default Administrator Account

The SQL import seeds one default administrator account in the `admins` table:

- **Admin Login URL**: `http://localhost/acropolis-portal/auth/admin-login.php`
- **Username**: `admin`
- **Email**: `admin@acropolis.in`
- **Password**: `Acropolis@2026`

> Security note: Change this default password or insert a new administrator using PHP's `password_hash('YourNewPassword', PASSWORD_DEFAULT)` before any public deployment.

---

## 5. End-to-End Testing Checklist

1. **Landing Page**: Open `http://localhost/acropolis-portal/` and verify the Acropolis campus hero, navigation bar, about section, registration steps, courses list, and footer.
2. **Student Registration**:
   - Click **Register Now** (`register.php`).
   - Submit empty fields to verify client-side and server-side validation.
   - Register a complete student record (e.g., `B.Tech` -> `Computer Science & Engineering (CSE)`).
   - Attempt registering again with the same email/username/enrollment number to verify duplicate prevention.
3. **Student Login & Remember Me**:
   - Sign in on `auth/student-login.php` using email or username + password.
   - Test the show/hide password eye button and **Remember me** checkbox.
4. **Student Dashboard**:
   - Verify personalized greeting, live registration status (`Pending`), and submitted profile/academic details.
   - Test **Edit Profile** (`student/edit-profile.php`) and **Change Password** (`student/change-password.php`).
5. **Forgot Password**:
   - Sign out, open `forgot-password.php`, verify identity with Email + Enrollment Number + Date of Birth, and set a new password.
6. **Admin Console**:
   - Sign in at `auth/admin-login.php` using `admin` / `Acropolis@2026`.
   - Confirm live MySQL counts, course breakdown bars, and recent registrations match your inserted student(s).
   - Test search (`q`), Course filter, Department filter, Status filter, **View** (`view-student.php` status update to `Approved`), **Edit** (`edit-student.php`), and **Delete** (confirmation modal -> `delete-student.php`).
