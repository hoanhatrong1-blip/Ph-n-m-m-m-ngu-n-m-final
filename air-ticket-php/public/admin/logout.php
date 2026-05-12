<?php

require_once __DIR__ . '/../../app/auth.php';

logout_user();
$_SESSION['flash'] = 'Đã đăng xuất.';
redirect(url('/index.php'));
