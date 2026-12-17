-- JejakSarawak Product Seed Data
-- Project: TMN3223 Web Application Development
-- Owner: Member 5
-- Database: MariaDB 10.11
-- Import categories.sql before this file.

USE jejaksarawak;

START TRANSACTION;

-- Retrieve category IDs

SET @textiles = (
    SELECT category_id FROM categories
    WHERE category_name = 'Traditional Textiles'
);

SET @beadwork = (
    SELECT category_id FROM categories
    WHERE category_name = 'Beadwork and Accessories'
);

SET @rattan = (
    SELECT category_id FROM categories
    WHERE category_name = 'Rattan and Bamboo Crafts'
);

SET @woodcraft = (
    SELECT category_id FROM categories
    WHERE category_name = 'Woodcraft and Decorative Items'
);

-- Insert initial product catalogue

INSERT INTO products (
    category_id,
    product_name,
    description,
    price,
    stock_quantity,
    image_path,
    is_available,
    is_featured
)
VALUES

-- Category 1: Traditional Textiles

(
    @textiles,
    'Pua Kumbu',
    'Traditional-style woven textile featuring intricate geometric patterns and rich colours, suitable for decorative display.',
    280.00,
    8,
    'assets/images/products/traditional-textiles/pua-kumbu.jpg',
    1,
    1
),
(
    @textiles,
    'Songket Sarawak',
    'Decorative woven fabric with elegant shimmering motifs, suitable for traditional occasions.',
    180.00,
    10,
    'assets/images/products/traditional-textiles/songket-sarawak.jpg',
    1,
    0
),
(
    @textiles,
    'Sarawak Batik',
    'Colourful patterned fabric inspired by Sarawak cultural heritage and natural surroundings.',
    85.00,
    20,
    'assets/images/products/traditional-textiles/sarawak-batik.jpg',
    1,
    0
),
(
    @textiles,
    'Pua Kumbu Scarf',
    'Lightweight scarf featuring traditional textile-inspired motifs for everyday styling.',
    65.00,
    15,
    'assets/images/products/traditional-textiles/pua-kumbu-scarf.jpg',
    1,
    0
),
(
    @textiles,
    'Traditional Textile Pouch',
    'Compact patterned fabric pouch suitable for storing small personal belongings.',
    35.00,
    25,
    'assets/images/products/traditional-textiles/traditional-textile-pouch.jpg',
    1,
    0
),

-- Category 2: Beadwork and Accessories

(
    @beadwork,
    'Beaded Necklace',
    'Colourful decorative necklace featuring carefully arranged traditional-style bead patterns.',
    75.00,
    20,
    'assets/images/products/beadwork-and-accessories/beaded-necklace.jpg',
    1,
    1
),
(
    @beadwork,
    'Beaded Bracelet',
    'Decorative bracelet featuring colourful beads arranged in geometric patterns.',
    25.00,
    35,
    'assets/images/products/beadwork-and-accessories/beaded-bracelet.jpg',
    1,
    0
),
(
    @beadwork,
    'Beaded Earrings',
    'Lightweight beaded earrings inspired by traditional Sarawak accessories.',
    30.00,
    30,
    'assets/images/products/beadwork-and-accessories/beaded-earrings.jpg',
    1,
    0
),
(
    @beadwork,
    'Beaded Purse',
    'Decorative purse featuring colourful beadwork, suitable for carrying small essentials.',
    95.00,
    12,
    'assets/images/products/beadwork-and-accessories/beaded-purse.jpg',
    1,
    0
),
(
    @beadwork,
    'Beaded Headband',
    'Decorative headband featuring traditional-style colourful bead patterns.',
    45.00,
    15,
    'assets/images/products/beadwork-and-accessories/beaded-headband.jpg',
    1,
    0
),

-- Category 3: Rattan and Bamboo Crafts

(
    @rattan,
    'Rattan Basket',
    'Woven rattan basket suitable for household storage and decorative use.',
    85.00,
    15,
    'assets/images/products/rattan-and-bamboo-crafts/rattan-basket.jpg',
    1,
    0
),
(
    @rattan,
    'Penan Woven Bag',
    'Penan-style woven carry bag featuring decorative patterns and practical handles.',
    120.00,
    10,
    'assets/images/products/rattan-and-bamboo-crafts/penan-woven-bag.jpg',
    1,
    1
),
(
    @rattan,
    'Bamboo Tray',
    'Lightweight woven bamboo tray suitable for serving and decorative purposes.',
    45.00,
    20,
    'assets/images/products/rattan-and-bamboo-crafts/bamboo-tray.jpg',
    1,
    0
),
(
    @rattan,
    'Rattan Coaster Set',
    'Set of woven rattan coasters designed to protect tabletop surfaces.',
    28.00,
    40,
    'assets/images/products/rattan-and-bamboo-crafts/rattan-coaster-set.jpg',
    1,
    0
),
(
    @rattan,
    'Bamboo Table Mat',
    'Natural woven bamboo table mat suitable for dining tables and protecting tabletop surfaces.',
    35.00,
    12,
    'assets/images/products/rattan-and-bamboo-crafts/bamboo-table-mat.jpg',
    1,
    0
),

-- Category 4: Woodcraft and Decorative Items

(
    @woodcraft,
    'Wooden Hornbill Sculpture',
    'Decorative wooden sculpture inspired by the hornbill, a prominent symbol of Sarawak.',
    150.00,
    5,
    'assets/images/products/woodcraft-and-decorative-items/wooden-hornbill-sculpture.jpg',
    1,
    1
),
(
    @woodcraft,
    'Miniature Terabai Shield',
    'Miniature decorative shield inspired by traditional Sarawak shield designs.',
    110.00,
    8,
    'assets/images/products/woodcraft-and-decorative-items/miniature-terabai-shield.jpg',
    1,
    0
),
(
    @woodcraft,
    'Orang Ulu Wood Carving',
    'Decorative wooden carving inspired by Orang Ulu artistic motifs.',
    220.00,
    3,
    'assets/images/products/woodcraft-and-decorative-items/orang-ulu-wood-carving.jpg',
    1,
    0
),
(
    @woodcraft,
    'Miniature Sape',
    'Decorative miniature model inspired by the traditional Sape musical instrument.',
    95.00,
    4,
    'assets/images/products/woodcraft-and-decorative-items/miniature-sape.jpg',
    1,
    0
),
(
    @woodcraft,
    'Wooden Keychain',
    'Decorative wooden keychain inspired by Sarawak cultural motifs, suitable as a souvenir or everyday accessory.',
    15.00,
    18,
    'assets/images/products/woodcraft-and-decorative-items/wooden-keychain.jpg',
    1,
    0
);

COMMIT;