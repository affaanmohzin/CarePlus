<?php $pageTitle = 'Contact Us — CarePlus'; include __DIR__ . '/includes/header.php';
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NOT NULL DEFAULT '', subject VARCHAR(150) NOT NULL DEFAULT '', message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
$errors = []; $sent = false; $old = ['name'=>'','email'=>'','phone'=>'','subject'=>'','message'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) { $old[$k] = trim((string)($_POST[$k] ?? '')); }
    if (!csrf_check()) { $errors[] = 'Session expired. Please try again.'; }
    if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 100) { $errors[] = 'Please enter your full name.'; }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'Please enter a valid email address.'; }
    if ($old['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,30}$/', $old['phone'])) { $errors[] = 'Please enter a valid phone number.'; }
    if (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 2000) { $errors[] = 'Message must be between 10 and 2000 characters.'; }
    if (!$errors) {
        cp_query($conn, "INSERT INTO contact_messages (name,email,phone,subject,message) VALUES (?,?,?,?,?)",
            'sssss', [$old['name'], $old['email'], $old['phone'], mb_substr($old['subject'],0,150), $old['message']]);
        $sent = true; $old = array_fill_keys(array_keys($old), '');
    }
}
?>
<div class="container pt-3"><nav class="cp-breadcrumb small"><a href="./">&larr; Home</a> <span class="text-secondary">/ Contact</span></nav></div>
<section class="page-hero">
  <div class="container">
    <span class="page-kicker"><i class="bi bi-envelope-fill"></i> Contact Us</span>
    <h1>We are here to help.</h1>
    <p class="lead">Questions about doctors, fees, timings or your appointment? Send us a message and our team will reply soon. For urgent medical help, please visit the hospital directly.</p>
  </div>
</section>

<section class="container py-4">
  <div class="row g-3 g-lg-4">
    <div class="col-md-6 col-lg-3"><div class="card-soft feature contact-card"><div class="ico"><i class="bi bi-geo-alt-fill"></i></div><h5>Visit Us</h5><p class="text-secondary mb-0">City General Hospital,<br>Islamabad, Pakistan</p></div></div>
    <div class="col-md-6 col-lg-3"><div class="card-soft feature contact-card"><div class="ico"><i class="bi bi-telephone-fill"></i></div><h5>Call Us</h5><p class="text-secondary mb-0">+92 51 111 222 333<br>+92 300 123 4567</p></div></div>
    <div class="col-md-6 col-lg-3"><div class="card-soft feature contact-card"><div class="ico"><i class="bi bi-envelope-fill"></i></div><h5>Email Us</h5><p class="text-secondary mb-0">care@careplus.local<br>support@careplus.local</p></div></div>
    <div class="col-md-6 col-lg-3"><div class="card-soft feature contact-card"><div class="ico"><i class="bi bi-clock-fill"></i></div><h5>Clinic Hours</h5><p class="text-secondary mb-0">Mon – Sat: 9:00 AM – 5:00 PM<br>Sunday: Closed</p></div></div>
  </div>
</section>

<section class="container py-3 pb-5">
  <div class="row g-4">
    <div class="col-lg-7">
      <div class="card-soft contact-form-card">
        <h2 class="h4 mb-1">Send a Message</h2>
        <p class="text-secondary">Fill the form below. Fields marked * are required.</p>
        <?php if ($sent): ?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> Thank you! Your message has been received. We will reply soon.</div><?php endif; ?>
        <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
        <form method="post" novalidate>
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="cname">Full Name *</label><input class="form-control" id="cname" name="name" required maxlength="100" value="<?= e($old['name']) ?>" placeholder="Your name"></div>
            <div class="col-md-6"><label class="form-label" for="cemail">Email *</label><input class="form-control" id="cemail" type="email" name="email" required maxlength="150" value="<?= e($old['email']) ?>" placeholder="you@example.com"></div>
            <div class="col-md-6"><label class="form-label" for="cphone">Phone</label><input class="form-control" id="cphone" name="phone" maxlength="30" value="<?= e($old['phone']) ?>" placeholder="+92 3xx xxxxxxx"></div>
            <div class="col-md-6"><label class="form-label" for="csubject">Subject</label><input class="form-control" id="csubject" name="subject" maxlength="150" value="<?= e($old['subject']) ?>" placeholder="Appointment question"></div>
            <div class="col-12"><label class="form-label" for="cmessage">Message *</label><textarea class="form-control" id="cmessage" name="message" required rows="5" maxlength="2000" placeholder="How can we help you?"><?= e($old['message']) ?></textarea></div>
            <div class="col-12"><button class="btn btn-primary btn-register" type="submit"><i class="bi bi-send-fill"></i> Send Message</button></div>
          </div>
        </form>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card-soft map-card">
        <iframe class="map-embed" title="CarePlus location map" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=33.699619,73.036187&amp;z=12&amp;output=embed"></iframe>
        <h5>City General Hospital</h5>
        <p class="text-secondary mb-2">Islamabad, Pakistan<br>Mon – Sat, 9:00 AM – 5:00 PM</p>
        <a class="btn btn-login" target="_blank" rel="noopener" href="https://maps.app.goo.gl/tP5dDR9mievPj1m3A"><i class="bi bi-map"></i> Open in Google Maps</a>
        <hr>
        <h5>Need a doctor now?</h5>
        <p class="text-secondary">See available doctors and book your slot online in under a minute.</p>
        <a class="btn btn-primary btn-register" href="doctors">Book Appointment</a>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
