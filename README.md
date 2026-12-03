# PabTech Student Portal

A PHP and MySQL student registration portal for local development with XAMPP. Students can submit their profile and admission details; the dashboard supports filtering student records, viewing full profiles, and setting admission status.

## Requirements

- XAMPP with Apache and MySQL/MariaDB
- PHP 8.2 or newer with `pdo_mysql`, `fileinfo`, and `mbstring` enabled

## Run locally

1. Place this project at `C:\xampp\htdocs\studentPortal`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Create or use the `studentportal` database and ensure it has a `students` table with the columns described below.
4. If the `students` table does not have an `admissionStatus` column, run the migrations in order:
   - `backend/migrations/001_add_admission_status.sql`
   - `backend/migrations/002_use_undecided_admission_status.sql`
5. Make sure Apache can write to `backend/uploads/profile-images`.
6. Open the landing page:

   `http://localhost/studentPortal/landingPage/landingPage.html`

The registration form, dashboard, and student detail pages are linked from the site:

- Registration: `http://localhost/studentPortal/landingPage/formRegistration/formRegistration.php`
- Dashboard: `http://localhost/studentPortal/dashboard/`

The dashboard is restricted to localhost and is intended for local use; it does not have an admin login.

## Database

The application connects to the local `studentportal` database using PDO. It defaults to the XAMPP MySQL `root` account with an empty password. To use different credentials, configure the PHP/Apache process with:

- `STUDENTPORTAL_DB_USER`
- `STUDENTPORTAL_DB_PASSWORD`

The `students` table is expected to contain:

| Column | Type |
| --- | --- |
| `id` | integer primary key, auto-increment |
| `profileImage` | `VARCHAR(255)` |
| `firstName` | `VARCHAR(50)` |
| `middleName` | `VARCHAR(50)` |
| `lastName` | `VARCHAR(50)` |
| `email` | `VARCHAR(255)`, unique |
| `phoneNumber` | `VARCHAR(15)` |
| `dateOfBirth` | `DATE` |
| `gender` | `VARCHAR(7)` |
| `address` | `VARCHAR(255)` |
| `state` | `VARCHAR(20)` |
| `localGovernment` | `VARCHAR(50)` |
| `nextOfKin` | `VARCHAR(100)` |
| `jambScore` | integer |
| `admissionStatus` | `VARCHAR(20)`, default `Undecided` |

New records start as **Undecided**. The detail page checkbox sets the status to **Admitted** when checked and **Undecided** when unchecked.

## Student image uploads

Profile images are validated as JPEG, PNG, or WebP (up to 5 MB) and stored under `backend/uploads/profile-images`. Uploaded images contain student data and are intentionally excluded from Git; do not commit or publish them.

## License

This project is licensed under the MIT License. See [LICENSE](LICENSE).
