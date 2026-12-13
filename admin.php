<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/baza.php';
require_once __DIR__ . '/galeria.php';

$blad = '';
$bladGalerii = '';

// Token CSRF: formularze galerii muszą go odesłać, więc obca strona
// nie może w imieniu zalogowanego admina wgrać ani usunąć zdjęcia
if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function poprawnyCsrf(): bool {
  return hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''));
}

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

// Plik większy niż post_max_size: PHP odrzuca całe żądanie, więc $_POST jest pusty
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
  $bladGalerii = 'Plik jest za duży (maks. ' . formatujRozmiar(limitUploadu()) . ').';
}

// Obsługa dodawania zdjęcia do galerii
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['akcja'] ?? '') === 'dodaj_zdjecie') {
  if (!poprawnyCsrf()) {
    $bladGalerii = 'Sesja wygasła. Odśwież stronę i spróbuj ponownie.';
  } else {
    try {
      $plik = zapiszWgraneZdjecie($_FILES['zdjecie'] ?? []);

      try {
        $z = $pdo->prepare('INSERT INTO zdjecia (plik) VALUES (:plik)');
        $z->execute(['plik' => $plik]);
      } catch (PDOException $e) {
        usunPlikiZdjecia($plik);  // bez wpisu w bazie plik byłby niewidoczny
        throw new RuntimeException('Nie udało się zapisać zdjęcia w bazie.');
      }

      header('Location: admin.php#galeria');
      exit;
    } catch (RuntimeException $e) {
      $bladGalerii = $e->getMessage();
    }
  }
}

// Obsługa usuwania zdjęcia z galerii (wpis w bazie i oba pliki)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['akcja'] ?? '') === 'usun_zdjecie') {
  if (!poprawnyCsrf()) {
    $bladGalerii = 'Sesja wygasła. Odśwież stronę i spróbuj ponownie.';
  } else {
    $id = (int) ($_POST['id'] ?? 0);
    $z = $pdo->prepare('SELECT plik FROM zdjecia WHERE id = :id');
    $z->execute(['id' => $id]);
    $plik = $z->fetchColumn();

    if ($plik !== false) {
      $pdo->prepare('DELETE FROM zdjecia WHERE id = :id')->execute(['id' => $id]);
      usunPlikiZdjecia($plik);
    }

    header('Location: admin.php#galeria');
    exit;
  }
}

$uslugi = $pdo->query('SELECT id, nazwa, cena FROM uslugi ORDER BY id')->fetchAll();
$zdjecia = $pdo->query('SELECT id, plik FROM zdjecia ORDER BY id')->fetchAll();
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

    <!-- Galeria zdjęć: tak samo jak wyżej – lista po lewej, formularz po prawej -->
    <div id="galeria" class="row g-4 mt-0 mb-5">
      <div class="col-12 col-md-8">
        <div class="card shadow-sm">
          <div class="card-header bg-white fw-semibold">
            Zdjęcia w galerii (<?= count($zdjecia) ?>)
          </div>
          <div class="card-body">
            <?php if (!$zdjecia): ?>
              <p class="text-muted mb-0">Galeria jest pusta – sekcja „Galeria” nie pokazuje się na stronie.</p>
            <?php else: ?>
              <div class="row row-cols-2 row-cols-lg-3 g-3">
                <?php foreach ($zdjecia as $zdjecie): ?>
                  <div class="col">
                    <div class="card h-100">
                      <div class="ratio ratio-4x3">
                        <img src="img/galeria/miniatury/<?= htmlspecialchars($zdjecie['plik']) ?>"
                             alt="Zdjęcie z galerii"
                             class="card-img-top object-fit-cover" loading="lazy">
                      </div>
                      <div class="card-body p-2">
                        <form method="post" data-potwierdz="Usunąć to zdjęcie z galerii? Tego nie da się cofnąć.">
                          <input type="hidden" name="akcja" value="usun_zdjecie">
                          <input type="hidden" name="id" value="<?= (int) $zdjecie['id'] ?>">
                          <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                          <button class="btn btn-sm btn-outline-danger w-100">Usuń</button>
                        </form>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="card shadow-sm">
          <div class="card-header bg-white fw-semibold">
            Dodaj zdjęcie
          </div>
          <div class="card-body">
            <?php if ($bladGalerii !== ''): ?>
              <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($bladGalerii) ?>
              </div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data">
              <input type="hidden" name="akcja" value="dodaj_zdjecie">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">

              <div class="mb-3">
                <label for="zdjecie" class="form-label">Plik</label>
                <input id="zdjecie" name="zdjecie" type="file" class="form-control"
                       accept="image/jpeg,image/png,image/webp" required
                       <?= $bladGalerii !== '' ? 'autofocus' : '' ?>>
                <div class="form-text">JPG, PNG lub WebP, maks. <?= formatujRozmiar(limitUploadu()) ?>.</div>
              </div>

              <button type="submit" class="btn btn-primary w-100">Dodaj zdjęcie</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

</body>
</html>