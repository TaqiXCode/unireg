<?php

require_once '../includes/db.php';
require_once '../includes/auth.php';

$user = requireLogin('admin');

$filterCourse  = trim($_GET['course_id'] ?? '');
$filterStudent = trim($_GET['student']   ?? '');

$sql    = "SELECT r.id, r.registration_date,
                  s.name AS student_name, s.student_number,
                  c.course_code, c.title AS course_title, c.department
           FROM registrations r
           JOIN students s ON s.id = r.student_id
           JOIN courses  c ON c.id = r.course_id
           WHERE 1=1";
$params = [];
$types  = "";

if ($filterCourse !== '') {
    $sql     .= " AND c.id = ?";
    $params[] = (int)$filterCourse;
    $types   .= "i";
}
if ($filterStudent !== '') {
    $sql     .= " AND (s.name LIKE ? OR s.student_number LIKE ?)";
    $like     = "%" . $filterStudent . "%";
    $params[] = $like; $params[] = $like;
    $types   .= "ss";
}
$sql .= " ORDER BY r.registration_date DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$registrations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$allCourses = $conn->query("SELECT id, course_code, title FROM courses ORDER BY course_code")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Student Registrations — UniReg Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"/>
  <link rel="stylesheet" href="../style.css"/>
</head>
<body>

  <nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
      <a class="navbar-brand" href="dashboard.php">
        <i class="bi bi-mortarboard-fill me-2"></i>Uni<span>Reg</span>
        <small style="font-size:0.7rem; opacity:0.7;">Admin</small>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navMenu">
        <ul class="navbar-nav me-auto">
          <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="manage-courses.php"><i class="bi bi-journals me-1"></i> Manage Courses</a></li>
          <li class="nav-item"><a class="nav-link" href="manage-prerequisites.php"><i class="bi bi-diagram-3 me-1"></i> Prerequisites</a></li>
          <li class="nav-item"><a class="nav-link active" href="registrations.php"><i class="bi bi-people me-1"></i> Registrations</a></li>
        </ul>
        <div class="d-flex align-items-center gap-3">
          <span class="nav-user-badge">👤 <?= htmlspecialchars($user['name']) ?></span>
          <a href="../logout.php" class="btn btn-sm btn-outline-light"><i class="bi bi-box-arrow-right me-1"></i> Logout</a>
        </div>
      </div>
    </div>
  </nav>

  <div class="page-header">
    <div class="container">
      <h1><i class="bi bi-people me-2"></i>Student Registrations</h1>
      <p>View all course registrations across all students.</p>
    </div>
  </div>

  <div class="container page-wrapper pt-0">

    <form method="GET" action="registrations.php" class="search-bar-wrap mb-3">
      <div class="row g-2 align-items-end">
        <div class="col-md-4">
          <label class="form-label">Filter by Student</label>
          <input type="text" name="student" class="form-control"
            placeholder="Student name or number…"
            value="<?= htmlspecialchars($filterStudent) ?>"/>
        </div>
        <div class="col-md-4">
          <label class="form-label">Filter by Course</label>
          <select name="course_id" class="form-select">
            <option value="">All Courses</option>
            <?php foreach ($allCourses as $c): ?>
              <option value="<?= $c['id'] ?>" <?= $filterCourse == $c['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['course_code']) ?> — <?= htmlspecialchars($c['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <button type="submit" class="btn btn-primary me-1"><i class="bi bi-search"></i> Filter</button>
          <a href="registrations.php" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
        </div>
      </div>
      <div class="mt-2">
        <small class="text-muted">Showing <?= count($registrations) ?> registration(s)</small>
      </div>
    </form>

    <div class="card">
      <div class="card-header"><h5><i class="bi bi-table me-2"></i>All Registrations</h5></div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table mb-0">
            <thead>
              <tr>
                <th>#</th>
                <th>Student Name</th>
                <th>Student No.</th>
                <th>Course Code</th>
                <th>Course Title</th>
                <th>Dept</th>
                <th>Date Registered</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($registrations)): ?>
                <tr><td colspan="7" class="text-center text-muted py-3">No registrations found.</td></tr>
              <?php else: ?>
                <?php foreach ($registrations as $i => $r): ?>
                  <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($r['student_name']) ?></td>
                    <td><span class="badge badge-credits"><?= htmlspecialchars($r['student_number']) ?></span></td>
                    <td><span class="badge badge-credits"><?= htmlspecialchars($r['course_code']) ?></span></td>
                    <td><?= htmlspecialchars($r['course_title']) ?></td>
                    <td><?= htmlspecialchars($r['department']) ?></td>
                    <td><?= date('Y-m-d H:i', strtotime($r['registration_date'])) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>

  <footer><span>UniReg</span> — Student Course Registration System &copy; 2025</footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
