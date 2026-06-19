<?php
session_start();
require_once 'db.php';

$user_id = $_SESSION['user_id'] ?? 1;

echo "<h2>✅ Wardrobe Image Verification</h2>";

// Check wardrobe items with images
echo "<h3>Your Wardrobe Items:</h3>";
$result = $conn->query("
    SELECT uw.wardrobe_id, uw.dress_name, uw.category_id, uw.image_id, wc.category_name
    FROM user_wardrobe uw
    LEFT JOIN wardrobe_categories wc ON uw.category_id = wc.category_id
    WHERE uw.user_id = $user_id
");

if ($result->num_rows === 0) {
    echo "❌ No wardrobe items found!";
} else {
    echo "<table border='1' cellpadding='10' cellspacing='0'>";
    echo "<tr><th>Item Name</th><th>Category</th><th>Image ID</th><th>Selected Images</th><th>Preview</th></tr>";
    
    while ($item = $result->fetch_assoc()) {
        $wardrobe_id = $item['wardrobe_id'];
        
        // Get selected images for this item
        $img_result = $conn->query("
            SELECT wi.image_id, wi.image_path FROM wardrobe_images wi
            INNER JOIN user_wardrobe_images uwi ON wi.image_id = uwi.image_id
            WHERE uwi.wardrobe_id = $wardrobe_id
        ");
        
        $image_count = $img_result->num_rows;
        $first_image = null;
        
        echo "<tr>";
        echo "<td>" . $item['dress_name'] . "</td>";
        echo "<td>" . $item['category_name'] . "</td>";
        echo "<td>" . ($item['image_id'] ? "✅ " . $item['image_id'] : "❌ Empty") . "</td>";
        echo "<td>$image_count image(s) selected</td>";
        
        // Show first image
        echo "<td>";
        if ($image_count > 0) {
            $first_img = $img_result->fetch_assoc();
            $first_image = $first_img['image_path'];
            echo "<img src='" . $first_image . "' style='width:80px;height:80px;object-fit:cover;border-radius:5px;' onerror='this.style.background=\"#f0f0f0\"; this.style.padding=\"10px\";'>";
        } else {
            echo "❌ No images";
        }
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
}
?>
