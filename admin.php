<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/baza.php';

$blad = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['akcja'] ?? '') === 'dodaj') {
  $nazwa = trim($_POST['nazwa'] ?? '');
  $cena = filter_input(INPUT_POST, 'cena', FILTER_VALIDATE_INT);

  if ($nazwa !== '' && mb_strlen($nazwa) <= 100 && $cena !== false && $cena >= 1) {
    $z = $pdo->prepare('INSERT INTO uslugi (nazwa, cena) VALUES (:nazwa, :cena)');
    $z->execute([
      'nazwa' => $nazwa,
      'cena' => $cena
    ]);

    // Przekierowanie po zapisie (PRG) – F5 nie zdubluje dodanej usługi
    header('Location: admin.php');
    exit;
  } else {
    $blad = 'Podaj poprawną nazwę (maks. 100 znaków) oraz cenę (minimum 1 zł).';
  }
}

$uslugi = $pdo->query('SELECT id, nazwa, cena FROM uslugi ORDER BY id')->fetchAll();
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
      <p>
        <a href="index.php">Zobacz stronę główną</a> | 
        <a href="wyloguj.php" style="color: #dc2626; font-weight: 600;">Wyloguj się</a>
      </p>
    </section>

    <section>
      <h2>Dodaj nową usługę</h2>

      <?php if ($blad !== ''): ?>
        <p style="color: #dc2626; font-weight: 600;"><?= htmlspecialchars($blad) ?></p>
      <?php endif; ?>

      <form method="post" style="max-width: 450px; margin: 0 auto; display: flex; flex-direction: column; gap: 14px; text-align: left;">
        <input type="hidden" name="akcja" value="dodaj">

        <div>
          <label for="nazwa" style="font-weight: 600;">Nazwa</label>
          <input id="nazwa" name="nazwa" required maxlength="100" style="width: 100%; padding: 10px; margin-top: 4px; border: 1px solid #cbd5e1; border-radius: 8px;">
        </div>

        <div>
          <label for="cena" style="font-weight: 600;">Cena (zł)</label>
          <input id="cena" name="cena" type="number" min="1" required style="width: 100%; padding: 10px; margin-top: 4px; border: 1px solid #cbd5e1; border-radius: 8px;">
        </div>

        <button type="submit" style="padding: 12px; background: #0284c7; color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer;">
          Dodaj
        </button>
      </form>
    </section>

    <section>
      <h2>Lista usług w bazie</h2>
      <table class="price-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Usługa</th>
            <th class="num">Cena</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($uslugi as $u): ?>
            <tr>
              <td><?= (int) $u['id'] ?></td>
              <td><?= htmlspecialchars($u['nazwa']) ?></td>
              <td class="num"><?= (int) $u['cena'] ?> zł</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </main>
</body>
</html>