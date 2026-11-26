<?php
require_once __DIR__ . '/functions.php';
if (is_logged()) redirect(url('index.php'));

$errors = [];
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password2'] ?? '');

    if (!csrf_ok()) $errors[] = "Sessiya muddati tugagan. Qayta urinib ko'ring.";
    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) $errors[] = 'Ism 2–80 belgidan iborat bo\'lsin.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) $errors[] = "Email noto'g'ri.";
    if (strlen($pass) < 8) $errors[] = "Parol kamida 8 ta belgidan iborat bo'lsin.";
    if ($pass !== $pass2) $errors[] = 'Parollar mos kelmadi.';

    if (!$errors) {
        $st = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetch()) {
            $errors[] = "Bu email bilan akkaunt allaqachon mavjud.";
        } else {
            // Rol har doim 'user' — admin faqat bazadan beriladi
            $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,"user")')
                ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$pdo->lastInsertId(), 'name' => $name, 'email' => $email, 'role' => 'user'];
            flash("Xush kelibsiz, $name!", 'success');
            redirect(url('index.php'));
        }
    }
}

$pageTitle = "Ro'yxatdan o'tish | TechNoVa";
require __DIR__ . '/header.php';
?>
<div class="auth-box">
  <form method="post" class="panel-neon">
    <h3 class="mb-3">Ro'yxatdan o'tish</h3>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="name">Ism</label>
      <input id="name" name="name" class="form-control neon-input" required maxlength="80" value="<?= e($name) ?>"></div>
    <div class="mb-3"><label class="form-label" for="email">Email</label>
      <input id="email" type="email" name="email" class="form-control neon-input" required value="<?= e($email) ?>"></div>
    <div class="mb-3"><label class="form-label" for="pw">Parol (kamida 8 belgi)</label>
      <input id="pw" type="password" name="password" class="form-control neon-input" required minlength="8"></div>
    <div class="mb-3"><label class="form-label" for="pw2">Parolni takrorlang</label>
      <input id="pw2" type="password" name="password2" class="form-control neon-input" required minlength="8"></div>
    <button class="btn-neon w-100" type="submit">Ro'yxatdan o'tish</button>
    <p class="small text-secondary mt-3 mb-0">Akkauntingiz bormi? <a href="<?= url('login.php') ?>">Kirish</a></p>
  </form>
</div>
<?php require __DIR__ . '/footer.php'; ?>
