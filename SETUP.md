# RestaurantApp Setup Guide

## Prerequisites
- PHP 7.4+
- MySQL 5.7+
- Apache/XAMPP

## Quick Setup (Automatic - Recommended!)

### Step 1: Clone/Pull the Repository
```bash
git clone <your-repo-url> RestaurantApp
cd RestaurantApp
```

### Step 2: Configure Database Connection (Optional)
Edit `api/config.php` only if your database credentials are different:
```php
$host = 'localhost';
$db = 'restaurant_app';
$user = 'root';
$pass = '';
```

### Step 3: Run Auto Migration
**Option A - Via Browser:**
1. Start Apache and MySQL in XAMPP Control Panel
2. Visit: `http://localhost/RestaurantApp/run_migration.php`

**Option B - Via Command Line:**
```bash
php run_migration.php
```

### Step 4: You're Done! 🎉
The script will automatically:
- ✅ Create database if it doesn't exist
- ✅ Create all required tables:
  - `users` (with all users from your database)
  - `items` (menu items)
  - `sub_items` (item variants)
  - `orders` (order history)
  - `order_items` (items in each order)
- ✅ Insert default admin user (if users table is new)
- ✅ Insert sample menu items and variants

### Step 5: Access the Application
- **Login Page:** http://localhost/RestaurantApp/public/index.html
- **Customer Menu:** http://localhost/RestaurantApp/public/menu.html
- **Admin Dashboard:** http://localhost/RestaurantApp/public/admin.html

## Default Credentials

**Admin User (Created Automatically):**
```
Username: admin
Password: admin123
Role: admin
```

**Your Existing Users:**
- Rohit
- Rahul
- Anshu
- nitish

## What Gets Created

### Tables
1. **users** 
   - User accounts with roles (admin/user)
   - All 5 users from your database are auto-inserted
   
2. **items** 
   - Menu items (can be parent items for variants)
   - Sample items: Tea, Coffee, Pizza, Burger, Fries, Coke
   
3. **sub_items** 
   - Item variants/options
   - Sample: Tea types, Coffee types
   
4. **orders** 
   - Customer order history
   
5. **order_items** 
   - Items in each order with pricing

### Sample Data
- **6 menu items** (Tea, Coffee, Pizza, Burger, Fries, Coke)
- **6 sub-items** (Tea and Coffee variants)
- **5 user accounts** (1 admin, 4 regular users)

## Manual Setup (If Automatic Fails)

### Option 1: Using phpMyAdmin
1. Open phpMyAdmin at http://localhost/phpmyadmin
2. Create database: `restaurant_app`
3. Import `db.sql` file

### Option 2: Using MySQL Command Line
```bash
mysql -u root -p < db.sql
```

### Option 3: Direct SQL
```bash
mysql -u root -p
CREATE DATABASE restaurant_app;
USE restaurant_app;
source db.sql;
```

## Troubleshooting

### Error: "Cannot connect to MySQL"
**Solution:** 
- Start MySQL from XAMPP Control Panel
- Verify connection settings in `api/config.php`
- Check if database credentials are correct

### Error: "Table already exists"
**Solution:**
- This is normal! The script is idempotent
- Run it again: `php run_migration.php`
- It will preserve existing data

### Error: "Access denied for user 'root'"
**Solution:**
- Update password in `api/config.php`
- Or run: `php run_migration.php` with correct credentials

### Users table missing but database exists
**Solution:**
- Run: `php run_migration.php`
- It will create only missing tables and users

### Cannot access menu or admin pages
**Solution:**
1. Check if you're logged in
2. Visit login page: http://localhost/RestaurantApp/public/index.html
3. Use credentials: `admin` / `admin123`

## Features

✅ **Authentication**
- User login/register system
- Role-based access (admin/user)

✅ **Admin Dashboard**
- Manage menu items
- Create parent items (with variants)
- Add/edit/delete items and sub-items

✅ **Customer Interface**
- Browse menu items
- Add items to cart
- Cart persistence (localStorage)
- Place orders with stock management

✅ **Orders**
- Order placement with transactional processing
- Stock management and validation
- Order confirmation with thank you message
- Order history

✅ **Database**
- Automatic setup (no manual SQL needed)
- Foreign keys and constraints
- Stock tracking

## File Structure
```
RestaurantApp/
├── api/
│   ├── config.php              ← Database config
│   ├── auth.php                ← Authentication helpers
│   ├── login.php               ← Login API
│   ├── register.php            ← Register API
│   ├── items.php               ← Get menu items
│   ├── orders.php              ← Place orders
│   ├── add_item.php            ← Admin: add item
│   ├── delete_item.php         ← Admin: delete item
│   ├── sub_items.php           ← Admin: manage variants
│   └── test_db.php             ← Test database connection
├── public/
│   ├── index.html              ← Login page
│   ├── menu.html               ← Customer menu
│   ├── admin.html              ← Admin dashboard
│   ├── css/
│   │   ├── style.css           ← Main styles
│   │   └── menu.css            ← Menu-specific styles
│   ├── js/
│   │   ├── app.js              ← Menu/cart logic
│   │   └── login.js            ← Auth logic
│   └── test_place_order.html   ← Order testing page
├── db.sql                       ← Database schema
├── run_migration.php            ← Auto-setup script
├── SETUP.md                     ← This file
└── README.md                    ← Project overview
```

## Database Connection Details

**File:** `api/config.php`

Default credentials (for XAMPP):
```php
$host = 'localhost';
$db = 'restaurant_app';
$user = 'root';
$pass = '';              // Empty for XAMPP
$charset = 'utf8mb4';
```

## Testing Setup

After setup, test these:

1. **Database Connection**
   - Visit: http://localhost/RestaurantApp/api/test_db.php

2. **Login**
   - Visit: http://localhost/RestaurantApp/public/index.html
   - Username: `admin`
   - Password: `admin123`

3. **Admin Dashboard**
   - After login, visit: http://localhost/RestaurantApp/public/admin.html
   - Test adding a new item

4. **Customer Menu**
   - After login, visit: http://localhost/RestaurantApp/public/menu.html
   - Test adding items to cart
   - Test placing an order

## Support & Debugging

### View Database Tables
```bash
mysql -u root -p restaurant_app
SHOW TABLES;
DESCRIBE users;
```

### Check Logs
- Browser console: F12 → Console tab
- Check for any JavaScript errors

### Reset Database
```bash
# Drop and recreate
mysql -u root -p
DROP DATABASE restaurant_app;
source db.sql;
```

Then run:
```bash
php run_migration.php
```

## Next Steps

1. ✅ Run migration script
2. ✅ Login with admin credentials
3. ✅ Add menu items via admin dashboard
4. ✅ Test customer menu
5. ✅ Place a test order
6. ✅ Verify order in database

## Questions?

Check the console logs (F12) and verify:
- Database connection in `api/config.php`
- MySQL is running
- All files are uploaded correctly

Happy ordering! 🍕🍵☕
