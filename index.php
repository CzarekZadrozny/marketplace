<?php
session_start();
require_once 'db.php';

$kategoria = isset($_GET['kategoria']) ? trim($_GET['kategoria']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : 'wszystkie';
$q = isset($_GET['q']) ? trim($_GET['q']) : '';

$allowedCats = ['elektronika', 'moda', 'dom', 'inne'];
if ($kategoria !== '' && !in_array($kategoria, $allowedCats, true)) {
    $kategoria = '';
}
if (!in_array($status, ['wszystkie', 'dostepny', 'sprzedany'], true)) {
    $status = 'wszystkie';
}

$stats = $conn->query("SELECT 
    (SELECT COUNT(*) FROM produkty) as wszystkie,
    (SELECT COUNT(*) FROM produkty WHERE status='dostepny') as dostepne,
    (SELECT COUNT(*) FROM produkty WHERE status='sprzedany') as sprzedane
")->fetch_assoc();

$sql = 'SELECT p.*, u.login as sprzedawca FROM produkty p JOIN uzytkownicy u ON p.user_id = u.id';
$conds = [];
$params = [];
$types = '';

if ($kategoria !== '') {
    $conds[] = 'p.kategoria = ?';
    $params[] = $kategoria;
    $types .= 's';
}
if ($status === 'dostepny' || $status === 'sprzedany') {
    $conds[] = 'p.status = ?';
    $params[] = $status;
    $types .= 's';
}
if ($q !== '') {
    $conds[] = '(p.nazwa LIKE ? OR p.opis LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}

if (!empty($conds)) {
    $sql .= ' WHERE ' . implode(' AND ', $conds);
}
$sql .= ' ORDER BY p.data_dodania DESC';

if ($types === '') {
    $produkty = $conn->query($sql);
} else {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $produkty = $stmt->get_result();
}
$listaCount = $produkty->num_rows;
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Bazar</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="nav">
        <strong>Bazar<span>PL</span></strong>
        <div>
            <a href="index.php">Produkty</a>
            <a href="add_product.php">Dodaj produkt</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="my_products.php">Moje produkty</a>
                <a href="purchase_history.php">Historia zakupów</a>
            <?php endif; ?>
            <a href="users.php">Użytkownicy</a>
        </div>
       <div style="display: flex; gap: 15px; align-items: center;">
    <?php if(isset($_SESSION['login'])): ?>
        <span style="background: #e0f2f1; padding: 5px 10px; border-radius: 20px;">
            <b><?php echo $_SESSION['login']; ?></b>
        </span>
        <a href="logout.php" style="text-decoration: none; color: #333;">Wyloguj</a>
    <?php else: ?>
        <a href="login.php" style="text-decoration: none; color: #333;">Zaloguj się</a>
        <a href="register.php" style="background: #27ae60; color: white; padding: 5px 15px; border-radius: 4px; text-decoration: none;">Załóż konto</a>
    <?php endif; ?>
</div>
    </div>

    <div class="stats">
        <div><h2><?php echo $stats['wszystkie']; ?></h2>Wszystkich produktów</div>
        <div><h2><?php echo $stats['dostepne']; ?></h2>Dostępnych</div>
        <div><h2><?php echo $stats['sprzedane']; ?></h2>Sprzedanych</div>
    </div>

    <h3>Lista produktów</h3>

    <form class="product-filter" method="get" action="index.php">
        <label>
            Kategoria
            <select name="kategoria">
                <option value=""<?php echo $kategoria === '' ? ' selected' : ''; ?>>Wszystkie</option>
                <option value="elektronika"<?php echo $kategoria === 'elektronika' ? ' selected' : ''; ?>>Elektronika</option>
                <option value="moda"<?php echo $kategoria === 'moda' ? ' selected' : ''; ?>>Moda</option>
                <option value="dom"<?php echo $kategoria === 'dom' ? ' selected' : ''; ?>>Dom</option>
                <option value="inne"<?php echo $kategoria === 'inne' ? ' selected' : ''; ?>>Inne</option>
            </select>
        </label>
        <label>
            Status
            <select name="status">
                <option value="wszystkie"<?php echo $status === 'wszystkie' ? ' selected' : ''; ?>>Wszystkie</option>
                <option value="dostepny"<?php echo $status === 'dostepny' ? ' selected' : ''; ?>>Dostępny</option>
                <option value="sprzedany"<?php echo $status === 'sprzedany' ? ' selected' : ''; ?>>Sprzedany</option>
            </select>
        </label>
        <label class="product-filter-search">
            Szukaj
            <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Nazwa lub opis…">
        </label>
        <button type="submit" class="product-filter-submit">Filtruj</button>
        <a class="product-filter-reset" href="index.php">Wyczyść</a>
    </form>

    <div class="grid">
        <?php while($p = $produkty->fetch_assoc()): ?>
            <div class="card">
                <span class="status-tag"><?php echo ucfirst($p['status']); ?></span>
                <h4><?php echo htmlspecialchars($p['nazwa']); ?></h4>
                <p><em>Kategoria: <?php echo htmlspecialchars($p['kategoria']); ?></em></p>
                <p><?php echo htmlspecialchars($p['opis']); ?></p>
                <p><strong><?php echo $p['cena']; ?> zł</strong></p>
                <small>Sprzedający: <b><?php echo $p['sprzedawca']; ?></b></small>
                
                <div style="margin-top: 10px;">
                    <?php if($p['status'] == 'sprzedany'): ?>
                        <button class="btn-sold" disabled>Sprzedany</button>
                    <?php elseif(!isset($_SESSION['user_id'])): ?>
                        <small>Zaloguj się, aby kupić</small>
                    <?php elseif($p['user_id'] == $_SESSION['user_id']): ?>
                        <button class="btn-sold" disabled>Twój produkt</button>
                        <div class="card-actions-row">
                            <button type="button" class="btn-edit" onclick="if(confirm('Czy na pewno chcesz usunąć ten produkt?')) { window.location='delete_product.php?id=<?php echo $p['id']; ?>'; }">Usuń</button>
                            <button type="button" class="btn-edit" onclick="window.location='my_products.php?edit=<?php echo (int) $p['id']; ?>';">Edytuj</button>
                        </div>
                    <?php else: ?>
                        <form action="buy.php" method="post" onsubmit="return confirm('Czy na pewno chcesz kupić ten produkt?')">
                            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                            <button type="submit" class="btn-buy">Kup teraz</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
    <?php if ($listaCount === 0): ?>
        <p class="product-filter-empty">Brak produktów spełniających wybrane kryteria.</p>
    <?php endif; ?>
</body>
</html>