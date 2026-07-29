<?php
/**
 * survey-system/reset.php
 * Forcefully destroys all sessions, cookies, and cache.
 */

// 1. Start and immediately destroy the session
session_start();
session_unset();
session_destroy();
session_write_close();

// 2. Nuke the session cookie in the browser
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// 3. Clear all other potential cookies for this local path
foreach ($_COOKIE as $key => $value) {
    setcookie($key, '', time() - 3600, '/');
}

// 4. Force browser not to cache this page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Reset</title>
    <style>
        body { font-family: sans-serif; text-align: center; padding-top: 50px; background: #f8fafc; }
        .box { background: white; padding: 30px; border-radius: 10px; display: inline-block; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #10b981; color: white; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="box">
        <h2 style="color: #047857;">System Reset Complete</h2>
        <p>All active sessions, ghost data, and cookies have been obliterated.</p>
        <a href="member/login.php">Proceed to Member Login</a>
    </div>
</body>
</html>