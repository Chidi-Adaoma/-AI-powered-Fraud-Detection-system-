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
    echo json_encode(["success" => false, "message" => "Invalid withdrawal amount."]);
    exit;
}

try {
    $pdo->beginTransaction();

    // Fetch current user info (lock row)
    $stmt = $pdo->prepare("SELECT wallet_balance, failed_withdrawals, locked_until 
                           FROM user WHERE user_id = :uid FOR UPDATE");
    $stmt->execute([':uid' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(["success" => false, "message" => "User not found."]);
        $pdo->rollBack();
        exit;
    }

    // Check if account is locked
    if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
        $remaining = strtotime($user['locked_until']) - time();
        $minutes = ceil($remaining / 60);
        echo json_encode([
            "success" => false,
            "message" => "Account temporarily locked for security reasons. Try again in {$minutes} minute(s)."
        ]);
        $pdo->rollBack();
        exit;
    }

    $balance = floatval($user['wallet_balance']);
    $failed_withdrawals = (int)$user['failed_withdrawals'];

    if ($amount > $balance) {
        // Withdrawal more than balance — fraud check
        $failed_withdrawals++;
        $lockTime = null;
        $fraudDetected = false;

        if ($failed_withdrawals >= 3) {
            $lockTime = date('Y-m-d H:i:s', time() + (10 * 60)); // Lock for 10 minutes
            $fraudDetected = true;
        }

        // Update failed withdrawal count and lock time if necessary
        $update = $pdo->prepare("UPDATE user 
                                 SET failed_withdrawals = :fw, locked_until = :lu 
                                 WHERE user_id = :uid");
        $update->execute([
            ':fw' => $failed_withdrawals,
            ':lu' => $lockTime,
            ':uid' => $user_id
        ]);

        // Log fraudulent activity
        if ($fraudDetected) {
            $log = $pdo->prepare("INSERT INTO security_log (user_id, username, ip, event_type, details, created_at)
                                  VALUES (:uid, (SELECT username FROM user WHERE user_id = :uid), :ip, 'fraudulent_act', :details, NOW())");
            $details = "User attempted to withdraw more than balance 3 times. Account locked for 10 minutes.";
            $log->execute([
                ':uid' => $user_id,
                ':ip' => $_SERVER['REMOTE_ADDR'],
                ':details' => $details
            ]);

            $pdo->commit();
            echo json_encode([
                "success" => false,
                "message" => "Fraudulent withdrawal behavior detected. Your account has been locked for 10 minutes."
            ]);
            exit;
        }

        $pdo->commit();
        echo json_encode([
            "success" => false,
            "message" => "Insufficient balance. Attempt {$failed_withdrawals} of 3."
        ]);
        exit;
    }

    // ✅ Valid withdrawal
    $newBalance = $balance - $amount;

    // Update user balance & reset failed_withdrawals
    $update = $pdo->prepare("UPDATE user 
                             SET wallet_balance = :bal, failed_withdrawals = 0 
                             WHERE user_id = :uid");
    $update->execute([':bal' => $newBalance, ':uid' => $user_id]);

    // Record transaction
    $log = $pdo->prepare("INSERT INTO wallet_transactions (user_id, type, amount, balance_after, description)
                          VALUES (:uid, 'withdraw', :amt, :bal, 'Successful withdrawal')");
    $log->execute([':uid' => $user_id, ':amt' => $amount, ':bal' => $newBalance]);

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "message" => "Withdrawal successful.",
        "new_balance" => number_format($newBalance, 2)
    ]);
} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode(["success" => false, "message" => "Server error: " . $e->getMessage()]);
}
