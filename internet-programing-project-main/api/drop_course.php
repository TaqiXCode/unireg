<?php

require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$user = getSession();
if (!$user || $user['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$studentId = (int)$user['id'];
$courseId  = (int)($_POST['course_id'] ?? 0);

if ($courseId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid course.']);
    exit;
}

$stmt = $conn->prepare("SELECT id FROM registrations WHERE student_id = ? AND course_id = ?");
$stmt->bind_param("ii", $studentId, $courseId);
$stmt->execute();
$exists = $stmt->get_result()->num_rows > 0;
$stmt->close();

if (!$exists) {
    echo json_encode(['success' => false, 'message' => 'You are not registered for this course.']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM registrations WHERE student_id = ? AND course_id = ?");
$stmt->bind_param("ii", $studentId, $courseId);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare("UPDATE courses SET enrolled = GREATEST(enrolled - 1, 0) WHERE id = ?");
$stmt->bind_param("i", $courseId);
$stmt->execute();
$stmt->close();

echo json_encode([
    'success' => true,
    'message' => 'Course dropped successfully.'
]);
?>
