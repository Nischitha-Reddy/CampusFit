<?php
session_start();
require_once 'db.php';

$user_id = $_SESSION['user_id'] ?? 1;

echo "<h2>Debug: Wardrobe Images</h2>";

// Check if user has wardrobe items
echo "<h3>User Wardrobe Items:</h3>";
$result = $conn->query("SELECT * FROM user_wardrobe WHERE user_id = $user_id LIMIT 5");
if ($result->num_rows === 0) {
    echo "❌ NO WARDROBE ITEMS FOUND! You need to add items in Online Wardrobe first.";
} else {
    echo "✅ Found " . $result->num_rows . " items<br>";
    while ($row = $result->fetch_assoc()) {
        echo "ID: {$row['wardrobe_id']} | Name: {$row['dress_name']} | Image ID: {$row['image_id']}<br>";
    }
}

// Check if images exist
echo "<h3>Wardrobe Images in Database:</h3>";
$img_result = $conn->query("SELECT * FROM wardrobe_images LIMIT 10");
if ($img_result->num_rows === 0) {
    echo "❌ NO IMAGES IN DATABASE!";
} else {
    echo "✅ Found " . $img_result->num_rows . " images<br>";
    while ($row = $img_result->fetch_assoc()) {
        echo "ID: {$row['image_id']} | Path: {$row['image_path']}<br>";
    }
}
?>
