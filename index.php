<?php 

require_once __DIR__ . '/../../config_secret/config_karki.php';

// Nodrošinām, ka direktorija pastāv
$upload_dir = __DIR__ . '/gal_bingo/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Atrodam pašreizējo aktīvo vai pēdējo spēli
$stmt = $pdo->query("SELECT * FROM bingo_games WHERE status IN ('active', 'finished') ORDER BY id DESC LIMIT 1");
$game = $stmt->fetch();

if (!$game) {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'>Šobrīd nav aktīvu Bingo spēļu!</div>");
}

$stmt = $pdo->prepare("SELECT * FROM bingo_tasks WHERE game_id = ? ORDER BY id ASC");
$stmt->execute([$game['id']]);
$tasks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Foto Bingo - <?= htmlspecialchars($game['title']) ?></title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f4f6f8; margin: 0; padding: 15px; color: #333; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        h1 { text-align: center; font-size: 22px; color: #1a252f; margin-bottom: 5px; }
        .user-id { text-align: center; font-size: 12px; color: #7f8c8d; margin-bottom: 20px; font-family: monospace; }
        .bingo-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
        @media(min-width: 480px) { .bingo-grid { grid-template-columns: repeat(2, 1fr); } }
        .bingo-card { border: 2px dashed #cbd5e1; border-radius: 10px; padding: 10px; text-align: center; background: #f8fafc; min-height: 120px; display: flex; flex-direction: column; justify-content: space-between; align-items: center; position: relative; transition: all 0.2s; }
        .bingo-card.completed { border-style: solid; border-color: #22c55e; background: #f0fdf4; }
        .task-title { font-weight: 600; font-size: 14px; margin-bottom: 8px; word-break: break-word; }
        .preview-img { width: 100%; height: 110px; object-fit: cover; border-radius: 6px; }
        .btn-upload { background: #3b82f6; color: #fff; border: none; padding: 8px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; width: 100%; display: inline-block; }
        .completed-tag { color: #16a34a; font-weight: bold; font-size: 12px; margin-top: 5px; }
        input[type="file"] { display: none; }
        .gallery-link { display: block; text-align: center; margin-top: 20px; text-decoration: none; background: #0f172a; color: #fff; padding: 12px; border-radius: 8px; font-weight: 600; }
    </style>
</head>
<body>

<div class="container">
    <h1><?= htmlspecialchars($game['title']) ?></h1>
    <div class="user-id">Jūsu ID: <span id="display-hash">...</span></div>

    <?php if($game['status'] === 'finished'): ?>
        <p style="text-align: center; color: #e11d48; font-weight: bold;">Spēle ir noslēgusies! Paldies par dalību.</p>
    <?php endif; ?>

    <div class="bingo-grid" id="bingo-grid">
        <?php foreach ($tasks as $index => $task): ?>
            <div class="bingo-card" id="card-<?= $task['id'] ?>" data-task-id="<?= $task['id'] ?>">
                <div class="task-title"><?= ($index + 1) ?>. <?= htmlspecialchars($task['title']) ?></div>
                <div class="card-content">
                    <button class="btn-upload" onclick="triggerSelect(<?= $task['id'] ?>)">Pievienot foto</button>
                    <input type="file" id="file-<?= $task['id'] ?>" accept="image/*" onchange="handleFileUpload(<?= $task['id'] ?>, this)">
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <a href="gallery.php" class="gallery-link">Skatīt visu dalībnieku balsošanas galeriju →</a>
</div>

<script>
// Iegūstam vai izveidojam unikālu lietotāja HASH
function getUserHash() {
    let hash = localStorage.getItem('bingo_user_hash');
    if (!hash) {
        hash = 'u_' + Math.random().toString(36).substring(2, 11) + Date.now().toString(36);
        localStorage.setItem('bingo_user_hash', hash);
    }
    return hash;
}

const userHash = getUserHash();
const gameId = <?= $game['id'] ?>;
const isGameActive = <?= json_encode($game['status'] === 'active') ?>;

$(document).ready(function() {
    $('#display-hash').text(userHash);
    loadUserPhotos();
});

function triggerSelect(taskId) {
    if (!isGameActive) {
        alert('Spēle nav aktīva!');
        return;
    }
    $(`#file-${taskId}`).click();
}

function loadUserPhotos() {
    $.getJSON('api.php', { action: 'get_user_photos', game_id: gameId, user_hash: userHash }, function(data) {
        if (data.status === 'success') {
            $.each(data.photos, function(taskId, photoPath) {
                const card = $(`#card-${taskId}`);
                card.addClass('completed');
                card.find('.card-content').html(`
                    <img src="${photoPath}" class="preview-img" alt="Sīkbilde">
                    <div class="completed-tag">✓ Pievienots</div>
                `);
            });
        }
    });
}

function handleFileUpload(taskId, input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];

    // Klienta puses kompresija un izmēra samazināšana ar Canvas
    const reader = new FileReader();
    reader.onload = function(e) {
        const img = new Image();
        img.onload = function() {
            const canvas = document.createElement('canvas');
            let width = img.width;
            let height = img.height;
            const max_size = 1200; // Maksimums platumam/augstumam

            if (width > height && width > max_size) {
                height *= max_size / width;
                width = max_size;
            } else if (height > max_size) {
                width *= max_size / height;
                height = max_size;
            }

            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0, width, height);

            // Pārvēršam uz WebP/JPEG ar 80% kvalitāti
            const dataUrl = canvas.toDataURL('image/jpeg', 0.8);

            // Sūtām uz serveri
            $.post('api.php', {
                action: 'upload_photo',
                game_id: gameId,
                task_id: taskId,
                user_hash: userHash,
                image_data: dataUrl
            }, function(response) {
                if (response.status === 'success') {
                    loadUserPhotos();
                } else {
                    alert('Kļūda: ' + response.message);
                }
            }, 'json');
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}
</script>

</body>
</html>