<?php

/**
 * @file
 * Page whose response sets cookies with and without security attributes.
 */

declare(strict_types=1);

header('Set-Cookie: flagged=1; Path=/; HttpOnly; SameSite=Strict', FALSE);
header('Set-Cookie: plain=1; Path=/', FALSE);
header('Set-Cookie: guarded=1; Path=/; Secure; HttpOnly; SameSite=None', FALSE);
header('Set-Cookie: nested=1; Path=/cookies.php', FALSE);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Cookie Attributes Testing Page</title>
</head>
<body>
  <h1>Cookie Attributes Testing Page</h1>
  <p id="received"><?php print htmlspecialchars((string) json_encode($_COOKIE)); ?></p>
</body>
</html>
