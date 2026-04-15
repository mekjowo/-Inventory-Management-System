# Inventory Management System — PHP Vanilla + MySQL

A RESTful API for managing product inventory, stock transactions, and reports.

---

## Tech Stack

- PHP (Vanilla)
- MySQL
- XAMPP (Apache + MySQL)

---

## Project Structure

```
inventory-system/
├── config/
│   └── database.php              # MySQL connection
├── controllers/
│   ├── TransactionController.php # Handles transaction endpoints
│   └── InventoryController.php   # Handles summary and report endpoints
├── database/
│   ├── seeds.json                # Product seed data
│   └── seed.php                  # Seeder script
├── models/
│   ├── Product.php               # Product DB queries
│   └── Transaction.php           # Transaction DB queries
├── routes/
│   └── api.php                   # All API route definitions
├── .htaccess                     # URL rewriting to index.php
├── index.php                     # Application entry point
└── README.md
```

---

## Setup Instructions

### 1. Requirements
- XAMPP installed and running (Apache + MySQL)
- PHP 7.4 or higher

### 2. Clone / Copy the Project
Place the project folder inside:
```
C:\xampp\htdocs\inventory-system
```

### 3. Create the Database
Open phpMyAdmin at `http://localhost/phpmyadmin` and run the following SQL:

```sql
CREATE DATABASE inventory_system;

USE inventory_system;

CREATE TABLE products (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(100) NOT NULL,
    category       VARCHAR(50)  NOT NULL,
    unit_price     DECIMAL(10,2) NOT NULL,
    stock_quantity INT NOT NULL DEFAULT 0,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE transactions (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    product_id       INT NOT NULL,
    item_name        VARCHAR(100) NOT NULL,
    transaction_type ENUM('IN', 'OUT') NOT NULL,
    quantity         INT NOT NULL,
    unit_price       DECIMAL(10,2) NOT NULL,
    remarks          VARCHAR(255) NULL,
    transaction_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id)
);
```

### 4. Seed the Products
Visit this URL in your browser:
```
http://localhost/inventory-system/database/seed.php
```

You should see:
```
Inserted: Laptop
Inserted: Keyboard
Inserted: Mouse
Inserted: A4 Paper
Inserted: LAN Cable

Done. 5 product(s) seeded.
```

### 5. You're ready!
The API endpoints are accessible at:

| Method | Endpoint |
|--------|----------|
| POST | `http://localhost/inventory-system/api/transactions` |
| GET | [http://localhost/inventory-system/api/transactions](http://localhost/inventory-system/api/transactions) |
| GET | [http://localhost/inventory-system/api/inventory/summary](http://localhost/inventory-system/api/inventory/summary) |
| GET | [http://localhost/inventory-system/api/reports/by-category](http://localhost/inventory-system/api/reports/by-category) |
| GET | [http://localhost/inventory-system/api/reports/by-type](http://localhost/inventory-system/api/reports/by-type) |

> **Note:** POST links are not clickable because browsers cannot send POST requests with a JSON body directly. Use Postman for POST testing.

---

## API Endpoints

### POST /api/transactions
Add a stock transaction (IN or OUT).

**Request Body:**
```json
{
    "item_name": "Laptop",
    "quantity": 5,
    "transaction_type": "OUT",
    "remarks": "Sold to client"
}
```

**Success Response (201):**
```json
{
    "message": "Transaction recorded successfully",
    "item": "Laptop",
    "type": "OUT",
    "quantity": 5,
    "previous_stock": 20,
    "new_stock": 15
}
```

**Validation Error (400):**
```json
{
    "error": "item_name, quantity, and transaction_type are required"
}
```

**Insufficient Stock (422):**
```json
{
    "error": "Not enough stock",
    "current_stock": 3,
    "requested": 5
}
```

---

### GET /api/transactions
Retrieve all inventory movement history.

**Response (200):**
```json
{
    "message": "All transactions retrieved",
    "data": [
        {
            "id": 1,
            "item_name": "Laptop",
            "transaction_type": "OUT",
            "quantity": 5,
            "unit_price": "3500.00",
            "remarks": "Sold to client",
            "transaction_time": "2025-11-17 10:30:00",
            "category": "Electronics"
        }
    ]
}
```

---

### GET /api/inventory/summary
Returns current stock quantity and total stock value for each item.

**Response (200):**
```json
{
    "message": "Inventory summary retrieved",
    "data": [
        {
            "name": "Laptop",
            "category": "Electronics",
            "stock_quantity": 15,
            "unit_price": "3500.00",
            "total_value": "52500.00"
        },
        {
            "name": "Keyboard",
            "category": "Accessories",
            "stock_quantity": 50,
            "unit_price": "120.00",
            "total_value": "6000.00"
        }
    ],
    "grand_total_value": "58500.00"
}
```

---

### GET /api/reports/by-category
Returns stock movements grouped by product category.

**Response (200):**
```json
{
    "message": "Transactions grouped by category",
    "data": {
        "Electronics": [
            { "transaction_type": "IN",  "total_quantity": 10, "total_transactions": 2 },
            { "transaction_type": "OUT", "total_quantity": 5,  "total_transactions": 1 }
        ],
        "Accessories": [
            { "transaction_type": "IN",  "total_quantity": 20, "total_transactions": 3 }
        ]
    }
}
```

---

### GET /api/reports/by-type
Returns transactions grouped by type (IN / OUT).

**Response (200):**
```json
{
    "message": "Transactions grouped by type",
    "data": [
        { "transaction_type": "IN",  "total_quantity": 30, "total_transactions": 5 },
        { "transaction_type": "OUT", "total_quantity": 10, "total_transactions": 3 }
    ]
}
```

---

## Additional Questions

### a. Extensibility — New Category

Currently, `category` is stored as a plain `VARCHAR` column in the `products` table. To allow new categories via an API:

1. Create a separate `categories` table with `id` and `name` columns
2. Replace `category VARCHAR` in `products` with `category_id INT` as a foreign key
3. Add a `CategoryController` with CRUD endpoints:
   - `POST /api/categories` — create a new category
   - `GET /api/categories` — list all categories
4. When creating a product, validate that the submitted `category_id` exists in the `categories` table

This way, categories are dynamic and managed through the API rather than being hard-coded strings.

---

### b. Extensibility — Pricing Updates

The current design stores `unit_price` directly on the `products` table. If prices change, historical transactions would still be accurate because each transaction already records its own `unit_price` snapshot at the time it was created.

To maintain a full price history:

1. Create a `product_price_history` table:
   ```sql
   CREATE TABLE product_price_history (
       id             INT AUTO_INCREMENT PRIMARY KEY,
       product_id     INT NOT NULL,
       unit_price     DECIMAL(10,2) NOT NULL,
       effective_from TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
       effective_to   TIMESTAMP NULL,
       FOREIGN KEY (product_id) REFERENCES products(id)
   );
   ```
2. When a price update is requested, set `effective_to = NOW()` on the current record and insert a new row with the new price and `effective_to = NULL`
3. The "current price" is always the record where `effective_to IS NULL`

---

### c. Low Stock Alerts

After every OUT transaction, check if the updated `stock_quantity` falls below a defined threshold (e.g. 10 units):

**Option 1 — API endpoint (simplest):**
Add `GET /api/alerts/low-stock` that queries:
```sql
SELECT * FROM products WHERE stock_quantity < 10
```

**Option 2 — Automatic alert on transaction:**
In `TransactionController::store()`, after updating the stock:
```php
if ($newStock < LOW_STOCK_THRESHOLD) {
    // log to an alerts table, or send an email via mail()
}
```

Create an `alerts` table to log each low-stock event with `product_id`, `stock_quantity`, and `alerted_at`. This gives a history of when items ran low.

---

### d. (Optional) Multi-Branch Support

To support multiple branches or warehouses:

1. Create a `branches` table with `id` and `name`
2. Replace the single `stock_quantity` on `products` with a pivot table:
   ```sql
   CREATE TABLE branch_inventory (
       id             INT AUTO_INCREMENT PRIMARY KEY,
       branch_id      INT NOT NULL,
       product_id     INT NOT NULL,
       stock_quantity INT NOT NULL DEFAULT 0,
       FOREIGN KEY (branch_id)  REFERENCES branches(id),
       FOREIGN KEY (product_id) REFERENCES products(id)
   );
   ```
3. Add `branch_id` to the `transactions` table so every movement is tied to a specific branch
4. All stock queries and reports would then be filterable by `branch_id`

This allows each branch to have its own stock levels while sharing the same product catalog.
