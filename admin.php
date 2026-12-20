<?php require_once __DIR__ . '/config.php';
require_login('admin');
// Contact Messages (v7): create/migrate the table so this page works
// even before anyone has submitted the Contact form.
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NOT NULL DEFAULT '', subject VARCHAR(150) NOT NULL DEFAULT '', message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
$cpMsgCols = cp_all(cp_query($conn, "SHOW COLUMNS FROM contact_messages LIKE 'is_read'"));
if (!$cpMsgCols) {
    mysqli_query($conn, "ALTER TABLE contact_messages ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER message");
}
$message = ''; $error = '';
cp_handle_profile_photo($conn, $message, $error);
$mePhoto = cp_current_profile_image($conn);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !in_array($_POST['action'] ?? '', ['upload_photo','remove_photo'], true)) {
    if (!csrf_check()) { $error = 'Invalid form token. Please try again.'; }
    else {
        $action = $_POST['action'] ?? '';
        if ($action === 'add_doctor' || $action === 'edit_doctor') {
            $name = trim($_POST['name'] ?? ''); $specialty = trim($_POST['specialty'] ?? '');
            $qualification = trim($_POST['qualification'] ?? ''); $experience = trim($_POST['experience'] ?? '');
            $fee = max(0, (int)($_POST['fee'] ?? 0)); $bio = trim($_POST['bio'] ?? '');
            if ($name === '' || $specialty === '') { $error = 'Doctor name and specialty are required.'; }
            elseif ($action === 'add_doctor') {
                cp_query($conn, "INSERT INTO doctors (name,specialty,qualification,experience,fee,bio) VALUES (?,?,?,?,?,?)",
                    'ssssis', [$name,$specialty,$qualification,$experience,$fee,$bio]);
                $message = 'Doctor added successfully.';
            } else {
                cp_query($conn, "UPDATE doctors SET name=?,specialty=?,qualification=?,experience=?,fee=?,bio=? WHERE id=?",
                    'ssssisi', [$name,$specialty,$qualification,$experience,$fee,$bio,(int)$_POST['doctor_id']]);
                $message = 'Doctor updated successfully.';
            }
        } elseif ($action === 'delete_doctor') {
            cp_query($conn, "DELETE FROM doctors WHERE id = ?", 'i', [(int)$_POST['doctor_id']]);
            $message = 'Doctor deleted.';
        } elseif ($action === 'add_slot') {
            $doctorId = (int)($_POST['doctor_id'] ?? 0); $date = $_POST['slot_date'] ?? ''; $time = $_POST['slot_time'] ?? '';
            if ($doctorId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}/', $time)) {
                $error = 'Please choose a doctor, date and time for the slot.';
            } else {
                $ok = cp_query($conn, "INSERT IGNORE INTO slots (doctor_id,slot_date,slot_time) VALUES (?,?,?)", 'iss', [$doctorId,$date,$time]);
                $message = mysqli_affected_rows($conn) > 0 ? 'Slot added successfully.' : 'That slot already exists.';
            }
        } elseif ($action === 'delete_slot') {
            cp_query($conn, "DELETE FROM slots WHERE id = ? AND is_booked = 0", 'i', [(int)$_POST['slot_id']]);
            $message = 'Slot deleted (booked slots cannot be deleted).';
        } elseif ($action === 'confirm' || $action === 'reject') {
            $apptId = (int)($_POST['appointment_id'] ?? 0);
            if ($action === 'confirm') {
                cp_query($conn, "UPDATE appointments SET status='Confirmed' WHERE id = ? AND status='Pending'", 'i', [$apptId]);
                $message = 'Appointment confirmed.';
            } else {
                $appt = cp_one(cp_query($conn, "SELECT slot_id FROM appointments WHERE id = ?", 'i', [$apptId]));
                cp_query($conn, "UPDATE appointments SET status='Rejected' WHERE id = ? AND status='Pending'", 'i', [$apptId]);
                if ($appt) { cp_query($conn, "UPDATE slots SET is_booked = 0 WHERE id = ?", 'i', [(int)$appt['slot_id']]); }
                $message = 'Appointment rejected and slot freed.';
            }
        } elseif ($action === 'mark_message_read') {
            cp_query($conn, "UPDATE contact_messages SET is_read = 1 WHERE id = ?", 'i', [(int)($_POST['message_id'] ?? 0)]);
            $message = 'Message marked as read.';
        } elseif ($action === 'delete_message') {
            cp_query($conn, "DELETE FROM contact_messages WHERE id = ?", 'i', [(int)($_POST['message_id'] ?? 0)]);
            $message = 'Message deleted.';
        }
    }
}
$stats = [
  'doctors' => (int)(cp_one(cp_query($conn, "SELECT COUNT(*) c FROM doctors"))['c'] ?? 0),
  'total' => (int)(cp_one(cp_query($conn, "SELECT COUNT(*) c FROM appointments"))['c'] ?? 0),
  'confirmed' => (int)(cp_one(cp_query($conn, "SELECT COUNT(*) c FROM appointments WHERE status='Confirmed'"))['c'] ?? 0),
  'pending' => (int)(cp_one(cp_query($conn, "SELECT COUNT(*) c FROM appointments WHERE status='Pending'"))['c'] ?? 0),
];
$doctors = cp_all(cp_query($conn, "SELECT * FROM doctors ORDER BY name"));
$slots = cp_all(cp_query($conn, "SELECT s.*, d.name AS doctor_name FROM slots s JOIN doctors d ON d.id=s.doctor_id WHERE s.slot_date >= CURDATE() ORDER BY s.slot_date, s.slot_time LIMIT 30"));
$requests = cp_all(cp_query($conn,
  "SELECT a.*, u.name AS patient_name, u.profile_image AS patient_image, d.name AS doctor_name, s.slot_date, s.slot_time
   FROM appointments a JOIN users u ON u.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id JOIN slots s ON s.id=a.slot_id
   ORDER BY FIELD(a.status,'Pending','Confirmed','Completed','Cancelled','Rejected'), s.slot_date, s.slot_time LIMIT 30"));
$contactMessages = cp_all(cp_query($conn,
  "SELECT id, name, email, phone, subject, message, is_read, created_at
   FROM contact_messages ORDER BY created_at DESC, id DESC LIMIT 100"));
$unreadMessages = (int)(cp_one(cp_query($conn, "SELECT COUNT(*) c FROM contact_messages WHERE is_read = 0"))['c'] ?? 0);
$editDoctor = isset($_GET['edit']) ? cp_one(cp_query($conn, "SELECT * FROM doctors WHERE id = ?", 'i', [(int)$_GET['edit']])) : null;
$view = $_GET['view'] ?? (isset($_GET['edit']) ? 'doctors' : 'dashboard');
if (!in_array($view, ['dashboard','doctors','slots','appointments','messages','reports','settings'], true)) $view = 'dashboard';
$statusCounts = cp_all(cp_query($conn, "SELECT status, COUNT(*) c FROM appointments GROUP BY status ORDER BY c DESC"));
$specialtyCounts = cp_all(cp_query($conn, "SELECT specialty, COUNT(*) c FROM doctors GROUP BY specialty ORDER BY c DESC, specialty"));
$viewTitles = ['dashboard'=>'Admin Dashboard','doctors'=>'Manage Doctors','slots'=>'Manage Slots','appointments'=>'Appointments','messages'=>'Contact Messages','reports'=>'Reports','settings'=>'Settings'];
$pageTitle = $viewTitles[$view] . ' — CarePlus';
$dashName = $_SESSION['name'] ?? 'Admin'; $dashSub = 'Clinic Admin'; $dashPhotoUrl = cp_profile_url($mePhoto); $dashPhoto = $dashPhotoUrl ? '' : 'admin.jpg';
$dashHome = 'admin';
$dashLinks = [['admin?view=dashboard','Dashboard','bi-grid-fill',$view==='dashboard'],['admin?view=doctors','Manage Doctors','bi-person-plus-fill',$view==='doctors'],['admin?view=slots','Manage Slots','bi-calendar3',$view==='slots'],['admin?view=appointments','Appointments','bi-clipboard2-check-fill',$view==='appointments'],['admin?view=messages','Contact Messages' . ($unreadMessages > 0 ? ' (' . $unreadMessages . ')' : ''),'bi-envelope-fill',$view==='messages'],['admin?view=reports','Reports','bi-bar-chart-fill',$view==='reports'],['admin?view=settings','Settings','bi-gear-fill',$view==='settings']];
include __DIR__ . '/includes/dash-head.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4" id="overview">
  <div><h1 class="dash-title"><?= e($viewTitles[$view]) ?></h1><p class="dash-sub">Overview of your clinic operations.</p></div>
  <span class="date-chip"><i class="bi bi-calendar3"></i><?= date('F Y') ?></span>
</div>
<?php if ($message): ?><div class="alert alert-success rounded-4"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger rounded-4"><?= e($error) ?></div><?php endif; ?>

<?php if (in_array($view, ['dashboard','reports'], true)): ?>
<div class="row g-3 g-xl-4 mb-4">
  <div class="col-6 col-lg-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-person-fill"></i></span><div><div class="lbl">Total Doctors</div><div class="num"><?= $stats['doctors'] ?></div></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card"><span class="stat-icon"><i class="bi bi-calendar3"></i></span><div><div class="lbl">Total Appointments</div><div class="num"><?= $stats['total'] ?></div></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card"><span class="stat-icon ok"><i class="bi bi-check-lg"></i></span><div><div class="lbl">Confirmed</div><div class="num"><?= $stats['confirmed'] ?></div></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card"><span class="stat-icon warn"><i class="bi bi-hourglass-split"></i></span><div><div class="lbl">Pending</div><div class="num"><?= $stats['pending'] ?></div></div></div></div>
</div>
<?php endif; ?>
<?php if ($view==='reports'): ?>
<div class="row g-3 g-xl-4 mb-4">
  <div class="col-md-6"><div class="panel"><div class="panel-head"><div><h2>Appointments by Status</h2><p>Current booking summary.</p></div></div>
  <?php if (!$statusCounts): ?><p class="text-secondary mb-0">No appointments yet.</p><?php endif; ?>
  <?php foreach ($statusCounts as $r): ?><div class="sched-row"><span class="flex-grow-1"><?= e($r['status']) ?></span><strong><?= (int)$r['c'] ?></strong></div><?php endforeach; ?>
  </div></div>
  <div class="col-md-6"><div class="panel"><div class="panel-head"><div><h2>Doctors by Specialty</h2><p>Clinic team summary.</p></div></div>
  <?php foreach ($specialtyCounts as $r): ?><div class="sched-row"><span class="flex-grow-1"><?= e($r['specialty']) ?></span><strong><?= (int)$r['c'] ?></strong></div><?php endforeach; ?>
  </div></div>
</div>
<?php endif; ?>
<?php if (in_array($view, ['dashboard','doctors','appointments'], true)): ?>
<div class="row g-3 g-xl-4 mb-4">
  <?php if (in_array($view, ['dashboard','doctors'], true)): ?>
  <div class="<?= $view==='doctors' ? 'col-12' : 'col-xl-6' ?>"><div class="panel">
    <div class="panel-head"><div><h2>Manage Doctors</h2><p>View or manage your clinic's doctors.</p></div><a href="admin?view=doctors#doctor-form" class="link-arrow">Add New <i class="bi bi-plus-lg"></i></a></div>
    <div class="table-wrap"><table class="cp-table">
      <thead><tr><th>Name</th><th>Specialty</th><th>Status</th><th>Action</th></tr></thead><tbody>
      <?php foreach ($doctors as $d): ?><tr>
        <td><div class="who"><?= doctor_photo($d,'appt-thumb-sm') ?><?= e($d['name']) ?></div></td>
        <td><?= e($d['specialty']) ?></td>
        <td><span class="pill <?= $d['status']==='Active' ? 'ok' : 'off' ?>"><?= e($d['status']) ?></span></td>
        <td class="text-nowrap">
          <a class="icon-btn" href="admin?view=doctors&edit=<?= (int)$d['id'] ?>#doctor-form" aria-label="Edit <?= e($d['name']) ?>"><i class="bi bi-pencil-fill"></i></a>
          <form method="post" action="admin?view=doctors" class="d-inline" onsubmit="return confirm('Delete this doctor?')"><?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_doctor"><input type="hidden" name="doctor_id" value="<?= (int)$d['id'] ?>">
            <button class="icon-btn danger" type="submit" aria-label="Delete <?= e($d['name']) ?>"><i class="bi bi-trash3-fill"></i></button></form>
        </td>
      </tr><?php endforeach; ?>
      </tbody></table></div>
  </div></div>
  <?php endif; ?>
  <?php if (in_array($view, ['dashboard','appointments'], true)): ?>
  <div class="<?= $view==='appointments' ? 'col-12' : 'col-xl-6' ?>"><div class="panel">
    <div class="panel-head"><div><h2>Appointment Requests</h2><p>Confirm or reject appointments.</p></div></div>
    <div class="table-wrap"><table class="cp-table">
      <thead><tr><th>Patient</th><th>Doctor</th><th>Date &amp; Time</th><th>Action</th></tr></thead><tbody>
      <?php foreach ($requests as $r): ?><tr>
        <td><span class="d-inline-flex align-items-center gap-2"><?= cp_user_avatar_html($r['patient_name'], $r['patient_image'] ?? '', 34) ?><?= e($r['patient_name']) ?></span></td><td><?= e($r['doctor_name']) ?></td>
        <td class="text-nowrap"><?= date('M j', strtotime($r['slot_date'])) ?>, <?= date('g:iA', strtotime($r['slot_time'])) ?></td>
        <td class="text-nowrap"><?php if ($r['status'] === 'Pending'): ?>
          <form method="post" action="admin?view=<?= e($view) ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="confirm">
            <input type="hidden" name="appointment_id" value="<?= (int)$r['id'] ?>"><button class="btn-confirm" type="submit">Confirm</button></form>
          <form method="post" action="admin?view=<?= e($view) ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="reject">
            <input type="hidden" name="appointment_id" value="<?= (int)$r['id'] ?>"><button class="btn-reject" type="submit">Reject</button></form>
        <?php else: ?><?= status_badge($r['status']) ?><?php endif; ?></td>
      </tr><?php endforeach; ?>
      <?php if (!$requests): ?><tr><td colspan="4" class="text-secondary text-center py-4">No appointments yet.</td></tr><?php endif; ?>
      </tbody></table></div>
  </div></div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($view==='settings'): ?><div class="panel mb-4"><div class="panel-head"><div><h2>My Profile Image</h2><p>Upload your admin profile photo.</p></div></div><?= cp_profile_upload_html($_SESSION['name'] ?? 'Admin', $mePhoto, 'admin?view=settings') ?></div><?php endif; ?>
<?php if (in_array($view, ['doctors','settings'], true)): include __DIR__ . '/includes/doctor-form.php'; endif; ?>

<?php if ($view==='slots'): ?>
<div class="panel mb-4">
  <div class="panel-head"><div><h2>Manage Slots</h2><p>Add or remove open time slots for a doctor.</p></div></div>
  <form method="post" action="admin?view=slots" class="row g-2 mb-4">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_slot">
    <div class="col-lg-5"><select class="form-select" name="doctor_id" required>
      <option value="">Choose doctor</option>
      <?php foreach ($doctors as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?> — <?= e($d['specialty']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-6 col-lg-2"><input class="form-control" type="date" name="slot_date" required min="<?= date('Y-m-d') ?>"></div>
    <div class="col-6 col-lg-2"><input class="form-control" type="time" name="slot_time" required></div>
    <div class="col-lg-3"><button class="btn btn-primary w-100 py-2" type="submit">Add Slot</button></div>
  </form>
  <div class="table-wrap" ><table class="cp-table">
    <thead><tr><th>Doctor</th><th>Date</th><th>Time</th><th></th></tr></thead><tbody>
    <?php foreach ($slots as $s): ?><tr><td><?= e($s['doctor_name']) ?></td><td><?= date('M j', strtotime($s['slot_date'])) ?></td>
      <td><?= date('h:i A', strtotime($s['slot_time'])) ?><?= $s['is_booked'] ? ' <span class="pill off ms-2" style="padding:.15rem .7rem;font-size:.8rem">Booked</span>' : '' ?></td>
      <td class="text-end"><?php if (!$s['is_booked']): ?><form method="post" action="admin?view=slots" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete_slot">
        <input type="hidden" name="slot_id" value="<?= (int)$s['id'] ?>"><button class="icon-btn danger" type="submit" aria-label="Delete slot"><i class="bi bi-trash3-fill"></i></button></form><?php endif; ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>

<?php endif; ?>
<?php if ($view==='messages'): ?>
<div class="panel">
  <div class="panel-head"><div><h2>Contact Messages<?php if ($unreadMessages > 0): ?> <span class="msg-badge"><?= $unreadMessages ?> new</span><?php endif; ?></h2>
    <p>Messages sent from the Contact page, newest first.</p></div></div>
  <div class="table-wrap"><table class="cp-table msg-table">
    <thead><tr><th>From</th><th>Subject &amp; Message</th><th>Date</th><th>Status</th><th>Action</th></tr></thead><tbody>
    <?php foreach ($contactMessages as $m): $isRead = !empty($m['is_read']); ?>
    <tr class="<?= $isRead ? '' : 'msg-unread' ?>">
      <td>
        <div class="msg-name"><?= e($m['name']) ?></div>
        <a class="msg-contact" href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>
        <?php if (($m['phone'] ?? '') !== ''): ?><div class="msg-contact"><?= e($m['phone']) ?></div><?php endif; ?>
      </td>
      <td>
        <?php if (($m['subject'] ?? '') !== ''): ?><div class="msg-subject"><?= e($m['subject']) ?></div><?php endif; ?>
        <div class="msg-body"><?= nl2br(e($m['message'])) ?></div>
      </td>
      <td class="text-nowrap"><?= date('M j, Y', strtotime($m['created_at'])) ?><br><span class="msg-contact"><?= date('g:i A', strtotime($m['created_at'])) ?></span></td>
      <td><span class="pill <?= $isRead ? 'off' : 'ok' ?>"><?= $isRead ? 'Read' : 'New' ?></span></td>
      <td class="text-nowrap">
        <?php if (!$isRead): ?>
        <form method="post" action="admin?view=messages" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="mark_message_read">
          <input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>"><button class="btn-confirm" type="submit"><i class="bi bi-check-lg"></i> Mark Read</button></form>
        <?php endif; ?>
        <form method="post" action="admin?view=messages" class="d-inline" onsubmit="return confirm('Delete this message?')"><?= csrf_field() ?>
          <input type="hidden" name="action" value="delete_message"><input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>">
          <button class="icon-btn danger" type="submit" aria-label="Delete message from <?= e($m['name']) ?>"><i class="bi bi-trash3-fill"></i></button></form>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$contactMessages): ?><tr><td colspan="5" class="text-secondary text-center py-4"><i class="bi bi-envelope-open d-block fs-3 mb-2"></i>No contact messages yet. Messages sent from the Contact page will appear here.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/dash-foot.php'; ?>
