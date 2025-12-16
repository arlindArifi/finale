<?php
require 'db.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

/* Stats */
$todayRevenue = $pdo->query("
    SELECT COALESCE(SUM(total_price),0)
    FROM sales WHERE DATE(sold_at)=CURDATE()
")->fetchColumn();

$monthRevenue = $pdo->query("
    SELECT COALESCE(SUM(total_price),0)
    FROM sales WHERE MONTH(sold_at)=MONTH(CURDATE())
")->fetchColumn();

$totalSales = $pdo->query("SELECT COUNT(*) FROM sales")->fetchColumn();

/* Sales list */
$sales = $pdo->query("
    SELECT s.*, p.name 
    FROM sales s 
    JOIN products p ON p.id=s.product_id 
    ORDER BY s.sold_at DESC
")->fetchAll();

include 'partials/header.php';
?>

<div class="main">

  <!-- HEADER -->
  <div class="page-header">
    <h1>Sales Management</h1>
    <a href="sale_add.php" class="btn primary">➕ Add Sale</a>

  </div>

  <!-- INFO BAR -->
  <div class="stats-row">
    <div class="stat-card">
      <span>Today Revenue</span>
      <strong><?= number_format($todayRevenue,2) ?> €</strong>
    </div>
    <div class="stat-card">
      <span>This Month</span>
      <strong><?= number_format($monthRevenue,2) ?> €</strong>
    </div>
    <div class="stat-card">
      <span>Transactions</span>
      <strong><?= (int)$totalSales ?></strong>
    </div>
  </div>



  <!-- TABLE -->
  <div class="card">
    <table class="table">
      <thead>
        <tr>
          <th>Product</th>
          <th>Price</th>
          <th>Qty</th>
          <th>Total</th>
          <th>Date</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if(!$sales): ?>
        <tr>
          <td colspan="6" class="empty">
            No sales yet. Click <strong>Add Sale</strong> to create your first sale.
          </td>
        </tr>
      <?php else: foreach($sales as $s): ?>
        <tr>
          <td><?= htmlspecialchars($s['name']) ?></td>
          <td><?= number_format($s['total_price']/$s['quantity'],2) ?> €</td>
          <td><?= (int)$s['quantity'] ?></td>
          <td><?= number_format($s['total_price'],2) ?> €</td>
          <td><?= date('Y-m-d', strtotime($s['sold_at'])) ?></td>
          <td class="actions">
            <a href="sales_delete.php?id=<?= $s['id'] ?>" class="danger">🗑</a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

</div>

<?php include 'partials/footer.php'; ?>
