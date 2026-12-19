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

1. Install XAMPP with a PHP 8.4-compatible environment and MariaDB 10.11.
2. Clone this repository into XAMPP's htdocs directory.
3. Start Apache and MariaDB/MySQL from the XAMPP Control Panel.
4. Open phpMyAdmin and import these files in order:
   1. database/schema/schema.sql
   2. database/seeds/categories.sql
   3. database/seeds/products.sql
5. Copy config/local.example.php to config/local.php.
6. Set the local database username and password in config/local.php.
7. Open http://localhost/JejakSarawak/ in your browser.

config/local.php is ignored by Git. Do not commit database credentials or real customer data.

For production, configure DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD, DB_CHARSET and APP_ENV=production as environment variables. Do not use the local XAMPP defaults in production.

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
