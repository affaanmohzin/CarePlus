<div class="panel mb-4" id="doctor-form">
  <div class="panel-head"><div><h2><?= $editDoctor ? 'Edit Doctor' : 'Add Doctor' ?></h2><p>Fill in the details and save.</p></div>
    <?php if ($editDoctor): ?><a href="admin?view=doctors" class="link-arrow">Cancel</a><?php endif; ?></div>
  <form method="post" action="admin?view=<?= e($view) ?>" class="row g-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editDoctor ? 'edit_doctor' : 'add_doctor' ?>">
    <?php if ($editDoctor): ?><input type="hidden" name="doctor_id" value="<?= (int)$editDoctor['id'] ?>"><?php endif; ?>
    <div class="col-md-4"><label class="form-label">Name *</label><input class="form-control" name="name" required value="<?= e($editDoctor['name'] ?? '') ?>" placeholder="Dr. ..."></div>
    <div class="col-md-3"><label class="form-label">Specialty *</label><input class="form-control" name="specialty" required value="<?= e($editDoctor['specialty'] ?? '') ?>" placeholder="Cardiology"></div>
    <div class="col-md-3"><label class="form-label">Qualification</label><input class="form-control" name="qualification" value="<?= e($editDoctor['qualification'] ?? '') ?>"></div>
    <div class="col-md-2"><label class="form-label">Fee (Rs)</label><input class="form-control" type="number" min="0" name="fee" value="<?= e($editDoctor['fee'] ?? 2000) ?>"></div>
    <div class="col-md-4"><label class="form-label">Experience</label><input class="form-control" name="experience" value="<?= e($editDoctor['experience'] ?? '') ?>" placeholder="5+ Years Experience"></div>
    <div class="col-md-6"><label class="form-label">Bio</label><input class="form-control" name="bio" value="<?= e($editDoctor['bio'] ?? '') ?>"></div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100 py-2" type="submit"><?= $editDoctor ? 'Save Changes' : 'Add Doctor' ?></button></div>
  </form>
</div>

