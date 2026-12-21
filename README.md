# JejakSarawak

A collaborative e-commerce project developed by a team of seven.

## Development standards

| Area | Standard |
|---|---|
| Frontend | HTML, CSS, Vanilla JavaScript |
| Backend | PHP 8.4 |
| Database | MariaDB 10.11 with InnoDB |
| Local environment | XAMPP |
| Database access | PHP PDO |
| AJAX | JavaScript Fetch API |
| Charts | Chart.js |
| Email | PHPMailer with SMTP |
| Database name | jejaksarawak |
| UI/UX | Follow the approved JejakSarawak Figma design |

Do not change these standards without discussing the change with the team.

## Team responsibilities

| Member | Responsibility |
|---|---|
| M1 | UI/UX and Product Catalogue |
| M2 | Authentication |
| M3 | Shopping Cart |
| M4 | Checkout and Payment |
| M5 | Database and Product Management |
| M6 | Orders and Analytics |
| M7 | Security, Testing and Deployment |

## Project structure

~~~text
JejakSarawak/
├── index.php
├── README.md
├── .gitignore
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── config/
├── includes/
├── api/
├── auth/
├── products/
├── cart/
├── checkout/
├── orders/
├── admin/
├── database/
│   ├── schema/
│   └── seeds/
├── docs/
└── tests/
~~~

## Member 1 storefront

The public storefront is implemented in index.php and products/:

- Homepage with live categories and featured products.
- Shared public navigation and footer.
- Product catalogue with keyword search, category filter, price range, sorting and pagination.
- Individual product details.
- Responsive styles in assets/css/store.css.

See docs/member-1-implementation.md, docs/member-1-test-plan.md, docs/member-1-demo-notes.md, docs/project-introduction.md and docs/system-architecture.md.

## Local setup

### 1. Install the required software

- XAMPP with a PHP 8.4-compatible environment
- Apache
- MariaDB 10.11
- Visual Studio Code or another code editor

### 2. Set up the project

Clone the repository or download and extract the ZIP file
from the appropriate integration branch.

Rename the project folder to `JejakSarawak` and place it
inside the XAMPP htdocs directory.

Expected location:

`C:\xampp\htdocs\JejakSarawak`

Start Apache and MySQL from the XAMPP Control Panel.

### 3. Set up the database

Open phpMyAdmin at http://localhost/phpmyadmin/.

For a new database installation, import the following
SQL files in order:

1. `database/schema/schema.sql`
2. `database/seeds/categories.sql`
3. `database/seeds/products.sql`

The database name is `jejaksarawak`.

Skip this step if the required database and sample data
have already been installed.

### 4. Configure the application

Open the `config` folder.

Copy `app.example.php` and rename the copy to
`app.local.php`.

For local XAMPP development, use the following settings:

- env: `development`
- app_base: `/JejakSarawak`

The application base must match the project folder name
inside htdocs.

### 5. Configure the database connection

Copy `database.example.php` and rename the copy to
`database.local.php`.

Update the database settings according to your local
MySQL configuration.

| Setting | Default XAMPP value |
|---|---|
| host | 127.0.0.1 |
| port | 3306 |
| dbname | jejaksarawak |
| username | root |
| password | Empty string |

Use your actual database credentials if they differ
from the default XAMPP configuration.

### 6. Run the application

Open the following URL in your browser:

http://localhost/JejakSarawak/

### Important notes

- `app.local.php` and `database.local.php` are excluded
  from Git through the `.gitignore` file.
- Each developer must create these files when setting
  up a fresh copy of the repository.
- Do not commit local configuration files, database
  passwords or real customer information.
- If CSS or images fail to load, check the application
  base URL.
- If products fail to load, check the database
  connection, schema and imported sample data.
- Use separate, secure configuration settings for
  production deployment.

## Git workflow

1. Pull the latest changes from main.
2. Create or switch to your assigned feature branch.
3. Work only on your assigned module unless the team agrees otherwise.
4. Test your changes locally.
5. Commit focused changes and push your branch.
6. Open a Pull Request targeting main and request review before merging.

Branch naming convention:

- feature/m1-catalogue
- feature/m2-authentication
- feature/m3-cart
- feature/m4-checkout
- feature/m5-database
- feature/m6-orders
- feature/m7-security

Do not commit directly to main.

## Integration agreements

- M1 coordinates the shared public design and CSS.
- M5 owns the shared database schema, ERD, data dictionary and exact column names.
- M7 coordinates shared PDO, session, security and error-handling components. The PDO bootstrap currently included for the M1 catalogue should be reviewed and aligned with M7's final shared component before team-wide integration.
- M2 owns authentication and member routes.
- M3 owns cart storage and add-to-cart behaviour.
- M4, M5 and M6 coordinate order, payment, stock and order-status rules.
- Inform affected members before changing shared tables, APIs or common components.
- Do not hardcode product or category IDs.

## Team rule

Each member is responsible for testing their own module and making meaningful Git commits. Coordinate shared changes before implementation so the modules can be integrated safely.
