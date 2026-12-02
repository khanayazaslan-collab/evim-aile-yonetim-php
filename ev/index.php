<?php
declare(strict_types=1);

$root = __DIR__;
$configFile = $root . '/config/config.php';
$installedLock = $root . '/config/installed.lock';

if (!is_file($configFile) || !is_file($installedLock)) {
    http_response_code(503);
    $installAvailable = is_file($root . '/install.php');
    ?><!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Kurulum gerekli · Evim</title>
    <link rel="icon" href="assets/ev-mark.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="auth-page setup-page">
<main class="auth-card-wrap">
    <section class="auth-card setup-card" aria-labelledby="setup-title">
        <div class="auth-brand"><img src="assets/ev-mark.svg" alt="" width="48" height="48"><div><strong>Evim</strong><span>Aile çalışma alanı</span></div></div>
        <div class="auth-heading"><p class="eyebrow">Yerel kurulum</p><h1 id="setup-title">Kurulum tamamlanmadı</h1><p>Bu çalışma alanını kullanmadan önce yerel veritabanı bağlantısını ve ilk yönetici hesabını oluşturun.</p></div>
        <?php if ($installAvailable): ?>
            <a class="button button-primary button-full" href="install.php">Kuruluma git</a>
        <?php else: ?>
            <div class="flash flash-warning" role="status"><span>Kurulum dosyası bu teslimde bulunamadı. WampServer klasörünü ve kurulum dokümanını kontrol edin.</span></div>
        <?php endif; ?>
        <div class="auth-note"><strong>Güvenli başlangıç</strong><span>Varsayılan parola kullanılmaz. Kurulumdan sonra oluşturulan kilit dosyası ilk kurulumu kapatır.</span></div>
    </section>
</main>
<script src="assets/app.js" defer></script>
</body>
</html><?php
    exit;
}

require_once $root . '/app/core.php';
require_once $root . '/app/auth.php';
require_once $root . '/app/actions.php';
require_once $root . '/app/views.php';

$allowedPages = ['dashboard', 'tasks', 'expenses', 'shopping', 'inventory', 'meals', 'calendar', 'bills', 'maintenance', 'members', 'reports', 'security', 'profile'];
$page = isset($_GET['page']) && is_string($_GET['page']) && in_array($_GET['page'], $allowedPages, true) ? $_GET['page'] : 'dashboard';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
    if ($action === 'login' || $action === 'logout') {
        handle_auth();
    }
    require_user();
    handle_action();
    // Every documented action redirects and exits. This fallback avoids rendering
    // a half-processed POST if a future action handler returns unexpectedly.
    go($page);
}

if (user() === null) {
    render_page('dashboard');
    exit;
}

render_page($page);
