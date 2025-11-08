<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Dashboard</title>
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
      padding: 0;
    }

    header {
      background: #005b5c;
      color: white;
      padding: 15px 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    header h1 {
      margin: 0;
      font-size: 1.3rem;
    }

    header button {
      background: #ff5b5b;
      border: none;
      color: white;
      padding: 8px 16px;
      border-radius: 5px;
      cursor: pointer;
      transition: 0.3s;
    }

    header button:hover {
      background: #d73a3a;
    }

    .container {
      max-width: 900px;
      background: white;
      margin: 40px auto;
      border-radius: 10px;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
      padding: 20px 40px;
    }

    .balance {
      background: #e8f8f5;
      border-left: 5px solid #00a896;
      padding: 15px;
      margin-bottom: 30px;
      border-radius: 6px;
    }

    .balance h2 {
      margin: 0;
      color: #006a6a;
    }

    .actions {
      display: flex;
      justify-content: space-around;
      margin-bottom: 20px;
    }

    .actions form {
      display: flex;
      flex-direction: column;
      gap: 10px;
      width: 40%;
      background: #f9fafb;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 15px;
    }

    .actions input[type="number"] {
      padding: 10px;
      border-radius: 5px;
      border: 1px solid #ccc;
    }

    .actions button {
      background: #00a896;
      color: white;
      border: none;
      padding: 10px;
      border-radius: 5px;
      cursor: pointer;
      transition: 0.3s;
    }

    .actions button:hover {
      background: #007f7f;
    }

    .fraud-alert {
      background: #ffebee;
      color: #b71c1c;
      border-left: 5px solid #c62828;
      padding: 15px;
      border-radius: 6px;
      font-weight: 600;
    }
  </style>

  <script>
    window.addEventListener("load", async () => {
      try {
        const response = await fetch("../engine/login/user_info.php");
        const result = await response.json();

        if (result.success) {
          document.querySelector("#username").textContent = result.user.username;
          document.querySelector("#balance").textContent =
            result.user.wallet_currency + " " + parseFloat(result.user.wallet_balance).toFixed(2);

          if (result.user.fraud_flag == 1) {
            document.querySelector("#fraudAlert").style.display = "block";
          }
        } else {
          alert(result.message);
          setTimeout(() => window.location.href = "./login.php", 2000);
        }
      } catch (err) {
        console.error("Error loading user info:", err);
        window.location.href = "./login.php";
      }
    });

    async function logoutUser() {
      const res = await fetch("../engine/login/logout.php");
      const data = await res.json();

      alert(data.message);
      if (data.success) {
        window.location.href = "./login.php";
      }
    }


    async function handleForm(formId, url) {
      const form = document.getElementById(formId);

      form.addEventListener("submit", async (e) => {
        e.preventDefault();
        const formData = new FormData(form);

        try {
          const res = await fetch(url, {
            method: "POST",
            body: formData
          });
          const data = await res.json();

          // Show feedback message
          document.getElementById("message").innerHTML = `
        <p style="background:${data.success ? '#e0f7fa' : '#ffebee'};
        color:${data.success ? '#006a6a' : '#c62828'};
        padding:10px;border-radius:5px;">${data.message}</p>`;

          // ✅ Force refresh balance from backend after deposit
          if (data.success) {
            await updateBalance();
          }

        } catch (error) {
          console.error("Error processing request:", error);
          document.getElementById("message").innerHTML = `
        <p style="background:#ffebee;color:#c62828;padding:10px;border-radius:5px;">
        Something went wrong. Please try again.</p>`;
        }
      });
    }

    // ✅ Function to always get the latest balance from database
    async function updateBalance() {
      try {
        const res = await fetch("../engine/login/get_balance.php");
        const data = await res.json();

        if (data.success) {
         document.querySelector("#balance").textContent =
  "₦ " + parseFloat(data.balance.replace(/,/g, "")).toFixed(2);

        }
      } catch (err) {
        console.error("Failed to fetch updated balance:", err);
      }
    }

    // Initialize handlers
    document.addEventListener("DOMContentLoaded", () => {
      handleForm("depositForm", "../engine/login/deposit.php");
      handleForm("withdrawForm", "../engine/login/withdraw.php");
    });
  </script>
</head>

<body>

  <header>
    <h1>💼 Wallet Dashboard</h1>
    <div>
      Welcome, <span id="username"></span> |
      <button onclick="logoutUser()">Logout</button>
    </div>
  </header>

  <div class="container">
    <div id="fraudAlert" class="fraud-alert" style="display:none;">
      🚨 Suspicious Activity Detected! Your account is under fraud review.
    </div>

    <div class="balance">
      <h2>Balance: <span id="balance">₦0.00</span></h2>
    </div>

    <div class="actions">
      <!-- Deposit -->
      <form id="depositForm">
        <h3>Deposit Money</h3>
        <input type="number" name="amount" placeholder="Enter amount" required>
        <button type="submit">Deposit</button>
      </form>

      <!-- Withdraw -->
      <form id="withdrawForm">
        <h3>Withdraw Money</h3>
        <input type="number" name="amount" placeholder="Enter amount" required>
        <button type="submit">Withdraw</button>
      </form>
    </div>

    <div id="message"></div>
  </div>

</body>

</html>