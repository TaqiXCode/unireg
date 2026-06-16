<?php

require_once '../includes/db.php';
require_once '../includes/auth.php';

$user = requireLogin('admin');

$totalCourses  = $conn->query("SELECT COUNT(*) AS cnt FROM courses")->fetch_assoc()['cnt'];
$fullCourses   = $conn->query("SELECT COUNT(*) AS cnt FROM courses WHERE enrolled >= capacity")->fetch_assoc()['cnt'];
$openCourses   = $totalCourses - $fullCourses;
$totalEnrolled = $conn->query("SELECT SUM(enrolled) AS total FROM courses")->fetch_assoc()['total'] ?? 0;
$totalStudents = $conn->query("SELECT COUNT(*) AS cnt FROM students")->fetch_assoc()['cnt'];

$courses = $conn->query("SELECT * FROM courses ORDER BY course_code")->fetch_all(MYSQLI_ASSOC);

$reportSql = "SELECT c.course_code, c.title, c.capacity, c.enrolled,
                     COUNT(r.id) AS reg_count
              FROM courses c
              LEFT JOIN registrations r ON r.course_id = c.id
              GROUP BY c.id
              ORDER BY reg_count DESC";
$report = $conn->query($reportSql)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard — UniReg</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"/>
  <link rel="stylesheet" href="../style.css"/>
</head>
<body>

  <nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
      <a class="navbar-brand" href="dashboard.php">
        <i class="bi bi-mortarboard-fill me-2"></i>Uni<span>Reg</span>
        <small style="font-size:0.7rem;opacity:0.7;">Admin</small>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navMenu">
        <ul class="navbar-nav me-auto">
          <li class="nav-item"><a class="nav-link active" href="dashboard.php"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="manage-courses.php"><i class="bi bi-journals me-1"></i> Manage Courses</a></li>
          <li class="nav-item"><a class="nav-link" href="manage-prerequisites.php"><i class="bi bi-diagram-3 me-1"></i> Prerequisites</a></li>
          <li class="nav-item"><a class="nav-link" href="registrations.php"><i class="bi bi-people me-1"></i> Registrations</a></li>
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
      <h1><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</h1>
      <p><?= htmlspecialchars($user['department']) ?> — Logged in as <?= htmlspecialchars($user['name']) ?></p>
    </div>
  </div>

  <div class="container page-wrapper pt-0">

    <div class="row g-3 mb-4">
      <div class="col-6 col-md-2">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start">
            <div><div class="stat-number"><?= $totalCourses ?></div><div class="stat-label">Total Courses</div></div>
            <i class="bi bi-collection stat-icon"></i>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-2">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start">
            <div><div class="stat-number text-success"><?= $openCourses ?></div><div class="stat-label">Open Courses</div></div>
            <i class="bi bi-unlock stat-icon" style="color:var(--success)"></i>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-2">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start">
            <div><div class="stat-number text-danger"><?= $fullCourses ?></div><div class="stat-label">Full Courses</div></div>
            <i class="bi bi-lock stat-icon" style="color:var(--danger)"></i>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start">
            <div><div class="stat-number"><?= $totalEnrolled ?></div><div class="stat-label">Total Enrollments</div></div>
            <i class="bi bi-people stat-icon"></i>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start">
            <div><div class="stat-number"><?= $totalStudents ?></div><div class="stat-label">Registered Students</div></div>
            <i class="bi bi-person-check stat-icon"></i>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-4 mb-4">

      <div class="col-lg-8">
        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5><i class="bi bi-table me-2"></i>Courses Overview</h5>
            <a href="manage-courses.php" class="btn btn-sm btn-outline-light">Manage All</a>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table mb-0">
                <thead>
                  <tr><th>Code</th><th>Course Name</th><th>Dept</th><th>Enrollment</th><th>Status</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($courses as $c):
                    $pct  = $c['capacity'] > 0 ? round(($c['enrolled']/$c['capacity'])*100) : 0;
                    $full = $c['enrolled'] >= $c['capacity'];
                  ?>
                    <tr>
                      <td><span class="badge badge-credits"><?= htmlspecialchars($c['course_code']) ?></span></td>
                      <td><?= htmlspecialchars($c['title']) ?></td>
                      <td><?= htmlspecialchars($c['department']) ?></td>
                      <td>
                        <div style="font-size:0.8rem;color:var(--text-muted)"><?= $c['enrolled'] ?>/<?= $c['capacity'] ?></div>
                        <div class="progress mt-1" style="height:5px;width:80px">
                          <div class="progress-bar <?= $full?'bg-danger':'bg-primary' ?>" style="width:<?= $pct ?>%"></div>
                        </div>
                      </td>
                      <td><?= $full
                        ? '<span class="badge bg-danger">Full</span>'
                        : '<span class="badge bg-success">Open</span>' ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card mb-3">
          <div class="card-header"><h5><i class="bi bi-person-gear me-2"></i>Admin Profile</h5></div>
          <div class="card-body">
            <table class="table table-sm mb-0">
              <tbody>
                <tr><th style="width:45%">Name</th><td><?= htmlspecialchars($user['name']) ?></td></tr>
                <tr><th>Role</th><td>Administrator</td></tr>
                <tr><th>Department</th><td><?= htmlspecialchars($user['department']) ?></td></tr>
                <tr><th>Username</th><td><?= htmlspecialchars($user['username']) ?></td></tr>
              </tbody>
            </table>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><h5><i class="bi bi-lightning-charge me-2"></i>Quick Actions</h5></div>
          <div class="card-body d-grid gap-2">
            <a href="manage-courses.php" class="btn btn-primary"><i class="bi bi-journals me-2"></i> Manage Courses</a>
            <a href="manage-prerequisites.php" class="btn btn-outline-primary"><i class="bi bi-diagram-3 me-2"></i> Manage Prerequisites</a>
            <a href="registrations.php" class="btn btn-outline-primary"><i class="bi bi-people me-2"></i> View Registrations</a>
          </div>
        </div>
      </div>

    </div>

    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5><i class="bi bi-bar-chart-line me-2"></i>Registration Report — Registrations Per Course</h5>
        <span class="badge bg-light text-dark">Sorted by highest registrations</span>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table mb-0">
            <thead>
              <tr>
                <th>Code</th>
                <th>Course Title</th>
                <th>Registrations</th>
                <th>Capacity</th>
                <th>Fill Rate</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($report as $r):
                $pct  = $r['capacity'] > 0 ? round(($r['enrolled']/$r['capacity'])*100) : 0;
                $full = $r['enrolled'] >= $r['capacity'];
              ?>
                <tr>
                  <td><span class="badge badge-credits"><?= htmlspecialchars($r['course_code']) ?></span></td>
                  <td><?= htmlspecialchars($r['title']) ?></td>
                  <td>
                    <strong><?= $r['reg_count'] ?></strong>
                    <span class="text-muted small"> student(s)</span>
                  </td>
                  <td><?= $r['capacity'] ?></td>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <div class="progress flex-grow-1" style="height:8px;min-width:80px">
                        <div class="progress-bar <?= $full?'bg-danger':($pct>=75?'bg-warning':'bg-primary') ?>"
                             style="width:<?= $pct ?>%"></div>
                      </div>
                      <small class="text-muted"><?= $pct ?>%</small>
                    </div>
                  </td>
                  <td>
                    <?php if ($full): ?>
                      <span class="badge bg-danger">Full</span>
                    <?php elseif ($pct >= 75): ?>
                      <span class="badge bg-warning text-dark">Almost Full</span>
                    <?php else: ?>
                      <span class="badge bg-success">Open</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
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
