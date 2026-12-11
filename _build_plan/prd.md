# Capsa Banting Web Game

> **About these build-plan files:** Everything in `_build_plan/` (this PRD and the per-milestone folders) is a **temporary documentation and guidance artifact** for the initial build-out of this codebase. These files are not functional — no code, configuration, runtime logic, tests, or deployment process should import, read, reference, or depend on anything in `_build_plan/`. Once the initial milestones are built and shipped, the entire `_build_plan/` folder is expected to be deleted from the codebase. Do not treat it as long-living documentation.

## What we're building

A web-based Capsa Banting card game optimized for cPanel shared hosting (no SSH), featuring a room-based system (max 4 players per room) with shareable join URLs so friends can easily play together in real-time. Built with PHP, MySQL, Tailwind CSS, and Vanilla JavaScript, structured cleanly around 3 milestones.

---

### What the app does

- **Lobby & Room Management**: Create private rooms, generate unique shareable join URLs, enter player nicknames, and wait in a lobby supporting up to 4 players per room.
- **Real-Time Multiplayer Sync**: Smooth game state synchronization via optimized AJAX/polling designed to run seamlessly on standard cPanel shared hosting.
- **Capsa Banting Game Engine**: Full rule enforcement for card ranking (3 to 2) and valid combinations (Single, Pair, Three of a Kind, Straight, Flush, Full House, Four of a Kind, Straight Flush).
- **Interactive UI & Controls**: Card table layout with click-to-select cards, sort hand, play/pass action buttons, turn indicator, round scoring, and end-of-game leaderboard.
- **Responsive Design**: Clean card table layout optimized for both mobile phones and desktop browsers.

---

### Already provided by the Fresh Project

- Clean project structure for PHP deployment
- MySQL database configuration template
- Responsive mobile & desktop design foundation

---

### Out of scope

- **User Accounts / Passwords** — Players join simply by entering a session nickname without account registration or login.
- **Global Public Matchmaking** — Rooms are strictly private and accessible only via direct shareable join URL among friends.
- **Native Mobile App** — Played entirely in mobile/desktop web browsers as a responsive web app.
- **Virtual Currency & Gambling** — Casual gameplay only, with no real money bets, coin economies, or payment gateways.
- **Voice / Video Chat** — No in-game voice or video calling; players use external apps like Discord or WhatsApp.

---

### Data model

#### Room (Ruang Permainan)
- `id / slug` — Unique identifier used in the shareable join URL.
- `host_name` — Nickname of the room creator.
- `status` — Current state: waiting, playing, or finished.

Related to: Players, Game State.

#### Player (Pemain)
- `id` — Unique player identifier.
- `room_id` — Associated room reference.
- `name` — Player display nickname.
- `seat_index` — Seat position (0 to 3, max 4 players).
- `hand_cards` — JSON list of cards currently held by the player.
- `score` — Accumulated round and game scores.

Related to: Room.

---

## Milestone 1 — Database Setup, Lobby & Room Management

Establishes the database schema and room creation/joining flow so friends can gather in a private lobby via shareable URL.

### What gets built
- MySQL database connection setup for cPanel
- Home page with "Create Room" and nickname entry
- Unique shareable join URL generation
- Waiting lobby screen supporting up to 4 players

### What milestone 1 explicitly does NOT include
- Card dealing and game logic rules
- In-game table controls and scoring

### Done when
Users can create a room, copy the join URL, join from another tab with a nickname, and see all 4 players gathered in the lobby.

---

## Milestone 2 — Capsa Banting Game Engine & Card Logic

Implements the complete card shuffler, dealer, hand ranking rules, and combo validation for Capsa Banting.

### What gets built
- 52-card deck generator and random shuffler
- Automatic dealing of 13 cards to 4 players
- Card combination validator (Single, Pair, Three of a Kind, Straight, Flush, Full House, Four of a Kind, Straight Flush)
- Turn rotation and pass handling logic

### What milestone 2 explicitly does NOT include
- Full graphical card table user interface
- Live polling synchronization and leaderboard UI

### Done when
Game engine unit tests or backend endpoints correctly distribute 13 cards and validate winning card combinations according to Capsa rules.

---

## Milestone 3 — In-Game UI, Polling Sync, Scoring & Leaderboard

Delivers the interactive card table user interface, real-time polling synchronization, round scoring, and game-end leaderboard.

### What gets built
- Interactive card table UI with hand sorting and click-to-play
- AJAX polling mechanism for seamless turn and play updates
- Round win detection and automatic score calculation
- End-of-game cumulative leaderboard display

### What milestone 3 explicitly does NOT include
- Advanced animations or voice chat integrations

### Done when
4 players can open the room, play cards in turn with live polling updates, finish a round, and view the final leaderboard.
