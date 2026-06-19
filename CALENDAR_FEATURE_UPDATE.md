# Calendar Event & Dress Selection Feature Update

## Overview
The calendar event system has been upgraded to allow users to directly specify the type of dress they need for each event, along with detailed descriptions. This replaces the previous "Wardrobe Item" selection approach.

## Changes Made

### 1. **Calendar HTML Form** (`calendar.html`)
**Removed:**
- "Wardrobe Item" dropdown that required users to select from their existing wardrobe

**Added:**
- **Dress Type** - Dropdown with predefined options:
  - Formal
  - Semi-Formal
  - Casual
  - Sports/Athletic
  - Party Wear
  - Traditional
  - Business Casual
  
- **Dress Description** - Text area where users can provide detailed requirements
  - Example: "Blue formal shirt with black pants, leather belt and black shoes"
  - Example: "Comfortable athleisure wear for outdoor activities"

### 2. **Database Schema Update** (`calendar_events` table)

**New Columns Added:**
```sql
ALTER TABLE calendar_events ADD COLUMN dress_type VARCHAR(100) DEFAULT 'Casual';
ALTER TABLE calendar_events ADD COLUMN dress_description TEXT;
ALTER TABLE calendar_events ADD COLUMN reminder_sent TINYINT DEFAULT 0;
```

**Removed Column:**
- `wardrobe_id` (optional - can be kept for backward compatibility)

**Updated Table Structure:**
```sql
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
```

### 3. **Backend Updates**

#### 3a. **calendar.php**
- Updated to accept `dress_type` and `dress_description` instead of `wardrobe_id`
- Validates both new fields are filled
- Stores dress information in the database

#### 3b. **send_event_reminders.php**
- Fetches event details including dress type and description
- Includes dress code and requirements in the notification email
- Format of notification:
  ```
  Event: [Title]
  Event Type: [Type]
  Dress Code: [Dress Type]
  Details: [User's Description]
  ```

#### 3c. **send_recommendation_email.php**
- Updated to retrieve dress information from events
- Generates styled email with event-specific dress requirements
- Includes weather recommendations
- Markup includes event details in formatted cards

#### 3d. **recommendation.php**
- Simplified to display dress requirements directly from event settings
- Shows event title, type, dress code, and description
- Weather-based suggestions included

### 4. **Database Migration Script** (`migrate_calendar_events.php`)
A migration script is provided to safely update existing databases:
- Adds new columns if they don't exist
- Adds tracking column for sent reminders
- Provides visual feedback on migration progress
- **Usage:** Access `/migrate_calendar_events.php` from the browser after login

## Implementation Steps

### Step 1: Run Database Migration
1. Login to the application
2. Navigate to: `http://yoursite.com/migrate_calendar_events.php`
3. The script will automatically add the new columns
4. Verify the migration completed successfully

### Step 2: Verify Files Updated
The following files have been automatically updated:
- ✅ `calendar.html` - Form UI
- ✅ `calendar.php` - Form processing
- ✅ `send_event_reminders.php` - Notification system
- ✅ `send_recommendation_email.php` - Email recommendations
- ✅ `recommendation.php` - Recommendation display
- ✅ `SECURITY_GUIDE.md` - Documentation
- ✅ `migrate_calendar_events.php` - Migration tool

## User Workflow

### Adding an Event:
1. User clicks "Open Calendar" button
2. Fills in event details:
   - Event Name: "Lab Session"
   - Event Date: "2026-02-15"
   - Event Type: "Lab Day"
3. **NEW:** Selects Dress Type: "Casual"
4. **NEW:** Types Dress Description: "Comfortable casual wear - jeans and t-shirt with closed shoes"
5. Selects Recurrence: "Once"
6. Clicks "Save Event"

### Receiving Notifications:
- **On Event Date (Next Day Reminder):**
  - Email subject: Event reminder
  - Body includes:
    - Event title and type
    - Dress code (Dress Type)
    - Specific dress requirements from description
    - Weather recommendation
  
- **Daily Reminders:**
  - If recurrence is set to "daily", notification includes dress code and description

## Data Storage
Events are now stored with this structure:
```json
{
  "event_id": 1,
  "user_id": 5,
  "title": "Lab Session",
  "event_date": "2026-02-15",
  "event_type": "Lab Day",
  "dress_type": "Casual",
  "dress_description": "Comfortable casual wear - jeans and t-shirt with closed shoes",
  "recurrence": "once",
  "weekdays": null,
  "reminder_sent": 0
}
```

## Notification Format

### Email Notification Example:
```
Subject: Reminder: Your Event Tomorrow!

Hi [User Name],

You have an event scheduled for tomorrow:

┌─────────────────────────────────────┐
│ Lab Session                         │
│ Event Type: Lab Day                 │
│ Dress Code: Casual                  │
│ Dress Details: Comfortable casual   │
│ wear - jeans and t-shirt with       │
│ closed shoes                        │
└─────────────────────────────────────┘

Make sure to wear the appropriate outfit for this event!
```

## Benefits

1. **More Flexible:** Users can describe exactly what they need instead of selecting from predefined items
2. **Personalized Reminders:** Each event has specific dress requirements
3. **Clear Communication:** Users get detailed instructions on what to wear
4. **Better Organization:** Events with dress codes are tracked and reminded via email
5. **Data Persistence:** All dress preferences are stored in the database for future reference

## Backward Compatibility

If you have existing events with `wardrobe_id`:
- The `wardrobe_id` column can be kept for backward compatibility
- New events will use the new `dress_type` and `dress_description` fields
- Reports/queries can be updated to ignore `wardrobe_id` or migrate the data

## Troubleshooting

### "Column not found" Error
**Solution:** Run the migration script at `migrate_calendar_events.php`

### Notifications not sending
**Solution:** 
- Check that `send_event_reminders.php` is scheduled via cron job
- Verify email settings in `send_otp.php`
- Check user has email verified status in database

### Migration script shows errors
**Solution:** 
- Ensure you're logged in
- Check database user has ALTER TABLE privileges
- Verify column names don't already exist

## Future Enhancements

Potential improvements:
- Add image upload for dress requirements
- Include outfit suggestions based on dress type
- Add shared event notifications for group events
- Weather-adaptive dress suggestions
- Integration with clothing inventory tracking

---

**Last Updated:** February 9, 2026
**Version:** 2.0 (Dress Selection Feature)
