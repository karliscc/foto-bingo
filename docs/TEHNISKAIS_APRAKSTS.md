# Tehniskais apraksts — Foto Bingo

## 1. Projekta mērķis un uzbūves shēma
„Foto Bingo” ir tīmekļa lietotne foto orientēšanās spēlēm pārgājieniem un pasākumiem. Tā nodrošina piekļuvi vieniem un tiem pašiem datiem divos veidos: cilvēkam caur pārlūkprogrammu un mākslīgā intelekta asistentam (Claude) caur **MCP (Model Context Protocol)** serveri.

### Uzbūves shēma
```text
[ Lietotāja ierīce / Pārlūks ]              [ Claude / MI klients ]
  (index.php, gallery.php, darbi.php)                 |
               |                                      | HTTPS (JSON-RPC 2.0)
               | HTTPS / AJAX (jQuery)                v
               v                              [ mcp.php (MCP serveris) ]
    [ api.php / ai_generate.php ]                     |
               |                                      | Tikai lasīšanas (SELECT)
               +------------------+-------------------+
                                  v
                     [ MySQL / MariaDB (bingo_*) ]
                                  +
                     [ gal_bingo/ (attēlu mape) ]
```

* **Frontend:** HTML5, CSS3, JavaScript, jQuery, Canvas API (attēlu samazināšanai pārlūkā pirms augšupielādes), `qrcodejs`.
* **Backend:** PHP 8+, PDO datubāzes pieslēgumam, GD bibliotēka sīkbildēm, cURL pieprasījumiem uz Anthropic Claude API (`ai_generate.php`).
* **MCP serveris:** `mcp.php` — viegls JSON-RPC 2.0 galapunkts, kas strādā ar tiem pašiem MySQL datiem tikai lasīšanas režīmā.

---

## 2. Datubāzes tabulas un sasaiste
Datubāzē izmantots prefikss `bingo_`, lai tabulas būtu viegli nodalītas no citām sistēmām. Pilna struktūra atrodas failā `schema.sql`.

| Tabula | Galvenās kolonnas | Apraksts |
| :--- | :--- | :--- |
| **`bingo_games`** | `id` (PK), `game_hash`, `title`, `status`, `ai_location`, `ai_theme`, `ai_mood`, `ai_season`, `ai_audience`, `ai_notes` | Glabā katras spēles pamatdatus, unikālo publisko saites identifikatoru (`game_hash`) un MI uzdevumu ģenerēšanas parametrus. |
| **`bingo_tasks`** | `id` (PK), `game_id` (FK), `title` | Glabā konkrētās spēles foto uzdevumus. Saistīta ar `bingo_games.id` (`1:N`). |
| **`bingo_photos`** | `id` (PK), `game_id` (FK), `task_id` (FK), `user_hash`, `filename`, `votes_count` | Glabā dalībnieku augšupielādēto bilžu metadatus, anonīmo ierīces identifikatoru (`user_hash`) un balsu skaitu. |

---

## 3. MCP serveris un rīki (`mcp.php`)
MCP serveris darbojas adresē `https://xn--kri-1oa5y.lv/bingo/mcp.php` (protokols: JSON-RPC 2.0 / Streamable HTTP). Visi rīki ir **tikai lasāmi (`read-only`)**, tāpēc MI nevar nejauši izdzēst vai sabojāt spēles datus.

| Rīka nosaukums | Ievades parametri | Ko atgriež | Kad lietot |
| :--- | :--- | :--- | :--- |
| **`list_games`** | Nav | Masīvu ar visām spēlēm (`id`, `game_hash`, `title`, `status`, `ai_location`, `ai_theme`, `ai_season`, `ai_audience`). | Kad nepieciešams redzēt esošo spēļu sarakstu vai atrast konkrētas spēles `id`. |
| **`get_game_tasks`** | `game_id` (int, obligāts) | Konkrētās spēles uzdevumu sarakstu (`id`, `title`). | Kad jāparāda konkrētās spēles foto uzdevumi. |
| **`get_game_leaderboard`** | `game_id` (int, obligāts) | Kopējo uzdevumu skaitu (`total_tasks`) un dalībnieku rezultātus (`participant_short_id`, `done_count`, `total_votes`, `best_photo_votes`). | Kad jānosaka spēles līderis vai dalībnieku progress. |

* **Drošības princips:** Dalībnieku `user_hash` vērtības netiek atgrieztas pilnībā — tiek izmantots `SUBSTRING(user_hash, 1, 8)`.

---

## 4. Palaišana lokāli
1. Lejupielādē vai klonē repozitoriju:
   ```bash
   git clone https://github.com/TAVS_LIETOTAJVARD/foto-bingo.git
   ```
2. Izveido MySQL/MariaDB datubāzi un importē failu `schema.sql`.
3. Nokopē `config.example.php` uz `config.php` un aizpildi:
    * `$db_host`, `$db_user`, `$db_pass`, `$db_name` — datubāzes piekļuves dati;
    * `$admin_password` — administrācijas paneļa (`darbi.php`) parole;
    * `$anthropic_api_key` — Anthropic Claude API atslēga uzdevumu ģeneratoram.
4. Pārliecinies, ka mapei `gal_bingo/` ir rakstīšanas tiesības (`755` vai `775`).
5. Palaid projektu caur lokālo PHP serveri (piem., XAMPP, Laragon vai `php -S localhost:8000`).

---

## 5. Izvietošana (Deployment) un drošība
* **Mitināšana:** Projekts izvietots Plesk vidē domēnā `kārķi.lv` (direktorija `/bingo/`).
* **Konfigurācijas aizsardzība:** Īstais `config.php` fails ar datubāzes parolēm un Anthropic API atslēgu tiek glabāts **ārpus publiskās `httpdocs` mapes** (`/var/www/vhosts/baltic.map/config_secret/config.php`).
* **Git un `.gitignore`:** Repozitorijā netiek iekļauti īstie konfigurācijas faili, pagaidu testa skripti (`test_models.php`), redaktora iestatījumi (`.idea/`) un dalībnieku augšupielādētās bildes (`gal_bingo/*`).

---

## 6. Zināmie ierobežojumi
* **Anonīmā balsošana un dalība:** Dalībnieks tiek identificēts pēc pārlūka `localStorage` heša, tāpēc, notīrot pārlūka datus vai izmantojot citu ierīci/inkognito režīmu, lietotājs tiek uztverts kā jauns dalībnieks.
* **MCP servera piekļuve:** `mcp.php` šobrīd strādā bez papildu Bearer Token autorizācijas, tāpēc tajā tiek atgriezti tikai publiski pieļaujami, anonimizēti spēļu dati (bez personu datiem vai pilniem `user_hash`).
* **MI uzdevumu ģenerators:** `ai_generate.php` ir atkarīgs no aktīva Anthropic Claude API modeļa ID (ja kāds modelis tiek atslēgts, ID jāatjauno kodā vai konfigurācijā).
* **Servera diska vieta:** Augšupielādētie attēli glabājas failu sistēmā (`gal_bingo/`), tāpēc ļoti lieliem pasākumiem ilgtermiņā būtu nepieciešama regulāra tīrīšana vai mākoņkrātuves integrācija.