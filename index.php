<?php
// ============================================================
//  index.php — Listahan ng Utang (Main View)
// ============================================================

require_once __DIR__ . '/db.php';

// ── Read query params ─────────────────────────────────────
$search   = trim($_GET['q']      ?? '');
$filter   = $_GET['status']      ?? 'lahat';
$editId   = intval($_GET['edit'] ?? 0);
$editData = $editId ? getUtang($pdo, $editId) : null;
$showForm = isset($_GET['add'])  || $editId > 0;

// ── Fetch & filter records ────────────────────────────────
$all = getAllUtang($pdo);

$filtered = array_filter($all, function ($u) use ($search, $filter) {
    $matchName   = !$search || stripos($u['pangalan'], $search) !== false;
    $matchStatus = $filter === 'lahat' || $u['status'] === $filter;
    return $matchName && $matchStatus;
});

// ── Grand totals ──────────────────────────────────────────
$grandTotal    = array_sum(array_column($all, 'total'));
$grandBayad    = array_sum(array_column($all, 'bayad'));
$grandNatitira = array_sum(array_column($all, 'natitira'));

// ── Initial item count for JS ─────────────────────────────
$initItems = $editData['items'] ?? [['produkto' => '', 'presyo' => '', 'qty' => 1]];
?>
<!DOCTYPE html>
<html lang="fil">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>📒 Listahan ng Utang</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- ══ HEADER ══════════════════════════════════════════════ -->
<div class="header">
  <div class="header-inner">
    <h1>📒 Listahan ng Utang</h1>
    <p>Talaan ng mga dapat bayaran</p>

    <div class="summary-grid">
      <div class="summary-card">
        <div class="icon">💰</div>
        <div class="amount c-indigo"><?= peso($grandTotal) ?></div>
        <div class="lbl">Kabuuang Utang</div>
      </div>
      <div class="summary-card">
        <div class="icon">✅</div>
        <div class="amount c-green"><?= peso($grandBayad) ?></div>
        <div class="lbl">Naibayad Na</div>
      </div>
      <div class="summary-card">
        <div class="icon">⏳</div>
        <div class="amount c-yellow"><?= peso($grandNatitira) ?></div>
        <div class="lbl">Natitirang Bayad</div>
      </div>
    </div>
  </div>
</div>

<!-- ══ CONTROLS ════════════════════════════════════════════ -->
<div class="controls">
  <form method="GET" style="display:contents">
    <input type="text" name="q"
           placeholder="🔍 Hanapin ang pangalan..."
           value="<?= htmlspecialchars($search) ?>"
           onchange="this.form.submit()">

    <select name="status" onchange="this.form.submit()">
      <option value="lahat"    <?= $filter === 'lahat'    ? 'selected' : '' ?>>Lahat</option>
      <option value="hindi pa" <?= $filter === 'hindi pa' ? 'selected' : '' ?>>Hindi Pa Bayad</option>
      <option value="partial"  <?= $filter === 'partial'  ? 'selected' : '' ?>>May Bayad</option>
      <option value="bayad"    <?= $filter === 'bayad'    ? 'selected' : '' ?>>Bayad Na</option>
    </select>
  </form>
  <a href="?add=1" class="btn-add">&#43; Magdagdag</a>
</div>

<!-- ══ CARD LIST ════════════════════════════════════════════ -->
<div class="content">
  <?php if (empty($filtered)): ?>
    <div class="empty">
      <div class="icon">📭</div>
      <p>Walang nahanap na utang</p>
      <small><?= empty($all) ? 'Pindutin ang Magdagdag para magsimula' : 'Subukan ang ibang filter' ?></small>
    </div>

  <?php else: ?>
    <?php foreach ($filtered as $u):
      $headClass  = match($u['status']) { 'bayad' => 'status-bayad', 'partial' => 'status-partial', default => 'status-hindi' };
      $badgeClass = match($u['status']) { 'bayad' => 'badge-bayad',  'partial' => 'badge-partial',  default => 'badge-hindi'  };
      $badgeLabel = match($u['status']) { 'bayad' => 'Bayad Na',     'partial' => 'May Bayad',      default => 'Hindi Pa'     };
      $amtClass   = $u['natitira'] > 0 ? 'red' : 'green';
      $displayAmt = $u['natitira'] > 0 ? $u['natitira'] : $u['total'];
    ?>
    <div class="card">

      <!-- Card Header -->
      <div class="card-head <?= $headClass ?>">
        <div style="display:flex;align-items:center;">
          <div class="avatar"><?= mb_strtoupper(mb_substr($u['pangalan'], 0, 1)) ?></div>
          <div class="name-block">
            <strong><?= htmlspecialchars($u['pangalan']) ?></strong>
            <small>📅 <?= htmlspecialchars($u['petsa']) ?></small>
          </div>
        </div>
        <div style="text-align:right;">
          <span class="badge <?= $badgeClass ?>"><?= $badgeLabel ?></span>
          <div class="big-amount <?= $amtClass ?>"><?= peso($displayAmt) ?></div>
        </div>
      </div>

      <!-- Card Body -->
      <div class="card-body">
        <div class="items-label">Mga Produkto</div>

        <?php foreach ($u['items'] as $item): ?>
        <div class="item-row">
          <span class="iname">
            <?= htmlspecialchars($item['produkto']) ?>
            <?php if ($item['qty'] > 1): ?>
              <span style="color:#999">×<?= $item['qty'] ?></span>
            <?php endif; ?>
          </span>
          <span class="iprice"><?= peso($item['presyo'] * $item['qty']) ?></span>
        </div>
        <?php endforeach; ?>

        <!-- Totals -->
        <div class="totals">
          <div class="total-row">
            <span>Kabuuan</span><span><?= peso($u['total']) ?></span>
          </div>
          <div class="total-row green">
            <span>Naibayad</span><span>− <?= peso($u['bayad']) ?></span>
          </div>
          <div class="total-row big <?= $u['natitira'] > 0 ? 'red' : 'green2' ?>">
            <span>Natitirang Utang</span><span><?= peso(max(0, $u['natitira'])) ?></span>
          </div>
        </div>

        <?php if ($u['nota']): ?>
          <div class="nota-row">📝 <?= htmlspecialchars($u['nota']) ?></div>
        <?php endif; ?>

        <!-- Action Buttons -->
        <div class="actions">
          <a href="?edit=<?= $u['id'] ?>" class="btn-edit">✏️ I-Edit</a>
          <a href="?del=<?= $u['id'] ?>"  class="btn-del">🗑️ Burahin</a>
        </div>
      </div>

    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- ══ ADD / EDIT MODAL ════════════════════════════════════ -->
<?php if ($showForm): ?>
<div class="modal-overlay">
  <div class="modal">
    <div class="modal-head">
      <h2><?= $editId ? '✏️ I-Edit ang Utang' : '➕ Bagong Utang' ?></h2>
      <a href="index.php" class="btn-close">×</a>
    </div>

    <form method="POST" action="actions.php">
      <input type="hidden" name="action" value="save">
      <?php if ($editId): ?>
        <input type="hidden" name="id" value="<?= $editId ?>">
      <?php endif; ?>

      <!-- Pangalan -->
      <label class="lbl">Pangalan ng Nagkakautang</label>
      <input class="inp" type="text" name="pangalan" required
             placeholder="hal. Juan Dela Cruz"
             value="<?= htmlspecialchars($editData['pangalan'] ?? '') ?>">

      <!-- Petsa -->
      <label class="lbl">Petsa</label>
      <input class="inp" type="date" name="petsa"
             value="<?= htmlspecialchars($editData['petsa'] ?? date('Y-m-d')) ?>">

      <!-- Items -->
      <label class="lbl">Mga Produkto / Serbisyo</label>
      <div id="itemsContainer">
        <?php foreach ($initItems as $k => $it): ?>
        <div class="item-box" id="item_<?= $k ?>">
          <div class="item-box-head">
            <span class="item-num">#<?= $k + 1 ?></span>
            <button type="button" class="btn-remove"
                    onclick="removeItem(<?= $k ?>)"
                    <?= $k === 0 ? 'style="display:none"' : '' ?>>Alisin</button>
          </div>
          <input class="inp" type="text" name="produkto[]"
                 placeholder="Produkto o serbisyo..."
                 value="<?= htmlspecialchars($it['produkto']) ?>"
                 oninput="calcSummary()">
          <div class="item-grid">
            <div>
              <label class="lbl" style="font-size:11px">Presyo (₱)</label>
              <input class="inp presyo-inp" type="number" name="presyo[]"
                     placeholder="0.00" min="0" step="0.01"
                     value="<?= htmlspecialchars((string)$it['presyo']) ?>"
                     oninput="calcSummary()">
            </div>
            <div>
              <label class="lbl" style="font-size:11px">Dami</label>
              <input class="inp qty-inp" type="number" name="qty[]"
                     placeholder="1" min="1"
                     value="<?= htmlspecialchars((string)$it['qty']) ?>"
                     oninput="calcSummary()">
            </div>
          </div>
          <div class="item-subtotal" id="sub_<?= $k ?>">Subtotal: ₱0.00</div>
        </div>
        <?php endforeach; ?>
      </div>

      <button type="button" class="btn-add-item" onclick="addItem()">
        + Magdagdag ng Item
      </button>

      <!-- Bayad -->
      <label class="lbl">Naibayad Na (₱)</label>
      <input class="inp" type="number" name="bayad" id="bayad"
             placeholder="0.00" min="0" step="0.01"
             value="<?= htmlspecialchars((string)($editData['bayad'] ?? 0)) ?>"
             oninput="calcSummary()">

      <!-- Live Summary -->
      <div class="summary-box" style="margin-top:16px">
        <div class="srow"><span>Kabuuan</span><span id="sumTotal">₱0.00</span></div>
        <div class="srow green"><span>Naibayad</span><span>− <span id="sumBayad">₱0.00</span></span></div>
        <div class="srow total" id="sumRow">
          <span>Natitirang Utang</span><span id="sumNatitira">₱0.00</span>
        </div>
      </div>

      <!-- Nota -->
      <label class="lbl">Nota (opsyonal)</label>
      <textarea class="inp" name="nota" rows="2"
                placeholder="Anumang dagdag na tala..."><?= htmlspecialchars($editData['nota'] ?? '') ?></textarea>

      <br><br>
      <button type="submit" class="btn-save">
        <?= $editId ? '💾 I-Save ang Pagbabago' : '✅ I-Save ang Utang' ?>
      </button>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- ══ DELETE CONFIRM MODAL ════════════════════════════════ -->
<?php if (isset($_GET['del']) && ($delRow = getUtang($pdo, intval($_GET['del'])))): ?>
<div class="del-overlay">
  <div class="del-box">
    <div class="icon">⚠️</div>
    <h3>Sigurado ka ba?</h3>
    <p>Mabubura na ang utang ni <strong><?= htmlspecialchars($delRow['pangalan']) ?></strong> at hindi na maibabalik.</p>
    <div class="del-actions">
      <a href="index.php" class="btn-cancel">Huwag</a>
      <form method="POST" action="actions.php" style="flex:1">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= $delRow['id'] ?>">
        <button type="submit" class="btn-confirm-del">🗑️ Burahin</button>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ══ JS ══════════════════════════════════════════════════ -->
<script>
  window.__itemCount = <?= count($initItems) ?>;
</script>
<script src="script.js"></script>

</body>
</html>
