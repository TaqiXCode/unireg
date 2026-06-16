<?php

require_once '../includes/db.php';
require_once '../includes/auth.php';

$user = requireLogin('student');
$studentId = $user['id'];

$regSql = "SELECT c.course_code, c.title, c.credits, c.instructor
           FROM registrations r
           JOIN courses c ON c.id = r.course_id
           WHERE r.student_id = ?
           ORDER BY c.course_code";
$stmt = $conn->prepare($regSql);
$stmt->bind_param("i", $studentId);
$stmt->execute();
$registeredCourses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$totalCourses = count($registeredCourses);
$totalCredits = array_sum(array_column($registeredCourses, 'credits'));

$totalAvailable = $conn->query("SELECT COUNT(*) AS cnt FROM courses")->fetch_assoc()['cnt'];
$canRegister    = $totalAvailable - $totalCourses;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Student Dashboard — UniReg</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"/>
  <link rel="stylesheet" href="../style.css"/>
</head>
<body>

  <nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
      <a class="navbar-brand" href="dashboard.php">
        <i class="bi bi-mortarboard-fill me-2"></i>Uni<span>Reg</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navMenu">
        <ul class="navbar-nav me-auto">
          <li class="nav-item">
            <a class="nav-link active" href="dashboard.php"><i class="bi bi-house me-1"></i> Dashboard</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="courses.php"><i class="bi bi-search me-1"></i> Browse Courses</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="my-courses.php"><i class="bi bi-journal-check me-1"></i> My Courses</a>
          </li>
        </ul>
        <div class="d-flex align-items-center gap-3">
          <span class="nav-user-badge">👤 <?= htmlspecialchars($user['name']) ?></span>
          <a href="../logout.php" class="btn btn-sm btn-outline-light">
            <i class="bi bi-box-arrow-right me-1"></i> Logout
          </a>
        </div>
      </div>
    </div>
  </nav>

  <div class="page-header">
    <div class="container">
      <h1>Welcome back, <?= htmlspecialchars($user['name']) ?>!</h1>
      <p><?= htmlspecialchars($user['major']) ?> · <?= htmlspecialchars($user['year']) ?></p>
    </div>
  </div>

  <div class="container page-wrapper pt-0">

    <!-- Stats -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div class="stat-number"><?= $totalCourses ?></div>
              <div class="stat-label">Registered Courses</div>
            </div>
            <i class="bi bi-journal-bookmark stat-icon"></i>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div class="stat-number"><?= $totalCredits ?></div>
              <div class="stat-label">Credit Hours</div>
            </div>
            <i class="bi bi-award stat-icon"></i>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div class="stat-number"><?= $totalAvailable ?></div>
              <div class="stat-label">Available Courses</div>
            </div>
            <i class="bi bi-collection stat-icon"></i>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div class="stat-number"><?= max(0, $canRegister) ?></div>
              <div class="stat-label">Can Still Register</div>
            </div>
            <i class="bi bi-plus-circle stat-icon"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5><i class="bi bi-journal-check me-2"></i>My Registered Courses</h5>
            <a href="my-courses.php" class="btn btn-sm btn-outline-light">View All</a>
          </div>
          <div class="card-body p-0">
            <table class="table mb-0">
              <thead>
                <tr>
                  <th>Code</th>
                  <th>Course Name</th>
                  <th>Credits</th>
                  <th>Instructor</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($registeredCourses)): ?>
                  <tr><td colspan="4" class="text-center text-muted py-3">No courses registered yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($registeredCourses as $c): ?>
                    <tr>
                      <td><span class="badge badge-credits"><?= htmlspecialchars($c['course_code']) ?></span></td>
                      <td><?= htmlspecialchars($c['title']) ?></td>
                      <td><?= $c['credits'] ?></td>
                      <td><?= htmlspecialchars($c['instructor']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card mb-3">
          <div class="card-header">
            <h5><i class="bi bi-person-badge me-2"></i>Student Profile</h5>
          </div>
          <div class="card-body">
            <table class="table table-sm mb-0">
              <tbody>
                <tr><th style="width:40%">Name</th><td><?= htmlspecialchars($user['name']) ?></td></tr>
                <tr><th>Major</th><td><?= htmlspecialchars($user['major']) ?></td></tr>
                <tr><th>Year</th><td><?= htmlspecialchars($user['year']) ?></td></tr>
                <tr><th>Username</th><td><?= htmlspecialchars($user['username']) ?></td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h5><i class="bi bi-lightning-charge me-2"></i>Quick Actions</h5>
          </div>
          <div class="card-body d-grid gap-2">
            <a href="courses.php" class="btn btn-primary">
              <i class="bi bi-search me-2"></i> Browse & Register Courses
            </a>
            <a href="my-courses.php" class="btn btn-outline-primary">
              <i class="bi bi-journal-check me-2"></i> View My Courses
            </a>
          </div>
        </div>
      </div>
    </div>

  </div>

  <footer>
    <span>UniReg</span> — Student Course Registration System &copy; 2025
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
