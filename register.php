<?php
session_start();
require_once 'dbconfig.inc.php';

$errors = array();
$values = array(
    'first_name' => '', 'last_name' => '', 'email' => '', 'mobile' => '',
    'date_of_birth' => '', 'flat_no' => '', 'street' => '', 'city' => '',
    'country' => '', 'postal_code' => '', 'role' => 'Customer'
);
$newUserId = '';

function field_value($values, $name) {
    return htmlspecialchars($values[$name], ENT_QUOTES, 'UTF-8');
}

function generate_ten_digit_id() {
    $id = (string)mt_rand(1, 9);
    for ($i = 0; $i < 9; $i++) {
        $id .= (string)mt_rand(0, 9);
    }
    return $id;
}

function valid_date_of_birth($dateOfBirth, &$age) {
    $dob = DateTime::createFromFormat('!Y-m-d', $dateOfBirth);
    $dobErrors = DateTime::getLastErrors();
    if ($dob === false || ($dobErrors !== false && ($dobErrors['warning_count'] > 0 || $dobErrors['error_count'] > 0))) {
        return false;
    }

    $today = new DateTime('today');
    if ($dob >= $today) {
        return false;
    }

    $age = $dob->diff($today)->y;
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $value) {
        if (isset($_POST[$key])) {
            $values[$key] = trim($_POST[$key]);
        }
    }
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    $required = array('first_name', 'last_name', 'email', 'mobile', 'date_of_birth', 'street', 'city', 'country', 'postal_code');
    foreach ($required as $field) {
        if ($values[$field] === '') {
            $errors[] = str_replace('_', ' ', $field) . ' is required.';
        }
    }
    if ($password === '') {
        $errors[] = 'Password is required.';
    }
    if ($confirmPassword === '') {
        $errors[] = 'Confirm Password is required.';
    }
    if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email must be valid.';
    }
    if ($values['postal_code'] !== '' && (!ctype_digit($values['postal_code']) || strlen($values['postal_code']) !== 6)) {
        $errors[] = 'Postal code must contain exactly 6 numeric digits.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and Confirm Password must match.';
    }
    if ($values['role'] !== 'Customer' && $values['role'] !== 'Employee') {
        $values['role'] = 'Customer';
    }
    if ($values['date_of_birth'] !== '') {
        $age = 0;
        if (!valid_date_of_birth($values['date_of_birth'], $age)) {
            $errors[] = 'Date of birth must be a valid date in the past.';
        } elseif ($age < 18) {
            $errors[] = 'User must be at least 18 years old.';
        }
    }
    if ($values['email'] !== '') {
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = :email');
        $stmt->bindValue(':email', $values['email']);
        $stmt->execute();
        if ($stmt->fetch()) {
            $errors[] = 'Email already exists.';
        }
    }

    if (count($errors) === 0) {
        do {
            $newUserId = generate_ten_digit_id();
            $stmt = $pdo->prepare('SELECT user_id FROM users WHERE user_id = :user_id');
            $stmt->bindValue(':user_id', $newUserId);
            $stmt->execute();
        } while ($stmt->fetch());

        $stmt = $pdo->prepare('INSERT INTO users (user_id, first_name, last_name, email, mobile, date_of_birth, flat_no, street, city, country, postal_code, password_hash, role) VALUES (:user_id, :first_name, :last_name, :email, :mobile, :date_of_birth, :flat_no, :street, :city, :country, :postal_code, :password_hash, :role)');
        $stmt->bindValue(':user_id', $newUserId);
        $stmt->bindValue(':first_name', $values['first_name']);
        $stmt->bindValue(':last_name', $values['last_name']);
        $stmt->bindValue(':email', $values['email']);
        $stmt->bindValue(':mobile', $values['mobile']);
        $stmt->bindValue(':date_of_birth', $values['date_of_birth']);
        $stmt->bindValue(':flat_no', $values['flat_no']);
        $stmt->bindValue(':street', $values['street']);
        $stmt->bindValue(':city', $values['city']);
        $stmt->bindValue(':country', $values['country']);
        $stmt->bindValue(':postal_code', $values['postal_code']);
        $stmt->bindValue(':password_hash', password_hash($password, PASSWORD_DEFAULT));
        $stmt->bindValue(':role', $values['role']);
        $stmt->execute();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
</head>
<body>
<?php require_once 'layout.inc.php'; ?>
<?php require_once 'header.inc.php'; ?>
<main>
<?php if ($newUserId !== '' && count($errors) === 0) { ?>
    <section>
        <h2>Registration Successful</h2>
        <p>Your User ID is <?php echo htmlspecialchars($newUserId); ?></p>
        <p><a href="login.php">Login</a></p>
    </section>
<?php } else { ?>
    <section>
        <h2>User Registration</h2>
        <p>Create an account to order handmade gifts from Sebastya and Nablus.</p>
        <?php if (count($errors) > 0) { ?>
            <ul>
            <?php foreach ($errors as $error) { ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php } ?>
            </ul>
        <?php } ?>
        <form method="post" action="register.php">
            <fieldset>
                <legend>Personal Information</legend>
                <p><input type="text" name="first_name" placeholder="First Name" value="<?php echo field_value($values, 'first_name'); ?>" required></p>
                <p><input type="text" name="last_name" placeholder="Last Name" value="<?php echo field_value($values, 'last_name'); ?>" required></p>
                <p><input type="email" name="email" placeholder="Email Address" value="<?php echo field_value($values, 'email'); ?>" required></p>
                <p><input type="text" name="mobile" placeholder="Mobile Number" value="<?php echo field_value($values, 'mobile'); ?>" required></p>
                <p><label>Date of Birth <input type="date" name="date_of_birth" value="<?php echo field_value($values, 'date_of_birth'); ?>" required></label></p>
            </fieldset>
            <fieldset>
                <legend>Address</legend>
                <p><input type="text" name="flat_no" placeholder="Flat / Unit No" value="<?php echo field_value($values, 'flat_no'); ?>"></p>
                <p><input type="text" name="street" placeholder="Street Name and No" value="<?php echo field_value($values, 'street'); ?>" required></p>
                <p><input type="text" name="city" placeholder="City" value="<?php echo field_value($values, 'city'); ?>" required></p>
                <p><input type="text" name="country" placeholder="Country" value="<?php echo field_value($values, 'country'); ?>" required></p>
                <p><input type="text" name="postal_code" placeholder="Postal Code" value="<?php echo field_value($values, 'postal_code'); ?>" required></p>
            </fieldset>
            <fieldset>
                <legend>Account</legend>
                <p><input type="password" name="password" placeholder="Password" required></p>
                <p><input type="password" name="confirm_password" placeholder="Confirm Password" required></p>
                <p>
                    <label><input type="radio" name="role" value="Customer" <?php if ($values['role'] === 'Customer') echo 'checked'; ?>> Customer</label>
                    <label><input type="radio" name="role" value="Employee" <?php if ($values['role'] === 'Employee') echo 'checked'; ?>> Employee</label>
                </p>
            </fieldset>
            <p><input type="submit" value="Register"></p>
        </form>
    </section>
<?php } ?>
</main>
<?php require_once 'footer.inc.php'; ?>
</body>
</html>
