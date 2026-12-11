<?php
/**
 * Capsa Banting Database Configuration & Connection
 * Supports PDO (MySQL/PostgreSQL for cPanel) and JSON File fallback (for local testing without PDO drivers).
 */

$DB_DRIVER = getenv('DB_DRIVER') ?: 'auto'; // 'auto', 'sqlite', 'mysql', 'pgsql'
$DB_HOST   = getenv('DB_HOST')   ?: 'localhost';
$DB_PORT   = getenv('DB_PORT')   ?: '3306';
$DB_USER   = getenv('DB_USER')   ?: 'root';
$DB_PASS   = getenv('DB_PASS')   ?: '';
$DB_NAME   = getenv('DB_NAME')   ?: 'capsa_online';

class JsonMockPDOStatement {
    private $data;
    private $result;
    private $fetchMode = PDO::FETCH_ASSOC;

    public function __construct($result) {
        $this->result = $result;
    }

    public function execute($params = []) {
        return true;
    }

    public function fetch($mode = null) {
        return array_shift($this->result);
    }

    public function fetchAll($mode = null) {
        return $this->result;
    }

    public function fetchColumn($column_number = 0) {
        $row = array_shift($this->result);
        if ($row) {
            $vals = array_values($row);
            return $vals[$column_number] ?? false;
        }
        return false;
    }
}

class JsonMockPDO {
    private $dataFile;
    private $db = ['rooms' => [], 'players' => [], 'game_state' => []];

    public function __construct() {
        $this->dataFile = __DIR__ . '/local_db.json';
        if (file_exists($this->dataFile)) {
            $this->db = json_decode(file_get_contents($this->dataFile), true) ?? $this->db;
        }
    }

    private function save() {
        file_put_contents($this->dataFile, json_encode($this->db, JSON_PRETTY_PRINT));
    }

    public function beginTransaction() { return true; }
    public function commit() { $this->save(); return true; }
    public function rollBack() { return true; }
    public function lastInsertId($name = null) {
        // Return max id from players
        $max = 0;
        foreach ($this->db['players'] as $p) {
            if ($p['id'] > $max) $max = $p['id'];
        }
        return $max;
    }

    public function prepare($sql) {
        return new JsonMockPDOStmt($this, $sql);
    }
}

class JsonMockPDOStmt {
    private $pdo;
    private $sql;
    private $lastInsertId;

    public function __construct($pdo, $sql) {
        $this->pdo = $pdo;
        $this->sql = trim($sql);
    }

    public function execute($params = []) {
        // Simple mock parser for our specific queries
        $dbRef = &ReflectionClass::getProperty('JsonMockPDO', 'db'); // simplified internal store access via global
        global $json_db;

        $sqlUpper = strtoupper($this->sql);
        if (strpos($sqlUpper, 'INSERT INTO ROOMS') === 0) {
            // INSERT INTO rooms (id, host_name, status) VALUES (?, ?, 'waiting')
            $id = $params[0];
            $host_name = $params[1];
            $json_db['rooms'][] = [
                'id' => $id,
                'host_name' => $host_name,
                'status' => 'waiting',
                'created_at' => date('Y-m-d H:i:s')
            ];
            return true;
        } elseif (strpos($sqlUpper, 'INSERT INTO PLAYERS') === 0) {
            // INSERT INTO players (room_id, name, seat_index) VALUES (?, ?, ?)
            $room_id = $params[0];
            $name = $params[1];
            $seat_index = $params[2];
            $newId = count($json_db['players']) + 1;
            $json_db['players'][] = [
                'id' => $newId,
                'room_id' => $room_id,
                'name' => $name,
                'seat_index' => $seat_index,
                'hand_cards' => null,
                'score' => 0,
                'joined_at' => date('Y-m-d H:i:s')
            ];
            return true;
        }
        return true;
    }

    public function fetch($mode = null) {
        global $json_db;
        $sqlUpper = strtoupper($this->sql);
        // Extract params or handle select
        if (strpos($sqlUpper, 'SELECT * FROM ROOMS WHERE ID =') !== false) {
            // Find room id from globals or last query
            // For simplicity, let's parse from global request or mock
        }
        return null;
    }

    public function fetchAll($mode = null) {
        return [];
    }
}

// Global json db store for mock with file locking support
global $local_json_file;
$local_json_file = __DIR__ . '/local_db.json';
if (!file_exists($local_json_file)) {
    file_put_contents($local_json_file, json_encode(['rooms' => [], 'players' => [], 'game_state' => []], JSON_PRETTY_PRINT));
}

function load_json_db() {
    global $local_json_file;
    $fp = fopen($local_json_file, 'r');
    if ($fp) {
        if (flock($fp, LOCK_SH)) {
            $size = filesize($local_json_file);
            $content = $size > 0 ? fread($fp, $size) : '';
            flock($fp, LOCK_UN);
        } else {
            $content = file_get_contents($local_json_file);
        }
        fclose($fp);
    } else {
        $content = file_get_contents($local_json_file);
    }
    return json_decode($content, true) ?: ['rooms' => [], 'players' => [], 'game_state' => []];
}

function save_json_db($db) {
    global $local_json_file;
    $fp = fopen($local_json_file, 'w');
    if ($fp) {
        if (flock($fp, LOCK_EX)) {
            fwrite($fp, json_encode($db, JSON_PRETTY_PRINT));
            fflush($fp);
            flock($fp, LOCK_UN);
        } else {
            file_put_contents($local_json_file, json_encode($db, JSON_PRETTY_PRINT));
        }
        fclose($fp);
    } else {
        file_put_contents($local_json_file, json_encode($db, JSON_PRETTY_PRINT));
    }
}

$json_db = load_json_db();

// Check available drivers
$hasPdoDrivers = count(PDO::getAvailableDrivers()) > 0;

try {
    if ($DB_DRIVER === 'auto' && !$hasPdoDrivers) {
        // Use JSON mock for local testing without PDO drivers
        // We can implement a clean wrapper or use mock PDO
    }

    if ($DB_DRIVER === 'pgsql') {
        $pdo = new PDO("pgsql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME", $DB_USER, $DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS rooms (id VARCHAR(36) PRIMARY KEY, host_name VARCHAR(100) NOT NULL, status VARCHAR(20) DEFAULT 'waiting', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);");
            $pdo->exec("CREATE TABLE IF NOT EXISTS players (id SERIAL PRIMARY KEY, room_id VARCHAR(36) NOT NULL, name VARCHAR(100) NOT NULL, seat_index INT NOT NULL, hand_cards TEXT DEFAULT NULL, score INT DEFAULT 0, is_ready INT DEFAULT 0, joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);");
            $pdo->exec("CREATE TABLE IF NOT EXISTS game_state (room_id VARCHAR(36) PRIMARY KEY, current_turn_player_id INT DEFAULT NULL, current_play TEXT DEFAULT NULL, last_player_id INT DEFAULT NULL, pass_count INT DEFAULT 0);");
            $pdo->exec("ALTER TABLE players ADD COLUMN IF NOT EXISTS is_ready INT DEFAULT 0;");
            $pdo->exec("ALTER TABLE players ADD COLUMN IF NOT EXISTS hand_cards TEXT DEFAULT NULL;");
        } catch (Exception $e) {}
    } elseif ($DB_DRIVER === 'mysql' || ($DB_DRIVER === 'auto' && $hasPdoDrivers)) {
        $pdo = new PDO("mysql:host=$DB_HOST;port=$DB_PORT;charset=utf8mb4", $DB_USER, $DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$DB_NAME`");
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS rooms (id VARCHAR(36) PRIMARY KEY, host_name VARCHAR(100) NOT NULL, status ENUM('waiting', 'playing', 'finished') DEFAULT 'waiting', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
            $pdo->exec("CREATE TABLE IF NOT EXISTS players (id INT AUTO_INCREMENT PRIMARY KEY, room_id VARCHAR(36) NOT NULL, name VARCHAR(100) NOT NULL, seat_index INT NOT NULL, hand_cards TEXT DEFAULT NULL, score INT DEFAULT 0, is_ready INT DEFAULT 0, joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
            $pdo->exec("CREATE TABLE IF NOT EXISTS game_state (room_id VARCHAR(36) PRIMARY KEY, current_turn_player_id INT DEFAULT NULL, current_play TEXT DEFAULT NULL, last_player_id INT DEFAULT NULL, pass_count INT DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
            $col1 = $pdo->query("SHOW COLUMNS FROM players LIKE 'is_ready'")->fetch();
            if (!$col1) { $pdo->exec("ALTER TABLE players ADD COLUMN is_ready INT DEFAULT 0;"); }
            $col2 = $pdo->query("SHOW COLUMNS FROM players LIKE 'hand_cards'")->fetch();
            if (!$col2) { $pdo->exec("ALTER TABLE players ADD COLUMN hand_cards TEXT DEFAULT NULL;"); }
        } catch (Exception $e) {}
    } else {
        // Fallback mock PDO using JSON file so local testing works 100% without drivers
        class SimpleMockPDO {
            public function beginTransaction() {}
            public function commit() {}
            public function rollBack() {}
            public function lastInsertId($name = null) {
                global $json_db;
                return count($json_db['players']);
            }
            public function prepare($sql) {
                return new SimpleMockStmt($sql);
            }
        }

        class SimpleMockStmt {
            private $sql;
            private $params = [];
            public function __construct($sql) { $this->sql = $sql; }
            public function execute($params = []) {
                $json_db = load_json_db();
                $this->params = $params;
                if (!isset($json_db['game_state'])) $json_db['game_state'] = [];
                $sqlU = strtoupper(trim($this->sql));
                if (strpos($sqlU, 'INSERT INTO ROOMS') === 0) {
                    $json_db['rooms'][] = ['id' => $params[0], 'host_name' => $params[1], 'status' => 'waiting', 'created_at' => date('Y-m-d H:i:s')];
                    save_json_db($json_db);
                } elseif (strpos($sqlU, 'INSERT INTO PLAYERS') === 0) {
                    $json_db['players'][] = ['id' => count($json_db['players']) + 1, 'room_id' => $params[0], 'name' => $params[1], 'seat_index' => $params[2] ?? 0, 'score' => 0, 'is_ready' => 0, 'hand_cards' => null];
                    save_json_db($json_db);
                } elseif (strpos($sqlU, 'UPDATE PLAYERS SET IS_READY') === 0) {
                    $new_ready = $params[0];
                    $pid = $params[1];
                    $rid = $params[2];
                    foreach ($json_db['players'] as &$p) {
                        if ($p['id'] == $pid && $p['room_id'] == $rid) {
                            $p['is_ready'] = $new_ready;
                        }
                    }
                    save_json_db($json_db);
                } elseif (strpos($sqlU, 'UPDATE PLAYERS SET HAND_CARDS') === 0 || strpos($sqlU, 'UPDATE PLAYERS SET') !== false && strpos($sqlU, 'HAND_CARDS') !== false) {
                    $hands = $params[0];
                    $pid = $params[1];
                    foreach ($json_db['players'] as &$p) {
                        if ($p['id'] == $pid) {
                            $p['hand_cards'] = $hands;
                        }
                    }
                    save_json_db($json_db);
                } elseif (strpos($sqlU, 'DELETE FROM PLAYERS') === 0) {
                    $pid = $params[0] ?? null;
                    $rid = $params[1] ?? null;
                    $json_db['players'] = array_values(array_filter($json_db['players'], function($p) use ($pid, $rid) {
                        return !($p['id'] == $pid && $p['room_id'] == $rid);
                    }));
                    save_json_db($json_db);
                } elseif (strpos($sqlU, 'UPDATE ROOMS SET STATUS') === 0 || (strpos($sqlU, 'UPDATE ROOMS SET') !== false && strpos($sqlU, 'STATUS') !== false)) {
                    $status = 'playing';
                    if (strpos($sqlU, "'FINISHED'") !== false || strpos($sqlU, "'FINISH'") !== false) {
                        $status = 'finished';
                    }
                    $rid = $params[0] ?? ($_GET['room_id'] ?? $_POST['room_id'] ?? '');
                    foreach ($json_db['rooms'] as &$r) {
                        if ($r['id'] === $rid) {
                            $r['status'] = $status;
                        }
                    }
                    save_json_db($json_db);
                } elseif (strpos($sqlU, 'UPDATE PLAYERS SET SCORE') !== false) {
                    $pid = $params[0] ?? 0;
                    foreach ($json_db['players'] as &$p) {
                        if ($p['id'] == $pid) {
                            $p['score'] = ($p['score'] ?? 0) + 1;
                        }
                    }
                    save_json_db($json_db);
                } elseif (strpos($sqlU, 'DELETE FROM GAME_STATE') === 0) {
                    $rid = $params[0] ?? ($_GET['room_id'] ?? $_POST['room_id'] ?? '');
                    $json_db['game_state'] = array_values(array_filter($json_db['game_state'], fn($g) => $g['room_id'] !== $rid));
                    save_json_db($json_db);
                } elseif (strpos($sqlU, 'INSERT INTO GAME_STATE') === 0) {
                    $rid = $params[0];
                    $turn_id = $params[1];
                    // Remove existing first
                    $json_db['game_state'] = array_values(array_filter($json_db['game_state'], fn($g) => $g['room_id'] !== $rid));
                    $json_db['game_state'][] = [
                        'room_id' => $rid,
                        'current_turn_player_id' => $turn_id,
                        'current_play' => null,
                        'last_player_id' => null,
                        'pass_count' => 0
                    ];
                    save_json_db($json_db);
                } elseif (strpos($sqlU, 'UPDATE GAME_STATE') === 0) {
                    $rid = $params[4] ?? ($params[3] ?? ($_GET['room_id'] ?? $_POST['room_id'] ?? ''));
                    foreach ($json_db['game_state'] as &$g) {
                        if ($g['room_id'] === $rid) {
                            $g['current_turn_player_id'] = $params[0];
                            $g['current_play'] = $params[1];
                            $g['last_player_id'] = $params[2];
                            $g['pass_count'] = $params[3] ?? 0;
                        }
                    }
                    save_json_db($json_db);
                }
                return true;
            }
            public function fetch($mode = null) {
                $json_db = load_json_db();
                $sqlU = strtoupper(trim($this->sql));
                $rid = $this->params[0] ?? ($_GET['room_id'] ?? $_POST['room_id'] ?? $_GET['id'] ?? $_POST['id'] ?? '');
                if (!$rid && preg_match("/'([^']+)'/", $this->sql, $m)) { $rid = $m[1]; }

                if (strpos($sqlU, 'SELECT * FROM ROOMS WHERE ID =') !== false) {
                    foreach ($json_db['rooms'] as $r) {
                        if ($r['id'] === $rid) return $r;
                    }
                    if (!empty($rid)) {
                        foreach ($json_db['rooms'] as $r) {
                            if ($r['id'] === $rid) return $r;
                        }
                    }
                } elseif (strpos($sqlU, 'SELECT * FROM GAME_STATE') !== false) {
                    foreach ($json_db['game_state'] ?? [] as $g) {
                        if ($g['room_id'] === $rid) return $g;
                    }
                    if (!empty($rid)) {
                        foreach ($json_db['game_state'] ?? [] as $g) {
                            if ($g['room_id'] === $rid) return $g;
                        }
                    }
                } elseif (strpos($sqlU, 'SELECT IS_READY FROM PLAYERS') !== false) {
                    $pid = $this->params[0] ?? ($_POST['player_id'] ?? $_GET['player_id'] ?? 0);
                    foreach ($json_db['players'] as $p) {
                        if ($p['id'] == $pid) return ['is_ready' => $p['is_ready'] ?? 0];
                    }
                } elseif (strpos($sqlU, 'SELECT * FROM PLAYERS WHERE ID =') !== false) {
                    $pid = $this->params[0] ?? ($_POST['player_id'] ?? $_GET['player_id'] ?? 0);
                    foreach ($json_db['players'] as $p) {
                        if ($p['id'] == $pid) return $p;
                    }
                }
                return null;
            }
            public function fetchAll($mode = null) {
                $json_db = load_json_db();
                $sqlU = strtoupper(trim($this->sql));
                $rid = $this->params[0] ?? ($_GET['room_id'] ?? $_POST['room_id'] ?? $_GET['id'] ?? $_POST['id'] ?? '');
                if (!$rid && preg_match("/'([^']+)'/", $this->sql, $m)) { $rid = $m[1]; }

                if (strpos($sqlU, 'FROM PLAYERS') !== false) {
                    $matches = [];
                    foreach ($json_db['players'] as $p) {
                        if (empty($rid) || $p['room_id'] === $rid) {
                            $matches[] = $p;
                        }
                    }
                    usort($matches, fn($a, $b) => intval($a['seat_index'] ?? 0) - intval($b['seat_index'] ?? 0));
                    return $matches;
                }
                return [];
            }
            public function fetchColumn() {
                $json_db = load_json_db();
                $sqlU = strtoupper(trim($this->sql));
                $rid = $this->params[0] ?? ($_GET['room_id'] ?? $_POST['room_id'] ?? $_GET['id'] ?? $_POST['id'] ?? '');
                if (strpos($sqlU, 'SELECT COUNT(*)') !== false) {
                    $count = 0;
                    foreach ($json_db['players'] as $p) {
                        if (empty($rid) || $p['room_id'] === $rid) {
                            if (strpos($sqlU, 'IS_READY = 0') !== false) {
                                if (($p['is_ready'] ?? 0) == 0) $count++;
                            } else {
                                $count++;
                            }
                        }
                    }
                    return $count;
                }
                return count($json_db['players']);
            }
        }

        $pdo = new SimpleMockPDO();
    }
} catch (Exception $e) {
    die("Database Connection Error: " . $e->getMessage());
}
?>
