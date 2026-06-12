<?php
require_once 'config.php';

// Insert new category if not exists
$cat_id = 12;
mysqli_query($conn, "INSERT IGNORE INTO food_categories (category_id, category_name, display_order, icon) VALUES (12, 'Indian Breads', 12, '🫓')");

// Insert items
$items = [
    [110, 12, 'Tandoori Naan', 'Traditional Indian flatbread baked in a tandoor', 40, 1, 1, 'images/tandoori_naan.jpg'],
    [111, 12, 'Butter Cheese Naan', 'Soft naan stuffed with melting cheese and glazed with butter', 80, 1, 1, 'images/butter_cheese_naan.jpg'],
    [112, 12, 'Fulka Roti', 'Soft, thin Indian whole wheat flatbread', 20, 1, 0, 'images/fulka_roti.jpg']
];

foreach ($items as $item) {
    $menu_id = $item[0];
    $cat_id = $item[1];
    $name = mysqli_real_escape_string($conn, $item[2]);
    $desc = mysqli_real_escape_string($conn, $item[3]);
    $price = $item[4];
    $veg = $item[5];
    $best = $item[6];
    $img = mysqli_real_escape_string($conn, $item[7]);

    mysqli_query($conn, "INSERT IGNORE INTO restaurant_menu (menu_id, category_id, item_name, description, price, is_vegetarian, is_bestseller, image_url) VALUES ($menu_id, $cat_id, '$name', '$desc', $price, $veg, $best, '$img')");
}

echo "Database updated successfully.";
