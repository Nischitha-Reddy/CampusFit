# CampusFit Security & Configuration Guide

## 🔐 Issues Fixed

### 1. ✅ SQL Injection Vulnerabilities (CRITICAL)
**Files Fixed:**
- `wardrobe/save_dress.php` - Converted to prepared statements
- `send_recommendation.php` - Converted to prepared statements
- `wardrobe/online_wardrobe.php` - Converted all queries to prepared statements
- `calendar.php` - Added input validation and prepared statements
- `preferences.php` - Enhanced error handling with prepared statements

**What was changed:**
```php
// BEFORE (Vulnerable):
mysqli_query($conn, "INSERT INTO user_wardrobe VALUES ('$user_id', '$dress_name', '$category_id', '$image_id')");

// AFTER (Secure):
$stmt = $conn->prepare("INSERT INTO user_wardrobe VALUES (?, ?, ?, ?)");
$stmt->bind_param("isii", $user_id, $dress_name, $category_id, $image_id);
$stmt->execute();
```

### 2. ✅ Input Validation Added
- All user inputs are now trimmed and validated
- Numeric inputs are cast to integers
- Dates are validated with regex patterns
- HTML special characters are escaped with `htmlspecialchars()`

### 3. ✅ Security Checks Added
**Files Updated:**
- `recommendation.php` - Session verification and token validation using `hash_equals()`
- `favorites.php` - User ownership validation before accessing data
- `add_to_favorites.php` - Session verification and input validation

### 4. ✅ Configuration File Created
**New File:** `config.php`
- Centralized configuration management
- API key storage (avoid hardcoding)
- Database configuration in one place
- Security and email settings

### 5. ✅ Database Connection Enhanced
**File:** `db.php`
- Now uses `config.php` for centralized configuration
- UTF-8 charset set explicitly
- Better error handling

### 6. ✅ Weather API Configuration
**File:** `weather.php`
- Now uses `config.php` for API key
- Graceful fallback to 'normal' weather if API is unavailable
- Error handling for missing/invalid API responses

---

## 🔧 Configuration Steps

### Step 1: Set Up Weather API
1. Go to https://openweathermap.org/api
2. Create a free account and get your API key
3. Open `config.php` and replace:
```php
define('WEATHER_API_KEY', 'YOUR_OPENWEATHERMAP_API_KEY_HERE');
```
with your actual API key

### Step 2: Configure Application URL
Open `config.php` and set:
```php
define('APP_URL', 'https://yourdomain.com');
```

### Step 3: Configure Email Settings
Open `config.php` and update:
```php
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');
```

### Step 4: Database Setup
The `config.php` already has your database credentials. Update if needed:
```php
define('DB_SERVERNAME', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'campusfit');
```

---

## 📋 Required Database Tables

Ensure these tables exist in your `campusfit` database:

```sql
-- Users table
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100),
    email VARCHAR(100) UNIQUE,
    password VARCHAR(255),
    gender VARCHAR(10),
    city VARCHAR(100),
    email_verified BOOLEAN DEFAULT 0,
    is_first_login BOOLEAN DEFAULT 1,
    recommendation_token VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Wardrobe Categories
CREATE TABLE wardrobe_categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(100)
);

-- Wardrobe Images
CREATE TABLE wardrobe_images (
    image_id INT PRIMARY KEY AUTO_INCREMENT,
    image_path VARCHAR(255)
);

-- User Wardrobe
CREATE TABLE user_wardrobe (
    wardrobe_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    dress_name VARCHAR(100),
    category_id INT,
    image_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (category_id) REFERENCES wardrobe_categories(category_id),
    FOREIGN KEY (image_id) REFERENCES wardrobe_images(image_id)
);

-- Wardrobe Favorites (for heart/favorite button)
CREATE TABLE wardrobe_favorites (
    favorite_id INT PRIMARY KEY AUTO_INCREMENT,
    wardrobe_id INT,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_favorite (wardrobe_id, user_id),
    FOREIGN KEY (wardrobe_id) REFERENCES user_wardrobe(wardrobe_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- Calendar Events
CREATE TABLE calendar_events (
    event_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    title VARCHAR(100),
    event_date DATE,
    event_type VARCHAR(50),
    dress_type VARCHAR(100),
    dress_description TEXT,
    recurrence VARCHAR(20) DEFAULT 'once',
    weekdays VARCHAR(100),
    reminder_sent TINYINT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- User Preferences
CREATE TABLE preferences (
    pref_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE,
    favorite_color VARCHAR(50),
    style VARCHAR(50),
    comfort VARCHAR(50),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- Outfits
CREATE TABLE outfits (
    outfit_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    color VARCHAR(50),
    occasion VARCHAR(100),
    weather VARCHAR(20),
    image_path VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- Favorites
CREATE TABLE favorites (
    favorite_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    outfit_id INT,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (outfit_id) REFERENCES outfits(outfit_id)
);
```

---

## 🛡️ Best Practices Applied

1. **Prepared Statements** - All database queries use parameterized statements
2. **Input Validation** - All user inputs are validated and sanitized
3. **Session Security** - Session ownership verified before operations
4. **Error Handling** - Database errors are caught and reported
5. **HTML Escaping** - Output is escaped to prevent XSS attacks
6. **Configuration Centralization** - Sensitive config stored in one file
7. **Token Comparison** - Uses `hash_equals()` for secure token comparison

---

## ⚠️ Still TODO (Lower Priority)

1. **CSRF Protection** - Add CSRF tokens to all forms
2. **Rate Limiting** - Implement rate limiting on login attempts
3. **Password Requirements** - Enforce strong password policies
4. **Duplicate Files** - Remove `save_dress.php` from root (keep only in `/wardrobe`)
5. **File Extension Check** - Change `dashboard.html` to `dashboard.php`
6. **Logging** - Add security event logging
7. **Two-Factor Authentication** - Consider implementing 2FA

---

## 📞 Support

For any security issues or questions, contact your system administrator.

Last Updated: February 5, 2026
