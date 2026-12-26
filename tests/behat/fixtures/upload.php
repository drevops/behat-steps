<?php

/**
 * @file
 * Page with a text field and a file input that prints what was submitted.
 */

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Upload Testing Page</title>
</head>
<body>
  <h1>Upload Testing Page</h1>
  <form action="/upload.php" method="post" enctype="multipart/form-data">
    <label for="title">Title</label>
    <input type="text" id="title" name="title">
    <label for="document">Document</label>
    <input type="file" id="document" name="document">
    <button type="submit">Upload</button>
  </form>
  <p>Submitted title: <?php print htmlspecialchars((string) ($_POST['title'] ?? '')); ?></p>
  <p>Submitted document: <?php print htmlspecialchars((string) ($_FILES['document']['name'] ?? '')); ?></p>
</body>
</html>
