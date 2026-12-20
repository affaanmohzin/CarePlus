<?php require_once __DIR__ . '/config.php';
if (!empty($_SESSION['user_id'])) { header('Location: my-appointments'); exit; }
$error = ''; $name = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? ''; $confirm = $_POST['confirm_password'] ?? '';
    if (!csrf_check()) { $error = 'Invalid form token. Please try again.'; }
    elseif ($name === '' || $email === '' || $password === '') { $error = 'Please complete every field.'; }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $error = 'Please enter a valid email address.'; }
    elseif (strlen($password) < 8) { $error = 'Your password must be at least 8 characters.'; }
    elseif ($password !== $confirm) { $error = 'The passwords do not match.'; }
    elseif (cp_one(cp_query($conn, "SELECT id FROM users WHERE email = ?", 's', [$email]))) { $error = 'That email is already registered. Please log in.'; }
    else {
        $ok = cp_query($conn, "INSERT INTO users (name,email,password,role) VALUES (?,?,?,'patient')",
            'sss', [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = mysqli_insert_id($conn);
            $_SESSION['name'] = $name; $_SESSION['role'] = 'patient';
            header('Location: my-appointments?welcome=1'); exit;
        }
        $error = 'Your account could not be created. Please try again.';
    }
}
$pageTitle = 'Register — CarePlus'; include __DIR__ . '/includes/header.php';
?>
<section class="container auth-wrap">
  <div class="card-soft auth-card">
    <div class="text-center mb-4"><span class="auth-icon"><i class="bi bi-person-plus-fill"></i></span>
      <h1 class="h3 fw-bold mt-3 mb-1">Create your account</h1>
      <p class="text-secondary mb-0">Register as a patient and book appointments.</p></div>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="name">Full name</label>
        <input class="form-control" id="name" name="name" value="<?= e($name) ?>" maxlength="100" required></div>
      <div class="mb-3"><label class="form-label" for="email">Email</label>
        <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" maxlength="150" required></div>
      <div class="mb-3"><label class="form-label" for="password">Password</label>
        <input class="form-control" type="password" id="password" name="password" minlength="8" required>
        <small class="text-secondary">At least 8 characters.</small></div>
      <div class="mb-4"><label class="form-label" for="confirm_password">Confirm password</label>
        <input class="form-control" type="password" id="confirm_password" name="confirm_password" required></div>
      <button class="btn btn-primary btn-lg w-100 py-3" type="submit">Create account</button>
    </form>
    <p class="text-center mt-4 mb-0">Already have an account? <a href="login">Login</a></p>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
