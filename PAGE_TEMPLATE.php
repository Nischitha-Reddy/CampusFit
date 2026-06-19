<!-- CampusFit Page Template - Copy and customize for new pages -->
<?php
session_start();
require 'db.php';

// Check authentication
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Initialize variables
$success_message = '';
$error_message = '';

// Handle form submissions here
// if(isset($_POST['action'])){
//     // Process form data
// }

// Fetch data from database
// $stmt = $conn->prepare("SELECT * FROM table WHERE user_id = ?");
// $stmt->bind_param("i", $user_id);
// $stmt->execute();
// $result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CAMPUSFIT – Page Title</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/universal-styles.css">
    <style>
        /* Add page-specific styles here */
    </style>
</head>
<body>

<div class="page-container">

    <!-- PAGE HEADER -->
    <div class="page-header">
        <div class="header-left">
            <h1>CAMPUSFIT</h1>
            <p>Page Subtitle or Description</p>
        </div>
        <div class="header-right">
            <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
        </div>
    </div>

    <!-- SUCCESS/ERROR MESSAGES -->
    <?php if(!empty($success_message)): ?>
        <div class="success-message"><?php echo $success_message; ?></div>
    <?php endif; ?>

    <?php if(!empty($error_message)): ?>
        <div class="error-message"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <!-- MAIN CONTENT SECTION 1: Form Card -->
    <div class="form-card">
        <h2>Form Title</h2>
        <p>Form description or instructions</p>

        <form method="POST" action="<?php echo basename($_SERVER['PHP_SELF']); ?>">

            <div class="form-group">
                <label>Field Label *</label>
                <input type="text" name="field_name" placeholder="Enter value" required>
                <small>Helper text explaining the field</small>
            </div>

            <div class="form-group">
                <label>Select Field</label>
                <select name="select_field">
                    <option value="">-- Choose an option --</option>
                    <option value="option1">Option 1</option>
                    <option value="option2">Option 2</option>
                </select>
            </div>

            <div class="form-group">
                <label>Checkbox Field</label>
                <div class="checkbox-group">
                    <label><input type="checkbox" name="checkbox[]" value="1"> Checkbox 1</label>
                    <label><input type="checkbox" name="checkbox[]" value="2"> Checkbox 2</label>
                </div>
            </div>

            <button type="submit" name="action" class="btn-submit">Submit Form</button>
        </form>
    </div>

    <!-- CONTENT SECTION 2: Data Display Card -->
    <div class="content-card">
        <h2>Content Title</h2>
        <p>Content description</p>

        <!-- Table Example -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Column 1</th>
                        <th>Column 2</th>
                        <th>Column 3</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- PHP loop through data -->
                    <!-- <?php // foreach($data as $row): ?>
                    <tr>
                        <td><?php // echo $row['field1']; ?></td>
                        <td><?php // echo $row['field2']; ?></td>
                        <td><?php // echo $row['field3']; ?></td>
                        <td>
                            <a href="edit.php?id=<?php // echo $row['id']; ?>">Edit</a>
                        </td>
                    </tr>
                    <?php // endforeach; ?> -->
                </tbody>
            </table>
        </div>
    </div>

    <!-- CONTENT SECTION 3: Card Grid -->
    <div class="card-grid">

        <!-- Card 1 -->
        <div class="card-grid-item">
            <h3>Card Title 1</h3>
            <p>Card description and content goes here. This is a flexible grid card that can contain any content.</p>
            <button class="btn-primary">Action Button</button>
        </div>

        <!-- Card 2 - Purple Variant -->
        <div class="card-grid-item card-purple">
            <h3>Card Title 2</h3>
            <p>Purple background card. Good for highlighting important sections.</p>
            <button class="btn-primary" style="background: white; color: #8b5cf6;">Action Button</button>
        </div>

        <!-- Card 3 - Green Variant -->
        <div class="card-grid-item card-green">
            <h3>Card Title 3</h3>
            <p>Green background card. Good for success or positive states.</p>
            <button class="btn-primary">Action Button</button>
        </div>

    </div>

</div>

<!-- OPTIONAL: Page-specific JavaScript -->
<script>
    // Add page-specific functionality here
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize page
    });
</script>

</body>
</html>

<!-- STYLING NOTES:
================

Available CSS Classes:

CONTAINERS:
- .page-container - Main page wrapper
- .page-header - Header with title and nav
- .header-left, .header-right - Header sections

CARDS:
- .form-card - For forms
- .content-card - For content display
- .card-grid - Grid container for cards
- .card-grid-item - Individual grid card

COLORS:
- .card-purple - Purple background variant
- .card-green - Green background variant
- .card-pink - Pink background variant

FORMS:
- .form-group - Form field wrapper
- input, select, textarea - Form inputs
- .checkbox-group, .radio-group - Multiple choice groups

MESSAGES:
- .success-message - Success alert (green)
- .error-message - Error alert (red)
- .warning-message - Warning alert (orange)
- .info-message - Info alert (blue)

BUTTONS:
- .btn-submit - Full-width submit button (purple)
- .btn-primary - Primary action button
- .btn-secondary - Secondary action button
- .nav-link, .back-btn - Navigation links

TABLES:
- .table-container - Wrapper for scrollable table
- table - Table styling

RESPONSIVE:
- Automatically responsive via media queries
- Mobile: < 768px
- Tablet: 768px - 1199px
- Desktop: 1200px+

COLORS:
- Purple (#8b5cf6) - Primary
- Green (#c7ff00) - Success
- Red (#ff6b6b) - Error
- Pink (#f9a8d4) - Accent
- Black - Borders, dark elements
- Cream (#fdfaf5) - Background

==============
-->
