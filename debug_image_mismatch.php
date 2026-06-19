<?php
session_start();
require_once 'db.php';

$user_id = $_SESSION['user_id'] ?? 1;

echo "<h2>Debug: Image Mismatch Check</h2>";

// Get the recommended wardrobe
$random_stmt = $conn->prepare("
    SELECT uw.wardrobe_id, uw.dress_name, uw.category_id, uw.image_id, wc.category_name,
           wi.image_path
    FROM user_wardrobe uw
    LEFT JOIN wardrobe_categories wc ON uw.category_id = wc.category_id
    LEFT JOIN wardrobe_images wi ON uw.image_id = wi.image_id
    WHERE uw.user_id=?
    ORDER BY RAND()
    LIMIT 1
");
$random_stmt->bind_param("i", $user_id);
$random_stmt->execute();
$random_result = $random_stmt->get_result();

if ($row = $random_result->fetch_assoc()) {
    echo "<h3>Wardrobe Item Selected:</h3>";
    echo "Name: " . $row['dress_name'] . "<br>";
    echo "Category: " . $row['category_name'] . " (ID: " . $row['category_id'] . ")<br>";
    echo "Assigned Image ID: " . ($row['image_id'] ?: 'EMPTY') . "<br>";
    echo "Image Path from wardrobe_images: " . ($row['image_path'] ?: 'NULL') . "<br>";
    
    // Check if image file exists
    if (!empty($row['image_path'])) {
        $full_path = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($row['image_path'], '/');
        $exists = file_exists($full_path) ? '✅ FILE EXISTS' : '❌ FILE NOT FOUND';
        echo "File Check: $exists<br>";
        echo "Full Path: $full_path<br>";
    }
    
    // Show all available images in this category
    echo "<h3>Available Images in Category:</h3>";
    $cat_id = $row['category_id'];
    $cat_images = $conn->query("SELECT * FROM wardrobe_images WHERE category_id = $cat_id");
    if ($cat_images->num_rows > 0) {
        while ($img = $cat_images->fetch_assoc()) {
            echo "ID: {$img['image_id']} | Path: {$img['image_path']}<br>";
        }
    } else {
        echo "❌ No images in this category<br>";
    }
}

$random_stmt->close();
?>
