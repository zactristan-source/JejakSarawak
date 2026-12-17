-- JejakSarawak Category Seed Data
-- Project: TMN3223 Web Application Development
-- Owner: Member 5
-- Database: MariaDB 10.11

USE jejaksarawak;

START TRANSACTION;

INSERT INTO categories (category_name)
VALUES
    ('Traditional Textiles'),
    ('Beadwork and Accessories'),
    ('Rattan and Bamboo Crafts'),
    ('Woodcraft and Decorative Items');

COMMIT;