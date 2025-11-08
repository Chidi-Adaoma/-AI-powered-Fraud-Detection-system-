<?php
header("Content-Type: application/json");
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Unauthorized. Please log in first."]);
    exit;
}

require_once "../dbh.php";

$user_id = $_SESSION['user_id'];
$amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;

if ($amount <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid deposit amount."]);
    exit;
}

try {
    $pdo->beginTransaction();

    // Get current balance
    $stmt = $pdo->prepare("SELECT wallet_balance FROM user WHERE user_id = :uid FOR UPDATE");
    $stmt->execute([':uid' => $user_id]);
    $balance = $stmt->fetchColumn();

    $newBalance = $balance + $amount;

    // Update user balance
    $update = $pdo->prepare("UPDATE user SET wallet_balance = :bal WHERE user_id = :uid");
    $update->execute([':bal' => $newBalance, ':uid' => $user_id]);

    // Record transaction
    $log = $pdo->prepare("INSERT INTO wallet_transactions (user_id, type, amount, balance_after, description) 
                          VALUES (:uid, 'deposit', :amt, :bal, 'Deposit to wallet')");
    $log->execute([':uid' => $user_id, ':amt' => $amount, ':bal' => $newBalance]);

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "message" => "Deposit successful.",
        "new_balance" => number_format($newBalance, 2)
    ]);
} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode(["success" => false, "message" => "Error: " . $e->getMessage()]);
}
