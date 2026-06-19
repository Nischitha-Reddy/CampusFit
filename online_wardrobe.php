<?php
session_start();
require_once "../db.php";
require_once "../config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Create wardrobe_favorites table if it doesn't exist
// Create wardrobe_favorites table if it doesn't exist
$create_table = "
    CREATE TABLE IF NOT EXISTS wardrobe_favorites (
        favorite_id INT PRIMARY KEY AUTO_INCREMENT,
        wardrobe_id INT NOT NULL,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_favorite (wardrobe_id, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";
$conn->query($create_table);

// Create user_wardrobe_images mapping table if it doesn't exist
$create_map = "
    CREATE TABLE IF NOT EXISTS user_wardrobe_images (
        id INT PRIMARY KEY AUTO_INCREMENT,
        wardrobe_id INT NOT NULL,
        image_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uni_map (wardrobe_id, image_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";
$conn->query($create_map);

$query = "SELECT uw.*, wc.category_name, GROUP_CONCAT(wi.image_path SEPARATOR '||') AS images, wf.favorite_id
          FROM user_wardrobe uw
          JOIN wardrobe_categories wc ON uw.category_id = wc.category_id
          LEFT JOIN user_wardrobe_images uwi ON uw.wardrobe_id = uwi.wardrobe_id
          LEFT JOIN wardrobe_images wi ON uwi.image_id = wi.image_id
          LEFT JOIN wardrobe_favorites wf ON uw.wardrobe_id = wf.wardrobe_id AND wf.user_id = $user_id
          WHERE uw.user_id = $user_id
          GROUP BY uw.wardrobe_id
          ORDER BY wc.category_name, uw.created_at DESC";

$result = mysqli_query($conn, $query);
$wardrobe_items = [];

while ($row = mysqli_fetch_assoc($result)) {
    $category = $row['category_name'];
    if (!isset($wardrobe_items[$category])) {
        $wardrobe_items[$category] = [];
    }
    $wardrobe_items[$category][] = $row;
}

// Define categories in order
$categories = [
    'Casual' => '👕',
    'Formal' => '🎩',
    'Office Wear' => '💼',
    'College Wear' => '🎓',
    'Uniforms' => '👗',
    'Traditional' => '👰',
    'Western' => '👔'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Online Wardrobe - CAMPUSFIT</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #fdfaf5;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            padding: 20px;
        }

        .wardrobe-container {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 30px;
        }

        .wardrobe-header {
            grid-column: 1 / -1;
            text-align: center;
            margin-bottom: 30px;
        }

        .wardrobe-header h1 {
            font-size: 48px;
            margin-bottom: 10px;
            color: #0f172a;
        }

        .wardrobe-header p {
            font-size: 16px;
            color: #666;
        }

        .back-button {
            display: inline-block;
            margin-bottom: 20px;
            padding: 10px 15px;
            border: 2px solid black;
            border-radius: 8px;
            text-decoration: none;
            color: black;
            font-weight: bold;
            transition: all 0.3s;
        }

        .back-button:hover {
            background: black;
            color: white;
        }

        /* Main Content */
        .wardrobe-content {
            display: flex;
            flex-direction: column;
            gap: 40px;
        }

        .category-section {
            background: white;
            border: 3px solid black;
            border-radius: 14px;
            padding: 25px;
            box-shadow: 5px 5px 0 rgba(0, 0, 0, 0.1);
        }

        .category-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            font-size: 24px;
            border-bottom: 3px solid black;
            padding-bottom: 15px;
        }

        .category-header h2 {
            font-size: 24px;
            color: #0f172a;
            margin: 0;
        }

        .wardrobe-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 20px;
        }

        .wardrobe-card {
            border: 2px solid black;
            border-radius: 12px;
            overflow: hidden;
            background: white;
            box-shadow: 3px 3px 0 rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .wardrobe-card:hover {
            box-shadow: 6px 6px 0 black;
            transform: translateY(-3px);
        }

        .wardrobe-card-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #f0f0f0;
        }

        .wardrobe-card-content {
            padding: 12px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .wardrobe-card-name {
            font-weight: bold;
            font-size: 14px;
            color: #0f172a;
            margin-bottom: 10px;
            word-break: break-word;
            text-align: center;
        }

        .wardrobe-card-footer {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }

        .favorite-btn {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            transition: all 0.3s;
            padding: 5px;
        }

        .favorite-btn:hover {
            transform: scale(1.2);
        }

        .favorite-btn.active {
            color: #e91e63;
        }

        .favorite-btn.inactive {
            color: #ccc;
        }

        .empty-message {
            text-align: center;
            padding: 40px 20px;
            color: #999;
            font-size: 16px;
        }

        /* Sidebar */
        .wardrobe-sidebar {
            position: sticky;
            top: 20px;
            height: fit-content;
        }

        .add-dress-btn {
            width: 100%;
            padding: 15px 20px;
            border: 3px solid black;
            border-radius: 12px;
            background: black;
            color: white;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            box-shadow: 5px 5px 0 black;
            transition: all 0.3s;
            margin-bottom: 20px;
        }

        .add-dress-btn:hover {
            transform: translate(-2px, -2px);
            box-shadow: 7px 7px 0 black;
        }

        .sidebar-card {
            background: white;
            border: 3px solid black;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 5px 5px 0 rgba(0, 0, 0, 0.1);
            font-size: 14px;
            line-height: 1.6;
            color: #666;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            overflow: auto;
        }

        .modal-content {
            background-color: #fdfaf5;
            margin: 5% auto;
            padding: 30px;
            border: 3px solid black;
            border-radius: 14px;
            width: 90%;
            max-width: 500px;
            box-shadow: 10px 10px 0 rgba(0, 0, 0, 0.2);
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }

        .close:hover {
            color: black;
        }

        .modal-content h3 {
            font-size: 24px;
            margin-bottom: 20px;
            color: #0f172a;
            border-bottom: 2px solid black;
            padding-bottom: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid black;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            box-sizing: border-box;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #8b5cf6;
            box-shadow: 0 0 5px #8b5cf6;
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        .modal-buttons button {
            flex: 1;
            padding: 12px;
            border: 3px solid black;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 14px;
        }

        .submit-btn {
            background: black;
            color: white;
            box-shadow: 4px 4px 0 black;
        }

        .submit-btn:hover {
            transform: translate(-2px, -2px);
            box-shadow: 6px 6px 0 black;
        }

        .cancel-btn {
            background: white;
            color: black;
            box-shadow: 4px 4px 0 rgba(0, 0, 0, 0.1);
        }

        .cancel-btn:hover {
            background: #f0f0f0;
        }

        @media (max-width: 1024px) {
            .wardrobe-container {
                grid-template-columns: 1fr;
            }

            .wardrobe-sidebar {
                position: relative;
                top: auto;
            }
        }

        @media (max-width: 768px) {
            .wardrobe-header h1 {
                font-size: 32px;
            }

            .wardrobe-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: 15px;
            }

            .modal-content {
                width: 95%;
                margin: 20% auto;
            }
        }
    </style>
</head>
<script>
function startCamera()
{
    navigator.mediaDevices.getUserMedia({
        video: true
    })
    .then(function(stream)
    {
        let video = document.getElementById("video");

        video.srcObject = stream;
        video.style.display = "block";

        console.log("Camera started");
    })
    .catch(function(err)
    {
        console.log(err);

        alert("Camera Error: " + err.name);
    });
}

function captureImage()
{
    let video = document.getElementById("video");
    let canvas = document.getElementById("canvas");

    let ctx = canvas.getContext("2d");

    ctx.drawImage(
        video,
        0,
        0,
        canvas.width,
        canvas.height
    );

    let imageData =
    canvas.toDataURL("image/png");

    document.getElementById(
        "captured_image"
    ).value = imageData;

    let preview =
    document.getElementById("preview");

    preview.src = imageData;
    preview.style.display = "block";

    alert("Image Captured Successfully");
}
function saveCapturedImage()
{
    let imageData =
    document.getElementById("captured_image").value;

    if(imageData == "")
    {
        alert("Capture image first");
        return;
    }

    fetch("save_camera_image.php",
    {
        method: "POST",
        headers:
        {
            "Content-Type":
            "application/x-www-form-urlencoded"
        },
        body:
        "image=" +
        encodeURIComponent(imageData)
    })
    .then(response => response.text())
    .then(data =>
    {
        document.getElementById("saveMsg").innerHTML =
        "✅ Image Saved Successfully";

        console.log(data);
    });
}
function previewGalleryImage(event)
{
    let file = event.target.files[0];

    if(!file)
    {
        return;
    }

    let reader = new FileReader();

    reader.onload = function(e)
    {
        document.getElementById("galleryPreview").src =
        e.target.result;

        document.getElementById("galleryPreview").style.display =
        "block";

        // store image data in hidden field
        document.getElementById("captured_image").value =
        e.target.result;
    };

    reader.readAsDataURL(file);
}
</script>
<body>

<div class="wardrobe-container">
    <!-- Header -->
    <div class="wardrobe-header">
        <a href="../dashboard.php" class="back-button">← Back to Dashboard</a>
        <h1>👗 My Online Wardrobe</h1>
        <p>Organize your clothes by category and manage your favorites</p>
    </div>

    <!-- Success/Error Messages -->
    <?php
    if (!empty($_SESSION['success_message'])) {
        echo "<div style='grid-column: 1 / -1; padding: 15px; background: #c7ff00; border: 3px solid black; border-radius: 10px; text-align: center; font-weight: bold; margin-bottom: 20px;'>";
        echo htmlspecialchars($_SESSION['success_message']);
        echo "</div>";
        unset($_SESSION['success_message']);
    }
    if (!empty($_SESSION['error_message'])) {
        echo "<div style='grid-column: 1 / -1; padding: 15px; background: #ff6b6b; border: 3px solid black; border-radius: 10px; text-align: center; font-weight: bold; margin-bottom: 20px; color: white;'>";
        echo htmlspecialchars($_SESSION['error_message']);
        echo "</div>";
        unset($_SESSION['error_message']);
    }
    ?>

    <!-- Main Content -->
    <div class="wardrobe-content">
        <?php
        $has_items = false;
        
        foreach ($categories as $category_name => $emoji) {
            if (isset($wardrobe_items[$category_name]) && count($wardrobe_items[$category_name]) > 0) {
                $has_items = true;
                echo "
                <div class='category-section'>
                    <div class='category-header'>
                        <span>$emoji</span>
                        <h2>$category_name</h2>
                    </div>
                    <div class='wardrobe-grid'>";

                foreach ($wardrobe_items[$category_name] as $item) {
                    $isFavorite = !empty($item['favorite_id']);
                    $heartClass = $isFavorite ? 'active' : 'inactive';
                    $heartSymbol = $isFavorite ? '❤️' : '🤍';

                    $images = [];
                    if (!empty($item['images'])) {
                        $images = explode('||', $item['images']);
                    }
                    // Build web paths
                    $main_img = '/campusfit/img/placeholder.png';
                    if (count($images) > 0) {
                        $main_img = '/campusfit/' . ltrim($images[0], '/');
                    }

                    // Thumbnails HTML
                    $thumbs_html = '';
                    if (count($images) > 1) {
                        foreach ($images as $idx => $ip) {
                            $p = '/campusfit/' . ltrim($ip, '/');
                            $thumbs_html .= "<img src='{$p}' style='width:48px;height:48px;object-fit:cover;border-radius:6px;margin-right:6px;'>";
                        }
                    }

                    echo "
                    <div class='wardrobe-card'>
                        <img src='{$main_img}' alt='{$item['dress_name']}' class='wardrobe-card-image'>
                        <div class='wardrobe-card-content'>
                            <div class='wardrobe-card-name'>{$item['dress_name']}</div>
                            <div style='margin-top:8px'>{$thumbs_html}</div>
                            <div class='wardrobe-card-footer'>
                                <button class='favorite-btn $heartClass' 
                                        onclick='toggleFavorite({$item['wardrobe_id']}, this)' 
                                        title='Add to favorites'>$heartSymbol</button>
                            </div>
                        </div>
                    </div>";
                }

                echo "
                    </div>
                </div>";
            } else {
                echo "
                <div class='category-section'>
                    <div class='category-header'>
                        <span>$emoji</span>
                        <h2>$category_name</h2>
                    </div>
                    <div class='empty-message'>No items added yet. Click the \"+ Add Dress\" button to get started!</div>
                </div>";
            }
        }

        if (!$has_items) {
            echo "
            <div class='category-section' style='grid-column: 1 / -1; text-align: center; padding: 60px 20px;'>
                <h2 style='font-size: 32px; margin-bottom: 20px;'>👗 Your Wardrobe is Empty</h2>
                <p style='font-size: 16px; color: #666; margin-bottom: 30px;'>Start building your digital wardrobe by adding your first dress!</p>
            </div>";
        }
        ?>
    </div>

    <!-- Sidebar -->
    <div class="wardrobe-sidebar">
        <button class="add-dress-btn" onclick="openAddModal()">+ Add Dress</button>
        
        <div class="sidebar-card">
            <strong style="font-size: 15px; display: block; margin-bottom: 10px; color: #000;">💡 Tips</strong>
            <ul style="padding-left: 20px; line-height: 1.8;">
                <li>Click ❤️ to save favorites</li>
                <li>Organize by categories</li>
                <li>Add dress name and image</li>
                <li>Update anytime</li>
            </ul>
        </div>
    </div>
</div>

<!-- Add Dress Modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeAddModal()">&times;</span>
        <h3>Add New Dress</h3>

<form id="addDressForm"
      method="POST"
      action="save_dress.php"
      enctype="multipart/form-data">

    <div class="form-group">
                <label for="dress_name">Dress Name *</label>
                <input type="text" id="dress_name" name="dress_name" placeholder="e.g., Blue Jeans, Red Saree" required>
            </div>

            <div class="form-group">
                <label for="category_id">Category *</label>
                <select id="category_id" name="category_id" required>
                    <option value="">-- Select Category --</option>
                    <?php
                    $cat_query = mysqli_query($conn, "SELECT * FROM wardrobe_categories ORDER BY category_name");
                    while ($cat = mysqli_fetch_assoc($cat_query)) {
                        echo "<option value='{$cat['category_id']}'>{$cat['category_name']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form-group">
                <label>Select Image *</label>
                <hr>

<h4>🖼 Select From Gallery</h4>

<input type="file"
       id="galleryImage"
       name="galleryImage"
       accept="image/*"
       onchange="previewGalleryImage(event)">

<br><br>

<img id="galleryPreview"
     width="300"
     height="220"
     style="display:none;border:2px solid #ccc;">

<hr>

                <hr>

<h4>📷 Capture Your Dress</h4>

<button type="button" onclick="startCamera()">
    Open Camera
</button>

<button type="button" onclick="captureImage()">
    Capture Dress
</button>

<button type="button" onclick="saveCapturedImage()">
    Save Image
</button>

<br><br>

<video id="video"
       width="300"
       height="220"
       autoplay
       style="display:none;border:2px solid #ccc;">
</video>

<canvas id="canvas"
        width="300"
        height="220"
        style="display:none;">
</canvas>

<br>

<img id="preview"
     width="300"
     height="220"
     style="display:none;border:2px solid #ccc;">

<input type="hidden"
       id="captured_image"
       name="captured_image">

<p id="saveMsg" style="color:green;font-weight:bold;"></p>

<hr>
                <div id="imagePreviewContainer" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 10px; margin-bottom: 15px;">
                    <?php
$img_query = mysqli_query(
$conn,
"SELECT * FROM wardrobe_images
 WHERE user_id = $user_id
 ORDER BY image_id DESC"
);                    while ($img = mysqli_fetch_assoc($img_query)) {
                        $image_path = $img['image_path'];
                        $image_id = $img['image_id'];
                        // Use absolute web path so browser can load images correctly
                        $web_path = '/campusfit/' . ltrim($image_path, '/');
                        echo "
                        <div class='image-option' onclick=\"selectImage({$image_id}, this)\" style=\"cursor: pointer; border: 2px solid #ddd; border-radius: 8px; padding: 5px; transition: all 0.3s;\">
                            <img src='{$web_path}' alt='Image {$image_id}' style=\"width: 100%; height: 100px; object-fit: cover; border-radius: 5px;\">
                            <input type='checkbox' name='image_ids[]' value='{$image_id}' style=\"display: none;\">
                        </div>";
                    }
                    ?>
                </div>
                <input type="hidden" id="selected_image_id" value="">
            </div>

            <div class="modal-buttons">
                <button type="submit" class="submit-btn">Add Dress</button>

                <button type="button" class="cancel-btn" onclick="closeAddModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById("addModal").style.display = "block";
}

function closeAddModal() {
    document.getElementById("addModal").style.display = "none";
    document.getElementById("addDressForm").reset();
    // Reset image selection
    document.querySelectorAll('.image-option').forEach(el => {
        el.style.borderColor = '#ddd';
        el.style.backgroundColor = 'transparent';
    });
}

function selectImage(imageId, element) {
    // Toggle selection
    const checkbox = element.querySelector('input[type="checkbox"]');
    if (!checkbox) return;
    const isChecked = checkbox.checked;

    // If it was checked, uncheck it
    if (isChecked) {
        checkbox.checked = false;
        element.style.borderColor = '#ddd';
        element.style.backgroundColor = 'transparent';
    } else {
        // check it
        checkbox.checked = true;
        element.style.borderColor = '#FF69B4';
        element.style.backgroundColor = '#fff0f5';
    }
}

window.onclick = function(event) {
    const modal = document.getElementById("addModal");
    if (event.target == modal) {
        modal.style.display = "none";
    }
}

function toggleFavorite(wardrobe_id, btn) {
    const isFavorite = btn.classList.contains('active');
    
    fetch('../add_to_favorites.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'wardrobe_id=' + wardrobe_id + '&action=' + (isFavorite ? 'remove' : 'add')
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (isFavorite) {
                btn.classList.remove('active');
                btn.classList.add('inactive');
                btn.textContent = '🤍';
            } else {
                btn.classList.remove('inactive');
                btn.classList.add('active');
                btn.textContent = '❤️';
            }
        }
    })
    .catch(error => console.error('Error:', error));
}
</script>

</body>
</html>
