<?php
// Funkcje do zapisywania i usuwania zdjęć galerii (używa ich admin.php)

const GALERIA_KATALOG = __DIR__ . '/img/galeria';
const GALERIA_MINIATURY = __DIR__ . '/img/galeria/miniatury';

const MAKS_ROZMIAR_PLIKU = 10 * 1024 * 1024;  // własny limit aplikacji: 10 MB
const MAKS_PIKSELI = 40000000;                // ok. 40 Mpx – większe zdjęcia nie zmieszczą się w pamięci PHP

// Zamienia wartość z php.ini, np. "2M", na bajty ("0" oznacza brak limitu)
function naBajty(string $wartosc): int {
  $wartosc = trim($wartosc);
  $mnoznik = match (strtoupper(substr($wartosc, -1))) {
    'G' => 1024 * 1024 * 1024,
    'M' => 1024 * 1024,
    'K' => 1024,
    default => 1,
  };
  $bajty = (int) $wartosc * $mnoznik;
  return $bajty > 0 ? $bajty : PHP_INT_MAX;
}

// Największy plik, jaki naprawdę dotrze do skryptu: najmniejszy z limitów PHP i aplikacji
function limitUploadu(): int {
  return min(
    naBajty((string) ini_get('upload_max_filesize')),
    naBajty((string) ini_get('post_max_size')),
    MAKS_ROZMIAR_PLIKU
  );
}

function formatujRozmiar(int $bajty): string {
  return round($bajty / 1024 / 1024, 1) . ' MB';
}

// Zdjęcia z telefonu bywają zapisane „bokiem” z informacją o obrocie w EXIF.
// GD tej informacji nie czyta, więc obracamy obraz sami.
function obrocWedlugExif(GdImage $obraz, string $sciezka, int $typ): GdImage {
  if ($typ !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
    return $obraz;
  }

  $exif = @exif_read_data($sciezka);
  $kat = match ((int) ($exif['Orientation'] ?? 1)) {
    3 => 180,
    6 => -90,
    8 => 90,
    default => 0,
  };

  if ($kat === 0) {
    return $obraz;
  }

  $obrocony = imagerotate($obraz, $kat, 0);
  return $obrocony !== false ? $obrocony : $obraz;
}

// Zapisuje pomniejszoną kopię jako JPG (nigdy nie powiększa).
// $pokryj = false: całe zdjęcie mieści się w ramce (pełna wersja),
// $pokryj = true: zdjęcie wypełnia ramkę, nadmiar przycina CSS (miniatura).
function zapiszPomniejszone(GdImage $obraz, string $cel, int $maksSzer, int $maksWys, bool $pokryj): void {
  $szer = imagesx($obraz);
  $wys = imagesy($obraz);

  $skala = $pokryj
    ? max($maksSzer / $szer, $maksWys / $wys)
    : min($maksSzer / $szer, $maksWys / $wys);
  $skala = min($skala, 1);

  $nowaSzer = max(1, (int) round($szer * $skala));
  $nowaWys = max(1, (int) round($wys * $skala));

  $nowy = imagecreatetruecolor($nowaSzer, $nowaWys);
  // Białe tło pod przezroczyste PNG/WebP (JPG nie ma przezroczystości)
  imagefill($nowy, 0, 0, imagecolorallocate($nowy, 255, 255, 255));
  imagecopyresampled($nowy, $obraz, 0, 0, 0, 0, $nowaSzer, $nowaWys, $szer, $wys);

  if (!imagejpeg($nowy, $cel, 85)) {
    throw new RuntimeException('Nie udało się zapisać zdjęcia na serwerze (sprawdź uprawnienia do folderu img/galeria).');
  }
}

// Sprawdza wgrany plik i zapisuje pełną wersję oraz miniaturę.
// Zwraca nazwę nowego pliku albo rzuca RuntimeException z komunikatem dla użytkownika.
function zapiszWgraneZdjecie(array $plik): string {
  $kodBledu = $plik['error'] ?? UPLOAD_ERR_NO_FILE;

  if ($kodBledu === UPLOAD_ERR_NO_FILE) {
    throw new RuntimeException('Wybierz plik ze zdjęciem.');
  }
  if ($kodBledu === UPLOAD_ERR_INI_SIZE || $kodBledu === UPLOAD_ERR_FORM_SIZE
      || ($kodBledu === UPLOAD_ERR_OK && $plik['size'] > limitUploadu())) {
    throw new RuntimeException('Plik jest za duży (maks. ' . formatujRozmiar(limitUploadu()) . ').');
  }
  if ($kodBledu !== UPLOAD_ERR_OK || !is_uploaded_file($plik['tmp_name'])) {
    throw new RuntimeException('Nie udało się wgrać pliku. Spróbuj ponownie.');
  }

  // Typ sprawdzamy po zawartości pliku, a nie po rozszerzeniu z nazwy
  $wczytaj = [
    IMAGETYPE_JPEG => 'imagecreatefromjpeg',
    IMAGETYPE_PNG => 'imagecreatefrompng',
    IMAGETYPE_WEBP => 'imagecreatefromwebp',
  ];
  $info = @getimagesize($plik['tmp_name']);
  if ($info === false || !isset($wczytaj[$info[2]])) {
    throw new RuntimeException('Dozwolone są tylko zdjęcia JPG, PNG lub WebP.');
  }
  if ($info[0] * $info[1] > MAKS_PIKSELI) {
    throw new RuntimeException('Zdjęcie ma za dużą rozdzielczość (maks. ok. 40 Mpx).');
  }

  $obraz = @$wczytaj[$info[2]]($plik['tmp_name']);
  if ($obraz === false) {
    throw new RuntimeException('Nie udało się odczytać zdjęcia – plik może być uszkodzony.');
  }
  $obraz = obrocWedlugExif($obraz, $plik['tmp_name'], $info[2]);

  // Losowa nazwa: nie nadpisze innego pliku i nie zależy od nazwy podanej przez użytkownika
  $nazwa = bin2hex(random_bytes(8)) . '.jpg';

  try {
    zapiszPomniejszone($obraz, GALERIA_KATALOG . '/' . $nazwa, 2000, 2000, false);
    zapiszPomniejszone($obraz, GALERIA_MINIATURY . '/' . $nazwa, 560, 420, true);
  } catch (RuntimeException $e) {
    usunPlikiZdjecia($nazwa);
    throw $e;
  }

  return $nazwa;
}

// Usuwa pełną wersję i miniaturę zdjęcia
function usunPlikiZdjecia(string $plik): void {
  $plik = basename($plik);

  // Tylko nazwy w formacie używanym w galerii – nic spoza img/galeria
  if (!preg_match('/^[a-z0-9-]+\.(jpg|jpeg|png|webp)$/', $plik)) {
    return;
  }

  foreach ([GALERIA_KATALOG, GALERIA_MINIATURY] as $katalog) {
    if (is_file("$katalog/$plik")) {
      unlink("$katalog/$plik");
    }
  }
}
