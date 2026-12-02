<?php
declare(strict_types=1);

/**
 * Populate a newly installed database with illustrative data.
 * The installer owns the surrounding transaction; this function does not
 * create tables, commit, log passwords, or return demo credentials.
 */
function seed_demo(PDO $pdo, int $adminId): void
{
    $insert = static function (string $sql, array $params = []) use ($pdo): PDOStatement {
        $statement = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $placeholder = is_int($key) ? $key + 1 : (str_starts_with((string)$key, ':') ? (string)$key : ':' . (string)$key);
            $type = $value === null ? PDO::PARAM_NULL : (is_int($value) ? PDO::PARAM_INT : (is_bool($value) ? PDO::PARAM_BOOL : PDO::PARAM_STR));
            $statement->bindValue($placeholder, $value, $type);
        }
        $statement->execute();
        return $statement;
    };

    $today = new DateTimeImmutable('today');
    $todayString = $today->format('Y-m-d');
    $currentMonth = $today->format('Y-m');

    // Random passwords are deliberately discarded; there is no fixed demo password.
    $insert('INSERT INTO users (name, username, password_hash, role, active, auth_version) VALUES (?, ?, ?, ?, ?, ?)', [
        'Deniz Örnek', 'deniz.ornek', password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), 'member', 1, 1,
    ]);
    $denizId = (int)$pdo->lastInsertId();
    $insert('INSERT INTO users (name, username, password_hash, role, active, auth_version) VALUES (?, ?, ?, ?, ?, ?)', [
        'Ece Örnek', 'ece.ornek', password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), 'member', 1, 1,
    ]);
    $eceId = (int)$pdo->lastInsertId();

    foreach ([
        ['Makarna', '2.00', 'paket', '1.00'],
        ['Süt', '1.00', 'litre', '2.00'],
        ['Deterjan', '1.00', 'şişe', '1.00'],
    ] as $item) {
        $insert('INSERT INTO inventory (name, quantity, unit, min_quantity, created_by) VALUES (?, ?, ?, ?, ?)', array_merge($item, [$adminId]));
    }
    $insert('INSERT INTO shopping (name, quantity, unit, estimated_price, status, created_by) VALUES (?, ?, ?, ?, ?, ?)', ['Zeytinyağı', '1.00', 'litre', '180.00', 'pending', $denizId]);
    $insert('INSERT INTO shopping (name, quantity, unit, estimated_price, status, created_by) VALUES (?, ?, ?, ?, ?, ?)', ['Ekmek', '2.00', 'adet', '40.00', 'pending', $eceId]);

    $insert('INSERT INTO tasks (title, description, assigned_to, priority, due_date, status, recurrence, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [
        'Haftalık alışveriş', 'Temel mutfak ihtiyaçlarını kontrol et.', $denizId, 'normal', $today->modify('+1 day')->format('Y-m-d'), 'pending', 'weekly', $adminId,
    ]);
    $insert('INSERT INTO tasks (title, description, assigned_to, priority, due_date, status, recurrence, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [
        'Çöpü çıkar', null, $eceId, 'low', $todayString, 'doing', 'none', $eceId,
    ]);
    $insert('INSERT INTO meals (meal_date, slot, name, ingredients, created_by) VALUES (?, ?, ?, ?, ?)', [$todayString, 'dinner', 'Fırında makarna', "Makarna\nDomates\nSoğan", $adminId]);
    $insert('INSERT INTO meals (meal_date, slot, name, ingredients, created_by) VALUES (?, ?, ?, ?, ?)', [$today->modify('+1 day')->format('Y-m-d'), 'lunch', 'Mercimek çorbası', "Mercimek\nSoğan\nHavuç", $denizId]);
    $insert('INSERT INTO events (title, event_date, kind, notes, created_by) VALUES (?, ?, ?, ?, ?)', ['Aile planlama akşamı', $today->modify('+2 day')->format('Y-m-d'), 'appointment', 'Haftalık ortak planı gözden geçir.', $adminId]);
    $insert('INSERT INTO events (title, event_date, kind, notes, created_by) VALUES (?, ?, ?, ?, ?)', ['Örnek doğum günü', $today->modify('+10 day')->format('Y-m-d'), 'birthday', null, $eceId]);
    $insert('INSERT INTO bills (title, amount, due_date, status, created_by) VALUES (?, ?, ?, ?, ?)', ['İnternet faturası', '450.00', $today->modify('+7 day')->format('Y-m-d'), 'pending', $adminId]);
    $insert('INSERT INTO expenses (title, category, amount, expense_date, paid_by, visibility, source, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', ['Haftalık market alışverişi', 'Market', '325.50', $todayString, $denizId, 'shared', 'demo', $adminId]);
    $insert('INSERT INTO expenses (title, category, amount, expense_date, paid_by, visibility, source, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', ['Kişisel örnek gider', 'Eğlence', '85.00', $todayString, $eceId, 'private', 'demo', $eceId]);
    $insert('INSERT INTO budgets (month, amount, updated_by) VALUES (?, ?, ?)', [$currentMonth, '5000.00', $adminId]);
    $insert('INSERT INTO maintenance (title, due_date, notes, status, created_by) VALUES (?, ?, ?, ?, ?)', ['Kombi kontrolü', $today->modify('+14 day')->format('Y-m-d'), 'Yıllık örnek kontrol kaydı.', 'pending', $adminId]);
}
