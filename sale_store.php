<?php
require 'db.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: sales.php");
    exit;
}

$pid = (int)$_POST['product_id'];
$qty = (int)$_POST['quantity'];
$total = (float)$_POST['total_price'];

if ($pid <= 0 || $qty <= 0) {
    header("Location: sales.php?err=bad");
    exit;
}

// check stock
$st = $pdo->prepare("SELECT quantity, name FROM products WHERE id=?");
$st->execute([$pid]);
$p = $st->fetch();

if (!$p || $p['quantity'] < $qty) {
    header("Location: sales.php?err=nostock");
    exit;
}

// insert sale
$pdo->prepare("
    INSERT INTO sales (product_id, quantity, total_price, sold_at)
    VALUES (?,?,?,NOW())
")->execute([$pid,$qty,$total]);

$saleId = $pdo->lastInsertId();

// update stock
$pdo->prepare("
    UPDATE products SET quantity = quantity - ? WHERE id=?
")->execute([$qty,$pid]);

// audit
$pdo->prepare("
    INSERT INTO audit_log (user,action,entity,entity_id,details)
    VALUES (?,?,?,?,?)
")->execute([
    $_SESSION['user']['username'],
    'create',
    'sale',
    $saleId,
    "product={$p['name']}, qty={$qty}, total={$total}"
]);

header("Location: sales.php?ok=1");
exit;
