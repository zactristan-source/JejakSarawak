\# Database Seed Data



Owner: Member 5 – Database and Admin Product Management



\## Overview



The seed files provide the initial JejakSarawak product catalogue for local development and integration testing.



The dataset contains:



\- 4 product categories

\- 20 products

\- 5 products per category

\- 325 initial stock units

\- 20 available products

\- 4 featured products

\- 20 corresponding product images



All prices and stock quantities are sample development data.



\## Import Order



Import the following files into MariaDB in this order:



1\. database/schema/schema.sql

2\. database/seeds/categories.sql

3\. database/seeds/products.sql



Import the schema before importing the seed files.



The seed files are intended for initial setup with empty category and product tables. Do not import them repeatedly into an already populated database.



\## Product Categories



| Category | Products |

|---|---:|

| Traditional Textiles | 5 |

| Beadwork and Accessories | 5 |

| Rattan and Bamboo Crafts | 5 |

| Woodcraft and Decorative Items | 5 |



\## Product Images



Product images are stored in assets/images/products/ and organised into category subfolders.



The products table stores relative image paths. Application modules must resolve these paths from the project base URL.



All initial product images use JPEG format and are below 2 MB.



\## Integration Notes



\- Follow the shared data dictionary and exact database column names.

\- Product and category IDs are automatically generated.

\- Do not assume fixed product or category IDs.

\- Retrieve current prices, stock quantities and availability from the database.

\- Use is\_featured to retrieve featured products.

\- Use is\_available and stock\_quantity to determine whether products can be purchased.

\- No real customer information or database credentials are included.



Communicate any proposed shared database changes to Member 5 before implementation.

