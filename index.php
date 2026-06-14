<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Holy Land Sun - Assignment 2</title>
</head>
<body>
<?php require_once 'layout.inc.php'; ?>
<?php require_once 'header.inc.php'; ?>
<main>
    <section>
        <h2>Student Information</h2>
        <p>Student ID: 1232040</p>
        <p>Student Name: EzzAldin Amjad</p>
    </section>
    <section>
        <h2>Application Link</h2>
        <p>Discover authentic Palestinian treasures handcrafted with passion and tradition from Sebastya and Nablus.</p>
        <p><a href="products.php">Open Products Page</a></p>
    </section>
    <section>
        <h2>Testing Accounts</h2>
        <table border="1">
            <tr>
                <th>Role</th>
                <th>Email</th>
                <th>Password</th>
            </tr>
            <tr>
                <td>Customer</td>
                <td>customer1@example.com</td>
                <td>password</td>
            </tr>
            <tr>
                <td>Customer</td>
                <td>customer2@example.com</td>
                <td>password</td>
            </tr>
            <tr>
                <td>Employee</td>
                <td>employee1@example.com</td>
                <td>password</td>
            </tr>
        </table>
    </section>
</main>
<?php require_once 'footer.inc.php'; ?>
</body>
</html>
