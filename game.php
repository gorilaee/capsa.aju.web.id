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
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Meja Bermain <?= htmlspecialchars($room_id) ?> — Capsa Banting</title>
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
    .card-item {
      transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
      cursor: pointer;
      user-select: none;
    }
    .card-item.selected {
      transform: translateY(-16px);
      box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.4);
      border-color: #10b981;
    }
    .felt-bg {
      background: radial-gradient(circle at center, #065f46 0%, #022c22 100%);
    }
  </style>
</head>
<body class="bg-zinc-950 text-zinc-100 min-h-screen flex flex-col justify-between selection:bg-emerald-500 selection:text-white">

  <!-- Top Navigation Bar -->
  <header class="bg-zinc-900/80 backdrop-blur border-b border-zinc-800 px-4 py-3 flex items-center justify-between shrink-0">
    <div class="flex items-center gap-3">
      <div class="w-9 h-9 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-sm">
        ♠
      </div>
      <div>
        <h1 class="font-bold text-sm tracking-tight text-zinc-100">Capsa Banting</h1>
        <p class="text-xs font-mono text-emerald-400">Room: <?= htmlspecialchars($room_id) ?></p>
      </div>
    </div>
    <div class="flex items-center gap-2">
      <div id="game-status-pill" class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
        Sedang Bermain
      </div>
      <button id="exit-room-btn" class="p-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-400 hover:text-zinc-200 transition text-xs flex items-center gap-1.5" title="Keluar">
        <i data-lucide="log-out" class="w-4 h-4"></i>
      </button>
    </div>
  </header>

  <!-- Main Game Table Container -->
  <main class="flex-1 flex flex-col items-center justify-between p-4 max-w-4xl mx-auto w-full gap-4 relative">

    <!-- Opponents Table Seats (Top / Left / Right) -->
    <div id="opponents-container" class="w-full grid grid-cols-1 sm:grid-cols-3 gap-3 shrink-0">
      <!-- Rendered dynamically -->
    </div>

    <!-- Center Felt Table Area (Table Play) -->
    <div class="w-full flex-1 felt-bg rounded-3xl border border-emerald-500/20 shadow-2xl p-6 flex flex-col items-center justify-center text-center relative overflow-hidden min-h-[180px]">
      <div class="absolute inset-0 bg-[radial-gradient(#ffffff0a_1px,transparent_1px)] [background-size:16px_16px] pointer-events-none"></div>

      <div class="relative z-10 space-y-3">
        <p class="text-xs uppercase tracking-widest text-emerald-300/70 font-semibold">Meja Tengah (Current Play)</p>
        <div id="table-play-content" class="flex flex-wrap items-center justify-center gap-2">
          <p class="text-sm text-zinc-400 italic">Meja masih kosong. Silakan mulai lemparan kartu.</p>
        </div>
        <p id="table-play-info" class="text-xs text-emerald-400/90 font-medium"></p>
      </div>

      <div id="turn-indicator-banner" class="absolute bottom-3 px-4 py-1.5 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40 backdrop-blur">
        Menunggu giliran...
      </div>
    </div>

    <!-- Player Hand & Controls Area -->
    <div class="w-full bg-zinc-900/90 backdrop-blur border border-zinc-800 rounded-2xl p-4 sm:p-6 space-y-4 shadow-xl shrink-0">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
          <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-400">Kartu Anda (<span id="my-card-count">0</span>)</h2>
          <span id="holding-3d-badge" class="hidden px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/30">Pegang 3D</span>
        </div>
        <div class="flex items-center gap-2">
          <button id="sort-hand-btn" class="px-3 py-1.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-xs font-medium transition flex items-center gap-1.5">
            <i data-lucide="arrow-down-up" class="w-3.5 h-3.5"></i> Urutkan
          </button>
          <button id="clear-selection-btn" class="px-3 py-1.5 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-xs font-medium transition">
            Batal Pilih
          </button>
        </div>
      </div>

      <!-- Hand Cards Grid -->
      <div id="my-hand-container" class="flex flex-wrap items-center justify-center gap-2 min-h-[90px] py-2 overflow-x-auto">
        <!-- Rendered via JS -->
      </div>

      <!-- Suggestions Panel -->
      <div id="suggestions-container" class="hidden space-y-1.5 pt-2 border-t border-zinc-800">
        <p class="text-[11px] uppercase tracking-wider text-emerald-400 font-semibold flex items-center gap-1">
          <i data-lucide="sparkles" class="w-3.5 h-3.5"></i> Saran Kombinasi Kartu:
        </p>
        <div id="suggestion-chips" class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto"></div>
      </div>

      <!-- Action Buttons -->
      <div class="flex gap-3 pt-2 border-t border-zinc-800">
        <button id="pass-btn" disabled class="py-2.5 px-5 rounded-xl bg-zinc-800 hover:bg-zinc-700 disabled:opacity-45 disabled:cursor-not-allowed text-zinc-200 text-xs font-semibold transition flex items-center justify-center gap-1.5">
          <i data-lucide="skip-forward" class="w-4 h-4"></i> Lewat (Pass)
        </button>
        <button id="play-btn" disabled class="flex-1 py-2.5 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:bg-zinc-800 disabled:text-zinc-600 disabled:cursor-not-allowed text-white font-semibold transition text-xs sm:text-sm flex items-center justify-center gap-2 shadow-lg shadow-emerald-600/25">
          <i data-lucide="play-circle" class="w-4 h-4"></i> Mainkan Kartu
        </button>
      </div>
    </div>

  </main>

  <!-- Round / Game Over Modal -->
  <div id="game-over-modal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-zinc-900 border border-zinc-800 rounded-3xl max-w-md w-full p-6 sm:p-8 space-y-6 shadow-2xl text-center">
      <div class="w-16 h-16 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 flex items-center justify-center mx-auto text-2xl font-bold">
        🏆
      </div>
      <div>
        <h3 id="modal-winner-title" class="text-xl font-bold text-zinc-100">Permainan Selesai!</h3>
        <p id="modal-winner-subtitle" class="text-xs text-zinc-400 mt-1">Pemenang telah menghabiskan seluruh kartu.</p>
      </div>

      <div class="space-y-2 text-left">
        <p class="text-xs font-semibold uppercase tracking-wider text-zinc-400">Papan Skor Akhir</p>
        <div id="modal-scoreboard" class="space-y-2">
          <!-- Scoreboard rows -->
        </div>
      </div>

      <button id="back-to-lobby-btn" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold transition text-sm flex items-center justify-center gap-2 shadow-lg shadow-emerald-600/25">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Lobby Room
      </button>
    </div>
  </div>

  <script>
    lucide.createIcons();

    const roomId = "<?= htmlspecialchars($room_id) ?>";
    const playerId = sessionStorage.getItem(`capsa_player_id_${roomId}`);
    if (!playerId) {
      window.location.href = `index.php?room=${roomId}`;
    }

    let selectedCardSet = new Set();
    let currentHand = [];
    let isMyTurn = false;

    // Suit symbol helpers
    function formatCardDisplay(cardStr) {
      if (!cardStr) return '';
      const suit = cardStr.slice(-1);
      const rank = cardStr.slice(0, -1);
      let suitSymbol = '';
      let colorClass = 'text-zinc-100';

      switch(suit) {
        case 'S': suitSymbol = '♠'; colorClass = 'text-zinc-100'; break;
        case 'C': suitSymbol = '♣'; colorClass = 'text-emerald-400'; break;
        case 'D': suitSymbol = '♦'; colorClass = 'text-red-500'; break;
        case 'H': suitSymbol = '♥'; colorClass = 'text-red-500'; break;
      }
      return { rank, suit: suitSymbol, color: colorClass };
    }

    async function fetchGameState() {
      try {
        const res = await fetch(`api.php?action=get_game_state&room_id=${encodeURIComponent(roomId)}&player_id=${encodeURIComponent(playerId)}`);
        const data = await res.json();

        if (data.success) {
          const room = data.room;
          const players = data.players;
          const gameState = data.game_state;

          if (room.status === 'finished') {
            showGameOverModal(players, gameState);
            return;
          }

          // Find me
          const me = players.find(p => p.id == playerId);
          if (me && me.hand) {
            currentHand = me.hand;
            renderHand();
            const has3D = currentHand.includes('3D');
            document.getElementById('holding-3d-badge').classList.toggle('hidden', !has3D);
          }

          // Render opponents
          renderOpponents(players, gameState);

          // Render table play
          renderTablePlay(gameState, players);

          // Check turn
          isMyTurn = gameState && gameState.current_turn_player_id == playerId;
          const turnBanner = document.getElementById('turn-indicator-banner');
          const passBtn = document.getElementById('pass-btn');
          const playBtn = document.getElementById('play-btn');

          if (isMyTurn) {
            turnBanner.textContent = '⚡ Giliran Anda untuk Bermain!';
            turnBanner.className = 'absolute bottom-3 px-4 py-1.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/50 backdrop-blur animate-pulse';
            passBtn.removeAttribute('disabled');
            // Enable pass only if there is a current play on table
            if (!gameState || !gameState.current_play) {
              passBtn.setAttribute('disabled', 'true');
            }
          } else {
            const currentTurnPlayer = players.find(p => p.id == (gameState ? gameState.current_turn_player_id : null));
            turnBanner.textContent = `Menunggu giliran ${currentTurnPlayer ? currentTurnPlayer.name : 'Pemain lain'}...`;
            turnBanner.className = 'absolute bottom-3 px-4 py-1.5 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40 backdrop-blur';
            passBtn.setAttribute('disabled', 'true');
            playBtn.setAttribute('disabled', 'true');
          }

          updateSuggestions(gameState);
        }
      } catch (err) {
        console.error('Fetch game state error:', err);
      }
    }

    function renderHand() {
      const container = document.getElementById('my-hand-container');
      container.innerHTML = '';
      document.getElementById('my-card-count').textContent = currentHand.length;

      currentHand.forEach(card => {
        const { rank, suit, color } = formatCardDisplay(card);
        const isSelected = selectedCardSet.has(card);

        const cardEl = document.createElement('div');
        cardEl.className = `card-item w-14 h-20 sm:w-16 sm:h-24 bg-zinc-900 border ${isSelected ? 'selected border-emerald-500 ring-2 ring-emerald-500/50' : 'border-zinc-700 hover:border-zinc-500'} rounded-xl p-2 flex flex-col justify-between items-center shadow-md`;
        cardEl.innerHTML = `
          <div class="w-full text-left font-bold text-xs sm:text-sm ${color}">${rank}<br><span class="text-[10px]">${suit}</span></div>
          <div class="text-xl sm:text-2xl ${color}">${suit}</div>
          <div class="w-full text-right font-bold text-xs sm:text-sm ${color} rotate-180">${rank}<br><span class="text-[10px]">${suit}</span></div>
        `;

        cardEl.addEventListener('click', () => {
          if (isSelected) {
            selectedCardSet.delete(card);
          } else {
            selectedCardSet.add(card);
          }
          renderHand();
          updatePlayButtonState();
        });

        container.appendChild(cardEl);
      });
    }

    function updatePlayButtonState() {
      const playBtn = document.getElementById('play-btn');
      if (isMyTurn && selectedCardSet.size > 0) {
        playBtn.removeAttribute('disabled');
      } else {
        playBtn.setAttribute('disabled', 'true');
      }
    }

    function renderOpponents(players, gameState) {
      const container = document.getElementById('opponents-container');
      container.innerHTML = '';

      const otherPlayers = players.filter(p => p.id != playerId);
      otherPlayers.forEach(p => {
        const isTheirTurn = gameState && gameState.current_turn_player_id == p.id;
        const div = document.createElement('div');
        div.className = `p-3 rounded-xl border flex items-center justify-between gap-3 ${isTheirTurn ? 'bg-emerald-950/40 border-emerald-500/60 shadow-lg shadow-emerald-500/10' : 'bg-zinc-900/60 border-zinc-800'}`;
        div.innerHTML = `
          <div class="flex items-center gap-2.5 overflow-hidden">
            <div class="w-9 h-9 shrink-0 rounded-lg bg-zinc-800 border border-zinc-700 text-zinc-300 flex items-center justify-center font-bold text-sm">
              ${p.name.charAt(0).toUpperCase()}
            </div>
            <div class="overflow-hidden">
              <p class="font-medium text-xs sm:text-sm truncate text-zinc-200">${escapeHtml(p.name)}</p>
              <p class="text-[11px] text-zinc-400">Sisa kartu: <span class="font-bold text-emerald-400">${p.card_count}</span></p>
            </div>
          </div>
          <div>
            ${isTheirTurn ? '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/40 animate-pulse">GILIRAN</span>' : '<span class="text-[11px] text-zinc-500">Seat #' + (p.seat_index + 1) + '</span>'}
          </div>
        `;
        container.appendChild(div);
      });
    }

    function renderTablePlay(gameState, players) {
      const container = document.getElementById('table-play-content');
      const infoEl = document.getElementById('table-play-info');
      container.innerHTML = '';

      if (!gameState || !gameState.current_play) {
        container.innerHTML = `<p class="text-xs text-zinc-400 italic">Meja kosong. Silakan keluarkan kombinasi kartu bebas.</p>`;
        infoEl.textContent = '';
        return;
      }

      const play = gameState.current_play;
      const player = players.find(p => p.id == play.player_id);
      infoEl.textContent = `Dimainkan oleh ${player ? player.name : 'Pemain'} (${translateComboType(play.type)})`;

      play.cards.forEach(card => {
        const { rank, suit, color } = formatCardDisplay(card);
        const cardEl = document.createElement('div');
        cardEl.className = `w-12 h-16 sm:w-14 sm:h-20 bg-zinc-900 border border-zinc-700 rounded-lg p-1.5 flex flex-col justify-between items-center shadow-md`;
        cardEl.innerHTML = `
          <div class="w-full text-left font-bold text-[10px] sm:text-xs ${color}">${rank}${suit}</div>
          <div class="text-base sm:text-xl ${color}">${suit}</div>
          <div class="w-full text-right font-bold text-[10px] sm:text-xs ${color} rotate-180">${rank}${suit}</div>
        `;
        container.appendChild(cardEl);
      });
    }

    function translateComboType(type) {
      const map = {
        'single': 'Kartu Satuan',
        'pair': 'Pair (Sepasang)',
        'three': 'Three of a Kind (Tiga Kembar)',
        'straight': 'Straight (Seri)',
        'flush': 'Flush (Serasi Warna)',
        'full_house': 'Full House',
        'four_of_a_kind': 'Four of a Kind (Kuark)',
        'straight_flush': 'Straight Flush'
      };
      return map[type] || type;
    }

    function escapeHtml(str) {
      return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    function showGameOverModal(players, gameState) {
      const modal = document.getElementById('game-over-modal');
      const scoreboard = document.getElementById('modal-scoreboard');
      scoreboard.innerHTML = '';

      // Sort players by card count (0 cards first) or score
      const sorted = [...players].sort((a, b) => a.card_count - b.card_count);
      const winner = sorted[0];

      document.getElementById('modal-winner-subtitle').textContent = `Pemenang: ${winner.name} berhasil menghabiskan seluruh kartu!`;

      sorted.forEach((p, idx) => {
        const div = document.createElement('div');
        div.className = 'p-3 rounded-xl bg-zinc-800/60 border border-zinc-700 flex items-center justify-between text-xs';
        div.innerHTML = `
          <div class="flex items-center gap-2">
            <span class="font-bold text-emerald-400">#${idx + 1}</span>
            <span class="font-medium text-zinc-200">${escapeHtml(p.name)}</span>
          </div>
          <div class="text-right">
            <span class="text-zinc-400">Sisa kartu: <strong class="text-zinc-200">${p.card_count}</strong></span> |
            <span class="text-emerald-400 font-bold">Skor: ${p.score}</span>
          </div>
        `;
        scoreboard.appendChild(div);
      });

      modal.classList.remove('hidden');
    }

    // Button actions
    document.getElementById('sort-hand-btn').addEventListener('click', () => {
      // Sort cards by rank value
      currentHand.sort((a, b) => {
        return a.localeCompare(b);
      });
      renderHand();
    });

    document.getElementById('clear-selection-btn').addEventListener('click', () => {
      selectedCardSet.clear();
      renderHand();
      updatePlayButtonState();
    });

    document.getElementById('play-btn').addEventListener('click', async () => {
      if (!isMyTurn || selectedCardSet.size === 0) return;
      const cardsArray = Array.from(selectedCardSet);

      try {
        const formData = new URLSearchParams();
        formData.append('action', 'play_cards');
        formData.append('room_id', roomId);
        formData.append('player_id', playerId);
        formData.append('cards', JSON.stringify(cardsArray));

        const res = await fetch('api.php', { method: 'POST', body: formData });
        const json = await res.json();

        if (json.success) {
          selectedCardSet.clear();
          fetchGameState();
        } else {
          alert(json.error || 'Gagal memainkan kartu');
        }
      } catch (err) {
        alert('Terjadi kesalahan jaringan');
      }
    });

    document.getElementById('pass-btn').addEventListener('click', async () => {
      if (!isMyTurn) return;

      try {
        const formData = new URLSearchParams();
        formData.append('action', 'pass_turn');
        formData.append('room_id', roomId);
        formData.append('player_id', playerId);

        const res = await fetch('api.php', { method: 'POST', body: formData });
        const json = await res.json();

        if (json.success) {
          selectedCardSet.clear();
          fetchGameState();
        } else {
          alert(json.error || 'Gagal melakukan pass');
        }
      } catch (err) {
        alert('Terjadi kesalahan jaringan');
      }
    });

    document.getElementById('exit-room-btn').addEventListener('click', () => {
      if (confirm('Keluar dari permainan?')) {
        window.location.href = `room.php?id=${roomId}`;
      }
    });

    document.getElementById('back-to-lobby-btn').addEventListener('click', () => {
      window.location.href = `room.php?id=${roomId}`;
    });

    const rankWeights = { '3':3, '4':4, '5':5, '6':6, '7':7, '8':8, '9':9, '10':10, 'J':11, 'Q':12, 'K':13, 'A':14, '2':15 };
    const suitWeights = { 'H':1, 'D':2, 'C':3, 'S':4 };

    function parseCardJs(card) {
      const rank = card.slice(0, -1);
      const suit = card.slice(-1);
      return { card, rank, suit, rankVal: rankWeights[rank] || 0, suitVal: suitWeights[suit] || 0 };
    }

    function compareCardsJs(c1, c2) {
      const p1 = parseCardJs(c1);
      const p2 = parseCardJs(c2);
      if (p1.rankVal !== p2.rankVal) return p1.rankVal - p2.rankVal;
      return p1.suitVal - p2.suitVal;
    }

    function evaluateComboJs(cards) {
      const n = cards.length;
      if (n === 0) return null;

      const sorted = [...cards].sort(compareCardsJs);
      const parsed = sorted.map(parseCardJs);

      if (n === 1) {
        return { type: 'single', weight: parsed[0].rankVal * 10 + parsed[0].suitVal, cards: sorted };
      }
      if (n === 2) {
        if (parsed[0].rankVal === parsed[1].rankVal) {
          return { type: 'pair', weight: parsed[1].rankVal * 10 + parsed[1].suitVal, cards: sorted };
        }
        return null;
      }
      if (n === 3) {
        if (parsed[0].rankVal === parsed[1].rankVal && parsed[1].rankVal === parsed[2].rankVal) {
          return { type: 'three', weight: parsed[2].rankVal * 10 + parsed[2].suitVal, cards: sorted };
        }
        return null;
      }
      if (n === 5) {
        const isFlush = parsed.every(p => p.suit === parsed[0].suit);
        let isStraight = true;
        for (let i = 0; i < 4; i++) {
          if (parsed[i+1].rankVal !== parsed[i].rankVal + 1) {
            isStraight = false;
            break;
          }
        }

        if (isStraight && isFlush) {
          return { type: 'straight_flush', weight: 5000 + parsed[4].rankVal * 10 + parsed[4].suitVal, cards: sorted };
        }

        const counts = {};
        parsed.forEach(p => counts[p.rankVal] = (counts[p.rankVal] || 0) + 1);
        const countVals = Object.values(counts);

        if (countVals.includes(4)) {
          const quadRank = parseInt(Object.keys(counts).find(k => counts[k] === 4));
          return { type: 'four_of_a_kind', weight: 4000 + quadRank, cards: sorted };
        }
        if (countVals.includes(3) && countVals.includes(2)) {
          const tripleRank = parseInt(Object.keys(counts).find(k => counts[k] === 3));
          return { type: 'full_house', weight: 3000 + tripleRank, cards: sorted };
        }
        if (isFlush) {
          return { type: 'flush', weight: 2000 + parsed[4].rankVal * 10 + parsed[4].suitVal, cards: sorted };
        }
        if (isStraight) {
          return { type: 'straight', weight: 1000 + parsed[4].rankVal * 10 + parsed[4].suitVal, cards: sorted };
        }
        return null;
      }
      return null;
    }

    function getCombinationsSimple(arr, k) {
      if (k === 0) return [[]];
      if (arr.length === 0) return [];
      const head = arr[0];
      const tail = arr.slice(1);
      const withHead = getCombinationsSimple(tail, k - 1).map(c => [head, ...c]);
      const withoutHead = getCombinationsSimple(tail, k);
      return [...withHead, ...withoutHead];
    }

    function getPossibleCombos(hand, tablePlay, require3D = false) {
      if (!hand || hand.length === 0) return [];
      let combos = [];
      const targetCount = tablePlay && tablePlay.cards ? tablePlay.cards.length : 0;
      const tableWeight = tablePlay && tablePlay.weight ? tablePlay.weight : 0;
      const tableType = tablePlay && tablePlay.type ? tablePlay.type : null;

      function isValid(combo) {
        if (!tablePlay) return true;
        if (combo.cards.length !== targetCount) return false;
        if (targetCount === 5) {
          const rankOrder = { 'straight': 1, 'flush': 2, 'full_house': 3, 'four_of_a_kind': 4, 'straight_flush': 5 };
          const tRank = rankOrder[tableType] || 0;
          const cRank = rankOrder[combo.type] || 0;
          if (cRank > tRank) return true;
          if (cRank === tRank && combo.weight > tableWeight) return true;
          return false;
        } else {
          if (combo.type !== tableType) return false;
          return combo.weight > tableWeight;
        }
      }

      const parsed = hand.map(parseCardJs);
      const byRank = {};
      const bySuit = { 'H': [], 'D': [], 'C': [], 'S': [] };
      parsed.forEach(p => {
        if (!byRank[p.rankVal]) byRank[p.rankVal] = [];
        byRank[p.rankVal].push(p);
        bySuit[p.suit].push(p);
      });

      // 1. Singles
      if (!targetCount || targetCount === 1) {
        parsed.forEach(p => {
          const combo = evaluateComboJs([p.card]);
          if (combo && isValid(combo)) combos.push({ ...combo, label: `[Single] ${p.card}` });
        });
      }

      // 2. Pairs
      if (!targetCount || targetCount === 2) {
        Object.keys(byRank).forEach(rv => {
          const list = byRank[rv];
          if (list.length >= 2) {
            for (let i = 0; i < list.length; i++) {
              for (let j = i + 1; j < list.length; j++) {
                const combo = evaluateComboJs([list[i].card, list[j].card]);
                if (combo && isValid(combo)) combos.push({ ...combo, label: `[Pair] ${list[i].card} & ${list[j].card}` });
              }
            }
          }
        });
      }

      // 3. Triples
      if (!targetCount || targetCount === 3) {
        Object.keys(byRank).forEach(rv => {
          const list = byRank[rv];
          if (list.length >= 3) {
            for (let i = 0; i < list.length; i++) {
              for (let j = i + 1; j < list.length; j++) {
                for (let k = j + 1; k < list.length; k++) {
                  const combo = evaluateComboJs([list[i].card, list[j].card, list[k].card]);
                  if (combo && isValid(combo)) combos.push({ ...combo, label: `[Triple] ${list[0].rank}s` });
                }
              }
            }
          }
        });
      }

      // 4. 5-Card Combos (Full House, Four of a Kind, Straight, Flush, Straight Flush)
      if (!targetCount || targetCount === 5) {
        const rankVals = Object.keys(byRank).map(Number).sort((a,b) => a-b);

        // A. Full House (3 of rank A + 2 of rank B)
        rankVals.forEach(r3 => {
          if (byRank[r3].length >= 3) {
            const trips = getCombinationsSimple(byRank[r3], 3);
            rankVals.forEach(r2 => {
              if (r2 !== r3 && byRank[r2].length >= 2) {
                const pairs = getCombinationsSimple(byRank[r2], 2);
                trips.forEach(t => {
                  pairs.forEach(p => {
                    const cards5 = [...t.map(x=>x.card), ...p.map(x=>x.card)];
                    const combo = evaluateComboJs(cards5);
                    if (combo && isValid(combo)) {
                      combos.push({ ...combo, label: `[Full House] ${t[0].rank} & ${p[0].rank}` });
                    }
                  });
                });
              }
            });
          }
        });

        // B. Four of a Kind (4 of rank A + 1 kicker)
        rankVals.forEach(r4 => {
          if (byRank[r4].length >= 4) {
            const quads = getCombinationsSimple(byRank[r4], 4)[0].map(x => x.card);
            parsed.forEach(kicker => {
              if (kicker.rankVal !== r4) {
                const cards5 = [...quads, kicker.card];
                const combo = evaluateComboJs(cards5);
                if (combo && isValid(combo)) {
                  combos.push({ ...combo, label: `[Four of a Kind] ${byRank[r4][0].rank}` });
                }
              }
            });
          }
        });

        // C. Straight (5 consecutive ranks)
        for (let start = 3; start <= 11; start++) {
          let seqRanks = [start, start+1, start+2, start+3, start+4];
          if (seqRanks.every(r => byRank[r] && byRank[r].length > 0)) {
            let cardCombos = [[]];
            seqRanks.forEach(r => {
              let nextCombos = [];
              cardCombos.forEach(cComb => {
                byRank[r].forEach(cardObj => {
                  nextCombos.push([...cComb, cardObj.card]);
                });
              });
              cardCombos = nextCombos;
            });
            cardCombos.forEach(c5 => {
              const combo = evaluateComboJs(c5);
              if (combo && isValid(combo)) {
                combos.push({ ...combo, label: `[Straight] ${c5[0].slice(0,-1)}-${c5[4].slice(0,-1)}` });
              }
            });
          }
        }

        // D. Flush (5 cards of same suit)
        Object.keys(bySuit).forEach(suit => {
          if (bySuit[suit].length >= 5) {
            const flushCards = getCombinationsSimple(bySuit[suit], 5);
            flushCards.forEach(f5 => {
              const cards5 = f5.map(x => x.card);
              const combo = evaluateComboJs(cards5);
              if (combo && isValid(combo)) {
                combos.push({ ...combo, label: `[Flush] ${suit}` });
              }
            });
          }
        });
      }

      // Deduplicate by card set string representation
      const seen = new Set();
      const uniqueCombos = [];
      combos.forEach(c => {
        const key = [...c.cards].sort().join(',');
        if (!seen.has(key)) {
          seen.add(key);
          uniqueCombos.push(c);
        }
      });

      uniqueCombos.sort((a, b) => b.weight - a.weight);
      if (require3D) {
        uniqueCombos = uniqueCombos.filter(c => c.cards.includes('3D'));
      }
      return uniqueCombos.slice(0, 30);
    }

    function updateSuggestions(gameState) {
      const container = document.getElementById('suggestions-container');
      const chipsContainer = document.getElementById('suggestion-chips');
      chipsContainer.innerHTML = '';

      if (!currentHand || currentHand.length === 0) {
        container.classList.add('hidden');
        return;
      }

      const tablePlay = gameState && gameState.current_play ? gameState.current_play : null;
      const isFirstTurnEver = gameState && (!gameState.current_play) && (gameState.last_player_id === null || gameState.last_player_id === undefined || gameState.last_player_id === '' || gameState.last_player_id === 0);
      const require3D = isFirstTurnEver && currentHand.includes('3D');
      let combos = getPossibleCombos(currentHand, tablePlay, require3D);

      // Safety net: guarantee at least [Single] 3D on first turn if holding 3D
      if (require3D && combos.length === 0) {
        const single3D = evaluateComboJs(['3D']);
        if (single3D) {
          combos.push({ ...single3D, label: '[Single] 3D' });
        }
      }

      console.log('[Capsa Debug]', { currentHand, gameState, isFirstTurnEver, require3D, combos });

      if (combos.length === 0) {
        container.classList.add('hidden');
        return;
      }

      container.classList.remove('hidden');
      combos.forEach(combo => {
        const btn = document.createElement('button');
        btn.className = 'px-2.5 py-1.5 rounded-lg bg-zinc-800 hover:bg-emerald-600/30 border border-zinc-700 hover:border-emerald-500/50 text-xs font-mono text-zinc-300 transition flex items-center gap-1';
        btn.textContent = combo.label;
        btn.addEventListener('click', () => {
          selectedCardSet.clear();
          combo.cards.forEach(c => selectedCardSet.add(c));
          renderHand();
          updatePlayButtonState();
        });
        chipsContainer.appendChild(btn);
      });
      lucide.createIcons();
    }

    // Initial load & poll
    fetchGameState();
    setInterval(fetchGameState, 2000);
  </script>
</body>
</html>
