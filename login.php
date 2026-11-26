<?php
require_once __DIR__ . '/functions.php';
if (is_logged()) redirect(url('index.php'));

$next = (string)($_GET['next'] ?? $_POST['next'] ?? '');
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    if (!csrf_ok()) {
        $error = 'Sessiya muddati tugagan. Qayta urinib ko\'ring.';
    } else {
        $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        // Foydalanuvchi topilmasa ham bir xil vaqt sarflash uchun soxta hash bilan solishtiramiz
        $hash = $u['password_hash'] ?? '$2y$10$usesomesillystringforsaltandhashingXXXXXXXXXXXXXXXXXXXXX';
        if ($u && password_verify($pass, $hash)) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
            redirect(safe_next($next ?: ($u['role'] === 'admin' ? 'dashboard.php' : 'index.php')));
        }
        usleep(300000);
        $error = "Email yoki parol noto'g'ri.";
    }
}

$pageTitle = 'Kirish | TechNoVa';
require __DIR__ . '/header.php';
?>
<div class="auth-box">
  <form method="post" class="panel-neon">
    <h3 class="mb-3">Kirish</h3>
    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="mb-3"><label class="form-label" for="email">Email</label>
      <input id="email" type="email" name="email" class="form-control neon-input" required autofocus value="<?= e($email) ?>"></div>
    <div class="mb-3"><label class="form-label" for="pw">Parol</label>
      <input id="pw" type="password" name="password" class="form-control neon-input" required></div>
    <button class="btn-neon w-100" type="submit">Kirish</button>
    <p class="small text-secondary mt-3 mb-0">Akkauntingiz yo'qmi? <a href="<?= url('register.php') ?>">Ro'yxatdan o'ting</a></p>
  </form>
</div>
<?php require __DIR__ . '/footer.php'; ?>
