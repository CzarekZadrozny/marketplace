<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

$sql = 'SELECT z.id AS zakup_id, p.id AS produkt_id, p.nazwa, p.cena, p.kategoria, p.status, u.login AS sprzedawca
        FROM zakupy z
        INNER JOIN produkty p ON z.produkt_id = p.id
        INNER JOIN uzytkownicy u ON p.user_id = u.id
        WHERE z.kupujacy_id = ?
        ORDER BY z.id DESC';

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $userId);
$stmt->execute();
$purchases = $stmt->get_result();
$rowCount = $purchases->num_rows;
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Historia zakupów - Bazar</title>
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

    <h3>Historia zakupów</h3>

    <?php if ($rowCount === 0): ?>
        <p>Nie masz jeszcze żadnych zakupów. <a href="index.php">Przeglądaj produkty</a>.</p>
    <?php else: ?>
        <div class="purchase-history-wrap">
            <table class="purchase-history-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Produkt</th>
                        <th>Kategoria</th>
                        <th>Cena</th>
                        <th>Sprzedawca</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($r = $purchases->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo (int) $r['zakup_id']; ?></td>
                            <td><?php echo htmlspecialchars($r['nazwa']); ?></td>
                            <td><?php echo htmlspecialchars($r['kategoria']); ?></td>
                            <td><?php echo htmlspecialchars((string) $r['cena']); ?> zł</td>
                            <td><?php echo htmlspecialchars($r['sprzedawca']); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($r['status'])); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</body>
</html>
