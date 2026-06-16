<?php

require_once '../includes/db.php';
require_once '../includes/auth.php';

$user      = requireLogin('student');
$studentId = (int)$user['id'];

$sql = "SELECT c.id, c.course_code, c.title, c.credits, c.instructor,
               c.department, c.capacity, c.enrolled
        FROM registrations r
        JOIN courses c ON c.id = r.course_id
        WHERE r.student_id = ?
        ORDER BY c.course_code";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $studentId);
$stmt->execute();
$registeredCourses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$totalCredits = array_sum(array_column($registeredCourses, 'credits'));

function getPrereqLabel($conn, $courseId) {
    $stmt = $conn->prepare(
        "SELECT c.course_code FROM course_prerequisites cp
         JOIN courses c ON c.id = cp.prerequisite_course_id WHERE cp.course_id = ?"
    );
    $stmt->bind_param("i", $courseId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return empty($rows) ? 'None' : implode(', ', array_column($rows, 'course_code'));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>My Courses — UniReg</title>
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
          <li class="nav-item"><a class="nav-link" href="courses.php"><i class="bi bi-search me-1"></i> Browse Courses</a></li>
          <li class="nav-item"><a class="nav-link active" href="my-courses.php"><i class="bi bi-journal-check me-1"></i> My Courses</a></li>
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
      <h1><i class="bi bi-journal-check me-2"></i>My Courses</h1>
      <p>Courses you are currently registered in this semester.</p>
    </div>
  </div>

  <div class="container page-wrapper pt-0">

    <div id="ajax-alert" class="alert d-none alert-dismissible fade show" role="alert">
      <span id="ajax-alert-msg"></span>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-sm-4">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div class="stat-number" id="stat-total-courses"><?= count($registeredCourses) ?></div>
              <div class="stat-label">Total Courses</div>
            </div>
            <i class="bi bi-journal-bookmark stat-icon"></i>
          </div>
        </div>
      </div>
      <div class="col-sm-4">
        <div class="stat-card">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div class="stat-number" id="stat-total-credits"><?= $totalCredits ?></div>
              <div class="stat-label">Total Credits</div>
            </div>
            <i class="bi bi-award stat-icon"></i>
          </div>
        </div>
      </div>
      <div class="col-sm-4 d-flex align-items-center">
        <a href="courses.php" class="btn btn-primary w-100 py-2">
          <i class="bi bi-plus-circle me-2"></i> Register More Courses
        </a>
      </div>
    </div>

    <div class="card" id="courses-card" <?= empty($registeredCourses) ? 'style="display:none"' : '' ?>>
      <div class="card-header">
        <h5><i class="bi bi-list-check me-2"></i>Registered Courses</h5>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table mb-0">
            <thead>
              <tr>
                <th>Code</th><th>Course Name</th><th>Dept</th><th>Credits</th>
                <th>Instructor</th><th>Prerequisite</th><th>Seats</th><th>Action</th>
              </tr>
            </thead>
            <tbody id="courses-tbody">
              <?php foreach ($registeredCourses as $c):
                $available   = $c['capacity'] - $c['enrolled'];
                $prereqLabel = getPrereqLabel($conn, $c['id']);
              ?>
                <tr id="row-<?= $c['id'] ?>">
                  <td><span class="badge badge-credits"><?= htmlspecialchars($c['course_code']) ?></span></td>
                  <td><strong><?= htmlspecialchars($c['title']) ?></strong></td>
                  <td><?= htmlspecialchars($c['department']) ?></td>
                  <td><?= $c['credits'] ?></td>
                  <td><?= htmlspecialchars($c['instructor']) ?></td>
                  <td>
                    <?php if ($prereqLabel !== 'None'): ?>
                      <span class="prereq-text"><?= htmlspecialchars($prereqLabel) ?></span>
                    <?php else: ?>
                      <span class="text-muted">None</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($available <= 0): ?>
                      <span class="badge bg-danger">Full</span>
                    <?php elseif ($available <= 5): ?>
                      <span class="badge bg-warning text-dark"><?= $available ?> left</span>
                    <?php else: ?>
                      <span class="badge bg-success"><?= $available ?> open</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <button class="btn btn-sm btn-danger drop-btn"
                      data-course-id="<?= $c['id'] ?>"
                      data-course-name="<?= htmlspecialchars($c['title']) ?>"
                      data-credits="<?= $c['credits'] ?>">
                      <i class="bi bi-trash me-1"></i>Drop
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="empty-state <?= !empty($registeredCourses) ? 'd-none' : '' ?>" id="empty-state">
      <i class="bi bi-journal-x"></i>
      <h5>No courses registered yet</h5>
      <p>Go to <a href="courses.php">Browse Courses</a> to register.</p>
    </div>

  </div>

  <div class="modal fade" id="dropModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header" style="background:var(--primary);color:white;">
          <h5 class="modal-title" style="color:white;font-family:'Playfair Display',serif;">
            <i class="bi bi-exclamation-triangle me-2"></i>Drop Course
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p>Are you sure you want to drop:</p>
          <strong id="modal-course-name"></strong>?
          <p class="mt-2 text-muted small">This will remove the course from your registration.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-danger" id="confirm-drop-btn">
            <i class="bi bi-trash me-1"></i> Drop Course
          </button>
        </div>
      </div>
    </div>
  </div>

  <footer><span>UniReg</span> — Student Course Registration System &copy; 2025</footer>

  <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <script>
  $(document).ready(function () {

    let pendingCourseId   = null;
    let pendingCredits    = 0;
    let dropModalInstance = null;

    $(document).on('click', '.drop-btn', function () {
      pendingCourseId = $(this).data('course-id');
      pendingCredits  = parseInt($(this).data('credits'));
      $('#modal-course-name').text($(this).data('course-name'));
      dropModalInstance = new bootstrap.Modal(document.getElementById('dropModal'));
      dropModalInstance.show();
    });

    $('#confirm-drop-btn').on('click', function () {
      if (!pendingCourseId) return;

      const btn = $(this);
      btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Dropping…');

      $.ajax({
        url:      '/unireg/api/drop_course.php',
        method:   'POST',
        data:     { course_id: pendingCourseId },
        dataType: 'json',
        success: function (res) {
          dropModalInstance.hide();
          btn.prop('disabled', false).html('<i class="bi bi-trash me-1"></i> Drop Course');

          if (res.success) {
            $('#row-' + pendingCourseId).fadeOut(300, function () {
              $(this).remove();

              const newCount   = parseInt($('#stat-total-courses').text()) - 1;
              const newCredits = parseInt($('#stat-total-credits').text()) - pendingCredits;
              $('#stat-total-courses').text(newCount);
              $('#stat-total-credits').text(newCredits);

              if (newCount <= 0) {
                $('#courses-card').hide();
                $('#empty-state').removeClass('d-none');
              }
            });

            showAlert(res.message, 'success');
          } else {
            showAlert(res.message, 'danger');
          }
          pendingCourseId = null;
        },
        error: function () {
          dropModalInstance.hide();
          btn.prop('disabled', false).html('<i class="bi bi-trash me-1"></i> Drop Course');
          showAlert('A server error occurred. Please try again.', 'danger');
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
