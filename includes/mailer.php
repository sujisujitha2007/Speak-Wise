<?php
/**
 * SpeakWise — minimal SMTP mailer.
 *
 * No Composer/PHPMailer dependency (none was present in this project and
 * this environment has no internet access to install one), so this talks
 * raw SMTP over a socket. It supports STARTTLS + AUTH LOGIN, which covers
 * Gmail, Outlook, and most transactional mail providers (Mailtrap, Brevo,
 * SendGrid SMTP, etc).
 *
 * Configure in config/local.php (see config/local.example.php):
 *   $SMTP_HOST = 'smtp.gmail.com';
 *   $SMTP_PORT = 587;
 *   $SMTP_USERNAME = 'you@gmail.com';
 *   $SMTP_PASSWORD = 'your-app-password';   // Gmail needs an "App Password", not your normal password
 *   $SMTP_FROM_EMAIL = 'you@gmail.com';
 *   $SMTP_FROM_NAME  = 'SpeakWise';
 *
 * If SMTP_HOST is not configured, this falls back to PHP's mail() (which
 * on a default XAMPP install has no sendmail/SMTP set up and will silently
 * fail), and as a last resort logs the message server-side so developers
 * can still see the OTP during local testing. sendAppEmail() returns true
 * only when the message was actually handed off to a mail server.
 */

function sendAppEmail(string $toEmail, string $toName, string $subject, string $bodyText): bool {
    $host = defined('SMTP_HOST') ? SMTP_HOST : '';
    $port = defined('SMTP_PORT') ? (int)SMTP_PORT : 587;
    $username = defined('SMTP_USERNAME') ? SMTP_USERNAME : '';
    $password = defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '';
    $fromEmail = defined('SMTP_FROM_EMAIL') && SMTP_FROM_EMAIL ? SMTP_FROM_EMAIL : 'no-reply@speakwise.local';
    $fromName = defined('SMTP_FROM_NAME') && SMTP_FROM_NAME ? SMTP_FROM_NAME : 'SpeakWise';

    if ($host !== '' && $username !== '') {
        $sent = speakwise_send_via_smtp($host, $port, $username, $password, $fromEmail, $fromName, $toEmail, $toName, $subject, $bodyText);
        if ($sent === true) {
            return true;
        }
        error_log('[SpeakWise Mailer] SMTP send failed: ' . $sent);
        // fall through to mail() below as a last resort
    }

    $headers = "From: {$fromName} <{$fromEmail}>\r\nContent-Type: text/plain; charset=utf-8";
    $mailSent = @mail($toEmail, $subject, $bodyText, $headers);
    if (!$mailSent) {
        // Local dev convenience only: XAMPP has no SMTP configured by default,
        // so mail() always fails there. Logging lets a developer still see the
        // OTP/body during testing. This is NOT shown to the end user.
        error_log("[SpeakWise Mailer] No SMTP configured and mail() failed. Intended email to {$toEmail}:\nSubject: {$subject}\n{$bodyText}");
    }
    return $mailSent;
}

/**
 * Returns true on success, or a string describing the error on failure.
 */
function speakwise_send_via_smtp(string $host, int $port, string $username, string $password, string $fromEmail, string $fromName, string $toEmail, string $toName, string $subject, string $bodyText) {
    $timeout = 15;
    $transport = $port === 465 ? 'ssl://' : '';
    $socket = @stream_socket_client($transport . $host . ':' . $port, $errno, $errstr, $timeout);
    if (!$socket) {
        return "Could not connect to {$host}:{$port} ({$errstr})";
    }
    stream_set_timeout($socket, $timeout);

    $read = function () use ($socket) {
        $data = '';
        while ($line = fgets($socket, 515)) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') break; // last line of a multi-line SMTP reply
        }
        return $data;
    };
    $write = function (string $cmd) use ($socket) {
        fwrite($socket, $cmd . "\r\n");
    };
    $expect = function (string $resp, string $code) {
        return strpos($resp, $code) === 0 || strpos($resp, "\r\n{$code}") !== false || substr($resp, 0, 3) === $code;
    };

    $greeting = $read();
    if (!$expect($greeting, '220')) { fclose($socket); return "Unexpected greeting: {$greeting}"; }

    $write('EHLO ' . (parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST) ?: 'localhost'));
    $ehlo = $read();
    if (!$expect($ehlo, '250')) { fclose($socket); return "EHLO failed: {$ehlo}"; }

    if ($port !== 465) {
        $write('STARTTLS');
        $tlsResp = $read();
        if (!$expect($tlsResp, '220')) { fclose($socket); return "STARTTLS failed: {$tlsResp}"; }
        if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);
            return 'TLS negotiation failed';
        }
        $write('EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $ehlo2 = $read();
        if (!$expect($ehlo2, '250')) { fclose($socket); return "EHLO after STARTTLS failed: {$ehlo2}"; }
    }

    $write('AUTH LOGIN');
    $authResp = $read();
    if (!$expect($authResp, '334')) { fclose($socket); return "AUTH LOGIN not accepted: {$authResp}"; }

    $write(base64_encode($username));
    $userResp = $read();
    if (!$expect($userResp, '334')) { fclose($socket); return "Username rejected: {$userResp}"; }

    $write(base64_encode($password));
    $passResp = $read();
    if (!$expect($passResp, '235')) { fclose($socket); return "Authentication failed — check SMTP_USERNAME/SMTP_PASSWORD: {$passResp}"; }

    $write("MAIL FROM:<{$fromEmail}>");
    $mailResp = $read();
    if (!$expect($mailResp, '250')) { fclose($socket); return "MAIL FROM rejected: {$mailResp}"; }

    $write("RCPT TO:<{$toEmail}>");
    $rcptResp = $read();
    if (!$expect($rcptResp, '250') && !$expect($rcptResp, '251')) { fclose($socket); return "RCPT TO rejected: {$rcptResp}"; }

    $write('DATA');
    $dataResp = $read();
    if (!$expect($dataResp, '354')) { fclose($socket); return "DATA not accepted: {$dataResp}"; }

    $safeBody = str_replace("\r\n.", "\r\n..", str_replace("\n", "\r\n", $bodyText)); // dot-stuffing
    $message = "From: {$fromName} <{$fromEmail}>\r\n"
        . "To: {$toName} <{$toEmail}>\r\n"
        . "Subject: {$subject}\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=utf-8\r\n\r\n"
        . $safeBody . "\r\n.";
    $write($message);
    $sendResp = $read();
    if (!$expect($sendResp, '250')) { fclose($socket); return "Message rejected: {$sendResp}"; }

    $write('QUIT');
    fclose($socket);
    return true;
}
