<?php

class Transaction
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // Insert a new transaction record
    public function create($productId, $itemName, $type, $quantity, $unitPrice, $remarks)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO transactions (product_id, item_name, transaction_type, quantity, unit_price, remarks)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        // i=integer, s=string, d=decimal
        $stmt->bind_param("issids", $productId, $itemName, $type, $quantity, $unitPrice, $remarks);
        return $stmt->execute();
    }

    // Get all transactions (inventory movement history)
    public function getAll()
    {
        $result = $this->conn->query(
            "SELECT t.id, t.item_name, t.transaction_type, t.quantity, t.unit_price,
                    t.remarks, t.transaction_time, p.category
             FROM transactions t
             JOIN products p ON t.product_id = p.id
             ORDER BY t.transaction_time DESC"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Get transactions grouped by product category
    public function groupByCategory()
    {
        $result = $this->conn->query(
            "SELECT p.category, t.transaction_type,
                    SUM(t.quantity) AS total_quantity,
                    COUNT(t.id) AS total_transactions
             FROM transactions t
             JOIN products p ON t.product_id = p.id
             GROUP BY p.category, t.transaction_type
             ORDER BY p.category"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Get transactions grouped by type (IN / OUT)
    public function groupByType()
    {
        $result = $this->conn->query(
            "SELECT transaction_type,
                    SUM(quantity) AS total_quantity,
                    COUNT(id) AS total_transactions
             FROM transactions
             GROUP BY transaction_type"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
