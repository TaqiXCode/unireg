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

$stmt = $conn->prepare("SELECT id, course_code, title, capacity, enrolled FROM courses WHERE id = ?");
$stmt->bind_param("i", $courseId);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$course) {
    echo json_encode(['success' => false, 'message' => 'Course not found.']);
    exit;
}

$stmt = $conn->prepare("SELECT id FROM registrations WHERE student_id = ? AND course_id = ?");
$stmt->bind_param("ii", $studentId, $courseId);
$stmt->execute();
$duplicate = $stmt->get_result()->num_rows > 0;
$stmt->close();

if ($duplicate) {
    echo json_encode([
        'success' => false,
        'message' => 'You are already registered for "' . $course['title'] . '".'
    ]);
    exit;
}

if ($course['enrolled'] >= $course['capacity']) {
    echo json_encode([
        'success' => false,
        'message' => '"' . $course['title'] . '" is full. No seats available.'
    ]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT c.course_code, c.title
     FROM course_prerequisites cp
     JOIN courses c ON c.id = cp.prerequisite_course_id
     WHERE cp.course_id = ?"
);
$stmt->bind_param("i", $courseId);
$stmt->execute();
$prerequisites = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$missingPrereqs = [];
foreach ($prerequisites as $prereq) {
    $stmt = $conn->prepare(
        "SELECT id FROM completed_courses
         WHERE student_id = ?
         AND course_id = (SELECT id FROM courses WHERE course_code = ? LIMIT 1)
         AND completion_status = 'passed'"
    );
    $stmt->bind_param("is", $studentId, $prereq['course_code']);
    $stmt->execute();
    $completed = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$completed) {
        $missingPrereqs[] = $prereq['course_code'] . ' — ' . $prereq['title'];
    }
}

if (!empty($missingPrereqs)) {
    echo json_encode([
        'success'  => false,
        'message'  => 'Cannot register. You have not completed the required prerequisite(s):',
        'missing'  => $missingPrereqs
    ]);
    exit;
}

$stmt = $conn->prepare("INSERT INTO registrations (student_id, course_id) VALUES (?, ?)");
$stmt->bind_param("ii", $studentId, $courseId);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare("UPDATE courses SET enrolled = enrolled + 1 WHERE id = ?");
$stmt->bind_param("i", $courseId);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare("SELECT capacity, enrolled FROM courses WHERE id = ?");
$stmt->bind_param("i", $courseId);
$stmt->execute();
$updated = $stmt->get_result()->fetch_assoc();
$stmt->close();

$seatsLeft = $updated['capacity'] - $updated['enrolled'];

echo json_encode([
    'success'    => true,
    'message'    => 'Successfully registered for "' . $course['title'] . '"!',
    'seats_left' => $seatsLeft
]);
?>
