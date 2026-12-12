<?php
require_once 'db.php';
$room_id = $_GET['id'] ?? '';
if (empty($room_id)) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room) {
    die("Room tidak ditemukan. <a href='index.php'>Kembali ke Beranda</a>");
}

// If room was finished, reset status to waiting and reset players' ready status for a new round
if ($room['status'] === 'finished') {
    $stmt = $pdo->prepare("UPDATE rooms SET status = 'waiting' WHERE id = ?");
    $stmt->execute([$room_id]);
    $stmt = $pdo->prepare("UPDATE players SET is_ready = 0, hand_cards = NULL WHERE room_id = ?");
    $stmt->execute([$room_id]);
    $stmt = $pdo->prepare("DELETE FROM game_state WHERE room_id = ?");
    $stmt->execute([$room_id]);

    $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch();
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Lobby Room <?= htmlspecialchars($room_id) ?> — Capsa Banting</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = { darkMode: 'class' };
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    html { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
  </style>
</head>
<body class="bg-zinc-900 text-zinc-100 min-h-screen flex flex-col items-center justify-center p-4">
  <div class="w-full max-w-lg bg-zinc-800/80 backdrop-blur border border-zinc-700/60 rounded-2xl shadow-2xl p-6 sm:p-8 space-y-6">

    <!-- Header / Room Info -->
    <div class="flex items-center justify-between border-b border-zinc-700/60 pb-4">
      <div>
        <p class="text-xs uppercase tracking-wider text-zinc-400 font-medium">Lobby Room</p>
        <h1 class="text-2xl font-mono font-bold text-emerald-400"><?= htmlspecialchars($room_id) ?></h1>
      </div>
      <div id="room-status-badge" class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/30">
        Menunggu Pemain
      </div>
    </div>

    <!-- Share Link Box -->
    <div class="space-y-1.5">
      <label class="block text-xs font-medium uppercase tracking-wider text-zinc-400">Tautan Undangan Teman</label>
      <div class="flex gap-2">
        <input type="text" id="share-link" readonly
               class="w-full px-3 py-2 rounded-xl bg-zinc-900 border border-zinc-700 text-zinc-300 font-mono text-xs focus:outline-none">
        <button id="copy-btn" class="py-2 px-4 rounded-xl bg-zinc-700 hover:bg-zinc-600 text-white font-medium transition text-xs flex items-center gap-1.5 shrink-0">
          <i data-lucide="copy" class="w-3.5 h-3.5"></i> Salin
        </button>
      </div>
    </div>

    <!-- Players List (Max 4) -->
    <div class="space-y-3">
      <div class="flex items-center justify-between">
        <h2 class="text-xs font-medium uppercase tracking-wider text-zinc-400">Pemain di Room (<span id="player-count">0</span>/4)</h2>
        <span class="text-xs text-zinc-500">Minimal 2 pemain untuk mulai</span>
      </div>

      <div id="players-container" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <!-- Filled dynamically via polling -->
      </div>
    </div>

    <!-- Ready Toggle Section for Current Player -->
    <div id="ready-section" class="bg-zinc-900/40 border border-zinc-700/60 rounded-xl p-3.5 flex items-center justify-between">
      <div>
        <p class="text-xs text-zinc-400 font-medium">Status Anda</p>
        <p id="my-ready-status" class="text-sm font-bold text-amber-400">Belum Siap</p>
      </div>
      <button id="toggle-ready-btn" class="py-2 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs transition flex items-center gap-1.5 shadow-md">
        <i data-lucide="check" class="w-4 h-4"></i> Siap Main
      </button>
    </div>

    <!-- Action Buttons -->
    <div class="pt-4 border-t border-zinc-700/60 flex gap-3">
      <button id="leave-btn" class="py-2.5 px-4 rounded-xl bg-zinc-700 hover:bg-zinc-600 text-zinc-200 text-sm font-medium transition flex items-center justify-center gap-1.5 cursor-pointer">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> Keluar
      </button>
      <button id="start-game-btn" disabled class="flex-1 py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:bg-zinc-700 disabled:text-zinc-500 disabled:cursor-not-allowed text-white font-semibold transition text-sm flex items-center justify-center gap-2 shadow-lg shadow-emerald-600/25">
        <i data-lucide="play" class="w-4 h-4"></i> Mulai Permainan (Milestone 2)
      </button>
    </div>

  </div>

  <script>
    lucide.createIcons();

    const roomId = "<?= htmlspecialchars($room_id) ?>";
    const playerId = sessionStorage.getItem(`capsa_player_id_${roomId}`);
    const playerName = sessionStorage.getItem(`capsa_player_name_${roomId}`);

    // Set shareable link
    const shareUrl = window.location.origin + window.location.pathname.replace('room.php', 'index.php') + `?room=${roomId}`;
    document.getElementById('share-link').value = shareUrl;

    document.getElementById('copy-btn').addEventListener('click', () => {
      navigator.clipboard.writeText(shareUrl);
      const btn = document.getElementById('copy-btn');
      btn.innerHTML = `<i data-lucide="check" class="w-3.5 h-3.5 text-emerald-400"></i> Tersalin!`;
      lucide.createIcons();
      setTimeout(() => {
        btn.innerHTML = `<i data-lucide="copy" class="w-3.5 h-3.5"></i> Salin`;
        lucide.createIcons();
      }, 2000);
    });

    // Polling function to update room & players
    async function fetchRoomStatus() {
      try {
        const res = await fetch(`api.php?action=get_room&room_id=${encodeURIComponent(roomId)}`);
        const data = await res.json();

        if (data.success) {
          const room = data.room;
          const players = data.players;

          document.getElementById('player-count').textContent = players.length;

          // Render players
          const container = document.getElementById('players-container');
          container.innerHTML = '';

          for (let i = 0; i < 4; i++) {
            const player = players[i];
            const div = document.createElement('div');
            div.className = `p-3.5 rounded-xl border flex items-center justify-between gap-3 ${player ? 'bg-zinc-900/60 border-zinc-700/80 text-zinc-100' : 'bg-zinc-900/20 border-zinc-800 border-dashed text-zinc-600'}`;

            if (player) {
              const isMe = player.id == playerId;
              const isReady = player.is_ready == 1;
              const readyBadge = isReady
                ? `<span class="px-2.5 py-1 rounded-md text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">SIAP</span>`
                : `<span class="px-2.5 py-1 rounded-md text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30">BELUM SIAP</span>`;

              div.innerHTML = `
                <div class="flex items-center gap-3 overflow-hidden">
                  <div class="w-9 h-9 shrink-0 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-sm">
                    ${player.name.charAt(0).toUpperCase()}
                  </div>
                  <div class="overflow-hidden">
                    <p class="font-medium text-sm truncate text-zinc-200">${escapeHtml(player.name)} ${isMe ? '<span class="text-xs text-emerald-400 font-normal">(Anda)</span>' : ''}</p>
                    <p class="text-xs text-zinc-500">Seat #${i + 1}</p>
                  </div>
                </div>
                <div>${readyBadge}</div>
              `;
            } else {
              div.innerHTML = `
                <div class="flex items-center gap-3">
                  <div class="w-9 h-9 shrink-0 rounded-lg bg-zinc-800/50 border border-zinc-700/30 text-zinc-600 flex items-center justify-center font-bold text-sm">
                    -
                  </div>
                  <div>
                    <p class="font-medium text-sm text-zinc-500">Menunggu Pemain...</p>
                    <p class="text-xs text-zinc-600">Seat #${i + 1} kosong</p>
                  </div>
                </div>
              `;
            }
            container.appendChild(div);
          }

          // Update my status section UI
          const me = players.find(p => p.id == playerId);
          if (me) {
            const myReady = me.is_ready == 1;
            const statusEl = document.getElementById('my-ready-status');
            const btnEl = document.getElementById('toggle-ready-btn');
            if (myReady) {
              statusEl.textContent = 'Siap (Ready)';
              statusEl.className = 'text-sm font-bold text-emerald-400';
              btnEl.className = 'py-2 px-4 rounded-xl bg-zinc-700 hover:bg-zinc-600 text-zinc-200 font-semibold text-xs transition flex items-center gap-1.5 shadow-md cursor-pointer';
              btnEl.innerHTML = `<i data-lucide="x" class="w-4 h-4"></i> Batal Siap`;
            } else {
              statusEl.textContent = 'Belum Siap';
              statusEl.className = 'text-sm font-bold text-amber-400';
              btnEl.className = 'py-2 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs transition flex items-center gap-1.5 shadow-md cursor-pointer';
              btnEl.innerHTML = `<i data-lucide="check" class="w-4 h-4"></i> Siap Main`;
            }
          }

          // Check if I am the host (seat_index 0)
          const isHost = players.length > 0 && players[0].id == playerId;
          const startBtn = document.getElementById('start-game-btn');
          const allReady = players.length > 0 && players.every(p => p.is_ready == 1);

          if (isHost) {
            startBtn.style.display = 'flex';
            if (players.length >= 2 && allReady && room.status === 'waiting') {
              startBtn.removeAttribute('disabled');
              startBtn.innerHTML = `<i data-lucide="play" class="w-4 h-4"></i> Mulai Permainan`;
            } else {
              startBtn.setAttribute('disabled', 'true');
              if (players.length < 2) {
                startBtn.innerHTML = `<i data-lucide="play" class="w-4 h-4"></i> Menunggu Minimal 2 Pemain`;
              } else if (!allReady) {
                startBtn.innerHTML = `<i data-lucide="clock" class="w-4 h-4"></i> Menunggu Semua Pemain Siap`;
              }
            }
          } else {
            startBtn.setAttribute('disabled', 'true');
            startBtn.innerHTML = `<i data-lucide="clock" class="w-4 h-4"></i> Menunggu Host Memulai...`;
          }
          lucide.createIcons();

          if (room.status === 'playing') {
            window.location.href = `game.php?id=${roomId}`;
          }
        }
      } catch (err) {
        console.error('Polling error:', err);
      }
    }

    function escapeHtml(str) {
      return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    // Initial fetch and start interval polling
    fetchRoomStatus();
    setInterval(fetchRoomStatus, 2000);

    async function leaveRoom() {
      if (!playerId) return;
      try {
        const data = new URLSearchParams();
        data.append('action', 'leave_room');
        data.append('room_id', roomId);
        data.append('player_id', playerId);
        await fetch('api.php', { method: 'POST', body: data });
      } catch (e) {}
    }

    document.getElementById('toggle-ready-btn').addEventListener('click', async () => {
      try {
        const data = new URLSearchParams();
        data.append('action', 'toggle_ready');
        data.append('room_id', roomId);
        data.append('player_id', playerId);
        const res = await fetch('api.php', { method: 'POST', body: data });
        const json = await res.json();
        if (json.success) {
          fetchRoomStatus();
        } else {
          alert(json.error || 'Gagal mengubah status ready');
        }
      } catch (err) {
        console.error('Toggle ready error:', err);
      }
    });

    document.getElementById('leave-btn').addEventListener('click', async (e) => {
      e.preventDefault();
      await leaveRoom();
      sessionStorage.removeItem(`capsa_player_id_${roomId}`);
      sessionStorage.removeItem(`capsa_player_name_${roomId}`);
      window.location.href = 'index.php';
    });

    document.getElementById('start-game-btn').addEventListener('click', async () => {
      try {
        const data = new URLSearchParams();
        data.append('action', 'start_game');
        data.append('room_id', roomId);
        data.append('player_id', playerId);
        const res = await fetch('api.php', { method: 'POST', body: data });
        const json = await res.json();
        if (json.success) {
          window.location.href = `game.php?id=${roomId}`;
        } else {
          alert(json.error || 'Gagal memulai permainan');
        }
      } catch (err) {
        alert('Terjadi kesalahan jaringan');
      }
    });
  </script>
</body>
</html>
