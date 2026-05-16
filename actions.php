<?php
// ============================================================
//  actions.php — Handles POST form submissions (save / delete)
// ============================================================

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$action = $_POST['action'] ?? '';

// ── Save (Add or Edit) ────────────────────────────────────
if ($action === 'save') {
    $pangalan = trim($_POST['pangalan'] ?? '');
    $petsa    = $_POST['petsa']    ?? date('Y-m-d');
    $bayad    = floatval($_POST['bayad']  ?? 0);
    $nota     = trim($_POST['nota']   ?? '');
    $id       = intval($_POST['id']   ?? 0);

    $produkto = $_POST['produkto'] ?? [];
    $presyo   = $_POST['presyo']   ?? [];
    $qty      = $_POST['qty']      ?? [];

    if ($pangalan !== '' && count($produkto) > 0) {
        if ($id) {
            // Update existing
            $pdo->prepare("UPDATE utang SET pangalan=?, petsa=?, bayad=?, nota=? WHERE id=?")
                ->execute([$pangalan, $petsa, $bayad, $nota, $id]);
            $pdo->prepare("DELETE FROM item WHERE utang_id=?")->execute([$id]);
        } else {
            // Insert new
            $pdo->prepare("INSERT INTO utang (pangalan, petsa, bayad, nota) VALUES (?, ?, ?, ?)")
                ->execute([$pangalan, $petsa, $bayad, $nota]);
            $id = (int) $pdo->lastInsertId();
        }

        // Insert items
        $stmt = $pdo->prepare("INSERT INTO item (utang_id, produkto, presyo, qty) VALUES (?, ?, ?, ?)");
        foreach ($produkto as $k => $p) {
            $p = trim($p);
            if ($p !== '') {
                $stmt->execute([
                    $id,
                    $p,
                    floatval($presyo[$k] ?? 0),
                    max(1, intval($qty[$k]   ?? 1)),
                ]);
            }
        }
    }

    header("Location: index.php");
    exit;
}

// ── Delete ────────────────────────────────────────────────
if ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        $pdo->prepare("DELETE FROM utang WHERE id=?")->execute([$id]);
    }
    header("Location: index.php");
    exit;
}

// Fallback
header("Location: index.php");
exit;
