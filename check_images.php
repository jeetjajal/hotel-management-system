<?php
require_once 'config.php';
$res = mysqli_query($conn, "SELECT item_name, image_url FROM restaurant_menu");
while($r = mysqli_fetch_assoc($res)){
    echo str_pad($r['item_name'], 30) . " -> " . $r['image_url'] . "\n";
}
