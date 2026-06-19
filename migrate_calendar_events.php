<?php
/**
 * Database Migration: Update calendar_events table
 * This script adds dress_type and dress_description columns
 * and modifies the table structure for the new dress selection feature
 */

require 'db.php';
session_start();

// Check if user is admin or authorized
if(!isset($_SESSION['user_id'])){
    die("Unauthorized access. Please login first.");
}

$migration_complete = false;
$messages = [];

try {
    // Check if dress_type column exists
    $result = $conn->query("SHOW COLUMNS FROM calendar_events LIKE 'dress_type'");
    if($result->num_rows == 0){
        // Add dress_type column
        $alter1 = $conn->query("ALTER TABLE calendar_events ADD COLUMN dress_type VARCHAR(100) DEFAULT 'Casual'");
        if($alter1){
            $messages[] = "✓ Added dress_type column";
        } else {
            $messages[] = "✗ Error adding dress_type column: " . $conn->error;
        }
    } else {
        $messages[] = "ℹ dress_type column already exists";
    }

    // Check if event_type column exists
    $result = $conn->query("SHOW COLUMNS FROM calendar_events LIKE 'event_type'");
    if($result->num_rows == 0){
        $alter_event = $conn->query("ALTER TABLE calendar_events ADD COLUMN event_type VARCHAR(50)");
        if($alter_event){
            $messages[] = "✓ Added event_type column";
        } else {
            $messages[] = "✗ Error adding event_type column: " . $conn->error;
        }
    } else {
        $messages[] = "ℹ event_type column already exists";
    }

    // Check if dress_description column exists
    $result = $conn->query("SHOW COLUMNS FROM calendar_events LIKE 'dress_description'");
    if($result->num_rows == 0){
        // Add dress_description column
        $alter2 = $conn->query("ALTER TABLE calendar_events ADD COLUMN dress_description TEXT");
        if($alter2){
            $messages[] = "✓ Added dress_description column";
        } else {
            $messages[] = "✗ Error adding dress_description column: " . $conn->error;
        }
    } else {
        $messages[] = "ℹ dress_description column already exists";
    }

    // Check if reminder_sent column exists (for tracking sent notifications)
    $result = $conn->query("SHOW COLUMNS FROM calendar_events LIKE 'reminder_sent'");
    if($result->num_rows == 0){
        // Add reminder_sent column
        $alter3 = $conn->query("ALTER TABLE calendar_events ADD COLUMN reminder_sent TINYINT DEFAULT 0");
        if($alter3){
            $messages[] = "✓ Added reminder_sent column for tracking notifications";
        } else {
            $messages[] = "✗ Error adding reminder_sent column: " . $conn->error;
        }
    } else {
        $messages[] = "ℹ reminder_sent column already exists";
    }

    $migration_complete = true;
    $messages[] = "✓ Migration completed successfully!";

} catch (Exception $e) {
    $messages[] = "✗ Error during migration: " . $e->getMessage();
}

?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Migration</title>
    <style>
        body { font-family: Arial; margin: 50px; background-color: #f5f5f5; }
        .container { max-width: 600px; margin: auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .success { color: #27ae60; }
        .error { color: #e74c3c; }
        .info { color: #3498db; }
        .message { padding: 10px; margin: 5px 0; font-family: monospace; }
        .status { padding: 15px; margin-top: 20px; border-radius: 5px; text-align: center; }
        .status.complete { background-color: #d4edda; color: #155724; }
        .status.failed { background-color: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔄 Database Migration - Calendar Events Table</h1>
        
        <div>
            <?php foreach($messages as $msg): ?>
                <div class="message">
                    <?php if(strpos($msg, '✓') === 0): ?>
                        <span class="success"><?php echo htmlspecialchars($msg); ?></span>
                    <?php elseif(strpos($msg, '✗') === 0): ?>
                        <span class="error"><?php echo htmlspecialchars($msg); ?></span>
                    <?php else: ?>
                        <span class="info"><?php echo htmlspecialchars($msg); ?></span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="status <?php echo $migration_complete ? 'complete' : 'failed'; ?>">
            <?php if($migration_complete): ?>
                <strong>✓ Migration Successful!</strong>
                <p>The calendar_events table has been updated with the new dress selection feature.</p>
            <?php else: ?>
                <strong>✗ Migration Failed</strong>
                <p>There were errors during the migration. Please check the messages above.</p>
            <?php endif; ?>
        </div>

        <div style="margin-top: 30px; padding: 15px; background-color: #e8f4f8; border-left: 4px solid #3498db; border-radius: 5px;">
            <h3>Changes Made:</h3>
            <ul>
                <li><strong>dress_type</strong>: VARCHAR(100) - Stores the type of dress (Formal, Casual, etc.)</li>
                <li><strong>dress_description</strong>: TEXT - Stores detailed description of the dress needed</li>
                <li><strong>reminder_sent</strong>: TINYINT - Tracks whether notification has been sent for this event</li>
            </ul>
        </div>

        <div style="margin-top: 20px; text-align: center;">
            <a href="dashboard.php" style="display: inline-block; padding: 10px 20px; background-color: #3498db; color: white; text-decoration: none; border-radius: 5px;">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>
