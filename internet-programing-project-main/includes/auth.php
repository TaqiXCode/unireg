<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function saveSession($id, $name, $role, $extra = []) {
    $_SESSION['user_id']   = $id;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_role'] = $role;
    foreach ($extra as $key => $value) {
        $_SESSION[$key] = $value;
    }
}

function getSession() {
    if (!empty($_SESSION['user_id'])) {
        return [
            'id'         => $_SESSION['user_id'],
            'name'       => $_SESSION['user_name'],
            'role'       => $_SESSION['user_role'],
            'major'      => $_SESSION['major']      ?? '',
            'year'       => $_SESSION['year']       ?? '',
            'department' => $_SESSION['department'] ?? '',
            'username'   => $_SESSION['username']   ?? '',
        ];
    }
    return null;
}

function clearSession() {
    session_unset();
    session_destroy();
}

function requireLogin($expectedRole = null) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $user = getSession();
    if (!$user) {
        header("Location: /unireg/index.php");
        exit;
    }
    if ($expectedRole && $user['role'] !== $expectedRole) {
        if ($user['role'] === 'student') {
            header("Location: /unireg/student/dashboard.php");
        } else {
            header("Location: /unireg/admin/dashboard.php");
        }
        exit;
    }
    return $user;
}


function verifyPassword($conn, $table, $id, $inputPassword, $storedPassword) {
    if (password_verify($inputPassword, $storedPassword)) {
        return true;
    }
    if ($inputPassword === $storedPassword) {
        $newHash = password_hash($inputPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE $table SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $newHash, $id);
        $stmt->execute();
        $stmt->close();
        return true;
    }
    return false;
}
