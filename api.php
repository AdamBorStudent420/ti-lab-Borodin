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

odpowiedz(405, ['blad' => 'Metoda niedozwolona.']);