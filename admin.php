<?php
require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Panel admina – Szprycha</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main>
    <section>
      <h2>Witaj, <?= htmlspecialchars($_SESSION['uzytkownik']) ?></h2>
      <p>Jesteś zalogowany w panelu administracyjnym serwisu Szprycha.</p>
      <p>
        <a href="index.php">Strona główna</a> | 
        <a href="wyloguj.php" style="color: #dc2626; font-weight: 600;">Wyloguj się</a>
      </p>
    </section>
  </main>
</body>
</html>