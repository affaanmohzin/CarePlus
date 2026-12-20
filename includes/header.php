<?php require_once __DIR__ . '/../config.php'; $page = preg_replace('/\.php$/', '', basename($_SERVER['PHP_SELF'])); ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="CarePlus — find the right doctor and book your clinic appointment online with confidence.">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg?v=24">
<title><?= e($pageTitle ?? 'CarePlus — Doctor Appointment Booking') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css?v=24" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg cp-navbar sticky-top">
  <div class="container">
    <a class="navbar-brand cp-brand" href="./"><span class="cp-logo"><i class="bi bi-heart-pulse-fill"></i></span><span class="cp-brand-text">CarePlus<small>Health for a Better Life</small></span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#cpNav" aria-controls="cpNav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="cpNav">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item"><a class="nav-link <?= $page==='index'?'active':'' ?>" href="./">Home</a></li>
        <li class="nav-item"><a class="nav-link <?= in_array($page,['doctors','doctor'])?'active':'' ?>" href="doctors">Doctors</a></li>
        <li class="nav-item"><a class="nav-link <?= $page==='about'?'active':'' ?>" href="about">About</a></li>
        <li class="nav-item"><a class="nav-link <?= $page==='contact'?'active':'' ?>" href="contact">Contact</a></li>
      </ul>
      <div class="cp-nav-actions d-flex gap-2 align-items-center mt-3 mt-lg-0">
        <span class="nav-divider"></span>
        <?php if (!empty($_SESSION['user_id'])):
          $role = $_SESSION['role'] ?? 'patient';
          $dest = ['admin'=>'admin','doctor'=>'doctor-dashboard'][$role] ?? 'my-appointments';
          $destLabel = ['admin'=>'Admin Dashboard','doctor'=>'Doctor Dashboard'][$role] ?? 'My Appointments'; ?>
          <?php $navPhoto=cp_profile_url($_SESSION['profile_image'] ?? cp_current_profile_image($conn)); ?><a class="nav-user" href="<?= e($dest) ?>" title="<?= e($_SESSION['name'] ?? '') ?>" aria-label="Account"><?php if($navPhoto): ?><img class="nav-avatar-img" src="<?= e($navPhoto) ?>" alt=""><?php else: ?><i class="bi bi-person-fill"></i><?php endif; ?></a>
          <a class="btn btn-login" href="<?= e($dest) ?>"><?= e($destLabel) ?></a>
          <a class="btn btn-primary btn-register" href="logout">Logout</a>
        <?php else: ?>
          <a class="btn btn-login" href="login">Login</a>
          <a class="btn btn-primary btn-register" href="register">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
<main>
