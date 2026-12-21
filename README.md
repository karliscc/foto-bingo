# Foto Bingo pārgājieniem

Tiešsaistes foto orientēšanās (Bingo) tīmekļa lietotne pārgājieniem un pasākumiem. Dalībnieki piedalās anonīmi no sava viedtālruņa, augšupielādē bildes ar automātisku kompresiju, balso galerijā, bet organizators var ģenerēt uzdevumus ar **Claude AI**, sekot līdzi progresam un izveidot QR kodus spēles uzsākšanai.

## Izmantotās tehnoloģijas
- **Backend:** PHP 8+, MySQL / MariaDB (PDO), GD bibliotēka (sīkbildēm)
- **Frontend:** HTML5, CSS3, JavaScript, jQuery, Canvas API (bilžu samazināšanai pirms augšupielādes)
- **QR kodi:** `qrcodejs`
- **MI integrācija:** Anthropic Claude API (cURL)

## Galvenās funkcijas
- **Dalībniekiem (`index.php?g=HASH`):**
    - Anonīma dalība ar unikālu ierīces ID (`localStorage`).
    - Automātiska bilžu samazināšana pārlūkprogrammā, lai ietaupītu mobilos datus dabā.
    - Dinamisks progresa skaitītājs un filtrs „Paslēpt aizpildītos”.
- **Balsošanas galerija (`gallery.php?g=HASH`):**
    - Iespēja apskatīt visas iesniegtās bildes pa uzdevumu šķirkļiem.
    - 1 balss no ierīces katrā šķirklī.
- **Administrācijas panelis (`darbi.php`):**
    - Vairāku neatkarīgu spēļu izveide un pārvaldība (caur `game_hash`).
    - AI uzdevumu ģenerators (`ai_generate.php`), kas sagatavo 6–20 uzdevumus pēc vietas, tēmas, noskaņas, gadalaika, auditorijas un īpašajām piezīmēm.
    - QR koda ģenerēšana katrai spēlei ar PNG lejupielādes iespēju.
    - Dalībnieku progress, kopvērtējuma tabula un uzvarētāju noteikšana katrā uzdevumā.

## Projekta struktūra
- `index.php` — dalībnieku spēles lapa
- `gallery.php` — bilžu apskates un balsošanas galerija
- `api.php` — aizmugursistēmas API (bilžu saglabāšana, sīkbildes, balsošana)
- `darbi.php` — administrācijas panelis
- `ai_generate.php` — Claude AI uzdevumu ģenerēšanas modulis
- `schema.sql` — MySQL datu bāzes struktūra (`bingo_` tabulas)
- `config.example.php` — konfigurācijas faila paraugs
- `gal_bingo/` — mape dalībnieku augšupielādētajām bildēm (tukša repozitorijā)

## Palaišanas norādes
1. Lejupielādē repozitoriju:
   ```bash
   git clone [https://github.com/karliscc/foto-bingo.git](https://github.com//karliscc/foto-bingo.git)