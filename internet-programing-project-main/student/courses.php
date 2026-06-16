<?php

require_once '../includes/db.php';
require_once '../includes/auth.php';

$user      = requireLogin('student');
$studentId = (int)$user['id'];

$search = trim($_GET['search'] ?? '');
$dept   = trim($_GET['dept']   ?? '');
$avail  = trim($_GET['avail']  ?? '');

$sql    = "SELECT * FROM courses WHERE 1=1";
$params = [];
$types  = "";

if ($search !== '') {
    $sql     .= " AND (title LIKE ? OR course_code LIKE ? OR instructor LIKE ?)";
    $like     = "%" . $search . "%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types   .= "sss";
}
if ($dept !== '') {
    $sql .= " AND department = ?";
    $params[] = $dept;
    $types   .= "s";
}
if ($avail === 'open') {
    $sql .= " AND enrolled < capacity";
} elseif ($avail === 'full') {
    $sql .= " AND enrolled >= capacity";
}
$sql .= " ORDER BY course_code";

$stmt = $conn->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("SELECT course_id FROM registrations WHERE student_id = ?");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$registeredIds = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'course_id');
$stmt->close();

function getPrereqLabel($conn, $courseId) {
    $stmt = $conn->prepare(
        "SELECT c.course_code FROM course_prerequisites cp
         JOIN courses c ON c.id = cp.prerequisite_course_id WHERE cp.course_id = ?"
    );
    $stmt->bind_param("i", $courseId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return empty($rows) ? '' : implode(', ', array_column($rows, 'course_code'));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Browse Courses — UniReg</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"/>
  <link rel="stylesheet" href="../style.css"/>
</head>
<body>

  <nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
      <a class="navbar-brand" href="dashboard.php"><i class="bi bi-mortarboard-fill me-2"></i>Uni<span>Reg</span></a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navMenu">
        <ul class="navbar-nav me-auto">
          <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-house me-1"></i> Dashboard</a></li>
          <li class="nav-item"><a class="nav-link active" href="courses.php"><i class="bi bi-search me-1"></i> Browse Courses</a></li>
          <li class="nav-item"><a class="nav-link" href="my-courses.php"><i class="bi bi-journal-check me-1"></i> My Courses</a></li>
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
      <h1><i class="bi bi-search me-2"></i>Browse Courses</h1>
      <p>Find and register for courses available this semester.</p>
    </div>
  </div>

  <div class="container page-wrapper pt-0">

    <div id="ajax-alert" class="alert d-none alert-dismissible fade show" role="alert">
      <span id="ajax-alert-msg"></span>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>

    <form method="GET" action="courses.php" class="search-bar-wrap" id="filter-form">
      <div class="row g-2 align-items-end">
        <div class="col-md-5">
          <label class="form-label">Search Courses</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" name="search" class="form-control"
              placeholder="Search by name, code or instructor…"
              value="<?= htmlspecialchars($search) ?>"/>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label">Department</label>
          <select name="dept" class="form-select">
            <option value="">All Departments</option>
            <option value="CS"   <?= $dept==='CS'   ?'selected':'' ?>>Computer Science (CS)</option>
            <option value="IT"   <?= $dept==='IT'   ?'selected':'' ?>>Information Technology (IT)</option>
            <option value="MATH" <?= $dept==='MATH' ?'selected':'' ?>>Mathematics (MATH)</option>
            <option value="ENG"  <?= $dept==='ENG'  ?'selected':'' ?>>English (ENG)</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Availability</label>
          <select name="avail" class="form-select">
            <option value="">All Courses</option>
            <option value="open" <?= $avail==='open'?'selected':'' ?>>Open Seats Only</option>
            <option value="full" <?= $avail==='full'?'selected':'' ?>>Full Courses</option>
          </select>
        </div>
        <div class="col-md-1">
          <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i></button>
        </div>
        <div class="col-md-1">
          <a href="courses.php" class="btn btn-outline-secondary w-100" title="Clear"><i class="bi bi-x-lg"></i></a>
        </div>
      </div>
      <div class="mt-2">
        <small class="text-muted">Showing <span id="course-count"><?= count($courses) ?></span> course(s)</small>
      </div>
    </form>

    <div id="courses-container">
    <?php if (empty($courses)): ?>
      <div class="empty-state">
        <i class="bi bi-search"></i>
        <h5>No courses found</h5>
        <p>Try adjusting your search or filters.</p>
      </div>
    <?php else: ?>
      <?php foreach ($courses as $course):
        $isRegistered = in_array($course['id'], $registeredIds);
        $available    = $course['capacity'] - $course['enrolled'];
        $isFull       = $available <= 0;
        $prereqLabel  = getPrereqLabel($conn, $course['id']);
      ?>
        <div class="course-card" id="course-card-<?= $course['id'] ?>">
          <div class="course-info flex-grow-1">
            <h5><?= htmlspecialchars($course['title']) ?></h5>
            <div class="course-meta">
              <span><i class="bi bi-tag me-1"></i><?= htmlspecialchars($course['course_code']) ?></span>
              <span><i class="bi bi-person me-1"></i><?= htmlspecialchars($course['instructor']) ?></span>
              <span><i class="bi bi-building me-1"></i><?= htmlspecialchars($course['department']) ?></span>
              <span><i class="bi bi-award me-1"></i><?= $course['credits'] ?> Credits</span>
              <span><i class="bi bi-people me-1"></i>
                <span class="enrolled-count"><?= $course['enrolled'] ?></span>/<?= $course['capacity'] ?> enrolled
              </span>
            </div>
            <?php if ($prereqLabel): ?>
              <div class="prereq-text">
                <i class="bi bi-info-circle me-1"></i>Prerequisite: <?= htmlspecialchars($prereqLabel) ?>
              </div>
            <?php endif; ?>
          </div>
          <div class="text-end" style="min-width:150px">
            <div class="mb-2 seat-badge-wrap">
              <?php if ($available <= 0): ?>
                <span class="badge bg-danger seat-badge">Full</span>
              <?php elseif ($available <= 5): ?>
                <span class="badge bg-warning text-dark seat-badge"><?= $available ?> seats left</span>
              <?php else: ?>
                <span class="badge bg-success seat-badge"><?= $available ?> open seats</span>
              <?php endif; ?>
            </div>
            <div class="action-wrap">
              <?php if ($isRegistered): ?>
                <span class="badge bg-primary py-2 px-3">
                  <i class="bi bi-check2-circle me-1"></i>Registered
                </span>
              <?php elseif ($isFull): ?>
                <button class="btn btn-sm btn-secondary" disabled>Course Full</button>
              <?php else: ?>
                <button class="btn btn-sm btn-success register-btn"
                  data-course-id="<?= $course['id'] ?>"
                  data-course-name="<?= htmlspecialchars($course['title']) ?>">
                  <i class="bi bi-plus-circle me-1"></i>Register
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
    </div>

  </div>

  <div class="modal fade" id="prereqModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header" style="background:var(--danger);color:white;">
          <h5 class="modal-title" style="color:white;font-family:'Playfair Display',serif;">
            <i class="bi bi-exclamation-triangle me-2"></i>Missing Prerequisites
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p>You cannot register for <strong id="prereq-course-name"></strong> because you have not completed the following prerequisite(s):</p>
          <ul id="prereq-missing-list" class="mt-2"></ul>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <footer><span>UniReg</span> — Student Course Registration System &copy; 2025</footer>

  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <script>
  $(document).ready(function () {

    $(document).on('click', '.register-btn', function () {
      const btn        = $(this);
      const courseId   = btn.data('course-id');
      const courseName = btn.data('course-name');

      btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Processing…');

      $.ajax({
        url:    '/unireg/api/register_course.php',
        method: 'POST',
        data:   { course_id: courseId },
        dataType: 'json',
        success: function (res) {
          if (res.success) {
            showAlert(res.message, 'success');

            btn.closest('.action-wrap').html(
              '<span class="badge bg-primary py-2 px-3"><i class="bi bi-check2-circle me-1"></i>Registered</span>'
            );

            const card      = $('#course-card-' + courseId);
            const seatsLeft = res.seats_left;
            let badgeHtml;
            if (seatsLeft <= 0) {
              badgeHtml = '<span class="badge bg-danger seat-badge">Full</span>';
            } else if (seatsLeft <= 5) {
              badgeHtml = '<span class="badge bg-warning text-dark seat-badge">' + seatsLeft + ' seats left</span>';
            } else {
              badgeHtml = '<span class="badge bg-success seat-badge">' + seatsLeft + ' open seats</span>';
            }
            card.find('.seat-badge-wrap').html(badgeHtml);

            const enrolledSpan = card.find('.enrolled-count');
            enrolledSpan.text(parseInt(enrolledSpan.text()) + 1);

          } else if (res.missing && res.missing.length > 0) {
            $('#prereq-course-name').text(courseName);
            const list = $('#prereq-missing-list').empty();
            $.each(res.missing, function (i, item) {
              list.append('<li>' + $('<span>').text(item).html() + '</li>');
            });
            new bootstrap.Modal(document.getElementById('prereqModal')).show();
            btn.prop('disabled', false).html('<i class="bi bi-plus-circle me-1"></i>Register');

          } else {
            showAlert(res.message, 'danger');
            btn.prop('disabled', false).html('<i class="bi bi-plus-circle me-1"></i>Register');
          }
        },
        error: function () {
          showAlert('A server error occurred. Please try again.', 'danger');
          btn.prop('disabled', false).html('<i class="bi bi-plus-circle me-1"></i>Register');
        }
      });
    });

    function showAlert(message, type) {
      const alert = $('#ajax-alert');
      alert.removeClass('d-none alert-success alert-danger alert-warning')
           .addClass('alert-' + type);
      $('#ajax-alert-msg').text(message);
      alert.removeClass('d-none');
      setTimeout(function () { alert.addClass('d-none'); }, 4000);
    }

  });
  </script>
</body>
</html>
