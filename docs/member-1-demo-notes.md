# Member 1 – Simple Demonstration Notes

Use this as a short guide when explaining the Member 1 work. The goal is to explain the flow, not every line of code.

## 1. What is my responsibility?

"My role is Member 1, responsible for the UI/UX and product catalogue. I designed and built the public-facing part of JejakSarawak, including the homepage, navigation, footer, product listing and product details."

## 2. How does the homepage work?

- The homepage shows the four craft categories.
- Category names and product counts come from the MariaDB database.
- Featured product cards are also retrieved from the database.
- The navigation and footer are reusable includes, so the same design is used across the pages.

## 3. How does the catalogue work?

- The catalogue reads product records from the products table and category names from the categories table.
- Search checks the product name, description and category.
- The category filter selects products from one category.
- The price filter uses minimum and maximum values.
- Sorting supports recommended, price low-to-high, price high-to-low and newest.
- Pagination displays six products at a time.

## 4. How does the product details page work?

"When a visitor selects a product, the page receives its product ID and retrieves that product from the database. It displays the product name, category, description, price, image and stock quantity. Products marked unavailable are not displayed in the public catalogue."

## 5. What makes the implementation safer?

- PDO prepared statements are used for database queries.
- User input is validated before it is used as a filter.
- HTML output is escaped before it is displayed.
- Product image paths are restricted to the project's product image folder.
- Database credentials are kept in a local file that is ignored by Git.

## 6. Simple demonstration order

1. Open the homepage.
2. Show the four product categories.
3. Open the full catalogue.
4. Search for a product such as Pua Kumbu.
5. Filter by one category.
6. Apply a minimum and maximum price.
7. Change the sorting order.
8. Move to the next catalogue page.
9. Open one product detail page.
10. Show its description, price and stock status.
11. Resize the browser to tablet and mobile widths.

## 7. Short speaking script

"Good morning. For Member 1, I worked on the UI/UX and product catalogue of JejakSarawak. I followed the supplied Figma design for the colour palette and page layout, and reused the product images already provided in our GitHub repository.

The homepage displays the craft categories and selected products using live data from our shared MariaDB database. In the catalogue, users can search by keyword, filter by category and price, sort the products and move between pages.

When a user selects a product, the detail page retrieves the selected product using its product ID and displays its description, price and stock availability.

For the database connection, I used PDO prepared statements and kept local database credentials outside Git. The layout is responsive so it can adapt to desktop, tablet and mobile screens.

The shopping cart and authentication are integration points for Member 3 and Member 2 respectively, while Member 7 will review the shared PDO and security component. That is the main work completed for my part."

## 8. Be clear about current integration status

- Authentication is owned by Member 2 and is not presented as completed here.
- The cart button is an integration placeholder until Member 3's cart module is ready.
- M7 should review the PDO bootstrap and align it with the final shared security component.
- Capture real screenshots from the running XAMPP site after importing the database.
- Run the database smoke test after the schema and seed files have been imported.
