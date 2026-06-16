<?php

require_once '../includes/db.php';
require_once '../includes/auth.php';

$user = requireLogin('admin');

$message     = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $id          = (int)($_POST['course_id']  ?? 0);
    $title       = trim($_POST['title']       ?? '');
    $dept        = trim($_POST['department']  ?? '');
    $credits     = (int)($_POST['credits']    ?? 0);
    $capacity    = (int)($_POST['capacity']   ?? 0);
    $instructor  = trim($_POST['instructor']  ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($id <= 0 || !$title || !$dept || $credits < 1 || $capacity < 1 || !$instructor) {
        $message     = "Please fill in all required fields.";
        $messageType = "error";
    } else {
        $stmt = $conn->prepare(
            "UPDATE courses SET title=?, description=?, credits=?, instructor=?, department=?, capacity=? WHERE id=?"
        );
        $stmt->bind_param("ssissii", $title, $description, $credits, $instructor, $dept, $capacity, $id);
        $stmt->execute();
        $stmt->close();
        $message     = "Course updated successfully!";
        $messageType = "success";
    }
}

$search = trim($_GET['search'] ?? '');
$dept   = trim($_GET['dept']   ?? '');

$sql    = "SELECT * FROM courses WHERE 1=1";
$params = []; $types = "";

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
$sql .= " ORDER BY course_code";

$stmt = $conn->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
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
    return empty($rows) ? 'None' : implode(', ', array_column($rows, 'course_code'));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manage Courses — UniReg Admin</title>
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
          <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a></li>
          <li class="nav-item"><a class="nav-link active" href="manage-courses.php"><i class="bi bi-journals me-1"></i> Manage Courses</a></li>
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
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div>
        <h1><i class="bi bi-journals me-2"></i>Manage Courses</h1>
        <p>Add, edit, and remove courses in the system.</p>
      </div>
      <button class="btn btn-light fw-bold" data-bs-toggle="modal" data-bs-target="#addCourseModal">
        <i class="bi bi-plus-circle me-2"></i> Add New Course
      </button>
    </div>
  </div>

  <div class="container page-wrapper pt-0">

    <div id="ajax-alert" class="alert d-none alert-dismissible fade show" role="alert">
      <span id="ajax-alert-msg"></span>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php if ($message): ?>
      <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <form method="GET" action="manage-courses.php" class="search-bar-wrap mb-3">
      <div class="row g-2 align-items-end">
        <div class="col-md-5">
          <label class="form-label">Search Courses</label>
          <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input type="text" name="search" class="form-control"
              placeholder="Search by name, code, or instructor…"
              value="<?= htmlspecialchars($search) ?>"/>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label">Department</label>
          <select name="dept" class="form-select">
            <option value="">All Departments</option>
            <option value="CS"   <?= $dept==='CS'   ?'selected':'' ?>>CS</option>
            <option value="IT"   <?= $dept==='IT'   ?'selected':'' ?>>IT</option>
            <option value="MATH" <?= $dept==='MATH' ?'selected':'' ?>>MATH</option>
            <option value="ENG"  <?= $dept==='ENG'  ?'selected':'' ?>>ENG</option>
          </select>
        </div>
        <div class="col-md-2">
          <button type="submit" class="btn btn-primary me-1"><i class="bi bi-search"></i></button>
          <a href="manage-courses.php" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
        </div>
      </div>
      <div class="mt-2">
        <small class="text-muted">Showing <span id="course-row-count"><?= count($courses) ?></span> course(s)</small>
      </div>
    </form>

    <div class="card">
      <div class="card-header"><h5><i class="bi bi-table me-2"></i>All Courses</h5></div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table mb-0" id="courses-table">
            <thead>
              <tr>
                <th>Code</th><th>Course Name</th><th>Dept</th><th>Credits</th>
                <th>Instructor</th><th>Seats</th><th>Enrolled</th><th>Prerequisite</th><th>Actions</th>
              </tr>
            </thead>
            <tbody id="courses-tbody">
              <?php if (empty($courses)): ?>
                <tr id="empty-row"><td colspan="9" class="text-center text-muted py-3">No courses found.</td></tr>
              <?php else: ?>
                <?php foreach ($courses as $c): ?>
                  <tr id="course-row-<?= $c['id'] ?>">
                    <td><span class="badge badge-credits"><?= htmlspecialchars($c['course_code']) ?></span></td>
                    <td><?= htmlspecialchars($c['title']) ?></td>
                    <td><?= htmlspecialchars($c['department']) ?></td>
                    <td><?= $c['credits'] ?></td>
                    <td><?= htmlspecialchars($c['instructor']) ?></td>
                    <td><?= $c['capacity'] ?></td>
                    <td><?= $c['enrolled'] ?></td>
                    <td>
                      <?php $pl = getPrereqLabel($conn, $c['id']); ?>
                      <?= $pl !== 'None'
                        ? '<small class="text-warning">'.htmlspecialchars($pl).'</small>'
                        : '<small class="text-muted">None</small>' ?>
                    </td>
                    <td>
                      <button class="btn btn-sm btn-outline-primary me-1"
                        onclick="openEditModal(<?= htmlspecialchars(json_encode($c)) ?>)">
                        <i class="bi bi-pencil"></i>
                      </button>
                      <button class="btn btn-sm btn-danger delete-btn"
                        data-course-id="<?= $c['id'] ?>"
                        data-course-name="<?= htmlspecialchars($c['title']) ?>">
                        <i class="bi bi-trash"></i>
                      </button>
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

  <div class="modal fade" id="addCourseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header" style="background:var(--primary);color:white;">
          <h5 class="modal-title" style="color:white;font-family:'Playfair Display',serif;">
            <i class="bi bi-plus-circle me-2"></i>Add New Course
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="add-course-alert" class="alert alert-danger d-none"></div>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Course Code <span class="text-danger">*</span></label>
              <input type="text" id="new-code" class="form-control" placeholder="e.g. CS305" maxlength="10"/>
            </div>
            <div class="col-md-8">
              <label class="form-label">Course Name <span class="text-danger">*</span></label>
              <input type="text" id="new-title" class="form-control" placeholder="e.g. Web Development"/>
            </div>
            <div class="col-md-4">
              <label class="form-label">Department <span class="text-danger">*</span></label>
              <select id="new-dept" class="form-select">
                <option value="">Select…</option>
                <option value="CS">CS</option><option value="IT">IT</option>
                <option value="MATH">MATH</option><option value="ENG">ENG</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Credits <span class="text-danger">*</span></label>
              <input type="number" id="new-credits" class="form-control" placeholder="3" min="1" max="6"/>
            </div>
            <div class="col-md-4">
              <label class="form-label">Total Seats <span class="text-danger">*</span></label>
              <input type="number" id="new-capacity" class="form-control" placeholder="30" min="1" max="200"/>
            </div>
            <div class="col-md-8">
              <label class="form-label">Instructor <span class="text-danger">*</span></label>
              <input type="text" id="new-instructor" class="form-control" placeholder="e.g. Dr. John Smith"/>
            </div>
            <div class="col-md-4">
              <label class="form-label">Description</label>
              <input type="text" id="new-description" class="form-control" placeholder="Optional"/>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-primary" id="add-course-btn">
            <i class="bi bi-plus-circle me-1"></i> Add Course
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="editCourseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header" style="background:var(--primary);color:white;">
          <h5 class="modal-title" style="color:white;font-family:'Playfair Display',serif;">
            <i class="bi bi-pencil me-2"></i>Edit Course
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" action="manage-courses.php">
          <input type="hidden" name="action" value="edit"/>
          <input type="hidden" name="course_id" id="edit-id"/>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label">Course Code</label>
                <input type="text" id="edit-code" class="form-control" readonly style="background:#f4f7fc"/>
              </div>
              <div class="col-md-8">
                <label class="form-label">Course Name <span class="text-danger">*</span></label>
                <input type="text" name="title" id="edit-title" class="form-control" required/>
              </div>
              <div class="col-md-4">
                <label class="form-label">Department <span class="text-danger">*</span></label>
                <select name="department" id="edit-dept" class="form-select" required>
                  <option value="CS">CS</option><option value="IT">IT</option>
                  <option value="MATH">MATH</option><option value="ENG">ENG</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Credits <span class="text-danger">*</span></label>
                <input type="number" name="credits" id="edit-credits" class="form-control" min="1" max="6" required/>
              </div>
              <div class="col-md-4">
                <label class="form-label">Total Seats <span class="text-danger">*</span></label>
                <input type="number" name="capacity" id="edit-capacity" class="form-control" min="1" max="200" required/>
              </div>
              <div class="col-md-8">
                <label class="form-label">Instructor <span class="text-danger">*</span></label>
                <input type="text" name="instructor" id="edit-instructor" class="form-control" required/>
              </div>
              <div class="col-md-4">
                <label class="form-label">Description</label>
                <input type="text" name="description" id="edit-description" class="form-control"/>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header" style="background:var(--danger);color:white;">
          <h5 class="modal-title" style="color:white;font-family:'Playfair Display',serif;">
            <i class="bi bi-trash me-2"></i>Delete Course
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p>Are you sure you want to delete:</p>
          <strong id="delete-course-name"></strong>?
          <p class="text-muted small mt-2">This will also remove all registrations for this course.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-danger" id="confirm-delete-btn">
            <i class="bi bi-trash me-1"></i> Delete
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

    let pendingDeleteId   = null;
    let deleteModalInst   = null;

    
    $('#add-course-btn').on('click', function () {
      const btn = $(this);
      const errDiv = $('#add-course-alert');
      errDiv.addClass('d-none');

      const code       = $('#new-code').val().trim();
      const title      = $('#new-title').val().trim();
      const dept       = $('#new-dept').val();
      const credits    = $('#new-credits').val();
      const capacity   = $('#new-capacity').val();
      const instructor = $('#new-instructor').val().trim();
      const desc       = $('#new-description').val().trim();

      if (!code || !title || !dept || !credits || !capacity || !instructor) {
        errDiv.text('Please fill in all required fields.').removeClass('d-none');
        return;
      }

      btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Adding…');

      $.ajax({
        url:      '/unireg/api/add_course.php',
        method:   'POST',
        dataType: 'json',
        data: {
          course_code:  code,
          title:        title,
          department:   dept,
          credits:      credits,
          capacity:     capacity,
          instructor:   instructor,
          description:  desc
        },
        success: function (res) {
          btn.prop('disabled', false).html('<i class="bi bi-plus-circle me-1"></i> Add Course');

          if (res.success) {
            bootstrap.Modal.getInstance(document.getElementById('addCourseModal')).hide();
            showAlert(res.message, 'success');

            const c = res.course;
            const newRow = `
              <tr id="course-row-${c.id}">
                <td><span class="badge badge-credits">${escHtml(c.course_code)}</span></td>
                <td>${escHtml(c.title)}</td>
                <td>${escHtml(c.department)}</td>
                <td>${c.credits}</td>
                <td>${escHtml(c.instructor)}</td>
                <td>${c.capacity}</td>
                <td>0</td>
                <td><small class="text-muted">None</small></td>
                <td>
                  <button class="btn btn-sm btn-outline-primary me-1"
                    onclick='openEditModal(${JSON.stringify(c)})'>
                    <i class="bi bi-pencil"></i>
                  </button>
                  <button class="btn btn-sm btn-danger delete-btn"
                    data-course-id="${c.id}"
                    data-course-name="${escHtml(c.title)}">
                    <i class="bi bi-trash"></i>
                  </button>
                </td>
              </tr>`;
            $('#empty-row').remove();
            $('#courses-tbody').append(newRow);

            const cnt = parseInt($('#course-row-count').text()) + 1;
            $('#course-row-count').text(cnt);

            $('#new-code,#new-title,#new-credits,#new-capacity,#new-instructor,#new-description').val('');
            $('#new-dept').val('');

          } else {
            errDiv.text(res.message).removeClass('d-none');
          }
        },
        error: function () {
          btn.prop('disabled', false).html('<i class="bi bi-plus-circle me-1"></i> Add Course');
          errDiv.text('Server error. Please try again.').removeClass('d-none');
        }
      });
    });

    $(document).on('click', '.delete-btn', function () {
      pendingDeleteId = $(this).data('course-id');
      $('#delete-course-name').text($(this).data('course-name'));
      deleteModalInst = new bootstrap.Modal(document.getElementById('deleteModal'));
      deleteModalInst.show();
    });

    $('#confirm-delete-btn').on('click', function () {
      if (!pendingDeleteId) return;
      const btn = $(this);
      btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Deleting…');

      $.ajax({
        url:      '/unireg/api/delete_course.php',
        method:   'POST',
        dataType: 'json',
        data:     { course_id: pendingDeleteId },
        success: function (res) {
          deleteModalInst.hide();
          btn.prop('disabled', false).html('<i class="bi bi-trash me-1"></i> Delete');

          if (res.success) {
            $('#course-row-' + pendingDeleteId).fadeOut(300, function () {
              $(this).remove();
              const cnt = parseInt($('#course-row-count').text()) - 1;
              $('#course-row-count').text(cnt);
            });
            showAlert(res.message, 'success');
          } else {
            showAlert(res.message, 'danger');
          }
          pendingDeleteId = null;
        },
        error: function () {
          deleteModalInst.hide();
          btn.prop('disabled', false).html('<i class="bi bi-trash me-1"></i> Delete');
          showAlert('Server error. Please try again.', 'danger');
        }
      });
    });

    
    window.openEditModal = function (course) {
      document.getElementById('edit-id').value          = course.id;
      document.getElementById('edit-code').value        = course.course_code;
      document.getElementById('edit-title').value       = course.title;
      document.getElementById('edit-dept').value        = course.department;
      document.getElementById('edit-credits').value     = course.credits;
      document.getElementById('edit-capacity').value    = course.capacity;
      document.getElementById('edit-instructor').value  = course.instructor;
      document.getElementById('edit-description').value = course.description || '';
      new bootstrap.Modal(document.getElementById('editCourseModal')).show();
    };

 
    function escHtml(str) {
      return $('<span>').text(str).html();
    }

 
    function showAlert(message, type) {
      const alert = $('#ajax-alert');
      alert.removeClass('d-none alert-success alert-danger alert-warning')
           .addClass('alert-' + type);
      $('#ajax-alert-msg').text(message);
      alert.removeClass('d-none');
      setTimeout(() => alert.addClass('d-none'), 4000);
    }

  });
  </script>
</body>
</html>
