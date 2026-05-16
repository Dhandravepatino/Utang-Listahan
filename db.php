<?php
// ============================================================
//  db.php — Database connection & helper functions
// ============================================================

$db_file = __DIR__ . '/utang.db';
$pdo = new PDO("sqlite:$db_file");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// -- Create Tables if not exist --
$pdo->exec("
    CREATE TABLE IF NOT EXISTS utang (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        pangalan   TEXT    NOT NULL,
        petsa      TEXT    NOT NULL,
        bayad      REAL    NOT NULL DEFAULT 0,
        nota       TEXT,
        created_at TEXT    DEFAULT (datetime('now','localtime'))
    );
    CREATE TABLE IF NOT EXISTS item (
        id       INTEGER PRIMARY KEY AUTOINCREMENT,
        utang_id INTEGER NOT NULL,
        produkto TEXT    NOT NULL,
        presyo   REAL    NOT NULL DEFAULT 0,
        qty      INTEGER NOT NULL DEFAULT 1,
        FOREIGN KEY(utang_id) REFERENCES utang(id) ON DELETE CASCADE
    );
");

// ── Get a single utang record with its items ──────────────
function getUtang(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare("SELECT * FROM utang WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;

    $iStmt = $pdo->prepare("SELECT * FROM item WHERE utang_id = ?");
    $iStmt->execute([$id]);
    $row['items']    = $iStmt->fetchAll(PDO::FETCH_ASSOC);
    $row['total']    = array_sum(array_map(fn($x) => $x['presyo'] * $x['qty'], $row['items']));
    $row['natitira'] = max(0, $row['total'] - $row['bayad']);
    $row['status']   = $row['natitira'] <= 0
                        ? 'bayad'
                        : ($row['bayad'] > 0 ? 'partial' : 'hindi pa');
    return $row;
}

// ── Get all utang records ─────────────────────────────────
function getAllUtang(PDO $pdo): array {
    $ids = $pdo->query("SELECT id FROM utang ORDER BY created_at DESC")
               ->fetchAll(PDO::FETCH_COLUMN);
    return array_values(array_filter(array_map(fn($id) => getUtang($pdo, $id), $ids)));
}

// ── Format number as Philippine Peso ─────────────────────
function peso(float $n): string {
    return '₱' . number_format($n, 2);
}
