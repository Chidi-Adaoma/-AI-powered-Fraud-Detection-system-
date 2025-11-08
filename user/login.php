<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Wallet System</title>

    <link rel="icon" href="../assets/images/logos.png" type="image/png">
    <link rel="shortcut icon" href="../assets/images/logos.png" type="image/x-icon">

    <style>
        * {
            box-sizing: border-box;
            font-family: "Poppins", sans-serif;
        }
        body {
            background: #f0f4f8;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }
        .login-container {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            padding: 40px;
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        .login-container h2 {
            margin-bottom: 20px;
            color: #005b5c;
        }
        form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        input[type="email"], input[type="password"] {
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 1rem;
            transition: 0.3s;
        }
        input:focus {
            border-color: #00a896;
            outline: none;
        }
        button {
            background: #00a896;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 6px;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background: #007f7f;
        }
        .error, .success {
            padding: 10px;
            border-radius: 5px;
            font-size: 0.9rem;
            display: none;
        }
        .error {
            background: #ffebee;
            color: #c62828;
        }
        .success {
            background: #e0f7fa;
            color: #006a6a;
        }
        footer {
            margin-top: 20px;
            font-size: 0.9rem;
            color: #555;
        }
        footer a {
            color: #00a896;
            text-decoration: none;
        }
        footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <h2>🔐 User Login</h2>

        <div id="error" class="error"></div>
        <div id="success" class="success"></div>

        <form id="login_form">
            <input type="email" name="email" id="user_email" placeholder="Enter your email" required />
            <input type="password" name="password" id="password" placeholder="Enter your password" required />
            <button type="button" id="login_btn">Login</button>
        </form>

        <footer>
            <!-- Don’t have an account? <a href="signup.php">Create one</a> -->
        </footer>
    </div>

    <script src="./assets/js/login.js"></script>
</body>
</html>
