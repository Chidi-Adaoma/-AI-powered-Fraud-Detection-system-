<?php
header("Content-Type: application/json");
session_start();

require_once "../dbh.php";

// ✅ Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "You are not logged in. Please log in first."
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // ✅ Fetch user details from database
    $stmt = $pdo->prepare("SELECT user_id, username, email, wallet_currency , wallet_balance, last_login, ip_address, created_at 
                           FROM user WHERE user_id = :uid LIMIT 1");
    $stmt->execute([':uid' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode([
            "success" => false,
            "message" => "User not found."
        ]);
        exit;
    }

    // ✅ Return details
    echo json_encode([
        "success" => true,
        "user" => $user
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Database error: " . $e->getMessage()
    ]);
}
