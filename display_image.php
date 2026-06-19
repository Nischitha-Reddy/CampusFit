<?php
require_once "../db.php";

// Get image ID from query parameter
$image_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($image_id <= 0) {
    header('HTTP/1.0 404 Not Found');
    exit;
}

// Query the database for the image path
$stmt = $conn->prepare("SELECT image_path FROM wardrobe_images WHERE image_id = ?");
$stmt->bind_param("i", $image_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('HTTP/1.0 404 Not Found');
    $stmt->close();
    exit;
}

$row = $result->fetch_assoc();
$image_path = $row['image_path'];
$stmt->close();

// Construct full file path
$full_path = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($image_path, '/');

// Security check: prevent directory traversal
$real_path = realpath($full_path);
if ($real_path === false || strpos($real_path, realpath($_SERVER['DOCUMENT_ROOT'])) !== 0) {
    header('HTTP/1.0 403 Forbidden');
    exit;
}

// Check if file exists
if (!file_exists($real_path)) {
    header('HTTP/1.0 404 Not Found');
    exit;
}

// Determine MIME type based on file extension
$file_ext = strtolower(pathinfo($real_path, PATHINFO_EXTENSION));
$mime_types = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'webp' => 'image/webp'
];

$mime_type = $mime_types[$file_ext] ?? 'application/octet-stream';

// Set appropriate headers
header('Content-Type: ' . $mime_type);
header('Cache-Control: public, max-age=86400'); // Cache for 1 day
header('Content-Length: ' . filesize($real_path));

// Output the image
readfile($real_path);
exit;