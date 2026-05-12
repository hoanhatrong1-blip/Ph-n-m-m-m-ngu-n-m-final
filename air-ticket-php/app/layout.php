<?php

require_once __DIR__ . '/helpers.php';

function render_header(string $title = ''): void
{
    $config = app_config();
    $appName = $config['app']['name'] ?? 'SkyTicket PHP';
    $fullTitle = $title ? $title . ' - ' . $appName : $appName;
    $isAdmin = isset($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin';
    ?>
    <!doctype html>
    <html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($fullTitle) ?></title>
        <link rel="stylesheet" href="<?= e(url('/assets/style.css')) ?>">
    </head>
    <body>
    <header class="topbar">
        <div class="container nav">
            <a class="brand" href="<?= e(url('/index.php')) ?>">✈ <?= e($appName) ?></a>
            <nav>
                <a href="<?= e(url('/index.php')) ?>">Trang chủ</a>
                <a href="<?= e(url('/my_booking.php')) ?>">Tra cứu vé</a>
                <?php if ($isAdmin): ?>
                    <a href="<?= e(url('/admin/dashboard.php')) ?>">Quản trị</a>
                    <a href="<?= e(url('/admin/logout.php')) ?>">Đăng xuất</a>
                <?php else: ?>
                    <a href="<?= e(url('/admin/login.php')) ?>">Admin</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="container page">
    <?php
}

function render_footer(): void
{
    ?>
    </main>
    <footer class="footer">
        <div class="container">SkyTicket PHP - Website bán vé máy bay</div>
    </footer>
    </body>
    </html>
    <?php
}

function flash_message(): void
{
    if (!empty($_SESSION['flash'])) {
        echo '<div class="alert success">' . e($_SESSION['flash']) . '</div>';
        unset($_SESSION['flash']);
    }
}
