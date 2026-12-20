<?php // $dashRole, $dashName, $dashSub, $dashLinks = [[href,label,icon,active],...] ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="CarePlus — find the right doctor and book your clinic appointment online with confidence.">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg?v=24">
<title><?= e($pageTitle ?? 'CarePlus Dashboard') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css?v=24" rel="stylesheet">
</head>
<body>
<div class="dash">
  <aside class="dash-side">
    <a href="<?= e($dashHome ?? './') ?>" class="dash-brand" title="Dashboard home"><i class="bi bi-heart-pulse-fill"></i><b>CarePlus</b><small>Health for a Better Life</small></a>
    <div class="dash-user">
      <?php if(!empty($dashPhotoUrl)): ?><img class="dash-avatar" src="<?= e($dashPhotoUrl) ?>" alt=""><?php elseif(!empty($dashPhoto)): ?><img class="dash-avatar" src="assets/img/<?= e($dashPhoto) ?>" alt=""><?php else: ?><?= avatar_html($dashName ?? 'User', 56) ?><?php endif; ?>
      <div><div class="fw-bold fs-5 lh-1 mb-1"><?= e($dashName ?? '') ?></div><small class="text-white-50"><?= e($dashSub ?? '') ?></small></div>
    </div>
    <nav>
    <?php foreach (($dashLinks ?? []) as $l): ?>
      <a href="<?= e($l[0]) ?>" class="<?= !empty($l[3]) ? 'active' : '' ?>"><i class="bi <?= e($l[2]) ?>"></i> <?= e($l[1]) ?></a>
    <?php endforeach; ?>
    </nav>
    <a href="./" class="logout" style="margin-top:auto"><i class="bi bi-globe"></i> View Website</a>
    <a href="logout" class="logout" style="margin-top:0"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </aside>
  <main class="dash-main">
