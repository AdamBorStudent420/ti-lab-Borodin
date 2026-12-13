<?php
require_once __DIR__ . '/baza.php';

$pdo->exec('CREATE TABLE IF NOT EXISTS uzytkownicy (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  login TEXT NOT NULL UNIQUE,
  haslo_hash TEXT NOT NULL
)');

$pdo->exec('CREATE TABLE IF NOT EXISTS uslugi (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nazwa TEXT NOT NULL,
  cena INTEGER NOT NULL
)');

// Zdjęcia galerii: w bazie tylko nazwa pliku z img/galeria/
$pdo->exec('CREATE TABLE IF NOT EXISTS zdjecia (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  plik TEXT NOT NULL UNIQUE
)');

// Konto admina, gdy tabela jest pusta
$liczbaUzytkownikow = (int) $pdo->query('SELECT COUNT(*) FROM uzytkownicy')->fetchColumn();
if ($liczbaUzytkownikow === 0) {
  $z = $pdo->prepare('INSERT INTO uzytkownicy (login, haslo_hash) VALUES (:login, :hash)');
  $z->execute([
    'login' => 'admin',
    'hash' => password_hash('TwojeHaslo', PASSWORD_DEFAULT)
  ]);
}

// 4 usługi w cenniku, gdy tabela jest pusta
$liczbaUslug = (int) $pdo->query('SELECT COUNT(*) FROM uslugi')->fetchColumn();
if ($liczbaUslug === 0) {
  $uslugiStartowe = [
    ['nazwa' => 'Przegląd podstawowy', 'cena' => 120],
    ['nazwa' => 'Regulacja napędu', 'cena' => 60],
    ['nazwa' => 'Odpowietrzanie hamulców', 'cena' => 50],
    ['nazwa' => 'Centrowanie koła', 'cena' => 40],
  ];

  $dodajUsluge = $pdo->prepare('INSERT INTO uslugi (nazwa, cena) VALUES (:nazwa, :cena)');
  foreach ($uslugiStartowe as $u) {
    $dodajUsluge->execute($u);
  }
}

// Startowe zdjęcia galerii, gdy tabela jest pusta (tylko te, których pliki istnieją)
$liczbaZdjec = (int) $pdo->query('SELECT COUNT(*) FROM zdjecia')->fetchColumn();
if ($liczbaZdjec === 0) {
  $zdjeciaStartowe = [
    'warsztat-centrowanie.jpg',
    'sklep-rower-torowy.jpg',
    'serwis-tylne-kolo.jpg',
    'gravel-kamienica.jpg',
    'gravel-zwir.jpg',
  ];

  $dodajZdjecie = $pdo->prepare('INSERT INTO zdjecia (plik) VALUES (:plik)');
  foreach ($zdjeciaStartowe as $plik) {
    if (is_file(__DIR__ . '/img/galeria/' . $plik)) {
      $dodajZdjecie->execute(['plik' => $plik]);
    }
  }
}

echo "Baza gotowa.\n";