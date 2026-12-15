# Student portal (backend, Phase 2 start)

PHP 8 + MySQL, for cPanel hosting. Lives in `/portal-app/` and does not change any existing public page.

## Setup on cPanel (one time)
1. cPanel > MySQL Databases: create a database and a user, give the user all privileges.
2. phpMyAdmin: open the empty database and import `schema.sql`.
3. Copy `config.sample.php` to `config.php` and fill in the database name, user and password. Never commit `config.php`.
4. cPanel > Select PHP Version: choose PHP 8.1 or newer.
5. Open `/portal-app/register.php` to create the first student account.

## What works now
- Student registration with a unique student ID (`IE-<year>-<number>`), password hashing, CSRF protection.
- Login and logout (logout by POST only), session cookie is HttpOnly and SameSite=Lax.
- Student dashboard: shows only that student's own applications.
- Database tables for universities, courses, applications and status history, offer letters, visa cases, documents, notifications, audit log.

## Not built yet (next phases)
- Counsellor and admin dashboards, document upload, offer letter upload, visa tracking, career assessment.
- Login rate limiting and password reset by email.

No old data is imported. Official visa and university facts are not entered here until sourced.
