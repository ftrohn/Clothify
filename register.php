<?php
require_once __DIR__ . '/includes/functions.php';

// Pengguna yang sudah masuk tidak perlu mendaftar lagi.
if (user()) {
    go('/');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    // Batasi input sesuai ukuran kolom database users.
    $name = postString('name', 100);
    $email = strtolower(postString('email', 190));
    $phone = postString('phone', 20);
    $password = (string) ($_POST['password'] ?? '');

    // Pastikan email, nomor HP, dan panjang password valid sebelum menyimpan.
    $isValid = $name
        && filter_var($email, FILTER_VALIDATE_EMAIL)
        && preg_match('/^[0-9+ ()-]{8,20}$/', $phone)
        && strlen($password) >= 8;

    if (!$isValid) {
        $error = 'Isi data dengan benar. Password minimal 8 karakter.';
    } else {
        try {
            // Password disimpan dalam bentuk hash, bukan teks biasa.
            $query = db()->prepare(
                "INSERT INTO users(name, email, phone, password, role) VALUES(?, ?, ?, ?, 'customer')"
            );
            $query->execute([
                $name,
                $email,
                $phone,
                password_hash($password, PASSWORD_DEFAULT),
            ]);

            flash('Akun berhasil dibuat. Silakan masuk.', 'success');
            go('/login.php');
        } catch (PDOException $exception) {
            // Kode 23000 menandakan konflik data unik, misalnya email sudah terdaftar.
            if ($exception->getCode() === '23000') {
                $error = 'Email sudah terdaftar.';
            } else {
                throw $exception;
            }
        }
    }
}

$title = 'Daftar — Clothify';
require __DIR__ . '/includes/header.php';
?>
<main class="container py-5" style="max-width: 560px">
    <h1>Daftar akun</h1>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= h($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">

        <?php foreach (['name' => 'Nama', 'email' => 'Email', 'phone' => 'Nomor HP'] as $key => $label): ?>
            <label class="form-label mt-3"><?= h($label) ?></label>
            <input
                required
                class="form-control"
                name="<?= h($key) ?>"
                value="<?= h((string) ($_POST[$key] ?? '')) ?>"
                <?= $key === 'email' ? 'type="email"' : '' ?>
                <?= $key === 'name' ? 'maxlength="100"' : ($key === 'phone' ? 'maxlength="20"' : '') ?>
            >
        <?php endforeach; ?>

        <label class="form-label mt-3">Password (min. 8 karakter)</label>
        <input required minlength="8" type="password" class="form-control" name="password">

        <button class="btn btn-dark mt-4 w-100">Daftar</button>
    </form>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>  