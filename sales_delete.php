<?php
require 'db.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) header("Location: sales.php");

$s = $pdo->prepare("
    SELECT product_id, quantity 
    FROM sales WHERE id=?
");
$s->execute([$id]);
$sale = $s->fetch();

if (!$sale) header("Location: sales.php");

// restore stock
$pdo->prepare("
    UPDATE products SET quantity = quantity + ?
    WHERE id=?
")->execute([$sale['quantity'], $sale['product_id']]);

// delete sale
$pdo->prepare("DELETE FROM sales WHERE id=?")->execute([$id]);

header("Location: sales.php?deleted=1");
exit;
