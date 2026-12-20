<?php $pageTitle = 'CarePlus — Find the right doctor. Book with confidence.'; include __DIR__ . '/includes/header.php';
$specialties = cp_all(cp_query($conn, "SELECT DISTINCT specialty FROM doctors WHERE status='Active' ORDER BY specialty"));
$featured = cp_all(cp_query($conn, "SELECT * FROM doctors WHERE status='Active' ORDER BY rating DESC, reviews DESC LIMIT 4"));
$icons = ['Cardiology'=>'bi-heart-fill','Dermatology'=>'bi-droplet-fill','Pediatrics'=>'bi-plus-circle-fill','Orthopedics'=>'bi-bandaid-fill','Gynecology'=>'bi-gender-female','General Medicine'=>'bi-plus-lg'];
?>
<section class="hero">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-lg-7">
        <h1>Find the right doctor.<br>Book with confidence.</h1>
        <p class="lead mt-3">Quick and easy appointment booking<br>for you and your family.</p>
        <form class="hero-search mt-4" method="get" action="doctors">
          <input type="search" name="q" placeholder="Search doctor, specialty or clinic..." aria-label="Search doctors">
          <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
        </form>
        <div class="d-flex flex-wrap gap-2 mt-4">
          <?php foreach ($specialties as $s): ?>
            <a class="chip" href="doctors?specialty=<?= urlencode($s['specialty']) ?>"><i class="bi <?= e($icons[$s['specialty']] ?? 'bi-plus-lg') ?>"></i><?= e($s['specialty']) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="hero-art"><img src="assets/img/hero.jpg" alt="CarePlus doctor"></div>
      </div>
    </div>
  </div>
</section>
<section class="container py-4">
  <div class="section-head">
    <h2>Featured Doctors</h2>
    <a href="doctors" class="link-arrow">View All <i class="bi bi-arrow-right"></i></a>
  </div>
  <div class="row g-3 g-lg-4">
    <?php foreach ($featured as $d): ?>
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
<section class="container pt-4" id="about">
  <div class="row g-3 g-lg-4">
    <div class="col-md-4"><div class="card-soft feature"><div class="ico"><i class="bi bi-calendar-check"></i></div><h5>Easy Booking</h5><p class="text-secondary mb-0">Pick a doctor, choose an available time slot and book in under a minute.</p></div></div>
    <div class="col-md-4"><div class="card-soft feature"><div class="ico"><i class="bi bi-shield-check"></i></div><h5>Trusted Doctors</h5><p class="text-secondary mb-0">Qualified specialists with verified ratings from real patients.</p></div></div>
    <div class="col-md-4"><div class="card-soft feature"><div class="ico"><i class="bi bi-clock-history"></i></div><h5>No Double Booking</h5><p class="text-secondary mb-0">Once a slot is booked, nobody else can book it. Cancel anytime from My Appointments.</p></div></div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
