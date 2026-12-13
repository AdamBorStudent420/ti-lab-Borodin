const formularz = document.querySelector('#form-dodaj');
const tabelaBody = document.querySelector('#tabela-uslug');
const poleNazwa = document.querySelector('#nazwa');
const poleCena = document.querySelector('#cena');
const komunikat = document.querySelector('#api-komunikat');
const licznikUslug = document.querySelector('#liczba-uslug');

function pokazKomunikat(tresc, typ) {
  komunikat.className = `alert alert-${typ}`;
  komunikat.textContent = tresc;
}

function dodajWierszDoTabeli(usluga) {
  const wiersz = document.createElement('tr');

  const tdId = document.createElement('td');
  tdId.textContent = String(usluga.id);

  const tdNazwa = document.createElement('td');
  tdNazwa.textContent = usluga.nazwa;

  const tdCena = document.createElement('td');
  tdCena.className = 'text-end';
  tdCena.textContent = `${usluga.cena} zł`;

  const tdAkcje = document.createElement('td');
  tdAkcje.className = 'text-end';

  const formUsun = document.createElement('form');
  formUsun.method = 'post';
  formUsun.className = 'd-inline';

  const inputAkcja = document.createElement('input');
  inputAkcja.type = 'hidden';
  inputAkcja.name = 'akcja';
  inputAkcja.value = 'usun';

  const inputId = document.createElement('input');
  inputId.type = 'hidden';
  inputId.name = 'id';
  inputId.value = String(usluga.id);

  const przyciskUsun = document.createElement('button');
  przyciskUsun.className = 'btn btn-sm btn-outline-danger';
  przyciskUsun.textContent = 'Usuń';

  formUsun.append(inputAkcja, inputId, przyciskUsun);
  tdAkcje.append(formUsun);

  wiersz.append(tdId, tdNazwa, tdCena, tdAkcje);
  tabelaBody.append(wiersz);
}

formularz.addEventListener('submit', async function (event) {
  event.preventDefault();

  const nazwa = poleNazwa.value.trim();
  const cena = Number(poleCena.value);

  try {
    const odpowiedz = await fetch('api.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({ nazwa, cena })
    });

    const dane = await odpowiedz.json();

    if (!odpowiedz.ok) {
      pokazKomunikat(dane.blad || `Błąd serwera (${odpowiedz.status}).`, 'danger');
      return;
    }

    dodajWierszDoTabeli(dane);
    formularz.reset();
    poleNazwa.focus();

    if (licznikUslug) {
      licznikUslug.textContent = String(tabelaBody.querySelectorAll('tr').length);
    }

    pokazKomunikat(`Dodano usługę „${dane.nazwa}”.`, 'success');
  } catch (blad) {
    pokazKomunikat('Nie udało się połączyć z API.', 'danger');
  }
});

// Formularze z atrybutem data-potwierdz (np. usuwanie zdjęcia) pytają przed wysłaniem
document.addEventListener('submit', function (event) {
  const pytanie = event.target.dataset.potwierdz;
  if (pytanie && !confirm(pytanie)) {
    event.preventDefault();
  }
});