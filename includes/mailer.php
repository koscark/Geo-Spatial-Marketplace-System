<?php
// ============================================================
// GMS System — Mailer
//
// DEV_MODE = true  → code shown on screen + written to logs/
// DEV_MODE = false → real email sent via PHP mail() through
//                    XAMPP sendmail (smtp.gmail.com / TLS 587)
// ============================================================
require_once __DIR__ . '/config.php';

function sendCode(
    string $toEmail,
    string $toName,
    string $code,
    string $purpose
): bool {

    $purposeLabel = $purpose === 'reset' ? 'Password Reset' : 'Email Verification';
    $subject      = 'GMS — Your ' . $purposeLabel . ' Code';

    if (DEV_MODE) {
        // Store in session for on-screen display
        $_SESSION['dev_code'] = [
            'email'   => $toEmail,
            'code'    => $code,
            'purpose' => $purpose,
        ];
        // Write to log file
        $logEntry = date('Y-m-d H:i:s')
            . ' | PURPOSE: ' . $purpose
            . ' | TO: '      . $toEmail
            . ' | CODE: '    . $code . "\n";
        file_put_contents(LOG_DIR . 'codes.log', $logEntry, FILE_APPEND);
        return true;
    }

    // ── Production: send real email ──────────────────────────
    $fromEmail = 'oscarkaranidennis@gmail.com';
    $fromName  = 'GMS Geo-Spatial Marketplace';

    // HTML body
    $htmlBody = '
    <!DOCTYPE html>
    <html>
    <head>
      <meta charset="UTF-8">
      <style>
        body      { font-family: Arial, sans-serif; background: #f5f5f5;
                    margin: 0; padding: 20px; }
        .card     { background: #ffffff; border-radius: 8px; max-width: 480px;
                    margin: 0 auto; padding: 32px 28px;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .logo     { font-size: 24px; font-weight: 700; color: #F47920;
                    margin-bottom: 4px; }
        .sub      { font-size: 12px; color: #757575; margin-bottom: 24px; }
        h2        { color: #212121; font-size: 18px; margin-bottom: 12px; }
        p         { color: #424242; font-size: 14px; line-height: 1.6;
                    margin-bottom: 12px; }
        .code-box { background: #FFF3E0; border: 2px solid #F47920;
                    border-radius: 8px; text-align: center; padding: 20px;
                    margin: 20px 0; }
        .code     { font-size: 36px; font-weight: 700; letter-spacing: 8px;
                    color: #D4600A; }
        .expiry   { font-size: 12px; color: #9E9E9E; margin-top: 8px; }
        .footer   { margin-top: 24px; font-size: 12px; color: #9E9E9E;
                    border-top: 1px solid #E0E0E0; padding-top: 16px; }
      </style>
    </head>
    <body>
      <div class="card">
        <div class="logo">GMS</div>
        <div class="sub">Geo-Spatial Marketplace</div>
        <h2>' . $purposeLabel . ' Code</h2>
        <p>Hello ' . htmlspecialchars($toName) . ',</p>
        <p>Your GMS ' . $purposeLabel . ' code is:</p>
        <div class="code-box">
          <div class="code">' . $code . '</div>
          <div class="expiry">This code expires in 15 minutes.</div>
        </div>
        <p>If you did not request this, please ignore this email.
           Do not share this code with anyone.</p>
        <div class="footer">
          &copy; ' . date('Y') . ' GMS Geo-Spatial Marketplace &nbsp;|&nbsp;
          This is an automated message, please do not reply.
        </div>
      </div>
    </body>
    </html>';

    // Plain text fallback
    $textBody = "Hello {$toName},\n\n"
              . "Your GMS {$purposeLabel} code is: {$code}\n\n"
              . "This code expires in 15 minutes.\n\n"
              . "If you did not request this, please ignore this email.\n\n"
              . "— GMS Geo-Spatial Marketplace";

    // Build multipart headers
    $boundary = md5(uniqid(time()));

    $headers  = "From: {$fromName} <{$fromEmail}>\r\n";
    $headers .= "Reply-To: {$fromEmail}\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";
    $headers .= "X-Mailer: PHP/" . PHP_VERSION . "\r\n";

    $body  = "--{$boundary}\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $body .= chunk_split(base64_encode($textBody)) . "\r\n";

    $body .= "--{$boundary}\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $body .= chunk_split(base64_encode($htmlBody)) . "\r\n";

    $body .= "--{$boundary}--";

    return mail($toEmail, $subject, $body, $headers);
}

function sendApprovalEmail(string $toEmail, string $toName): bool {

    if (DEV_MODE) {
        $logEntry = date('Y-m-d H:i:s')
            . ' | APPROVAL EMAIL TO: ' . $toEmail . "\n";
        file_put_contents(LOG_DIR . 'codes.log', $logEntry, FILE_APPEND);
        return true;
    }

    $fromEmail  = 'oscarkaranidennis@gmail.com';
    $fromName   = 'GMS Geo-Spatial Marketplace';
    $subject    = 'GMS — Your Seller Account Has Been Approved';
    $loginUrl   = SITE_URL . '/login.php';

    $htmlBody = '
    <!DOCTYPE html>
    <html>
    <head>
      <meta charset="UTF-8">
      <style>
        body    { font-family: Arial, sans-serif; background: #f5f5f5;
                  margin: 0; padding: 20px; }
        .card   { background: #ffffff; border-radius: 8px; max-width: 480px;
                  margin: 0 auto; padding: 32px 28px;
                  box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .logo   { font-size: 24px; font-weight: 700; color: #F47920;
                  margin-bottom: 4px; }
        .sub    { font-size: 12px; color: #757575; margin-bottom: 24px; }
        h2      { color: #212121; font-size: 18px; margin-bottom: 12px; }
        p       { color: #424242; font-size: 14px; line-height: 1.6;
                  margin-bottom: 12px; }
        .btn    { display: inline-block; background: #F47920; color: #ffffff;
                  padding: 12px 28px; border-radius: 6px; font-weight: 700;
                  font-size: 14px; text-decoration: none; margin: 12px 0; }
        .footer { margin-top: 24px; font-size: 12px; color: #9E9E9E;
                  border-top: 1px solid #E0E0E0; padding-top: 16px; }
      </style>
    </head>
    <body>
      <div class="card">
        <div class="logo">GMS</div>
        <div class="sub">Geo-Spatial Marketplace</div>
        <h2>Seller Account Approved 🎉</h2>
        <p>Hello ' . htmlspecialchars($toName) . ',</p>
        <p>Great news — your GMS seller account has been reviewed and
           <strong>approved</strong>. You can now log in and start
           posting listings that buyers near you can discover.</p>
        <p>
          <a href="' . $loginUrl . '" class="btn">Log In to GMS</a>
        </p>
        <p>If the button above does not work, copy and paste this link
           into your browser:<br>
           <a href="' . $loginUrl . '">' . $loginUrl . '</a>
        </p>
        <div class="footer">
          &copy; ' . date('Y') . ' GMS Geo-Spatial Marketplace &nbsp;|&nbsp;
          This is an automated message, please do not reply.
        </div>
      </div>
    </body>
    </html>';

    $textBody = "Hello {$toName},\n\n"
              . "Your GMS seller account has been approved.\n"
              . "You can now log in and start posting listings.\n\n"
              . $loginUrl . "\n\n"
              . "— GMS Geo-Spatial Marketplace";

    $boundary = md5(uniqid(time()));
    $headers  = "From: {$fromName} <{$fromEmail}>\r\n";
    $headers .= "Reply-To: {$fromEmail}\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";
    $headers .= "X-Mailer: PHP/" . PHP_VERSION . "\r\n";

    $body  = "--{$boundary}\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $body .= chunk_split(base64_encode($textBody)) . "\r\n";

    $body .= "--{$boundary}\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $body .= chunk_split(base64_encode($htmlBody)) . "\r\n";

    $body .= "--{$boundary}--";

    return mail($toEmail, $subject, $body, $headers);
}