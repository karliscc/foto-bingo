<?php
require_once __DIR__ . '/../../config_secret/config_karki.php';

header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? '';

if ($action === 'upload_photo') {
    $game_id = (int)$_POST['game_id'];
    $task_id = (int)$_POST['task_id'];
    $user_hash = $_POST['user_hash'] ?? '';
    $image_data = $_POST['image_data'] ?? '';

    if (empty($user_hash) || empty($image_data)) {
        echo json_encode(['status' => 'error', 'message' => 'Nederīgi dati']);
        exit;
    }

    list($type, $data) = explode(';', $image_data);
    list(, $data)      = explode(',', $data);
    $unencodedData = base64_decode($data);

    $filename = $game_id . '_' . $task_id . '_' . substr(md5($user_hash), 0, 8) . '_' . time();
    $full_path = 'gal_bingo/' . $filename . '.jpg';
    $thumb_path = 'gal_bingo/' . $filename . '_thumb.jpg';

    file_put_contents(__DIR__ . '/' . $full_path, $unencodedData);

    $srcImage = imagecreatefromstring($unencodedData);
    if ($srcImage !== false) {
        $width = imagesx($srcImage);
        $height = imagesy($srcImage);

        $thumbWidth = 300;
        $thumbHeight = floor($height * ($thumbWidth / $width));

        $virtualImage = imagecreatetruecolor($thumbWidth, $thumbHeight);
        imagecopyresampled($virtualImage, $srcImage, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $width, $height);
        imagejpeg($virtualImage, __DIR__ . '/' . $thumb_path, 80);
        imagedestroy($srcImage);
        imagedestroy($virtualImage);
    } else {
        copy(__DIR__ . '/' . $full_path, __DIR__ . '/' . $thumb_path);
    }

    $stmt = $pdo->prepare("INSERT INTO bingo_photos (game_id, task_id, user_hash, image_path, thumb_path) 
                           VALUES (?, ?, ?, ?, ?) 
                           ON DUPLICATE KEY UPDATE image_path = VALUES(image_path), thumb_path = VALUES(thumb_path)");
    $stmt->execute([$game_id, $task_id, $user_hash, $full_path, $thumb_path]);

    echo json_encode(['status' => 'success']);
    exit;
}

if ($action === 'get_user_photos') {
    $game_id = (int)$_GET['game_id'];
    $user_hash = $_GET['user_hash'] ?? '';

    $stmt = $pdo->prepare("SELECT task_id, thumb_path FROM bingo_photos WHERE game_id = ? AND user_hash = ?");
    $stmt->execute([$game_id, $user_hash]);
    $photos = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    echo json_encode(['status' => 'success', 'photos' => $photos]);
    exit;
}

if ($action === 'get_gallery') {
    $game_id = (int)$_GET['game_id'];
    $voter_hash = $_GET['voter_hash'] ?? '';

    $stmt = $pdo->prepare("
        SELECT p.id, p.task_id, p.image_path, p.thumb_path, p.votes_count,
               IF(v.id IS NOT NULL, 1, 0) AS user_voted
        FROM bingo_photos p
        LEFT JOIN bingo_votes v ON v.photo_id = p.id AND v.voter_hash = ?
        WHERE p.game_id = ?
        ORDER BY p.votes_count DESC, p.id ASC
    ");
    $stmt->execute([$voter_hash, $game_id]);
    $all_photos = $stmt->fetchAll();

    $tasks_photos = [];
    foreach ($all_photos as $photo) {
        $tasks_photos[$photo['task_id']][] = $photo;
    }

    echo json_encode(['status' => 'success', 'tasks' => $tasks_photos]);
    exit;
}

if ($action === 'vote') {
    $game_id = (int)$_POST['game_id'];
    $task_id = (int)$_POST['task_id'];
    $photo_id = (int)$_POST['photo_id'];
    $voter_hash = $_POST['voter_hash'] ?? '';

    $stmt = $pdo->prepare("SELECT voting_open FROM bingo_games WHERE id = ?");
    $stmt->execute([$game_id]);
    $game = $stmt->fetch();

    if (!$game || !$game['voting_open']) {
        echo json_encode(['status' => 'error', 'message' => 'Balsošana ir slēgta!']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO bingo_votes (game_id, task_id, voter_hash, photo_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$game_id, $task_id, $voter_hash, $photo_id]);

        $stmt = $pdo->prepare("UPDATE bingo_photos SET votes_count = votes_count + 1 WHERE id = ?");
        $stmt->execute([$photo_id]);

        $pdo->commit();
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Jūs jau esat nobalsojis šajā šķirklī!']);
    }
    exit;
}