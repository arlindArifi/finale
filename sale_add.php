<?php
require 'db.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$products = $pdo->query("
    SELECT id, name, price, quantity 
    FROM products 
    ORDER BY name
")->fetchAll();

include 'partials/header.php';
?>

<div class="main">
  <div class="page-header">
    <h1>Add Sale</h1>
    <a href="sales.php" class="btn ghost">← Back</a>
  </div>

  <div class="card sale-form">
    <form method="post" action="sale_store.php" id="saleForm" autocomplete="off">

      <div class="form-group">
        <label for="productSelect">Product</label>
        <select name="product_id" id="productSelect" required>
          <option value="">Select product</option>
          <?php foreach($products as $p): ?>
            <option
              value="<?= $p['id'] ?>"
              data-price="<?= $p['price'] ?>"
              data-stock="<?= $p['quantity'] ?>">
              <?= htmlspecialchars($p['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="sale-meta" aria-live="polite">
        <div class="chip">
          <span>Unit price</span>
          <strong id="unitPrice">—</strong>
        </div>
        <div class="chip">
          <span>In stock</span>
          <strong id="inStock">—</strong>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="qty">Quantity</label>
          <input type="number" name="quantity" id="qty" min="1" required inputmode="numeric">
          <small class="hint" id="qtyHint"></small>
        </div>

        <div class="form-group">
          <label for="total">Total (€)</label>
          <input type="number" step="0.01" name="total_price" id="total" readonly>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn primary" id="submitBtn">Save Sale</button>
        <a href="sales.php" class="btn ghost">Cancel</a>
      </div>

    </form>
  </div>
</div>


<script>
const product = document.getElementById('productSelect');
const qty = document.getElementById('qty');
const total = document.getElementById('total');
const unitPriceEl = document.getElementById('unitPrice');
const inStockEl = document.getElementById('inStock');
const qtyHint = document.getElementById('qtyHint');
const submitBtn = document.getElementById('submitBtn');

function money(n){
  const x = Number(n);
  if (!Number.isFinite(x)) return '—';
  return x.toFixed(2) + ' €';
}

function sync(){
  const opt = product.selectedOptions[0];
  const price = opt ? Number(opt.dataset.price) : 0;
  const stock = opt ? Number(opt.dataset.stock) : 0;
  const hasProduct = !!(opt && product.value);

  unitPriceEl.textContent = hasProduct ? money(price) : '—';
  inStockEl.textContent = hasProduct ? String(stock) : '—';

  if (!hasProduct) {
    qty.value = '';
    qty.removeAttribute('max');
    qty.disabled = true;
    submitBtn.disabled = true;
    total.value = '';
    qtyHint.textContent = 'Choose a product first.';
    return;
  }

  qty.disabled = false;
  qty.setAttribute('max', String(Math.max(0, stock)));

  if (stock <= 0) {
    qty.value = '';
    submitBtn.disabled = true;
    total.value = '';
    qtyHint.textContent = 'Out of stock.';
    return;
  }

  submitBtn.disabled = false;
  qtyHint.textContent = `Max ${stock}`;

  const q = Math.max(0, Math.min(stock, Number(qty.value || 0)));
  if (qty.value !== '' && Number.isFinite(q)) {
    if (Number(qty.value) !== q) qty.value = String(q);
    total.value = (price * q).toFixed(2);
  } else {
    total.value = '';
  }
}

product.addEventListener('change', sync);
qty.addEventListener('input', sync);
sync();
</script>

<?php include 'partials/footer.php'; ?>
