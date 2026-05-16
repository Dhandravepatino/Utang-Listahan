// ============================================================
//  script.js — Listahan ng Utang: Dynamic Item & Calculation
// ============================================================

let itemCount = window.__itemCount || 1;

// ── Format number as Philippine Peso ─────────────────────
function peso(n) {
  return '₱' + Number(n).toLocaleString('en-PH', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
}

// ── Recalculate all totals in the modal form ──────────────
function calcSummary() {
  const boxes  = document.querySelectorAll('.item-box');
  let total    = 0;

  boxes.forEach((box) => {
    const p   = parseFloat(box.querySelector('.presyo-inp')?.value) || 0;
    const q   = parseInt(box.querySelector('.qty-inp')?.value)      || 1;
    const sub = p * q;
    total    += sub;

    const subEl = box.querySelector('.item-subtotal');
    if (subEl) subEl.textContent = 'Subtotal: ' + peso(sub);
  });

  const bayad    = parseFloat(document.getElementById('bayad')?.value) || 0;
  const natitira = Math.max(0, total - bayad);

  const elTotal    = document.getElementById('sumTotal');
  const elBayad    = document.getElementById('sumBayad');
  const elNatitira = document.getElementById('sumNatitira');
  const elRow      = document.getElementById('sumRow');

  if (elTotal)    elTotal.textContent    = peso(total);
  if (elBayad)    elBayad.textContent    = peso(bayad);
  if (elNatitira) elNatitira.textContent = peso(natitira);

  if (elRow) {
    elRow.classList.toggle('red',    natitira > 0);
    elRow.classList.toggle('green2', natitira <= 0);
  }
}

// ── Add a new blank item row ──────────────────────────────
function addItem() {
  const idx       = itemCount++;
  const container = document.getElementById('itemsContainer');
  if (!container) return;

  const div = document.createElement('div');
  div.className = 'item-box';
  div.id        = 'item_' + idx;
  div.innerHTML = `
    <div class="item-box-head">
      <span class="item-num">#${idx + 1}</span>
      <button type="button" class="btn-remove" onclick="removeItem(${idx})">Alisin</button>
    </div>
    <input class="inp" type="text" name="produkto[]"
           placeholder="Produkto o serbisyo..." oninput="calcSummary()">
    <div class="item-grid">
      <div>
        <label class="lbl" style="font-size:11px">Presyo (₱)</label>
        <input class="inp presyo-inp" type="number" name="presyo[]"
               placeholder="0.00" min="0" step="0.01" oninput="calcSummary()">
      </div>
      <div>
        <label class="lbl" style="font-size:11px">Dami</label>
        <input class="inp qty-inp" type="number" name="qty[]"
               placeholder="1" min="1" value="1" oninput="calcSummary()">
      </div>
    </div>
    <div class="item-subtotal">Subtotal: ₱0.00</div>
  `;
  container.appendChild(div);
  showRemoveButtons();
  calcSummary();
}

// ── Remove an item row by index ───────────────────────────
function removeItem(idx) {
  const el = document.getElementById('item_' + idx);
  if (el) el.remove();
  showRemoveButtons();
  renumberItems();
  calcSummary();
}

// ── Show/hide "Alisin" buttons depending on item count ────
function showRemoveButtons() {
  const boxes = document.querySelectorAll('.item-box');
  boxes.forEach((box) => {
    const btn = box.querySelector('.btn-remove');
    if (btn) btn.style.display = boxes.length > 1 ? '' : 'none';
  });
}

// ── Renumber item labels after removal ───────────────────
function renumberItems() {
  document.querySelectorAll('.item-box .item-num').forEach((el, i) => {
    el.textContent = '#' + (i + 1);
  });
}

// ── Init on page load ─────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  calcSummary();
  showRemoveButtons();
});
