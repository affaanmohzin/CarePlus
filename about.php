<?php $pageTitle = 'About Us — CarePlus'; include __DIR__ . '/includes/header.php';
$doctors = cp_all(cp_query($conn, "SELECT * FROM doctors WHERE status='Active' ORDER BY rating DESC, reviews DESC LIMIT 4"));
$stats = cp_one(cp_query($conn, "SELECT (SELECT COUNT(*) FROM doctors WHERE status='Active') AS doctors,
  (SELECT COUNT(DISTINCT specialty) FROM doctors WHERE status='Active') AS specialties,
  (SELECT COUNT(*) FROM appointments WHERE status IN ('Confirmed','Completed')) AS appointments,
  (SELECT COALESCE(ROUND(AVG(rating),1),0) FROM doctors WHERE status='Active') AS rating"));
$specialties = cp_all(cp_query($conn, "SELECT specialty, COUNT(*) AS c FROM doctors WHERE status='Active' GROUP BY specialty ORDER BY specialty"));
$icons = ['Cardiology'=>'bi-heart-fill','Dermatology'=>'bi-droplet-fill','Pediatrics'=>'bi-plus-circle-fill','Orthopedics'=>'bi-bandaid-fill','Gynecology'=>'bi-gender-female','General Medicine'=>'bi-plus-lg'];
?>
<div class="container pt-3"><nav class="cp-breadcrumb small"><a href="./">&larr; Home</a> <span class="text-secondary">/ About</span></nav></div>
<section class="page-hero">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-lg-7">
        <span class="page-kicker"><i class="bi bi-heart-pulse-fill"></i> About CarePlus</span>
        <h1>Health for a Better Life.</h1>
        <p class="lead">CarePlus makes finding the right doctor and booking an appointment quick, easy and confident — for you and your family. Choose a specialist, pick an available time slot, and your appointment is reserved for you. No queues, no double booking.</p>
        <div class="d-flex flex-wrap gap-2 mt-4">
          <a class="btn btn-primary btn-register" href="doctors">Find a Doctor</a>
          <a class="btn btn-login" href="contact">Contact Us</a>
        </div>
      </div>
      <div class="col-lg-5"><div class="hero-art"><img src="assets/img/hero.jpg" alt="CarePlus doctor"></div></div>
    </div>
  </div>
</section>

<section class="container py-4">
  <div class="row g-3 g-lg-4 text-center">
    <div class="col-6 col-lg-3"><div class="card-soft about-stat"><div class="num"><?= (int)$stats['doctors'] ?>+</div><div class="lbl">Expert Doctors</div></div></div>
    <div class="col-6 col-lg-3"><div class="card-soft about-stat"><div class="num"><?= (int)$stats['specialties'] ?></div><div class="lbl">Specialties</div></div></div>
    <div class="col-6 col-lg-3"><div class="card-soft about-stat"><div class="num"><?= (int)$stats['appointments'] ?>+</div><div class="lbl">Confirmed Appointments</div></div></div>
    <div class="col-6 col-lg-3"><div class="card-soft about-stat"><div class="num"><?= e($stats['rating']) ?> <i class="bi bi-star-fill text-warning"></i></div><div class="lbl">Average Rating</div></div></div>
  </div>
</section>

<section class="container py-3">
  <div class="row g-3 g-lg-4">
    <div class="col-md-4"><div class="card-soft feature"><div class="ico"><i class="bi bi-calendar-check"></i></div><h5>Easy Booking</h5><p class="text-secondary mb-0">Pick a doctor, choose an available time slot and book in under a minute — from phone, tablet or laptop.</p></div></div>
    <div class="col-md-4"><div class="card-soft feature"><div class="ico"><i class="bi bi-shield-check"></i></div><h5>Trusted Doctors</h5><p class="text-secondary mb-0">Qualified specialists with verified qualifications, experience and ratings from real patients.</p></div></div>
    <div class="col-md-4"><div class="card-soft feature"><div class="ico"><i class="bi bi-clock-history"></i></div><h5>No Double Booking</h5><p class="text-secondary mb-0">Once a slot is booked, nobody else can book it. Cancel anytime from My Appointments.</p></div></div>
  </div>
</section>

<section class="container py-4">
  <div class="section-head"><h2>Our Specialties</h2><a href="doctors" class="link-arrow">View All Doctors <i class="bi bi-arrow-right"></i></a></div>
  <div class="row g-3">
    <?php foreach ($specialties as $s): ?>
    <div class="col-6 col-md-4 col-lg-2">
      <a class="card-soft spec-card" href="doctors?specialty=<?= urlencode($s['specialty']) ?>">
        <span class="ico"><i class="bi <?= e($icons[$s['specialty']] ?? 'bi-plus-lg') ?>"></i></span>
        <strong><?= e($s['specialty']) ?></strong>
        <small><?= (int)$s['c'] ?> doctor<?= (int)$s['c'] === 1 ? '' : 's' ?></small>
      </a>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="container py-4">
  <div class="section-head"><h2>Meet Our Doctors</h2><a href="doctors" class="link-arrow">View All <i class="bi bi-arrow-right"></i></a></div>
  <div class="row g-3 g-lg-4">
    <?php foreach ($doctors as $d): ?>
    <div class="col-6 col-lg-3">
      <div class="card-soft doc-card">
        <?= doctor_photo($d) ?>
        <div class="doc-body">
          <h3 class="doc-name h6"><?= e($d['name']) ?></h3>
          <div class="doc-spec blue"><?= e(specialty_label($d['specialty'])) ?></div>
          <div class="rating mt-2"><i class="bi bi-star-fill"></i><?= e($d['rating']) ?> <span class="rating-count">(<?= e($d['reviews']) ?> reviews)</span></div>
        </div>
        <a class="doc-go" href="doctor?id=<?= (int)$d['id'] ?>" aria-label="View <?= e($d['name']) ?>"><i class="bi bi-arrow-right"></i></a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="container py-4">
  <div class="card-soft about-cta">
    <div>
      <h2>Ready to book your appointment?</h2>
      <p class="text-secondary mb-0"><a href="https://maps.app.goo.gl/tP5dDR9mievPj1m3A" target="_blank" rel="noopener"><i class="bi bi-geo-alt-fill"></i> City General Hospital, Islamabad — View on Google Maps</a> &middot; Mon – Sat, 9:00 AM – 5:00 PM</p>
    </div>
    <a class="btn btn-primary btn-register" href="doctors">Book Appointment</a>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
