# Online Faculty Staff Directory for Multiple Universities

Software Engineering 1 team project, Phase 2.

A web directory where anyone can browse and search the faculty members of several universities, and administrators keep the records, departments, courses and labels up to date.

## Features

| Module | What it does |
|---|---|
| M1 Authentication | Administrator sign-in and sign-out, hashed passwords, CSRF tokens, server-side checks on every admin action |
| M2 Public directory and search | Search by name; filter by university, department, course, area of expertise and professional interest; filters combine with AND; 10 results per page sorted by name |
| M3 Faculty profile | Full public profile with courses, expertise and interests; unpublished profiles are never shown |
| M4 Faculty management | Add, edit and delete faculty records; links saved in one transaction; delete asks for confirmation |
| M5 Universities and departments | Add, rename, delete; refuses to delete anything still in use |
| M6 Courses | Course codes unique per university; a faculty member can only teach courses of their own university |
| M7 Labels | Areas of expertise and professional interests |
| M8 Dashboard | Counts and recently changed records |

## Technology

- PHP 8.1+ (object-oriented, MVC, no framework)
- MySQL 8 or MariaDB 10.4+ through PDO prepared statements
- HTML, Bootstrap 5.3 and Bootstrap Icons (stored in `public/assets/vendor`, no internet needed)
- PHPUnit for automated tests, Playwright for the browser test run

## Architecture

Four layers with MVC in the presentation layer:

```
public/index.php (single entry point) -> Router -> Controllers -> Services -> Repositories -> MySQL
                                                      |
                                                    Views (PHP + Bootstrap templates)
```

Architectural styles: client-server, layered (four layers), MVC. Design patterns (Lecture 9): Singleton (database connection), Immutable (readonly model classes), Delegation (services delegate to repositories).

## Run it on XAMPP

1. Copy this folder to `C:\xampp\htdocs\faculty-directory`.
2. Start Apache and MySQL in the XAMPP control panel.
3. In phpMyAdmin, import `database/schema.sql`, then `database/seed.sql`.
4. Open http://localhost/faculty-directory/public/
5. Administrator sign-in: username `admin`, password `Admin@123`. Change it after the first sign-in.

Database settings are in `config/config.php`. They can also come from the environment variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS`.

Without XAMPP you can use the PHP built-in server:

```
php -S localhost:8000 -t public public/index.php
```

## Tests

Automated tests (45 tests) run against a separate database, `faculty_directory_test`, which they rebuild from the SQL files:

```
phpunit
```

The 28 manual test cases from the SRS can be replayed in a browser, recording a video:

```
pip install playwright
python tests/e2e/run_test_cases.py http://localhost:8000 test-run
```

Load a fresh database first, because the test cases expect the seed data.

## Folders

| Folder | Content |
|---|---|
| `app/Core` | Router, base controller, view, session, validator, database connection |
| `app/Controllers` | Public and admin controllers |
| `app/Services`, `app/Search` | Business rules and the search filters |
| `app/Repositories` | All SQL |
| `app/Models` | Domain classes |
| `app/Views` | Page templates |
| `public` | Entry point (index.php), CSS, JavaScript, vendor files |
| `database` | `schema.sql` and `seed.sql` |
| `tests` | PHPUnit tests and the browser test script |
| `docs` | SRS v2.0, diagrams (PlantUML sources and PNG), screenshots, test results, poster, test video |

## Team

Adham Ahmed, Amr Ahmed, Anas Ahmed, Anas Ibrahim, Basem Mohamed, Ibrahim Ahmed, Mohamed Ahmed, Zeyad Mohamed.

All universities and people in the sample data are fictional.
