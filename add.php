<?php
session_start();
require_once 'dbconfig.inc.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'Employee') {
    $_SESSION['return_to'] = 'add.php';
    header('Location: login.php');
    exit;
}

$categories = array('Heritage', 'Food', 'Antiques', 'Olive Wood', 'Embroidery', 'Books');
$errors = array();
$values = array('product_name' => '', 'category' => '', 'price' => '', 'quantity' => '', 'rating' => '', 'description' => '', 'default_photo' => '1');
$inserted = false;

function valid_jpeg_upload($field) {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    $info = getimagesize($_FILES[$field]['tmp_name']);
    return $info !== false && isset($info['mime']) && $info['mime'] === 'image/jpeg';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $value) {
        if (isset($_POST[$key])) {
            $values[$key] = trim($_POST[$key]);
        }
    }
    if ($values['product_name'] === '') $errors[] = 'Product Name is required.';
    if ($values['category'] === '' || !in_array($values['category'], $categories)) $errors[] = 'Category is required.';
    if ($values['price'] === '' || !is_numeric($values['price']) || (float)$values['price'] <= 0) $errors[] = 'Price must be a positive value.';
    if ($values['quantity'] === '' || !ctype_digit($values['quantity'])) $errors[] = 'Quantity must be a non-negative integer.';
    if ($values['rating'] === '' || !is_numeric($values['rating']) || (float)$values['rating'] < 1 || (float)$values['rating'] > 5) $errors[] = 'Rating must be between 1 and 5.';
    if ($values['description'] === '') $errors[] = 'Description is required.';
    if (!in_array($values['default_photo'], array('1', '2', '3'))) $errors[] = 'Default Photo is required.';
    foreach (array('photo1', 'photo2', 'photo3') as $field) {
        if (!valid_jpeg_upload($field)) {
            $errors[] = $field . ' must be a JPEG file.';
        }
    }

    if (count($errors) === 0) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO products (product_name, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo) VALUES (:product_name, :category, :description, :price, :quantity, :rating, :photo1, :photo2, :photo3, :default_photo)');
            $stmt->bindValue(':product_name', $values['product_name']);
            $stmt->bindValue(':category', $values['category']);
            $stmt->bindValue(':description', $values['description']);
            $stmt->bindValue(':price', $values['price']);
            $stmt->bindValue(':quantity', $values['quantity']);
            $stmt->bindValue(':rating', $values['rating']);
            $stmt->bindValue(':photo1', '');
            $stmt->bindValue(':photo2', '');
            $stmt->bindValue(':photo3', '');
            $stmt->bindValue(':default_photo', '');
            $stmt->execute();
            $productId = $pdo->lastInsertId();
            $photo1 = $productId . '_1.jpeg';
            $photo2 = $productId . '_2.jpeg';
            $photo3 = $productId . '_3.jpeg';
            $moved1 = move_uploaded_file($_FILES['photo1']['tmp_name'], 'images/' . $photo1);
            $moved2 = move_uploaded_file($_FILES['photo2']['tmp_name'], 'images/' . $photo2);
            $moved3 = move_uploaded_file($_FILES['photo3']['tmp_name'], 'images/' . $photo3);
            if ($moved1 && $moved2 && $moved3) {
                $defaultPhoto = ${'photo' . $values['default_photo']};
                $stmt = $pdo->prepare('UPDATE products SET photo1 = :photo1, photo2 = :photo2, photo3 = :photo3, default_photo = :default_photo WHERE product_id = :product_id');
                $stmt->bindValue(':photo1', $photo1);
                $stmt->bindValue(':photo2', $photo2);
                $stmt->bindValue(':photo3', $photo3);
                $stmt->bindValue(':default_photo', $defaultPhoto);
                $stmt->bindValue(':product_id', $productId);
                $stmt->execute();
                $pdo->commit();
                $inserted = true;
            } else {
                $pdo->rollBack();
                $errors[] = 'Product images could not be saved.';
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Product could not be inserted.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Product</title>
</head>
<body>
<?php require_once 'layout.inc.php'; ?>
<?php require_once 'header.inc.php'; ?>
<main>
    <section>
        <h2>Add Product</h2>
        <p>Add a Holy Land Sun item that fits the handmade heritage gift collection.</p>
        <?php if ($inserted) { ?>
            <p>Product inserted successfully.</p>
            <p><a href="products.php">Back to Products</a></p>
        <?php } else { ?>
            <?php if (count($errors) > 0) { ?><ul><?php foreach ($errors as $error) { ?><li><?php echo htmlspecialchars($error); ?></li><?php } ?></ul><?php } ?>
            <form method="post" action="add.php" enctype="multipart/form-data">
                <fieldset>
                    <legend>Product Details</legend>
                    <p><input type="text" name="product_name" placeholder="Product Name" value="<?php echo htmlspecialchars($values['product_name'], ENT_QUOTES, 'UTF-8'); ?>" required></p>
                    <p><label>Category
                        <select name="category" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category) { ?>
                                <option value="<?php echo htmlspecialchars($category); ?>" <?php if ($values['category'] === $category) echo 'selected'; ?>><?php echo htmlspecialchars($category); ?></option>
                            <?php } ?>
                        </select>
                    </label></p>
                    <p><input type="number" step="0.01" name="price" placeholder="Price" value="<?php echo htmlspecialchars($values['price'], ENT_QUOTES, 'UTF-8'); ?>" required></p>
                    <p><input type="number" name="quantity" placeholder="Quantity" value="<?php echo htmlspecialchars($values['quantity'], ENT_QUOTES, 'UTF-8'); ?>" required></p>
                    <p><input type="number" step="0.1" name="rating" placeholder="Rating" value="<?php echo htmlspecialchars($values['rating'], ENT_QUOTES, 'UTF-8'); ?>" required></p>
                    <p><textarea name="description" placeholder="Description" required><?php echo htmlspecialchars($values['description'], ENT_QUOTES, 'UTF-8'); ?></textarea></p>
                </fieldset>
                <fieldset>
                    <legend>Product Photos</legend>
                    <p><label>Photo 1 <input type="file" name="photo1" accept="image/jpeg" required></label></p>
                    <p><label>Photo 2 <input type="file" name="photo2" accept="image/jpeg" required></label></p>
                    <p><label>Photo 3 <input type="file" name="photo3" accept="image/jpeg" required></label></p>
                </fieldset>
                <fieldset>
                    <legend>Default Photo</legend>
                    <label><input type="radio" name="default_photo" value="1" <?php if ($values['default_photo'] === '1') echo 'checked'; ?>> Photo 1</label>
                    <label><input type="radio" name="default_photo" value="2" <?php if ($values['default_photo'] === '2') echo 'checked'; ?>> Photo 2</label>
                    <label><input type="radio" name="default_photo" value="3" <?php if ($values['default_photo'] === '3') echo 'checked'; ?>> Photo 3</label>
                </fieldset>
                <p><input type="submit" value="Insert"></p>
            </form>
        <?php } ?>
    </section>
</main>
<?php require_once 'footer.inc.php'; ?>
</body>
</html>
