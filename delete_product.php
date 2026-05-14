<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

$stmt = $conn->prepare('SELECT id FROM produkty WHERE id = ? AND user_id = ?');
$stmt->bind_param('ii', $id, $userId);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    header('Location: index.php');
    exit;
}

$delZ = $conn->prepare('DELETE FROM zakupy WHERE produkt_id = ?');
$delZ->bind_param('i', $id);
$delZ->execute();

$delP = $conn->prepare('DELETE FROM produkty WHERE id = ? AND user_id = ?');
$delP->bind_param('ii', $id, $userId);
$delP->execute();

$back = isset($_GET['back']) ? $_GET['back'] : '';
if ($back === 'my') {
    header('Location: my_products.php');
} else {
    header('Location: index.php');
}
exit;
