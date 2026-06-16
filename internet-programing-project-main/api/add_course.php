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

$code        = strtoupper(trim($_POST['course_code']  ?? ''));
$title       = trim($_POST['title']       ?? '');
$dept        = trim($_POST['department']  ?? '');
$credits     = (int)($_POST['credits']    ?? 0);
$capacity    = (int)($_POST['capacity']   ?? 0);
$instructor  = trim($_POST['instructor']  ?? '');
$description = trim($_POST['description'] ?? '');

$errors = [];
if (!$code)                      $errors[] = 'Course code is required.';
if (!$title)                     $errors[] = 'Course name is required.';
if (!$dept)                      $errors[] = 'Department is required.';
if ($credits < 1 || $credits > 6) $errors[] = 'Credits must be between 1 and 6.';
if ($capacity < 1)               $errors[] = 'Capacity must be at least 1.';
if (!$instructor)                $errors[] = 'Instructor name is required.';

if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

$stmt = $conn->prepare("SELECT id FROM courses WHERE course_code = ?");
$stmt->bind_param("s", $code);
$stmt->execute();
$exists = $stmt->get_result()->num_rows > 0;
$stmt->close();

if ($exists) {
    echo json_encode(['success' => false, 'message' => 'A course with code "' . $code . '" already exists.']);
    exit;
}

$stmt = $conn->prepare(
    "INSERT INTO courses (course_code, title, description, credits, instructor, department, capacity, enrolled)
     VALUES (?, ?, ?, ?, ?, ?, ?, 0)"
);
$stmt->bind_param("sssisi", $code, $title, $description, $credits, $instructor, $dept, $capacity);
$stmt->execute();
$newId = $stmt->insert_id;
$stmt->close();

echo json_encode([
    'success' => true,
    'message' => 'Course "' . $title . '" added successfully!',
    'course'  => [
        'id'          => $newId,
        'course_code' => $code,
        'title'       => $title,
        'department'  => $dept,
        'credits'     => $credits,
        'instructor'  => $instructor,
        'capacity'    => $capacity,
        'enrolled'    => 0,
        'description' => $description
    ]
]);
?>
