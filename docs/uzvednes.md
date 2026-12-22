# Uzvedņu žurnāls — Foto Bingo

Šajā dokumentā ir apkopotas galvenās uzvednes (prompts), kas izmantotas „Foto Bingo” tīmekļa lietotnes un MCP servera izstrādes gaitā, kā arī vismaz 3 reālas MI kļūdas vai neprecizitātes, kuras tika pamanītas un izlabotas.

---

## 1. Svarīgākās uzvednes pa posmiem

### 1. posms: Projektēšana, datubāze un API kļūdas
- *„Konteksts: Dodamies pārgājienā, katrs dalībnieks pārgājiena laikā saņems uzdevumu sakrāt 10 tematiskas fotogrāfijas. Rezultātā no visiem attēliem jāatlasa labākā komplekta autors. Tā kā gājēju skaits ir liels, tad manuāla attēlu apkopošana un grupēšana būs sarežģīta.

Loma: tu esi lietotņu arhitekts.

Uzdevums:

Izveido tiešsaistes fotogrāfiju augšupielādes lapu, izmantojot PHP, JavaScript, jQuery un MySQL.

Lai zinātu kādas tēma foto dalībnieks augšupielādē, lapu izveido pēc Bingo principa - dalībnieks nofotografē un izvēlas lauku, kuram pievienot attēlu.

Visiem dalībniekiem ir viena ieejas saite, katra dalībnieka foto ir jāspēj atšķirt un apkopot. 

Augšupielādējamie attēli ir jāsamazina līdz datora ekrānam piemērotam izmēram un kvalitātei, jāizvieto direktorijā "gal_bingo".

Bingo aizpildīšanas laikā, dalībnieka aizpildītie Bingo "lauki" jāaizstāj ar pievienotā attēla sīkbildi, augšupielāde no šī lauka jāaizliedz.

Dalībnieks piedalās anonīmi.

Katram dalībniekam tiek piešķirts unikāls id (hash), pēc kura beigās varētu atpazīt uzvarētāju.

Atsevišķa lapa, kurā ir visu unikālās Bingo spēles lauka šķirkļi ar iespēju vienreiz no katras iekārtas balsot par vienu katra šķirkļa attēlu.



Admin pusē:
    redzams dalībnieku progress;
    balsošanas atvēršanas un slēgšanas iespēja;
    attēla labošanas (rotācija), dzēšanas iespēja;
    Bingo spēles izveidošana, uzdevumu pievienošana, labošana;
    Bingo spēles statusa maiņa (sagatave/aktuāla/beigusies);
    Dzēšot konkrēto spēli, tiek izdzēsti visi ar to saistītie attēli un ieraksti datu bāzē.

Ja tev rodas labāka risinājuma ideja piedāvā to.”*
- *„Kļūda: AI savienojuma kļūda (HTTP 404): model: claude-sonnet-4-20250514 was not found. It was retired on 2026-06-15.”*

### 2. posms: Git, GitHub un projekta struktūra
- *„Kā veikt 3. soli, ja izmantoju JetBrains PhpStorm 2023.3.6?”*
- *„Ja es Git gribu ielikt tikai vienu direktoriju no visa projekta?”*


---

## 2. Vismaz 3 MI kļūdas: kas bija nepareizi, kā pamanīju un kā izlaboju

### 1. kļūda: Novecojis Anthropic Claude API modeļa ID (HTTP 404)
- **Kas bija nepareizi:** Sākotnējā `ai_generate.php` koda versijā tika izmantots modeļa nosaukums `claude-sonnet-4-20250514`, kas 2026. gada 15. jūnijā tika oficiāli atslēgts (*retired*).
- **Kā to pamanīju:** Testējot AI uzdevumu ģenerēšanu lietotnē, serveris atgrieza kļūdu: `AI savienojuma kļūda (HTTP 404): model: claude-sonnet-4-20250514 was not found`.
- **Kā izlaboju:** Izveidoju pagaidu pārbaudes skriptu `test_models.php`, kas ar `cURL` pieprasījumu uz `https://api.anthropic.com/v1/models` nolasīja tieši manai API atslēgai aktīvo modeļu sarakstu, nomainīju modeļa ID failā `ai_generate.php` un pēc testa izdzēsu `test_models.php` no servera.

### 2. kļūda: Git repozitorija piesaiste nepareizajā mapē un PhpStorm `.idea/` faili
- **Kas bija nepareizi:** Sākotnējās norādēs nebija paredzēts, ka lielākajā vecākmapē (`karki/`) jau pastāv `.git` mape, kā arī tas, ka PhpStorm automātiski izveido savu iekšējo `.idea/.gitignore`.
- **Kā to pamanīju:** Atverot tikai `bingo/` mapi kā atsevišķu projektu PhpStorm, panelī *Unversioned Files* parādījās visi pārējie `karki/` faili un divi dažādi `.gitignore` faili. Turklāt pēc *Push* faili nebija redzami GitHub sākumlapā, jo lokālais zars saucās `master`, nevis `main`.
- **Kā izlaboju:** Noņēmu veco *Directory Mapping* PhpStorm iestatījumos, inicializēju tīru `git init` tieši `bingo/` mapē, pievienoju `.idea/` galvenajā `.gitignore` failā un GitHub iestatījumos vai ar `git branch -M main` sakārtoju galveno zaru.

### 3. kļūda: Nepilnīgs pieņēmums par Claude tīmekļa versijas savienotāja pieejamību
- **Kas bija nepareizi:** Sākotnējā instrukcijā par MCP servera (`mcp.php`) pieslēgšanu bija minēts tikai ceļš caur `claude.ai` pogu **Add custom connector**, neņemot vērā konta plāna ierobežojumus.
- **Kā to pamanīju:** Atverot `claude.ai` iestatījumus, poga *Add custom connector* vispār netika rādīta.
- **Kā izlaboju:** Pārbaudīju alternatīvos ceļus un dokumentēju divus risinājumus (`docs/LIETOTAJA_PAMACIBA.md`): gan `claude.ai` maksas plāniem (Pro/Max/Team), gan bezmaksas alternatīvu ar **Claude Desktop** un `mcp-remote` tiltu failā `claude_desktop_config.json`.