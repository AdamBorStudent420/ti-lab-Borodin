<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/baza.php';

$blad = '';

// Obsługa dodawania usługi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['akcja'] ?? '') === 'dodaj') {
  $nazwa = trim($_POST['nazwa'] ?? '');
  $cena = filter_input(INPUT_POST, 'cena', FILTER_VALIDATE_INT);

  if ($nazwa !== '' && mb_strlen($nazwa) <= 100 && $cena !== false && $cena >= 1) {
    $z = $pdo->prepare('INSERT INTO uslugi (nazwa, cena) VALUES (:nazwa, :cena)');
    $z->execute([
      'nazwa' => $nazwa,
      'cena' => $cena
    ]);

    header('Location: admin.php');
    exit;
  } else {
    $blad = 'Podaj poprawną nazwę (maks. 100 znaków) oraz cenę (minimum 1 zł).';
  }
}

// Obsługa usuwania pojedynczej usługi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['akcja'] ?? '') === 'usun') {
  $id = (int) ($_POST['id'] ?? 0);
  if ($id > 0) {
    $z = $pdo->prepare('DELETE FROM uslugi WHERE id = :id');
    $z->execute(['id' => $id]);
  }

  header('Location: admin.php');
  exit;
}

$uslugi = $pdo->query('SELECT id, nazwa, cena FROM uslugi ORDER BY id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Panel admina – Szprycha</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="admin.js" defer></script>
</head>
<body class="bg-light">

  <nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
      <span class="navbar-brand mb-0 h1">Szprycha – CMS</span>
      <div class="d-flex align-items-center gap-3">
        <span class="text-light small">Zalogowany: <strong><?= htmlspecialchars($_SESSION['uzytkownik']) ?></strong></span>
        <a href="index.php" class="btn btn-outline-light btn-sm">Podgląd strony</a>
        <a href="wyloguj.php" class="btn btn-danger btn-sm">Wyloguj</a>
      </div>
    </div>
  </nav>

  <div class="container">
    <div id="api-komunikat" class="alert d-none" role="alert"></div>

    <?php if ($blad !== ''): ?>
      <div class="alert alert-danger" role="alert">
        <?= htmlspecialchars($blad) ?>
      </div>
    <?php else: ?>
      <div class="alert alert-info" role="alert">
        Zarządzanie cennikiem serwisu. Aktualna liczba usług w bazie: <strong id="liczba-uslug"><?= count($uslugi) ?></strong>.
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <!-- Lewa kolumna: tabela usług (na telefonie pełna szerokość, od md 8/12) -->
      <div class="col-12 col-md-8">
        <div class="card shadow-sm">
          <div class="card-header bg-white fw-semibold">
            Lista usług w bazie
          </div>
          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>ID</th>
                  <th>Usługa</th>
                  <th class="text-end">Cena</th>
                  <th class="text-end">Akcje</th>
                </tr>
              </thead>
              <tbody id="tabela-uslug">
                <?php foreach ($uslugi as $usluga): ?>
                  <tr>
                    <td><?= (int) $usluga['id'] ?></td>
                    <td><?= htmlspecialchars($usluga['nazwa']) ?></td>
                    <td class="text-end"><?= (int) $usluga['cena'] ?> zł</td>
                    <td class="text-end">
                      <form method="post" class="d-inline">
                        <input type="hidden" name="akcja" value="usun">
                        <input type="hidden" name="id" value="<?= (int) $usluga['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger">Usuń</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Prawa kolumna: formularz dodawania (na telefonie schodzi pod tabelę) -->
      <div class="col-12 col-md-4">
        <div class="card shadow-sm">
          <div class="card-header bg-white fw-semibold">
            Dodaj nową usługę
          </div>
          <div class="card-body">
            <form id="form-dodaj" method="post">
              <input type="hidden" name="akcja" value="dodaj">

              <div class="mb-3">
                <label for="nazwa" class="form-label">Nazwa</label>
                <input id="nazwa" name="nazwa" class="form-control" required maxlength="100">
              </div>

              <div class="mb-3">
                <label for="cena" class="form-label">Cena (zł)</label>
                <input id="cena" name="cena" type="number" min="1" class="form-control" required>
              </div>

              <button type="submit" class="btn btn-primary w-100">Dodaj</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

</body>
</html>