<?php
header("Content-Type: application/json");
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

require_once "../dbh.php";

try {
    $stmt = $pdo->prepare("SELECT wallet_balance FROM user WHERE user_id = :uid");
    $stmt->execute([':uid' => $_SESSION['user_id']]);
    $balance = $stmt->fetchColumn();

    echo json_encode([
        "success" => true,
        "balance" => number_format($balance, 2)
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Error fetching balance: " . $e->getMessage()
    ]);
}
