<?php
// bingo/mcp.php — Viegls MCP serveris (Streamable HTTP / JSON-RPC 2.0) priekš Claude
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Ja kāds atver adresi pārlūkprogrammā (GET) — parādām īsu statusa info
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'name' => 'foto-bingo-mcp',
        'version' => '1.0.0',
        'protocol' => 'MCP JSON-RPC 2.0',
        'status' => 'ok',
        'tools' => ['list_games', 'get_game_tasks', 'get_game_leaderboard']
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

require_once __DIR__ . '/../../config_secret/config_karki.php';

$rawInput = file_get_contents('php://input');
$request = json_decode($rawInput, true);

if (!$request || !isset($request['method'])) {
    echo json_encode([
        'jsonrpc' => '2.0',
        'id' => $request['id'] ?? null,
        'error' => ['code' => -32600, 'message' => 'Invalid JSON-RPC request']
    ]);
    exit;
}

$id = $request['id'] ?? null;
$method = $request['method'];
$params = $request['params'] ?? [];

// Palīgfunkcija atbildes sūtīšanai
function mcp_reply($id, $result) {
    echo json_encode([
        'jsonrpc' => '2.0',
        'id' => $id,
        'result' => $result
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Palīgfunkcija teksta rīka atbildei
function mcp_tool_text($id, $data, $isError = false) {
    mcp_reply($id, [
        'content' => [
            [
                'type' => 'text',
                'text' => is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            ]
        ],
        'isError' => $isError
    ]);
}

// 1. Rokasspiediens (initialize)
if ($method === 'initialize') {
    mcp_reply($id, [
        'protocolVersion' => '2024-11-05',
        'capabilities' => [
            'tools' => new stdClass()
        ],
        'serverInfo' => [
            'name' => 'foto-bingo-mcp',
            'version' => '1.0.0'
        ]
    ]);
}

// 2. Klienta paziņojumi (piem., notifications/initialized) — atbildam bez satura
if (strpos($method, 'notifications/') === 0) {
    http_response_code(202);
    exit;
}

// 3. Rīku saraksts (tools/list)
if ($method === 'tools/list') {
    mcp_reply($id, [
        'tools' => [
            [
                'name' => 'list_games',
                'description' => 'Atgriež visu Foto Bingo spēļu sarakstu (ID, nosaukums, game_hash, statuss un AI parametri).',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => new stdClass()
                ]
            ],
            [
                'name' => 'get_game_tasks',
                'description' => 'Atgriež konkrētās Foto Bingo spēles uzdevumu sarakstu pēc game_id.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'game_id' => [
                            'type' => 'integer',
                            'description' => 'Spēles ID no list_games rezultāta.'
                        ]
                    ],
                    'required' => ['game_id']
                ]
            ],
            [
                'name' => 'get_game_leaderboard',
                'description' => 'Atgriež konkrētās spēles dalībnieku progresu, iesniegto bilžu skaitu, kopējās balsis un līderi.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'game_id' => [
                            'type' => 'integer',
                            'description' => 'Spēles ID no list_games rezultāta.'
                        ]
                    ],
                    'required' => ['game_id']
                ]
            ]
        ]
    ]);
}

// 4. Rīku izpilde (tools/call)
if ($method === 'tools/call') {
    $toolName = $params['name'] ?? '';
    $args = $params['arguments'] ?? [];

    try {
        if ($toolName === 'list_games') {
            $stmt = $pdo->query("
                SELECT id, game_hash, title, status, ai_location, ai_theme, ai_season, ai_audience
                FROM bingo_games
                ORDER BY id DESC
            ");
            mcp_tool_text($id, $stmt->fetchAll(PDO::FETCH_ASSOC));
        }

        if ($toolName === 'get_game_tasks') {
            $gameId = (int)($args['game_id'] ?? 0);
            if ($gameId <= 0) {
                mcp_tool_text($id, 'Nepieciešams derīgs game_id.', true);
            }
            $stmt = $pdo->prepare("SELECT id, title FROM bingo_tasks WHERE game_id = ? ORDER BY id ASC");
            $stmt->execute([$gameId]);
            mcp_tool_text($id, $stmt->fetchAll(PDO::FETCH_ASSOC));
        }

        if ($toolName === 'get_game_leaderboard') {
            $gameId = (int)($args['game_id'] ?? 0);
            if ($gameId <= 0) {
                mcp_tool_text($id, 'Nepieciešams derīgs game_id.', true);
            }

            $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM bingo_tasks WHERE game_id = ?");
            $stmtTotal->execute([$gameId]);
            $totalTasks = (int)$stmtTotal->fetchColumn();

            $stmt = $pdo->prepare("
                SELECT
                    SUBSTRING(user_hash, 1, 8) AS participant_short_id,
                    COUNT(id) AS done_count,
                    COALESCE(SUM(votes_count), 0) AS total_votes,
                    MAX(votes_count) AS best_photo_votes
                FROM bingo_photos
                WHERE game_id = ?
                GROUP BY user_hash
                ORDER BY total_votes DESC, done_count DESC
            ");
            $stmt->execute([$gameId]);

            mcp_tool_text($id, [
                'game_id' => $gameId,
                'total_tasks' => $totalTasks,
                'leaderboard' => $stmt->fetchAll(PDO::FETCH_ASSOC)
            ]);
        }

        mcp_tool_text($id, 'Nezināms rīks: ' . $toolName, true);
    } catch (Exception $e) {
        mcp_tool_text($id, 'Datu bāzes kļūda: ' . $e->getMessage(), true);
    }
}

echo json_encode([
    'jsonrpc' => '2.0',
    'id' => $id,
    'error' => ['code' => -32601, 'message' => 'Method not found: ' . $method]
]);