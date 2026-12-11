<?php
require_once 'db.php';
$join_room_id = $_GET['room'] ?? '';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Capsa Banting — Main Bersama Teman</title>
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
<body class="bg-zinc-900 text-zinc-100 min-h-screen flex flex-col items-center justify-center p-4 selection:bg-emerald-500 selection:text-white">
  <div class="w-full max-w-md bg-zinc-800/80 backdrop-blur border border-zinc-700/60 rounded-2xl shadow-2xl p-6 sm:p-8 space-y-6">

    <!-- Header -->
    <div class="text-center space-y-2">
      <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 mb-2">
        <i data-lucide="cards" class="w-7 h-7"></i>
      </div>
      <h1 class="text-2xl font-bold tracking-tight text-white">Capsa Banting</h1>
      <p class="text-sm text-zinc-400">Game kartu seru 4 pemain bersama teman secara real-time.</p>
    </div>

    <!-- Form / Actions -->
    <div id="error-alert" class="hidden rounded-lg bg-rose-500/10 border border-rose-500/30 p-3 text-sm text-rose-300"></div>

    <?php if (!empty($join_room_id)): ?>
      <!-- Join Specific Room View -->
      <div class="bg-zinc-900/50 border border-zinc-700/50 rounded-xl p-4 text-center space-y-1">
        <p class="text-xs text-zinc-400 uppercase tracking-wider font-medium">Bergabung ke Room</p>
        <p class="text-lg font-mono font-bold text-emerald-400"><?= htmlspecialchars($join_room_id) ?></p>
      </div>

      <form id="join-form" class="space-y-4">
        <input type="hidden" id="room_id" value="<?= htmlspecialchars($join_room_id) ?>">
        <div class="space-y-1.5">
          <label class="block text-xs font-medium uppercase tracking-wider text-zinc-400">Nama Panggilan Anda</label>
          <input type="text" id="player_name" required maxlength="20" placeholder="Contoh: Budi"
                 class="w-full px-4 py-2.5 rounded-xl bg-zinc-900 border border-zinc-700 text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition text-sm">
        </div>
        <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold shadow-lg shadow-emerald-600/25 transition flex items-center justify-center gap-2">
          <i data-lucide="log-in" class="w-4 h-4"></i> Masuk Room
        </button>
      </form>
    <?php else: ?>
      <!-- Home Menu: Create or Join by Code -->
      <div class="space-y-4">
        <div class="space-y-1.5">
          <label class="block text-xs font-medium uppercase tracking-wider text-zinc-400">Nama Panggilan Anda</label>
          <input type="text" id="host_name" required maxlength="20" placeholder="Contoh: Andi"
                 class="w-full px-4 py-2.5 rounded-xl bg-zinc-900 border border-zinc-700 text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition text-sm">
        </div>

        <button id="create-room-btn" class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold shadow-lg shadow-emerald-600/25 transition flex items-center justify-center gap-2">
          <i data-lucide="plus-circle" class="w-4 h-4"></i> Buat Room Baru
        </button>

        <div class="relative flex py-2 items-center">
          <div class="flex-grow border-t border-zinc-700"></div>
          <span class="flex-shrink mx-4 text-xs text-zinc-500 uppercase tracking-wider">Atau Join dengan Kode</span>
          <div class="flex-grow border-t border-zinc-700"></div>
        </div>

        <div class="flex gap-2">
          <input type="text" id="custom_room_code" maxlength="8" placeholder="Kode Room (8 digit)"
                 class="flex-1 px-4 py-2.5 rounded-xl bg-zinc-900 border border-zinc-700 text-zinc-100 placeholder-zinc-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition text-sm font-mono uppercase">
          <button id="join-code-btn" class="py-2.5 px-4 rounded-xl bg-zinc-700 hover:bg-zinc-600 text-white font-semibold transition text-sm flex items-center gap-1.5">
            <i data-lucide="arrow-right" class="w-4 h-4"></i> Join
          </button>
        </div>
      </div>
    <?php endif; ?>

    <footer class="pt-4 border-t border-zinc-700/60 text-center text-xs text-zinc-500">
      Capsa Banting Web · cPanel Shared Hosting Ready
    </footer>
  </div>

  <script>
    lucide.createIcons();

    function showError(msg) {
      const errEl = document.getElementById('error-alert');
      errEl.textContent = msg;
      errEl.classList.remove('hidden');
    }

    <?php if (!empty($join_room_id)): ?>
    document.getElementById('join-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      const playerName = document.getElementById('player_name').value.trim();
      const roomId = document.getElementById('room_id').value.trim();

      if (!playerName) return;

      try {
        const res = await fetch('api.php?action=join_room', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `room_id=${encodeURIComponent(roomId)}&player_name=${encodeURIComponent(playerName)}`
        });
        const data = await res.json();
        if (data.success) {
          sessionStorage.setItem(`capsa_player_id_${roomId}`, data.player_id);
          sessionStorage.setItem(`capsa_player_name_${roomId}`, playerName);
          window.location.href = `room.php?id=${roomId}`;
        } else {
          showError(data.error || 'Gagal bergabung ke room');
        }
      } catch (err) {
        showError('Terjadi kesalahan jaringan');
      }
    });
    <?php else: ?>
    document.getElementById('create-room-btn').addEventListener('click', async () => {
      const hostName = document.getElementById('host_name').value.trim();
      if (!hostName) {
        showError('Mohon isi nama panggilan Anda terlebih dahulu');
        document.getElementById('host_name').focus();
        return;
      }

      try {
        const res = await fetch('api.php?action=create_room', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `host_name=${encodeURIComponent(hostName)}`
        });
        const data = await res.json();
        if (data.success) {
          sessionStorage.setItem(`capsa_player_id_${data.room_id}`, data.player_id);
          sessionStorage.setItem(`capsa_player_name_${data.room_id}`, hostName);
          window.location.href = `room.php?id=${data.room_id}`;
        } else {
          showError(data.error || 'Gagal membuat room');
        }
      } catch (err) {
        showError('Terjadi kesalahan jaringan');
      }
    });

    document.getElementById('join-code-btn').addEventListener('click', () => {
      const code = document.getElementById('custom_room_code').value.trim();
      if (!code) {
        showError('Masukkan kode room terlebih dahulu');
        return;
      }
      window.location.href = `index.php?room=${encodeURIComponent(code)}`;
    });
    <?php endif; ?>
  </script>
</body>
</html>
