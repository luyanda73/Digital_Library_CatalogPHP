# LibriShelf — Digital Library Catalog & Reservation System

A clean, beginner-friendly **Digital Library Catalog and Reservation System** built with **PHP (PDO)**, **MySQL**, **HTML5**, **CSS3**, **Bootstrap 5**, and **JavaScript**.

## Features

### 1. Admin Module (`/admin`)
- **Login / Logout**: Secure session-based authentication with `password_verify()`.
- **Dashboard Statistics**: Live counts for total books, available copies, categories, registered students, pending reservations, and approved reservations.
- **Manage Books (CRUD)**: Add, edit, view, and delete books with cover image upload (or URL/built-in SVG covers), copy counts, and quick availability toggles.
- **Manage Categories (CRUD)**: Create, edit, delete, and view subject categories with book counts.
- **View Students**: Browse and search registered student accounts along with their reservation counts.
- **Manage Reservations**: Filter by status, **Approve** or **Reject** pending requests, and **Mark Returned** (book availability and copy counts automatically update inside database transactions).

### 2. Student Module (`/student` + Public Catalog)
- **Registration & Login**: Student registration with validation and `password_hash()` storage.
- **Student Dashboard**: Personal reservation summary, recent reservations with one-click cancel, quick search, and currently available books.
- **Browse & Search Books**: Responsive book cards with cover images; filter by title, author, ISBN, category, and availability.
- **Book Details & Reservation**: View full metadata, real-time copy availability, and submit a reservation request.
- **My Reservations**: Track reservation statuses (`pending`, `approved`, `rejected`, `cancelled`, `returned`) and cancel pending reservations.

## Database Structure (4 Tables)

Defined in `database/library_db.sql`:
1. `users` — Admin and Student accounts (`role`: `admin` | `student`).
2. `categories` — Book subject categories.
3. `books` — Book metadata, cover path, `total_copies`, `available_copies`, and `status`.
4. `reservations` — Student book reservations linked to `users` and `books`.

## Quick Setup Guide

### Option A: Laragon / XAMPP / WAMP
1. Start **MySQL** (and Apache, if using Laragon/XAMPP).
2. Import `database/library_db.sql` using phpMyAdmin or the MySQL CLI:
   ```bash
   mysql -u root -p < database/library_db.sql
   ```
   *(If your MySQL `root` user has no password, simply run `mysql -u root < database/library_db.sql`.)*
3. Check `config/db.php` and update `DB_HOST`, `DB_USER`, or `DB_PASS` if your local MySQL credentials differ from the default (`127.0.0.1`, `root`, empty password).
4. Place the `digital-library` folder in your web root (e.g., `htdocs/digital-library` or `laragon/www/digital-library`) **or** run PHP's built-in development server directly from this folder:
   ```bash
   php -S localhost:8000
   ```
5. Open `http://localhost:8000` (or `http://localhost/digital-library`) in your browser.

## Demo Login Accounts (Included in `library_db.sql`)

| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@library.edu` | `admin123` |
| **Student** | `student@library.edu` | `student123` |
| **Student** | `maya.patel@library.edu` | `student123` |

## Project Structure

```text
digital-library/
├── config/
│   └── db.php                 # PDO MySQL database connection
├── database/
│   └── library_db.sql         # 4-table schema & sample seed data
├── includes/
│   ├── auth.php               # Sessions, CSRF tokens, role guards & helpers
│   ├── header.php             # Shared HTML head & responsive navbar
│   └── footer.php             # Shared footer & Bootstrap/JS includes
├── assets/
│   ├── css/style.css          # Modern library theme styles
│   ├── js/main.js             # Confirmation prompts, cover preview & form sync
│   └── images/covers/         # Built-in SVG book cover artwork
├── uploads/covers/            # Admin-uploaded book cover images
├── admin/
│   ├── dashboard.php          # Admin stats & pending reservation queue
│   ├── books.php              # List/search books, toggle availability & delete
│   ├── book_form.php          # Add & edit book form with cover upload
│   ├── categories.php         # Add, edit, delete & view categories
│   ├── reservations.php       # Approve, reject & return reservations
│   └── students.php           # View & search registered students
├── student/
│   ├── dashboard.php          # Student stats & recent activity
│   └── reservations.php       # View reservation statuses & cancel pending
├── index.php                  # Home page with hero search & featured books
├── catalog.php                # Browse & filter catalog
├── book.php                   # Book details & reservation submission
├── login.php                  # Shared login (Admin & Student)
├── register.php               # Student registration
└── logout.php                 # Session logout
```
