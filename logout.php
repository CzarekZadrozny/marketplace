<?php
session_start(); // Inicjalizacja sesji
session_unset(); // Usuwa wszystkie zmienne sesyjne, jak user_id i login
session_destroy(); // Całkowicie niszczy sesję

header("location: index.php"); // Przekierowanie na stronę główną
exit;
?>