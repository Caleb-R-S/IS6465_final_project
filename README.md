# Biomat Donor Services

A PHP and SQLite course-project prototype based on the Biomat USA assignment brief, the team proposal, and its suggested entity-relationship diagram. The site demonstrates donor registration and account management, appointment scheduling, donation-center information, personnel workflows, and operational reports.

## Requirements

- PHP 7.4 or newer
- The PHP `pdo_sqlite` extension

The database schema, eight donation centers, and initial sample records (including test users) are initialized automatically the first time the site connects to the database. Appointment, donation, and compensation timestamps use UTC.

## Run locally

From the project directory:

```sh
php -S 127.0.0.1:8000 router.php
```

Open [http://127.0.0.1:8000](http://127.0.0.1:8000). The default SQLite database is created in `data/biomat.sqlite`; it is excluded from version control and protected from direct requests by the development router and `.htaccess`.

To keep the database outside the project directory, set `BIOMAT_DB_PATH` to an absolute database-file path before starting PHP and before running the account setup command.

## Default accounts

When initialized on an empty database, `app/Database.php` seeds initial accounts including:

- **Administrator:** username `bsmith`, password `mysecret`
- **Donor:** username `pjones`, password `acrobat`

Sign in using a username and password. From **Staff workspace**, an administrator can create personnel and donor login accounts, then manage donor profiles, appointments, donations, medical personnel, and compensation records. Personnel have access to operational records and reports but cannot manage login accounts.

Donors can register through the site, sign in, update their own profile, schedule or change upcoming appointments, review appointment history, and delete their own account after confirming their password.

## Data model

The SQLite schema includes login accounts (`username` and `email`), donors, donation centers, medical personnel, appointments, donations, and compensation records. Foreign keys enforce the relationships in the assignment ERD. Reports support date-range and donor filtering, blood-type and center summaries, an attending doctor/nurse visit report, CSV dataset exports, and single-donor PDF reports.

## Privacy and security

Donor Social Security numbers are stored only as keyed HMAC digests and are never displayed; a 256-bit key is generated in the protected `data/` directory on first registration if `BIOMAT_SSN_HMAC_KEY` is not set. For deployments, provide a private `BIOMAT_SSN_HMAC_KEY` value of at least 32 characters and keep it outside source control. Payment-card or debit-card numbers are not collected or stored. Passwords are hashed with `password_hash()`, forms use CSRF tokens, database operations use prepared statements, output is HTML-escaped, and donor self-service operations are scoped to the signed-in donor.

## PHP style

PHP files use strict types, four-space indentation, PSR-12-style braces and naming, and explicit error handling. No Composer packages are required.
