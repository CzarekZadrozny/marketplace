<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $pid = (int) ($_POST['product_id'] ?? 0);
    $nazwa = trim($_POST['nazwa'] ?? '');
    $opis = trim($_POST['opis'] ?? '');
    $cena = (float) ($_POST['cena'] ?? 0);
    $kategoria = $_POST['kategoria'] ?? '';

    $allowed = ['elektronika', 'moda', 'dom', 'inne'];
    if ($pid > 0 && $nazwa !== '' && $opis !== '' && $cena > 0 && in_array($kategoria, $allowed, true)) {
        $chk = $conn->prepare('SELECT id FROM produkty WHERE id = ? AND user_id = ?');
        $chk->bind_param('ii', $pid, $userId);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $upd = $conn->prepare('UPDATE produkty SET nazwa = ?, opis = ?, cena = ?, kategoria = ? WHERE id = ? AND user_id = ?');
            $upd->bind_param('ssdsii', $nazwa, $opis, $cena, $kategoria, $pid, $userId);
            $upd->execute();
        }
    }
    header('Location: my_products.php');
    exit;
}

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editProduct = null;
if ($editId > 0) {
    $stmt = $conn->prepare('SELECT * FROM produkty WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $editId, $userId);
    $stmt->execute();
    $editProduct = $stmt->get_result()->fetch_assoc();
}

$list = $conn->prepare('SELECT * FROM produkty WHERE user_id = ? ORDER BY data_dodania DESC');
$list->bind_param('i', $userId);
$list->execute();
$products = $list->get_result();
$productCount = $products->num_rows;
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Moje produkty - Bazar</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="nav">
        <strong>Bazar<span>PL</span></strong>
        <div>
            <a href="index.php">Produkty</a>
            <a href="add_product.php">Dodaj produkt</a>
            <a href="my_products.php">Moje produkty</a>
            <a href="purchase_history.php">Historia zakupów</a>
            <a href="users.php">Użytkownicy</a>
        </div>
        <div style="display: flex; gap: 15px; align-items: center;">
            <span style="background: #e0f2f1; padding: 5px 10px; border-radius: 20px;">
                <b><?php echo htmlspecialchars($_SESSION['login']); ?></b>
            </span>
            <a href="logout.php" style="text-decoration: none; color: #333;">Wyloguj</a>
        </div>
    </div>

    <h3>Moje produkty</h3>

    <?php if ($editId > 0 && !$editProduct): ?>
        <p class="my-products-msg">Nie znaleziono produktu albo nie należy do Ciebie.</p>
    <?php endif; ?>

    <?php if ($editProduct): ?>
        <div class="my-products-edit-box">
            <h4>Edytuj: <?php echo htmlspecialchars($editProduct['nazwa']); ?></h4>
            <form method="post" id="editForm" class="my-products-form">
                <input type="hidden" name="update_product" value="1">
                <input type="hidden" name="product_id" value="<?php echo (int) $editProduct['id']; ?>">
                <p>Nazwa: <br><input type="text" name="nazwa" required value="<?php echo htmlspecialchars($editProduct['nazwa']); ?>"></p>
                <p>Kategoria: <br>
                    <select name="kategoria" required>
                        <?php
                        $cats = ['elektronika' => 'Elektronika', 'moda' => 'Moda', 'dom' => 'Dom', 'inne' => 'Inne'];
                        foreach ($cats as $val => $label) {
                            $sel = $editProduct['kategoria'] === $val ? ' selected' : '';
                            echo '<option value="' . htmlspecialchars($val) . '"' . $sel . '>' . htmlspecialchars($label) . '</option>';
                        }
                        ?>
                    </select>
                </p>
                <p>Opis: <br><textarea name="opis" required><?php echo htmlspecialchars($editProduct['opis']); ?></textarea></p>
                <p>Cena (PLN): <br><input type="number" step="0.01" name="cena" id="edit_cena" required value="<?php echo htmlspecialchars((string) $editProduct['cena']); ?>"></p>
                <p><span class="status-tag"><?php echo htmlspecialchars(ucfirst($editProduct['status'])); ?></span></p>
                <button type="submit" style="background: #27ae60; color: white; padding: 10px 40px; border: none; cursor: pointer;">Zapisz zmiany</button>
                <a href="my_products.php" style="margin-left: 15px;">Anuluj</a>
            </form>
        </div>
        <script>
        document.getElementById('editForm').onsubmit = function (e) {
            if (parseFloat(document.getElementById('edit_cena').value, 10) <= 0) {
                alert('Cena musi być większa od zera!');
                e.preventDefault();
            }
        };
        </script>
    <?php endif; ?>

    <div class="grid">
        <?php while ($p = $products->fetch_assoc()): ?>
            <div class="card">
                <span class="status-tag"><?php echo htmlspecialchars(ucfirst($p['status'])); ?></span>
                <h4><?php echo htmlspecialchars($p['nazwa']); ?></h4>
                <p><em>Kategoria: <?php echo htmlspecialchars($p['kategoria']); ?></em></p>
                <p><?php echo htmlspecialchars($p['opis']); ?></p>
                <p><strong><?php echo htmlspecialchars((string) $p['cena']); ?> zł</strong></p>
                <div class="card-actions-row" style="margin-top: 10px;">
                    <button type="button" class="btn-edit" onclick="if(confirm('Czy na pewno chcesz usunąć ten produkt?')) { window.location='delete_product.php?id=<?php echo (int) $p['id']; ?>&back=my'; }">Usuń</button>
                    <button type="button" class="btn-edit" onclick="window.location='my_products.php?edit=<?php echo (int) $p['id']; ?>';">Edytuj</button>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

    <?php if ($productCount === 0): ?>
        <p>Nie masz jeszcze żadnych produktów. <a href="add_product.php">Dodaj pierwszy</a>.</p>
    <?php endif; ?>
</body>
</html>
