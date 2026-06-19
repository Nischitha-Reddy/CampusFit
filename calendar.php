<?php
session_start();
require 'db.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Ensure required columns exist in calendar_events table
$conn->query("ALTER TABLE calendar_events ADD COLUMN IF NOT EXISTS wardrobe_id INT");
$conn->query("ALTER TABLE calendar_events ADD COLUMN IF NOT EXISTS recurrence VARCHAR(50) DEFAULT 'once'");
$conn->query("ALTER TABLE calendar_events ADD COLUMN IF NOT EXISTS notification_sent TINYINT(1) DEFAULT 0");

if(isset($_POST['add_event'])){
    $title = trim($_POST['title'] ?? '');
    $event_date = trim($_POST['event_date'] ?? '');
    $wardrobe_id = intval($_POST['wardrobe_id'] ?? 0);
    $recurrence = trim($_POST['recurrence'] ?? 'once');

    // Validate required fields
    if (empty($title) || empty($event_date) || $wardrobe_id <= 0) {
        $error_msg = "❌ Please fill all required fields and select a dress!";
    } else if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $event_date)) {
        $error_msg = "❌ Invalid date format.";
    } else {
        // Verify wardrobe item belongs to user
        $verify = $conn->prepare("SELECT wardrobe_id FROM user_wardrobe WHERE wardrobe_id = ? AND user_id = ?");
        $verify->bind_param("ii", $wardrobe_id, $user_id);
        $verify->execute();
        if ($verify->get_result()->num_rows === 0) {
            $verify->close();
            $error_msg = "❌ Invalid wardrobe selection.";
        } else {
            $verify->close();
            
            $stmt = $conn->prepare("INSERT INTO calendar_events (user_id, title, event_date, wardrobe_id, recurrence) VALUES (?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("issis", $user_id, $title, $event_date, $wardrobe_id, $recurrence);
                if ($stmt->execute()) {
                    $success_msg = "✅ Event added successfully!";
                    $stmt->close();
                } else {
                    $error_msg = "❌ Error adding event: " . $stmt->error;
                    $stmt->close();
                }
            } else {
                $error_msg = "❌ Database error: " . $conn->error;
            }
        }
    }
}

// Get current month and year
$month = isset($_GET['month']) ? intval($_GET['month']) : intval(date('m'));
$year = isset($_GET['year']) ? intval($_GET['year']) : intval(date('Y'));

// Ensure month is within valid range
$month = max(1, min(12, $month));

$first_day = mktime(0, 0, 0, $month, 1, $year);
$num_days = date('t', $first_day);
$start_weekday = date('w', $first_day);

// Get events for this month
$events_query = $conn->prepare("
    SELECT event_id, title, description, event_date, wardrobe_id
FROM calendar_events
    WHERE user_id = ? AND MONTH(event_date) = ? AND YEAR(event_date) = ?
");
$events_query->bind_param("iii", $user_id, $month, $year);
$events_query->execute();
$events_result = $events_query->get_result();
$events = [];
while ($row = $events_result->fetch_assoc()) {
    $day = intval(date('d', strtotime($row['event_date'])));
    $events[$day] = $row;
}
$events_query->close();

// Navigation
$prev_month = $month - 1;
$prev_year = $year;
if ($prev_month < 1) {
    $prev_month = 12;
    $prev_year--;
}

$next_month = $month + 1;
$next_year = $year;
if ($next_month > 12) {
    $next_month = 1;
    $next_year++;
}

$month_names = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
$weekdays_list = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendar - CAMPUSFIT</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #fdfaf5;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 20px;
        }

        .calendar-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .calendar-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .calendar-header h1 {
            font-size: 48px;
            margin-bottom: 10px;
            color: #0f172a;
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

        .calendar-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .calendar-main {
            background: white;
            border: 3px solid black;
            border-radius: 14px;
            padding: 25px;
            box-shadow: 5px 5px 0 rgba(0, 0, 0, 0.1);
        }

        .calendar-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid black;
        }

        .calendar-nav a {
            padding: 8px 15px;
            border: 2px solid black;
            border-radius: 8px;
            text-decoration: none;
            color: black;
            font-weight: bold;
            transition: all 0.3s;
        }

        .calendar-nav a:hover {
            background: black;
            color: white;
        }

        .calendar-nav h2 {
            font-size: 24px;
            color: #0f172a;
        }

        .calendar-table {
            width: 100%;
            border-collapse: collapse;
        }

        .calendar-table th {
            padding: 12px;
            text-align: center;
            font-weight: bold;
            background: #f0f0f0;
            border: 2px solid black;
        }

        .calendar-table td {
            padding: 12px;
            text-align: center;
            border: 1px solid #ddd;
            height: 80px;
            vertical-align: top;
            position: relative;
        }

        .calendar-table td.other-month {
            background: #f9f9f9;
            color: #999;
        }

        .calendar-table td.has-event {
            background: #fff0f5;
            border: 2px solid #FF69B4;
        }

        .event-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: #FF69B4;
            border-radius: 50%;
            margin-top: 4px;
        }

        .event-day {
            font-weight: bold;
            color: #0f172a;
        }

        .calendar-sidebar {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .add-event-box {
            background: white;
            border: 3px solid black;
            border-radius: 14px;
            padding: 25px;
            box-shadow: 5px 5px 0 rgba(0, 0, 0, 0.1);
        }

        .add-event-box h3 {
            font-size: 20px;
            margin-bottom: 15px;
            color: #0f172a;
            border-bottom: 2px solid black;
            padding-bottom: 10px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 6px;
            font-size: 14px;
            color: #333;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid black;
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 60px;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #8b5cf6;
            box-shadow: 0 0 5px #8b5cf6;
        }

        .submit-btn {
            width: 100%;
            padding: 12px;
            background: black;
            color: white;
            border: 3px solid black;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 14px;
        }

        .submit-btn:hover {
            transform: translate(-2px, -2px);
            box-shadow: 4px 4px 0 black;
        }

        .success-msg {
            padding: 15px;
            background: #c7ff00;
            border: 3px solid black;
            border-radius: 10px;
            text-align: center;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .error-msg {
            padding: 15px;
            background: #ff6b6b;
            border: 3px solid black;
            border-radius: 10px;
            text-align: center;
            font-weight: bold;
            margin-bottom: 15px;
            color: white;
        }

        @media (max-width: 768px) {
            .calendar-content {
                grid-template-columns: 1fr;
            }

            .calendar-table td {
                height: 60px;
                padding: 8px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>

<div class="calendar-container">
    <div class="calendar-header">
        <a href="dashboard.php" class="back-button">← Back to Dashboard</a>
        <h1>📅 Calendar</h1>
        <p>Plan your outfits and events</p>
    </div>

    <div class="calendar-content">
        <!-- Calendar -->
        <div class="calendar-main">
            <div class="calendar-nav">
                <a href="?month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>">← Previous</a>
                <h2><?php echo $month_names[$month] . ' ' . $year; ?></h2>
                <a href="?month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>">Next →</a>
            </div>

            <table class="calendar-table">
                <thead>
                    <tr>
                        <?php foreach ($weekdays_list as $day) { ?>
                            <th><?php echo $day; ?></th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $day = 1;
                    for ($week = 0; $week < 6; $week++) {
                        echo "<tr>";
                        for ($weekday = 0; $weekday < 7; $weekday++) {
                            if ($week == 0 && $weekday < $start_weekday) {
                                echo "<td class='other-month'></td>";
                            } elseif ($day > $num_days) {
                                echo "<td class='other-month'></td>";
                            } else {
                                $has_event = isset($events[$day]);
                                $class = $has_event ? 'has-event' : '';
                                echo "<td class='$class'>";
                                echo "<div class='event-day'>$day</div>";
                                if ($has_event) {
                                    echo "<div class='event-dot'></div>";
                                }
                                echo "</td>";
                                $day++;
                            }
                        }
                        echo "</tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <!-- Sidebar -->
        <div class="calendar-sidebar">
            <div class="add-event-box">
                <h3>➕ Add Event</h3>

                <?php if (!empty($success_msg)) { ?>
                    <div class="success-msg"><?php echo $success_msg; ?></div>
                <?php } ?>

                <?php if (!empty($error_msg)) { ?>
                    <div class="error-msg"><?php echo $error_msg; ?></div>
                <?php } ?>

                <form method="POST">
                    <div class="form-group">
                        <label for="title">Event Title *</label>
                        <input type="text" id="title" name="title" placeholder="e.g., Office Meeting" required>
                    </div>

                    <div class="form-group">
                        <label for="event_date">Date *</label>
                        <input type="date" id="event_date" name="event_date" required>
                    </div>

                    <div class="form-group">
                        <label for="recurrence">Recurrence *</label>
                        <select id="recurrence" name="recurrence" required>
                            <option value="">Select Frequency</option>
                            <option value="once">Once</option>
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                            <option value="yearly">Yearly</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Select Dress/Outfit from Wardrobe *</label>
                        <div id="wardrobe-selector" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 15px; max-height: 300px; overflow-y: auto; padding: 10px; border: 2px solid #ddd; border-radius: 8px;">
                            <?php
                            // Fetch user's wardrobe items with images
                            $wardrobe_query = $conn->prepare("
                                SELECT DISTINCT uw.wardrobe_id, uw.dress_name, wc.category_name, wi.image_path
                                FROM user_wardrobe uw
                                JOIN wardrobe_categories wc ON uw.category_id = wc.category_id
                                LEFT JOIN user_wardrobe_images uwi ON uw.wardrobe_id = uwi.wardrobe_id
                                LEFT JOIN wardrobe_images wi ON uwi.image_id = wi.image_id
                                WHERE uw.user_id = ?
                                ORDER BY wc.category_name, uw.dress_name
                            ");
                            $wardrobe_query->bind_param("i", $user_id);
                            $wardrobe_query->execute();
                            $wardrobe_result = $wardrobe_query->get_result();
                            
                            while ($wardrobe = $wardrobe_result->fetch_assoc()) {
                                $wardrobe_id = $wardrobe['wardrobe_id'];
                                $dress_name = htmlspecialchars($wardrobe['dress_name']);
                                $category = htmlspecialchars($wardrobe['category_name']);
                                $image_path = !empty($wardrobe['image_path']) ? '/campusfit/' . ltrim($wardrobe['image_path'], '/') : '/campusfit/img/placeholder.png';
                                
                                echo "
                                <div class='wardrobe-item-selector' onclick=\"selectWardrobeForEvent({$wardrobe_id}, '{$dress_name}', this)\" style=\"cursor: pointer; border: 3px solid #ddd; border-radius: 8px; padding: 8px; text-align: center; transition: all 0.3s; background: white;\">
                                    <img src='{$image_path}' alt='{$dress_name}' style=\"width: 100%; height: 80px; object-fit: cover; border-radius: 6px; margin-bottom: 6px;\">
                                    <small style=\"font-weight: bold; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #333; font-size: 12px;\">{$dress_name}</small>
                                    <small style=\"color: #999; font-size: 10px;\">{$category}</small>
                                    <input type='radio' name='wardrobe_id' value='{$wardrobe_id}' style=\"display: none;\">
                                </div>";
                            }
                            $wardrobe_query->close();
                            ?>
                        </div>
                        <div id="selected-wardrobe" style=\"padding: 10px; background: #f0f0f0; border-radius: 8px; text-align: center; font-weight: bold; color: #666; min-height: 24px;\">No dress selected</div>
                    </div>

                    <button type="submit" name="add_event" class="submit-btn">Add Event</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function selectWardrobeForEvent(wardrobeId, dressName, element) {
    // Remove previous selection styling
    document.querySelectorAll('.wardrobe-item-selector').forEach(el => {
        el.style.borderColor = '#ddd';
        el.style.backgroundColor = 'white';
    });
    
    // Mark selected item
    element.style.borderColor = '#FF69B4';
    element.style.backgroundColor = '#fff0f5';
    
    // Check the radio button
    const radio = element.querySelector('input[type="radio"]');
    radio.checked = true;
    
    // Update display text
    document.getElementById('selected-wardrobe').textContent = '✅ ' + dressName + ' selected';
    document.getElementById('selected-wardrobe').style.color = '#28a745';
}
</script>

</body>
</html>
