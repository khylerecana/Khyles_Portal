# Khyle's Portal

A web-based marketplace for student study notes (PDF). Users can register, browse notes by category, place orders, receive an email receipt, and download each purchased file once from their library.

This project is an integration exercise: a PHP application connected to **PostgreSQL** (data) and **Gmail SMTP via PHPMailer** (email).

## Features
- User registration, login, and profile management
- Notes catalog with categories and search
- Orders saved to PostgreSQL in a single transaction (order + items)
- Automatic order confirmation email with an itemized receipt
- Email log table that records every send attempt (success or failure)
- One-time download per purchased item, enforced in the database and tied to the logged-in user
- Checkout still succeeds if the email service is down

## Tech stack
PHP 8.2+, PostgreSQL, PDO (`pdo_pgsql`), PHPMailer, Tailwind CSS

## System integration
| Component | Role |
|---|---|
| Portal (PHP) | Pages, business logic, session handling |
| PostgreSQL | Users, notes, orders, order items, email logs |
| Gmail SMTP (PHPMailer) | Order confirmation emails |

## Setup
1. Install PHP 8.2+ with the `pdo_pgsql` extension enabled, and PostgreSQL.
2. Create a database and run the schema script to create the tables.
3. Place PHPMailer in `PHPMailer/src/`.
4. Copy `config.php.example` to `config.php` and fill in your database and SMTP details (`db_dsn`, `db_user`, `db_pass`, `smtp_host`, `smtp_user`, `smtp_pass`, `smtp_port`, `mail_from`, `app_url`). For Gmail, use an **App Password**.
5. (Optional) Import legacy data: `php migrate.php`
6. Serve the project with Apache/XAMPP or `php -S localhost:8000`.

> `config.php` contains credentials and is listed in `.gitignore`. Never commit it.

## Project stages
Requirements → Architecture → Prototype → Test → Documentation → Presentation

## Author
Khyle Recaña, BSIT 3-2, Polytechnic University of the Philippines, Sto. Tomas Campus