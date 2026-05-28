<?php
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) { redirectDashboard(); }

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — GMS</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-logo">
        <span class="brand-gms">GMS</span>
        <span class="brand-sub">Geo-Spatial Marketplace</span>
    </div>

    <h2>Reset Password</h2>
    <p class="auth-subtitle">Enter your email, get a code, then set a new password.</p>

    <form id="forgotForm">
        <div class="form-group">
            <label for="email">Email Address</label>
            <div class="input-group">
                <input type="email" id="email" name="email"
                       placeholder="your@email.com" required>
                <button type="button" id="getCodeBtn">Get Code</button>
            </div>
            <span class="error" id="email_error"></span>
        </div>

        <div class="form-group">
            <label for="code">Reset Code</label>
            <input type="text" id="code" name="code"
                   maxlength="6" placeholder="6-digit code"
                   autocomplete="one-time-code" required>
            <span class="error" id="code_error"></span>
        </div>

        <div class="form-group">
            <label for="password">New Password</label>
            <div class="input-group">
                <input type="password" id="password" name="password"
                       placeholder="8-12 chars, upper, lower, number, symbol" required>
                <button type="button" class="show-password">Show</button>
            </div>
            <span class="error" id="password_error"></span>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>
            <div class="input-group">
                <input type="password" id="confirm_password" name="confirm_password"
                       placeholder="Repeat new password" required>
                <button type="button" class="show-password">Show</button>
            </div>
            <span class="error" id="confirm_password_error"></span>
        </div>

        <div id="success_message" class="success"></div>

        <button type="submit" id="forgotBtn">Reset Password</button>
    </form>

    <p class="auth-link">Remembered it? <a href="<?= SITE_URL ?>/login.php">Log in</a></p>
</div>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>