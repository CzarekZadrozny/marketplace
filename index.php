<?php
session_start();
require_once 'db.php';

// Pobieranie statystyk
$stats = $conn->query("SELECT 
    (SELECT COUNT(*) FROM produkty) as wszystkie,
    (SELECT COUNT(*) FROM produkty WHERE status='dostepny') as dostepne,
    (SELECT COUNT(*) FROM produkty WHERE status='sprzedany') as sprzedane
")->fetch_assoc();

$sql = "SELECT p.*, u.login as sprzedawca FROM produkty p JOIN uzytkownicy u ON p.user_id = u.id ORDER BY data_dodania DESC";
$produkty = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>BazarPL</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="nav">
        <strong>Bazar<span>PL</span></strong>
        <div>
            <a href="index.php">Produkty</a>
            <a href="add_product.php">Dodaj produkt</a>
            <a href="users.php">Użytkownicy</a>
        </div>
       <div style="display: flex; gap: 15px; align-items: center;">
    <?php if(isset($_SESSION['login'])): ?>
        <span style="background: #e0f2f1; padding: 5px 10px; border-radius: 20px;">
            DH <b><?php echo $_SESSION['login']; ?></b>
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
    <div class="grid">
        <?php while($p = $produkty->fetch_assoc()): ?>
            <div class="card">
                <span class="status-tag"><?php echo ucfirst($p['status']); ?></span>
                <h4><?php echo htmlspecialchars($p['nazwa']); ?></h4>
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
</body>
</html>