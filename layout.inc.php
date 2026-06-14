<?php
$headerNavItems = array(
    array('href' => 'products.php', 'label' => 'Products'),
    array('href' => 'contact.php', 'label' => 'Contact Us')
);
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    $headerNavItems[] = array('href' => 'register.php', 'label' => 'Register');
    $headerNavItems[] = array('href' => 'login.php', 'label' => 'Login');
} else {
    $headerNavItems[] = array('href' => 'logout.php', 'label' => 'Logout');
}
$headerNavItems[] = array('href' => 'basket.php', 'label' => 'Basket');

$headerUserInfo = '';
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    $headerUserInfo = 'Logged in as ' . htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name'], ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars($_SESSION['role'], ENT_QUOTES, 'UTF-8') . ')';
}
?>
