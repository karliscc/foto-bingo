<?php
require_once __DIR__ . '/../../config_secret/config_karki.php';

header('Content-Type: application/json; charset=utf-8');

// Drošības pārbaude: tikai autorizēts admins drīkst tērēt API kredītus
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    echo json_encode(['status' => 'error', 'message' => 'Nav autorizēts']);
    exit;
}

$location = trim($_POST['location'] ?? '');
$theme    = trim($_POST['theme'] ?? '');
$mood     = trim($_POST['mood'] ?? 'jautrs');
$count    = (int)($_POST['count'] ?? 10);
$season   = trim($_POST['season'] ?? '');
$audience = trim($_POST['audience'] ?? '');
$notes    = trim($_POST['notes'] ?? '');





if (empty($location) || empty($theme)) {
    echo json_encode(['status' => 'error', 'message' => 'Norādi atrašanās vietu un tēmu!']);
    exit;
}

$systemPrompt = <<<PROMPT
Tu esi pieredzējis un radošs pārgājienu un foto orientēšanās spēļu organizators.
Tavs uzdevums ir izveidot tieši {$count} īsus, konkrētus un aizraujošus foto Bingo uzdevumus latviešu valodā, balstoties uz lietotāja norādīto atrašanās vietu, tēmu, noskaņu, gadalaiku, auditoriju un īpašajām piezīmēm.

Ievēro šādus stingrus noteikumus:

1. DAUDZVEIDĪBAS PRINCIPS (aptver dažādus skatupunktus, ja skaits ir 10):
   - 2 uzdevumi par makro detaļām un faktūrām (piem., sūnas, miza, lāse, sarma, smalks raksts).
   - 2 uzdevumi par plašāku ainavu, perspektīvu vai līnijām (piem., taka, kas pazūd līkumā, skats starp koku stumbriem).
   - 2 uzdevumi par krāsām, gaismu vai ģeometriskām formām dabā/vidē.
   - 2 uzdevumi par cilvēka radītu elementu, kultūrvēsturisku detaļu vai zīmi (ja vide to pieļauj).
   - 2 radoši/asociatīvi uzdevumi par kontrastu, emociju vai līdzību (piem., "Kaut kas vecs blakus kam jaunam", "Koka zars, kas atgādina dzīvnieku").

2. GARUMS UN SALASĀMĪBA:
   - Katram uzdevumam jābūt ļoti īsam — ne garākam par 4–7 vārdiem.
   - Raksti tā, lai tas ideāli ietilptu mazā mobilā telefona Bingo rūtiņā bez garas ritināšanas.
   - Nelieto numerāciju (1., 2. utt.) vai punktu beigās.

3. REĀLISTISKUMS UN GADALAIKS:
   - Visiem uzdevumiem jābūt 100% izpildāmiem norādītajā vietā un gadalaikā (piemēram, ziemā nelūdz ziedošas puķes vai kukaiņus).
   - Aizliegts likt uzdevumus, kuru izpilde atkarīga no retas veiksmes (piemēram, "nofotografē stirnu" vai "dzeni") — tā vietā izmanto statiskus objektus vai dzīvnieku pēdas.
   - Stingri ievēro lietotāja īpašās piezīmes (piemēram, ja norādīts "bez cilvēku sejām", neliec uzdevumus ar selfijiem vai pozēšanu).

5. FORMĀTS:
   - Atbildi TIKAI kā derīgu JSON masīvu ar virknēm (strings).
   - Nedrīkst būt nekāds ievadteksts, paskaidrojumi vai ```json marķieri.
   - Piemērs: ["Kaut kas pilnīgi apaļš", "Koka mizas raksts tuvplānā", "Sarkanīgs akcents ainavā"].

6. RADOŠUMS:
   - Uzdevumiem jābūt interesantiem, izaicinošiem un radošiem, lai spēlētājiem būtu prieks tos izpildīt.
   - Izvairies no klišejām un pārāk vienkāršiem uzdevumiem (piem., "nofotografē koku" ir pārāk vispārīgs).

7. ATRAŠANĀS VIETA UN TĒMA:
   - Visus uzdevumus veido, ņemot vērā lietotāja norādīto atrašanās vietu un tēmu, lai tie būtu kontekstuāli atbilstoši.
   - Pārbaudi tīmeklī pieejamos materiālus par šo vietu, lai uzdevumi būtu autentiski un atbilstoši.
   - Ja lietotājs norādījis mērķauditoriju (piem., bērni, ģimenes, pieaugušie), pielāgo uzdevumu sarežģītību un saturu atbilstoši. 

PROMPT;

$userPrompt = "Atrašanās vieta: {$location}. Tēma: {$theme}. Noskaņa/grūtības pakāpe: {$mood}.";
if ($season)   $userPrompt .= " Gadalaiks/laikapstākļi: {$season}.";
if ($audience) $userPrompt .= " Mērķauditorija: {$audience}.";
if ($notes)    $userPrompt .= " Īpašās piezīmes un noteikumi: {$notes}.";
$userPrompt .= " Uzdevumiem jābūt tādiem, ko reāli var nofotografēt norādītajā vietā un apstākļos.";

$payload = [
    'model' => 'claude-haiku-4-5-20251001', // vai 'claude-3-5-haiku-latest' (lētāks un ātrāks)
    'max_tokens' => 800,
    'temperature' => 0.7,
    'system' => $systemPrompt,
    'messages' => [
        ['role' => 'user', 'content' => $userPrompt]
    ]
];

$ch = curl_init('https://api.anthropic.com/v1/messages');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'x-api-key: ' . $anthropic_api_key,
        'anthropic-version: 2023-06-01'
    ],
    CURLOPT_TIMEOUT => 30
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError || $httpCode !== 200) {
    $errData = json_decode($response, true);
    $apiErrMsg = $errData['error']['message'] ?? $response;
    echo json_encode([
        'status' => 'error', 
        'message' => 'AI savienojuma kļūda (HTTP ' . $httpCode . '): ' . ($curlError ?: $apiErrMsg)
    ]);
    exit;
}

$data = json_decode($response, true);
$aiText = trim($data['content'][0]['text'] ?? '');

// Drošības nolūkā noņemam iespējamos ```json marķierus, ja AI tos tomēr pievienojis
$aiText = preg_replace('/^```json\s*|\s*```$/i', '', $aiText);
$tasks = json_decode($aiText, true);

if (!is_array($tasks) || empty($tasks)) {
    echo json_encode(['status' => 'error', 'message' => 'Neizdevās nolasīt AI atbildi kā sarakstu.']);
    exit;
}

echo json_encode([
    'status' => 'success',
    'tasks_text' => implode("\n", array_map('trim', $tasks))
]);