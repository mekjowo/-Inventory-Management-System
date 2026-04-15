<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Transaction.php';

class TransactionController
{
    private $productModel;
    private $transactionModel;

    public function __construct()
    {
        global $conn;
        $this->productModel    = new Product($conn);
        $this->transactionModel = new Transaction($conn);
    }

    // POST /api/transactions — add a new stock transaction
    public function store()
    {
        $data = json_decode(file_get_contents("php://input"), true);

        // --- Validation ---
        if (empty($data['item_name']) || empty($data['quantity']) || empty($data['transaction_type'])) {
            http_response_code(400);
            echo json_encode(["error" => "item_name, quantity, and transaction_type are required"]);
            return;
        }

        if (!in_array(strtoupper($data['transaction_type']), ['IN', 'OUT'])) {
            http_response_code(400);
            echo json_encode(["error" => "transaction_type must be IN or OUT"]);
            return;
        }

        if (!is_numeric($data['quantity']) || (int)$data['quantity'] <= 0) {
            http_response_code(400);
            echo json_encode(["error" => "quantity must be a positive number"]);
            return;
        }

        $itemName = trim($data['item_name']);
        $quantity = (int)$data['quantity'];
        $type     = strtoupper($data['transaction_type']);
        $remarks  = $data['remarks'] ?? null;

        // --- Find product by name using the model (safe, prepared statement inside) ---
        $product = $this->productModel->findByName($itemName);

        if (!$product) {
            http_response_code(404);
            echo json_encode(["error" => "Product '$itemName' not found"]);
            return;
        }

        // --- Calculate new stock ---
        $currentStock = $product['stock_quantity'];
        $newStock     = $currentStock;

        if ($type === 'IN') {
            $newStock += $quantity;
        } else {
            if ($quantity > $currentStock) {
                http_response_code(422);
                echo json_encode([
                    "error"         => "Not enough stock",
                    "current_stock" => $currentStock,
                    "requested"     => $quantity
                ]);
                return;
            }
            $newStock -= $quantity;
        }

        // --- Update stock via model ---
        $this->productModel->updateStock($product['id'], $newStock);

        // --- Record the transaction via model ---
        $this->transactionModel->create(
            $product['id'],
            $product['name'],
            $type,
            $quantity,
            $product['unit_price'],
            $remarks
        );

        http_response_code(201);
        echo json_encode([
            "message"       => "Transaction recorded successfully",
            "item"          => $product['name'],
            "type"          => $type,
            "quantity"      => $quantity,
            "previous_stock" => $currentStock,
            "new_stock"     => $newStock
        ]);
    }

    // GET /api/transactions — list all inventory movements
    public function index()
    {
        $transactions = $this->transactionModel->getAll();

        http_response_code(200);
        echo json_encode([
            "message" => "All transactions retrieved",
            "data"    => $transactions
        ]);
    }
}
