<?php

require_once __DIR__ . '/../config/database.php';

// Read the JSON file and decode it into a PHP array
$json = file_get_contents(__DIR__ . '/seeds.json');
$products = json_decode($json, true);

if (!$products) {
    echo "Failed to read seeds.json\n";
    exit;
}

// Disable foreign key checks so we can clear tables without constraint errors
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
$conn->query("DELETE FROM transactions");
$conn->query("DELETE FROM products");
$conn->query("SET FOREIGN_KEY_CHECKS = 1");

// Prepare the INSERT statement using ? placeholders (prevents SQL injection)
$stmt = $conn->prepare(
    "INSERT INTO products (name, category, unit_price, stock_quantity) VALUES (?, ?, ?, ?)"
);

$insertedCount = 0;

foreach ($products as $product) {
    // bind_param: s = string, d = double (decimal), i = integer
    $stmt->bind_param(
        "ssdi",
        $product['name'],
        $product['category'],
        $product['unit_price'],
        $product['stock_quantity']
    );

    if ($stmt->execute()) {
        $insertedCount++;
        echo "Inserted: " . $product['name'] . "\n";
    } else {
        echo "Failed to insert: " . $product['name'] . " — " . $stmt->error . "\n";
    }
}

$stmt->close();
$conn->close();

echo "\nDone. $insertedCount product(s) seeded.\n";
