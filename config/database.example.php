<?php

// Copy this file to database.php and fill in your own credentials
// cp config/database.example.php config/database.php

$host     = "localhost";
$db_name  = "inventory_system";
$username = "your_db_username";
$password = "your_db_password";

$conn = new mysqli($host, $username, $password, $db_name);

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed"]));
}
