<?php
session_start();
require_once 'dbconfig.inc.php';
require_once 'Product.class.php';

$product = false;
$error = '';
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    $error = 'Product ID is missing or invalid.';
} else {
    $stmt = $pdo->prepare('SELECT product_id AS productId, product_name AS productName, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo AS defaultPhoto FROM products WHERE product_id = :id');
    $stmt->bindValue(':id', $_GET['id']);
    $stmt->execute();
    $product = $stmt->fetchObject('Product');
    if (!$product) {
        $error = 'Product was not found.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Holy Land Sun - Product Details</title>
</head>
<body>
<?php require_once 'layout.inc.php'; ?>
<?php require_once 'header.inc.php'; ?>
<?php if ($error !== '') { ?>
<main>
    <section>
        <h2>Product Details</h2>
        <p><?php echo htmlspecialchars($error); ?></p>
        <p><a href="products.php">Back to Products</a></p>
    </section>
</main>
<?php } else { echo $product->displayProductPage(); } ?>
<?php require_once 'footer.inc.php'; ?>
</body>
</html>
