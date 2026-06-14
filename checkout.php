<?php
session_start();
require_once 'dbconfig.inc.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    $_SESSION['return_to'] = 'checkout.php';
    header('Location: login.php');
    exit;
}
if (!isset($_SESSION['basket']) || count($_SESSION['basket']) === 0) {
    header('Location: basket.php');
    exit;
}

$errors = array();
$confirmationId = '';
$basket = $_SESSION['basket'];
$total = 0;
foreach ($basket as $item) {
    $total += (float)$item['unit_price'] * (int)$item['quantity'];
}

function generate_order_code() {
    $id = (string)mt_rand(1, 9);
    for ($i = 0; $i < 9; $i++) {
        $id .= (string)mt_rand(0, 9);
    }
    return $id;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cardholder = isset($_POST['cardholder']) ? trim($_POST['cardholder']) : '';
    $cardNumber = isset($_POST['card_number']) ? trim($_POST['card_number']) : '';
    $expiryMonth = isset($_POST['expiry_month']) ? trim($_POST['expiry_month']) : '';
    $expiryYear = isset($_POST['expiry_year']) ? trim($_POST['expiry_year']) : '';
    $cvv = isset($_POST['cvv']) ? trim($_POST['cvv']) : '';
    $currentYear = (int)date('Y');
    if ($cardholder === '') $errors[] = 'Cardholder Name is required.';
    if (!ctype_digit($cardNumber) || strlen($cardNumber) !== 16) $errors[] = 'Card Number must contain 16 digits.';
    if (!ctype_digit($expiryMonth) || (int)$expiryMonth < 1 || (int)$expiryMonth > 12) $errors[] = 'Expiry Month is invalid.';
    if (!ctype_digit($expiryYear) || (int)$expiryYear < $currentYear || (int)$expiryYear > $currentYear + 10) $errors[] = 'Expiry Year is invalid.';
    if (!ctype_digit($cvv) || strlen($cvv) !== 3) $errors[] = 'CVV must contain 3 digits.';

    if (count($errors) === 0) {
        do {
            $confirmationId = generate_order_code();
            $stmt = $pdo->prepare('SELECT order_id FROM orders WHERE order_public_id = :order_public_id');
            $stmt->bindValue(':order_public_id', $confirmationId);
            $stmt->execute();
        } while ($stmt->fetch());

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO orders (order_public_id, user_id, order_total, order_date) VALUES (:order_public_id, :user_id, :order_total, NOW())');
            $stmt->bindValue(':order_public_id', $confirmationId);
            $stmt->bindValue(':user_id', $_SESSION['user_id']);
            $stmt->bindValue(':order_total', $total);
            $stmt->execute();
            $orderId = $pdo->lastInsertId();
            foreach ($basket as $item) {
                $stmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total) VALUES (:order_id, :product_id, :product_name, :unit_price, :quantity, :line_total)');
                $lineTotal = (float)$item['unit_price'] * (int)$item['quantity'];
                $stmt->bindValue(':order_id', $orderId);
                $stmt->bindValue(':product_id', $item['product_id']);
                $stmt->bindValue(':product_name', $item['product_name']);
                $stmt->bindValue(':unit_price', $item['unit_price']);
                $stmt->bindValue(':quantity', $item['quantity']);
                $stmt->bindValue(':line_total', $lineTotal);
                $stmt->execute();
            }
            $pdo->commit();
            unset($_SESSION['basket']);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $confirmationId = '';
            $errors[] = 'Order could not be placed.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout</title>
</head>
<body>
<?php require_once 'layout.inc.php'; ?>
<?php require_once 'header.inc.php'; ?>
<main>
    <section>
        <h2>Checkout</h2>
        <p>Review your basket and place your Holy Land Sun order.</p>
        <?php if ($confirmationId !== '' && count($errors) === 0) { ?>
            <p>Order placed successfully.</p>
            <p>Order ID: <?php echo htmlspecialchars($confirmationId); ?></p>
            <p>Order Total: <?php echo htmlspecialchars(number_format($total, 2)); ?></p>
            <p><a href="products.php">Back to Products</a></p>
        <?php } else { ?>
            <?php if (count($errors) > 0) { ?><ul><?php foreach ($errors as $error) { ?><li><?php echo htmlspecialchars($error); ?></li><?php } ?></ul><?php } ?>
            <table border="1">
                <tr>
                    <th>Product Image</th>
                    <th>Product Name</th>
                    <th>Unit Price</th>
                    <th>Quantity</th>
                    <th>Line Total</th>
                </tr>
                <?php foreach ($basket as $item) { $lineTotal = (float)$item['unit_price'] * (int)$item['quantity']; ?>
                    <tr>
                        <td><img src="images/<?php echo htmlspecialchars($item['default_photo']); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>" width="80" height="80"></td>
                        <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                        <td><?php echo htmlspecialchars(number_format((float)$item['unit_price'], 2)); ?></td>
                        <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                        <td><?php echo htmlspecialchars(number_format($lineTotal, 2)); ?></td>
                    </tr>
                <?php } ?>
            </table>
            <p>Basket Total: <?php echo htmlspecialchars(number_format($total, 2)); ?></p>
            <form method="post" action="checkout.php">
                <fieldset>
                    <legend>Credit Card Information</legend>
                    <p><input type="text" name="cardholder" placeholder="Cardholder Name" required></p>
                    <p><input type="text" name="card_number" placeholder="Card Number" required></p>
                    <p><label>Expiry Month
                        <select name="expiry_month" required>
                            <?php for ($m = 1; $m <= 12; $m++) { $month = str_pad((string)$m, 2, '0', STR_PAD_LEFT); ?>
                                <option value="<?php echo $month; ?>"><?php echo $month; ?></option>
                            <?php } ?>
                        </select>
                    </label></p>
                    <p><label>Expiry Year
                        <select name="expiry_year" required>
                            <?php for ($y = (int)date('Y'); $y <= (int)date('Y') + 10; $y++) { ?>
                                <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                            <?php } ?>
                        </select>
                    </label></p>
                    <p><input type="text" name="cvv" placeholder="CVV" required></p>
                </fieldset>
                <p><input type="submit" value="Place Order"></p>
            </form>
        <?php } ?>
    </section>
</main>
<?php require_once 'footer.inc.php'; ?>
</body>
</html>
