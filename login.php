<?php
session_start();
require_once __DIR__ . '/baza.php';

if (!empty($_SESSION['uzytkownik'])) {
  header('Location: admin.php');
  exit;
}

$blad = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $z = $pdo->prepare(
    'SELECT login, haslo_hash FROM uzytkownicy WHERE login = :login'
  );
  $z->execute(['login' => trim($_POST['login'] ?? '')]);
  $u = $z->fetch();

  if ($u && password_verify($_POST['haslo'] ?? '', $u['haslo_hash'])) {
    session_regenerate_id(true);
    $_SESSION['uzytkownik'] = $u['login'];
    header('Location: admin.php');
    exit;
  }

  $blad = 'Błędny login lub hasło.';
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Logowanie – Szprycha</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main>
    <section style="max-width: 420px; margin: 40px auto;">
      <h2>Logowanie do panelu</h2>

      <?php if ($blad !== ''): ?>
        <p style="color: #dc2626; font-weight: 600;"><?= htmlspecialchars($blad) ?></p>
      <?php endif; ?>

      <form method="post" style="display: flex; flex-direction: column; gap: 14px; text-align: left;">
        <label>
          Login:
          <input type="text" name="login" required style="width: 100%; padding: 10px; margin-top: 4px; border: 1px solid #cbd5e1; border-radius: 8px;">
        </label>

        <label>
          Hasło:
          <input type="password" name="haslo" required style="width: 100%; padding: 10px; margin-top: 4px; border: 1px solid #cbd5e1; border-radius: 8px;">
        </label>

        <button type="submit" style="padding: 12px; background: #0284c7; color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">
          Zaloguj się
        </button>
      </form>

      <p style="margin-top: 20px;"><a href="index.php">← Powrót na stronę główną</a></p>
    </section>
  </main>
</body>
</html>