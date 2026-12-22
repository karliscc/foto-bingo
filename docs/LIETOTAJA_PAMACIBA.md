# Lietotāja pamācība — Foto Bingo

Šī pamācība palīdzēs soli pa solim izmantot „Foto Bingo” tīmekļa lietotni, pieslēgt tās MCP serveri mākslīgā intelekta asistentam **Claude** un atrisināt biežāk sastopamās kļūdas.

---

## 1. Kā lietot Foto Bingo tīmekļa lietotni

### A. Pasākuma organizatoram (`darbi.php`)
1. Atver administrācijas paneli pārlūkprogrammā: `https://xn--kri-1oa5y.lv/bingo/darbi.php`.
2. Pieslēdzies ar administrācijas paroli.
3. Izveido jaunu spēli — vari uzdevumus ievadīt manuāli vai izmantot **Claude AI ģeneratoru**, norādot vietu, tēmu, noskaņu, gadalaiku, auditoriju un īpašās piezīmes.
4. Lejupielādē spēles **QR kodu** (PNG formātā) vai nokopē unikālo spēles saiti (`index.php?g=HASH`), lai nosūtītu dalībniekiem.
5. Spēles laikā seko līdzi dalībnieku progresam, balsu skaitam un kopvērtējumam turpat `darbi.php`.

### B. Dalībniekiem (`index.php` un `gallery.php`)
1. Noskenē organizatora QR kodu vai atver spēles saiti savā viedtālrunī. Reģistrācija nav nepieciešama — ierīce tiek atpazīta anonīmi.
2. Izvēlies jebkuru brīvu Bingo uzdevumu, nofotografē vai izvēlies bildi un augšupielādē to. Pārlūks automātiski samazina attēla izmēru, lai taupītu mobilos datus.
3. Lai ērtāk redzētu atlikušos uzdevumus, izmanto filtru **„Paslēpt aizpildītos”**.
4. Atver balsošanas galeriju (`gallery.php?g=HASH`) un nobalso par labākajām bildēm (katrā uzdevuma šķirklī vari atdot 1 balsi no savas ierīces).

---

## 2. Kā pievienot MCP serveri Claude (soli pa solim)

MCP (Model Context Protocol) serveris ļauj Claude tieši nolasīt tavas „Foto Bingo” datubāzes informāciju par spēlēm, uzdevumiem un līderiem.

* **MCP servera adrese:** `https://xn--kri-1oa5y.lv/bingo/mcp.php`
* **Pieejamie rīki:** `list_games`, `get_game_tasks`, `get_game_leaderboard`

### 1. variants: Claude tīmekļa versijā (`claude.ai` — Pro, Max, Team vai Enterprise plāns)
1. Atver [claude.ai](https://claude.ai) un pieslēdzies savam kontam.
2. Apakšējā kreisajā stūrī noklikšķini uz sava vārda → **Settings → Connectors** (vai *Integrations* / *Customize → Connectors*).
3. Spied pogu **Add custom connector** (vai **`+`**).
4. Aizpildi laukus:
   * **Name:** `Foto Bingo`
   * **Remote MCP server URL:** `https://xn--kri-1oa5y.lv/bingo/mcp.php`
5. Saglabā iestatījumus un apstiprini pieslēgšanos.
6. Atver jaunu čatu un pārbaudi, vai pieejami `Foto Bingo` rīki.

### 2. variants: Claude Desktop lietotnē (bezmaksas alternatīva Windows / Mac)
1. Pārliecinies, ka datorā ir uzstādīts **Node.js**.
2. Atver Claude Desktop lietotni → **Settings → Developer → Edit Config**.
3. Failā `claude_desktop_config.json` pievieno šādu ierakstu:
   ```json
   {
     "mcpServers": {
       "foto-bingo": {
         "command": "npx",
         "args": ["-y", "mcp-remote", "https://xn--kri-1oa5y.lv/bingo/mcp.php"]
       }
     }
   }
   ```
4. Saglabā failu un pilnībā pārstartē Claude Desktop.
5. Čata logā parādīsies rīku ikona ar `foto-bingo` rīkiem.

---

## 3. Jautājumu piemēri, ko uzdot Claude

Kad savienotājs ir pievienots, vari Claude uzdot šādus jautājumus:
* *„Kādas Foto Bingo spēles šobrīd ir izveidotas un kādi ir to statusi?”* (izsauc `list_games`)
* *„Parādi visus uzdevumus spēlei ar ID = 1!”* (izsauc `get_game_tasks`)
* *„Kurš dalībnieks šobrīd ir līderis spēlē ar ID = 1 un cik bildes katrs ir izpildījis?”* (izsauc `get_game_leaderboard`)
* *„Parādi uzdevumus spēlei ar ID = 9999!”* (pārbauda, ka rīks korekti ziņo, ja dati nav atrasti)

---

## 4. Ko darīt kļūdu gadījumā (Biežākās problēmas un risinājumi)

| Problēma / Kļūda | Iespējamais iemesls | Risinājums |
| :--- | :--- | :--- |
| **`claude.ai` nav pogas „Add custom connector”** | Izmanto bezmaksas (Free) plānu vai Team kontā to nav ieslēdzis administrators. | Pārbaudi sadaļu **Settings → Billing** vai izmanto **2. variantu (Claude Desktop)** ar `mcp-remote`. |
| **Claude nesauc MCP rīkus, bet min atbildi** | Čatā nav aktivizēts `Foto Bingo` savienotājs vai jautājums bija pārāk vispārīgs. | Pārliecinies, ka savienotājs čatā ir ieslēgts, un jautājumā skaidri piemini *„izmantojot Foto Bingo rīkus”*. |
| **MCP serveris neatbild / rāda tīkla kļūdu** | Pagaidu savienojuma problēma vai kļūda `mcp.php` / datubāzes pieslēgumā. | Atver `https://xn--kri-1oa5y.lv/bingo/mcp.php` pārlūkprogrammā — tam jāatgriež JSON ar `"status": "ok"`. Ja rāda HTTP 500 kļūdu, pārbaudi `config.php` ceļu un servera kļūdu žurnālus. |
| **AI uzdevumu ģenerators (`ai_generate.php`) met HTTP 404 kļūdu** | Anthropic API ir atslēdzis (*retired*) veco modeļa ID. | Pārbaudi aktīvos modeļu ID (piem., caur `/v1/models` pieprasījumu) un nomaini modeļa nosaukumu failā `ai_generate.php`. |
| **Claude rāda vecus datus pēc izmaiņām lapā** | Claude izmanto iepriekšējās sarakstes kontekstu (atmiņu). | Sāc **jaunu čatu** un uzdod jautājumu vēlreiz, lai Claude piespiedu kārtā izsauktu MCP rīku no jauna. |
| **Dalībnieks neredz savas jau augšupielādētās bildes** | Notīrīti pārlūka dati, izmantots inkognito režīms vai cita ierīce. | Anonīmais ID glabājas konkrētā pārlūka `localStorage` — turpini spēli tajā pašā ierīcē un pārlūkā. |