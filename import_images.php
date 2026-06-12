<?php
require_once 'config.php';

$downloads_dir = 'C:/Users/hp/Downloads/';
$images_dir    = __DIR__ . '/images/';

if (!is_dir($images_dir)) {
    mkdir($images_dir, 0777, true);
}

// Get all menu items
$res = mysqli_query($conn, "SELECT menu_id, item_name FROM restaurant_menu");
$menu_items = [];
while ($row = mysqli_fetch_assoc($res)) {
    $menu_items[$row['menu_id']] = $row['item_name'];
}

// Function to normalize string for comparison
function norm($str) {
    return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $str));
}

$files = glob($downloads_dir . '*.{jpg,jpeg,png}', GLOB_BRACE);
$updates = 0;

foreach ($files as $file) {
    $filename = basename($file);
    $name_part = pathinfo($filename, PATHINFO_FILENAME);
    
    // Normalize filename for matching
    $norm_file = norm(str_replace(['.jog', 'hpg'], '', $name_part));
    
    $best_match_id = null;
    $best_score = -1;
    
    foreach ($menu_items as $id => $name) {
        $norm_name = norm($name);
        
        // Direct substring match or very close match
        if ($norm_file === $norm_name || strpos($norm_file, $norm_name) !== false || strpos($norm_name, $norm_file) !== false) {
            $best_match_id = $id;
            break;
        }
        
        // Levenshtein distance for fuzzy matching
        $lev = levenshtein($norm_file, $norm_name);
        $max_len = max(strlen($norm_file), strlen($norm_name));
        $score = 1 - ($lev / $max_len);
        
        if ($score > $best_score && $score > 0.7) {
            $best_score = $score;
            $best_match_id = $id;
        }
    }
    
    if ($best_match_id) {
        // Clean filename for URL
        $clean_filename = preg_replace('/[^a-zA-Z0-9\._-]/', '_', strtolower($filename));
        $clean_filename = str_replace('..', '.', $clean_filename);
        $dest = $images_dir . $clean_filename;
        
        copy($file, $dest);
        
        $img_url = 'images/' . $clean_filename;
        mysqli_query($conn, "UPDATE restaurant_menu SET image_url = '$img_url' WHERE menu_id = $best_match_id");
        echo "Matched: $filename -> {$menu_items[$best_match_id]} ($img_url)\n";
        $updates++;
    } else {
        echo "No match for: $filename\n";
    }
}

echo "\nUpdated $updates menu items with local images.\n";
