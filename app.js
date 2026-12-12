const przycisk = document.querySelector('.menu-toggle');
const menu = document.querySelector('.menu');

przycisk.addEventListener('click', function () {
  const otwarte = menu.classList.toggle('menu--open');
  przycisk.setAttribute('aria-expanded', otwarte);
});

const statusInfo = document.querySelector('#status');
const tabelaBody = document.querySelector('.price-table tbody');

function pokazTabele(uslugi) {
  tabelaBody.textContent = '';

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

async function wczytajUslugi() {
  try {
    const odpowiedz = await fetch('api.php');
    if (!odpowiedz.ok) throw new Error('HTTP ' + odpowiedz.status);
    pokazTabele(await odpowiedz.json());
  } catch (blad) {
    statusInfo.textContent = 'Nie udało się wczytać cennika.';
  }
}

wczytajUslugi();