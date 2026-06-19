# 🌤️ Weather Feature Setup Guide

## ✅ Why You're Not Seeing Weather Changes

The weather feature requires an **OpenWeatherMap API Key** to fetch real-time weather data.

---

## 📋 Steps to Enable Weather Feature

### **Step 1: Get a Free API Key**
1. Go to: https://openweathermap.org/api
2. Click **Sign Up** (it's FREE)
3. Create an account with your email
4. Verify your email
5. Go to your **API Keys** page
6. Copy your **API Key** (usually starts with numbers/letters)

### **Step 2: Add API Key to config.php**

**File:** `c:\xampp\htdocs\campusfit\config.php`

**Find this line:**
```php
define('WEATHER_API_KEY', 'YOUR_OPENWEATHERMAP_API_KEY_HERE');
```

**Replace with:**
```php
define('WEATHER_API_KEY', 'YOUR_ACTUAL_API_KEY_HERE');
```

**Example:**
```php
define('WEATHER_API_KEY', '1a2b3c4d5e6f7g8h9i0j1k2l3m4n5o6p');
```

### **Step 3: Clear Browser Cache & Refresh**

1. **Hard Refresh** your page:
   - Windows/Linux: `Ctrl + Shift + R`
   - Mac: `Cmd + Shift + R`

2. Or clear browser cache:
   - Open DevTools (F12)
   - Right-click refresh button
   - Select "Empty cache and hard refresh"

### **Step 4: Access the Dashboard**

Visit: `http://localhost/campusfit/dashboard.php`

✅ You should now see:
- **TODAY** section with current temperature, condition, and humidity
- **TOMORROW** section with weather prediction and expected temperature

---

## 🎯 What You'll See

### Weather Card Display:
```
🌦 Weather Smart

TODAY
28°C
Clear Sky
Humidity: 65%

TOMORROW
Tomorrow will likely be clear and hot 🌞
Expected: ~30°C
```

---

## ❓ Troubleshooting

### **Still Not Showing Weather?**

1. **Check API Key is Valid:**
   - Make sure you copied the FULL API key
   - No extra spaces before/after

2. **Allow Internet Access:**
   - Weather feature requires internet connection
   - API calls go to: `api.openweathermap.org`

3. **Check City Name:**
   - Default city is "Mumbai"
   - To change city, edit line 11 in dashboard.php:
   ```php
   function getCurrentWeather($city = 'Mumbai') {  // Change 'Mumbai' to your city
   ```

4. **Check PHP Logs:**
   - Look in: `C:\xampp\apache\logs\error.log`
   - Or: `C:\xampp\mysql\data\error.log`

5. **Verify File Extension:**
   - Access: `dashboard.php` (NOT `dashboard.html`)
   - HTML files don't execute PHP code!

---

## 🔒 Security Note

✅ **Your API key is safe:**
- Stored locally in `config.php`
- Free tier allows 1000 calls/day
- Requests are server-side (client never sees the key)

---

## 📊 API Free Tier Limits

- **Calls per Minute:** 60
- **Calls per Day:** 1,000,000
- **Features:** Weather, 5-Day Forecast

More than enough for a single-user application!

---

## 🚀 Next Steps

Once weather is working:
1. Try the **Get Outfit Suggestion** button
2. Check **Event Calendar**
3. Set your **Preferences**

---

**Last Updated:** February 10, 2026
