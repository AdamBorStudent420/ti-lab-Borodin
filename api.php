<?php
declare(strict_types=1);

require_once __DIR__ . '/baza.php';

header('Content-Type: application/json; charset=utf-8');

function odpowiedz(int $kod, array $dane): void {
  http_response_code($kod);
  echo json_encode($dane, JSON_UNESCAPED_UNICODE);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  if (isset($_GET['max']) && $_GET['max'] !== '') {
    $max = filter_input(INPUT_GET, 'max', FILTER_VALIDATE_INT);
    if ($max === false || $max < 0) {
      odpowiedz(400, ['blad' => 'Nieprawidłowa maksymalna cena.']);
    }

    $z = $pdo->prepare('SELECT id, nazwa, cena FROM uslugi WHERE cena <= :max ORDER BY id');
    $z->execute(['max' => $max]);
    $uslugi = $z->fetchAll();
  } else {
    $uslugi = $pdo->query('SELECT id, nazwa, cena FROM uslugi ORDER BY id')->fetchAll();
  }

  odpowiedz(200, $uslugi);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  session_start();

  if (empty($_SESSION['uzytkownik'])) {
    odpowiedz(401, ['blad' => 'Wymagane logowanie.']);
  }

  if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    odpowiedz(415, ['blad' => 'Wymagany format application/json.']);
  }

  $dane = json_decode(file_get_contents('php://input'), true);
  if (!is_array($dane)) {
    odpowiedz(400, ['blad' => 'Nieprawidłowy format JSON.']);
  }

  $nazwa = trim((string) ($dane['nazwa'] ?? ''));
  $cena = filter_var($dane['cena'] ?? null, FILTER_VALIDATE_INT);

  if ($nazwa === '' || mb_strlen($nazwa) > 100 || $cena === false || $cena < 1) {
    odpowiedz(400, ['blad' => 'Podaj poprawną nazwę (maks. 100 znaków) i cenę (min. 1 zł).']);
  }

  $z = $pdo->prepare('INSERT INTO uslugi (nazwa, cena) VALUES (:nazwa, :cena)');
  $z->execute([
    'nazwa' => $nazwa,
    'cena' => $cena
  ]);

  odpowiedz(201, [
    'id' => (int) $pdo->lastInsertId(),
    'nazwa' => $nazwa,
    'cena' => $cena
  ]);
}

odpowiedz(405, ['blad' => 'Metoda niedozwolona.']);