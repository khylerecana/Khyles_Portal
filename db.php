<?php
date_default_timezone_set('Asia/Manila');

function config(): array
{
    static $c;
    return $c ??= require __DIR__ . '/config.php';
}

function db(): PDO
{
    static $pdo;
    return $pdo ??= new PDO(config()['db_dsn'], config()['db_user'], config()['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

function load_purchases(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT oi.id AS item_id, n.id, n.title, oi.price, n.filename, n.thumbnail,
                o.id AS order_no, o.created_at, (oi.downloaded_at IS NOT NULL) AS downloaded
         FROM order_items oi
         JOIN orders o ON o.id = oi.order_id
         JOIN notes n  ON n.id = oi.note_id
         WHERE o.user_id = ?
         ORDER BY o.created_at DESC, oi.id'
    );
    $stmt->execute([$userId]);

    return array_map(function ($r) {
        $t = strtotime($r['created_at']);
        return $r + [
            'order_id'      => 'O' . str_pad($r['order_no'], 3, '0', STR_PAD_LEFT),
            'purchase_date' => date('Y-m-d H:i:s', $t),
            'order_date'    => date('l, F d, Y', $t),
            'order_time'    => date('h:i:s A', $t),
        ];
    }, $stmt->fetchAll());
}
