<?php
session_start();
require_once 'dbconfig.inc.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'Employee') {
    $_SESSION['return_to'] = isset($_SERVER['REQUEST_URI']) ? basename($_SERVER['REQUEST_URI']) : 'products.php';
    header('Location: login.php');
    exit;
}

$errors = array();
$updated = false;
$id = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['product_id']) ? trim($_POST['product_id']) : '';
} else {
    $id = isset($_GET['id']) ? trim($_GET['id']) : '';
}

if ($id === '' || !ctype_digit($id)) {
    $errors[] = 'Product ID is missing or invalid.';
}

if (count($errors) === 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $price = isset($_POST['price']) ? trim($_POST['price']) : '';
    $quantity = isset($_POST['quantity']) ? trim($_POST['quantity']) : '';
    $defaultPhoto = isset($_POST['default_photo']) ? trim($_POST['default_photo']) : '';
    if ($description === '') $errors[] = 'Description is required.';
    if ($price === '' || !is_numeric($price) || (float)$price <= 0) $errors[] = 'Price must be a positive value.';
    if ($quantity === '' || !ctype_digit($quantity)) $errors[] = 'Quantity must be a non-negative integer.';

    $stmt = $pdo->prepare('SELECT product_id, product_name, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo FROM products WHERE product_id = :product_id');
    $stmt->bindValue(':product_id', $id);
    $stmt->execute();
    $product = $stmt->fetch();
    if (!$product) {
        $errors[] = 'Product was not found.';
    } else {
        $photos = array($product['photo1'], $product['photo2'], $product['photo3']);
        if (!in_array($defaultPhoto, $photos)) {
            $errors[] = 'Default Photo is invalid.';
        }
    }

    if (count($errors) === 0) {
        for ($i = 1; $i <= 3; $i++) {
            $field = 'photo' . $i;
            if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
                $info = getimagesize($_FILES[$field]['tmp_name']);
                if ($info === false || !isset($info['mime']) || $info['mime'] !== 'image/jpeg') {
                    $errors[] = 'Replacement ' . $field . ' must be a JPEG file.';
                } else {
                    $filename = $id . '_' . $i . '.jpeg';
                    if (move_uploaded_file($_FILES[$field]['tmp_name'], 'images/' . $filename)) {
                        $product[$field] = $filename;
                    } else {
                        $errors[] = 'Replacement ' . $field . ' could not be saved.';
                    }
                }
            }
        }
    }
    if (count($errors) === 0) {
        if ($defaultPhoto !== $product['photo1'] && $defaultPhoto !== $product['photo2'] && $defaultPhoto !== $product['photo3']) {
            $defaultPhoto = $product['default_photo'];
        }
        $stmt = $pdo->prepare('UPDATE products SET description = :description, price = :price, quantity = :quantity, photo1 = :photo1, photo2 = :photo2, photo3 = :photo3, default_photo = :default_photo WHERE product_id = :product_id');
        $stmt->bindValue(':description', $description);
        $stmt->bindValue(':price', $price);
        $stmt->bindValue(':quantity', $quantity);
        $stmt->bindValue(':photo1', $product['photo1']);
        $stmt->bindValue(':photo2', $product['photo2']);
        $stmt->bindValue(':photo3', $product['photo3']);
        $stmt->bindValue(':default_photo', $defaultPhoto);
        $stmt->bindValue(':product_id', $id);
        $stmt->execute();
        $updated = true;
    }
}

$product = false;
if (count($errors) === 0 || $id !== '') {
    $stmt = $pdo->prepare('SELECT product_id, product_name, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo FROM products WHERE product_id = :product_id');
    $stmt->bindValue(':product_id', $id);
    $stmt->execute();
    $product = $stmt->fetch();
    if (!$product && count($errors) === 0) {
        $errors[] = 'Product was not found.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Product</title>
</head>
<body>
<?php require_once 'layout.inc.php'; ?>
<?php require_once 'header.inc.php'; ?>
<main>
    <section>
        <h2>Edit Product</h2>
        <p>Update the product details while keeping the Holy Land Sun catalog clear for customers.</p>
        <?php if ($updated) { ?><p>Product updated successfully.</p><?php } ?>
        <?php if (count($errors) > 0) { ?><ul><?php foreach ($errors as $error) { ?><li><?php echo htmlspecialchars($error); ?></li><?php } ?></ul><?php } ?>
        <?php if ($product) { ?>
            <form method="post" action="edit.php" enctype="multipart/form-data">
                <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['product_id']); ?>">
                <fieldset>
                    <legend>Product Details</legend>
                    <p><label>Product ID <input type="text" value="<?php echo htmlspecialchars($product['product_id']); ?>" disabled></label></p>
                    <p><label>Product Name <input type="text" value="<?php echo htmlspecialchars($product['product_name']); ?>" disabled></label></p>
                    <p><label>Category <select disabled><option selected><?php echo htmlspecialchars($product['category']); ?></option></select></label></p>
                    <p><label>Rating <input type="text" value="<?php echo htmlspecialchars($product['rating']); ?>" disabled></label></p>
                    <p><input type="number" step="0.01" name="price" placeholder="Price" value="<?php echo htmlspecialchars($product['price']); ?>" required></p>
                    <p><input type="number" name="quantity" placeholder="Quantity" value="<?php echo htmlspecialchars($product['quantity']); ?>" required></p>
                    <p><textarea name="description" placeholder="Description" required><?php echo htmlspecialchars($product['description']); ?></textarea></p>
                </fieldset>
                <fieldset>
                    <legend>Default Photo</legend>
                    <?php for ($i = 1; $i <= 3; $i++) { $field = 'photo' . $i; ?>
                        <label><input type="radio" name="default_photo" value="<?php echo htmlspecialchars($product[$field]); ?>" <?php if ($product['default_photo'] === $product[$field]) echo 'checked'; ?>> Photo <?php echo $i; ?></label>
                    <?php } ?>
                </fieldset>
                <fieldset>
                    <legend>Replace Photo</legend>
                    <p><label>Photo 1 <input type="file" name="photo1" accept="image/jpeg"></label></p>
                    <p><label>Photo 2 <input type="file" name="photo2" accept="image/jpeg"></label></p>
                    <p><label>Photo 3 <input type="file" name="photo3" accept="image/jpeg"></label></p>
                </fieldset>
                <p><input type="submit" value="Save Changes"></p>
            </form>
        <?php } ?>
        <p><a href="products.php">Back to Products</a></p>
    </section>
</main>
<?php require_once 'footer.inc.php'; ?>
</body>
</html>
