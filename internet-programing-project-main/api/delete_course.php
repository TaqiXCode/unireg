<?php

require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$user = getSession();
if (!$user || $user['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$courseId = (int)($_POST['course_id'] ?? 0);

if ($courseId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid course ID.']);
    exit;
}

$stmt = $conn->prepare("SELECT id, title FROM courses WHERE id = ?");
$stmt->bind_param("i", $courseId);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$course) {
    echo json_encode(['success' => false, 'message' => 'Course not found.']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
$stmt->bind_param("i", $courseId);
$stmt->execute();
$stmt->close();

echo json_encode([
    'success' => true,
    'message' => 'Course "' . $course['title'] . '" deleted successfully.'
]);
?>
