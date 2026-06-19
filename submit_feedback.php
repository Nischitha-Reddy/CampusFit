<?php
session_start();
require 'db.php';

$user_id = $_POST['user_id'];
$event_id = $_POST['event_id'];
$rating = $_POST['rating'];
$feedback_text = $_POST['feedback_text'] ?? '';

// Insert into feedback table
$stmt = $conn->prepare("INSERT INTO event_feedback (event_id, user_id, feedback_text, rating) VALUES (?,?,?,?)");
$stmt->bind_param("iiss", $event_id, $user_id, $feedback_text, $rating);
$stmt->execute();
$stmt->close();

echo "Thank you for your feedback!";
?>
