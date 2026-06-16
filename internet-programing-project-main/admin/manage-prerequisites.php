<?php

require_once '../includes/db.php';
require_once '../includes/auth.php';

$user = requireLogin('admin');

$message     = '';
$messageType = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action          = $_POST['action']          ?? '';
    $courseId        = (int)($_POST['course_id'] ?? 0);
    $prereqCourseId  = (int)($_POST['prereq_course_id'] ?? 0);

    if ($action === 'add_prereq') {
        if ($courseId <= 0 || $prereqCourseId <= 0) {
            $message     = "Please select both a course and a prerequisite.";
            $messageType = "error";
        } elseif ($courseId === $prereqCourseId) {
            $message     = "A course cannot be its own prerequisite.";
            $messageType = "error";
        } else {
            $stmt = $conn->prepare("SELECT id FROM course_prerequisites WHERE course_id=? AND prerequisite_course_id=?");
            $stmt->bind_param("ii", $courseId, $prereqCourseId);
            $stmt->execute();
            $exists = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if ($exists) {
                $message     = "This prerequisite relationship already exists.";
                $messageType = "warning";
            } else {
                $stmt = $conn->prepare("INSERT INTO course_prerequisites (course_id, prerequisite_course_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $courseId, $prereqCourseId);
                $stmt->execute();
                $stmt->close();
                $message     = "Prerequisite added successfully!";
                $messageType = "success";
            }
        }
    }

    if ($action === 'remove_prereq') {
        $prereqRowId = (int)($_POST['prereq_row_id'] ?? 0);
        if ($prereqRowId > 0) {
            $stmt = $conn->prepare("DELETE FROM course_prerequisites WHERE id = ?");
            $stmt->bind_param("i", $prereqRowId);
            $stmt->execute();
            $stmt->close();
            $message     = "Prerequisite removed.";
            $messageType = "success";
        }
    }
}


$allCourses = $conn->query("SELECT id, course_code, title FROM courses ORDER BY course_code")->fetch_all(MYSQLI_ASSOC);

$prereqSql = "SELECT cp.id AS prereq_row_id,
                     c1.id AS course_id, c1.course_code, c1.title,
                     c2.id AS prereq_id, c2.course_code AS prereq_code, c2.title AS prereq_title
              FROM course_prerequisites cp
              JOIN courses c1 ON c1.id = cp.course_id
              JOIN courses c2 ON c2.id = cp.prerequisite_course_id
              ORDER BY c1.course_code, c2.course_code";
$allPrereqs = $conn->query($prereqSql)->fetch_all(MYSQLI_ASSOC);

$noPrereqSql = "SELECT id, course_code, title FROM courses
                WHERE id NOT IN (SELECT course_id FROM course_prerequisites)
                ORDER BY course_code";
$noPrereqCourses = $conn->query($noPrereqSql)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manage Prerequisites — UniReg Admin</title>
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
          <li class="nav-item"><a class="nav-link active" href="manage-prerequisites.php"><i class="bi bi-diagram-3 me-1"></i> Prerequisites</a></li>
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
      <h1><i class="bi bi-diagram-3 me-2"></i>Manage Prerequisites</h1>
      <p>Add and remove prerequisite requirements for courses.</p>
    </div>
  </div>

  <div class="container page-wrapper pt-0">

    <?php if ($message): ?>
      <div class="alert alert-<?= $messageType === 'success' ? 'success' : ($messageType === 'warning' ? 'warning' : 'danger') ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="row g-4">

      <div class="col-lg-7">
        <div class="card">
          <div class="card-header">
            <h5><i class="bi bi-list-check me-2"></i>Current Prerequisites</h5>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table mb-0">
                <thead>
                  <tr>
                    <th>Course</th>
                    <th>Requires</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($allPrereqs)): ?>
                    <tr><td colspan="3" class="text-center text-muted py-3">No prerequisites defined.</td></tr>
                  <?php else: ?>
                    <?php foreach ($allPrereqs as $row): ?>
                      <tr>
                        <td>
                          <span class="badge badge-credits"><?= htmlspecialchars($row['course_code']) ?></span>
                          <small class="text-muted ms-1"><?= htmlspecialchars($row['title']) ?></small>
                        </td>
                        <td>
                          <span class="prereq-text"><?= htmlspecialchars($row['prereq_code']) ?></span>
                          <small class="text-muted ms-1"><?= htmlspecialchars($row['prereq_title']) ?></small>
                        </td>
                        <td>
                          <form method="POST" action="manage-prerequisites.php" style="display:inline;">
                            <input type="hidden" name="action"        value="remove_prereq"/>
                            <input type="hidden" name="prereq_row_id" value="<?= $row['prereq_row_id'] ?>"/>
                            <button type="submit" class="btn btn-sm btn-danger"
                              onclick="return confirm('Remove this prerequisite?')">
                              <i class="bi bi-trash"></i>
                            </button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card mb-3">
          <div class="card-header">
            <h5><i class="bi bi-plus-circle me-2"></i>Add Prerequisite</h5>
          </div>
          <div class="card-body">
            <form method="POST" action="manage-prerequisites.php">
              <input type="hidden" name="action" value="add_prereq"/>

              <div class="mb-3">
                <label class="form-label">Course <span class="text-danger">*</span></label>
                <select name="course_id" class="form-select" required>
                  <option value="">— Select a course —</option>
                  <?php foreach ($allCourses as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['course_code']) ?> — <?= htmlspecialchars($c['title']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="mb-3">
                <label class="form-label">Requires this prerequisite <span class="text-danger">*</span></label>
                <select name="prereq_course_id" class="form-select" required>
                  <option value="">— Select prerequisite —</option>
                  <?php foreach ($allCourses as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['course_code']) ?> — <?= htmlspecialchars($c['title']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <button type="submit" class="btn btn-primary w-100">
                <i class="bi bi-plus-circle me-1"></i> Add Prerequisite
              </button>
            </form>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h5><i class="bi bi-check2-circle me-2"></i>No Prerequisites</h5>
          </div>
          <div class="card-body">
            <p class="text-muted small mb-2">Courses with no prerequisite requirement:</p>
            <?php if (empty($noPrereqCourses)): ?>
              <span class="text-muted small">All courses have prerequisites.</span>
            <?php else: ?>
              <?php foreach ($noPrereqCourses as $c): ?>
                <span class="badge badge-credits me-1 mb-1"><?= htmlspecialchars($c['course_code']) ?></span>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>

    </div>
  </div>

  <footer><span>UniReg</span> — Student Course Registration System &copy; 2025</footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
