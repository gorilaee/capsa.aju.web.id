# Milestone 1 Log — Database Setup, Lobby & Room Management

## What's new in the app

- **Landing Page & Room Creation**: Users can open the web app, enter their nickname, and instantly create a private Capsa Banting game room.
- **Shareable Join URLs**: Each room generates a unique 8-character code and invite link with a one-click "Salin" (Copy) button to easily invite friends.
- **Waiting Lobby & Multi-player Join**: Friends joining via the link enter their nickname and take seats in real-time.
- **Live Polling Updates & Exit Handling**: The lobby automatically updates player seats (up to 4 players max). When a player clicks "Keluar" or closes their browser tab, their seat is instantly freed up and removed from the active room.

---

## Implementation Details

### What was built
- **`db.php`**: Multi-driver database connection supporting SQLite/JSON mock locally and MySQL/PostgreSQL for cPanel production hosting.
- **`api.php`**: AJAX API handling room creation (`create_room`), joining rooms (`join_room`), fetching room status (`get_room`), and leaving rooms (`leave_room`).
- **`index.php`**: Home view with nickname input, room creation trigger, and room code join form.
- **`room.php`**: Waiting lobby view with invite link sharing, 4-seat grid display, real-time polling updates, leave room button with `navigator.sendBeacon` support, and start game button stub.

### Decisions made
- Used 8-character MD5/uniqid hashes for clean, short room slugs.
- Used polling (`setInterval` every 2 seconds) for lightweight real-time synchronization that runs reliably on standard cPanel shared hosting without persistent WebSocket server daemons.
- Added `leave_room` API action and `beforeunload` / `sendBeacon` handlers to clean up player seats when someone leaves or closes the tab.

### Next milestone needs to know
- Rooms are stored in the `rooms` table with status `'waiting'`.
- Players are stored in the `players` table with `seat_index` (0 to 3) and `hand_cards` (JSON/text field ready for dealing in Milestone 2).

### Deviations from PRD
- Added automatic player cleanup on exit (`leave_room`) to ensure accurate player counts when friends leave the lobby.
