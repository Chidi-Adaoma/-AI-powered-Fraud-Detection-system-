<?php
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed"]);
    exit;
}

require_once "../dbh.php"; // must contain $pdo = new PDO(...)

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';

if ($email === '' || $password === '') {
    echo json_encode(["success" => false, "message" => "Email and password are required."]);
    exit;
}

try {
    // Check if user exists
    $stmt = $pdo->prepare("SELECT user_id, username, email, password, failed_attempts, locked_until, wallet_balance 
                           FROM user 
                           WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(["success" => false, "message" => "Invalid email or password."]);
        exit;
    }

    // Check if account is locked
    if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
        $remaining = strtotime($user['locked_until']) - time();
        $minutes = ceil($remaining / 60);
        echo json_encode([
            "success" => false,
            "message" => "Suspicious login activity detected. Your account is locked for {$minutes} minutes due to multiple failed attempts."
        ]);
        exit;
    }

    // Check password (plain text or md5 if you’re using md5 in the database)
    if ($password === $user['password']) {
        // ✅ Successful login — reset failed attempts
        $pdo->prepare("UPDATE user SET failed_attempts = 0, locked_until = NULL, last_login = NOW(), ip_address = :ip 
                       WHERE user_id = :uid")
            ->execute([':ip' => $_SERVER['REMOTE_ADDR'], ':uid' => $user['user_id']]);

        session_start();
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];

        echo json_encode([
            "success" => true,
            "message" => "Login successful.",
            "data" => [
                "username" => $user['username'],
                "wallet_balance" => $user['wallet_balance']
            ]
        ]);
        exit;
    } else {
        // ❌ Wrong password — increment failed_attempts
        $failed = (int)$user['failed_attempts'] + 1;
        $lockTime = null;

        if ($failed >= 3) {
            // Lock for 10 minutes
            $lockTime = date('Y-m-d H:i:s', time() + (10 * 60));

            // Optionally log suspicious activity
            $log = $pdo->prepare("INSERT INTO security_log (user_id, username, ip, event_type, details, created_at) 
                                  VALUES (:uid, :uname, :ip, 'fraudulent_act', :details, NOW())");
            $details = "Multiple failed login attempts — account locked until {$lockTime}";
            $log->execute([
                ':uid' => $user['user_id'],
                ':uname' => $user['username'],
                ':ip' => $_SERVER['REMOTE_ADDR'],
                ':details' => $details
            ]);
        }

        $pdo->prepare("UPDATE user SET failed_attempts = :f, locked_until = :l WHERE user_id = :uid")
            ->execute([':f' => $failed, ':l' => $lockTime, ':uid' => $user['user_id']]);

        if ($failed >= 3) {
            echo json_encode([
                "success" => false,
                "message" => "Multiple unauthorized attempts detected. Account locked for 10 minutes due to suspicious activity."
            ]);
        } else {
            echo json_encode([
                "success" => false,
                "message" => "Invalid email or password. Attempt {$failed} of 3."
            ]);
        }
        exit;
    }
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Server error: " . $e->getMessage()]);
    exit;
}
