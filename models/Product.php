<?php

class Product
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    // Get all products
    public function getAll()
    {
        $result = $this->conn->query("SELECT * FROM products");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Find a single product by ID
    public function findById($id)
    {
        $stmt = $this->conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Find a single product by name
    public function findByName($name)
    {
        $stmt = $this->conn->prepare("SELECT * FROM products WHERE name = ?");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Update stock quantity after a transaction
    public function updateStock($id, $newQuantity)
    {
        $stmt = $this->conn->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");
        $stmt->bind_param("ii", $newQuantity, $id);
        return $stmt->execute();
    }

    // Get each product with its total stock value (quantity x unit_price)
    public function getSummary()
    {
        $result = $this->conn->query(
            "SELECT name, category, stock_quantity, unit_price,
                    (stock_quantity * unit_price) AS total_value
             FROM products"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
