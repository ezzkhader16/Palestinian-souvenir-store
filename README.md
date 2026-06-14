# Holy Land Sun

Holy Land Sun is a PHP and MySQL web application for a small Palestinian souvenir store. The application lets customers browse products, manage a shopping basket, and place orders, while employees can add and edit product information.

## Features

- Product catalog with images, categories, prices, ratings, and stock quantities.
- Product search, filtering, sorting, and pagination.
- Customer registration and login.
- Employee login with product add and edit pages.
- Shopping basket and checkout flow.
- MySQL database schema and seed data included in `students_1232040.sql`.
- Shared layout, header, and footer include files.

## Technologies Used

- PHP
- MySQL
- PDO
- HTML
- XAMPP / Apache

## How to Run the Project

1. Copy the project folder into your XAMPP `htdocs` directory.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Create and seed the database by importing `students_1232040.sql` into MySQL or phpMyAdmin.
4. Copy `dbconfig.example.inc.php` to `dbconfig.inc.php`.
5. Update `dbconfig.inc.php` with your local MySQL username and password.
6. Open the project in your browser:

```text
http://localhost/public_html/ass/assTwo/
```

If your folder is placed directly under `htdocs`, adjust the URL to match your local path.

## Folder Structure

```text
assTwo/
|-- images/                  Product and logo images
|   `-- product_img/          Product catalog images
|-- add.php                   Employee product creation page
|-- add_to_basket.php         Basket item handler
|-- basket.php                Shopping basket page
|-- checkout.php              Checkout page
|-- contact.php               Contact page
|-- dbconfig.example.inc.php  Example database configuration
|-- edit.php                  Employee product edit page
|-- footer.inc.php            Shared footer
|-- header.inc.php            Shared header
|-- index.php                 Home page
|-- layout.inc.php            Shared layout/navigation setup
|-- login.php                 Login page
|-- logout.php                Logout handler
|-- Product.class.php         Product model and display helpers
|-- products.php              Product listing page
|-- register.php              Registration page
|-- students_1232040.sql      Database schema and seed data
`-- view.php                  Product details page
```

## Author / Team Members

- EzzAldin Amjad
- Student ID: 1232040

## Notes

- `dbconfig.inc.php` is intentionally ignored by Git because it contains local database credentials.
- Use `dbconfig.example.inc.php` as the template for creating your local database configuration file.
- The database dump contains sample testing accounts for development and assignment review.
- Do not commit real passwords, private keys, tokens, or production database dumps.
