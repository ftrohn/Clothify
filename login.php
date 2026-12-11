<?php
require_once __DIR__ . '/includes/functions.php';

if (user()) {
    go('/');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $q = db()->prepare('SELECT * FROM users WHERE email=?');
    $q->execute([strtolower(postString('email', 190))]);
    $u = $q->fetch();

    if (!$u || !password_verify((string)($_POST['password'] ?? ''), $u['password'])) {
        $error = 'Email atau password salah.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$u['id'],
            'name' => $u['name'],
            'role' => $u['role'],
        ];
        go($u['role'] === 'admin' ? '/admin/' : '/');
    }
}

$title = 'Masuk — Clothify';
require __DIR__ . '/includes/header.php';
?>
<main class="container py-5" style="max-width:500px">
    <h1>Masuk</h1>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <label class="form-label mt-3">Email</label>
        <input required type="email" class="form-control" name="email">
        <label class="form-label mt-3">Password</label>
        <input required type="password" class="form-control" name="password">
        <button class="btn btn-dark mt-4 w-100">Masuk</button>
    </form>
    <p class="mt-3">Belum punya akun? <a href="/register.php">Daftar</a></p>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
