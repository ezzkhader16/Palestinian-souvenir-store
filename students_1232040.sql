CREATE DATABASE IF NOT EXISTS web1232040_souvenirstore;
USE web1232040_souvenirstore;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    user_id CHAR(10) PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mobile VARCHAR(30) NOT NULL,
    date_of_birth DATE NOT NULL,
    flat_no VARCHAR(30),
    street VARCHAR(100) NOT NULL,
    city VARCHAR(50) NOT NULL,
    country VARCHAR(50) NOT NULL,
    postal_code CHAR(6) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL
);

CREATE TABLE products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    rating DECIMAL(2,1) NOT NULL,
    photo1 VARCHAR(100) NOT NULL,
    photo2 VARCHAR(100) NOT NULL,
    photo3 VARCHAR(100) NOT NULL,
    default_photo VARCHAR(100) NOT NULL
);

CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    order_public_id CHAR(10) NOT NULL UNIQUE,
    user_id CHAR(10) NOT NULL,
    order_total DECIMAL(10,2) NOT NULL,
    order_date DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id)
);

INSERT INTO users (user_id, first_name, last_name, email, mobile, date_of_birth, flat_no, street, city, country, postal_code, password_hash, role) VALUES
('1000000001', 'Mira', 'Saleh', 'customer1@example.com', '0599000001', '1995-04-12', '4', 'Olive Street 10', 'Ramallah', 'Palestine', '123456', '$2y$10$.nxL/KoILfaovjBjD0wvye0hjX5mjpLJWfu5tbD8m4vLUELlcRjNm', 'Customer'),
('1000000002', 'Omar', 'Khalil', 'customer2@example.com', '0599000002', '1992-08-20', '7', 'Market Street 15', 'Nablus', 'Palestine', '234567', '$2y$10$.nxL/KoILfaovjBjD0wvye0hjX5mjpLJWfu5tbD8m4vLUELlcRjNm', 'Customer'),
('1000000003', 'Lina', 'Haddad', 'employee1@example.com', '0599000003', '1990-01-18', '1', 'Craft Road 3', 'Bethlehem', 'Palestine', '345678', '$2y$10$.nxL/KoILfaovjBjD0wvye0hjX5mjpLJWfu5tbD8m4vLUELlcRjNm', 'Employee');

INSERT INTO products (product_name, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo) VALUES
('Ancient Sebastya Stone', 'Heritage', 'A rare ancient-style stone from the historic site of Sebastya, representing centuries of local heritage and the legacy of Nablus.', 1500.00, 2, 4.9, 'product_img/stonee.png', 'product_img/stonee.png', 'product_img/stonee.png', 'product_img/stonee.png'),
('Traditional Palestinian Sweets', 'Food', 'A classic Palestinian sweet treat, handmade following traditional recipes passed down for generations.', 2.00, 80, 4.7, 'product_img/sweets.jfif', 'product_img/sweets.jfif', 'product_img/sweets.jfif', 'product_img/sweets.jfif'),
('Palestinian Antique Sculpture', 'Antiques', 'A beautifully crafted antique-style sculpture reflecting traditional Palestinian artistry from past centuries.', 1200.00, 3, 4.8, 'product_img/anti.jfif', 'product_img/anti.jfif', 'product_img/anti.jfif', 'product_img/anti.jfif'),
('Palestinian Culinary Delight', 'Food', 'A traditional Palestinian food item prepared using time-honored recipes and rich local flavors.', 3.00, 65, 4.6, 'product_img/food.jfif', 'product_img/food.jfif', 'product_img/food.jfif', 'product_img/food.jfif'),
('Sebastya Heritage Postcard Set', 'Heritage', 'A small set of postcards inspired by the ancient Sebastya ruins and the cultural landscape of Nablus.', 8.00, 40, 4.2, 'product_img/stone.jfif', 'product_img/stone.jfif', 'product_img/stone.jfif', 'product_img/stone.jfif'),
('Nablus Olive Wood Keepsake Box', 'Olive Wood', 'A hand-finished olive wood keepsake box suitable for small gifts, jewelry, or heritage souvenirs.', 35.00, 15, 4.5, 'product_img/wood.jfif', 'product_img/wood.jfif', 'product_img/wood.jfif', 'product_img/wood.jfif'),
('Holy Land Sun Dates Gift Pack', 'Food', 'A gift pack of Palestinian dates selected for visitors who want to take home a taste of local hospitality.', 18.00, 30, 4.4, 'product_img/gift.jfif', 'product_img/gift.jfif', 'product_img/gift.jfif', 'product_img/gift.jfif'),
('Traditional Embroidery Bookmark', 'Embroidery', 'A handmade bookmark inspired by Palestinian embroidery patterns and the colors of local heritage.', 6.00, 55, 4.3, 'product_img/bookmark.jfif', 'product_img/bookmark.jfif', 'product_img/bookmark.jfif', 'product_img/bookmark.jfif'),
('Sebastya Ruins Magnet', 'Heritage', 'A compact souvenir magnet inspired by the historic stones and ruins of Sebastya.', 5.00, 70, 4.1, 'product_img/magnet.jfif', 'product_img/magnet.jfif', 'product_img/magnet.jfif', 'product_img/magnet.jfif'),
('Nabulsi Soap Heritage Box', 'Food', 'A heritage gift box of traditional Nabulsi soap, presented as a simple Palestinian cultural gift.', 14.00, 28, 4.5, 'product_img/box.jfif', 'product_img/box.jfif', 'product_img/box.jfif', 'product_img/box.jfif');
