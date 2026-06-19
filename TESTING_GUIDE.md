# Calendar Feature Testing Guide

## Quick Start - Testing the New Dress Selection Feature

### Step 1: Database Setup
1. Open your browser and go to: `http://localhost/campusfit/migrate_calendar_events.php`
2. Login with a test account
3. Verify all migrations completed successfully
4. You should see checkmarks (✓) for each column addition

### Step 2: Test Event Creation
1. Login to the application
2. Go to Calendar / Dashboard
3. Click "Open Calendar" button
4. Fill in the form:
   ```
   Event Name: Team Meeting
   Event Date: [Tomorrow's date]
   Event Type: College Function
   Dress Type: Formal
   Dress Description: Black formal shirt, dress pants, formal shoes and formal accessories
   Recurrence: Once
   ```
5. Click "Save Event"
6. You should see: "Event added successfully!"

### Step 3: Verify Database Storage
Connect to your database and run:
```sql
SELECT * FROM calendar_events WHERE user_id = [Your User ID];
```

You should see:
- ✓ dress_type = 'Formal'
- ✓ dress_description = 'Black formal shirt, dress pants, formal shoes and formal accessories'
- ✓ reminder_sent = 0 (initially)

### Step 4: Test Different Dress Types
Create multiple events with different dress types:

**Test Event 1 - Formal:**
- Dress Type: Formal
- Description: White dress shirt, black blazer, tie, formal shoes

**Test Event 2 - Casual:**
- Dress Type: Casual
- Description: T-shirt, jeans, comfortable sneakers

**Test Event 3 - Sports:**
- Dress Type: Sports/Athletic
- Description: Athletic shorts, sports t-shirt, running shoes

**Test Event 4 - Party:**
- Dress Type: Party Wear
- Description: Elegant dress/suit, nice shoes, accessories

### Step 5: Test Recurrence Options

**Daily Event:**
- Dress Type: Business Casual
- Dress Description: Shirt with trousers/skirt, comfortable shoes
- Recurrence: Daily

**Weekly Event:**
- Dress Type: Casual
- Dress Description: Lab coat recommended, closed shoes
- Recurrence: Weekly
- Select: Monday, Wednesday, Friday

### Step 6: Test Email Notifications

To manually trigger email reminders:

1. Create an event with **tomorrow's date**
2. Run: `send_event_reminders.php` from your browser or via cron
   ```
   http://localhost/campusfit/send_event_reminders.php
   ```
3. Check your email inbox (check spam folder too)
4. Email should contain:
   - ✓ Event title
   - ✓ Event type
   - ✓ Dress code
   - ✓ Dress description
   - ✓ Weather recommendation

### Step 7: Test Recommendation Page

1. Create an event for tomorrow
2. Go to: `http://localhost/campusfit/recommendation.php`
3. You should see:
   - ✓ Event information displayed
   - ✓ Dress type shown
   - ✓ Dress description shown
   - ✓ Weather recommendation

### Step 8: Test with Recurring Events

**Saturday Class (Weekly):**
1. Create event with date next Saturday
2. Set recurrence to "Weekly"
3. Select only "Saturday" in weekdays
4. Dress Type: "Sports/Athletic"
5. Description: "PE class appropriate - athletic wear, sneakers"
6. Save and verify it appears for every Saturday

## Expected User Interface Changes

### Before (Old System):
```
Form Fields:
- Event Name: ✓
- Event Date: ✓
- Event Type: ✓
- Wardrobe Item: [Dropdown from existing items] ✗ REMOVED
- Recurrence: ✓
```

### After (New System):
```
Form Fields:
- Event Name: ✓
- Event Date: ✓
- Event Type: ✓
- Dress Type: [Formal, Casual, Sports/Athletic, Party Wear, etc.] ✓ NEW
- Dress Description: [Large text area for custom details] ✓ NEW
- Recurrence: ✓
```

## Notification Format

### Email Subject:
```
Reminder: Your Event Tomorrow!
```

### Email Body Structure:
```
Hi [User Name],

You have an event scheduled for tomorrow:

┌────────────────────────────────────────┐
│ Event Title                            │
│ Event Type: [Type]                     │
│ Dress Code: [Dress Type]               │
│ Dress Details: [User Description]      │
└────────────────────────────────────────┘

[Weather Recommendation]

Make sure to wear the appropriate outfit for this event!
```

## Checklist for Full Testing

- [ ] Database migration runs without errors
- [ ] New columns exist in calendar_events table
- [ ] Calendar form displays Dress Type dropdown
- [ ] Dress Description text area is visible
- [ ] Event saves successfully with dress info
- [ ] Data is correctly stored in database
- [ ] Email notifications include dress information
- [ ] Recommendation page displays dress requirements
- [ ] Recurring events work with new fields
- [ ] Form validation requires both dress fields
- [ ] Error messages display if fields are empty

## Common Test Scenarios

### Scenario 1: Office Day
```
Title: Office Presentation
Type: College Function
Dress Type: Formal
Description: Dark blazer, white shirt, formal trousers, tie/scarf, leather shoes
Recurrence: Once
Date: [Specific date]
```
**Expected:** Email notification with formal dress code

### Scenario 2: Lab Day
```
Title: Chemistry Lab
Type: Lab Day
Dress Type: Casual
Description: Lab coat provided, wear closed shoes and comfortable clothes
Recurrence: Weekly
Days: Tuesday, Thursday
```
**Expected:** Notifications on Tuesdays and Thursdays with lab dress requirements

### Scenario 3: Campus Event
```
Title: Annual College Fest
Type: College Function
Dress Type: Party Wear
Description: Colorful ethnic wear welcome, comfortable shoes for walking, accessories optional
Recurrence: Once
Date: [Event date]
```
**Expected:** Email with party wear recommendations

## Troubleshooting Tests

### Test 1: Empty Dress Fields
1. Try to submit form without Dress Type
2. Expected: Form validation error
3. Try to submit without Dress Description
4. Expected: Form validation error

### Test 2: Special Characters in Description
1. Add event with special characters: éàü, @#$, HTML tags
2. Expected: Characters are properly escaped and stored
3. Verify in database: `SELECT dress_description FROM calendar_events`

### Test 3: Long Descriptions
1. Add event with very long description (500+ characters)
2. Expected: All text is stored and displayed
3. Check email format doesn't break

### Test 4: Multiple Events Same Day
1. Create 2-3 events for the same date
2. Expected: Email shows all events with their dress codes
3. Each event displayed separately

## Performance Testing

### Load Test
1. Create 50+ events for tomorrow's date
2. Run: `send_event_reminders.php`
3. Expected: Completes in reasonable time (< 30 seconds)
4. All emails sent successfully

## Browser Compatibility

Test the form on:
- [ ] Chrome/Edge
- [ ] Firefox
- [ ] Safari
- [ ] Mobile browsers

All should show:
- ✓ Dropdown options clearly visible
- ✓ Text area properly sized
- ✓ Form responsive
- ✓ No styling issues

---

**Test Date:** February 9, 2026
**Feature Version:** 2.0
