<?php
declare(strict_types=1);

// İlk hesabın başka bir cihazdan oluşturulmasını ve DNS rebinding'i engelle.
$remote = $_SERVER['REMOTE_ADDR'] ?? '';
$host = strtolower($_SERVER['HTTP_HOST'] ?? '');
$loopbackHost = (bool) preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(?::[0-9]{1,5})?$/D', $host);
if (!in_array($remote, ['127.0.0.1', '::1'], true) || !$loopbackHost) {
    http_response_code(403);
    exit('İlk kurulum yalnızca bu bilgisayarda http://localhost/ev/install.php adresinden yapılabilir.');
}
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'none'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_name('ev_setup');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Strict']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
function setup_escape(mixed $v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$configPath = __DIR__ . '/config/config.php';
$lockPath = __DIR__ . '/config/installed.lock';
$error = '';
$ready = false;
$done = false;
$locked = is_file($lockPath);
$pdo = null;
if (!$locked) {
    if (PHP_VERSION_ID < 80100 || !extension_loaded('pdo_mysql') || !extension_loaded('mbstring')) {
        $error = 'PHP 8.1 veya üzeri, pdo_mysql ve mbstring eklentileri gereklidir. WampServer PHP menüsünden etkinleştirin.';
    } elseif (!is_file($configPath)) {
        $error = 'Önce config klasöründeki config.example.php dosyasını config.php adıyla kopyalayın ve veritabanı bağlantı bilgilerini düzenleyin. Kurulum rehberindeki sırayı izleyin.';
    } else {
        try {
            $c = require $configPath;
            $dsn = 'mysql:host=' . $c['db_host'] . ';port=' . (int) $c['db_port'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4';
            $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
            foreach (['users', 'tasks', 'expenses', 'budgets', 'shopping', 'inventory', 'meals', 'events', 'bills', 'maintenance', 'audit_logs', 'login_attempts'] as $table) {
                $pdo->query('SELECT 1 FROM `' . $table . '` LIMIT 1');
            }
            $locked = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
            $ready = !$locked;
        } catch (Throwable $e) {
            $error = 'Veritabanı bağlantısı veya tablolar hazır değil. MySQL servisini, config.php bilgilerini ve schema.sql içe aktarımını kontrol edin. Teknik ayrıntılar güvenlik için gösterilmiyor.';
            error_log('EV setup database/schema check failed (' . get_class($e) . ')');
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ready && $pdo instanceof PDO) {
    $guard = null;
    try {
        $sent = $_POST['csrf'] ?? '';
        if (!is_string($sent) || !hash_equals($_SESSION['csrf'], $sent)) {
            http_response_code(403);
            throw new DomainException('Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.');
        }
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirm = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80 || !preg_match('/^[a-zA-Z0-9_.-]{3,50}$/D', $username)) {
            throw new DomainException('Ad 2–80 karakter; kullanıcı adı 3–50 karakter (İngilizce harf, rakam, nokta, tire veya alt çizgi) olmalıdır.');
        }
        if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new DomainException('Parola 12–72 bayt olmalıdır. Uzun ve benzersiz bir parola seçin.');
        }
        if ($password !== $confirm) {
            throw new DomainException('Parolalar aynı değil.');
        }
        $guard = fopen(__DIR__ . '/config/setup.guard', 'c');
        if ($guard === false || !flock($guard, LOCK_EX)) {
            throw new DomainException('Kurulum kilidi yazılamadı. config klasörünün yazma iznini kontrol edin.');
        }
        $pdo->beginTransaction();
        if (is_file($lockPath) || (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
            throw new DomainException('Kurulum zaten tamamlandı.');
        }
        $stmt = $pdo->prepare('INSERT INTO users (name, username, password_hash, role, active) VALUES (?, ?, ?, ?, 1)');
        $stmt->execute([$name, $username, password_hash($password, PASSWORD_DEFAULT), 'admin']);
        $adminId = (int) $pdo->lastInsertId();
        if (($_POST['demo'] ?? '') === '1') {
            require_once __DIR__ . '/app/seed.php';
            seed_demo($pdo, $adminId);
        }
        $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, event, detail) VALUES (?, ?, ?)');
        $stmt->execute([$adminId, 'setup_complete', 'İlk kurulum tamamlandı.']);
        $pdo->commit();
        $written = file_put_contents($lockPath, 'Kurulum: ' . gmdate(DATE_ATOM) . "\n", LOCK_EX);
        if ($written === false) {
            error_log('EV setup lock could not be written; populated users table keeps installer closed.');
        }
        $_SESSION = [];
        session_regenerate_id(true);
        $ready = false;
        $done = true;
        $locked = true;
    } catch (DomainException $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        $error = $e->getMessage();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('EV setup failed (' . get_class($e) . ')');
        $error = 'Kurulum tamamlanamadı. Şemanın ve bağlantı bilgilerinin doğru olduğundan emin olun.';
    } finally {
        if (is_resource($guard)) { flock($guard, LOCK_UN); fclose($guard); }
    }
}
?>
<!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Evim · İlk kurulum</title><link rel="icon" href="assets/ev-mark.svg" type="image/svg+xml">
<style>body{margin:0;background:#eef3f3;color:#172b3b;font:16px/1.65 'Segoe UI',Arial,sans-serif}main{max-width:560px;margin:6vh auto;padding:34px;background:white;border:1px solid #d9e4e5;border-radius:20px;box-shadow:0 15px 50px #1634460a}h1{font-size:30px;margin:8px 0}h2{font-size:21px}.brand{color:#13856d;font-size:14px;font-weight:800;letter-spacing:3px}label{display:block;font-weight:600;margin-top:17px}input:not([type=checkbox]){width:100%;box-sizing:border-box;padding:12px;border:1px solid #acbdc4;border-radius:9px;font:inherit}input:focus{outline:3px solid #9ee0d0}button,.button{display:inline-block;border:0;border-radius:9px;background:#13856d;color:white;padding:12px 20px;font:inherit;font-weight:700;text-decoration:none;margin-top:22px;cursor:pointer}.notice{padding:13px 16px;border-radius:9px;background:#fff4d6;color:#744b00}.error{background:#fff0ed;color:#993729}.check{font-weight:400}.small{font-size:14px;color:#596e7b}a{color:#0d7962}@media(max-width:620px){main{margin:18px;padding:24px}}</style></head><body><main>
<div class="brand">EVİM / YEREL ÇALIŞMA ALANI</div><h1>İlk yönetici hesabı</h1>
<p>Bu ekran yalnızca aynı bilgisayarda çalışır. Gerçek aile bilgileri yerine örnek verilerle başlayın.</p>
<?php if ($error !== ''): ?><p class="notice error" role="alert"><?= setup_escape($error) ?></p><?php endif; ?>
<?php if ($locked): ?>
<h2><?= $done ? 'Kurulum tamamlandı.' : 'Kurulum kapalı.' ?></h2><p>Yönetici hesabınızla giriş yapabilirsiniz. Yeniden kurulum mevcut veriler silinerek bu ekrandan yapılmaz.</p><p class="notice"><strong>Son adım:</strong> Bu klasördeki <code>install.php</code> dosyasını silin. Yönetici parolanızı kimseyle paylaşmayın.</p><a class="button" href="index.php">Giriş ekranına geç</a>
<?php elseif ($ready): ?>
<form method="post" action="install.php"><input type="hidden" name="csrf" value="<?= setup_escape($_SESSION['csrf']) ?>">
<label for="name">Görünen ad</label><input id="name" name="name" minlength="2" maxlength="80" autocomplete="name" required>
<label for="username">Kullanıcı adı</label><input id="username" name="username" minlength="3" maxlength="50" pattern="[a-zA-Z0-9_.-]{3,50}" autocomplete="username" required>
<label for="password">Parola</label><input id="password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required><div class="small">12–72 bayt. Türkçe karakterler birden fazla bayt olabilir.</div>
<label for="confirm">Parola tekrar</label><input id="confirm" name="confirm" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
<label class="check"><input type="checkbox" name="demo" value="1" checked> Sunum için örnek görev, gider ve ürünleri ekle.</label>
<p class="small">Örnek üyelerin bilinen giriş parolası yoktur. Gerekirse Üyeler ekranından yeni parola atayabilirsiniz. Parolalar düz metin tutulmaz; diğer aile bilgileri veritabanında şifrelenmiş değildir.</p><button type="submit">Hesabı oluştur ve kurulumu kilitle</button></form>
<?php else: ?><p>ZIP içindeki <strong>KURULUM.md</strong> belgesini izleyin ve bu sayfayı yenileyin.</p><?php endif; ?>
</main></body></html>
