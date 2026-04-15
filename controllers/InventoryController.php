<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Transaction.php';

class InventoryController
{
    private $productModel;
    private $transactionModel;

    public function __construct()
    {
        global $conn;
        $this->productModel     = new Product($conn);
        $this->transactionModel = new Transaction($conn);
    }

    // GET /api/inventory/summary
    // Returns current stock quantity and total stock value for each item
    public function summary()
    {
        $items = $this->productModel->getSummary();

        // Calculate the overall total value across all products
        $grandTotal = array_sum(array_column($items, 'total_value'));

        http_response_code(200);
        echo json_encode([
            "message"     => "Inventory summary retrieved",
            "data"        => $items,
            "grand_total_value" => number_format($grandTotal, 2)
        ]);
    }

    // GET /api/reports/by-category
    // Returns stock movements grouped by category (Electronics, Accessories, Supplies)
    public function byCategory()
    {
        $rows = $this->transactionModel->groupByCategory();

        // Group the flat rows into a nested structure by category
        $grouped = [];

        foreach ($rows as $row) {
            $category = $row['category'];

            if (!isset($grouped[$category])) {
                $grouped[$category] = [];
            }

            $grouped[$category][] = [
                "transaction_type"   => $row['transaction_type'],
                "total_quantity"     => (int) $row['total_quantity'],
                "total_transactions" => (int) $row['total_transactions']
            ];
        }

        http_response_code(200);
        echo json_encode([
            "message" => "Transactions grouped by category",
            "data"    => $grouped
        ]);
    }

    // GET /api/reports/by-type
    // Returns transactions grouped by type (IN / OUT)
    public function byType()
    {
        $rows = $this->transactionModel->groupByType();

        // Cast numeric strings to actual integers/numbers
        $data = array_map(function ($row) {
            return [
                "transaction_type"   => $row['transaction_type'],
                "total_quantity"     => (int) $row['total_quantity'],
                "total_transactions" => (int) $row['total_transactions']
            ];
        }, $rows);

        http_response_code(200);
        echo json_encode([
            "message" => "Transactions grouped by type",
            "data"    => $data
        ]);
    }
}
