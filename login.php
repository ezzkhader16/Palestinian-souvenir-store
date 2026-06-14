<?php
session_start();
require_once 'dbconfig.inc.php';

$error = '';
$email = '';

function safe_return_url($url) {
    if ($url === '' || preg_match('/[\r\n]/', $url)) {
        return false;
    }

    $parts = parse_url($url);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
        return false;
    }

    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $stmt = $pdo->prepare('SELECT user_id, first_name, last_name, email, password_hash, role FROM users WHERE email = :email');
    $stmt->bindValue(':email', $email);
    $stmt->execute();
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['logged_in'] = true;
        if (isset($_SESSION['return_to']) && safe_return_url($_SESSION['return_to'])) {
            $returnTo = $_SESSION['return_to'];
            unset($_SESSION['return_to']);
            header('Location: ' . $returnTo);
            exit;
        }
        unset($_SESSION['return_to']);
        header('Location: products.php');
        exit;
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
</head>
<body>
<?php require_once 'layout.inc.php'; ?>
<?php require_once 'header.inc.php'; ?>
<main>
    <section>
        <h2>Login</h2>
        <p>Sign in to continue shopping for Holy Land Sun gifts.</p>
        <?php if ($error !== '') { ?><p><?php echo htmlspecialchars($error); ?></p><?php } ?>
        <form method="post" action="login.php">
            <fieldset>
                <legend>Customer Login</legend>
                <p><input type="email" name="email" placeholder="Email Address" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required></p>
                <p><input type="password" name="password" placeholder="Password" required></p>
            </fieldset>
            <p><input type="submit" value="Login"></p>
        </form>
    </section>
</main>
<?php require_once 'footer.inc.php'; ?>
</body>
</html>
