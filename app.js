const przycisk = document.querySelector('.menu-toggle');
const menu = document.querySelector('.menu');

przycisk.addEventListener('click', function () {
  const otwarte = menu.classList.toggle('menu--open');
  przycisk.setAttribute('aria-expanded', otwarte);
});

const statusInfo = document.querySelector('#status');
const tabelaBody = document.querySelector('.price-table tbody');
const poleMax = document.querySelector('#max');
const wykres = document.querySelector('#wykres');

const SVG_NS = 'http://www.w3.org/2000/svg';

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

  wykres.setAttribute('viewBox', `0 0 600 ${wysokoscCalkowita}`);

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
    slupek.setAttribute('x', '230');
    slupek.setAttribute('y', String(y));
    slupek.setAttribute('width', String(szerokoscSlupka));
    slupek.setAttribute('height', '22');
    slupek.setAttribute('rx', '6');
    slupek.setAttribute('fill', '#0284c7');

    const wartosc = document.createElementNS(SVG_NS, 'text');
    wartosc.setAttribute('x', String(230 + szerokoscSlupka + 10));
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
    const uslugi = await odpowiedz.json();
    pokazTabele(uslugi);
    rysujWykres(uslugi);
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

wczytajUslugi();