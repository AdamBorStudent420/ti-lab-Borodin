const przycisk = document.querySelector('.menu-toggle');
const menu = document.querySelector('.menu');

przycisk.addEventListener('click', function () {
  const otwarte = menu.classList.toggle('menu--open');
  przycisk.setAttribute('aria-expanded', otwarte);
});

const statusInfo = document.querySelector('#status');
const tabelaBody = document.querySelector('.price-table tbody');
const poleMax = document.querySelector('#max');
const poleSortuj = document.querySelector('#sortuj');
const wykres = document.querySelector('#wykres');

const SVG_NS = 'http://www.w3.org/2000/svg';

// Ostatnio pobrana lista z API – sortowanie nie wymaga ponownego zapytania
let wczytaneUslugi = [];

// Collator 'pl' układa polskie litery poprawnie (Ł po L, nie po Z)
const porownajNazwy = new Intl.Collator('pl').compare;

function posortuj(uslugi, tryb) {
  const kopia = [...uslugi];

  if (tryb === 'nazwa') {
    kopia.sort((a, b) => porownajNazwy(a.nazwa, b.nazwa));
  } else if (tryb === 'cena-rosnaco') {
    kopia.sort((a, b) => Number(a.cena) - Number(b.cena) || porownajNazwy(a.nazwa, b.nazwa));
  } else if (tryb === 'cena-malejaco') {
    kopia.sort((a, b) => Number(b.cena) - Number(a.cena) || porownajNazwy(a.nazwa, b.nazwa));
  }

  return kopia;
}

function odswiezWidok() {
  const uslugi = posortuj(wczytaneUslugi, poleSortuj.value);
  pokazTabele(uslugi);
  rysujWykres(uslugi);
}

function pokazTabele(uslugi) {
  tabelaBody.textContent = '';

  if (uslugi.length === 0) {
    const wiersz = document.createElement('tr');
    const komorka = document.createElement('td');
    komorka.colSpan = 2;
    komorka.textContent = 'Brak usług w wybranym zakresie cenowym.';
    wiersz.append(komorka);
    tabelaBody.append(wiersz);
    statusInfo.textContent = '';
    return;
  }

  for (const usluga of uslugi) {
    const wiersz = document.createElement('tr');

    const komorkaNazwa = document.createElement('td');
    komorkaNazwa.textContent = usluga.nazwa;

    const komorkaCena = document.createElement('td');
    komorkaCena.className = 'num';
    komorkaCena.textContent = `${usluga.cena} zł`;

    wiersz.append(komorkaNazwa, komorkaCena);
    tabelaBody.append(wiersz);
  }

  statusInfo.textContent = '';
}

function rysujWykres(uslugi) {
  wykres.textContent = '';

  if (uslugi.length === 0) {
    wykres.setAttribute('viewBox', '0 0 600 50');
    const tekst = document.createElementNS(SVG_NS, 'text');
    tekst.setAttribute('x', '300');
    tekst.setAttribute('y', '30');
    tekst.setAttribute('text-anchor', 'middle');
    tekst.setAttribute('fill', '#64748b');
    tekst.setAttribute('font-size', '14');
    tekst.textContent = 'Brak danych do wyświetlenia na wykresie.';
    wykres.append(tekst);
    return;
  }

  const wysokoscWiersza = 36;
  const wysokoscCalkowita = uslugi.length * wysokoscWiersza + 16;
  const maxCena = Math.max(...uslugi.map((u) => Number(u.cena)), 1);

  wykres.setAttribute('viewBox', `0 0 660 ${wysokoscCalkowita}`);

  uslugi.forEach((usluga, i) => {
    const y = 12 + i * wysokoscWiersza;
    const cena = Number(usluga.cena);
    const szerokoscSlupka = Math.max(4, (cena / maxCena) * 280);

    const etykieta = document.createElementNS(SVG_NS, 'text');
    etykieta.setAttribute('x', '0');
    etykieta.setAttribute('y', String(y + 16));
    etykieta.setAttribute('fill', '#1e293b');
    etykieta.setAttribute('font-size', '14');
    etykieta.textContent = usluga.nazwa;

    const slupek = document.createElementNS(SVG_NS, 'rect');
    slupek.setAttribute('x', '290');
    slupek.setAttribute('y', String(y));
    slupek.setAttribute('width', String(szerokoscSlupka));
    slupek.setAttribute('height', '22');
    slupek.setAttribute('rx', '6');
    slupek.setAttribute('fill', '#0284c7');

    const wartosc = document.createElementNS(SVG_NS, 'text');
    wartosc.setAttribute('x', String(290 + szerokoscSlupka + 10));
    wartosc.setAttribute('y', String(y + 16));
    wartosc.setAttribute('fill', '#0284c7');
    wartosc.setAttribute('font-size', '14');
    wartosc.setAttribute('font-weight', '600');
    wartosc.textContent = `${cena} zł`;

    wykres.append(etykieta, slupek, wartosc);
  });
}

async function wczytajUslugi(max = '') {
  const adres = max === ''
    ? 'api.php'
    : 'api.php?max=' + encodeURIComponent(max);

  try {
    const odpowiedz = await fetch(adres);
    if (!odpowiedz.ok) throw new Error('HTTP ' + odpowiedz.status);
    wczytaneUslugi = await odpowiedz.json();
    odswiezWidok();
  } catch (blad) {
    statusInfo.textContent = 'Nie udało się wczytać cennika.';
  }
}

let timer;
poleMax.addEventListener('input', function () {
  clearTimeout(timer);
  timer = setTimeout(() => {
    wczytajUslugi(poleMax.value.trim());
  }, 300);
});

poleSortuj.addEventListener('change', odswiezWidok);

// Galeria: kliknięcie miniatury otwiera pełne zdjęcie w oknie <dialog>.
// Bez JavaScriptu link po prostu otwiera zdjęcie w przeglądarce.
const galeria = document.querySelector('.gallery');
const lightbox = document.querySelector('#lightbox');
const lightboxZdjecie = lightbox.querySelector('img');

// Gdy w bazie nie ma zdjęć, sekcji galerii nie ma na stronie
if (galeria) {
  galeria.addEventListener('click', function (zdarzenie) {
    const link = zdarzenie.target.closest('.gallery__link');
    if (!link) return;

    zdarzenie.preventDefault();
    lightboxZdjecie.src = link.href;
    // Opis tylko dla czytników ekranu – na ekranie zdjęcie jest bez podpisu
    lightboxZdjecie.alt = link.querySelector('img').alt;
    lightbox.showModal();
  });
}

// Zamykanie: przycisk ×, kliknięcie w ciemne tło (Esc obsługuje sam <dialog>)
lightbox.addEventListener('click', function (zdarzenie) {
  if (zdarzenie.target === lightbox || zdarzenie.target.closest('.lightbox__close')) {
    lightbox.close();
  }
});

// Po zamknięciu czyścimy zdjęcie, żeby przy następnym nie mignęło poprzednie
lightbox.addEventListener('close', function () {
  lightboxZdjecie.removeAttribute('src');
});

wczytajUslugi();