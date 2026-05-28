<?php
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) { redirectDashboard(); }

// Map URL message codes to human-readable text
$msgMap = [
    'login_required'   => 'Please log in to continue.',
    'account_inactive' => 'Your account is inactive. Please contact support.',
    'access_denied'    => 'You do not have permission to access that page.',
];
$urlMsg  = $msgMap[$_GET['msg'] ?? ''] ?? null;
$flash   = getFlash('success');
$pending = isset($_GET['pending']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — GMS</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-logo">
        <span class="brand-gms">GMS</span>
        <span class="brand-sub">Geo-Spatial Marketplace</span>
    </div>

    <h2>Welcome Back</h2>

    <?php if ($flash): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>

    <?php if ($pending): ?>
        <div class="alert alert-info">
            <strong>Account pending approval.</strong><br>
            Your email is verified. Your seller account is under review
            and will be activated by the admin shortly.
        </div>
    <?php endif; ?>

    <?php if ($urlMsg): ?>
        <div class="alert alert-info"><?= htmlspecialchars($urlMsg) ?></div>
    <?php endif; ?>

    <form id="loginForm">
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email"
                   placeholder="your@email.com" required autofocus>
            <span class="error" id="email_error"></span>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-group">
                <input type="password" id="password" name="password"
                       placeholder="Your password" required>
                <button type="button" class="show-password">Show</button>
            </div>
            <span class="error" id="password_error"></span>
        </div>

        <div id="success_message" class="success"></div>

        <button type="submit" id="loginBtn">Log In</button>
    </form>

    <p class="auth-link"><a href="<?= SITE_URL ?>/forgot.php">Forgot Password?</a></p>
    <p class="auth-link">Don't have an account? <a href="<?= SITE_URL ?>/register.php">Register here</a></p>
</div>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>