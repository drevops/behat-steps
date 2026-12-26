<?php

/**
 * @file
 * Page that prints the credentials and the step header it received.
 *
 * Query parameters:
 * - challenge: Set to any value to require basic authentication.
 * - redirect: The URL to redirect to.
 * - target: The URL the link and the form point to.
 */

declare(strict_types=1);

$authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? 'none';

if (isset($_GET['challenge']) && $authorization === 'none') {
  header('WWW-Authenticate: Basic realm="Fixture"', TRUE, 401);
  exit;
}

if (isset($_GET['redirect'])) {
  header('Location: ' . $_GET['redirect'], TRUE, 302);
  exit;
}

$target = htmlspecialchars((string) ($_GET['target'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Request Identity Testing Page</title>
</head>
<body>
  <h1>Request Identity Testing Page</h1>
  <p>Authorization: <?php print htmlspecialchars($authorization); ?></p>
  <p>Step header: <?php print htmlspecialchars($_SERVER['HTTP_X_CONFIG_NO_OVERRIDE'] ?? 'none'); ?></p>
  <p><a href="<?php print $target; ?>">Open the target</a></p>
  <form method="post" action="<?php print $target; ?>">
    <input type="hidden" name="field" value="sent">
    <button type="submit">Send to the target</button>
  </form>
</body>
</html>
