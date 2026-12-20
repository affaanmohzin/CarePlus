<?php require_once __DIR__ . '/config.php';
if (!empty($_SESSION['user_id'])) {
    $dest = ['admin'=>'admin','doctor'=>'doctor-dashboard'][$_SESSION['role'] ?? ''] ?? 'my-appointments';
    header('Location: ' . $dest); exit;
}
$error = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? ''); $password = $_POST['password'] ?? '';
    if (!csrf_check()) { $error = 'Invalid form token. Please try again.'; }
    elseif ($email === '' || $password === '') { $error = 'Please enter your email and password.'; }
    else {
        $user = cp_one(cp_query($conn, "SELECT * FROM users WHERE email = ?", 's', [$email]));
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['doctor_id'] = $user['doctor_id'] ? (int)$user['doctor_id'] : null;
            $_SESSION['profile_image'] = $user['profile_image'] ?? '';
            $dest = $_SESSION['after_login'] ?? (['admin'=>'admin','doctor'=>'doctor-dashboard'][$user['role']] ?? 'my-appointments');
            unset($_SESSION['after_login']);
            header('Location: ' . $dest); exit;
        }
        $error = 'The email or password is incorrect.';
    }
}
$pageTitle = 'Login — CarePlus'; include __DIR__ . '/includes/header.php';
?>
<section class="container auth-wrap">
  <div class="card-soft auth-card">
    <div class="text-center mb-4"><span class="auth-icon"><i class="bi bi-heart-pulse-fill"></i></span>
      <h1 class="h3 fw-bold mt-3 mb-1">Welcome back</h1>
      <p class="text-secondary mb-0">Login to manage your appointments.</p></div>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="email">Email</label>
        <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" required></div>
      <div class="mb-4"><label class="form-label" for="password">Password</label>
        <input class="form-control" type="password" id="password" name="password" required></div>
      <button class="btn btn-primary btn-lg w-100 py-3" type="submit">Login</button>
    </form>
    <p class="text-center mt-4 mb-0">New to CarePlus? <a href="register">Create an account</a></p>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
