<?php
require_once __DIR__ . '/includes/auth.php';

// Already logged in — go to dashboard
if (isLoggedIn()) { redirectDashboard(); }

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — GMS</title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-logo">
        <span class="brand-gms">GMS</span>
        <span class="brand-sub">Geo-Spatial Marketplace</span>
    </div>

    <h2>Create Account</h2>

    <!-- Role selector -->
    <div class="role-selector">
        <label class="role-option active" id="role-buyer-label">
            <input type="radio" name="role_display" value="buyer" checked>
            <span class="role-icon">🛒</span>
            <span class="role-label">Buyer</span>
            <span class="role-desc">Browse products near you</span>
        </label>
        <label class="role-option" id="role-seller-label">
            <input type="radio" name="role_display" value="seller">
            <span class="role-icon">🏪</span>
            <span class="role-label">Seller</span>
            <span class="role-desc">List products for nearby buyers</span>
        </label>
    </div>

    <form id="registerForm">
        <input type="hidden" id="role" value="buyer">

        <div class="form-group">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name"
                   placeholder="e.g. Jane Wanjiku" required>
            <span class="error" id="full_name_error"></span>
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <div class="input-group">
                <input type="email" id="email" name="email"
                       placeholder="e.g. jane@email.com" required>
                <button type="button" id="getCodeBtn">Get Code</button>
            </div>
            <span class="error" id="email_error"></span>
        </div>

        <div class="form-group">
            <label for="code">Verification Code</label>
            <input type="text" id="code" name="code"
                   maxlength="6" placeholder="6-digit code"
                   autocomplete="one-time-code" required>
            <span class="error" id="code_error"></span>
        </div>

        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone"
                   placeholder="e.g. +254712345678" required>
            <span class="error" id="phone_error"></span>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-group">
                <input type="password" id="password" name="password"
                       placeholder="8-12 chars, upper, lower, number, symbol" required>
                <button type="button" class="show-password">Show</button>
            </div>
            <span class="error" id="password_error"></span>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <div class="input-group">
                <input type="password" id="confirm_password" name="confirm_password"
                       placeholder="Repeat your password" required>
                <button type="button" class="show-password">Show</button>
            </div>
            <span class="error" id="confirm_password_error"></span>
        </div>

        <!-- Bio: shown only for sellers -->
        <div class="form-group" id="bio_group" style="display:none;">
            <label for="bio">Short Bio <span class="optional">(optional)</span></label>
            <textarea id="bio" name="bio" rows="3"
                      placeholder="Tell buyers about yourself and what you sell..."></textarea>
        </div>

        <div id="success_message" class="success"></div>

        <button type="submit" id="registerBtn">Create Account</button>
    </form>

    <p class="auth-link">Already have an account? <a href="<?= SITE_URL ?>/login.php">Log in</a></p>
</div>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>