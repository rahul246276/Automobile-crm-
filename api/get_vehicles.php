<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

header('Content-Type: application/json');

$customerId = $_GET['customer_id'] ?? null;

if (!$customerId) {
    echo json_encode([]);
    exit;
}

$vehicles = fetchAll("SELECT id, vehicle_number, make, model FROM vehicles WHERE customer_id = ?", [$customerId]);
echo json_encode($vehicles);

