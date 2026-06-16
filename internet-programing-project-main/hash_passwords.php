<?php

require_once 'includes/db.php';

$updated = 0;
$skipped = 0;


$students = $conn->query("SELECT id, password FROM students")->fetch_all(MYSQLI_ASSOC);
foreach ($students as $s) {
    
    if (str_starts_with($s['password'], '$2y$')) {
        $skipped++;
        continue;
    }
    $hash = password_hash($s['password'], PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE students SET password = ? WHERE id = ?");
    $stmt->bind_param("si", $hash, $s['id']);
    $stmt->execute();
    $stmt->close();
    $updated++;
}

$admins = $conn->query("SELECT id, password FROM admins")->fetch_all(MYSQLI_ASSOC);
foreach ($admins as $a) {
    if (str_starts_with($a['password'], '$2y$')) {
        $skipped++;
        continue;
    }
    $hash = password_hash($a['password'], PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE id = ?");
    $stmt->bind_param("si", $hash, $a['id']);
    $stmt->execute();
    $stmt->close();
    $updated++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <title>Password Hashing — UniReg</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
</head>
<body class="p-5">
  <div class="card mx-auto" style="max-width:500px">
    <div class="card-header bg-success text-white">
      <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Password Hashing Complete</h5>
    </div>
    <div class="card-body">
      <p><strong><?= $updated ?></strong> password(s) were hashed successfully.</p>
      <p><strong><?= $skipped ?></strong> password(s) were already hashed — skipped.</p>
      <div class="alert alert-danger mt-3">
        <strong>⚠ Important:</strong> Delete this file now!<br/>
        <code>C:\xampp\htdocs\unireg\hash_passwords.php</code>
      </div>
      <a href="index.php" class="btn btn-primary">Go to Login</a>
    </div>
  </div>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"/>
</body>
</html>
