# Student Academic Performance Prediction System

Starter project: responsive PHP + MySQL web application for a simple student project.

## Requirements

- Windows 10/11
- XAMPP with Apache, MySQL/MariaDB and PHP
- PHP with PDO MySQL enabled (normally enabled in XAMPP)
- VS Code
- A modern browser

## 1. Check XAMPP before importing anything

1. Open XAMPP Control Panel.
2. Start Apache.
3. Start MySQL.
4. Open `http://localhost/` and `http://localhost/phpmyadmin/`.
5. Continue only if MySQL stays running and phpMyAdmin opens.

If MySQL stops unexpectedly, do not delete or replace the `mysql\data` folder and do not copy database files from another installation. Back up the existing `C:\xampp\mysql\data` folder before attempting any repair. Resolve the existing MySQL/MariaDB startup issue first.

## 2. Install the project

Extract this folder to:

`C:\xampp\htdocs\student-performance-system`

The expected main file is:

`C:\xampp\htdocs\student-performance-system\login.php`

Open the folder in VS Code.

## 3. Create the database

1. Open `http://localhost/phpmyadmin/`.
2. Select the **Import** tab.
3. Choose `database/student_performance_db.sql`.
4. Click **Import** or **Go**.
5. Confirm that the database `student_performance_db` and its 10 tables appear.

The SQL file creates the database itself, so you do not need to create it manually first.

## 4. Configure the database connection

Open `config/database.php`.

The default local XAMPP settings are:

- Host: `127.0.0.1`
- Database: `student_performance_db`
- Username: `root`
- Password: empty

If your MySQL root account has a password, update `DB_PASS`. Do not use an empty root password on a public/production server.

## 5. Create the first administrator

Open Windows Command Prompt and run:

`C:\xampp\php\php.exe C:\xampp\htdocs\student-performance-system\setup\create_admin.php`

Enter a username, a password of at least 10 characters, and confirm it.

This setup script is CLI-only and refuses to create another administrator if one already exists. It stores the password using PHP `password_hash()`.

## 6. Open and test the application

Visit:

`http://localhost/student-performance-system/`

Sign in using the administrator username and password you just created.

The admin dashboard should show counts for students, teachers, courses and predictions (initially zero).

## 7. Files included

- `database/student_performance_db.sql`: complete 10-table schema
- `config/database.php`: PDO connection
- `includes/bootstrap.php`: session, escaping, CSRF helpers
- `includes/auth.php`: login/role protection helpers
- `login.php`, `logout.php`, `dashboard.php`: initial authentication and dashboard
- `setup/create_admin.php`: safe first-admin CLI setup
- `assets/css/style.css`: responsive starter styling
- `manifest.json`, `sw.js`, `assets/images/app-icon.svg`: installable PWA shell

## Database tables

1. users
2. departments
3. students
4. teachers
5. courses
6. enrollments
7. grades
8. attendance
9. predictions
10. recommendations

## Notes and next phase

- The initial login and dashboard are a foundation, not the complete application. The PWA setup can make the app installable from a supported browser; authenticated PHP pages still require the server and are deliberately not cached offline.
- The first prediction method will be a transparent weighted scoring formula. It is not a trained machine-learning model.
- The sample formula weights and performance bands must be checked against the institution's grading policy and historical records.
- Before production deployment, use HTTPS, a dedicated database account with limited privileges, secure secrets outside the public web root, regular backups, and full security testing.
- The project uses Bootstrap from a CDN; an internet connection is needed to load Bootstrap unless you download and serve it locally.
