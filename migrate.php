<?php
// One-time migration: seeds the PDF notes and imports
// users + their orders from users.json into PostgreSQL.
//
// Run from the project folder (not in the browser):
//   C:\xampp\php\php.exe migrate.php
//
// Safe to run again: existing rows are skipped or updated.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this from the command line.\n");
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Product.inc.php';
require_once __DIR__ . '/PDFNotes.inc.php';

$pdo = db();

// 1. Tables must already exist (created in pgAdmin from your schema)
foreach (['users', 'notes', 'orders', 'order_items'] as $t) {
    if (!$pdo->query("SELECT to_regclass('public.$t')")->fetchColumn()) {
        fwrite(STDERR, "Table '$t' is missing. Create the tables first.\n");
        exit(1);
    }
}

$pdo->beginTransaction();
try {
    // 2. Notes (from the array inside PDFNotes)
    $notes = (new PDFNotes('', '', 0))->getAllNotes();
    $stmt = $pdo->prepare(
        'INSERT INTO notes (id, title, category, description, price, author, thumbnail, filename, available)
         VALUES (:id, :title, :category, :description, :price, :author, :thumbnail, :filename, :available)
         ON CONFLICT (id) DO UPDATE SET
            title = EXCLUDED.title, category = EXCLUDED.category, description = EXCLUDED.description,
            price = EXCLUDED.price, author = EXCLUDED.author, thumbnail = EXCLUDED.thumbnail,
            filename = EXCLUDED.filename, available = EXCLUDED.available'
    );
    foreach ($notes as $n) {
        $stmt->bindValue(':id', $n['id']);
        $stmt->bindValue(':title', $n['title']);
        $stmt->bindValue(':category', $n['category']);
        $stmt->bindValue(':description', $n['description']);
        $stmt->bindValue(':price', $n['price']);
        $stmt->bindValue(':author', $n['author']);
        $stmt->bindValue(':thumbnail', $n['thumbnail']);
        $stmt->bindValue(':filename', $n['filename']);
        $stmt->bindValue(':available', $n['available'], PDO::PARAM_BOOL);
        $stmt->execute();
    }
    echo count($notes) . " notes seeded.\n";

    // 3. Users and orders from users.json
    $file  = __DIR__ . '/users.json';
    $users = file_exists($file) ? (json_decode(file_get_contents($file), true) ?? []) : [];

    $insUser = $pdo->prepare(
        'INSERT INTO users (id, fname, lname, email, password_hash, username, avatar, bio, created_at)
         VALUES (:id, :fname, :lname, :email, :hash, :username, :avatar, :bio, :created)
         ON CONFLICT (email) DO NOTHING'
    );
    $insOrder = $pdo->prepare(
        'INSERT INTO orders (id, user_id, email, fullname, total_price, created_at)
         VALUES (:id, :user_id, :email, :fullname, :total, :created)
         ON CONFLICT (id) DO NOTHING'
    );
    $insItem = $pdo->prepare(
        'INSERT INTO order_items (order_id, note_id, price, quantity)
         VALUES (:order_id, :note_id, :price, :qty)'
    );

    $userCount = $orderCount = 0;
    foreach ($users as $u) {
        $insUser->execute([
            ':id'       => $u['id'],
            ':fname'    => $u['fname'],
            ':lname'    => $u['lname'],
            ':email'    => $u['email'],
            ':hash'     => $u['password_hash'],
            ':username' => $u['username'] ?? '',
            ':avatar'   => $u['avatar'] ?? '',
            ':bio'      => $u['bio'] ?? '',
            ':created'  => $u['created_at'] ?? date('Y-m-d H:i:s'),
        ]);
        $userCount += $insUser->rowCount();

        foreach ($u['orders'] ?? [] as $o) {
            $orderId = (int) ltrim($o['order_id'], 'O');   // "O002" -> 2
            $insOrder->execute([
                ':id'       => $orderId,
                ':user_id'  => $u['id'],
                ':email'    => $o['email'],
                ':fullname' => $o['fullname'],
                ':total'    => $o['total_price'],
                ':created'  => $o['transaction_date'],
            ]);
            if ($insOrder->rowCount() === 0) {
                continue; // already imported on an earlier run
            }
            $orderCount++;
            foreach ($o['items'] as $item) {
                $insItem->execute([
                    ':order_id' => $orderId,
                    ':note_id'  => $item['id'],
                    ':price'    => $item['price'],
                    ':qty'      => $item['quantity'] ?? 1,
                ]);
            }
        }
    }

    // 4. We inserted explicit ids, so move the sequences past them
    foreach (['users', 'orders'] as $t) {
        $pdo->exec("SELECT setval(pg_get_serial_sequence('$t', 'id'), COALESCE((SELECT MAX(id) FROM $t), 1))");
    }

    $pdo->commit();
    echo "$userCount users and $orderCount orders imported.\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "Migration failed, nothing was changed: " . $e->getMessage() . "\n");
    exit(1);
}

echo "Done. You can now stop using users.json.\n";
