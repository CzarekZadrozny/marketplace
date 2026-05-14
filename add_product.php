<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id'])) { header("location: login.php"); exit; }

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nazwa = $_POST['nazwa'];
    $opis = $_POST['opis'];
    $cena = $_POST['cena'];
    $kategoria = $_POST['kategoria'];
    $user_id = $_SESSION['user_id'];

    $stmt = $conn->prepare("INSERT INTO produkty (nazwa, opis, cena, kategoria, user_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdsi", $nazwa, $opis, $cena, $kategoria, $user_id);
    $stmt->execute();
    header("location: index.php");
}
?>
<head>
    <meta charset="UTF-8">
    <title>Dodaj produkt - BazarPL</title>
    <link rel="stylesheet" href="style.css">
</head>
<h3>Dodaj produkt</h3>
<form method="post" id="addForm">
    <p>Nazwa: <br><input type="text" name="nazwa" id="nazwa" required></p>
    <p>Kategoria: <br>
    <select name="kategoria" id="kategoria" required>
        <option value="elektronika">Elektronika</option>
        <option value="moda">Moda</option>
        <option value="dom">Dom</option>
        <option value="inne">Inne</option>
    </select></p>
    <p>Opis: <br><textarea name="opis" id="opis" required></textarea></p>
    <p>Cena (PLN): <br><input type="number" step="0.01" name="cena" id="cena" required></p>
    <button type="submit" style="background: #27ae60; color: white; padding: 10px 40px; border: none; cursor:pointer;">Dodaj produkt</button>
</form>

<script>
document.getElementById('addForm').onsubmit = function(e) {
    let cena = document.getElementById('cena').value;
    if(cena <= 0) {
        alert("Cena musi być większa od zera!");
        e.preventDefault();
    }
};
</script>