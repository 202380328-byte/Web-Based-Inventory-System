JERSON STREETFOOD INVENTORY SYSTEM
==================================

INSTALLATION
1. Start Apache and MySQL in the XAMPP Control Panel.
2. In phpMyAdmin, select the database named jerson_inventory.
3. Confirm it contains these four tables:
   - categories
   - products
   - stock_batches
   - stock_movements
4. Copy all PHP and CSS files from this folder into:
   C:\xampp\htdocs\ads_InventorySystem\
   Keep the files together in this one folder.
5. Open database.php and check:
   $dbname = 'jerson_inventory';
   $username = 'root';
   $password = '';
   Change these only if your MySQL setup uses different credentials.
6. Open this URL:
   http://localhost/ads_InventorySystem/

FEATURES
- Refreshed dashboard with inventory summary cards, low-stock alerts, expiring batches, and recent stock activity.
- Responsive HRMIS-inspired navigation and clean, consistent dashboard styling.
- Add, edit, and view ingredients and supplies.
- Record stock deliveries as individual batches with purchase and expiration dates.
- Record stock out; the system consumes the batches with the earliest expiration date first.
- View recent stock movements.

IMPORTANT NOTES
- This code expects the database schema discussed with the user:
  categories, products, stock_batches, stock_movements.
- The products table should include:
  product_id, product_code, product_name, category_id, unit, cost_price,
  reorder_level, description, created_at, updated_at.
- The stock_batches table should include:
  batch_id, product_id, batch_number, quantity_received, quantity_remaining,
  purchase_date, expiration_date, created_at.
- The stock_movements table should include:
  movement_id, product_id, batch_id, movement_type, quantity, notes, movement_date.
- Quantity fields are whole numbers in this version. If you need fractional quantities
  (for example 0.5 kg), change the quantity columns to DECIMAL and update the PHP
  validation to accept decimal numbers.
- This starter version does not include login/user accounts. Do not expose it publicly
  without adding authentication and appropriate security protections.
