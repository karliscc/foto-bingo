<?php
require_once __DIR__ . '/../../config_secret/config_karki.php';

$stmt = $pdo->query("SELECT * FROM bingo_games WHERE status IN ('active', 'finished') ORDER BY id DESC LIMIT 1");
$game = $stmt->fetch();

if (!$game) {
    die("Spēle nav atrasta.");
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
    <title>Bingo Balsošana un Galerija</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body { font-family: sans-serif; background: #f8fafc; padding: 15px; margin: 0; color: #1e293b; }
        .container { max-width: 900px; margin: 0 auto; }
        .task-section { background: #fff; margin-bottom: 25px; padding: 20px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .task-title { font-size: 18px; font-weight: bold; margin-bottom: 15px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px; color: #0f172a; }
        .photo-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 12px; }
        .photo-card { border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #fff; text-align: center; display: flex; flex-direction: column; justify-content: space-between; }
        .photo-card img { width: 100%; height: 130px; object-fit: cover; cursor: pointer; }
        .photo-info { padding: 8px; font-size: 12px; }
        .btn-vote { background: #e0e7ff; color: #3730a3; border: none; padding: 6px 10px; border-radius: 4px; font-weight: bold; cursor: pointer; width: 100%; margin-top: 5px; }
        .btn-vote.voted { background: #22c55e; color: #fff; }
        .btn-vote:disabled { cursor: not-allowed; opacity: 0.7; }
        .vote-status { font-size: 11px; color: #64748b; margin-top: 4px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .btn-back { text-decoration: none; background: #475569; color: #fff; padding: 8px 14px; border-radius: 6px; font-size: 14px; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h2>Balsošanas galerija</h2>
        <a href="index.php" class="btn-back">← Atpakaļ uz Bingo</a>
    </div>

    <?php if (!$game['voting_open']): ?>
        <div style="background: #fef3c7; color: #92400e; padding: 15px; border-radius: 8px; text-align: center; font-weight: bold; margin-bottom: 20px;">
            Balsošana šobrīd ir slēgta vai nav vēl sākusies!
        </div>
    <?php endif; ?>

    <?php foreach ($tasks as $task): ?>
        <div class="task-section">
            <div class="task-title"><?= htmlspecialchars($task['title']) ?></div>
            <div class="photo-grid" id="grid-<?= $task['id'] ?>">
                <!-- Bildes tiks ielādētas caur JS -->
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
function getVoterHash() {
    let hash = localStorage.getItem('bingo_user_hash');
    if (!hash) {
        hash = 'u_' + Math.random().toString(36).substring(2, 11) + Date.now().toString(36);
        localStorage.setItem('bingo_user_hash', hash);
    }
    return hash;
}

const voterHash = getVoterHash();
const gameId = <?= $game['id'] ?>;
const votingOpen = <?= $game['voting_open'] ? 'true' : 'false' ?>;

$(document).ready(function() {
    loadGallery();
});

function loadGallery() {
    $.getJSON('api.php', { action: 'get_gallery', game_id: gameId, voter_hash: voterHash }, function(data) {
        if (data.status === 'success') {
            $.each(data.tasks, function(taskId, photos) {
                const container = $(`#grid-${taskId}`);
                container.empty();

                if (photos.length === 0) {
                    container.html('<div style="color: #94a3b8; font-size: 13px;">Pagaidām nav pievienotu attēlu.</div>');
                    return;
                }

                $.each(photos, function(i, photo) {
                    const isVoted = photo.user_voted == 1;
                    const voteBtnText = isVoted ? '✓ Nobalsots' : 'Balsot';
                    const voteBtnClass = isVoted ? 'btn-vote voted' : 'btn-vote';
                    
                    const cardHtml = `
                        <div class="photo-card">
                            <a href="${photo.image_path}" target="_blank">
                                <img src="${photo.thumb_path}" alt="Foto">
                            </a>
                            <div class="photo-info">
                                <div><b>${photo.votes_count}</b> balsis</div>
                                <button class="${voteBtnClass}" 
                                    ${(!votingOpen || isVoted) ? 'disabled' : ''} 
                                    onclick="castVote(${taskId}, ${photo.id})">
                                    ${voteBtnText}
                                </button>
                            </div>
                        </div>
                    `;
                    container.append(cardHtml);
                });
            });
        }
    });
}

function castVote(taskId, photoId) {
    if (!votingOpen) return;

    $.post('api.php', {
        action: 'vote',
        game_id: gameId,
        task_id: taskId,
        photo_id: photoId,
        voter_hash: voterHash
    }, function(res) {
        if (res.status === 'success') {
            loadGallery();
        } else {
            alert(res.message);
        }
    }, 'json');
}
</script>

</body>
</html>