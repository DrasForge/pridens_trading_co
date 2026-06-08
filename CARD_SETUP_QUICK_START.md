# Quick Start Guide - Subscriber Card Customization

## 🚀 Setup in 3 Steps

### Step 1: Run Database Migration
```bash
php admin_API/migrate_subscriber_card_themes.php
```

This adds the `card_theme` column to your subscribers table.

### Step 2: Open Admin Dashboard
Navigate to:
```
http://localhost/pridens_admin/subscriber_cards.html
```

### Step 3: Start Customizing
- See all subscribers with their card designs
- Click "Customize Card" to edit theme
- Select presets or create custom colors
- Save changes instantly

---

## 📱 Card Sizes (Standard)
- **Compact:** 280×176px (small screens)
- **Standard:** 340×214px (dashboards) ← Recommended
- **Large:** 400×252px (feature displays)

## 🎨 Preset Themes
```
1. Aurora     → Blue with waves
2. Sunset     → Pink with geometric
3. Teal Grid  → Teal with dots
4. Midnight   → Dark with stripes
5. Mint       → Green with diagonal
6. Coral      → Orange solid
```

## 🎭 Pattern Options
- Waves
- Geometric
- Dots
- Stripes
- Diagonal
- Stars
- None (solid color)

## 📊 API Endpoints

### Get Theme (Single Subscriber)
```
GET /admin_API/get_subscriber_card_theme.php?account_id=1
```

### Get All Themes
```
GET /admin_API/get_all_subscriber_card_themes.php
```

### Save Theme
```
POST /admin_API/save_subscriber_card_theme.php
Body: { account_id, bgColor, txtColor, pattern, opacity }
```

## 💻 Mobile Component Usage

```html
<div id="cardContainer"></div>
<script src="subscriber_card_component.js"></script>
<script>
    const card = new SubscriberCard('cardContainer', {
        accountId: 1,
        points: 25000,
        subscriberName: 'John Doe',
        cardSize: 'standard'
    });
    card.loadTheme(); // Auto-load from API
</script>
```

## 🔧 Files Created

**Database:**
- `admin_API/migrate_subscriber_card_themes.php` - Setup

**Admin UI:**
- `admin_folder/subscriber_cards.html` - Main page
- `admin_folder/css/subscriber_cards.css` - Styles
- `admin_folder/js/subscriber_cards.js` - Logic

**APIs:**
- `admin_API/get_subscriber_card_theme.php` - Fetch one
- `admin_API/get_all_subscriber_card_themes.php` - Fetch all
- `admin_API/save_subscriber_card_theme.php` - Save/Update

**Mobile:**
- `pridens_mobile_app/subscriber_card_component.js` - Reusable component
- `pridens_mobile_app/subscriber_card_display.html` - Example page

## ✨ Features

✅ Per-subscriber customization  
✅ Real-time preview  
✅ 6 preset themes  
✅ 7 pattern options  
✅ Industry-standard card size  
✅ Mobile responsive  
✅ No dependencies  
✅ Reusable component  

## 🔐 Security

- Input validation
- Color format checks
- Pattern whitelisting
- Opacity range validation
- XSS protection

---

**Questions?** Check `SUBSCRIBER_CARD_CUSTOMIZATION.md` for full documentation.
