<?php require_once __DIR__ . '/config.php';
require_login('doctor');
$message=''; $error=''; cp_handle_profile_photo($conn,$message,$error);
$mePhoto=cp_current_profile_image($conn);
$doctorId = (int)($_SESSION['doctor_id'] ?? 0);
$doctor = cp_one(cp_query($conn, "SELECT * FROM doctors WHERE id = ?", 'i', [$doctorId]));
$today = cp_all(cp_query($conn,
  "SELECT a.*, u.name AS patient_name, s.slot_time FROM appointments a
   JOIN users u ON u.id=a.patient_id JOIN slots s ON s.id=a.slot_id
   WHERE a.doctor_id = ? AND s.slot_date = CURDATE() AND a.status IN ('Pending','Confirmed','Completed')
   ORDER BY s.slot_time", 'i', [$doctorId]));
$upcoming = cp_one(cp_query($conn,
  "SELECT COUNT(*) AS c FROM appointments a JOIN slots s ON s.id=a.slot_id
   WHERE a.doctor_id = ? AND s.slot_date >= CURDATE() AND a.status IN ('Pending','Confirmed')", 'i', [$doctorId]));
$upcomingList = cp_all(cp_query($conn,
  "SELECT a.*, u.name AS patient_name, s.slot_date, s.slot_time FROM appointments a
   JOIN users u ON u.id=a.patient_id JOIN slots s ON s.id=a.slot_id
   WHERE a.doctor_id = ? AND s.slot_date >= CURDATE() AND a.status IN ('Pending','Confirmed')
   ORDER BY s.slot_date, s.slot_time LIMIT 20", 'i', [$doctorId]));
$completed = cp_one(cp_query($conn,
  "SELECT COUNT(*) AS c FROM appointments WHERE doctor_id = ? AND status='Completed'", 'i', [$doctorId]));
$view = $_GET['view'] ?? 'dashboard';
if (!in_array($view, ['dashboard','schedule','appointments','profile'], true)) $view = 'dashboard';
$pageTitle = ['dashboard'=>'Doctor Dashboard','schedule'=>'My Schedule','appointments'=>'Appointments','profile'=>'My Profile'][$view] . ' — CarePlus';
$dashName = $_SESSION['name']; $dashSub = 'Doctor';
$dashPhotoUrl = cp_profile_url($mePhoto); $dashPhoto = $dashPhotoUrl ? '' : ($doctor['photo'] ?? 'ahmed.jpg');
$dashHome = 'doctor-dashboard';
$dashLinks = [['doctor-dashboard?view=dashboard','Dashboard','bi-grid-fill',$view==='dashboard'],['doctor-dashboard?view=schedule','My Schedule','bi-calendar3',$view==='schedule'],['doctor-dashboard?view=appointments','Appointments','bi-clipboard2-check-fill',$view==='appointments'],['doctor-dashboard?view=profile','Profile','bi-person-fill',$view==='profile']];
include __DIR__ . '/includes/dash-head.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
  <div><h1 class="dash-title"><?= e(['dashboard'=>'Doctor Dashboard','schedule'=>'My Schedule','appointments'=>'Appointments','profile'=>'My Profile'][$view]) ?></h1><p class="dash-sub">Your schedule and appointments<?= $doctor ? ' &middot; ' . e($doctor['specialty']) : '' ?>.</p></div>
  <span class="date-chip"><i class="bi bi-calendar3"></i><?= date('D, M j, Y') ?></span>
</div>
<?php if ($message): ?><div class="alert alert-success rounded-4"><?= e($message) ?></div><?php endif; ?><?php if ($error): ?><div class="alert alert-danger rounded-4"><?= e($error) ?></div><?php endif; ?>
<?php if ($view==='dashboard'): ?>
<div class="row g-3 g-xl-4 mb-4">
  <div class="col-6 col-md-4"><div class="stat-card"><span class="stat-icon"><i class="bi bi-calendar-check-fill"></i></span><div><div class="lbl">Today's Appointments</div><div class="num"><?= count($today) ?></div></div></div></div>
  <div class="col-6 col-md-4"><div class="stat-card"><span class="stat-icon warn"><i class="bi bi-hourglass-split"></i></span><div><div class="lbl">Upcoming</div><div class="num"><?= (int)($upcoming['c'] ?? 0) ?></div></div></div></div>
  <div class="col-6 col-md-4"><div class="stat-card"><span class="stat-icon ok"><i class="bi bi-check-lg"></i></span><div><div class="lbl">Completed</div><div class="num"><?= (int)($completed['c'] ?? 0) ?></div></div></div></div>
</div>
<?php endif; ?>
<?php if (in_array($view, ['dashboard','schedule'], true)): ?>
<div class="row g-3 g-xl-4">
  <div class="<?= $view==='schedule' ? 'col-12' : 'col-lg-8' ?>"><div class="panel">
    <div class="panel-head"><div><h2>Today's Schedule</h2><p>Patients booked for today.</p></div></div>
    <?php if (!$today): ?><p class="text-secondary mb-0">No appointments today. Have a great day!</p><?php endif; ?>
    <?php foreach ($today as $a): ?>
      <div class="sched-row">
        <span class="sched-time"><?= date('h:i A', strtotime($a['slot_time'])) ?></span>
        <span class="flex-grow-1"><?= e($a['patient_name']) ?><?php if ($a['reason']): ?> <small class="text-secondary">— <?= e($a['reason']) ?></small><?php endif; ?></span>
        <?= status_badge($a['status']) ?>
      </div>
    <?php endforeach; ?>
  </div></div>
  <?php if ($view==='dashboard'): ?><div class="col-lg-4"><div class="panel text-center d-flex flex-column justify-content-center">
    <div class="stat-icon mx-auto mb-3" style="width:84px;height:84px;font-size:2.4rem"><i class="bi bi-calendar2-heart"></i></div>
    <h5 class="fw-bold">Have a great day!</h5>
    <p class="text-secondary mb-0">You're all set for today's appointments.</p>
  </div></div><?php endif; ?>
</div>
<?php endif; ?>
<?php if ($view==='appointments'): ?>
<div class="panel">
  <div class="panel-head"><div><h2>Upcoming Appointments</h2><p>Your next booked patients.</p></div></div>
  <?php if (!$upcomingList): ?><p class="text-secondary mb-0">No upcoming appointments.</p><?php endif; ?>
  <?php foreach ($upcomingList as $a): ?>
    <div class="sched-row"><span class="sched-time"><?= date('M j', strtotime($a['slot_date'])) ?> · <?= date('h:i A', strtotime($a['slot_time'])) ?></span>
    <span class="flex-grow-1"><?= e($a['patient_name']) ?><?php if ($a['reason']): ?> <small class="text-secondary">— <?= e($a['reason']) ?></small><?php endif; ?></span><?= status_badge($a['status']) ?></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($view==='profile'): ?>
<div class="panel">
  <div class="panel-head"><div><h2>My Profile</h2><p>Your doctor information shown to patients.</p></div>
  <a class="btn btn-outline-primary" href="doctor?id=<?= $doctorId ?>">View Public Profile</a></div>
  <?= cp_profile_upload_html($_SESSION['name'], $mePhoto, 'doctor-dashboard?view=profile') ?><hr class="my-4">
  <?php if ($doctor): ?><div class="row g-3">
    <div class="col-md-6"><strong>Name:</strong> <?= e($doctor['name']) ?><br><strong>Specialty:</strong> <?= e(specialty_label($doctor['specialty'])) ?><br><strong>Qualification:</strong> <?= e($doctor['qualification']) ?></div>
    <div class="col-md-6"><strong>Experience:</strong> <?= e($doctor['experience']) ?><br><strong>Clinic:</strong> <?= e($doctor['clinic']) ?>, <?= e($doctor['city']) ?><br><strong>Hours:</strong> <?= e($doctor['hours']) ?><br><strong>Fee:</strong> Rs <?= number_format((int)$doctor['fee']) ?></div>
    <?php if ($doctor['bio']): ?><div class="col-12 text-secondary"><?= e($doctor['bio']) ?></div><?php endif; ?>
  </div><?php else: ?><p class="text-secondary mb-0">Profile not linked yet. Please contact admin.</p><?php endif; ?>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/dash-foot.php'; ?>
