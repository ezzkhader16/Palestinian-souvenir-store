<?php
class Product {
    private $productId;
    private $productName;
    private $category;
    private $description;
    private $price;
    private $quantity;
    private $rating;
    private $photo1;
    private $photo2;
    private $photo3;
    private $defaultPhoto;

    public function __construct($productId = null, $productName = null, $category = null, $description = null, $price = null, $quantity = null, $rating = null, $photo1 = null, $photo2 = null, $photo3 = null, $defaultPhoto = null) {
        if (func_num_args() > 0) {
            $this->productId = $productId;
            $this->productName = $productName;
            $this->category = $category;
            $this->description = $description;
            $this->price = $price;
            $this->quantity = $quantity;
            $this->rating = $rating;
            $this->photo1 = $photo1;
            $this->photo2 = $photo2;
            $this->photo3 = $photo3;
            $this->defaultPhoto = $defaultPhoto;
        }
    }

    public function getProductId() { return $this->productId; }
    public function setProductId($productId) { $this->productId = $productId; }
    public function getProductName() { return $this->productName; }
    public function setProductName($productName) { $this->productName = $productName; }
    public function getCategory() { return $this->category; }
    public function setCategory($category) { $this->category = $category; }
    public function getDescription() { return $this->description; }
    public function setDescription($description) { $this->description = $description; }
    public function getPrice() { return $this->price; }
    public function setPrice($price) { $this->price = $price; }
    public function getQuantity() { return $this->quantity; }
    public function setQuantity($quantity) { $this->quantity = $quantity; }
    public function getRating() { return $this->rating; }
    public function setRating($rating) { $this->rating = $rating; }
    public function getPhoto1() { return $this->photo1; }
    public function setPhoto1($photo1) { $this->photo1 = $photo1; }
    public function getPhoto2() { return $this->photo2; }
    public function setPhoto2($photo2) { $this->photo2 = $photo2; }
    public function getPhoto3() { return $this->photo3; }
    public function setPhoto3($photo3) { $this->photo3 = $photo3; }
    public function getDefaultPhoto() { return $this->defaultPhoto; }
    public function setDefaultPhoto($defaultPhoto) { $this->defaultPhoto = $defaultPhoto; }

    private function h($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    public function displayInTable() {
        $id = $this->h($this->productId);
        $photo = $this->h($this->defaultPhoto);
        $html = '<tr>';
        $html .= '<td><img src="images/' . $photo . '" alt="' . $this->h($this->productName) . '" width="80" height="80"></td>';
        $html .= '<td><a href="view.php?id=' . $id . '">' . $id . '</a></td>';
        $html .= '<td>' . $this->h($this->productName) . '</td>';
        $html .= '<td>' . $this->h($this->category) . '</td>';
        $html .= '<td>' . $this->h(number_format((float)$this->price, 2)) . '</td>';
        $html .= '<td>' . $this->h($this->quantity) . '</td>';
        $html .= '<td>';
        $html .= '<a href="view.php?id=' . $id . '">View</a>';
        if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && isset($_SESSION['role']) && $_SESSION['role'] === 'Employee') {
            $html .= ' <a href="edit.php?id=' . $id . '">Edit</a>';
        } else {
            $html .= ' <a href="add_to_basket.php?id=' . $id . '">Add to Basket</a>';
        }
        $html .= '</td>';
        $html .= '</tr>';
        return $html;
    }

    public function displayProductPage($editMode = false) {
        $isEmployee = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && isset($_SESSION['role']) && $_SESSION['role'] === 'Employee';
        $id = $this->h($this->productId);
        $canEdit = $isEmployee && $editMode;
        $disabledForEdit = $canEdit ? '' : ' disabled';
        $photoDisabled = $canEdit ? '' : ' disabled';
        $html = '<main>';
        $html .= '<article>';
        $html .= '<h2>' . $this->h($this->productName) . '</h2>';
        $html .= '<figure><img src="images/' . $this->h($this->defaultPhoto) . '" alt="' . $this->h($this->productName) . '" width="240" height="240"></figure>';
        if ($canEdit) {
            $html .= '<form method="post" action="edit.php" enctype="multipart/form-data">';
            $html .= '<input type="hidden" name="product_id" value="' . $id . '">';
        } elseif ($isEmployee) {
            $html .= '<form method="get" action="view.php">';
        } else {
            $html .= '<form method="get" action="add_to_basket.php">';
            $html .= '<input type="hidden" name="id" value="' . $id . '">';
        }
        $html .= '<p><label>Product ID <input type="text" value="' . $id . '" disabled></label></p>';
        $html .= '<p><label>Product Name <input type="text" value="' . $this->h($this->productName) . '" disabled></label></p>';
        $html .= '<p><label>Category <select disabled><option selected>' . $this->h($this->category) . '</option></select></label></p>';
        $html .= '<p><label>Description <textarea name="description"' . $disabledForEdit . '>' . $this->h($this->description) . '</textarea></label></p>';
        $html .= '<p><label>Price <input type="number" name="price" step="0.01" value="' . $this->h($this->price) . '"' . $disabledForEdit . '></label></p>';
        $html .= '<p><label>Quantity <input type="number" name="quantity" value="' . $this->h($this->quantity) . '"' . $disabledForEdit . '></label></p>';
        $html .= '<p><label>Rating <input type="text" value="' . $this->h($this->rating) . '" disabled></label></p>';
        $html .= '<fieldset><legend>Photos</legend>';
        $photos = array('photo1' => 'Photo 1', 'photo2' => 'Photo 2', 'photo3' => 'Photo 3');
        foreach ($photos as $field => $label) {
            $filename = $this->$field;
            $checked = ($filename === $this->defaultPhoto) ? ' checked' : '';
            $html .= '<label><input type="radio" name="default_photo" value="' . $this->h($filename) . '"' . $checked . $photoDisabled . '> ' . $label . '</label> ';
        }
        $html .= '</fieldset>';
        if ($canEdit) {
            $html .= '<p><input type="submit" value="Save Changes"></p>';
        } else {
            $html .= '<p><a href="products.php">Back to Products</a></p>';
            if (!$isEmployee) {
                $html .= '<p><input type="submit" value="Add to Basket"></p>';
            }
        }
        $html .= '</form>';
        $html .= '</article>';
        $html .= '</main>';
        return $html;
    }
}
?>
