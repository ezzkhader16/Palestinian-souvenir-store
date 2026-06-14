<?php
session_start();
require_once 'dbconfig.inc.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    $returnId = isset($_GET['id']) && ctype_digit($_GET['id']) ? $_GET['id'] : '';
    if ($returnId !== '') {
        $_SESSION['return_to'] = 'add_to_basket.php?id=' . $returnId;
    } else {
        $_SESSION['return_to'] = 'products.php';
    }
    header('Location: login.php');
    exit;
}

$errors = array();
$product = false;
$id = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['product_id']) ? trim($_POST['product_id']) : '';
} else {
    $id = isset($_GET['id']) ? trim($_GET['id']) : '';
}
if ($id === '' || !ctype_digit($id)) {
    $errors[] = 'Product ID is missing or invalid.';
}
if ($_SESSION['role'] !== 'Customer') {
    $errors[] = 'Only customers can add products to the basket.';
}
if (count($errors) === 0) {
    $stmt = $pdo->prepare('SELECT product_id, product_name, price, quantity, default_photo FROM products WHERE product_id = :id');
    $stmt->bindValue(':id', $id);
    $stmt->execute();
    $product = $stmt->fetch();
    if (!$product) {
        $errors[] = 'Product was not found.';
    }
}

if (count($errors) === 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestedQuantity = isset($_POST['quantity']) ? trim($_POST['quantity']) : '';
    if ($requestedQuantity === '' || !ctype_digit($requestedQuantity) || (int)$requestedQuantity <= 0) {
        $errors[] = 'Quantity must be a positive integer.';
    } else {
        $stmt = $pdo->prepare('SELECT quantity FROM products WHERE product_id = :id');
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        $available = $stmt->fetchColumn();
        $quantityInBasket = isset($_SESSION['basket'][$id]) ? (int)$_SESSION['basket'][$id]['quantity'] : 0;
        if ($available === false || ((int)$requestedQuantity + $quantityInBasket) > (int)$available) {
            $errors[] = 'Requested quantity exceeds available stock.';
        } else {
            if (!isset($_SESSION['basket'])) {
                $_SESSION['basket'] = array();
            }
            if (isset($_SESSION['basket'][$id])) {
                $_SESSION['basket'][$id]['quantity'] += (int)$requestedQuantity;
            } else {
                $_SESSION['basket'][$id] = array(
                    'product_id' => $product['product_id'],
                    'product_name' => $product['product_name'],
                    'unit_price' => $product['price'],
                    'quantity' => (int)$requestedQuantity,
                    'default_photo' => $product['default_photo']
                );
            }
            header('Location: basket.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add to Basket</title>
</head>
<body>
<?php require_once 'layout.inc.php'; ?>
<?php require_once 'header.inc.php'; ?>
<main>
    <section>
        <h2>Add to Basket</h2>
        <?php if (count($errors) > 0) { ?><ul><?php foreach ($errors as $error) { ?><li><?php echo htmlspecialchars($error); ?></li><?php } ?></ul><?php } ?>
        <?php if ($product && $_SESSION['role'] === 'Customer') { ?>
            <form method="post" action="add_to_basket.php">
                <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['product_id']); ?>">
                <p><label>Product ID <input type="text" value="<?php echo htmlspecialchars($product['product_id']); ?>" disabled></label></p>
                <p><label>Product Name <input type="text" value="<?php echo htmlspecialchars($product['product_name']); ?>" disabled></label></p>
                <p><label>Unit Price <input type="text" value="<?php echo htmlspecialchars(number_format((float)$product['price'], 2)); ?>" disabled></label></p>
                <p><label>Quantity <input type="number" name="quantity" value="1" required></label></p>
                <p><input type="submit" value="Add to Basket"></p>
            </form>
        <?php } ?>
        <p><a href="products.php">Back to Products</a></p>
    </section>
</main>
<?php require_once 'footer.inc.php'; ?>
</body>
</html>
