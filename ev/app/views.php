<?php
declare(strict_types=1);

/**
 * Evim frontend views.
 *
 * Views intentionally keep all data access server-side. Every query below uses
 * only the columns from database/schema.sql and the helpers in core.php.
 */

function render_page(string $page): void
{
    $u = user();
    if ($u === null) {
        ev_render_login();
        return;
    }

    $adminPages = ['members', 'security'];
    if (in_array($page, $adminPages, true) && !is_admin()) {
        http_response_code(403);
        $title = 'Erişim kısıtlı';
        ev_render_shell($title, $page, ev_forbidden_content());
        return;
    }

    $views = [
        'dashboard' => 'ev_dashboard_content',
        'tasks' => 'ev_tasks_content',
        'expenses' => 'ev_expenses_content',
        'shopping' => 'ev_shopping_content',
        'inventory' => 'ev_inventory_content',
        'meals' => 'ev_meals_content',
        'calendar' => 'ev_calendar_content',
        'bills' => 'ev_bills_content',
        'maintenance' => 'ev_maintenance_content',
        'members' => 'ev_members_content',
        'reports' => 'ev_reports_content',
        'security' => 'ev_security_content',
        'profile' => 'ev_profile_content',
    ];
    if (!isset($views[$page])) {
        $page = 'dashboard';
    }

    $content = $views[$page]();
    $titles = [
        'dashboard' => 'Ana panel',
        'tasks' => 'Görevler',
        'expenses' => 'Giderler',
        'shopping' => 'Alışveriş listesi',
        'inventory' => 'Stok',
        'meals' => 'Yemek planı',
        'calendar' => 'Takvim',
        'bills' => 'Faturalar',
        'maintenance' => 'Bakım',
        'members' => 'Üye yönetimi',
        'reports' => 'Raporlar',
        'security' => 'Güvenlik geçmişi',
        'profile' => 'Profil ve parola',
    ];
    ev_render_shell($titles[$page], $page, $content);
}

function ev_render_shell(string $title, string $page, string $content): void
{
    $u = user();
    $flashes = flashes();
    $nav = [
        'dashboard' => ['Ana panel', '⌂'],
        'tasks' => ['Görevler', '✓'],
        'expenses' => ['Giderler', '₺'],
        'shopping' => ['Alışveriş', '▣'],
        'inventory' => ['Stok', '◈'],
        'meals' => ['Yemek planı', '◒'],
        'calendar' => ['Takvim', '▦'],
        'bills' => ['Faturalar', '▤'],
        'maintenance' => ['Bakım', '⚙'],
        'reports' => ['Raporlar', '▥'],
    ];
    if (is_admin()) {
        $nav['members'] = ['Üyeler', '♙'];
        $nav['security'] = ['Güvenlik', '◉'];
    }
    $displayName = (string)($u['name'] ?? $u['username'] ?? 'Kullanıcı');
    ?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title><?= e($title) ?> · Evim</title>
    <link rel="icon" href="assets/ev-mark.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="site-nav" aria-label="Ana menü">
        <div class="brand-lockup">
            <a class="brand" href="index.php?page=dashboard" aria-label="Evim ana panel">
                <img src="assets/ev-mark.svg" alt="" width="38" height="38">
                <span><strong>Evim</strong><small>Aile çalışma alanı</small></span>
            </a>
            <button class="nav-close" type="button" data-action="close-nav" aria-label="Menüyü kapat">×</button>
        </div>
        <nav class="primary-nav">
            <p class="nav-label">Çalışma alanı</p>
            <?php foreach ($nav as $key => [$label, $icon]): ?>
                <a class="nav-link<?= $page === $key ? ' is-active' : '' ?>" href="index.php?page=<?= e($key) ?>">
                    <span class="nav-icon" aria-hidden="true"><?= e($icon) ?></span><span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
            <p class="nav-label nav-label-spaced">Hesap</p>
            <a class="nav-link<?= $page === 'profile' ? ' is-active' : '' ?>" href="index.php?page=profile">
                <span class="nav-icon" aria-hidden="true">◌</span><span>Profil</span>
            </a>
        </nav>
        <div class="sidebar-footer">
            <div class="mini-user"><span class="avatar"><?= e(ev_initials($displayName)) ?></span><span><strong><?= e($displayName) ?></strong><small><?= is_admin() ? 'Yönetici' : 'Üye' ?></small></span></div>
            <form method="post" action="index.php?page=profile" class="logout-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="button button-ghost button-full">Oturumu kapat</button>
            </form>
        </div>
    </aside>
    <div class="nav-scrim" data-action="close-nav"></div>
    <main class="main-area">
        <header class="topbar">
            <button class="menu-toggle" type="button" data-action="open-nav" aria-controls="site-nav" aria-expanded="false"><span aria-hidden="true">☰</span><span>Menü</span></button>
            <div class="breadcrumb"><span>Evim</span><span aria-hidden="true">/</span><strong><?= e($title) ?></strong></div>
            <div class="topbar-actions"><a class="topbar-profile" href="index.php?page=profile"><span class="avatar avatar-small"><?= e(ev_initials($displayName)) ?></span><span class="topbar-name"><?= e($displayName) ?></span></a></div>
        </header>
        <div class="content-wrap">
            <div class="demo-banner"><span class="banner-dot" aria-hidden="true"></span><span><strong>Yerel eğitim projesi</strong> · örnek veriler kullanın. Bu prototipte güvenlik garantisi veya arka plan bildirimi yoktur.</span></div>
            <?php foreach ($flashes as $flash): ?>
                <div class="flash flash-<?= e((string)($flash['type'] ?? 'success')) ?>" role="status">
                    <span><?= e((string)($flash['message'] ?? '')) ?></span>
                    <button type="button" data-action="dismiss" aria-label="Bildirimi kapat">×</button>
                </div>
            <?php endforeach; ?>
            <?= $content ?>
        </div>
    </main>
</div>
<script src="assets/app.js" defer></script>
</body>
</html>
<?php
}

function ev_render_login(): void
{
    $flashes = flashes();
    ?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Oturum aç · Evim</title>
    <link rel="icon" href="assets/ev-mark.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="auth-page">
<main class="auth-card-wrap">
    <section class="auth-card" aria-labelledby="login-title">
        <div class="auth-brand"><img src="assets/ev-mark.svg" alt="" width="48" height="48"><div><strong>Evim</strong><span>Aile çalışma alanı</span></div></div>
        <div class="auth-heading"><p class="eyebrow">Yerel ev yönetimi</p><h1 id="login-title">Tekrar hoş geldiniz</h1><p>Bugünü birlikte planlayın.</p></div>
        <?php foreach ($flashes as $flash): ?>
            <div class="flash flash-<?= e((string)($flash['type'] ?? 'error')) ?>" role="alert"><span><?= e((string)($flash['message'] ?? '')) ?></span></div>
        <?php endforeach; ?>
        <form method="post" action="index.php?page=dashboard" class="stack-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="login">
            <label for="username">Kullanıcı adı</label>
            <input id="username" name="username" type="text" autocomplete="username" maxlength="50" required autofocus>
            <label for="password">Parola</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button type="submit" class="button button-primary button-full">Oturum aç</button>
        </form>
        <div class="auth-note"><strong>Yerel eğitim projesi</strong><span>İlk kurulum tamamlanmadıysa kurulum yöneticisinden yeni yönetici hesabı oluşturun.</span></div>
    </section>
</main>
<script src="assets/app.js" defer></script>
</body>
</html>
<?php
}

function ev_forbidden_content(): string
{
    ob_start();
    ?>
<section class="page-heading compact-heading"><div><p class="eyebrow">403</p><h1>Erişim kısıtlı</h1><p class="lede">Bu bölüm yalnızca yöneticilerin görebileceği aile yönetimi kayıtlarını içerir.</p></div><a class="button button-secondary" href="index.php?page=dashboard">Ana panele dön</a></section>
<section class="empty-state panel"><div class="empty-icon">!</div><h2>Bu sayfa için yetkiniz yok</h2><p>Ortak görevler, alışveriş ve görünür giderler diğer menülerden kullanılabilir.</p></section>
    <?php
    return (string)ob_get_clean();
}

function ev_dashboard_content(): string
{
    $u = require_user();
    $month = ev_month_from_get();
    [$first, $next] = month_range($month);
    [$visibilitySql, $visibilityParams] = visible_expense_sql();
    $expenseParams = array_merge($visibilityParams, [$first, $next]);
    $spent = (float)(scalar("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE ($visibilitySql) AND expense_date >= ? AND expense_date < ?", $expenseParams) ?? 0);
    $budgetRow = one('SELECT amount FROM budgets WHERE month = ?', [$month]);
    $budget = $budgetRow === null ? 0.0 : (float)$budgetRow['amount'];
    $pendingTasks = (int)(scalar("SELECT COUNT(*) FROM tasks WHERE status <> 'done'") ?? 0);
    $pendingShopping = (int)(scalar("SELECT COUNT(*) FROM shopping WHERE status = 'pending'") ?? 0);
    $lowStock = (int)(scalar('SELECT COUNT(*) FROM inventory WHERE quantity < min_quantity') ?? 0);
    $categories = all("SELECT category, SUM(amount) AS total FROM expenses WHERE ($visibilitySql) AND expense_date >= ? AND expense_date < ? GROUP BY category ORDER BY total DESC", $expenseParams);
    $agenda = all("SELECT 'Görev' AS kind, title, due_date AS item_date, status FROM tasks WHERE status <> 'done' AND due_date IS NOT NULL
        UNION ALL SELECT 'Fatura', title, due_date, status FROM bills WHERE status = 'pending'
        UNION ALL SELECT 'Bakım', title, due_date, status FROM maintenance WHERE status = 'pending'
        UNION ALL SELECT 'Etkinlik', title, event_date, 'event' FROM events WHERE event_date >= ?
        ORDER BY item_date ASC, kind ASC LIMIT 6", [today()]);
    $ratio = $budget > 0 ? min(100, max(0, ($spent / $budget) * 100)) : 0;
    ob_start();
    ?>
<section class="page-heading"><div><p class="eyebrow"><?= e(ev_month_label($month)) ?></p><h1>Bugünü birlikte planlayın.</h1><p class="lede">Ortak işleri, harcamaları ve evin ritmini tek bir yerde görün.</p></div><a class="button button-primary" href="index.php?page=tasks#yeni-gorev">+ Yeni görev</a></section>
<section class="metric-grid" aria-label="Özet">
    <article class="metric-card"><div class="metric-icon icon-green">✓</div><div><span>Bekleyen görev</span><strong><?= e((string)$pendingTasks) ?></strong><small>tamamlanmayı bekliyor</small></div></article>
    <article class="metric-card"><div class="metric-icon icon-blue">₺</div><div><span><?= e(ev_month_label($month)) ?> gideri</span><strong><?= e(money($spent)) ?></strong><small><?= $budget > 0 ? e(money($budget)) . ' bütçeden' : 'Bütçe belirlenmedi' ?></small></div></article>
    <article class="metric-card"><div class="metric-icon icon-orange">▣</div><div><span>Alınacak ürün</span><strong><?= e((string)$pendingShopping) ?></strong><small>alışveriş listesinde</small></div></article>
    <article class="metric-card"><div class="metric-icon icon-red">◈</div><div><span>Azalan stok</span><strong><?= e((string)$lowStock) ?></strong><small>eşik altındaki ürün</small></div></article>
</section>
<div class="dashboard-grid">
    <section class="panel budget-panel"><div class="section-head"><div><p class="eyebrow">Bütçe görünümü</p><h2><?= e(ev_month_label($month)) ?></h2></div><a class="text-link" href="index.php?page=expenses&month=<?= e($month) ?>">Giderlere git →</a></div>
        <?php if ($budget > 0): ?><div class="budget-line"><span>Harcanan <strong><?= e(money($spent)) ?></strong></span><span><?= e(number_format($ratio, 0, ',', '.')) ?>%</span></div><div class="progress"><span style="width: <?= e(number_format($ratio, 2, '.', '')) ?>%"></span></div><p class="muted">Kalan bütçe: <strong><?= e(money(max(0, $budget - $spent))) ?></strong></p><?php else: ?><div class="empty-inline"><p>Bu ay için bütçe henüz belirlenmedi.</p><a class="text-link" href="index.php?page=expenses#butce">Yönetici bütçe ekleyebilir →</a></div><?php endif; ?>
        <div class="category-list"><?php if ($categories === []): ?><p class="muted">Bu ay görünür bir gider yok.</p><?php else: foreach (array_slice($categories, 0, 5) as $category): ?><div class="category-row"><span><?= e((string)$category['category']) ?></span><strong><?= e(money($category['total'])) ?></strong></div><?php endforeach; endif; ?></div>
    </section>
    <section class="panel agenda-panel"><div class="section-head"><div><p class="eyebrow">Gecikmiş ve yaklaşanlar</p><h2>Ev takvimi</h2></div><a class="text-link" href="index.php?page=calendar">Takvimi aç →</a></div>
        <?php if ($agenda === []): ?>
            <div class="empty-inline"><p>Yaklaşan veya gecikmiş kayıt bulunmuyor.</p><a class="button button-small button-secondary" href="index.php?page=calendar#etkinlik">Etkinlik ekle</a></div>
        <?php else: ?>
            <ul class="agenda-list">
            <?php foreach ($agenda as $item): ?>
                <li><span class="agenda-kind"><?= e($item['kind']) ?></span><span class="agenda-title"><?= e($item['title']) ?> <?= ev_due_badge((string)$item['item_date'], (string)$item['status']) ?></span><time datetime="<?= e($item['item_date']) ?>"><?= e(ev_short_date((string)$item['item_date'])) ?></time></li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
<section class="quick-links"><a href="index.php?page=shopping"><span class="quick-icon">▣</span><span><strong>Alışverişi kaydet, stoğu güncelle.</strong><small>Listeye ürün ekle veya satın alımı işle.</small></span><span class="arrow">→</span></a><a href="index.php?page=meals"><span class="quick-icon">◒</span><span><strong>Haftalık yemek planını kur.</strong><small>Eksik malzemeleri isteğe bağlı listeye taşı.</small></span><span class="arrow">→</span></a><a href="index.php?page=reports"><span class="quick-icon">▥</span><span><strong>Ayı raporla.</strong><small>Görünür giderleri CSV veya baskı için hazırla.</small></span><span class="arrow">→</span></a></section>
    <?php
    return (string)ob_get_clean();
}

function ev_tasks_content(): string
{
    $u = require_user();
    $members = active_members();
    $tasks = all("SELECT t.*, assignee.name AS assigned_name, creator.name AS creator_name FROM tasks t LEFT JOIN users assignee ON assignee.id = t.assigned_to LEFT JOIN users creator ON creator.id = t.created_by ORDER BY CASE t.status WHEN 'doing' THEN 1 WHEN 'pending' THEN 2 ELSE 3 END, t.due_date IS NULL, t.due_date ASC, t.id DESC");
    ob_start();
    ?>
<section class="page-heading"><div><p class="eyebrow">Ortak iş akışı</p><h1>Görevler</h1><p class="lede">Sorumluyu, önceliği ve tekrar düzenini görünür tutun.</p></div><a class="button button-primary" href="#yeni-gorev">+ Görev ekle</a></section>
<section class="split-layout"><div class="primary-column"><div class="panel table-panel"><div class="section-head"><div><h2>Aktif görevler</h2><p class="muted">Görevler aile içinde ortaktır. Durumu sorumlu, oluşturan veya yönetici değiştirebilir. Tamamlanan görev yeniden açılmaz.</p></div><span class="result-count"><?= e((string)count($tasks)) ?> kayıt</span></div>
    <?php if ($tasks === []): ?><div class="empty-state compact-empty"><div class="empty-icon">✓</div><h3>Henüz görev yok</h3><p>İlk görevi ekleyerek evin ritmini birlikte kurun.</p></div><?php else: ?><div class="table-wrap"><table class="data-table" data-filter-table><thead><tr><th>Görev</th><th>Sorumlu</th><th>Öncelik</th><th>Son tarih</th><th>Durum</th><th class="cell-actions">İşlem</th></tr></thead><tbody><?php foreach ($tasks as $task): ?><tr data-filter-row><td><strong><?= e((string)$task['title']) ?></strong><?php if ((string)($task['description'] ?? '') !== ''): ?><details class="row-detail"><summary>Açıklamayı aç</summary><p><?= nl2br(e((string)$task['description'])) ?></p></details><?php endif; ?><small class="row-meta">Ekleyen: <?= e((string)($task['creator_name'] ?? '—')) ?></small></td><td><?= e((string)($task['assigned_name'] ?? 'Atanmadı')) ?></td><td><span class="priority priority-<?= e((string)$task['priority']) ?>"><?= e(ev_priority_label((string)$task['priority'])) ?></span></td><td><?= $task['due_date'] === null ? '—' : e(ev_short_date((string)$task['due_date'])) ?> <?= ev_due_badge((string)($task['due_date'] ?? ''), (string)$task['status']) ?></td><td><span class="badge badge-<?= e((string)$task['status']) ?>"><?= e(ev_status_label((string)$task['status'])) ?></span></td><td class="cell-actions"><?php if ($task['status'] !== 'done' && ev_can_task_status($task, $u)): ?><form method="post" action="index.php?page=tasks" class="inline-form"><input type="hidden" name="action" value="task_status"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$task['id']) ?>"><label class="sr-only" for="status-<?= e((string)$task['id']) ?>">Durumu</label><select id="status-<?= e((string)$task['id']) ?>" name="status" data-auto-submit><option value="pending"<?= $task['status'] === 'pending' ? ' selected' : '' ?>>Bekliyor</option><option value="doing"<?= $task['status'] === 'doing' ? ' selected' : '' ?>>Devam ediyor</option><option value="done"<?= $task['status'] === 'done' ? ' selected' : '' ?>>Tamamlandı</option></select></form><?php else: ?><span class="muted"><?= $task['status'] === 'done' ? 'Tamamlandı' : 'Yalnızca yetkili kişi' ?></span><?php endif; ?><?php if (can_manage($task)): ?><form method="post" action="index.php?page=tasks" class="inline-form"><input type="hidden" name="action" value="task_delete"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$task['id']) ?>"><button type="submit" class="icon-button danger" data-confirm="Bu görevi silmek istediğinize emin misiniz?" aria-label="Görevi sil">×</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div></div>
<div class="secondary-column"><section class="panel form-panel" id="yeni-gorev"><div class="section-head"><div><p class="eyebrow">Yeni kayıt</p><h2>Görev ekle</h2></div></div><form method="post" action="index.php?page=tasks" class="stack-form compact-form"><input type="hidden" name="action" value="task_add"><?= csrf_field() ?><label for="task-title">Başlık</label><input id="task-title" name="title" type="text" maxlength="160" required placeholder="Örn. Mutfak alışverişi"><label for="task-description">Açıklama <span class="optional">(isteğe bağlı)</span></label><textarea id="task-description" name="description" rows="3" maxlength="4000" placeholder="Kısa not veya bağlam"></textarea><label for="task-assignee">Sorumlu</label><select id="task-assignee" name="assigned_to"><option value="">Atanmadı</option><?php foreach ($members as $member): ?><option value="<?= e((string)$member['id']) ?>"<?= (int)$member['id'] === (int)$u['id'] ? ' selected' : '' ?>><?= e((string)$member['name']) ?></option><?php endforeach; ?></select><div class="form-grid"><div><label for="task-priority">Öncelik</label><select id="task-priority" name="priority"><option value="normal">Normal</option><option value="high">Yüksek</option><option value="low">Düşük</option></select></div><div><label for="task-date">Son tarih</label><input id="task-date" name="due_date" type="date" value="<?= e(today()) ?>"></div></div><label for="task-recurrence">Tekrar</label><select id="task-recurrence" name="recurrence"><option value="none">Tekrarsız</option><option value="daily">Her gün</option><option value="weekly">Her hafta</option><option value="monthly">Her ay</option></select><button type="submit" class="button button-primary button-full">Görevi kaydet</button></form></section></div></section>
    <?php
    return (string)ob_get_clean();
}

function ev_expenses_content(): string
{
    $u = require_user();
    $month = ev_month_from_get();
    [$first, $next] = month_range($month);
    [$visibilitySql, $visibilityParams] = visible_expense_sql();
    $params = array_merge($visibilityParams, [$first, $next]);
    $expenses = all("SELECT e.*, payer.name AS payer_name, creator.name AS creator_name FROM expenses e LEFT JOIN users payer ON payer.id = e.paid_by LEFT JOIN users creator ON creator.id = e.created_by WHERE ($visibilitySql) AND e.expense_date >= ? AND e.expense_date < ? ORDER BY e.expense_date DESC, e.id DESC", $params);
    $categories = all("SELECT category, SUM(amount) AS total FROM expenses WHERE ($visibilitySql) AND expense_date >= ? AND expense_date < ? GROUP BY category ORDER BY total DESC", $params);
    $total = 0.0;
    foreach ($expenses as $expense) { $total += (float)$expense['amount']; }
    $members = active_members();
    if (!is_admin()) {
        $members = array_values(array_filter($members, static fn(array $member): bool => (int)$member['id'] === (int)$u['id']));
    }
    $budget = one('SELECT amount FROM budgets WHERE month = ?', [$month]);
    ob_start();
    ?>
<section class="page-heading"><div><p class="eyebrow">Görünür ortak ve kişisel kayıtlar</p><h1>Giderler</h1><p class="lede">Özel giderler yalnızca kaydı oluşturan kişiye görünür; ortak kayıtlar aileyle paylaşılır.</p></div><div class="heading-actions"><a class="button button-secondary" href="index.php?page=reports&month=<?= e($month) ?>">Raporu aç</a><a class="button button-primary" href="#yeni-gider">+ Gider ekle</a></div></section>
<section class="filter-bar panel"><form method="get" action="index.php" class="filter-form"><input type="hidden" name="page" value="expenses"><label for="expense-month">Ay</label><input id="expense-month" name="month" type="month" value="<?= e($month) ?>"><button type="submit" class="button button-secondary">Göster</button></form><div class="filter-summary"><strong><?= e(money($total)) ?></strong><span><?= e(ev_month_label($month)) ?> görünür toplamı</span></div></section>
<div class="split-layout"><div class="primary-column"><section class="panel table-panel"><div class="section-head"><div><h2><?= e(ev_month_label($month)) ?> kayıtları</h2><p class="muted">Toplamlar yalnızca erişebildiğiniz giderlerle hesaplanır.</p></div><span class="result-count"><?= e((string)count($expenses)) ?> kayıt</span></div><?php if ($expenses === []): ?><div class="empty-state compact-empty"><div class="empty-icon">₺</div><h3>Bu ay gider yok</h3><p>İlk gideri sağdaki formdan ekleyin.</p></div><?php else: ?><div class="table-wrap"><table class="data-table" data-filter-table><thead><tr><th>Gider</th><th>Kategori</th><th>Tarih</th><th>Ödeyen</th><th>Tutar</th><th>Görünürlük</th><th></th></tr></thead><tbody><?php foreach ($expenses as $expense): ?><tr data-filter-row><td><strong><?= e((string)$expense['title']) ?></strong><small class="row-meta">Ekleyen: <?= e((string)($expense['creator_name'] ?? '—')) ?></small></td><td><?= e((string)$expense['category']) ?></td><td><?= e(ev_short_date((string)$expense['expense_date'])) ?></td><td><?= e((string)($expense['payer_name'] ?? '—')) ?></td><td class="money-cell"><?= e(money($expense['amount'])) ?></td><td><span class="badge badge-<?= $expense['visibility'] === 'private' ? 'private' : 'shared' ?>"><?= $expense['visibility'] === 'private' ? 'Özel' : 'Ortak' ?></span></td><td class="cell-actions"><?php $canDeleteExpense = $expense['visibility'] === 'private' ? (int)$expense['created_by'] === (int)$u['id'] : can_manage($expense); ?><?php if ($canDeleteExpense): ?><form method="post" action="index.php?page=expenses&month=<?= e($month) ?>" class="inline-form"><input type="hidden" name="action" value="expense_delete"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$expense['id']) ?>"><button type="submit" class="icon-button danger" data-confirm="Bu gider kaydını silmek istediğinize emin misiniz?" aria-label="Gideri sil">×</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section></div>
<div class="secondary-column"><section class="panel form-panel" id="yeni-gider"><div class="section-head"><div><p class="eyebrow">Yeni kayıt</p><h2>Gider ekle</h2></div></div><form method="post" action="index.php?page=expenses&month=<?= e($month) ?>" class="stack-form compact-form"><input type="hidden" name="action" value="expense_add"><?= csrf_field() ?><label for="expense-title">Açıklama</label><input id="expense-title" name="title" type="text" maxlength="160" required placeholder="Örn. Haftalık market"><label for="expense-category">Kategori</label><select id="expense-category" name="category"><option>Market</option><option>Faturalar</option><option>Ulaşım</option><option>Sağlık</option><option>Eğitim</option><option>Eğlence</option><option>Diğer</option></select><div class="form-grid"><div><label for="expense-amount">Tutar (₺)</label><input id="expense-amount" name="amount" type="number" min="0.01" max="99999999.99" step="0.01" required></div><div><label for="expense-date">Tarih</label><input id="expense-date" name="expense_date" type="date" value="<?= e(today()) ?>" required></div></div><label for="expense-payer">Ödeyen</label><select id="expense-payer" name="paid_by" required><?php foreach ($members as $member): ?><option value="<?= e((string)$member['id']) ?>"<?= (int)$member['id'] === (int)$u['id'] ? ' selected' : '' ?>><?= e((string)$member['name']) ?></option><?php endforeach; ?></select><fieldset><legend>Görünürlük</legend><label class="choice"><input type="radio" name="visibility" value="shared" checked><span><strong>Ortak</strong><small>Aile üyeleri görebilir.</small></span></label><label class="choice"><input type="radio" name="visibility" value="private"><span><strong>Özel</strong><small>Yalnızca bu kaydı oluşturan kişi görebilir.</small></span></label></fieldset><button type="submit" class="button button-primary button-full">Gideri kaydet</button></form></section><?php if (is_admin()): ?><section class="panel form-panel" id="butce"><div class="section-head"><div><p class="eyebrow">Yönetici</p><h2>Aylık bütçe</h2></div></div><form method="post" action="index.php?page=expenses&month=<?= e($month) ?>" class="stack-form compact-form"><input type="hidden" name="action" value="budget_set"><?= csrf_field() ?><label for="budget-month">Ay</label><input id="budget-month" name="month" type="month" value="<?= e($month) ?>" required><label for="budget-amount">Bütçe (₺)</label><input id="budget-amount" name="amount" type="number" min="0" max="99999999.99" step="0.01" value="<?= e($budget === null ? '0' : (string)$budget['amount']) ?>" required><button type="submit" class="button button-secondary button-full">Bütçeyi kaydet</button></form></section><?php endif; ?></div></div>
<section class="panel category-panel"><div class="section-head"><div><p class="eyebrow">Dağılım</p><h2>Kategori özeti</h2></div></div><?php if ($categories === []): ?><p class="muted">Görünür kategori toplamı yok.</p><?php else: ?><div class="category-bars"><?php $max = max(1.0, ...array_map(static fn(array $row): float => (float)$row['total'], $categories)); foreach ($categories as $category): $width = ((float)$category['total'] / $max) * 100; ?><div class="category-bar-row"><span><?= e((string)$category['category']) ?></span><div class="category-bar"><i style="width: <?= e(number_format($width, 2, '.', '')) ?>%"></i></div><strong><?= e(money($category['total'])) ?></strong></div><?php endforeach; ?></div><?php endif; ?></section>
    <?php
    return (string)ob_get_clean();
}

function ev_shopping_content(): string
{
    $u = require_user();
    $shopping = all('SELECT s.*, i.name AS inventory_name, creator.name AS creator_name FROM shopping s LEFT JOIN inventory i ON i.id = s.inventory_id LEFT JOIN users creator ON creator.id = s.created_by ORDER BY s.status ASC, s.created_at DESC, s.id DESC');
    ob_start();
    ?>
<section class="page-heading"><div><p class="eyebrow">Ortak alışveriş</p><h1>Alışveriş listesi</h1><p class="lede">Alışverişi kaydet, stoğu güncelle. Satın alınca gerçek toplam tutarı girin.</p></div><a class="button button-primary" href="#yeni-urun">+ Ürün ekle</a></section>
<section class="info-strip"><span class="info-symbol">i</span><p><strong>Satın alma akışı:</strong> Bekleyen bir üründe “Satın al” seçeneğini kullanın. Gerçek toplam fiyat, eşleşen stoğu ve ortak Market giderini tek işlemde günceller. Sıfır tutar gider oluşturmaz.</p></section>
<div class="split-layout"><div class="primary-column"><section class="panel table-panel"><div class="section-head"><div><h2>Liste</h2><p class="muted"><?= e((string)count($shopping)) ?> ürün · bekleyen ve alınanlar</p></div></div><?php if ($shopping === []): ?><div class="empty-state compact-empty"><div class="empty-icon">▣</div><h3>Liste boş</h3><p>Ev için alınacak ilk ürünü ekleyin.</p></div><?php else: ?><div class="table-wrap"><table class="data-table" data-filter-table><thead><tr><th>Ürün</th><th>Miktar</th><th>Tahmini</th><th>Stok bağlantısı</th><th>Durum</th><th class="cell-actions">İşlem</th></tr></thead><tbody><?php foreach ($shopping as $item): ?><tr data-filter-row><td><strong><?= e((string)$item['name']) ?></strong><small class="row-meta">Ekleyen: <?= e((string)($item['creator_name'] ?? '—')) ?></small></td><td><?= e((string)$item['quantity']) ?> <?= e((string)$item['unit']) ?></td><td><?= e(money($item['estimated_price'])) ?></td><td><?= $item['inventory_name'] === null ? 'Yeni stok' : e((string)$item['inventory_name']) ?></td><td><span class="badge badge-<?= $item['status'] === 'bought' ? 'done' : 'pending' ?>"><?= $item['status'] === 'bought' ? 'Alındı' : 'Bekliyor' ?></span></td><td class="cell-actions"><?php if ($item['status'] === 'pending'): ?><details class="action-details"><summary class="button button-small button-primary">Satın al</summary><form method="post" action="index.php?page=shopping" class="stack-form mini-form"><input type="hidden" name="action" value="shopping_buy"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$item['id']) ?>"><label for="actual-<?= e((string)$item['id']) ?>">Gerçek toplam (₺)</label><input id="actual-<?= e((string)$item['id']) ?>" name="actual_amount" type="number" min="0" max="99999999.99" step="0.01" value="<?= e((string)$item['estimated_price']) ?>" required><button type="submit" class="button button-primary button-small">Kaydet ve stoğa ekle</button></form></details><?php endif; ?><?php if (can_manage($item)): ?><form method="post" action="index.php?page=shopping" class="inline-form"><input type="hidden" name="action" value="shopping_delete"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$item['id']) ?>"><button type="submit" class="icon-button danger" data-confirm="Bu alışveriş kaydını silmek istediğinize emin misiniz?" aria-label="Ürünü sil">×</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section></div><div class="secondary-column"><section class="panel form-panel" id="yeni-urun"><div class="section-head"><div><p class="eyebrow">Listeye ekle</p><h2>Ürün ekle</h2></div></div><form method="post" action="index.php?page=shopping" class="stack-form compact-form"><input type="hidden" name="action" value="shopping_add"><?= csrf_field() ?><label for="shopping-name">Ürün adı</label><input id="shopping-name" name="name" type="text" maxlength="120" required placeholder="Örn. Süt"><div class="form-grid"><div><label for="shopping-quantity">Miktar</label><input id="shopping-quantity" name="quantity" type="number" min="0.01" max="999999" step="0.01" value="1" required></div><div><label for="shopping-unit">Birim</label><input id="shopping-unit" name="unit" type="text" maxlength="20" value="adet" required></div></div><label for="shopping-estimated">Tahmini fiyat (₺)</label><input id="shopping-estimated" name="estimated_price" type="number" min="0" max="99999999.99" step="0.01" value="0" required><button type="submit" class="button button-primary button-full">Listeye ekle</button></form></section><section class="panel tip-panel"><p class="eyebrow">Küçük ipucu</p><h2>Stoktan da başlayabilirsiniz</h2><p>Stok miktarı eşik altına indiğinde aynı ürün için bekleyen kopya oluşturmadan listeye taşıyabilirsiniz.</p><a class="text-link" href="index.php?page=inventory">Stokları gör →</a></section></div></div>
    <?php
    return (string)ob_get_clean();
}

function ev_inventory_content(): string
{
    $u = require_user();
    $inventory = all('SELECT i.*, creator.name AS creator_name FROM inventory i LEFT JOIN users creator ON creator.id = i.created_by ORDER BY i.quantity < i.min_quantity DESC, i.name ASC');
    ob_start();
    ?>
<section class="page-heading"><div><p class="eyebrow">Ev kaynakları</p><h1>Stok</h1><p class="lede">Miktarları güncel tutun; eşik altındaki ürünleri tek tıkla alışverişe taşıyın.</p></div><a class="button button-primary" href="#yeni-stok">+ Stok ekle</a></section>
<section class="panel table-panel"><div class="section-head"><div><h2>Mevcut stok</h2><p class="muted">Miktar güncellemesi ortak kaynaktır; silme yalnızca kaynak sahibi veya yöneticiye açıktır.</p></div><span class="result-count"><?= e((string)count($inventory)) ?> ürün</span></div><?php if ($inventory === []): ?><div class="empty-state compact-empty"><div class="empty-icon">◈</div><h3>Stok kaydı yok</h3><p>İlk ürünü aşağıdaki formdan ekleyin.</p></div><?php else: ?><div class="table-wrap"><table class="data-table inventory-table" data-filter-table><thead><tr><th>Ürün</th><th>Mevcut</th><th>Eşik</th><th>Durum</th><th class="cell-actions">İşlem</th></tr></thead><tbody><?php foreach ($inventory as $item): $isLow = (float)$item['quantity'] < (float)$item['min_quantity']; ?><tr data-filter-row><td><strong><?= e((string)$item['name']) ?></strong><small class="row-meta"><?= e((string)$item['unit']) ?> · Ekleyen: <?= e((string)($item['creator_name'] ?? '—')) ?></small></td><td colspan="2"><form method="post" action="index.php?page=inventory" class="inventory-update-form"><input type="hidden" name="action" value="inventory_update"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$item['id']) ?>"><label class="sr-only" for="quantity-<?= e((string)$item['id']) ?>">Mevcut miktar</label><input id="quantity-<?= e((string)$item['id']) ?>" name="quantity" type="number" min="0" max="999999" step="0.01" value="<?= e((string)$item['quantity']) ?>"><span>/</span><label class="sr-only" for="min-quantity-<?= e((string)$item['id']) ?>">Minimum eşik</label><input id="min-quantity-<?= e((string)$item['id']) ?>" name="min_quantity" type="number" min="0" max="999999" step="0.01" value="<?= e((string)$item['min_quantity']) ?>"><button class="button button-small button-secondary" type="submit">Güncelle</button></form></td><td><span class="badge badge-<?= $isLow ? 'overdue' : 'done' ?>"><?= $isLow ? 'Azaldı' : 'Yeterli' ?></span></td><td class="cell-actions"><?php if ($isLow): ?><form method="post" action="index.php?page=inventory" class="inline-form"><input type="hidden" name="action" value="inventory_to_shopping"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$item['id']) ?>"><button type="submit" class="button button-small button-primary">Listeye taşı</button></form><?php endif; ?><?php if (can_manage($item)): ?><form method="post" action="index.php?page=inventory" class="inline-form"><input type="hidden" name="action" value="inventory_delete"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$item['id']) ?>"><button type="submit" class="icon-button danger" data-confirm="Bu stok kaydını silmek istediğinize emin misiniz?" aria-label="Stok kaydını sil">×</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<section class="panel form-panel narrow-form" id="yeni-stok"><div class="section-head"><div><p class="eyebrow">Yeni kaynak</p><h2>Stok ekle</h2></div></div><form method="post" action="index.php?page=inventory" class="stack-form compact-form"><input type="hidden" name="action" value="inventory_add"><?= csrf_field() ?><div class="form-grid"><div><label for="inventory-name">Ürün adı</label><input id="inventory-name" name="name" type="text" maxlength="120" required placeholder="Örn. Pirinç"></div><div><label for="inventory-unit">Birim</label><input id="inventory-unit" name="unit" type="text" maxlength="20" value="adet" required></div></div><div class="form-grid"><div><label for="inventory-quantity">Mevcut miktar</label><input id="inventory-quantity" name="quantity" type="number" min="0" max="999999" step="0.01" value="0" required></div><div><label for="inventory-min">Minimum eşik</label><input id="inventory-min" name="min_quantity" type="number" min="0" max="999999" step="0.01" value="1" required></div></div><button type="submit" class="button button-primary">Stok kaydını oluştur</button></form></section>
    <?php
    return (string)ob_get_clean();
}

function ev_meals_content(): string
{
    $u = require_user();
    $weekInput = isset($_GET['week']) && is_string($_GET['week']) && valid_date($_GET['week']) ? $_GET['week'] : today();
    $weekDate = new DateTimeImmutable($weekInput);
    $start = $weekDate->modify('monday this week');
    $end = $start->modify('+7 days');
    $meals = all('SELECT m.*, creator.name AS creator_name FROM meals m LEFT JOIN users creator ON creator.id = m.created_by WHERE m.meal_date >= ? AND m.meal_date < ? ORDER BY m.meal_date ASC, FIELD(m.slot, \'breakfast\', \'lunch\', \'dinner\'), m.id ASC', [$start->format('Y-m-d'), $end->format('Y-m-d')]);
    $byDate = [];
    foreach ($meals as $meal) { $byDate[(string)$meal['meal_date']][] = $meal; }
    $prev = $start->modify('-7 days')->format('Y-m-d');
    $next = $start->modify('+7 days')->format('Y-m-d');
    ob_start();
    ?>
<section class="page-heading"><div><p class="eyebrow">Haftalık ritim</p><h1>Yemek planı</h1><p class="lede">Haftayı önceden görün; eksik malzemeleri sizin onayınızla listeye taşıyın.</p></div><a class="button button-primary" href="#yeni-ogun">+ Öğün ekle</a></section>
<section class="filter-bar panel week-bar"><div class="week-nav"><a class="button button-secondary" href="index.php?page=meals&week=<?= e($prev) ?>" aria-label="Önceki hafta">← Önceki</a><strong><?= e(ev_short_date($start->format('Y-m-d'))) ?> – <?= e(ev_short_date($start->modify('+6 days')->format('Y-m-d'))) ?></strong><a class="button button-secondary" href="index.php?page=meals&week=<?= e($next) ?>" aria-label="Sonraki hafta">Sonraki →</a></div><form method="get" action="index.php" class="filter-form"><input type="hidden" name="page" value="meals"><label for="meal-week">Hafta içinde tarih</label><input id="meal-week" name="week" type="date" value="<?= e($weekInput) ?>"><button type="submit" class="button button-secondary">Haftayı göster</button></form></section>
<section class="meal-week-grid"><?php $dayNames = ['Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi','Pazar']; for ($day = 0; $day < 7; $day++): $date = $start->modify('+' . $day . ' days')->format('Y-m-d'); ?><article class="meal-day panel<?= $date === today() ? ' today-card' : '' ?>"><div class="meal-day-head"><div><span><?= e($dayNames[$day]) ?></span><strong><?= e($start->modify('+' . $day . ' days')->format('d.m.')) ?></strong></div><?php if ($date === today()): ?><span class="badge badge-shared">Bugün</span><?php endif; ?></div><?php if (empty($byDate[$date])): ?><p class="muted empty-day">Plan yok.</p><?php else: foreach ($byDate[$date] as $meal): ?><div class="meal-card"><div><span class="meal-slot"><?= e(ev_slot_label((string)$meal['slot'])) ?></span><strong><?= e((string)$meal['name']) ?></strong></div><?php if ((string)($meal['ingredients'] ?? '') !== ''): ?><details><summary>Malzemeler</summary><p><?= nl2br(e((string)$meal['ingredients'])) ?></p></details><?php endif; ?><div class="meal-actions"><form method="post" action="index.php?page=meals&week=<?= e($weekInput) ?>" class="inline-form"><input type="hidden" name="action" value="meal_to_shopping"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$meal['id']) ?>"><button type="submit" class="text-button">Eksikleri listele</button></form><?php if (can_manage($meal)): ?><form method="post" action="index.php?page=meals&week=<?= e($weekInput) ?>" class="inline-form"><input type="hidden" name="action" value="meal_delete"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$meal['id']) ?>"><button type="submit" class="text-button danger-text" data-confirm="Bu öğünü silmek istediğinize emin misiniz?">Sil</button></form><?php endif; ?></div></div><?php endforeach; endif; ?></article><?php endfor; ?></section>
<section class="split-layout meal-form-layout"><div class="secondary-column"><section class="panel form-panel" id="yeni-ogun"><div class="section-head"><div><p class="eyebrow">Yeni plan</p><h2>Öğün ekle</h2></div></div><form method="post" action="index.php?page=meals&week=<?= e($weekInput) ?>" class="stack-form compact-form"><input type="hidden" name="action" value="meal_add"><?= csrf_field() ?><label for="meal-date">Tarih</label><input id="meal-date" name="meal_date" type="date" value="<?= e($start->format('Y-m-d')) ?>" required><label for="meal-slot">Öğün</label><select id="meal-slot" name="slot"><option value="breakfast">Kahvaltı</option><option value="lunch">Öğle</option><option value="dinner">Akşam</option></select><label for="meal-name">Yemek adı</label><input id="meal-name" name="name" type="text" maxlength="160" required placeholder="Örn. Sebzeli makarna"><label for="meal-ingredients">Malzemeler <span class="optional">(her satıra bir ürün)</span></label><textarea id="meal-ingredients" name="ingredients" rows="6" maxlength="3000" placeholder="Makarna&#10;Domates&#10;Soğan"></textarea><p class="field-help">Metin eşleştirme yalnızca envanterdeki ürün adıyla tam eşleşir. Miktar ve tarif tüketimi otomatik hesaplanmaz; aktarım her eksik satır için 1 adet bekleyen ürün oluşturur.</p><button type="submit" class="button button-primary button-full">Öğünü kaydet</button></form></section></div></div>
    <?php
    return (string)ob_get_clean();
}

function ev_calendar_content(): string
{
    $month = ev_month_from_get();
    [$first, $next] = month_range($month);
    $taskRows = all("SELECT id, title, due_date, status FROM tasks WHERE due_date >= ? AND due_date < ? ORDER BY due_date ASC, id ASC", [$first, $next]);
    $billRows = all("SELECT id, title, due_date, status FROM bills WHERE due_date >= ? AND due_date < ? ORDER BY due_date ASC, id ASC", [$first, $next]);
    $maintenanceRows = all("SELECT id, title, due_date, status FROM maintenance WHERE due_date >= ? AND due_date < ? ORDER BY due_date ASC, id ASC", [$first, $next]);
    $eventRows = all("SELECT id, title, event_date, kind, notes, created_by FROM events WHERE event_date >= ? AND event_date < ? ORDER BY event_date ASC, id ASC", [$first, $next]);
    $calendar = [];
    foreach ($taskRows as $row) { $calendar[(string)$row['due_date']][] = ['type' => 'task', 'title' => $row['title'], 'status' => $row['status'], 'id' => $row['id']]; }
    foreach ($billRows as $row) { $calendar[(string)$row['due_date']][] = ['type' => 'bill', 'title' => $row['title'], 'status' => $row['status'], 'id' => $row['id']]; }
    foreach ($maintenanceRows as $row) { $calendar[(string)$row['due_date']][] = ['type' => 'maintenance', 'title' => $row['title'], 'status' => $row['status'], 'id' => $row['id']]; }
    foreach ($eventRows as $row) { $calendar[(string)$row['event_date']][] = ['type' => 'event', 'title' => $row['title'], 'status' => 'event', 'id' => $row['id'], 'kind' => $row['kind'], 'notes' => $row['notes'], 'created_by' => $row['created_by']]; }
    $firstDay = new DateTimeImmutable($first);
    $daysInMonth = (int)$firstDay->format('t');
    $offset = (int)$firstDay->format('N') - 1;
    $u = require_user();
    ob_start();
    ?>
<section class="page-heading"><div><p class="eyebrow">Tarihleri bir arada görün</p><h1>Takvim</h1><p class="lede">Görev, fatura, bakım ve aile etkinlikleri aynı ay görünümünde.</p></div><a class="button button-primary" href="#etkinlik">+ Etkinlik ekle</a></section>
<section class="filter-bar panel"><div class="month-nav"><a class="button button-secondary" href="index.php?page=calendar&month=<?= e((new DateTimeImmutable($first))->modify('-1 month')->format('Y-m')) ?>" aria-label="Önceki ay">←</a><strong><?= e(ev_month_label($month)) ?></strong><a class="button button-secondary" href="index.php?page=calendar&month=<?= e((new DateTimeImmutable($first))->modify('+1 month')->format('Y-m')) ?>" aria-label="Sonraki ay">→</a></div><form method="get" action="index.php" class="filter-form"><input type="hidden" name="page" value="calendar"><label for="calendar-month">Ay seç</label><input id="calendar-month" name="month" type="month" value="<?= e($month) ?>"><button type="submit" class="button button-secondary">Göster</button></form></section>
<section class="calendar-panel panel"><div class="calendar-weekdays"><?php foreach (['Pzt','Sal','Çar','Per','Cum','Cmt','Paz'] as $dayName): ?><span><?= e($dayName) ?></span><?php endforeach; ?></div><div class="calendar-grid"><?php for ($blank = 0; $blank < $offset; $blank++): ?><div class="calendar-day is-blank" aria-hidden="true"></div><?php endfor; for ($day = 1; $day <= $daysInMonth; $day++): $date = $firstDay->setDate((int)$firstDay->format('Y'), (int)$firstDay->format('m'), $day)->format('Y-m-d'); $isToday = $date === today(); ?><div class="calendar-day<?= $isToday ? ' is-today' : '' ?>"><div class="calendar-date"><span><?= e((string)$day) ?></span><?php if ($isToday): ?><small>Bugün</small><?php endif; ?></div><?php foreach (array_slice($calendar[$date] ?? [], 0, 5) as $item): ?><div class="calendar-item calendar-<?= e($item['type']) ?>"><span><?= e(ev_calendar_type((string)$item['type'])) ?></span><strong><?= e((string)$item['title']) ?></strong><?= ev_due_badge($date, (string)$item['status']) ?><?php if ($item['type'] === 'event' && can_manage($item)): ?><form method="post" action="index.php?page=calendar&month=<?= e($month) ?>" class="inline-form"><input type="hidden" name="action" value="event_delete"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$item['id']) ?>"><button type="submit" class="icon-button tiny danger" data-confirm="Bu etkinliği silmek istediğinize emin misiniz?" aria-label="Etkinliği sil">×</button></form><?php endif; ?></div><?php endforeach; ?></div><?php endfor; ?></div></section>
<section class="split-layout" id="etkinlik"><div class="secondary-column"><section class="panel form-panel"><div class="section-head"><div><p class="eyebrow">Ortak kayıt</p><h2>Etkinlik ekle</h2></div></div><form method="post" action="index.php?page=calendar&month=<?= e($month) ?>" class="stack-form compact-form"><input type="hidden" name="action" value="event_add"><?= csrf_field() ?><label for="event-title">Başlık</label><input id="event-title" name="title" type="text" maxlength="160" required placeholder="Örn. Diş randevusu"><label for="event-date">Tarih</label><input id="event-date" name="event_date" type="date" value="<?= e(today()) ?>" required><label for="event-kind">Tür</label><select id="event-kind" name="kind"><option value="appointment">Randevu</option><option value="birthday">Doğum günü</option><option value="other">Diğer</option></select><label for="event-notes">Not <span class="optional">(isteğe bağlı)</span></label><textarea id="event-notes" name="notes" rows="3" maxlength="4000"></textarea><button type="submit" class="button button-primary button-full">Etkinliği kaydet</button></form></section></div></section>
    <?php
    return (string)ob_get_clean();
}

function ev_bills_content(): string
{
    $bills = all('SELECT b.*, payer.name AS payer_name, creator.name AS creator_name FROM bills b LEFT JOIN users payer ON payer.id = b.paid_by LEFT JOIN users creator ON creator.id = b.created_by ORDER BY b.status ASC, b.due_date ASC, b.id DESC');
    ob_start();
    ?>
<section class="page-heading"><div><p class="eyebrow">Düzenli sorumluluklar</p><h1>Faturalar</h1><p class="lede">Son tarihleri takip edin; ödeme kaydı ortak Faturalar giderine dönüşür.</p></div><a class="button button-primary" href="#yeni-fatura">+ Fatura ekle</a></section>
<section class="info-strip"><span class="info-symbol">i</span><p><strong>Çift ödeme koruması:</strong> Ödenmiş bir kayıt tekrar işlenmez ve geçmişi korumak için silinemez. Ödeme yapan kişi oturumdaki kullanıcıdır.</p></section>
<div class="split-layout"><div class="primary-column"><section class="panel table-panel"><div class="section-head"><div><h2>Fatura kayıtları</h2><p class="muted">Ödeme işlemi ortak gider ve fatura geçmişini birlikte günceller.</p></div></div><?php if ($bills === []): ?><div class="empty-state compact-empty"><div class="empty-icon">▤</div><h3>Fatura yok</h3><p>Yaklaşan bir ödemeyi kaydetmek için sağdaki formu kullanın.</p></div><?php else: ?><div class="table-wrap"><table class="data-table" data-filter-table><thead><tr><th>Fatura</th><th>Son tarih</th><th>Tutar</th><th>Durum</th><th>Ödeyen</th><th class="cell-actions">İşlem</th></tr></thead><tbody><?php foreach ($bills as $bill): $overdue = $bill['status'] === 'pending' && (string)$bill['due_date'] < today(); ?><tr data-filter-row><td><strong><?= e((string)$bill['title']) ?></strong><small class="row-meta">Ekleyen: <?= e((string)($bill['creator_name'] ?? '—')) ?></small></td><td><span class="<?= $overdue ? 'date-overdue' : '' ?>"><?= e(ev_short_date((string)$bill['due_date'])) ?></span><?= $overdue ? '<small class="row-meta">Gecikmiş</small>' : '' ?></td><td class="money-cell"><?= e(money($bill['amount'])) ?></td><td><span class="badge badge-<?= $bill['status'] === 'paid' ? 'done' : ($overdue ? 'overdue' : 'pending') ?>"><?= $bill['status'] === 'paid' ? 'Ödendi' : ($overdue ? 'Gecikmiş' : 'Bekliyor') ?></span></td><td><?= e((string)($bill['payer_name'] ?? '—')) ?></td><td class="cell-actions"><?php if ($bill['status'] === 'pending'): ?><form method="post" action="index.php?page=bills" class="inline-form"><input type="hidden" name="action" value="bill_pay"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$bill['id']) ?>"><button type="submit" class="button button-small button-primary">Ödendi işaretle</button></form><?php endif; ?><?php if ($bill['status'] === 'pending' && can_manage($bill)): ?><form method="post" action="index.php?page=bills" class="inline-form"><input type="hidden" name="action" value="bill_delete"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$bill['id']) ?>"><button type="submit" class="icon-button danger" data-confirm="Bekleyen faturayı silmek istediğinize emin misiniz?" aria-label="Faturayı sil">×</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section></div><div class="secondary-column"><section class="panel form-panel" id="yeni-fatura"><div class="section-head"><div><p class="eyebrow">Yeni kayıt</p><h2>Fatura ekle</h2></div></div><form method="post" action="index.php?page=bills" class="stack-form compact-form"><input type="hidden" name="action" value="bill_add"><?= csrf_field() ?><label for="bill-title">Fatura adı</label><input id="bill-title" name="title" type="text" maxlength="160" required placeholder="Örn. Elektrik"><div class="form-grid"><div><label for="bill-amount">Tutar (₺)</label><input id="bill-amount" name="amount" type="number" min="0.01" max="99999999.99" step="0.01" required></div><div><label for="bill-date">Son tarih</label><input id="bill-date" name="due_date" type="date" required></div></div><button type="submit" class="button button-primary button-full">Faturayı kaydet</button></form></section></div></div>
    <?php
    return (string)ob_get_clean();
}

function ev_maintenance_content(): string
{
    $maintenance = all('SELECT m.*, creator.name AS creator_name FROM maintenance m LEFT JOIN users creator ON creator.id = m.created_by ORDER BY m.status ASC, m.due_date ASC, m.id DESC');
    $u = require_user();
    ob_start();
    ?>
<section class="page-heading"><div><p class="eyebrow">Evin sürekliliği</p><h1>Bakım</h1><p class="lede">Periyodik işleri tarih ve kısa notlarla takip edin.</p></div><a class="button button-primary" href="#yeni-bakim">+ Bakım ekle</a></section>
<div class="split-layout"><div class="primary-column"><section class="panel table-panel"><div class="section-head"><div><h2>Bakım işleri</h2><p class="muted">Tamamlama işlemi kaydı korur; yalnızca oluşturan kişi veya yönetici yapabilir.</p></div></div><?php if ($maintenance === []): ?><div class="empty-state compact-empty"><div class="empty-icon">⚙</div><h3>Bakım planı boş</h3><p>İlk periyodik işi sağdaki formdan ekleyin.</p></div><?php else: ?><div class="table-wrap"><table class="data-table" data-filter-table><thead><tr><th>İş</th><th>Son tarih</th><th>Durum</th><th>Not</th><th class="cell-actions">İşlem</th></tr></thead><tbody><?php foreach ($maintenance as $item): $overdue = $item['status'] === 'pending' && (string)$item['due_date'] < today(); ?><tr data-filter-row><td><strong><?= e((string)$item['title']) ?></strong><small class="row-meta">Ekleyen: <?= e((string)($item['creator_name'] ?? '—')) ?></small></td><td><span class="<?= $overdue ? 'date-overdue' : '' ?>"><?= e(ev_short_date((string)$item['due_date'])) ?></span></td><td><span class="badge badge-<?= $item['status'] === 'done' ? 'done' : ($overdue ? 'overdue' : 'pending') ?>"><?= $item['status'] === 'done' ? 'Tamamlandı' : ($overdue ? 'Gecikmiş' : 'Bekliyor') ?></span></td><td><?= (string)($item['notes'] ?? '') === '' ? '—' : e((string)$item['notes']) ?></td><td class="cell-actions"><?php if ($item['status'] === 'pending' && can_manage($item)): ?><form method="post" action="index.php?page=maintenance" class="inline-form"><input type="hidden" name="action" value="maintenance_done"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$item['id']) ?>"><button type="submit" class="button button-small button-primary">Tamamla</button></form><?php endif; ?><?php if (can_manage($item)): ?><form method="post" action="index.php?page=maintenance" class="inline-form"><input type="hidden" name="action" value="maintenance_delete"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$item['id']) ?>"><button type="submit" class="icon-button danger" data-confirm="Bu bakım kaydını silmek istediğinize emin misiniz?" aria-label="Bakımı sil">×</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section></div><div class="secondary-column"><section class="panel form-panel" id="yeni-bakim"><div class="section-head"><div><p class="eyebrow">Yeni kayıt</p><h2>Bakım ekle</h2></div></div><form method="post" action="index.php?page=maintenance" class="stack-form compact-form"><input type="hidden" name="action" value="maintenance_add"><?= csrf_field() ?><label for="maintenance-title">Başlık</label><input id="maintenance-title" name="title" type="text" maxlength="160" required placeholder="Örn. Klima filtresi"><label for="maintenance-date">Tarih</label><input id="maintenance-date" name="due_date" type="date" required><label for="maintenance-notes">Not <span class="optional">(isteğe bağlı)</span></label><textarea id="maintenance-notes" name="notes" rows="4" maxlength="4000"></textarea><button type="submit" class="button button-primary button-full">Bakımı kaydet</button></form></section></div></div>
    <?php
    return (string)ob_get_clean();
}

function ev_members_content(): string
{
    require_admin();
    $members = all('SELECT id, name, username, role, active, created_at FROM users ORDER BY active DESC, name ASC, id ASC');
    ob_start();
    ?>
<section class="page-heading"><div><p class="eyebrow">Yönetici alanı</p><h1>Üye yönetimi</h1><p class="lede">Aile hesaplarını yönetin. Parolalar yalnızca üyeye teslim edilir; burada görüntülenmez.</p></div><a class="button button-primary" href="#yeni-uye">+ Üye ekle</a></section>
<section class="info-strip warning-strip"><span class="info-symbol">!</span><p><strong>Demo hesapları:</strong> Örnek üyelerin sabit parolası yoktur. Giriş gerekiyorsa aşağıdaki parola sıfırlama formuyla yeni geçici parolayı kendiniz belirleyin ve üyeye güvenli kanaldan iletin.</p></section>
<div class="split-layout"><div class="primary-column"><section class="panel table-panel"><div class="section-head"><div><h2>Aile hesapları</h2><p class="muted">Hesap silinmez; pasifleştirilen hesap oturum açamaz.</p></div></div><div class="member-list"><?php foreach ($members as $member): ?><article class="member-row"><span class="avatar"><?= e(ev_initials((string)$member['name'])) ?></span><div class="member-main"><strong><?= e((string)$member['name']) ?></strong><span><?= e((string)$member['username']) ?> · <?= $member['role'] === 'admin' ? 'Yönetici' : 'Üye' ?></span></div><span class="badge badge-<?= (int)$member['active'] === 1 ? 'done' : 'private' ?>"><?= (int)$member['active'] === 1 ? 'Aktif' : 'Pasif' ?></span><div class="member-actions"><form method="post" action="index.php?page=members" class="inline-form"><input type="hidden" name="action" value="member_toggle"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$member['id']) ?>"><button type="submit" class="button button-small button-secondary"<?= (int)$member['id'] === (int)user()['id'] ? ' disabled title="Kendi hesabınızı buradan pasifleştiremezsiniz"' : '' ?>><?= (int)$member['active'] === 1 ? 'Pasifleştir' : 'Aktifleştir' ?></button></form><details class="action-details"><summary class="button button-small button-ghost">Parola sıfırla</summary><form method="post" action="index.php?page=members" class="stack-form mini-form"><input type="hidden" name="action" value="member_reset"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)$member['id']) ?>"><label for="reset-<?= e((string)$member['id']) ?>">Yeni parola</label><input id="reset-<?= e((string)$member['id']) ?>" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required><button type="submit" class="button button-primary button-small">Sıfırla</button></form></details></div></article><?php endforeach; ?></div></section></div><div class="secondary-column"><section class="panel form-panel" id="yeni-uye"><div class="section-head"><div><p class="eyebrow">Yeni hesap</p><h2>Üye ekle</h2></div></div><form method="post" action="index.php?page=members" class="stack-form compact-form"><input type="hidden" name="action" value="member_add"><?= csrf_field() ?><label for="member-name">Ad</label><input id="member-name" name="name" type="text" maxlength="80" required><label for="member-username">Kullanıcı adı</label><input id="member-username" name="username" type="text" maxlength="50" autocomplete="username" required><label for="member-password">Başlangıç parolası</label><input id="member-password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required><label for="member-role">Rol</label><select id="member-role" name="role"><option value="member">Üye</option><option value="admin">Yönetici</option></select><p class="field-help">Parola 12–72 bayt olmalı. Ortak varsayılan parola kullanılmaz.</p><button type="submit" class="button button-primary button-full">Hesabı oluştur</button></form></section></div></div>
    <?php
    return (string)ob_get_clean();
}

function ev_reports_content(): string
{
    $month = ev_month_from_get();
    [$first, $next] = month_range($month);
    [$visibilitySql, $visibilityParams] = visible_expense_sql();
    $params = array_merge($visibilityParams, [$first, $next]);
    $expenses = all("SELECT e.*, payer.name AS payer_name FROM expenses e LEFT JOIN users payer ON payer.id = e.paid_by WHERE ($visibilitySql) AND e.expense_date >= ? AND e.expense_date < ? ORDER BY e.expense_date ASC, e.id ASC", $params);
    $categories = all("SELECT category, SUM(amount) AS total FROM expenses WHERE ($visibilitySql) AND expense_date >= ? AND expense_date < ? GROUP BY category ORDER BY total DESC", $params);
    $sources = all("SELECT source, SUM(amount) AS total FROM expenses WHERE ($visibilitySql) AND expense_date >= ? AND expense_date < ? GROUP BY source ORDER BY total DESC", $params);
    $taskSummary = all("SELECT status, COUNT(*) AS total FROM tasks WHERE created_at >= ? AND created_at < ? GROUP BY status", [$first, $next]);
    $total = 0.0;
    foreach ($expenses as $expense) { $total += (float)$expense['amount']; }
    $max = $categories === [] ? 1.0 : max(1.0, ...array_map(static fn(array $row): float => (float)$row['total'], $categories));
    $sourceMax = $sources === [] ? 1.0 : max(1.0, ...array_map(static fn(array $row): float => (float)$row['total'], $sources));
    $taskCounts = ['pending' => 0, 'doing' => 0, 'done' => 0];
    foreach ($taskSummary as $row) { if (isset($taskCounts[$row['status']])) { $taskCounts[$row['status']] = (int)$row['total']; } }
    ob_start();
    ?>
<section class="page-heading"><div><p class="eyebrow">Görünür kayıt özeti</p><h1>Raporlar</h1><p class="lede">Seçili ayın erişebildiğiniz gider ve görev görünümü.</p></div><div class="heading-actions"><button type="button" class="button button-secondary" data-action="print">Yazdır</button><form method="post" action="index.php?page=reports" class="inline-form"><input type="hidden" name="action" value="export_csv"><?= csrf_field() ?><input type="hidden" name="month" value="<?= e($month) ?>"><button type="submit" class="button button-primary">CSV indir</button></form></div></section>
<section class="filter-bar panel"><form method="get" action="index.php" class="filter-form"><input type="hidden" name="page" value="reports"><label for="report-month">Ay</label><input id="report-month" name="month" type="month" value="<?= e($month) ?>"><button type="submit" class="button button-secondary">Raporu göster</button></form><div class="filter-summary"><strong><?= e(money($total)) ?></strong><span><?= e(ev_month_label($month)) ?> görünür gideri</span></div></section>
<div class="report-grid"><section class="panel report-card wide-card"><div class="section-head"><div><p class="eyebrow">Gider dağılımı</p><h2>Kategoriler</h2></div></div><?php if ($categories === []): ?><div class="empty-inline"><p>Seçili ayda görünür gider yok.</p></div><?php else: ?><div class="category-bars large-bars"><?php foreach ($categories as $category): $width = ((float)$category['total'] / $max) * 100; ?><div class="category-bar-row"><span><?= e((string)$category['category']) ?></span><div class="category-bar"><i style="width: <?= e(number_format($width, 2, '.', '')) ?>%"></i></div><strong><?= e(money($category['total'])) ?></strong></div><?php endforeach; ?></div><?php endif; ?></section><section class="panel report-card"><div class="section-head"><div><p class="eyebrow">Kaynak görünümü</p><h2>Gider kaynağı</h2></div></div><?php if ($sources === []): ?><div class="empty-inline"><p>Kaynak toplamı yok.</p></div><?php else: ?><div class="category-bars source-bars"><?php foreach ($sources as $source): $sourceWidth = ((float)$source['total'] / $sourceMax) * 100; ?><div class="category-bar-row"><span><?= e(ev_source_label((string)$source['source'])) ?></span><div class="category-bar"><i style="width: <?= e(number_format($sourceWidth, 2, '.', '')) ?>%"></i></div><strong><?= e(money($source['total'])) ?></strong></div><?php endforeach; ?></div><?php endif; ?></section></div>
<section class="report-grid"><section class="panel report-card"><div class="section-head"><div><p class="eyebrow">Görev durumu</p><h2>Üretkenlik</h2></div></div><div class="task-report-list"><div><span class="status-dot dot-pending"></span><span>Bekliyor</span><strong><?= e((string)$taskCounts['pending']) ?></strong></div><div><span class="status-dot dot-doing"></span><span>Devam ediyor</span><strong><?= e((string)$taskCounts['doing']) ?></strong></div><div><span class="status-dot dot-done"></span><span>Tamamlandı</span><strong><?= e((string)$taskCounts['done']) ?></strong></div></div><p class="field-help">Görevler oluşturulma ayına göre sayılır.</p></section></section>
<section class="panel table-panel report-detail"><div class="section-head"><div><p class="eyebrow">Döküm</p><h2>Görünür gider satırları</h2></div><span class="result-count"><?= e((string)count($expenses)) ?> kayıt</span></div><?php if ($expenses === []): ?><p class="muted">Döküm bulunmuyor.</p><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Tarih</th><th>Açıklama</th><th>Kategori</th><th>Ödeyen</th><th class="money-cell">Tutar</th></tr></thead><tbody><?php foreach ($expenses as $expense): ?><tr><td><?= e(ev_short_date((string)$expense['expense_date'])) ?></td><td><?= e((string)$expense['title']) ?></td><td><?= e((string)$expense['category']) ?></td><td><?= e((string)($expense['payer_name'] ?? '—')) ?></td><td class="money-cell"><?= e(money($expense['amount'])) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
    <?php
    return (string)ob_get_clean();
}

function ev_security_content(): string
{
    require_admin();
    $logs = all('SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 100');
    $attempts = all('SELECT success, created_at FROM login_attempts ORDER BY id DESC LIMIT 100');
    $successes = 0;
    $failures = 0;
    foreach ($attempts as $attempt) { if ((int)$attempt['success'] === 1) { $successes++; } else { $failures++; } }
    ob_start();
    ?>
<section class="page-heading"><div><p class="eyebrow">Yönetici alanı · salt okunur</p><h1>Güvenlik geçmişi</h1><p class="lede">Uygulamanın kaydettiği olayları inceleyin. Bu ekran bağımsız bir güvenlik denetimi veya kusursuzluk garantisi değildir.</p></div></section>
<section class="metric-grid security-metrics"><article class="metric-card"><div class="metric-icon icon-blue">◉</div><div><span>Başarılı denemeler</span><strong><?= e((string)$successes) ?></strong><small>son 100 kayıt içinde</small></div></article><article class="metric-card"><div class="metric-icon icon-red">!</div><div><span>Başarısız denemeler</span><strong><?= e((string)$failures) ?></strong><small>son 100 kayıt içinde</small></div></article><article class="metric-card"><div class="metric-icon icon-orange">▤</div><div><span>Denetim olayı</span><strong><?= e((string)count($logs)) ?></strong><small>son 100 kayıt içinde</small></div></article></section>
<div class="split-layout"><section class="primary-column panel table-panel"><div class="section-head"><div><p class="eyebrow">Audit log</p><h2>Uygulama olayları</h2><p class="muted">Parola, özel içerik ve ham ağ adresleri burada gösterilmez.</p></div></div><?php if ($logs === []): ?><div class="empty-state compact-empty"><div class="empty-icon">◉</div><h3>Henüz olay yok</h3><p>Yazma ve oturum olayları oluştukça burada görünür.</p></div><?php else: ?><div class="table-wrap"><table class="data-table"><thead><tr><th>Zaman</th><th>Kullanıcı</th><th>Olay</th><th>Detay</th></tr></thead><tbody><?php foreach ($logs as $log): ?><tr><td><time datetime="<?= e((string)$log['created_at']) ?>"><?= e(ev_datetime((string)$log['created_at'])) ?></time></td><td><?= e((string)($log['user_name'] ?? 'Sistem')) ?></td><td><span class="badge badge-shared"><?= e((string)$log['event']) ?></span></td><td><?= e((string)$log['detail']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section><section class="secondary-column panel table-panel"><div class="section-head"><div><p class="eyebrow">Oturum özeti</p><h2>Giriş denemeleri</h2><p class="muted">Kimlik ve IP özetleri bilerek gösterilmez.</p></div></div><?php if ($attempts === []): ?><p class="muted">Giriş denemesi kaydı yok.</p><?php else: ?><div class="attempt-list"><?php foreach ($attempts as $attempt): ?><div class="attempt-row"><span class="status-dot <?= (int)$attempt['success'] === 1 ? 'dot-done' : 'dot-pending' ?>"></span><span><?= (int)$attempt['success'] === 1 ? 'Başarılı giriş' : 'Başarısız giriş' ?></span><time><?= e(ev_datetime((string)$attempt['created_at'])) ?></time></div><?php endforeach; ?></div><?php endif; ?></section></div>
    <?php
    return (string)ob_get_clean();
}

function ev_profile_content(): string
{
    $u = require_user();
    ob_start();
    ?>
<section class="page-heading"><div><p class="eyebrow">Hesap ayarları</p><h1>Profil ve parola</h1><p class="lede">Hesap bilgilerinizi gözden geçirin ve yalnızca sizin bildiğiniz yeni bir parola belirleyin.</p></div></section>
<div class="profile-grid"><section class="panel profile-card"><div class="profile-hero"><span class="avatar avatar-large"><?= e(ev_initials((string)$u['name'])) ?></span><div><h2><?= e((string)$u['name']) ?></h2><p><?= e((string)$u['username']) ?></p></div></div><dl class="detail-list"><div><dt>Rol</dt><dd><?= $u['role'] === 'admin' ? 'Yönetici' : 'Üye' ?></dd></div><div><dt>Hesap durumu</dt><dd><span class="badge badge-done">Aktif</span></dd></div><div><dt>Hesap numarası</dt><dd class="mono">#<?= e((string)$u['id']) ?></dd></div></dl></section><section class="panel form-panel"><div class="section-head"><div><p class="eyebrow">Kimlik bilgisi</p><h2>Parolayı değiştir</h2></div></div><form method="post" action="index.php?page=profile" class="stack-form compact-form"><input type="hidden" name="action" value="profile_password"><?= csrf_field() ?><label for="current-password">Mevcut parola</label><input id="current-password" name="current_password" type="password" autocomplete="current-password" required><label for="new-password">Yeni parola</label><input id="new-password" name="new_password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required><p class="field-help">12–72 bayt uzunlukta parola kullanın. Parola değiştiğinde mevcut oturum sürer; diğer oturumlar yetki sürümüyle geçersizleşir.</p><button type="submit" class="button button-primary button-full">Parolayı güncelle</button></form></section></div>
<section class="panel limit-panel"><p class="eyebrow">Yerel kullanım sınırları</p><h2>Bilmeniz gerekenler</h2><ul class="plain-list"><li>Uygulama WampServer üzerinde yerel kullanım için tasarlanmıştır; e-posta, SMS veya arka plan bildirimi yoktur.</li><li>Özel giderler sahibi dışında görünmez. Ortak kayıtlar aile çalışma alanında paylaşılır.</li><li>Veritabanı yedeğini web kökü dışında, erişimi sınırlı ve şifreli bir ortamda tutun.</li></ul></section>
    <?php
    return (string)ob_get_clean();
}

function ev_month_from_get(): string
{
    $month = isset($_GET['month']) && is_string($_GET['month']) ? $_GET['month'] : date('Y-m');
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
        return date('Y-m');
    }
    try {
        month_range($month);
    } catch (Throwable) {
        return date('Y-m');
    }
    return $month;
}

function ev_month_label(string $month): string
{
    $labels = [1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan', 5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos', 9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık'];
    $year = substr($month, 0, 4);
    $number = (int)substr($month, 5, 2);
    return ($labels[$number] ?? $month) . ' ' . $year;
}

function ev_short_date(string $date): string
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', substr($date, 0, 10));
    return $parsed === false ? $date : $parsed->format('d.m.Y');
}

function ev_datetime(string $date): string
{
    $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $date);
    return $parsed === false ? $date : $parsed->format('d.m.Y H:i');
}

function ev_initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= function_exists('mb_substr') ? mb_substr($part, 0, 1, 'UTF-8') : substr($part, 0, 1);
    }
    return function_exists('mb_strtoupper') ? mb_strtoupper($initials, 'UTF-8') : strtoupper($initials);
}

function ev_status_label(string $status): string
{
    return ['pending' => 'Bekliyor', 'doing' => 'Devam ediyor', 'done' => 'Tamamlandı'][$status] ?? $status;
}

function ev_priority_label(string $priority): string
{
    return ['low' => 'Düşük', 'normal' => 'Normal', 'high' => 'Yüksek'][$priority] ?? $priority;
}

function ev_slot_label(string $slot): string
{
    return ['breakfast' => 'Kahvaltı', 'lunch' => 'Öğle', 'dinner' => 'Akşam'][$slot] ?? $slot;
}

function ev_calendar_type(string $type): string
{
    return ['task' => 'Görev', 'bill' => 'Fatura', 'maintenance' => 'Bakım', 'event' => 'Etkinlik'][$type] ?? $type;
}

function ev_source_label(string $source): string
{
    return ['manual' => 'Manuel', 'shopping' => 'Alışveriş', 'bill' => 'Fatura'][$source] ?? $source;
}

function ev_can_task_status(array $task, array $u): bool
{
    return is_admin() || (int)($task['created_by'] ?? 0) === (int)$u['id'] || (int)($task['assigned_to'] ?? 0) === (int)$u['id'];
}

/** A shared, context-safe date indicator for open work and future events. */
function ev_due_badge(string $date, string $status): string
{
    if ($date === '' || in_array($status, ['done', 'paid'], true)) { return ''; }
    $now = today();
    if ($status === 'event' && $date < $now) { return ''; }
    if ($date < $now) { return '<span class="badge due-badge badge-overdue">Gecikmiş</span>'; }
    if ($date === $now) { return '<span class="badge due-badge badge-upcoming">Bugün</span>'; }
    if ($date <= (new DateTimeImmutable($now))->modify('+7 days')->format('Y-m-d')) {
        return '<span class="badge due-badge badge-upcoming">Yaklaşıyor</span>';
    }
    return '';
}
