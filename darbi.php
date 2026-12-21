<?php
require_once __DIR__ . '/../../config_secret/config_karki.php';

// Autorizācija
if (isset($_POST['admin_pass'])) {
    if ($_POST['admin_pass'] === $admin_password) {
        $_SESSION['admin_logged'] = true;
    } else {
        $error = "Nepareiza parole!";
    }
}

if (isset($_GET['logout'])) {
    unset($_SESSION['admin_logged']);
    header('Location: admin.php');
    exit;
}

if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true):
?>
<!DOCTYPE html>
<html>
<head><title>Admin Ieiešana</title></head>
<body style="font-family:sans-serif; display:flex; justify-content:center; align-items:center; height:100vh; background:#f1f5f9; margin:0;">
    <form method="POST" style="background:#fff; padding:30px; border-radius:8px; box-shadow:0 4px 10px rgba(0,0,0,0.1);">
        <h2>Admin Ieiešana</h2>
        <?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>
        <input type="password" name="admin_pass" placeholder="Parole" required style="padding:10px; width:100%; box-sizing:border-box; margin-bottom:10px;">
        <button type="submit" style="padding:10px; width:100%; background:#2563eb; color:#fff; border:none; border-radius:4px;">Ienākt</button>
    </form>
</body>
</html>
<?php 
exit; 
endif;

// DARBĪBU APSTRĀDE:

// 1. Izveidot jaunu spēli
if (isset($_POST['create_game'])) {
    $title = trim($_POST['game_title']);
    $tasks_input = array_filter(array_map('trim', explode("\n", $_POST['tasks'])));

    // Nolasām AI parametrus (ja nav aizpildīti, saglabājam kā NULL)
    $ai_location = !empty(trim($_POST['ai_location'] ?? '')) ? trim($_POST['ai_location']) : null;
    $ai_theme    = !empty(trim($_POST['ai_theme'] ?? '')) ? trim($_POST['ai_theme']) : null;
    $ai_season   = !empty(trim($_POST['ai_season'] ?? '')) ? trim($_POST['ai_season']) : null;
    $ai_audience = !empty(trim($_POST['ai_audience'] ?? '')) ? trim($_POST['ai_audience']) : null;
    $ai_notes    = !empty(trim($_POST['ai_notes'] ?? '')) ? trim($_POST['ai_notes']) : null;

    // Noskaņu saglabājam tikai tad, ja ir aizpildīts vismaz viens no galvenajiem AI laukiem
    $has_ai_input = ($ai_location !== null || $ai_theme !== null || $ai_season !== null || $ai_audience !== null || $ai_notes !== null);
    $ai_mood = $has_ai_input ? trim($_POST['ai_mood'] ?? '') : null;

    if (!empty($title) && count($tasks_input) > 0) {
        $game_hash = bin2hex(random_bytes(5));

        $stmt = $pdo->prepare("
            INSERT INTO bingo_games (game_hash, title, ai_location, ai_theme, ai_mood, ai_season, ai_audience, ai_notes, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'draft')
        ");
        $stmt->execute([$game_hash, $title, $ai_location, $ai_theme, $ai_mood, $ai_season, $ai_audience, $ai_notes]);
        $game_id = $pdo->lastInsertId();

        $stmtTask = $pdo->prepare("INSERT INTO bingo_tasks (game_id, title) VALUES (?, ?)");
        foreach ($tasks_input as $t_title) {
            $stmtTask->execute([$game_id, $t_title]);
        }
    }
    header('Location: /bingo/darbi.php');
    exit;
}

// 2. Statusa un balsošanas maiņa
if (isset($_GET['action'])) {
    $g_id = (int)$_GET['game_id'];
    
    if ($_GET['action'] === 'set_status') {
        $status = $_GET['status'];
        $stmt = $pdo->prepare("UPDATE bingo_games SET status = ? WHERE id = ?");
        $stmt->execute([$status, $g_id]);
    }
    
    if ($_GET['action'] === 'toggle_voting') {
        $stmt = $pdo->prepare("UPDATE bingo_games SET voting_open = NOT voting_open WHERE id = ?");
        $stmt->execute([$g_id]);
    }

    // 3. Spēles dzēšana (ar failu dzēšanu no diska)
    if ($_GET['action'] === 'delete_game') {
        // Nolasām visus spēles attēlus, lai tos izdzēstu no diskā
        $stmt = $pdo->prepare("SELECT image_path, thumb_path FROM bingo_photos WHERE game_id = ?");
        $stmt->execute([$g_id]);
        $photos = $stmt->fetchAll();

        foreach ($photos as $p) {
            if (file_exists(__DIR__ . '/' . $p['image_path'])) unlink(__DIR__ . '/' . $p['image_path']);
            if (file_exists(__DIR__ . '/' . $p['thumb_path'])) unlink(__DIR__ . '/' . $p['thumb_path']);
        }

        // Dzēšam ierakstu DB (CASCADE izdzēsīs saistītās tabulas)
        $stmt = $pdo->prepare("DELETE FROM bingo_games WHERE id = ?");
        $stmt->execute([$g_id]);
    }

    // 4. Attēla pagriešana
    if ($_GET['action'] === 'rotate_photo') {
        $photo_id = (int)$_GET['photo_id'];
        $stmt = $pdo->prepare("SELECT image_path, thumb_path FROM bingo_photos WHERE id = ?");
        $stmt->execute([$photo_id]);
        $photo = $stmt->fetch();

        if ($photo) {
            foreach ([$photo['image_path'], $photo['thumb_path']] as $path) {
                $fullPath = __DIR__ . '/' . $path;
                if (file_exists($fullPath)) {
                    $source = imagecreatefromjpeg($fullPath);
                    $rotate = imagerotate($source, -90, 0); // Rotē par 90 grādiem pulksteņrādītāja virzienā
                    imagejpeg($rotate, $fullPath, 85);
                    imagedestroy($source);
                    imagedestroy($rotate);
                }
            }
        }
        header("Location: /bingo/darbi.php?view_game=" . $g_id);
        exit;
    }

    // 5. Attēla dzēšana
    if ($_GET['action'] === 'delete_photo') {
        $photo_id = (int)$_GET['photo_id'];
        $stmt = $pdo->prepare("SELECT image_path, thumb_path FROM bingo_photos WHERE id = ?");
        $stmt->execute([$photo_id]);
        $photo = $stmt->fetch();

        if ($photo) {
            if (file_exists(__DIR__ . '/bingo' . $photo['image_path'])) unlink(__DIR__ . '/' . $photo['image_path']);
            if (file_exists(__DIR__ . '/' . $photo['thumb_path'])) unlink(__DIR__ . '/' . $photo['thumb_path']);

            $stmt = $pdo->prepare("DELETE FROM bingo_photos WHERE id = ?");
            $stmt->execute([$photo_id]);
        }
        header("Location: /bingo/darbi.php?view_game=" . $g_id);
        exit;
    }

    header('Location: /bingo/darbi.php');
    exit;
}

$games = $pdo->query("SELECT * FROM bingo_games ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <title>Bingo Admin Panelis</title>
    <style>
        body { font-family: sans-serif; background: #f8fafc; padding: 20px; color: #1e293b; }
        .card { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .badge-draft { background: #e2e8f0; color: #475569; }
        .badge-active { background: #dcfce7; color: #15803d; }
        .badge-finished { background: #fee2e2; color: #b91c1c; }
        .btn { padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; display: inline-block; }
        .btn-blue { background: #2563eb; color: #fff; }
        .btn-red { background: #ef4444; color: #fff; }
        .btn-gray { background: #64748b; color: #fff; }
        .thumb { width: 60px; height: 60px; object-fit: cover; border-radius: 4px; }
        .grid-photos { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; }
        .photo-box { border: 1px solid #e2e8f0; padding: 8px; border-radius: 6px; text-align: center; }
    </style>
</head>
<body>

<div style="display: flex; justify-content: space-between; align-items: center;">
    <h1>Bingo Administrācija</h1>
    <a href="?logout=1" class="btn btn-gray">Iziet</a>
</div>

<!-- Jaunas spēles izveide -->
<div class="card">
    <h3>Izveidot jaunu Bingo spēli</h3>
    <form method="POST">
        <div style="margin-bottom:10px;">
            <label><b>Spēles nosaukums:</b></label><br>
            <input type="text" name="game_title" required style="width: 100%; padding: 8px; margin-top: 5px; box-sizing: border-box;">
        </div>

        <!-- AI ģeneratora bloks -->
        <div style="background: #f1f5f9; border: 1px solid #cbd5e1; padding: 12px; border-radius: 6px; margin-bottom: 12px;">
            <strong>✨ Automātiska uzdevumu sagatavošana ar AI (pēc izvēles):</strong>
            
            <!-- 1. rinda: Vieta, tēma, noskaņa -->
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; margin-top: 8px;">
                <input type="text" id="ai_location" name="ai_location" placeholder="Vieta (piem., Kārķu mežs)" style="padding: 7px;">
                <input type="text" id="ai_theme" name="ai_theme" placeholder="Tēma (piem., rudens daba)" style="padding: 7px;">
                <select id="ai_mood" name="ai_mood" style="padding: 7px;">
                    <option value="jautrs un atraktīvs">Noskaņa: Jautrs</option>
                    <option value="izzinošs un izglītojošs">Noskaņa: Izzinošs</option>
                    <option value="viegls, piemērots ģimenēm">Noskaņa: Viegls</option>
                    <option value="sarežģīts un radošs">Noskaņa: Sarežģīts</option>
                </select>
            </div>

            <!-- 2. rinda: Gadalaiks, auditorija, skaits un poga -->
            <div style="display: grid; grid-template-columns: 1fr 1fr 110px auto; gap: 8px; margin-top: 8px;">
                <select id="ai_season" name="ai_season" style="padding: 7px;">
                    <option value="">Gadalaiks (pēc izvēles)</option>
                    <option value="pavasaris">Pavasaris</option>
                    <option value="vasara">Vasara</option>
                    <option value="rudens">Rudens</option>
                    <option value="ziema / sniegs">Ziema / sniegs</option>
                    <option value="bezkrišņu / neitrāls">Neitrāls</option>
                </select>
                <select id="ai_audience" name="ai_audience" style="padding: 7px;">
                    <option value="">Auditorija (pēc izvēles)</option>
                    <option value="ģimenes ar bērniem">Ģimenes ar bērniem</option>
                    <option value="aktīvi pieaugušie">Aktīvi pieaugušie</option>
                    <option value="pusmūža un senioru grupa">Pusmūža un seniori</option>
                    <option value="jauniešu kompānija">Jauniešu kompānija</option>
                </select>
                <select id="ai_count" name="ai_count" style="padding: 7px;" title="Uzdevumu skaits">
                    <option value="6">6 uzd.</option>
                    <option value="10" selected>10 uzd.</option>
                    <option value="12">12 uzd.</option>
                    <option value="16">16 uzd.</option>
                    <option value="20">20 uzd.</option>
                </select>
                <button type="button" id="btn_generate_ai" class="btn btn-gray" style="padding: 7px 16px; cursor: pointer;">Ģenerēt</button>
            </div>

            <!-- 3. rinda: Īpašās piezīmes -->
            <div style="margin-top: 8px;">
                <textarea id="ai_notes" name="ai_notes" rows="2" placeholder="Īpašās piezīmes / noteikumi (piem., bez cilvēku sejām, maršrutā būs vecs tilts un avots)..." style="width: 100%; padding: 7px; box-sizing: border-box; font-family: inherit;"></textarea>
            </div>

            <div id="ai_status" style="font-size: 12px; margin-top: 6px; color: #475569;"></div>
        </div>

        <div style="margin-bottom:10px;">
            <label><b>Ievadiet 10 uzdevumus (katru savā rindiņā):</b></label><br>
            <textarea name="tasks" id="tasks_textarea" rows="10" required style="width: 100%; padding: 8px; margin-top: 5px; box-sizing: border-box;"></textarea>
        </div>
        <button type="submit" name="create_game" class="btn btn-blue" style="font-size:14px; padding:8px 16px; cursor:pointer;">Izveidot spēli</button>
    </form>
</div>

<!-- Spēļu saraksts -->
<div class="card">
    <h3>Spēļu saraksts un progress</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nosaukums</th>
                <th>Statuss</th>
                <th>Balsošana</th>
                <th>Darbības</th>
                <th>Saites</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($games as $g): 
                
                $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $base_dir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
                $game_url = $protocol . '://' . $_SERVER['HTTP_HOST'] . $base_dir . '/?g=' . urlencode($g['game_hash']);
                
                ?>
                <tr>
                    <td><?= $g['id'] ?></td>
                    <td><b><?= htmlspecialchars($g['title']) ?></b></td>
                    <td><span class="badge badge-<?= $g['status'] ?>"><?= strtoupper($g['status']) ?></span></td>
                    <td><?= $g['voting_open'] ? '🟢 Atvērta' : '🔴 Slēgta' ?></td>
                    <td>
                        <a href="?action=set_status&status=active&game_id=<?= $g['id'] ?>" class="btn btn-blue">Aktivizēt</a>
                        <a href="?action=set_status&status=finished&game_id=<?= $g['id'] ?>" class="btn btn-gray">Pabeigt</a>
                        <a href="?action=toggle_voting&game_id=<?= $g['id'] ?>" class="btn btn-blue">Slēgt/Atvērt Balsošanu</a>
                        <a href="?view_game=<?= $g['id'] ?>" class="btn btn-gray">Skatīt bildes/progress</a>
                        <a href="?action=delete_game&game_id=<?= $g['id'] ?>" onclick="return confirm('Vai tiešām dzēst spēli un VISAS tās bildes?')" class="btn btn-red">Dzēst</a>
                    </td>
                    <td>
                        <a href="/bingo/?g=<?= urlencode($g['game_hash']) ?>" target="_blank" class="btn btn-gray">Spēle</a>
                        <a href="/bingo/gallery.php?g=<?= urlencode($g['game_hash']) ?>" target="_blank" class="btn btn-gray">Galerija</a>
                        <button type="button" class="btn btn-blue btn-qr" 
                                data-url="<?= htmlspecialchars($game_url) ?>" 
                                data-title="<?= htmlspecialchars($g['title']) ?>"
                                style="cursor:pointer; border:none;">
                            QR kods
                        </button>
                        <br>
                        <small style="color:#64748b;"><code>?g=<?= htmlspecialchars($g['game_hash']) ?></code></small>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Detalizēts progress un attēlu labošana -->
<?php 
if (isset($_GET['view_game'])): 
    $v_id = (int)$_GET['view_game'];
    
    // 1. Iegūstam kopējo uzdevumu skaitu šajā spēlē
    $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM bingo_tasks WHERE game_id = ?");
    $stmtTotal->execute([$v_id]);
    $total_tasks = (int)$stmtTotal->fetchColumn();

    // 2. Dalībnieku progress un kopējais balsu skaits (sakārtots pēc uzvarētāja)
    $stmt = $pdo->prepare("
        SELECT 
            p.user_hash, 
            COUNT(p.id) AS done_count,
            COALESCE(SUM(p.votes_count), 0) AS total_votes,
            MAX(p.votes_count) AS best_photo_votes
        FROM bingo_photos p
        WHERE p.game_id = ? 
        GROUP BY p.user_hash 
        ORDER BY total_votes DESC, done_count DESC
    ");
    $stmt->execute([$v_id]);
    $leaderboard = $stmt->fetchAll();

    // 3. Uzvarētājs un labākā bilde katrā atsevišķā uzdevumā
    $stmt = $pdo->prepare("
        SELECT t.id AS task_id, t.title AS task_title, w.photo_id, w.user_hash, w.thumb_path, w.image_path, w.votes_count
        FROM bingo_tasks t
        LEFT JOIN (
            SELECT 
                p.id AS photo_id,
                p.task_id,
                p.user_hash,
                p.thumb_path,
                p.image_path,
                p.votes_count,
                ROW_NUMBER() OVER (PARTITION BY p.task_id ORDER BY p.votes_count DESC, p.id ASC) AS rn
            FROM bingo_photos p
            WHERE p.game_id = ?
        ) w ON w.task_id = t.id AND w.rn = 1
        WHERE t.game_id = ?
        ORDER BY t.id ASC
    ");
    $stmt->execute([$v_id, $v_id]);
    $task_winners = $stmt->fetchAll();


    // 4. Visas bildes
    $stmt = $pdo->prepare("
        SELECT p.*, t.title AS task_title 
        FROM bingo_photos p 
        JOIN bingo_tasks t ON t.id = p.task_id 
        WHERE p.game_id = ? 
        ORDER BY p.id DESC
    ");
    $stmt->execute([$v_id]);
    $all_photos = $stmt->fetchAll();
?>
<div class="card">
    <h3>Dalībnieku progress (Spēle #<?= $v_id ?>)</h3>
    <div style="margin-bottom: 20px;">
        <?php foreach($progress as $p): ?>
            <span style="display:inline-block; background:<?= ($p['done_count'] >= $total_tasks && $total_tasks > 0) ? '#dcfce7' : '#e2e8f0' ?>; padding:6px 12px; border-radius:20px; margin:3px; font-size:12px;">
            Dalībnieks <code><?= substr($p['user_hash'], 0, 8) ?></code>: 
            <b><?= $p['done_count'] ?>/<?= $total_tasks ?></b> bildes
            <?= ($p['done_count'] >= $total_tasks && $total_tasks > 0) ? '✓' : '' ?>
        </span>
        <?php endforeach; ?>
    </div>

    <h3>Kopvērtējums un uzvarētājs (Spēle #<?= $v_id ?>)</h3>

    <?php if (empty($leaderboard)): ?>
        <p style="color:#64748b; font-size:14px;">Šajā spēlē vēl nav pievienots neviens attēls.</p>
    <?php else: ?>
        <?php $winner = $leaderboard[0]; ?>
        <?php if ($winner['total_votes'] > 0): ?>
            <div style="background:#fef9c3; border:1px solid #facc15; padding:12px 16px; border-radius:8px; margin-bottom:15px;">
                <strong>🏆 Pašreizējais līderis:</strong> 
                <code><?= htmlspecialchars(substr($winner['user_hash'], 0, 8)) ?></code> 
                — <b><?= (int)$winner['total_votes'] ?></b> balsis 
                (<?= (int)$winner['done_count'] ?>/<?= $total_tasks ?> bildes)
                <div style="font-size:11px; color:#713f12; margin-top:4px;">
                    Pilnais ID apstiprināšanai: <code><?= htmlspecialchars($winner['user_hash']) ?></code>
                </div>
            </div>
        <?php endif; ?>

        <table style="margin-bottom:25px;">
            <thead>
                <tr>
                    <th style="width:60px;">Vieta</th>
                    <th>Dalībnieka ID (hash)</th>
                    <th>Izpildīts</th>
                    <th>Kopējās balsis</th>
                    <th>Labākā bilde</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($leaderboard as $index => $row): ?>
                    <?php 
                        $place = $index + 1;
                        $rowStyle = ($place === 1 && $row['total_votes'] > 0) ? 'background:#fefce8; font-weight:bold;' : '';
                    ?>
                    <tr style="<?= $rowStyle ?>">
                        <td>
                            <?php
                                if ($row['total_votes'] > 0 && $place === 1) echo '🥇 1.';
                                elseif ($row['total_votes'] > 0 && $place === 2) echo '🥈 2.';
                                elseif ($row['total_votes'] > 0 && $place === 3) echo '🥉 3.';
                                else echo $place . '.';
                            ?>
                        </td>
                        <td>
                            <code title="<?= htmlspecialchars($row['user_hash']) ?>">
                                <?= htmlspecialchars(substr($row['user_hash'], 0, 12)) ?>…
                            </code>
                        </td>
                        <td>
                            <?= (int)$row['done_count'] ?>/<?= $total_tasks ?>
                            <?= ($row['done_count'] >= $total_tasks && $total_tasks > 0) ? '<span style="color:#16a34a;">✓</span>' : '' ?>
                        </td>
                        <td><b><?= (int)$row['total_votes'] ?></b></td>
                        <td><?= (int)$row['best_photo_votes'] ?> balsis</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h3>Labākā bilde katrā uzdevumā (Spēle #<?= $v_id ?>)</h3>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 15px; margin-bottom: 25px;">
        <?php foreach ($task_winners as $index => $tw): ?>
            <div style="border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px; background: #fff; display: flex; flex-direction: column; justify-content: space-between;">
                <div style="font-size: 13px; font-weight: bold; margin-bottom: 8px; color: #0f172a;">
                    <?= ($index + 1) ?>. <?= htmlspecialchars($tw['task_title']) ?>
                </div>

                <?php if (!empty($tw['photo_id'])): ?>
                    <a href="<?= htmlspecialchars($tw['image_path']) ?>" target="_blank" style="display:block; margin-bottom:8px;">
                        <img src="<?= htmlspecialchars($tw['thumb_path']) ?>" alt="Uzvarētāja foto" style="width:100%; height:140px; object-fit:cover; border-radius:6px;">
                    </a>
                    <div style="font-size: 12px; color: #334155;">
                        <div>🏆 Balsis: <b><?= (int)$tw['votes_count'] ?></b></div>
                        <div style="margin-top: 2px;">
                            Autors: <code title="<?= htmlspecialchars($tw['user_hash']) ?>"><?= htmlspecialchars(substr($tw['user_hash'], 0, 10)) ?>…</code>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="background: #f1f5f9; color: #64748b; font-size: 12px; text-align: center; padding: 40px 10px; border-radius: 6px;">
                        Nav iesniegtu bilžu
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <h3>Spēles attēlu pārvaldība</h3>
    <div class="grid-photos">
        <?php foreach ($all_photos as $photo): ?>
            <div class="photo-box">
                <img src="<?= $photo['thumb_path'] ?>" class="thumb"><br>
                <small><b><?= htmlspecialchars($photo['task_title']) ?></b></small><br>
                <small>Balsis: <?= $photo['votes_count'] ?></small><br>
                <div style="margin-top: 5px;">
                    <a href="?action=rotate_photo&photo_id=<?= $photo['id'] ?>&game_id=<?= $v_id ?>" class="btn btn-gray" title="Rotēt par 90°">🔄</a>
                    <a href="?action=delete_photo&photo_id=<?= $photo['id'] ?>&game_id=<?= $v_id ?>" onclick="return confirm('Dzēst bildi?')" class="btn btn-red">🗑️</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
<!-- QR koda modālais logs -->
<div id="qr-modal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.7); z-index:1000; justify-content:center; align-items:center;">
    <div style="background:#fff; padding:25px; border-radius:12px; text-align:center; max-width:340px; width:90%; box-shadow:0 10px 25px rgba(0,0,0,0.2);">
        <h3 id="qr-title" style="margin-top:0; font-size:18px; color:#0f172a;">Spēles QR kods</h3>
        
        <div id="qrcode-box" style="display:flex; justify-content:center; margin:15px 0; padding:10px; background:#fff; border:1px solid #e2e8f0; border-radius:8px;"></div>
        
        <div id="qr-url-text" style="font-size:11px; color:#64748b; word-break:break-all; margin-bottom:15px;"></div>
        
        <div style="display:flex; gap:8px; justify-content:center;">
            <a id="qr-download" class="btn btn-blue" style="padding:8px 14px; font-size:13px;" download="bingo_qr.png">Lejupielādēt PNG</a>
            <button type="button" id="qr-close" class="btn btn-gray" style="padding:8px 14px; font-size:13px; border:none; cursor:pointer;">Aizvērt</button>
        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
$(document).on('click', '.btn-qr', function() {
    const url = $(this).data('url');
    const title = $(this).data('title');

    $('#qr-title').text(title);
    $('#qr-url-text').text(url);
    $('#qrcode-box').empty(); // Notīrām iepriekšējo QR kodu

    // Ģenerējam jaunu QR kodu (220x220 px)
    new QRCode(document.getElementById('qrcode-box'), {
        text: url,
        width: 220,
        height: 220,
        colorDark: '#0f172a',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.H // Augsta kļūdu korekcija (labāk skenējas dabā)
    });

    // Pēc īsa brīža piesaistām lejupielādes saiti (Canvas -> PNG)
    setTimeout(function() {
        const canvas = $('#qrcode-box canvas')[0];
        if (canvas) {
            const imgData = canvas.toDataURL('image/png');
            const safeName = title.toLowerCase().replace(/[^a-z0-9āčēģīķļņšūž]+/gi, '_');
            $('#qr-download').attr('href', imgData).attr('download', 'qr_' + safeName + '.png');
        }
    }, 100);

    $('#qr-modal').css('display', 'flex');
});

// Loga aizvēršana
$('#qr-close, #qr-modal').on('click', function(e) {
    if (e.target === this) {
        $('#qr-modal').hide();
    }
});

$('#btn_generate_ai').on('click', function() {
    const location = $('#ai_location').val().trim();
    const theme    = $('#ai_theme').val().trim();
    const mood     = $('#ai_mood').val();
    const season   = $('#ai_season').val();
    const audience = $('#ai_audience').val();
    const notes    = $('#ai_notes').val().trim();
    const count     = $('#ai_count').val();

    if (!location || !theme) {
        $('#ai_status').css('color', '#dc2626').text('Lūdzu, norādi gan atrašanās vietu, gan tēmu!');
        return;
    }

    const btn = $(this);
    btn.prop('disabled', true).text('Domāju...');
    $('#ai_status').css('color', '#475569').text('Claude gatavo 10 uzdevumus...');

    $.post('ai_generate.php', {
        location: location,
        theme: theme,
        mood: mood,
        season: season,
        audience: audience,
        notes: notes,
        count: count
    }, function(res) {
        if (res.status === 'success') {
            $('#tasks_textarea').val(res.tasks_text);
            $('#ai_status').css('color', '#15803d').text('✓ Uzdevumi sagatavoti! Pirms saglabāšanas vari tos droši rediģēt.');
        } else {
            $('#ai_status').css('color', '#dc2626').text('Kļūda: ' + res.message);
        }
    }, 'json').fail(function() {
        $('#ai_status').css('color', '#dc2626').text('Neizdevās sazināties ar serveri.');
    }).always(function() {
        btn.prop('disabled', false).text('Ģenerēt');
    });
});
</script>
</body>
</html>