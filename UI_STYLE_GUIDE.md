# 🎨 CampusFit UI/UX Style Guide

## Unified Design System for All Pages

This document outlines the consistent styling and UI framework to be applied across all CampusFit pages.

---

## 📐 Design Principles

### Color Palette
- **Primary Purple:** `#8b5cf6` - Buttons, highlights, accents
- **Background Cream:** `#fdfaf5` - Page background
- **Dark Text:** `#0f172a` - Primary text color
- **Border Black:** `black` - 3px borders on all cards
- **Success Green:** `#c7ff00` - Success states
- **Error Red:** `#ff6b6b` - Error states
- **Accent Pink:** `#f9a8d4` - Accent cards

### Typography
- **Font Family:** 'Segoe UI', sans-serif
- **Headers (h1, h2, h3):** Font-weight 800, UPPERCASE, 1px letter-spacing
- **Body Text:** Regular weight, sentence case, 1.6 line-height

### Spacing
- **Page Padding:** 40px (desktop), 20px (mobile)
- **Card Padding:** 25-30px
- **Margin Between Elements:** 20-30px
- **Gap in Grids:** 25px

---

## 🎯 Core Components

### 1. Page Container
```html
<div class="page-container">
    <!-- All page content -->
</div>
```
**Styles:**
- Max-width: 1200px
- Centered with auto margins
- Responsive padding

### 2. Page Header
```html
<div class="page-header">
    <div class="header-left">
        <h1>CAMPUSFIT</h1>
        <p>Subtitle/Description</p>
    </div>
    <div class="header-right">
        <a href="..." class="nav-link">Dashboard</a>
        <a href="..." class="back-btn">← Back</a>
    </div>
</div>
```

**Styles:**
- Flexbox with space-between
- Responsive wrapping on mobile
- Navigation buttons with hover effects

### 3. Card Styles

#### Form Card
```html
<div class="form-card">
    <h2>Title</h2>
    <p>Description</p>
    <form>...</form>
</div>
```
**Styles:**
- Max-width: 600px
- 3px black border
- 8px 8px black shadow
- 30px padding

#### Content Card
```html
<div class="content-card">
    <h2>Title</h2>
    <p>Description</p>
    <!-- Content -->
</div>
```
**Same as form-card**

#### Grid Cards
```html
<div class="card-grid">
    <div class="card-grid-item">
        <h3>Title</h3>
        <p>Description</p>
    </div>
</div>
```
**Styles:**
- Grid: repeat(auto-fit, minmax(300px, 1fr))
- Gap: 25px
- Hover effect: shadow and translate

### 4. Form Elements

#### Form Groups
```html
<div class="form-group">
    <label>Label Text</label>
    <input type="..." name="..." required>
    <small>Helper text</small>
</div>
```

#### Input/Select Styles
- 3px #ddd border, 10px border-radius
- 12px padding
- On focus: 3px #8b5cf6 border
- Font-size: 14px

#### Buttons
```html
<!-- Primary Submit Button -->
<button type="submit" class="btn-submit">Save</button>

<!-- Secondary Button -->
<button type="button" class="btn-secondary">Cancel</button>
```

**Styles:**
- Width: 100%
- 15px padding
- 3px black border
- 10px border-radius
- Box-shadow: 5px 5px 0 black
- Hover: translate(-2px, -2px), 7px 7px shadow

### 5. Messages

#### Success Message
```html
<div class="success-message">✅ Operation completed!</div>
```
**Styles:**
- Background: #c7ff00
- 3px black border
- Bold text

#### Error Message
```html
<div class="error-message">❌ Something went wrong!</div>
```
**Styles:**
- Background: #ff6b6b
- White text
- 3px black border

#### Warning & Info Messages
```html
<div class="warning-message">⚠ Warning text</div>
<div class="info-message">ℹ Info text</div>
```

### 6. Tables
```html
<div class="table-container">
    <table>
        <thead>
            <tr><th>Header</th></tr>
        </thead>
        <tbody>
            <tr><td>Data</td></tr>
        </tbody>
    </table>
</div>
```

**Styles:**
- Header: #8b5cf6 background, white text
- 3px black border on table
- 2px #ddd border on rows
- Hover: light gray background

---

## 📱 Responsive Design

### Breakpoints
- **Desktop:** 1200px+
- **Tablet:** 768px - 1199px
- **Mobile:** < 768px

### Mobile Adjustments
- Container padding: 20px instead of 40px
- Page header: flex-direction column
- Card grid: grid-template-columns 1fr
- Font sizes reduce by 10-15%

---

## 🎨 Color Variants

### Card Backgrounds
```html
<!-- Purple Card -->
<div class="card-grid-item card-purple">
    <h3>Title</h3>
    <p>White text description</p>
</div>

<!-- Green Card -->
<div class="card-grid-item card-green">
    <h3>Title</h3>
    <p>Dark text description</p>
</div>

<!-- Pink Card -->
<div class="card-grid-item card-pink">
    <h3>Title</h3>
    <p>Dark text description</p>
</div>
```

---

## ✨ Animation & Hover Effects

### Button Hover
```css
transform: translate(-2px, -2px);
box-shadow: 7px 7px 0 black;
```

### Card Hover
```css
transform: translateY(-3px);
box-shadow: 8px 8px 0 black;
```

### Input Focus
```css
border: 3px solid #8b5cf6;
box-shadow: 0 0 5px rgba(139, 92, 246, 0.3);
```

---

## 📋 Implementation Checklist

For each page, ensure:

- [ ] Page has `<div class="page-container">`
- [ ] Includes page header with title and back button
- [ ] Uses `<link rel="stylesheet" href="css/style.css">`
- [ ] Uses `<link rel="stylesheet" href="css/universal-styles.css">`
- [ ] All forms wrapped in `<div class="form-card">`
- [ ] All buttons use appropriate button classes
- [ ] All messages use appropriate message classes
- [ ] Mobile responsive with media queries
- [ ] Proper spacing between elements
- [ ] Consistent typography (h1, h2, h3, p)
- [ ] Form validation feedback
- [ ] Hover effects on interactive elements

---

## 🔗 Pages to Update

### Completed ✅
- wardrobe/online_wardrobe.php
- dashboard.php (new)

### Needs Styling
- [ ] calendar.php - Add page structure + styles
- [ ] recommendation.php - Add page structure + styles
- [ ] preferences.php - Update with universal styles
- [ ] favorites.php - Add page structure + styles
- [ ] profile.php - Create with styled template
- [ ] login.php - Ensure consistent styling
- [ ] signup.php - Ensure consistent styling
- [ ] verify_otp.php - Ensure consistent styling

---

## 💾 CSS Files

### style.css
- Global resets
- Body, heading styles
- Card base styles
- Button base styles
- Color variants
- Navbar styles
- Grid layouts

### universal-styles.css
- Page container & layout
- Form components
- Message boxes
- Tables
- Responsive design
- Animation & hover effects

---

## 📖 Usage Example

```html
<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/universal-styles.css">
</head>
<body>

<div class="page-container">
    <div class="page-header">
        <div class="header-left">
            <h1>Page Title</h1>
            <p>Subtitle</p>
        </div>
        <div class="header-right">
            <a href="dashboard.php" class="back-btn">← Back</a>
        </div>
    </div>

    <div class="form-card">
        <h2>Form Title</h2>
        <p>Form description</p>

        <form method="POST">
            <div class="form-group">
                <label>Field Label</label>
                <input type="text" name="field" required>
            </div>

            <button type="submit" class="btn-submit">Submit</button>
        </form>
    </div>
</div>

</body>
</html>
```

---

## 🎯 Best Practices

1. **Consistency First:** Use classes from universal-styles.css
2. **Mobile First:** Design for mobile, enhance for desktop
3. **Accessibility:** Use semantic HTML, proper labels
4. **Performance:** Minimize custom styles, reuse classes
5. **Readability:** Clear hierarchy, proper spacing
6. **Feedback:** Always provide user feedback (success/error messages)
7. **Testing:** Test on multiple devices and browsers

---

**Last Updated:** February 5, 2026
**Version:** 1.0
