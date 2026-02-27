<?php session_start(); ?>
<!DOCTYPE html>
<html>
<head>
  <title>Login | IT Checksheet</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <style>
    body {
      margin:0;
      height:100vh;
      display:flex;
      align-items:center;
      justify-content:center;
      font-family:"Segoe UI", Arial, sans-serif;
      background:linear-gradient(135deg,#0ea5e9,#020617);
    }

    .login-box {
      width:360px;
      background:#ffffff;
      border-radius:12px;
      padding:30px;
      box-shadow:0 20px 40px rgba(0,0,0,.3);
      text-align:center;
    }

    .login-box h2 {
      margin-bottom:5px;
      color:#0f172a;
      letter-spacing:1px;
    }

    .login-box small {
      display:block;
      margin-bottom:20px;
      color:#64748b;
    }

    .login-box input {
      width:80%;
      padding:12px 14px;
      margin-bottom:15px;
      border-radius:8px;
      border:1px solid #cbd5f5;
      font-size:14px;
      outline:none;
    }

    .login-box input:focus {
      border-color:#0ea5e9;
      box-shadow:0 0 0 2px rgba(14,165,233,.2);
    }

    .login-box button {
      width:100%;
      padding:12px;
      border:none;
      border-radius:8px;
      font-size:15px;
      font-weight:bold;
      cursor:pointer;
      background:#0ea5e9;
      color:white;
      transition:.2s;
    }

    .login-box button:hover {
      background:#0284c7;
    }

    .error {
      background:#fee2e2;
      color:#b91c1c;
      padding:10px;
      border-radius:8px;
      margin-bottom:15px;
      font-size:14px;
    }

    .footer {
      margin-top:20px;
      font-size:12px;
      color:#94a3b8;
    }
  </style>
</head>

<body>

<div class="login-box">
  <h2>IT DAILY CHECKSHEET</h2>
  <small>Internal Monitoring System</small>

  <?php if (isset($_GET['error'])): ?>
    <div class="error">Username atau password salah</div>
  <?php endif; ?>

  <form action="login_process.php" method="POST">
    <input type="text" name="username" placeholder="Username" required autofocus>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit">LOGIN</button>
  </form>

  <div class="footer">
    © <?= date('Y') ?> IT Department
  </div>
</div>

</body>
</html>
