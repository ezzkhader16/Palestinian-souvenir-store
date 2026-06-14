<?php
session_start();
require_once 'dbconfig.inc.php';
require_once 'Product.class.php';

if (isset($_GET['reset'])) {
    unset($_SESSION['product_search_state']);
    header('Location: products.php');
    exit;
}

$state = array(
    'name' => '',
    'max_price' => '',
    'category' => '',
    'sort_col' => 'product_id',
    'sort_dir' => 'ASC',
    'current_page' => 1,
    'per_page' => 5
);

if (isset($_SESSION['product_search_state'])) {
    $saved = json_decode($_SESSION['product_search_state'], true);
    if (is_array($saved)) {
        foreach ($state as $key => $value) {
            if (isset($saved[$key])) {
                $state[$key] = $saved[$key];
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $state['name'] = isset($_POST['name']) ? trim($_POST['name']) : '';
    $state['max_price'] = isset($_POST['max_price']) ? trim($_POST['max_price']) : '';
    $state['category'] = isset($_POST['category']) ? trim($_POST['category']) : '';
    $state['current_page'] = 1;
}

foreach (array('name', 'max_price', 'category') as $filterKey) {
    if (isset($_GET[$filterKey])) {
        $state[$filterKey] = trim($_GET[$filterKey]);
    }
}
if (isset($_GET['sort_col'])) {
    $allowedSort = array('product_id', 'price', 'category');
    if (in_array($_GET['sort_col'], $allowedSort)) {
        if (isset($_GET['sort_dir']) && ($_GET['sort_dir'] === 'ASC' || $_GET['sort_dir'] === 'DESC')) {
            $state['sort_col'] = $_GET['sort_col'];
            $state['sort_dir'] = $_GET['sort_dir'];
        } elseif ($state['sort_col'] === $_GET['sort_col']) {
            $state['sort_dir'] = ($state['sort_dir'] === 'ASC') ? 'DESC' : 'ASC';
        } else {
            $state['sort_col'] = $_GET['sort_col'];
            $state['sort_dir'] = 'ASC';
        }
    }
}
if (isset($_GET['page']) && ctype_digit($_GET['page']) && (int)$_GET['page'] > 0) {
    $state['current_page'] = (int)$_GET['page'];
}
if (isset($_GET['per_page']) && in_array((int)$_GET['per_page'], array(0, 5, 10, 15, 20))) {
    $newPerPage = (int)$_GET['per_page'];
    if ($newPerPage !== (int)$state['per_page']) {
        $state['current_page'] = 1;
    }
    $state['per_page'] = $newPerPage;
}
if ($state['sort_dir'] !== 'ASC' && $state['sort_dir'] !== 'DESC') {
    $state['sort_dir'] = 'ASC';
}
if (!in_array($state['sort_col'], array('product_id', 'price', 'category'))) {
    $state['sort_col'] = 'product_id';
}

$_SESSION['product_search_state'] = json_encode($state);

$catStmt = $pdo->prepare('SELECT DISTINCT category FROM products ORDER BY category ASC');
$catStmt->execute();
$categories = $catStmt->fetchAll();

$maxPriceFilter = '';
$maxPriceValue = 0;
if ($state['max_price'] !== '' && is_numeric($state['max_price'])) {
    $maxPriceFilter = $state['max_price'];
    $maxPriceValue = $state['max_price'];
} else {
    $state['max_price'] = '';
}

$countStmt = $pdo->prepare('SELECT COUNT(*) AS total FROM products WHERE (:name_filter = \'\' OR LOWER(product_name) LIKE :name_value) AND (:max_price_filter = \'\' OR price <= :max_price_value) AND (:category_filter = \'\' OR category = :category_value)');
$countStmt->bindValue(':name_filter', $state['name']);
$countStmt->bindValue(':name_value', '%' . strtolower($state['name']) . '%');
$countStmt->bindValue(':max_price_filter', $maxPriceFilter);
$countStmt->bindValue(':max_price_value', $maxPriceValue);
$countStmt->bindValue(':category_filter', $state['category']);
$countStmt->bindValue(':category_value', $state['category']);
$countStmt->execute();
$totalRows = (int)$countStmt->fetchColumn();

$perPage = (int)$state['per_page'];
if ($perPage === 0) {
    $totalPages = 1;
    $offset = 0;
} else {
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    if ($state['current_page'] > $totalPages) {
        $state['current_page'] = $totalPages;
    }
    $offset = ((int)$state['current_page'] - 1) * $perPage;
}

if ($perPage === 0) {
    if ($state['sort_col'] === 'price' && $state['sort_dir'] === 'DESC') {
        $stmt = $pdo->prepare('SELECT product_id AS productId, product_name AS productName, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo AS defaultPhoto FROM products WHERE (:name_filter = \'\' OR LOWER(product_name) LIKE :name_value) AND (:max_price_filter = \'\' OR price <= :max_price_value) AND (:category_filter = \'\' OR category = :category_value) ORDER BY price DESC');
    } elseif ($state['sort_col'] === 'price') {
        $stmt = $pdo->prepare('SELECT product_id AS productId, product_name AS productName, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo AS defaultPhoto FROM products WHERE (:name_filter = \'\' OR LOWER(product_name) LIKE :name_value) AND (:max_price_filter = \'\' OR price <= :max_price_value) AND (:category_filter = \'\' OR category = :category_value) ORDER BY price ASC');
    } elseif ($state['sort_col'] === 'category' && $state['sort_dir'] === 'DESC') {
        $stmt = $pdo->prepare('SELECT product_id AS productId, product_name AS productName, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo AS defaultPhoto FROM products WHERE (:name_filter = \'\' OR LOWER(product_name) LIKE :name_value) AND (:max_price_filter = \'\' OR price <= :max_price_value) AND (:category_filter = \'\' OR category = :category_value) ORDER BY category DESC');
    } elseif ($state['sort_col'] === 'category') {
        $stmt = $pdo->prepare('SELECT product_id AS productId, product_name AS productName, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo AS defaultPhoto FROM products WHERE (:name_filter = \'\' OR LOWER(product_name) LIKE :name_value) AND (:max_price_filter = \'\' OR price <= :max_price_value) AND (:category_filter = \'\' OR category = :category_value) ORDER BY category ASC');
    } elseif ($state['sort_dir'] === 'DESC') {
        $stmt = $pdo->prepare('SELECT product_id AS productId, product_name AS productName, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo AS defaultPhoto FROM products WHERE (:name_filter = \'\' OR LOWER(product_name) LIKE :name_value) AND (:max_price_filter = \'\' OR price <= :max_price_value) AND (:category_filter = \'\' OR category = :category_value) ORDER BY product_id DESC');
    } else {
        $stmt = $pdo->prepare('SELECT product_id AS productId, product_name AS productName, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo AS defaultPhoto FROM products WHERE (:name_filter = \'\' OR LOWER(product_name) LIKE :name_value) AND (:max_price_filter = \'\' OR price <= :max_price_value) AND (:category_filter = \'\' OR category = :category_value) ORDER BY product_id ASC');
    }
} else {
    if ($state['sort_col'] === 'price' && $state['sort_dir'] === 'DESC') {
        $stmt = $pdo->prepare('SELECT product_id AS productId, product_name AS productName, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo AS defaultPhoto FROM products WHERE (:name_filter = \'\' OR LOWER(product_name) LIKE :name_value) AND (:max_price_filter = \'\' OR price <= :max_price_value) AND (:category_filter = \'\' OR category = :category_value) ORDER BY price DESC LIMIT :limit_value OFFSET :offset_value');
    } elseif ($state['sort_col'] === 'price') {
        $stmt = $pdo->prepare('SELECT product_id AS productId, product_name AS productName, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo AS defaultPhoto FROM products WHERE (:name_filter = \'\' OR LOWER(product_name) LIKE :name_value) AND (:max_price_filter = \'\' OR price <= :max_price_value) AND (:category_filter = \'\' OR category = :category_value) ORDER BY price ASC LIMIT :limit_value OFFSET :offset_value');
    } elseif ($state['sort_col'] === 'category' && $state['sort_dir'] === 'DESC') {
        $stmt = $pdo->prepare('SELECT product_id AS productId, product_name AS productName, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo AS defaultPhoto FROM products WHERE (:name_filter = \'\' OR LOWER(product_name) LIKE :name_value) AND (:max_price_filter = \'\' OR price <= :max_price_value) AND (:category_filter = \'\' OR category = :category_value) ORDER BY category DESC LIMIT :limit_value OFFSET :offset_value');
    } elseif ($state['sort_col'] === 'category') {
        $stmt = $pdo->prepare('SELECT product_id AS productId, product_name AS productName, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo AS defaultPhoto FROM products WHERE (:name_filter = \'\' OR LOWER(product_name) LIKE :name_value) AND (:max_price_filter = \'\' OR price <= :max_price_value) AND (:category_filter = \'\' OR category = :category_value) ORDER BY category ASC LIMIT :limit_value OFFSET :offset_value');
    } elseif ($state['sort_dir'] === 'DESC') {
        $stmt = $pdo->prepare('SELECT product_id AS productId, product_name AS productName, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo AS defaultPhoto FROM products WHERE (:name_filter = \'\' OR LOWER(product_name) LIKE :name_value) AND (:max_price_filter = \'\' OR price <= :max_price_value) AND (:category_filter = \'\' OR category = :category_value) ORDER BY product_id DESC LIMIT :limit_value OFFSET :offset_value');
    } else {
        $stmt = $pdo->prepare('SELECT product_id AS productId, product_name AS productName, category, description, price, quantity, rating, photo1, photo2, photo3, default_photo AS defaultPhoto FROM products WHERE (:name_filter = \'\' OR LOWER(product_name) LIKE :name_value) AND (:max_price_filter = \'\' OR price <= :max_price_value) AND (:category_filter = \'\' OR category = :category_value) ORDER BY product_id ASC LIMIT :limit_value OFFSET :offset_value');
    }
}
$stmt->bindValue(':name_filter', $state['name']);
$stmt->bindValue(':name_value', '%' . strtolower($state['name']) . '%');
$stmt->bindValue(':max_price_filter', $maxPriceFilter);
$stmt->bindValue(':max_price_value', $maxPriceValue);
$stmt->bindValue(':category_filter', $state['category']);
$stmt->bindValue(':category_value', $state['category']);
if ($perPage !== 0) {
    $stmt->bindValue(':limit_value', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset_value', $offset, PDO::PARAM_INT);
}
$stmt->execute();
$products = array();
while ($product = $stmt->fetchObject('Product')) {
    $products[] = $product;
}
$_SESSION['product_search_state'] = json_encode($state);

function product_state_query($state, $overrides) {
    $query = array(
        'name' => $state['name'],
        'max_price' => $state['max_price'],
        'category' => $state['category'],
        'sort_col' => $state['sort_col'],
        'sort_dir' => $state['sort_dir'],
        'page' => $state['current_page'],
        'per_page' => $state['per_page']
    );
    foreach ($overrides as $key => $value) {
        $query[$key] = $value;
    }
    $parts = array();
    foreach ($query as $key => $value) {
        $parts[] = urlencode($key) . '=' . urlencode((string)$value);
    }
    return implode('&amp;', $parts);
}

function sort_link($state, $column, $label) {
    $direction = 'ASC';
    if ($state['sort_col'] === $column && $state['sort_dir'] === 'ASC') {
        $direction = 'DESC';
    }
    return '<a href="products.php?' . product_state_query($state, array('sort_col' => $column, 'sort_dir' => $direction, 'page' => 1)) . '">' . htmlspecialchars($label) . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Holy Land Sun - Products</title>
</head>
<body>
<p><a href="../index.html">Back to Assignments</a></p>
<?php require_once 'layout.inc.php'; ?>
<?php require_once 'header.inc.php'; ?>
<main>
    <section>
        <h2>Holy Land Sun Products</h2>
        <p>Authentic Palestinian treasures from Sebastya and Nablus, selected for heritage collectors and gift seekers.</p>
        <section>
            <h3>Test Accounts</h3>
            <p>Employee:<br>
            Email: fares@gmail.com<br>
            Password: emp1234</p>
            <p>Customer:<br>
            Email: omar@gmail.com<br>
            Password: customer1234</p>
        </section>
        <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && $_SESSION['role'] === 'Employee') { ?>
            <p><a href="add.php">Add Product</a></p>
        <?php } ?>
        <form method="post" action="products.php">
            <fieldset>
                <legend>Advanced Product Search</legend>
                <p><input type="text" name="name" placeholder="Product Name" value="<?php echo htmlspecialchars($state['name'], ENT_QUOTES, 'UTF-8'); ?>"></p>
                <p><input type="number" name="max_price" step="0.01" placeholder="Maximum Price" value="<?php echo htmlspecialchars($state['max_price'], ENT_QUOTES, 'UTF-8'); ?>"></p>
                <p><label>Category
                    <select name="category">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat) { ?>
                            <option value="<?php echo htmlspecialchars($cat['category'], ENT_QUOTES, 'UTF-8'); ?>" <?php if ($state['category'] === $cat['category']) echo 'selected'; ?>><?php echo htmlspecialchars($cat['category']); ?></option>
                        <?php } ?>
                    </select>
                </label></p>
                <p><input type="submit" value="Filter"> <a href="products.php?reset=1">Reset / Show All</a></p>
            </fieldset>
        </form>
        <form method="get" action="products.php">
            <input type="hidden" name="name" value="<?php echo htmlspecialchars($state['name'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="max_price" value="<?php echo htmlspecialchars($state['max_price'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="category" value="<?php echo htmlspecialchars($state['category'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="sort_col" value="<?php echo htmlspecialchars($state['sort_col'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="sort_dir" value="<?php echo htmlspecialchars($state['sort_dir'], ENT_QUOTES, 'UTF-8'); ?>">
            <p><label>Records per page
                <select name="per_page">
                    <?php foreach (array(5, 10, 15, 20) as $option) { ?>
                        <option value="<?php echo $option; ?>" <?php if ((int)$state['per_page'] === $option) echo 'selected'; ?>><?php echo $option; ?></option>
                    <?php } ?>
                    <option value="0" <?php if ((int)$state['per_page'] === 0) echo 'selected'; ?>>All</option>
                </select>
            </label>
            <input type="submit" value="Set"></p>
        </form>
        <table border="1">
            <tr>
                <th>Product Image</th>
                <th><?php echo sort_link($state, 'product_id', 'Product ID'); ?></th>
                <th>Product Name</th>
                <th><?php echo sort_link($state, 'category', 'Category'); ?></th>
                <th><?php echo sort_link($state, 'price', 'Price'); ?></th>
                <th>Quantity</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($products as $product) { echo $product->displayInTable(); } ?>
        </table>
        <p>Page <?php echo htmlspecialchars($state['current_page']); ?> of <?php echo htmlspecialchars($totalPages); ?></p>
        <p>
            <?php if ((int)$state['current_page'] > 1) { ?>
                <a href="products.php?<?php echo product_state_query($state, array('page' => ((int)$state['current_page'] - 1))); ?>">Previous</a>
            <?php } ?>
            <?php if ((int)$state['current_page'] < $totalPages) { ?>
                <a href="products.php?<?php echo product_state_query($state, array('page' => ((int)$state['current_page'] + 1))); ?>">Next</a>
            <?php } ?>
        </p>
    </section>
</main>
<?php require_once 'footer.inc.php'; ?>
</body>
</html>
