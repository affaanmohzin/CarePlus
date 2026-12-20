<?php require_once __DIR__ . '/config.php';
require_login('patient');
$message = ''; $error = '';
cp_handle_profile_photo($conn, $message, $error);
$hasPhone = (bool)cp_one(cp_query($conn, "SELECT COUNT(*) c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='phone'"))['c'];
if (!$hasPhone) { mysqli_query($conn, "ALTER TABLE users ADD COLUMN phone VARCHAR(30) NOT NULL DEFAULT ''"); $hasPhone = true; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check() && ($_POST['action'] ?? '') === 'update_profile') {
    $name = trim($_POST['name'] ?? ''); $phone = trim($_POST['phone'] ?? '');
    if (strlen($name) < 2) { $message = 'Please enter your full name.'; }
    elseif ($phone !== '' && !preg_match('/^[0-9+\- ]{7,20}$/', $phone)) { $message = 'Please enter a valid phone number.'; }
    else { cp_query($conn, "UPDATE users SET name = ?, phone = ? WHERE id = ?", 'ssi', [$name, $phone, (int)$_SESSION['user_id']]); $_SESSION['name'] = $name; $message = 'Profile updated successfully.'; }
}
if (isset($_GET['booked'])) { $message = 'Appointment booked successfully. It is Pending until the clinic confirms it.'; }
if (isset($_GET['welcome'])) { $message = 'Welcome to CarePlus! Your account is ready — book your first appointment.'; }
elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check() && ($_POST['action'] ?? '') === 'change_password') {
    $cur = $_POST['current_password'] ?? ''; $new = $_POST['new_password'] ?? '';
    $me = cp_one(cp_query($conn, "SELECT password FROM users WHERE id = ?", 'i', [(int)$_SESSION['user_id']]));
    if (!$me || !password_verify($cur, $me['password'])) { $message = 'Current password is incorrect.'; }
    elseif (strlen($new) < 6) { $message = 'New password must be at least 6 characters.'; }
    else { cp_query($conn, "UPDATE users SET password = ? WHERE id = ?", 'si', [password_hash($new, PASSWORD_DEFAULT), (int)$_SESSION['user_id']]); $message = 'Password changed successfully.'; }
}
elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $apptId = (int)($_POST['appointment_id'] ?? 0);
    $appt = cp_one(cp_query($conn, "SELECT * FROM appointments WHERE id = ? AND patient_id = ? AND status IN ('Pending','Confirmed')",
        'ii', [$apptId, (int)$_SESSION['user_id']]));
    if ($appt) {
        cp_query($conn, "UPDATE appointments SET status='Cancelled' WHERE id = ?", 'i', [$apptId]);
        cp_query($conn, "UPDATE slots SET is_booked = 0 WHERE id = ?", 'i', [(int)$appt['slot_id']]);
        $message = 'Appointment cancelled. The slot is now available for other patients.';
    }
}
$appointments = cp_all(cp_query($conn,
    "SELECT a.*, d.name AS doctor_name, d.specialty, d.clinic, d.photo, s.slot_date, s.slot_time
     FROM appointments a JOIN doctors d ON d.id=a.doctor_id JOIN slots s ON s.id=a.slot_id
     WHERE a.patient_id = ? ORDER BY s.slot_date DESC, s.slot_time DESC", 'i', [(int)$_SESSION['user_id']]));
$me = cp_one(cp_query($conn, "SELECT name,email,phone,profile_image,created_at FROM users WHERE id = ?", 'i', [(int)$_SESSION['user_id']]));
$specialty = trim($_GET['specialty'] ?? ''); $q = trim($_GET['q'] ?? '');
$specialties = cp_all(cp_query($conn, "SELECT DISTINCT specialty FROM doctors WHERE status='Active' ORDER BY specialty"));
$bsql = "SELECT * FROM doctors WHERE status='Active'"; $btypes=''; $bparams=[];
if ($specialty !== '') { $bsql .= " AND specialty = ?"; $btypes .= 's'; $bparams[] = $specialty; }
if ($q !== '') { $bsql .= " AND (name LIKE ? OR specialty LIKE ? OR clinic LIKE ?)"; $btypes .= 'sss'; $like="%$q%"; array_push($bparams,$like,$like,$like); }
$bsql .= " ORDER BY rating DESC, reviews DESC";
$bookDoctors = cp_all(cp_query($conn, $bsql, $btypes, $bparams));
$view = $_GET['view'] ?? 'appointments';
if (!in_array($view, ['appointments','book','profile','password'], true)) $view = 'appointments';
$pageTitle = ['appointments'=>'My Appointments','book'=>'Book Appointment','profile'=>'My Profile','password'=>'Change Password'][$view] . ' — CarePlus';
$dashName = $_SESSION['name']; $dashSub = 'Patient';
$dashPhotoUrl = cp_profile_url($me['profile_image'] ?? ''); $dashPhoto = $dashPhotoUrl ? '' : 'khadija.jpg';
$dashHome = 'my-appointments';
$dashLinks = [['my-appointments?view=appointments','My Appointments','bi-clipboard2-check-fill',$view==='appointments'],['my-appointments?view=book','Book Appointment','bi-plus-circle-fill',$view==='book'],['my-appointments?view=profile','Profile','bi-person-fill',$view==='profile'],['my-appointments?view=password','Change Password','bi-key-fill',$view==='password']];
include __DIR__ . '/includes/dash-head.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
  <div><h1 class="dash-title"><?= e(['appointments'=>'My Appointments','book'=>'Book Appointment','profile'=>'My Profile','password'=>'Change Password'][$view]) ?></h1><p class="dash-sub"><?= e(['appointments'=>'Manage your upcoming appointments.','book'=>'Choose a doctor and book your appointment.','profile'=>'Your account information.','password'=>'Update your account password.'][$view]) ?></p></div>
  <?php if ($view==='appointments'): ?><a class="btn btn-primary px-4 py-3" href="my-appointments?view=book"><i class="bi bi-plus-lg me-1"></i> Book New Appointment</a><?php else: ?><a class="btn btn-outline-primary px-4 py-3" href="my-appointments?view=appointments">&larr; Back to Appointments</a><?php endif; ?>
</div>
<?php if ($message): ?><div class="alert alert-success rounded-4"><?= e($message) ?></div><?php endif; ?><?php if (!empty($error)): ?><div class="alert alert-danger rounded-4"><?= e($error) ?></div><?php endif; ?>
<?php if ($view==='appointments'): ?>
<?php if (!$appointments): ?>
  <div class="panel text-center py-5"><div class="stat-icon mx-auto mb-3" style="width:84px;height:84px;font-size:2.4rem"><i class="bi bi-calendar2-plus"></i></div><h4 class="fw-bold">No appointments yet</h4>
  <p class="text-secondary">Book your first appointment with one of our doctors.</p>
  <div><a class="btn btn-primary px-4" href="my-appointments?view=book">Find a Doctor</a></div></div>
<?php endif; ?>
<div class="d-grid gap-3">
<?php foreach ($appointments as $a): ?>
  <div class="card-soft p-3 p-md-4 d-flex flex-wrap align-items-center gap-3">
    <?= doctor_photo(['name'=>$a['doctor_name'],'photo'=>$a['photo']],'appt-thumb') ?>
    <div class="flex-grow-1" style="min-width:200px">
      <div class="fw-bold fs-5" style="color:var(--navy)"><?= e($a['doctor_name']) ?></div>
      <div class="text-secondary"><?= e(specialty_label($a['specialty'])) ?> &middot; <?= e($a['clinic']) ?></div>
      <?php if ($a['reason']): ?><div class="small mt-1">Reason: <?= e($a['reason']) ?></div><?php endif; ?>
    </div>
    <div style="min-width:130px"><div><i class="bi bi-calendar3 text-primary"></i> <?= date('M j, Y', strtotime($a['slot_date'])) ?></div>
      <div><i class="bi bi-clock text-primary"></i> <?= date('h:i A', strtotime($a['slot_time'])) ?></div></div>
    <div><?= status_badge($a['status']) ?></div>
    <?php if (in_array($a['status'], ['Pending','Confirmed'])): ?>
      <form method="post" action="my-appointments?view=appointments" onsubmit="return confirm('Cancel this appointment?')">
        <?= csrf_field() ?><input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>">
        <button class="btn-reject" type="submit">Cancel</button>
      </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>

<?php endif; ?>
<?php if ($view==='book'): ?>
<form method="get" class="panel mb-4"><input type="hidden" name="view" value="book">
  <div class="row g-2 align-items-end">
    <div class="col-md-5"><label class="form-label">Search doctor</label><input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Doctor, specialty or clinic..."></div>
    <div class="col-md-4"><label class="form-label">Specialty</label><select class="form-select" name="specialty"><option value="">All Specialties</option>
      <?php foreach ($specialties as $sp): ?><option value="<?= e($sp['specialty']) ?>" <?= $specialty===$sp['specialty']?'selected':'' ?>><?= e($sp['specialty']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit">Search</button><a class="btn btn-outline-primary" href="my-appointments?view=book">Reset</a></div>
  </div>
</form>
<?php if (!$bookDoctors): ?><div class="panel text-center py-5"><h4 class="fw-bold">No doctors found</h4><p class="text-secondary">Try another specialty or search.</p><a class="btn btn-primary" href="my-appointments?view=book">Show All Doctors</a></div><?php endif; ?>
<div class="row g-3 g-lg-4">
<?php foreach ($bookDoctors as $d): ?>
  <div class="col-sm-6 col-xl-4"><div class="card-soft doc-card h-100">
    <?= doctor_photo($d) ?>
    <div class="doc-body">
      <h3 class="doc-name h6"><?= e($d['name']) ?></h3>
      <div class="doc-spec"><?= e(specialty_label($d['specialty'])) ?> &middot; <?= e($d['clinic']) ?></div>
      <div class="rating mt-1"><i class="bi bi-star-fill"></i><?= e($d['rating']) ?> <span class="rating-count">(<?= e($d['reviews']) ?> reviews)</span></div>
      <div class="doc-fee">Consultation: Rs <?= number_format((int)$d['fee']) ?></div>
      <a class="btn-profile mt-auto" href="doctor?id=<?= (int)$d['id'] ?>&from=patient">View &amp; Book <i class="bi bi-arrow-right"></i></a>
    </div>
  </div></div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($view==='profile'): ?>
<div class="panel">
  <div class="panel-head"><div><h2>My Profile</h2><p>Your account information.</p></div></div>
  <?= cp_profile_upload_html($me['name'] ?? $_SESSION['name'], $me['profile_image'] ?? '', 'my-appointments?view=profile') ?>
  <hr class="my-4">
  <form method="post" action="my-appointments?view=profile" class="row g-3" style="max-width:640px"><?= csrf_field() ?><input type="hidden" name="action" value="update_profile">
    <div class="col-md-6"><label class="form-label">Full Name</label><input class="form-control" name="name" value="<?= e($me['name'] ?? $_SESSION['name']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($me['phone'] ?? '') ?>" placeholder="03xx-xxxxxxx"></div>
    <div class="col-12"><label class="form-label">Email</label><input class="form-control" value="<?= e($me['email'] ?? '') ?>" disabled></div>
    <div class="col-12 d-flex flex-wrap gap-2"><button class="btn btn-primary" type="submit">Save Profile</button>
    <a class="btn btn-outline-primary" href="my-appointments?view=password">Change Password</a></div>
  </form>
</div>
<?php endif; ?>
<?php if ($view==='password'): ?>
<div class="panel">
  <div class="panel-head"><div><h2>Change Password</h2><p>Enter your current password and choose a new one.</p></div></div>
  <form method="post" action="my-appointments?view=password" class="row g-3" style="max-width:640px"><?= csrf_field() ?><input type="hidden" name="action" value="change_password">
    <div class="col-md-6"><label class="form-label">Current Password</label><input class="form-control" type="password" name="current_password" required></div>
    <div class="col-md-6"><label class="form-label">New Password</label><input class="form-control" type="password" name="new_password" minlength="6" required></div>
    <div class="col-12"><button class="btn btn-primary" type="submit">Change Password</button></div>
  </form>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/dash-foot.php'; ?>
