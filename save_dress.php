<?php
session_start();
require_once "../db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$dress_name = trim($_POST['dress_name'] ?? '');
$category_id = intval($_POST['category_id'] ?? 0);
$captured_image = $_POST['captured_image'] ?? '';

$image_id = 0;

/* =========================
   VALIDATION
========================= */

if ($dress_name == '' || $category_id <= 0) {
    $_SESSION['error_message'] =
    "❌ Fill all required fields.";

    header("Location: online_wardrobe.php");
    exit;
}

/* =========================
   CREATE FOLDER
========================= */

$upload_dir = "../img/user_uploads/";

if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

/* =========================
   GALLERY IMAGE UPLOAD
========================= */

if (
    isset($_FILES['galleryImage']) &&
    $_FILES['galleryImage']['error'] == 0
) {

    $ext = pathinfo(
        $_FILES['galleryImage']['name'],
        PATHINFO_EXTENSION
    );

    $file_name =
    "user_" . $user_id . "_" .
    time() . "." . $ext;

    move_uploaded_file(
        $_FILES['galleryImage']['tmp_name'],
        $upload_dir . $file_name
    );

    $image_path =
    "img/user_uploads/" . $file_name;

    $stmt = $conn->prepare(
        "INSERT INTO wardrobe_images
        (image_path,user_id)
        VALUES(?,?)"
    );

    $stmt->bind_param(
        "si",
        $image_path,
        $user_id
    );

    $stmt->execute();

    $image_id = $stmt->insert_id;

    $stmt->close();
}

/* =========================
   CAMERA IMAGE UPLOAD
========================= */

elseif (!empty($captured_image))
{
    $image_data = preg_replace(
        '#^data:image/\w+;base64,#i',
        '',
        $captured_image
    );

    $image_data = str_replace(
        ' ',
        '+',
        $image_data
    );

    $file_name =
    "camera_" .
    $user_id . "_" .
    time() . ".png";

    file_put_contents(
        $upload_dir . $file_name,
        base64_decode($image_data)
    );

    $image_path =
    "img/user_uploads/" . $file_name;

    $stmt = $conn->prepare(
        "INSERT INTO wardrobe_images
        (image_path,user_id)
        VALUES(?,?)"
    );

    $stmt->bind_param(
        "si",
        $image_path,
        $user_id
    );

    $stmt->execute();

    $image_id = $stmt->insert_id;

    $stmt->close();
}

/* =========================
   NO IMAGE
========================= */

if ($image_id == 0)
{
    $_SESSION['error_message'] =
    "❌ Please select or capture an image.";

    header("Location: online_wardrobe.php");
    exit;
}

/* =========================
   SAVE DRESS
========================= */

$stmt = $conn->prepare(
    "INSERT INTO user_wardrobe
    (
        user_id,
        dress_name,
        category_id,
        image_id,
        created_at
    )
    VALUES
    (
        ?,
        ?,
        ?,
        ?,
        NOW()
    )"
);

$stmt->bind_param(
    "isii",
    $user_id,
    $dress_name,
    $category_id,
    $image_id
);

$stmt->execute();

$wardrobe_id = $stmt->insert_id;

$stmt->close();

/* =========================
   IMAGE MAP
========================= */

$map = $conn->prepare(
    "INSERT INTO user_wardrobe_images
    (
        wardrobe_id,
        image_id
    )
    VALUES
    (
        ?,
        ?
    )"
);

$map->bind_param(
    "ii",
    $wardrobe_id,
    $image_id
);

$map->execute();

$map->close();

/* =========================
   SUCCESS
========================= */

$_SESSION['success_message'] =
"✅ Dress added successfully!";

header("Location: online_wardrobe.php");
exit;
?>