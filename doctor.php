<?php require_once __DIR__ . '/config.php';
$id = (int)($_GET['id'] ?? 0);
$doctor = cp_one(cp_query($conn, "SELECT * FROM doctors WHERE id = ? AND status='Active'", 'i', [$id]));
if (!$doctor) { header('Location: doctors'); exit; }
$message = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { $error = 'Invalid form token. Please try again.'; }
    elseif (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'patient') {
        $_SESSION['after_login'] = 'doctor?id=' . $id;
        header('Location: login'); exit;
    } else {
        $slotId = (int)($_POST['slot_id'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');
        mysqli_begin_transaction($conn);
        $slot = cp_one(cp_query($conn, "SELECT * FROM slots WHERE id = ? AND doctor_id = ? AND is_booked = 0 FOR UPDATE", 'ii', [$slotId, $id]));
        if (!$slot) {
            mysqli_rollback($conn);
            $error = 'Sorry, that slot is already booked. Please choose another time.';
        } else {
            $ok = cp_query($conn, "INSERT INTO appointments (patient_id, doctor_id, slot_id, reason) VALUES (?,?,?,?)",
                'iiis', [(int)$_SESSION['user_id'], $id, $slotId, $reason]);
            if ($ok) {
                cp_query($conn, "UPDATE slots SET is_booked = 1 WHERE id = ?", 'i', [$slotId]);
                mysqli_commit($conn);
                header('Location: my-appointments?view=appointments&booked=1'); exit;
            }
            mysqli_rollback($conn);
            $error = 'Sorry, that slot was just booked by someone else. Please choose another time.';
        }
    }
}
$date = $_GET['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $date = date('Y-m-d'); }
$dates = cp_all(cp_query($conn, "SELECT DISTINCT slot_date FROM slots WHERE doctor_id = ? AND slot_date >= CURDATE() ORDER BY slot_date LIMIT 14", 'i', [$id]));
$slots = cp_all(cp_query($conn, "SELECT * FROM slots WHERE doctor_id = ? AND slot_date = ? ORDER BY slot_time", 'is', [$id, $date]));
$dateList = array_column($dates, 'slot_date');
$pos = array_search($date, $dateList, true);
$prevDate = ($pos !== false && $pos > 0) ? $dateList[$pos-1] : null;
$nextDate = ($pos !== false && $pos < count($dateList)-1) ? $dateList[$pos+1] : null;
$bigPhoto = '';
if (!empty($doctor['photo'])) {
    $cand = preg_replace('/\.jpg$/i', '-big.jpg', $doctor['photo']);
    $bigPhoto = file_exists(__DIR__ . '/assets/img/' . $cand) ? $cand : $doctor['photo'];
}
$pageTitle = $doctor['name'] . ' — CarePlus';
include __DIR__ . '/includes/header.php';
?>
<section class="container py-4 py-lg-5">
  <div class="d-flex flex-wrap gap-2 mb-4">
    <?php if (($_GET['from'] ?? '') === 'patient'): ?>
    <a class="btn btn-outline-primary" href="my-appointments?view=book">&larr; Back to Book Appointment</a>
    <a class="btn btn-primary" href="my-appointments?view=appointments">&larr; Back to Dashboard</a>
    <?php else: ?>
    <a class="btn btn-outline-primary" href="doctors">&larr; Back to Doctors</a>
    <?php endif; ?>
    <?php if (!empty($_SESSION['user_id']) && ($_GET['from'] ?? '') !== 'patient'): $role=$_SESSION['role']??'patient'; $dest=['admin'=>'admin','doctor'=>'doctor-dashboard'][$role]??'my-appointments'; ?>
    <a class="btn btn-primary" href="<?= e($dest) ?>">&larr; Back to Dashboard</a><?php endif; ?>
  </div>

  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <div class="row g-4">
    <div class="col-lg-4 col-xl-3">
      <?php if ($bigPhoto !== '' && file_exists(__DIR__ . '/assets/img/' . $bigPhoto)): ?>
        <img class="profile-photo" src="assets/img/<?= e($bigPhoto) ?>" alt="<?= e($doctor['name']) ?>">
      <?php else: ?><div class="profile-photo d-grid" style="place-items:center"><?= avatar_html($doctor['name'], 140) ?></div><?php endif; ?>
      <div class="rating fs-5 mt-3 mb-3"><i class="bi bi-star-fill fs-4"></i><?= e($doctor['rating']) ?> <span class="rating-count">(<?= e($doctor['reviews']) ?> reviews)</span></div>
      <a class="btn btn-primary w-100 py-3 fs-5" href="#slots"><i class="bi bi-calendar-check me-2"></i>Book Appointment</a>
    </div>
    <div class="col-lg-8 col-xl-5">
      <h1 class="profile-name"><?= e($doctor['name']) ?></h1>
      <div class="profile-spec"><?= e(specialty_label($doctor['specialty'])) ?></div>
      <div class="info-line"><i class="bi bi-activity"></i><?= e($doctor['experience']) ?></div>
      <div class="info-line"><i class="bi bi-building"></i><?= e($doctor['clinic']) ?></div>
      <hr class="info-sep">
      <p class="mb-0 fs-6"><?= e($doctor['bio']) ?></p>
      <div class="info-title"><span class="ico"><i class="bi bi-star-fill"></i></span>Qualifications</div>
      <div class="info-item"><i class="bi bi-check-circle"></i><?= e($doctor['qualification']) ?></div>
      <div class="info-item"><i class="bi bi-check-circle"></i>Fellowship / Specialist Training</div>
      <div class="info-title"><span class="ico"><i class="bi bi-building"></i></span>Clinic Information</div>
      <div class="info-item"><i class="bi bi-geo-alt-fill"></i><?= e($doctor['clinic']) ?>, <?= e($doctor['city']) ?></div>
      <div class="info-item"><i class="bi bi-clock"></i><?= e($doctor['hours']) ?></div>
      <div class="info-item"><i class="bi bi-cash-coin"></i>Consultation fee: <strong>Rs <?= number_format((int)$doctor['fee']) ?></strong></div>
    </div>
    <div class="col-xl-4" id="slots">
      <div class="card-soft slots-card">
        <div class="slots-title"><i class="bi bi-calendar3"></i>Available Time Slots</div>
        <div class="month-bar">
          <?php if ($prevDate): ?><a href="doctor?id=<?= $id ?>&date=<?= e($prevDate) ?><?= ($_GET['from'] ?? '')==='patient' ? '&from=patient' : '' ?>#slots" class="icon-btn" aria-label="Previous date"><i class="bi bi-chevron-left"></i></a><?php else: ?><span class="icon-btn" style="opacity:.25"><i class="bi bi-chevron-left"></i></span><?php endif; ?>
          <span><?= date('F Y', strtotime($date)) ?></span>
          <?php if ($nextDate): ?><a href="doctor?id=<?= $id ?>&date=<?= e($nextDate) ?><?= ($_GET['from'] ?? '')==='patient' ? '&from=patient' : '' ?>#slots" class="icon-btn" aria-label="Next date"><i class="bi bi-chevron-right"></i></a><?php else: ?><span class="icon-btn" style="opacity:.25"><i class="bi bi-chevron-right"></i></span><?php endif; ?>
        </div>
        <div class="date-strip">
          <?php foreach ($dates as $d): $ds = $d['slot_date']; ?>
            <a class="date-pill <?= $ds === $date ? 'active' : '' ?>" href="doctor?id=<?= $id ?>&date=<?= e($ds) ?><?= ($_GET['from'] ?? '')==='patient' ? '&from=patient' : '' ?>#slots">
              <small><?= date('D', strtotime($ds)) ?></small><span class="d"><?= date('j', strtotime($ds)) ?></span></a>
          <?php endforeach; ?>
        </div>
        <form method="post" action="doctor?id=<?= $id ?>&date=<?= e($date) ?>">
          <?= csrf_field() ?>
          <div class="row g-2">
            <?php foreach ($slots as $s): ?>
              <div class="col-4">
                <button class="slot-btn" type="submit" name="slot_id" value="<?= (int)$s['id'] ?>" <?= $s['is_booked'] ? 'disabled' : '' ?>>
                  <?= date('h:i A', strtotime($s['slot_time'])) ?><?= $s['is_booked'] ? '<small>Booked</small>' : '' ?>
                </button>
              </div>
            <?php endforeach; ?>
            <?php if (!$slots): ?><p class="text-secondary mb-0">No slots on this date. Please choose another date.</p><?php endif; ?>
          </div>
          <label class="form-label mt-4" for="reason">Reason for visit (optional)</label>
          <input class="form-control" id="reason" name="reason" maxlength="255" placeholder="e.g. Chest pain checkup">
          <div class="slot-note"><i class="bi bi-info-circle-fill"></i><span>Selected slot will be reserved for you. Status stays <strong>Pending</strong> until the clinic confirms it.</span></div>
          <?php if (empty($_SESSION['user_id'])): ?><a class="btn btn-primary w-100 mt-3 py-3" href="login">Login to Book Appointment</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
