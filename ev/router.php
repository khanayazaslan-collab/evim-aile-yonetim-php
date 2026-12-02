<?php
declare(strict_types=1);
// Yalnız geliştirici test sunucusu: Apache .htaccess yerine aynı sınırları uygular.
if (getenv('EV_PREVIEW_HTTPS') !== '1' && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Bu uygulama yalnız aynı bilgisayardan kullanılabilir.');
}
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if (preg_match('#(?:^|/)(app|config|database)(?:/|$)|(?:^|/)\.|\.\.#i', $path)) {
    http_response_code(403);
    exit('Erişim engellendi.');
}
if ($path === '/router.php') {
    http_response_code(404);
    exit('Bulunamadı.');
}
$allowed = ['/', '/index.php', '/install.php', '/manus-routes.json'];
if (in_array($path, $allowed, true)) {
    if ($path === '/manus-routes.json') { return false; }
    require __DIR__ . ($path === '/' ? '/index.php' : $path);
    return true;
}
if (preg_match('#^/assets/[a-zA-Z0-9_.-]+\.(css|js|svg)$#D', $path) && is_file(__DIR__ . $path)) {
    return false;
}
http_response_code(404);
exit('Sayfa bulunamadı.');
