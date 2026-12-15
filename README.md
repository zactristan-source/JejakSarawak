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
| Database name | `jejaksarawak` |
| UI/UX | Follow M1's approved Figma design |

Do not change these standards independently. Discuss proposed changes with the team first.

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

```text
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
└── tests/
```

Keep files in their relevant module folders and follow the shared structure. M1 coordinates the shared design/CSS; M5 owns the database schema and column names; M7 coordinates shared PDO, session, security and error-handling components.

## Local setup

1. Install XAMPP with a PHP 8.4-compatible environment and MariaDB 10.11.
2. Clone this repository into XAMPP's `htdocs` directory.
3. Start Apache and the database service from the XAMPP Control Panel.
4. Create/import the `jejaksarawak` database using the schema shared by M5.
5. Configure the local database connection using the shared PDO component provided by M7.
6. Open `http://localhost/JejakSarawak/` in your browser.

Do not commit local credentials, database dumps containing real personal data, or dependency folders.

## Git workflow

1. Pull the latest changes from `main`.
2. Create or switch to your own feature branch.
3. Work only on your assigned module unless the team agrees otherwise.
4. Test your changes locally.
5. Commit meaningful, focused changes and push your branch.
6. Open a Pull Request targeting `main`; request review before merging.

### Branch naming

Use `feature/m<number>-<module>`:

- `feature/m1-catalogue`
- `feature/m2-authentication`
- `feature/m3-cart`
- `feature/m4-checkout`
- `feature/m5-database`
- `feature/m6-orders`
- `feature/m7-security`

Do not commit directly to `main`.

## Integration agreements

- Follow M1's approved Figma design and shared CSS conventions.
- Follow M5's shared database schema, table relationships and exact column names.
- Use M7's shared PHP/PDO connection, session and security components.
- Keep API endpoint naming and JSON response formats consistent.
- M2 and M3 must agree on authentication/session and cart integration.
- M3 and M4 must agree on the cart data format.
- M4, M5 and M6 must agree on order, payment, stock and order-status rules.
- Inform affected members before changing shared tables, APIs or common components.
- Use sample data until the relevant shared integration contract is ready.

## Team rule

Each member is responsible for testing their module and making regular, meaningful Git commits. Coordinate shared changes before implementation so modules can be integrated safely.
