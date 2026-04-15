<?php

// Get the HTTP method (GET, POST, etc.)
$method = $_SERVER['REQUEST_METHOD'];

// Strip query strings from the URL so ?foo=bar doesn't break matching
$request = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Remove trailing slash if present (e.g. /api/transactions/ → /api/transactions)
$request = rtrim($request, '/');

// -------------------------------------------------------
// TRANSACTIONS
// -------------------------------------------------------

// POST /api/transactions — add a new stock transaction
if ($request === '/inventory-system/api/transactions' && $method === 'POST') {
    require_once __DIR__ . '/../controllers/TransactionController.php';
    $controller = new TransactionController();
    $controller->store();
}

// GET /api/transactions — list all inventory movements
elseif ($request === '/inventory-system/api/transactions' && $method === 'GET') {
    require_once __DIR__ . '/../controllers/TransactionController.php';
    $controller = new TransactionController();
    $controller->index();
}

// -------------------------------------------------------
// INVENTORY SUMMARY
// -------------------------------------------------------

// GET /api/inventory/summary — current stock + total value per item
elseif ($request === '/inventory-system/api/inventory/summary' && $method === 'GET') {
    require_once __DIR__ . '/../controllers/InventoryController.php';
    $controller = new InventoryController();
    $controller->summary();
}

// -------------------------------------------------------
// GROUP REPORTS
// -------------------------------------------------------

// GET /api/reports/by-category — transactions grouped by category
elseif ($request === '/inventory-system/api/reports/by-category' && $method === 'GET') {
    require_once __DIR__ . '/../controllers/InventoryController.php';
    $controller = new InventoryController();
    $controller->byCategory();
}

// GET /api/reports/by-type — transactions grouped by IN / OUT
elseif ($request === '/inventory-system/api/reports/by-type' && $method === 'GET') {
    require_once __DIR__ . '/../controllers/InventoryController.php';
    $controller = new InventoryController();
    $controller->byType();
}

// -------------------------------------------------------
// FALLBACK — no route matched
// -------------------------------------------------------

else {
    http_response_code(404);
    echo json_encode(["error" => "Route not found"]);
}
