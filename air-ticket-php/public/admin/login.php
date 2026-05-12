<?php

require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/layout.php';

if (is_admin()) {
    redirect(url('/admin/dashboard.php'));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!attempt_login($email, $password)) {
        $errors[] = 'Email hoặc mật khẩu không đúng.';
    } else {
        redirect(url('/admin/dashboard.php'));
    }
}

render_header('Đăng nhập quản trị');
?>

<section class="auth-box card">
    <h1>Đăng nhập quản trị</h1>
    <p class="muted">Tài khoản mẫu: <b>admin@example.com</b> / <b>admin123</b></p>

    <?php if ($errors): ?>
        <div class="alert danger"><?= e($errors[0]) ?></div>
    <?php endif; ?>

    <form method="post" class="stack-form">
        <?= csrf_field() ?>
        <label>Email
            <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
        </label>
        <label>Mật khẩu
            <input type="password" name="password" required>
        </label>
        <button class="btn primary" type="submit">Đăng nhập</button>
    </form>
</section>

<?php render_footer(); ?>
