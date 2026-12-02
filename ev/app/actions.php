<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

const EV_MONEY_MAX_CENTS = 9999999999;
const EV_QTY_MAX_CENTS = 99999900;

/** @param array<string,mixed> $row */
function row_created_by(array $row): int
{
    return (int)($row['created_by'] ?? 0);
}

function action_audit(string $event, string $detail = ''): void
{
    try {
        audit($event, $detail);
    } catch (Throwable $exception) {
        log_internal_error($exception);
    }
}

function action_success(string $defaultPage, string $message): never
{
    flash($message, 'success');
    go(action_return_page($defaultPage));
}

function action_failure_redirect(string $defaultPage, string $message): never
{
    flash($message, 'error');
    go(action_return_page($defaultPage));
}

function post_enum(string $key, array $allowed, string $message): string
{
    $value = $_POST[$key] ?? null;
    if (!is_string($value) || !in_array($value, $allowed, true)) {
        throw new EvInputException($message);
    }
    return $value;
}

function optional_date(string $key, string $message = 'Tarih geçersiz.'): ?string
{
    $raw = $_POST[$key] ?? '';
    if ($raw === null || $raw === '') {
        return null;
    }
    if (!is_string($raw) || !valid_date($raw)) {
        throw new EvInputException($message);
    }
    return $raw;
}

function active_member_id(mixed $raw, bool $allowEmpty = true): ?int
{
    if (($raw === null || $raw === '') && $allowEmpty) {
        return null;
    }
    $id = positive_id($raw, 'Üye seçimi geçersiz.');
    $member = one('SELECT id FROM users WHERE id = ? AND active = 1 LIMIT 1', [$id]);
    if ($member === null) {
        throw new EvInputException('Aktif bir üye seçin.');
    }
    return $id;
}

function action_task_add(): void
{
    $actor = require_user();
    $title = text_input($_POST['title'] ?? null, 160, true, 'Görev başlığı zorunludur.');
    $description = text_input($_POST['description'] ?? null, 5000, false, 'Görev açıklaması geçersiz.');
    $assigned = active_member_id($_POST['assigned_to'] ?? null);
    $priority = post_enum('priority', ['low', 'normal', 'high'], 'Öncelik geçersiz.');
    $dueDate = optional_date('due_date');
    $recurrence = post_enum('recurrence', ['none', 'daily', 'weekly', 'monthly'], 'Tekrar seçimi geçersiz.');
    if ($recurrence !== 'none' && $dueDate === null) {
        action_failure('Tekrarlanan görev için son tarih gereklidir.');
    }

    q(
        'INSERT INTO tasks (title, description, assigned_to, priority, due_date, status, recurrence, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$title, $description !== '' ? $description : null, $assigned, $priority, $dueDate, 'pending', $recurrence, (int)$actor['id']]
    );
    $id = (int)db()->lastInsertId();
    action_audit('task_add', 'id=' . $id);
    action_success('tasks', 'Görev eklendi.');
}

function action_task_status(): void
{
    $actor = require_user();
    $id = positive_id($_POST['id'] ?? null);
    $status = post_enum('status', ['pending', 'doing', 'done'], 'Görev durumu geçersiz.');
    $newTaskId = null;

    in_transaction(function (PDO $pdo) use ($actor, $id, $status, &$newTaskId): void {
        $statement = $pdo->prepare(
            'SELECT id, title, description, assigned_to, priority, due_date, status, recurrence, created_by FROM tasks WHERE id = ? FOR UPDATE'
        );
        $statement->bindValue(1, $id, PDO::PARAM_INT);
        $statement->execute();
        $task = $statement->fetch();
        if (!is_array($task)) {
            action_failure('Görev bulunamadı.');
        }
        $allowed = (string)$actor['role'] === 'admin'
            || (int)$task['created_by'] === (int)$actor['id']
            || ((int)($task['assigned_to'] ?? 0) === (int)$actor['id']);
        if (!$allowed) {
            throw new EvForbiddenException();
        }

        $wasDone = (string)$task['status'] === 'done';
        if ($wasDone) {
            if ($status !== 'done') {
                action_failure('Tamamlanan görev yeniden açılamaz. Gerekirse yeni bir görev oluşturun.');
            }
            return;
        }
        if ($status === 'done') {
            $update = $pdo->prepare('UPDATE tasks SET status = ?, completed_at = NOW() WHERE id = ?');
            $update->bindValue(1, $status, PDO::PARAM_STR);
            $update->bindValue(2, $id, PDO::PARAM_INT);
            $update->execute();
        } else {
            $update = $pdo->prepare('UPDATE tasks SET status = ?, completed_at = NULL WHERE id = ?');
            $update->bindValue(1, $status, PDO::PARAM_STR);
            $update->bindValue(2, $id, PDO::PARAM_INT);
            $update->execute();
        }

        // A repeated POST for an already-done task is idempotent and must not
        // create another recurring task.
        if ($status === 'done' && !$wasDone && (string)$task['recurrence'] !== 'none') {
            $nextDate = next_recurrence_date(
                $task['due_date'] === null ? null : (string)$task['due_date'],
                (string)$task['recurrence']
            );
            if ($nextDate !== null) {
                $next = $pdo->prepare(
                    'INSERT INTO tasks (title, description, assigned_to, priority, due_date, status, recurrence, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $next->bindValue(1, (string)$task['title'], PDO::PARAM_STR);
                $next->bindValue(2, $task['description'] === null ? null : (string)$task['description'], $task['description'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                if ($task['assigned_to'] === null) {
                    $next->bindValue(3, null, PDO::PARAM_NULL);
                } else {
                    $next->bindValue(3, (int)$task['assigned_to'], PDO::PARAM_INT);
                }
                $next->bindValue(4, (string)$task['priority'], PDO::PARAM_STR);
                $next->bindValue(5, $nextDate, PDO::PARAM_STR);
                $next->bindValue(6, 'pending', PDO::PARAM_STR);
                $next->bindValue(7, (string)$task['recurrence'], PDO::PARAM_STR);
                $next->bindValue(8, (int)$task['created_by'], PDO::PARAM_INT);
                $next->execute();
                $newTaskId = (int)$pdo->lastInsertId();
            }
        }
    });

    action_audit('task_status', 'id=' . $id . ($newTaskId !== null ? ';next=' . $newTaskId : ''));
    action_success('tasks', $newTaskId === null ? 'Görev durumu güncellendi.' : 'Görev tamamlandı ve sonraki tekrar oluşturuldu.');
}

function action_task_delete(): void
{
    $actor = require_user();
    $id = positive_id($_POST['id'] ?? null);
    $task = one('SELECT id, created_by FROM tasks WHERE id = ? LIMIT 1', [$id]);
    if ($task === null) {
        action_failure('Görev bulunamadı.');
    }
    if ((string)$actor['role'] !== 'admin' && (int)$task['created_by'] !== (int)$actor['id']) {
        deny_request(403);
    }
    q('DELETE FROM tasks WHERE id = ?', [$id]);
    action_audit('task_delete', 'id=' . $id);
    action_success('tasks', 'Görev silindi.');
}

function action_expense_add(): void
{
    $actor = require_user();
    $title = text_input($_POST['title'] ?? null, 160, true, 'Gider adı zorunludur.');
    $category = post_enum('category', ['Market', 'Faturalar', 'Ulaşım', 'Sağlık', 'Eğitim', 'Eğlence', 'Diğer'], 'Gider kategorisi geçersiz.');
    $amount = decimal_input($_POST['amount'] ?? null, EV_MONEY_MAX_CENTS);
    $expenseDate = optional_date('expense_date', 'Gider tarihi geçersiz.') ?? today();
    $visibility = post_enum('visibility', ['shared', 'private'], 'Görünürlük seçimi geçersiz.');
    $paidBy = active_member_id($_POST['paid_by'] ?? null, false);
    if ($paidBy === null) {
        throw new EvInputException('Ödeyen üye zorunludur.');
    }
    if ((string)$actor['role'] !== 'admin' && $paidBy !== (int)$actor['id']) {
        deny_request(403);
    }

    q(
        'INSERT INTO expenses (title, category, amount, expense_date, paid_by, visibility, source, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$title, $category, $amount, $expenseDate, $paidBy, $visibility, 'manual', (int)$actor['id']]
    );
    $id = (int)db()->lastInsertId();
    action_audit('expense_add', 'id=' . $id);
    action_success('expenses', 'Gider eklendi.');
}

function action_expense_delete(): void
{
    $actor = require_user();
    $id = positive_id($_POST['id'] ?? null);
    $expense = one('SELECT id, created_by, visibility FROM expenses WHERE id = ? LIMIT 1', [$id]);
    if ($expense === null) {
        action_failure('Gider bulunamadı.');
    }
    $owner = (int)$expense['created_by'] === (int)$actor['id'];
    if ((string)$expense['visibility'] === 'private' && !$owner) {
        deny_request(403);
    }
    if ((string)$expense['visibility'] !== 'private' && !$owner && (string)$actor['role'] !== 'admin') {
        deny_request(403);
    }
    if ((int)(scalar('SELECT COUNT(*) FROM bills WHERE expense_id = ?', [$id]) ?? 0) > 0) {
        action_failure('Ödeme kaydıyla bağlı gider silinemez.');
    }
    q('DELETE FROM expenses WHERE id = ?', [$id]);
    action_audit('expense_delete', 'id=' . $id);
    action_success('expenses', 'Gider silindi.');
}

function action_budget_set(): void
{
    $actor = require_user();
    if ((string)$actor['role'] !== 'admin') {
        deny_request(403);
    }
    $month = text_input($_POST['month'] ?? null, 7, true, 'Ay seçimi geçersiz.');
    month_range($month);
    $amount = decimal_input($_POST['amount'] ?? null, EV_MONEY_MAX_CENTS, true);
    q(
        'INSERT INTO budgets (month, amount, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE amount = VALUES(amount), updated_by = VALUES(updated_by)',
        [$month, $amount, (int)$actor['id']]
    );
    action_audit('budget_set', 'month=' . $month);
    action_success('expenses', 'Bütçe kaydedildi.');
}

function action_shopping_add(): void
{
    $actor = require_user();
    $name = text_input($_POST['name'] ?? null, 120, true, 'Ürün adı zorunludur.');
    $quantity = decimal_input($_POST['quantity'] ?? null, EV_QTY_MAX_CENTS);
    $unit = text_input($_POST['unit'] ?? null, 20, true, 'Birim zorunludur.');
    $estimated = decimal_input($_POST['estimated_price'] ?? '0', EV_MONEY_MAX_CENTS, true);
    q(
        'INSERT INTO shopping (name, quantity, unit, estimated_price, status, created_by) VALUES (?, ?, ?, ?, ?, ?)',
        [$name, $quantity, $unit, $estimated, 'pending', (int)$actor['id']]
    );
    $id = (int)db()->lastInsertId();
    action_audit('shopping_add', 'id=' . $id);
    action_success('shopping', 'Alışveriş ürünü eklendi.');
}

function action_shopping_buy(): void
{
    $actor = require_user();
    $id = positive_id($_POST['id'] ?? null);
    $actual = decimal_input($_POST['actual_amount'] ?? '0', EV_MONEY_MAX_CENTS, true);
    $inventoryId = null;

    in_transaction(function (PDO $pdo) use ($actor, $id, $actual, &$inventoryId): void {
        $select = $pdo->prepare(
            'SELECT id, name, quantity, unit, status FROM shopping WHERE id = ? FOR UPDATE'
        );
        $select->bindValue(1, $id, PDO::PARAM_INT);
        $select->execute();
        $shopping = $select->fetch();
        if (!is_array($shopping)) {
            action_failure('Alışveriş kaydı bulunamadı.');
        }
        if ((string)$shopping['status'] !== 'pending') {
            action_failure('Bu alışveriş kaydı daha önce satın alındı.');
        }

        $inventorySelect = $pdo->prepare(
            'SELECT id, quantity, unit FROM inventory WHERE name = ? LIMIT 1 FOR UPDATE'
        );
        $inventorySelect->bindValue(1, (string)$shopping['name'], PDO::PARAM_STR);
        $inventorySelect->execute();
        $inventory = $inventorySelect->fetch();
        if (is_array($inventory)) {
            if (normalize_product((string)$inventory['unit']) !== normalize_product((string)$shopping['unit'])) {
                action_failure('Ürünün stok ve alışveriş birimleri farklı. Satın almadan önce aynı birimle yeni alışveriş kaydı oluşturun.');
            }
            if ((float)$inventory['quantity'] + (float)$shopping['quantity'] > 999999.0) {
                action_failure('Stok miktarı üst sınırı aşıyor.');
            }
            $updateInventory = $pdo->prepare('UPDATE inventory SET quantity = quantity + ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $updateInventory->bindValue(1, (string)$shopping['quantity'], PDO::PARAM_STR);
            $updateInventory->bindValue(2, (int)$inventory['id'], PDO::PARAM_INT);
            $updateInventory->execute();
            $inventoryId = (int)$inventory['id'];
        } else {
            $insertInventory = $pdo->prepare(
                'INSERT INTO inventory (name, quantity, unit, min_quantity, created_by) VALUES (?, ?, ?, ?, ?)'
            );
            $insertInventory->bindValue(1, (string)$shopping['name'], PDO::PARAM_STR);
            $insertInventory->bindValue(2, (string)$shopping['quantity'], PDO::PARAM_STR);
            $insertInventory->bindValue(3, (string)$shopping['unit'], PDO::PARAM_STR);
            $insertInventory->bindValue(4, '0.00', PDO::PARAM_STR);
            $insertInventory->bindValue(5, (int)$actor['id'], PDO::PARAM_INT);
            $insertInventory->execute();
            $inventoryId = (int)$pdo->lastInsertId();
        }

        if ((float)$actual > 0.0) {
            $expense = $pdo->prepare(
                'INSERT INTO expenses (title, category, amount, expense_date, paid_by, visibility, source, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $expense->bindValue(1, (string)$shopping['name'], PDO::PARAM_STR);
            $expense->bindValue(2, 'Market', PDO::PARAM_STR);
            $expense->bindValue(3, $actual, PDO::PARAM_STR);
            $expense->bindValue(4, today(), PDO::PARAM_STR);
            $expense->bindValue(5, (int)$actor['id'], PDO::PARAM_INT);
            $expense->bindValue(6, 'shared', PDO::PARAM_STR);
            $expense->bindValue(7, 'shopping', PDO::PARAM_STR);
            $expense->bindValue(8, (int)$actor['id'], PDO::PARAM_INT);
            $expense->execute();
        }

        $updateShopping = $pdo->prepare(
            'UPDATE shopping SET status = ?, inventory_id = ?, bought_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $updateShopping->bindValue(1, 'bought', PDO::PARAM_STR);
        $updateShopping->bindValue(2, $inventoryId, PDO::PARAM_INT);
        $updateShopping->bindValue(3, $id, PDO::PARAM_INT);
        $updateShopping->execute();
    });

    action_audit('shopping_buy', 'id=' . $id);
    action_success('shopping', 'Alışveriş satın alındı; stok güncellendi.');
}

function action_shopping_delete(): void
{
    $actor = require_user();
    $id = positive_id($_POST['id'] ?? null);
    $row = one('SELECT id, created_by FROM shopping WHERE id = ? LIMIT 1', [$id]);
    if ($row === null) {
        action_failure('Alışveriş kaydı bulunamadı.');
    }
    if ((string)$actor['role'] !== 'admin' && (int)$row['created_by'] !== (int)$actor['id']) {
        deny_request(403);
    }
    q('DELETE FROM shopping WHERE id = ?', [$id]);
    action_audit('shopping_delete', 'id=' . $id);
    action_success('shopping', 'Alışveriş kaydı silindi.');
}

function action_inventory_add(): void
{
    $actor = require_user();
    $name = text_input($_POST['name'] ?? null, 120, true, 'Stok adı zorunludur.');
    $quantity = decimal_input($_POST['quantity'] ?? '0', EV_QTY_MAX_CENTS, true);
    $unit = text_input($_POST['unit'] ?? null, 20, true, 'Birim zorunludur.');
    $minimum = decimal_input($_POST['min_quantity'] ?? '0', EV_QTY_MAX_CENTS, true);
    q(
        'INSERT INTO inventory (name, quantity, unit, min_quantity, created_by) VALUES (?, ?, ?, ?, ?)',
        [$name, $quantity, $unit, $minimum, (int)$actor['id']]
    );
    $id = (int)db()->lastInsertId();
    action_audit('inventory_add', 'id=' . $id);
    action_success('inventory', 'Stok kaydı eklendi.');
}

function action_inventory_update(): void
{
    require_user();
    $id = positive_id($_POST['id'] ?? null);
    $quantity = decimal_input($_POST['quantity'] ?? null, EV_QTY_MAX_CENTS, true);
    $minimum = decimal_input($_POST['min_quantity'] ?? '0', EV_QTY_MAX_CENTS, true);
    if (one('SELECT id FROM inventory WHERE id = ? LIMIT 1', [$id]) === null) {
        action_failure('Stok kaydı bulunamadı.');
    }
    q('UPDATE inventory SET quantity = ?, min_quantity = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?', [$quantity, $minimum, $id]);
    action_audit('inventory_update', 'id=' . $id);
    action_success('inventory', 'Stok güncellendi.');
}

function action_inventory_to_shopping(): void
{
    $actor = require_user();
    $id = positive_id($_POST['id'] ?? null);
    $added = false;
    in_transaction(function (PDO $pdo) use ($actor, $id, &$added): void {
        $select = $pdo->prepare('SELECT id, name, quantity, unit, min_quantity FROM inventory WHERE id = ? FOR UPDATE');
        $select->bindValue(1, $id, PDO::PARAM_INT);
        $select->execute();
        $inventory = $select->fetch();
        if (!is_array($inventory)) {
            action_failure('Stok kaydı bulunamadı.');
        }
        if ((float)$inventory['quantity'] >= (float)$inventory['min_quantity']) {
            action_failure('Bu stok henüz eşik altında değil.');
        }
        $pending = $pdo->prepare('SELECT id FROM shopping WHERE status = ? AND name = ? LIMIT 1');
        $pending->execute(['pending', (string)$inventory['name']]);
        if ($pending->fetch() !== false) {
            action_failure('Bu ürün alışveriş listesinde zaten var.');
        }
        $needed = max((float)$inventory['min_quantity'] - (float)$inventory['quantity'], 1.0);
        $insert = $pdo->prepare(
            'INSERT INTO shopping (name, quantity, unit, estimated_price, status, inventory_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([
            (string)$inventory['name'],
            number_format($needed, 2, '.', ''),
            (string)$inventory['unit'],
            '0.00',
            'pending',
            (int)$inventory['id'],
            (int)$actor['id'],
        ]);
        $added = true;
    });
    action_audit('inventory_to_shopping', 'id=' . $id);
    action_success('inventory', $added ? 'Eksik ürün alışverişe eklendi.' : 'Ürün zaten alışverişte.');
}

function action_inventory_delete(): void
{
    $actor = require_user();
    $id = positive_id($_POST['id'] ?? null);
    $row = one('SELECT id, created_by FROM inventory WHERE id = ? LIMIT 1', [$id]);
    if ($row === null) {
        action_failure('Stok kaydı bulunamadı.');
    }
    if ((string)$actor['role'] !== 'admin' && (int)$row['created_by'] !== (int)$actor['id']) {
        deny_request(403);
    }
    q('DELETE FROM inventory WHERE id = ?', [$id]);
    action_audit('inventory_delete', 'id=' . $id);
    action_success('inventory', 'Stok kaydı silindi.');
}

function meal_ingredients(): array
{
    $raw = $_POST['ingredients'] ?? '';
    if (!is_string($raw)) {
        throw new EvInputException('Malzeme listesi geçersiz.');
    }
    $raw = str_replace(["\r\n", "\r"], "\n", trim($raw));
    if ($raw === '') {
        return [];
    }
    $lines = explode("\n", $raw);
    if (count($lines) > 30) {
        throw new EvInputException('En fazla 30 malzeme yazabilirsiniz.');
    }
    $result = [];
    foreach ($lines as $line) {
        $item = text_input($line, 120, true, 'Her malzeme satırı geçerli olmalıdır.');
        $result[] = $item;
    }
    return $result;
}

function action_meal_add(): void
{
    $actor = require_user();
    $mealDate = text_input($_POST['meal_date'] ?? null, 10, true, 'Yemek tarihi geçersiz.');
    if (!valid_date($mealDate)) {
        throw new EvInputException('Yemek tarihi geçersiz.');
    }
    $slot = post_enum('slot', ['breakfast', 'lunch', 'dinner'], 'Öğün seçimi geçersiz.');
    $name = text_input($_POST['name'] ?? null, 160, true, 'Yemek adı zorunludur.');
    $ingredients = meal_ingredients();
    q(
        'INSERT INTO meals (meal_date, slot, name, ingredients, created_by) VALUES (?, ?, ?, ?, ?)',
        [$mealDate, $slot, $name, $ingredients === [] ? null : implode("\n", $ingredients), (int)$actor['id']]
    );
    $id = (int)db()->lastInsertId();
    action_audit('meal_add', 'id=' . $id);
    action_success('meals', 'Yemek planına eklendi.');
}

function action_meal_to_shopping(): void
{
    $actor = require_user();
    $id = positive_id($_POST['id'] ?? null);
    $added = 0;
    in_transaction(function (PDO $pdo) use ($actor, $id, &$added): void {
        $mealStatement = $pdo->prepare('SELECT id, ingredients FROM meals WHERE id = ? FOR UPDATE');
        $mealStatement->bindValue(1, $id, PDO::PARAM_INT);
        $mealStatement->execute();
        $meal = $mealStatement->fetch();
        if (!is_array($meal)) {
            action_failure('Yemek kaydı bulunamadı.');
        }
        $ingredients = $meal['ingredients'] === null ? [] : explode("\n", (string)$meal['ingredients']);
        foreach ($ingredients as $ingredient) {
            $name = trim($ingredient);
            if ($name === '') {
                continue;
            }
            $inventory = $pdo->prepare('SELECT id FROM inventory WHERE name = ? AND quantity > 0 LIMIT 1');
            $inventory->execute([$name]);
            if ($inventory->fetch() !== false) {
                continue;
            }
            // Lock the pending rows while comparing normalized names so two
            // simultaneous meal transfers cannot create the same product.
            $pendingRows = $pdo->query("SELECT name FROM shopping WHERE status = 'pending' FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
            $normalized = normalize_product($name);
            $duplicate = false;
            foreach ($pendingRows as $pendingName) {
                if (normalize_product((string)$pendingName) === $normalized) {
                    $duplicate = true;
                    break;
                }
            }
            if ($duplicate) {
                continue;
            }
            $insert = $pdo->prepare(
                'INSERT INTO shopping (name, quantity, unit, estimated_price, status, created_by) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([$name, '1.00', 'adet', '0.00', 'pending', (int)$actor['id']]);
            $added++;
        }
    });
    action_audit('meal_to_shopping', 'id=' . $id . ';count=' . $added);
    action_success('meals', $added > 0 ? $added . ' eksik malzeme alışverişe eklendi.' : 'Eksik malzeme bulunmadı.');
}

function action_meal_delete(): void
{
    $actor = require_user();
    $id = positive_id($_POST['id'] ?? null);
    $row = one('SELECT id, created_by FROM meals WHERE id = ? LIMIT 1', [$id]);
    if ($row === null) {
        action_failure('Yemek kaydı bulunamadı.');
    }
    if ((string)$actor['role'] !== 'admin' && (int)$row['created_by'] !== (int)$actor['id']) {
        deny_request(403);
    }
    q('DELETE FROM meals WHERE id = ?', [$id]);
    action_audit('meal_delete', 'id=' . $id);
    action_success('meals', 'Yemek planı kaydı silindi.');
}

function action_event_add(): void
{
    $actor = require_user();
    $title = text_input($_POST['title'] ?? null, 160, true, 'Etkinlik başlığı zorunludur.');
    $date = text_input($_POST['event_date'] ?? null, 10, true, 'Etkinlik tarihi geçersiz.');
    if (!valid_date($date)) {
        throw new EvInputException('Etkinlik tarihi geçersiz.');
    }
    $kind = post_enum('kind', ['appointment', 'birthday', 'other'], 'Etkinlik türü geçersiz.');
    $notes = text_input($_POST['notes'] ?? null, 5000, false, 'Etkinlik notu geçersiz.');
    q(
        'INSERT INTO events (title, event_date, kind, notes, created_by) VALUES (?, ?, ?, ?, ?)',
        [$title, $date, $kind, $notes !== '' ? $notes : null, (int)$actor['id']]
    );
    $id = (int)db()->lastInsertId();
    action_audit('event_add', 'id=' . $id);
    action_success('calendar', 'Etkinlik eklendi.');
}

function action_event_delete(): void
{
    $actor = require_user();
    $id = positive_id($_POST['id'] ?? null);
    $row = one('SELECT id, created_by FROM events WHERE id = ? LIMIT 1', [$id]);
    if ($row === null) {
        action_failure('Etkinlik bulunamadı.');
    }
    if ((string)$actor['role'] !== 'admin' && (int)$row['created_by'] !== (int)$actor['id']) {
        deny_request(403);
    }
    q('DELETE FROM events WHERE id = ?', [$id]);
    action_audit('event_delete', 'id=' . $id);
    action_success('calendar', 'Etkinlik silindi.');
}

function action_bill_add(): void
{
    $actor = require_user();
    $title = text_input($_POST['title'] ?? null, 160, true, 'Fatura başlığı zorunludur.');
    $amount = decimal_input($_POST['amount'] ?? null, EV_MONEY_MAX_CENTS);
    $dueDate = text_input($_POST['due_date'] ?? null, 10, true, 'Son ödeme tarihi geçersiz.');
    if (!valid_date($dueDate)) {
        throw new EvInputException('Son ödeme tarihi geçersiz.');
    }
    q(
        'INSERT INTO bills (title, amount, due_date, status, created_by) VALUES (?, ?, ?, ?, ?)',
        [$title, $amount, $dueDate, 'pending', (int)$actor['id']]
    );
    $id = (int)db()->lastInsertId();
    action_audit('bill_add', 'id=' . $id);
    action_success('bills', 'Fatura eklendi.');
}

function action_bill_pay(): void
{
    $actor = require_user();
    $id = positive_id($_POST['id'] ?? null);
    $expenseId = null;
    in_transaction(function (PDO $pdo) use ($actor, $id, &$expenseId): void {
        $select = $pdo->prepare('SELECT id, title, amount, due_date, status FROM bills WHERE id = ? FOR UPDATE');
        $select->bindValue(1, $id, PDO::PARAM_INT);
        $select->execute();
        $bill = $select->fetch();
        if (!is_array($bill)) {
            action_failure('Fatura bulunamadı.');
        }
        if ((string)$bill['status'] !== 'pending') {
            action_failure('Bu fatura daha önce ödendi.');
        }
        $expense = $pdo->prepare(
            'INSERT INTO expenses (title, category, amount, expense_date, paid_by, visibility, source, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $expense->execute([
            (string)$bill['title'],
            'Faturalar',
            (string)$bill['amount'],
            today(),
            (int)$actor['id'],
            'shared',
            'bill',
            (int)$actor['id'],
        ]);
        $expenseId = (int)$pdo->lastInsertId();
        $update = $pdo->prepare(
            'UPDATE bills SET status = ?, paid_by = ?, expense_id = ?, paid_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $update->execute(['paid', (int)$actor['id'], $expenseId, $id]);
    });
    action_audit('bill_pay', 'id=' . $id . ';expense=' . (int)$expenseId);
    action_success('bills', 'Fatura ödendi ve ortak gidere işlendi.');
}

function action_bill_delete(): void
{
    $actor = require_user();
    if ((string)$actor['role'] !== 'admin') {
        // Contract permits owner/admin deletion, but payment records are
        // retained and only admins may remove pending bills from shared data.
        $id = positive_id($_POST['id'] ?? null);
        $row = one('SELECT id, status, created_by FROM bills WHERE id = ? LIMIT 1', [$id]);
        if ($row === null) {
            action_failure('Fatura bulunamadı.');
        }
        if ((string)$row['status'] !== 'pending') {
            action_failure('Ödenmiş fatura silinemez.');
        }
        if ((int)$row['created_by'] !== (int)$actor['id']) {
            deny_request(403);
        }
        q('DELETE FROM bills WHERE id = ?', [$id]);
        action_audit('bill_delete', 'id=' . $id);
        action_success('bills', 'Fatura silindi.');
    }

    $id = positive_id($_POST['id'] ?? null);
    $row = one('SELECT id, status FROM bills WHERE id = ? LIMIT 1', [$id]);
    if ($row === null) {
        action_failure('Fatura bulunamadı.');
    }
    if ((string)$row['status'] !== 'pending') {
        action_failure('Ödenmiş fatura silinemez.');
    }
    q('DELETE FROM bills WHERE id = ?', [$id]);
    action_audit('bill_delete', 'id=' . $id);
    action_success('bills', 'Fatura silindi.');
}

function action_maintenance_add(): void
{
    $actor = require_user();
    $title = text_input($_POST['title'] ?? null, 160, true, 'Bakım başlığı zorunludur.');
    $dueDate = text_input($_POST['due_date'] ?? null, 10, true, 'Bakım tarihi geçersiz.');
    if (!valid_date($dueDate)) {
        throw new EvInputException('Bakım tarihi geçersiz.');
    }
    $notes = text_input($_POST['notes'] ?? null, 5000, false, 'Bakım notu geçersiz.');
    q(
        'INSERT INTO maintenance (title, due_date, notes, status, created_by) VALUES (?, ?, ?, ?, ?)',
        [$title, $dueDate, $notes !== '' ? $notes : null, 'pending', (int)$actor['id']]
    );
    $id = (int)db()->lastInsertId();
    action_audit('maintenance_add', 'id=' . $id);
    action_success('maintenance', 'Bakım kaydı eklendi.');
}

function action_maintenance_done(): void
{
    $actor = require_user();
    $id = positive_id($_POST['id'] ?? null);
    $row = one('SELECT id, created_by, status FROM maintenance WHERE id = ? LIMIT 1', [$id]);
    if ($row === null) {
        action_failure('Bakım kaydı bulunamadı.');
    }
    if ((string)$actor['role'] !== 'admin' && (int)$row['created_by'] !== (int)$actor['id']) {
        deny_request(403);
    }
    q('UPDATE maintenance SET status = ?, completed_at = CURRENT_TIMESTAMP WHERE id = ?', ['done', $id]);
    action_audit('maintenance_done', 'id=' . $id);
    action_success('maintenance', 'Bakım tamamlandı.');
}

function action_maintenance_delete(): void
{
    $actor = require_user();
    $id = positive_id($_POST['id'] ?? null);
    $row = one('SELECT id, created_by FROM maintenance WHERE id = ? LIMIT 1', [$id]);
    if ($row === null) {
        action_failure('Bakım kaydı bulunamadı.');
    }
    if ((string)$actor['role'] !== 'admin' && (int)$row['created_by'] !== (int)$actor['id']) {
        deny_request(403);
    }
    q('DELETE FROM maintenance WHERE id = ?', [$id]);
    action_audit('maintenance_delete', 'id=' . $id);
    action_success('maintenance', 'Bakım kaydı silindi.');
}

function action_member_add(): void
{
    $actor = require_user();
    if ((string)$actor['role'] !== 'admin') {
        deny_request(403);
    }
    $name = text_input($_POST['name'] ?? null, 80, true, 'Üye adı zorunludur.');
    $username = text_input($_POST['username'] ?? null, 50, true, 'Kullanıcı adı zorunludur.');
    if (preg_match('/\s/u', $username) === 1) {
        throw new EvInputException('Kullanıcı adı boşluk içeremez.');
    }
    $password = $_POST['password'] ?? null;
    if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
        throw new EvInputException('Parola 12-72 bayt arasında olmalıdır.');
    }
    $role = post_enum('role', ['admin', 'member'], 'Rol geçersiz.');
    try {
        q(
            'INSERT INTO users (name, username, password_hash, role, active, auth_version) VALUES (?, ?, ?, ?, ?, ?)',
            [$name, $username, password_hash($password, PASSWORD_DEFAULT), $role, 1, 1]
        );
    } catch (PDOException $exception) {
        log_internal_error($exception);
        throw new EvInputException('Bu kullanıcı adı kullanılamıyor.');
    }
    $id = (int)db()->lastInsertId();
    action_audit('member_add', 'id=' . $id);
    action_success('members', 'Üye eklendi.');
}

function action_member_toggle(): void
{
    $actor = require_user();
    if ((string)$actor['role'] !== 'admin') {
        deny_request(403);
    }
    $id = positive_id($_POST['id'] ?? null);
    if ($id === (int)$actor['id']) {
        action_failure('Kendi hesabınızı devre dışı bırakamazsınız.');
    }
    $currentlyActive = false;
    in_transaction(function (PDO $pdo) use ($actor, $id, &$currentlyActive): void {
        // Lock every admin in a consistent order, then revalidate the actor:
        // a request waiting here may itself have been disabled by another admin.
        $admins = $pdo->query("SELECT id, active, role, auth_version FROM users WHERE role = 'admin' ORDER BY id FOR UPDATE")->fetchAll();
        $liveActor = null;
        $activeAdmins = 0;
        foreach ($admins as $admin) {
            if ((int)$admin['active'] === 1) { $activeAdmins++; }
            if ((int)$admin['id'] === (int)$actor['id']) { $liveActor = $admin; }
        }
        if ($liveActor === null || (int)$liveActor['active'] !== 1 || (int)$liveActor['auth_version'] !== (int)$actor['auth_version']) {
            throw new EvForbiddenException();
        }
        $statement = $pdo->prepare('SELECT id, active, role FROM users WHERE id = ? FOR UPDATE');
        $statement->execute([$id]);
        $target = $statement->fetch();
        if (!is_array($target)) { action_failure('Üye bulunamadı.'); }
        $currentlyActive = (int)$target['active'] === 1;
        if ($currentlyActive && (string)$target['role'] === 'admin' && $activeAdmins <= 1) {
            action_failure('Son aktif yönetici devre dışı bırakılamaz.');
        }
        $update = $pdo->prepare('UPDATE users SET active = ?, auth_version = auth_version + 1 WHERE id = ?');
        $update->execute([$currentlyActive ? 0 : 1, $id]);
    });
    action_audit('member_toggle', 'id=' . $id);
    action_success('members', $currentlyActive ? 'Üye devre dışı bırakıldı.' : 'Üye yeniden etkinleştirildi.');
}

function action_member_reset(): void
{
    $actor = require_user();
    if ((string)$actor['role'] !== 'admin') {
        deny_request(403);
    }
    $id = positive_id($_POST['id'] ?? null);
    $password = $_POST['password'] ?? null;
    if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
        throw new EvInputException('Parola 12-72 bayt arasında olmalıdır.');
    }
    if (one('SELECT id FROM users WHERE id = ? LIMIT 1', [$id]) === null) {
        action_failure('Üye bulunamadı.');
    }
    q('UPDATE users SET password_hash = ?, auth_version = auth_version + 1 WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    action_audit('member_reset', 'id=' . $id);
    action_success('members', 'Üye parolası yenilendi.');
}

function action_profile_password(): void
{
    $actor = require_user();
    $current = $_POST['current_password'] ?? null;
    $new = $_POST['new_password'] ?? null;
    if (!is_string($current) || !is_string($new) || strlen($current) > 72 || strlen($new) < 12 || strlen($new) > 72) {
        throw new EvInputException('Yeni parola 12-72 bayt arasında olmalıdır.');
    }
    $row = one('SELECT password_hash, auth_version FROM users WHERE id = ? LIMIT 1', [(int)$actor['id']]);
    if ($row === null || !password_verify($current, (string)$row['password_hash'])) {
        action_failure('Mevcut parola geçersiz.');
    }
    $newVersion = (int)$row['auth_version'] + 1;
    q('UPDATE users SET password_hash = ?, auth_version = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $newVersion, (int)$actor['id']]);
    $_SESSION['auth_version'] = $newVersion;
    $_SESSION['last_activity'] = time();
    action_audit('profile_password');
    action_success('profile', 'Parolanız değiştirildi.');
}

function csv_safe_cell(string $value): string
{
    $first = $value[0] ?? '';
    if (in_array($first, ['=', '+', '-', '@', "\t", "\r", "\n"], true)) {
        return "'" . $value;
    }
    return $value;
}

function action_export_csv(): never
{
    require_user();
    $month = text_input($_POST['month'] ?? null, 7, true, 'Ay seçimi geçersiz.');
    [$first, $next] = month_range($month);
    [$visibilitySql, $visibilityParams] = visible_expense_sql();
    $rows = all(
        "SELECT e.title, e.category, e.amount, e.expense_date, COALESCE(u.name, '') AS paid_by, e.visibility
         FROM expenses e LEFT JOIN users u ON u.id = e.paid_by
         WHERE e.expense_date >= ? AND e.expense_date < ? AND {$visibilitySql}
         ORDER BY e.expense_date ASC, e.id ASC",
        array_merge([$first, $next], $visibilityParams)
    );
    action_audit('export_csv', 'count=' . count($rows));
    if (!headers_sent()) {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="ev-gider-' . preg_replace('/[^0-9-]/', '', $month) . '.csv"');
        header('Cache-Control: no-store');
    }
    echo "\xEF\xBB\xBF";
    $output = fopen('php://output', 'wb');
    if ($output === false) {
        exit;
    }
    fputcsv($output, ['Başlık', 'Kategori', 'Tutar', 'Tarih', 'Ödeyen', 'Görünürlük']);
    foreach ($rows as $row) {
        fputcsv($output, [
            csv_safe_cell((string)$row['title']),
            csv_safe_cell((string)$row['category']),
            csv_safe_cell((string)$row['amount']),
            csv_safe_cell((string)$row['expense_date']),
            csv_safe_cell((string)$row['paid_by']),
            csv_safe_cell((string)$row['visibility']),
        ]);
    }
    fclose($output);
    exit;
}

/**
 * Dispatch the non-authenticated POST actions. The caller may invoke this
 * after handle_auth(); login/logout are deliberately ignored here.
 */
function handle_action(): void
{
    $action = $_POST['action'] ?? null;
    if (!is_string($action) || $action === '') {
        deny_request(400);
    }
    if ($action === 'login' || $action === 'logout') {
        return;
    }

    $defaults = [
        'task_add' => 'tasks',
        'task_status' => 'tasks',
        'task_delete' => 'tasks',
        'expense_add' => 'expenses',
        'expense_delete' => 'expenses',
        'budget_set' => 'expenses',
        'shopping_add' => 'shopping',
        'shopping_buy' => 'shopping',
        'shopping_delete' => 'shopping',
        'inventory_add' => 'inventory',
        'inventory_update' => 'inventory',
        'inventory_to_shopping' => 'inventory',
        'inventory_delete' => 'inventory',
        'meal_add' => 'meals',
        'meal_to_shopping' => 'meals',
        'meal_delete' => 'meals',
        'event_add' => 'calendar',
        'event_delete' => 'calendar',
        'bill_add' => 'bills',
        'bill_pay' => 'bills',
        'bill_delete' => 'bills',
        'maintenance_add' => 'maintenance',
        'maintenance_done' => 'maintenance',
        'maintenance_delete' => 'maintenance',
        'member_add' => 'members',
        'member_toggle' => 'members',
        'member_reset' => 'members',
        'profile_password' => 'profile',
        'export_csv' => 'reports',
    ];
    if (!array_key_exists($action, $defaults)) {
        deny_request(400);
    }

    require_user();
    verify_csrf();
    $defaultPage = $defaults[$action];
    try {
        switch ($action) {
            case 'task_add': action_task_add(); break;
            case 'task_status': action_task_status(); break;
            case 'task_delete': action_task_delete(); break;
            case 'expense_add': action_expense_add(); break;
            case 'expense_delete': action_expense_delete(); break;
            case 'budget_set': action_budget_set(); break;
            case 'shopping_add': action_shopping_add(); break;
            case 'shopping_buy': action_shopping_buy(); break;
            case 'shopping_delete': action_shopping_delete(); break;
            case 'inventory_add': action_inventory_add(); break;
            case 'inventory_update': action_inventory_update(); break;
            case 'inventory_to_shopping': action_inventory_to_shopping(); break;
            case 'inventory_delete': action_inventory_delete(); break;
            case 'meal_add': action_meal_add(); break;
            case 'meal_to_shopping': action_meal_to_shopping(); break;
            case 'meal_delete': action_meal_delete(); break;
            case 'event_add': action_event_add(); break;
            case 'event_delete': action_event_delete(); break;
            case 'bill_add': action_bill_add(); break;
            case 'bill_pay': action_bill_pay(); break;
            case 'bill_delete': action_bill_delete(); break;
            case 'maintenance_add': action_maintenance_add(); break;
            case 'maintenance_done': action_maintenance_done(); break;
            case 'maintenance_delete': action_maintenance_delete(); break;
            case 'member_add': action_member_add(); break;
            case 'member_toggle': action_member_toggle(); break;
            case 'member_reset': action_member_reset(); break;
            case 'profile_password': action_profile_password(); break;
            case 'export_csv': action_export_csv(); break;
        }
    } catch (EvInputException $exception) {
        action_failure_redirect($defaultPage, $exception->getMessage());
    } catch (EvForbiddenException $exception) {
        deny_request(403);
    } catch (Throwable $exception) {
        log_internal_error($exception);
        action_failure_redirect($defaultPage, 'İşlem gerçekleştirilemedi.');
    }
}
