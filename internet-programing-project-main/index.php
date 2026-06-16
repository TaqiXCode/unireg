<?php

require_once 'includes/db.php';
require_once 'includes/auth.php';

$existing = getSession();
if ($existing) {
    header($existing['role'] === 'admin'
        ? "Location: /unireg/admin/dashboard.php"
        : "Location: /unireg/student/dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = "Please enter both username and password.";
    } else {
        $stmt = $conn->prepare(
            "SELECT id, name, username, password, major, year FROM students WHERE username = ?"
        );
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && verifyPassword($conn, 'students', $user['id'], $password, $user['password'])) {
            saveSession($user['id'], $user['name'], 'student', [
                'username' => $user['username'],
                'major'    => $user['major'],
                'year'     => $user['year'],
            ]);
            header("Location: /unireg/student/dashboard.php");
            exit;
        }

        $stmt = $conn->prepare(
            "SELECT id, name, username, password, department FROM admins WHERE username = ?"
        );
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($admin && verifyPassword($conn, 'admins', $admin['id'], $password, $admin['password'])) {
            saveSession($admin['id'], $admin['name'], 'admin', [
                'username'   => $admin['username'],
                'department' => $admin['department'],
            ]);
            header("Location: /unireg/admin/dashboard.php");
            exit;
        }

        $error = "Invalid username or password. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login — UniReg System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"/>
  <link rel="stylesheet" href="style.css"/>
</head>
<body class="login-page">

  <div class="login-box">
    <div class="login-logo">
      <div class="logo-circle"><i class="bi bi-mortarboard-fill"></i></div>
      <h2>UniReg System</h2>
      <p>Student Course Registration</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger" role="alert">
        <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="index.php" novalidate id="login-form">

      <div class="mb-3">
        <label for="username" class="form-label"><i class="bi bi-person me-1"></i> Username</label>
        <input type="text" id="username" name="username" class="form-control"
          placeholder="Enter your username"
          value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required/>
        <div class="invalid-feedback">Please enter your username.</div>
      </div>

      <div class="mb-4">
        <label for="password" class="form-label"><i class="bi bi-lock me-1"></i> Password</label>
        <div class="input-group">
          <input type="password" id="password" name="password" class="form-control"
            placeholder="Enter your password" required/>
          <button class="btn btn-outline-secondary" type="button" id="toggle-pw">
            <i class="bi bi-eye" id="pw-eye"></i>
          </button>
        </div>
        <div class="invalid-feedback">Please enter your password.</div>
      </div>

      <button type="submit" class="btn btn-primary w-100 py-2 fs-6">
        <i class="bi bi-box-arrow-in-right me-2"></i> Login
      </button>
    </form>

    <div class="demo-hint mt-3">
      <strong>Demo Accounts:</strong><br/>
      🎓 Student — username: <strong>student</strong> / password: <strong>student123</strong><br/>
      🛠 Admin &nbsp;— username: <strong>admin</strong> &nbsp;/ password: <strong>admin123</strong>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    document.getElementById("toggle-pw").addEventListener("click", function () {
      const pw  = document.getElementById("password");
      const eye = document.getElementById("pw-eye");
      pw.type        = pw.type === "password" ? "text" : "password";
      eye.className  = pw.type === "password" ? "bi bi-eye" : "bi bi-eye-slash";
    });

    document.getElementById("login-form").addEventListener("submit", function (e) {
      const u = document.getElementById("username").value.trim();
      const p = document.getElementById("password").value.trim();
      let valid = true;
      if (!u) {
        document.getElementById("username").classList.add("is-invalid");
        valid = false;
      } else {
        document.getElementById("username").classList.remove("is-invalid");
      }
      if (!p) {
        document.getElementById("password").classList.add("is-invalid");
        valid = false;
      } else {
        document.getElementById("password").classList.remove("is-invalid");
      }
      if (!valid) e.preventDefault();
    });
  </script>
</body>
</html>
