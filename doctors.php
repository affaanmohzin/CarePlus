<?php $pageTitle = 'Our Doctors — CarePlus'; include __DIR__ . '/includes/header.php';
$specialty = trim($_GET['specialty'] ?? '');
$q = trim($_GET['q'] ?? '');
$specialties = cp_all(cp_query($conn, "SELECT DISTINCT specialty FROM doctors WHERE status='Active' ORDER BY specialty"));
$sql = "SELECT * FROM doctors WHERE status='Active'";
$types = ''; $params = [];
if ($specialty !== '') { $sql .= " AND specialty = ?"; $types .= 's'; $params[] = $specialty; }
if ($q !== '') { $sql .= " AND (name LIKE ? OR specialty LIKE ? OR clinic LIKE ?)"; $types .= 'sss'; $like = "%$q%"; array_push($params, $like, $like, $like); }
$sql .= " ORDER BY rating DESC, reviews DESC";
$doctors = cp_all(cp_query($conn, $sql, $types, $params));
?>
<div class="container pt-3"><nav class="cp-breadcrumb small"><a href="./">&larr; Home</a> <span class="text-secondary">/ Doctors</span></nav></div>
<section class="container py-4 py-lg-5">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div><h1 class="fw-bold mb-1" style="font-size:clamp(2rem,4vw,3rem)">Our Doctors</h1><p class="fs-5 mb-0" style="color:var(--navy)">Find the best doctors by specialty.</p></div>
    <form method="get" class="page-search">
      <i class="bi bi-search"></i>
      <?php if ($specialty !== ''): ?><input type="hidden" name="specialty" value="<?= e($specialty) ?>"><?php endif; ?>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search doctors..." aria-label="Search doctors">
      <button type="submit" aria-label="Search"><i class="bi bi-arrow-right text-white"></i></button>
    </form>
  </div>
  <div class="row g-4">
    <div class="col-lg-3">
      <form method="get" class="filter-box">
        <h6>Filter by Specialty</h6>
        <label><input type="radio" name="specialty" value="" <?= $specialty===''?'checked':'' ?>> All Specialties</label>
        <?php foreach ($specialties as $s): ?>
          <label><input type="radio" name="specialty" value="<?= e($s['specialty']) ?>" <?= $specialty===$s['specialty']?'checked':'' ?>> <?= e($s['specialty']) ?></label>
        <?php endforeach; ?>
        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
        <button class="btn btn-primary w-100 mt-3 py-3" type="submit">Apply Filter</button>
      </form>
    </div>
    <div class="col-lg-9">
      <?php if (!$doctors): ?><div class="card-soft p-5 text-center text-secondary">No doctors found. Try another specialty or search.</div><?php endif; ?>
      <div class="row g-3 g-lg-4">
        <?php foreach ($doctors as $d): ?>
        <div class="col-6 col-xl-4">
          <div class="card-soft doc-card">
            <?= doctor_photo($d) ?>
            <div class="doc-body">
              <h3 class="doc-name h6"><?= e($d['name']) ?></h3>
              <div class="doc-spec"><?= e(specialty_label($d['specialty'])) ?></div>
              <div class="rating mt-1"><i class="bi bi-star-fill"></i><?= e($d['rating']) ?> <span class="rating-count">(<?= e($d['reviews']) ?> reviews)</span></div>
              <div class="doc-fee">Consultation: Rs <?= number_format((int)$d['fee']) ?></div>
              <a class="btn-profile mt-auto" href="doctor?id=<?= (int)$d['id'] ?>">View Profile <i class="bi bi-arrow-right"></i></a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
