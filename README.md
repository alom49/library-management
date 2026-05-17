# SPST Smart Library Management System

Here is a comprehensive breakdown of the **SPST Smart Library Management System** plugin. 

## 1. Core Functionalities of the Plugin

This plugin is a complete, enterprise-grade Library ERP (Enterprise Resource Planning) system built specifically for an educational institution (School of Pharmaceutical Science and Technology). It goes far beyond a standard WordPress plugin and features a fully object-oriented architecture.

**Key Features:**
*   **Role-Based Access Control (11 Roles):** It registers custom WordPress roles (Super Admin, Principal, Director, Librarian, Asst. Librarian, Faculty, Student, Accountant, Digital Manager, etc.) and provides a tailored dashboard for each. For example, the Accountant only sees financials, while a Student only sees their borrowed books.
*   **Book Catalogue Management:** Complete CRUD (Create, Read, Update, Delete) for books, including ISBNs, Accession numbers, Edition, and physical location tracking via dynamically generated **Shelves** and **Categories**.
*   **Circulation (Issue/Return):** An advanced checkout system handling book issuing, due dates, condition tracking, and automated fine calculation for overdue items based on membership tiers.
*   **Digital Library:** A module to upload and manage digital resources (PDFs, e-books) securely, tracking download counts and access permissions.
*   **Membership & Subscriptions:** Tiered membership plans dictating how many books a user can borrow at once and for how long.
*   **Analytics & Reports:** Built-in integration with Chart.js to visually display issue trends, category distributions, and membership growth. It also supports exporting reports (issues, fines) to CSV.
*   **Reading Rooms:** A booking system for reserving physical reading room spaces.
*   **REST API / AJAX Dispatcher:** Almost all front-end and admin actions (searching, issuing, saving) are handled via a centralized, secure AJAX dispatcher to prevent page reloads and provide a snappy, SaaS-like experience.

---

## 2. File Structure & Architecture

The plugin is structured using a strict Model-View-Controller (MVC) pattern and is highly modularized to ensure performance and maintainability.

```text
spst-library/
├── spst-library.php           # The main entry file. Defines constants, requires the autoloader, and hooks activation/deactivation.
├── test-load.php              # A temporary/testing script.
├── uninstall.php              # Cleanup script that runs when the plugin is deleted (drops custom tables, removes roles).
│
├── includes/                  # Core infrastructure and foundation logic.
│   ├── class-autoloader.php   # Automatically loads PHP classes when they are instantiated so you don't need manual require() statements.
│   ├── class-activator.php    # Handles database table creation (CREATE TABLE) and role setup on plugin activation.
│   ├── class-ajax.php         # The central nervous system for AJAX. Routes JavaScript requests to the correct Module classes.
│   ├── class-roles.php        # Defines the 11 custom user roles and their specific capabilities.
│   ├── class-shortcodes.php   # Registers shortcodes (like [spst_library_app]) to display the library UI on the public frontend.
│   ├── class-helpers.php      # Utility functions (currency formatting, date calculations, generic UI elements).
│   └── database/              # The "Models". Classes like `class-db-books.php` and `class-db-issues.php` that contain raw SQL queries to interact with custom tables.
│
├── modules/                   # The "Controllers" (Business Logic).
│   ├── analytics/             # Logic for fetching chart data and statistics.
│   ├── books/                 # Logic for generating barcodes/QR codes and validating book data.
│   ├── digital/               # File upload handling and digital resource management.
│   ├── issues/                # The complex logic for checking out books, verifying limits, and calculating late fines.
│   └── reports/               # Logic for generating and forcing CSV file downloads.
│
├── admin/                     # The Admin UI and Backend Layout.
│   ├── class-admin.php        # Registers the WordPress sidebar menus based on user roles and enqueues CSS/JS.
│   └── views/                 # The "Views" (HTML files). 
│       ├── dashboard-*.php    # Role-specific dashboard layouts (e.g., dashboard-student.php).
│       ├── books-manage.php   # The UI table and modal forms for managing books.
│       ├── master-data.php    # The UI for Categories, Shelves, and Membership plans.
│       └── partials/          # Reusable UI fragments (like the admin header).
│
└── assets/                    # Static frontend files.
    ├── css/
    │   └── spst-admin.css     # The custom styling (includes a dark mode).
    └── js/
        └── spst-admin.js      # The master JavaScript file handling all modals, toast notifications, DataTables initialization, and AJAX POST requests.
```

### How the Flow Works (Example: Adding a Category)
1. **View:** User fills out the form in `admin/views/master-data.php` and clicks "Save".
2. **JS:** `assets/js/spst-admin.js` intercepts the click, prevents default form submission, and sends an AJAX POST request with action `spst_save_category`.
3. **Dispatcher:** `includes/class-ajax.php` receives `spst_save_category`, verifies security nonces/permissions, and calls the appropriate database method.
4. **Database:** `includes/database/class-db-books.php` executes an `INSERT INTO spst_book_categories` SQL query and returns success.
5. **Response:** The JS receives the success response and triggers a green Toast notification on the screen.
