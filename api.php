<?php
require_once 'db.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'create_room':
        $host_name = trim($_POST['host_name'] ?? '');
        if (empty($host_name)) {
            echo json_encode(['success' => false, 'error' => 'Nama panggilan harus diisi']);
            exit;
        }

        // Generate unique 8-character room code
        $room_id = substr(md5(uniqid(mt_rand(), true)), 0, 8);

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO rooms (id, host_name, status) VALUES (?, ?, 'waiting')");
            $stmt->execute([$room_id, $host_name]);

            // Add host as player 0
            if ($DB_DRIVER === 'pgsql') {
                $stmt = $pdo->prepare("INSERT INTO players (room_id, name, seat_index) VALUES (?, ?, 0) RETURNING id");
                $stmt->execute([$room_id, $host_name]);
                $player_id = $stmt->fetchColumn();
            } else {
                $stmt = $pdo->prepare("INSERT INTO players (room_id, name, seat_index) VALUES (?, ?, 0)");
                $stmt->execute([$room_id, $host_name]);
                $player_id = $pdo->lastInsertId();
            }

            $pdo->commit();

            echo json_encode([
                'success' => true,
                'room_id' => $room_id,
                'player_id' => $player_id
            ]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'join_room':
        $room_id = trim($_POST['room_id'] ?? '');
        $player_name = trim($_POST['player_name'] ?? '');

        if (empty($room_id) || empty($player_name)) {
            echo json_encode(['success' => false, 'error' => 'Kode room dan nama panggilan harus diisi']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Check room exists
            $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ? FOR UPDATE");
            $stmt->execute([$room_id]);
            $room = $stmt->fetch();

            if (!$room) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Room tidak ditemukan']);
                exit;
            }

            if ($room['status'] !== 'waiting') {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Permainan sudah dimulai atau selesai']);
                exit;
            }

            // Check player count
            $stmt = $pdo->prepare("SELECT * FROM players WHERE room_id = ? ORDER BY seat_index ASC");
            $stmt->execute([$room_id]);
            $players = $stmt->fetchAll();

            if (count($players) >= 4) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Room sudah penuh (maksimal 4 pemain)']);
                exit;
            }

            // Check if name already exists in room
            foreach ($players as $p) {
                if (strcasecmp($p['name'], $player_name) === 0) {
                    $pdo->rollBack();
                    echo json_encode(['success' => false, 'error' => 'Nama panggilan sudah digunakan di room ini']);
                    exit;
                }
            }

            // Find available seat index (0, 1, 2, 3)
            $taken_seats = array_column($players, 'seat_index');
            $seat_index = 0;
            for ($i = 0; $i < 4; $i++) {
                if (!in_array($i, $taken_seats, true)) {
                    $seat_index = $i;
                    break;
                }
            }

            if ($DB_DRIVER === 'pgsql') {
                $stmt = $pdo->prepare("INSERT INTO players (room_id, name, seat_index) VALUES (?, ?, ?) RETURNING id");
                $stmt->execute([$room_id, $player_name, $seat_index]);
                $player_id = $stmt->fetchColumn();
            } else {
                $stmt = $pdo->prepare("INSERT INTO players (room_id, name, seat_index) VALUES (?, ?, ?)");
                $stmt->execute([$room_id, $player_name, $seat_index]);
                $player_id = $pdo->lastInsertId();
            }

            $pdo->commit();

            echo json_encode([
                'success' => true,
                'room_id' => $room_id,
                'player_id' => $player_id
            ]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'get_room':
        $room_id = trim($_GET['room_id'] ?? $_POST['room_id'] ?? '');
        if (empty($room_id)) {
            echo json_encode(['success' => false, 'error' => 'Room ID tidak valid']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
        $stmt->execute([$room_id]);
        $room = $stmt->fetch();

        if (!$room) {
            echo json_encode(['success' => false, 'error' => 'Room tidak ditemukan']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id, name, seat_index, score, is_ready, joined_at FROM players WHERE room_id = ? ORDER BY seat_index ASC");
        $stmt->execute([$room_id]);
        $players = $stmt->fetchAll();

        echo json_encode([
            'success' => true,
            'room' => $room,
            'players' => $players
        ]);
        break;

    case 'leave_room':
        $room_id = trim($_POST['room_id'] ?? '');
        $player_id = intval($_POST['player_id'] ?? 0);

        if (empty($room_id) || empty($player_id)) {
            echo json_encode(['success' => false, 'error' => 'Parameter tidak valid']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM players WHERE id = ? AND room_id = ?");
            $stmt->execute([$player_id, $room_id]);

            // Check if room is empty
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM players WHERE room_id = ?");
            $stmt->execute([$room_id]);
            $count = $stmt->fetchColumn();

            if ($count == 0) {
                $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
                $stmt->execute([$room_id]);
            }

            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'toggle_ready':
        $room_id = trim($_POST['room_id'] ?? '');
        $player_id = intval($_POST['player_id'] ?? 0);

        if (empty($room_id) || empty($player_id)) {
            echo json_encode(['success' => false, 'error' => 'Parameter tidak valid']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("SELECT is_ready FROM players WHERE id = ? AND room_id = ?");
            $stmt->execute([$player_id, $room_id]);
            $player = $stmt->fetch();

            if (!$player) {
                echo json_encode(['success' => false, 'error' => 'Pemain tidak ditemukan']);
                exit;
            }

            $new_ready = (($player['is_ready'] ?? 0) == 1) ? 0 : 1;

            $stmt = $pdo->prepare("UPDATE players SET is_ready = ? WHERE id = ? AND room_id = ?");
            $stmt->execute([$new_ready, $player_id, $room_id]);

            echo json_encode(['success' => true, 'is_ready' => $new_ready]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'start_game':
        require_once 'game_engine.php';
        $room_id = trim($_POST['room_id'] ?? '');

        if (empty($room_id)) {
            echo json_encode(['success' => false, 'error' => 'Room ID tidak valid']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
            $stmt->execute([$room_id]);
            $room = $stmt->fetch();

            if (!$room) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Room tidak ditemukan']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT * FROM players WHERE room_id = ? ORDER BY seat_index ASC");
            $stmt->execute([$room_id]);
            $players = $stmt->fetchAll();

            if (count($players) < 2) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Minimal 2 pemain untuk memulai permainan']);
                exit;
            }

            // Check all players are ready
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM players WHERE room_id = ? AND (is_ready = 0 OR is_ready IS NULL)");
            $stmt->execute([$room_id]);
            $unready_count = $stmt->fetchColumn();

            if ($unready_count > 0) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Semua pemain harus menekan tombol Siap (Ready) sebelum game dimulai']);
                exit;
            }

            $caller_player_id = intval($_POST['player_id'] ?? 0);
            if (!empty($players) && $caller_player_id > 0 && $players[0]['id'] != $caller_player_id) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Hanya host (pembuat room) yang dapat memulai permainan']);
                exit;
            }

            $deck = CapsaGameEngine::generateDeck();
            $playersCards = [];
            $numPlayers = count($players);

            for ($i = 0; $i < $numPlayers; $i++) {
                $hand = array_slice($deck, $i * 13, 13);
                usort($hand, function($a, $b) {
                    return CapsaGameEngine::compareCards($a, $b);
                });
                $playersCards[$players[$i]['id']] = $hand;
            }

            $startingPlayerId = CapsaGameEngine::findPlayerHolding3D($playersCards);

            $stmt = $pdo->prepare("UPDATE rooms SET status = 'playing' WHERE id = ?");
            $stmt->execute([$room_id]);

            foreach ($playersCards as $pid => $hand) {
                $stmt = $pdo->prepare("UPDATE players SET hand_cards = ? WHERE id = ?");
                $stmt->execute([json_encode($hand), $pid]);
            }

            $stmt = $pdo->prepare("DELETE FROM game_state WHERE room_id = ?");
            $stmt->execute([$room_id]);

            $stmt = $pdo->prepare("INSERT INTO game_state (room_id, current_turn_player_id, current_play, last_player_id, pass_count) VALUES (?, ?, NULL, NULL, 0)");
            $stmt->execute([$room_id, $startingPlayerId]);

            $pdo->commit();

            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'get_game_state':
        require_once 'game_engine.php';
        $room_id = trim($_GET['room_id'] ?? $_POST['room_id'] ?? '');
        $player_id = intval($_GET['player_id'] ?? $_POST['player_id'] ?? 0);

        if (empty($room_id)) {
            echo json_encode(['success' => false, 'error' => 'Room ID tidak valid']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
        $stmt->execute([$room_id]);
        $room = $stmt->fetch();

        if (!$room) {
            echo json_encode(['success' => false, 'error' => 'Room tidak ditemukan']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id, name, seat_index, score, hand_cards FROM players WHERE room_id = ? ORDER BY seat_index ASC");
        $stmt->execute([$room_id]);
        $raw_players = $stmt->fetchAll();

        $players = [];
        foreach ($raw_players as $p) {
            $hand = $p['hand_cards'] ? json_decode($p['hand_cards'], true) : [];
            $players[] = [
                'id' => $p['id'],
                'name' => $p['name'],
                'seat_index' => $p['seat_index'],
                'score' => $p['score'],
                'card_count' => count($hand),
                'hand' => ($p['id'] == $player_id) ? $hand : null
            ];
        }

        $stmt = $pdo->prepare("SELECT * FROM game_state WHERE room_id = ?");
        $stmt->execute([$room_id]);
        $game_state = $stmt->fetch();

        if ($game_state && !empty($game_state['current_play'])) {
            $game_state['current_play'] = json_decode($game_state['current_play'], true);
        }

        echo json_encode([
            'success' => true,
            'room' => $room,
            'players' => $players,
            'game_state' => $game_state
        ]);
        break;

    case 'play_cards':
        require_once 'game_engine.php';
        $room_id = trim($_POST['room_id'] ?? '');
        $player_id = intval($_POST['player_id'] ?? 0);
        $cards_json = $_POST['cards'] ?? '[]';
        $cards = json_decode($cards_json, true);

        if (empty($room_id) || empty($player_id) || empty($cards) || !is_array($cards)) {
            echo json_encode(['success' => false, 'error' => 'Kartu atau parameter tidak valid']);
            exit;
        }

        try {
            if (method_exists($pdo, 'beginTransaction')) $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
            $stmt->execute([$room_id]);
            $room = $stmt->fetch();

            if (!$room || $room['status'] !== 'playing') {
                if (method_exists($pdo, 'rollBack')) $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Permainan tidak sedang berlangsung']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT * FROM game_state WHERE room_id = ?");
            $stmt->execute([$room_id]);
            $game_state = $stmt->fetch();

            if (!$game_state || intval($game_state['current_turn_player_id']) !== $player_id) {
                if (method_exists($pdo, 'rollBack')) $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Bukan giliran Anda']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT * FROM players WHERE id = ? AND room_id = ?");
            $stmt->execute([$player_id, $room_id]);
            $player = $stmt->fetch();

            if (!$player) {
                if (method_exists($pdo, 'rollBack')) $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Pemain tidak ditemukan']);
                exit;
            }

            $hand = $player['hand_cards'] ? json_decode($player['hand_cards'], true) : [];

            // Verify player holds all submitted cards
            foreach ($cards as $c) {
                if (!in_array($c, $hand)) {
                    if (method_exists($pdo, 'rollBack')) $pdo->rollBack();
                    echo json_encode(['success' => false, 'error' => 'Anda tidak memiliki kartu tersebut']);
                    exit;
                }
            }

            // Evaluate played combination
            $combo = CapsaGameEngine::evaluateCombo($cards);
            if (!$combo) {
                if (method_exists($pdo, 'rollBack')) $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Kombinasi kartu tidak valid']);
                exit;
            }

            $table_play = !empty($game_state['current_play']) ? json_decode($game_state['current_play'], true) : null;

            // Check if first turn of game requires 3D
            $is_first_turn_ever = ($game_state['last_player_id'] === null && $table_play === null);
            if ($is_first_turn_ever) {
                // Check if any player holds 3D and if this player holds 3D
                $stmt_all = $pdo->prepare("SELECT id, hand_cards FROM players WHERE room_id = ?");
                $stmt_all->execute([$room_id]);
                $all_p = $stmt_all.fetchAll ? $stmt_all->fetchAll() : [];
                $holding_3d_id = null;
                foreach ($all_p as $ap) {
                    $aph = $ap['hand_cards'] ? json_decode($ap['hand_cards'], true) : [];
                    if (in_array('3D', $aph)) {
                        $holding_3d_id = $ap['id'];
                        break;
                    }
                }
                if ($holding_3d_id == $player_id && !in_array('3D', $cards)) {
                    if (method_exists($pdo, 'rollBack')) $pdo->rollBack();
                    echo json_encode(['success' => false, 'error' => 'Putaran pertama harus menyertakan kartu 3 Wajik (3D)']);
                    exit;
                }
            }

            // Validate against table play
            if ($table_play !== null) {
                $isValid = CapsaGameEngine::isValidPlay($cards, $table_play);
                if (!$isValid) {
                    if (method_exists($pdo, 'rollBack')) $pdo->rollBack();
                    echo json_encode(['success' => false, 'error' => 'Kartu tidak dapat mengalahkan kartu di meja atau tidak sesuai jenis']);
                    exit;
                }
            }

            // Remove played cards from hand
            $new_hand = array_values(array_filter($hand, fn($c) => !in_array($c, $cards)));
            usort($new_hand, fn($a, $b) => CapsaGameEngine::compareCards($a, $b));

            $stmt = $pdo->prepare("UPDATE players SET hand_cards = ? WHERE id = ?");
            $stmt->execute([json_encode($new_hand), $player_id]);

            // Check if player won (hand empty)
            $player_won = (count($new_hand) === 0);

            // Find next turn player
            $stmt = $pdo->prepare("SELECT id, hand_cards FROM players WHERE room_id = ? ORDER BY seat_index ASC");
            $stmt->execute([$room_id]);
            $all_players = $stmt->fetchAll();

            $current_idx = 0;
            foreach ($all_players as $idx => $p) {
                if ($p['id'] == $player_id) {
                    $current_idx = $idx;
                    break;
                }
            }

            $next_turn_id = $player_id;
            $num_p = count($all_players);
            for ($i = 1; $i <= $num_p; $i++) {
                $next_idx = ($current_idx + $i) % $num_p;
                $candidate = $all_players[$next_idx];
                $cand_hand = $candidate['hand_cards'] ? json_decode($candidate['hand_cards'], true) : [];
                if (count($cand_hand) > 0) {
                    $next_turn_id = $candidate['id'];
                    break;
                }
            }

            $new_play_data = [
                'player_id' => $player_id,
                'cards' => $cards,
                'type' => $combo['type'],
                'weight' => $combo['weight']
            ];

            if ($player_won) {
                $stmt = $pdo->prepare("UPDATE rooms SET status = 'finished' WHERE id = ?");
                $stmt->execute([$room_id]);
                // Give score to winner
                $stmt = $pdo->prepare("UPDATE players SET score = score + 1 WHERE id = ?");
                $stmt->execute([$player_id]);
            }

            $stmt = $pdo->prepare("UPDATE game_state SET current_turn_player_id = ?, current_play = ?, last_player_id = ?, pass_count = 0 WHERE room_id = ?");
            $stmt->execute([$next_turn_id, json_encode($new_play_data), $player_id, $room_id]);

            if (method_exists($pdo, 'commit')) $pdo->commit();

            echo json_encode([
                'success' => true,
                'player_won' => $player_won,
                'next_turn_id' => $next_turn_id
            ]);
        } catch (Exception $e) {
            if (method_exists($pdo, 'rollBack')) $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'pass_turn':
        require_once 'game_engine.php';
        $room_id = trim($_POST['room_id'] ?? '');
        $player_id = intval($_POST['player_id'] ?? 0);

        if (empty($room_id) || empty($player_id)) {
            echo json_encode(['success' => false, 'error' => 'Parameter tidak valid']);
            exit;
        }

        try {
            if (method_exists($pdo, 'beginTransaction')) $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
            $stmt->execute([$room_id]);
            $room = $stmt->fetch();

            if (!$room || $room['status'] !== 'playing') {
                if (method_exists($pdo, 'rollBack')) $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Permainan tidak sedang berlangsung']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT * FROM game_state WHERE room_id = ?");
            $stmt->execute([$room_id]);
            $game_state = $stmt->fetch();

            if (!$game_state || intval($game_state['current_turn_player_id']) !== $player_id) {
                if (method_exists($pdo, 'rollBack')) $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Bukan giliran Anda']);
                exit;
            }

            if (empty($game_state['current_play'])) {
                if (method_exists($pdo, 'rollBack')) $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Anda tidak dapat pass pada awal putaran/trick baru']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT id, hand_cards FROM players WHERE room_id = ? ORDER BY seat_index ASC");
            $stmt->execute([$room_id]);
            $all_players = $stmt->fetchAll();

            // Count active players with cards (> 0)
            $active_players = [];
            foreach ($all_players as $p) {
                $h = $p['hand_cards'] ? json_decode($p['hand_cards'], true) : [];
                if (count($h) > 0) {
                    $active_players[] = $p['id'];
                }
            }

            $new_pass_count = intval($game_state['pass_count']) + 1;

            // Find next turn player
            $current_idx = 0;
            foreach ($all_players as $idx => $p) {
                if ($p['id'] == $player_id) {
                    $current_idx = $idx;
                    break;
                }
            }

            $next_turn_id = $player_id;
            $num_p = count($all_players);
            for ($i = 1; $i <= $num_p; $i++) {
                $next_idx = ($current_idx + $i) % $num_p;
                $candidate = $all_players[$next_idx];
                $cand_hand = $candidate['hand_cards'] ? json_decode($candidate['hand_cards'], true) : [];
                if (count($cand_hand) > 0) {
                    $next_turn_id = $candidate['id'];
                    break;
                }
            }

            $table_cleared = false;
            // If pass_count reaches (active players with cards - 1), trick is won by last_player_id
            if ($new_pass_count >= count($active_players) - 1) {
                $table_cleared = true;
                $new_pass_count = 0;
                // Next turn goes to last_player_id if they still have cards, otherwise next active player after last_player
                $last_pid = $game_state['last_player_id'];
                $last_has_cards = false;
                foreach ($all_players as $p) {
                    if ($p['id'] == $last_pid) {
                        $lh = $p['hand_cards'] ? json_decode($p['hand_cards'], true) : [];
                        if (count($lh) > 0) $last_has_cards = true;
                    }
                }
                if ($last_has_cards) {
                    $next_turn_id = $last_pid;
                } else {
                    // find next active player after last_pid
                    $last_idx = 0;
                    foreach ($all_players as $idx => $p) {
                        if ($p['id'] == $last_pid) { $last_idx = $idx; break; }
                    }
                    for ($i = 1; $i <= $num_p; $i++) {
                        $nx = ($last_idx + $i) % $num_p;
                        $cand = $all_players[$nx];
                        $ch = $cand['hand_cards'] ? json_decode($cand['hand_cards'], true) : [];
                        if (count($ch) > 0) { $next_turn_id = $cand['id']; break; }
                    }
                }
                $current_play_val = null;
                $last_player_val = null;
            } else {
                $current_play_val = $game_state['current_play'];
                $last_player_val = $game_state['last_player_id'];
            }

            $stmt = $pdo->prepare("UPDATE game_state SET current_turn_player_id = ?, current_play = ?, last_player_id = ?, pass_count = ? WHERE room_id = ?");
            $stmt->execute([$next_turn_id, $table_cleared ? null : $current_play_val, $table_cleared ? null : $last_player_val, $new_pass_count, $room_id]);

            if (method_exists($pdo, 'commit')) $pdo->commit();

            echo json_encode([
                'success' => true,
                'table_cleared' => $table_cleared,
                'next_turn_id' => $next_turn_id
            ]);
        } catch (Exception $e) {
            if (method_exists($pdo, 'rollBack')) $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Aksi tidak dikenal']);
        break;
}
?>
