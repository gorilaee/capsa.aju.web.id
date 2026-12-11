# Milestone 2 Log — Capsa Banting Game Engine & Card Logic

## What's new in the app

- **52-Card Deck & Shuffler**: Automated generation and random shuffling of a standard 52-card deck.
- **Fair Card Dealing**: Distribution of 13 cards to each player (up to 4 players per room) sorted by rank and suit weight.
- **Starting Player Rule**: Automatic detection of the player holding the 3 of Diamonds (`3D`) to start the first round.
- **Card Combination Validator**: Complete rules engine validating Single, Pair, Three of a Kind, Straight, Flush, Full House, Four of a Kind, and Straight Flush.
- **Game Start Flow**: Host can trigger "Mulai Permainan" when 2-4 players are in the lobby, distributing hands and transitioning the room state to playing.

---

## Implementation Details

### What was built
- **`game_engine.php`**: Core rules engine containing deck generator, card parser (`parseCard`), card comparison (`compareCards`), combination evaluator (`evaluateCombo`), play validator (`isValidPlay`), and starting player finder (`findPlayerHolding3D`).
- **`api.php` (`start_game`)**: Backend action that shuffles cards, deals 13 cards per player, saves sorted hands to `players.hand_cards`, determines the starting player holding `3D`, updates room status to `'playing'`, and initializes `game_state`.
- **`room.php`**: Updated "Mulai Permainan" button to trigger `start_game` and transition players into the game interface.

### Decisions made
- Cards are represented as short strings (e.g., `'3D'`, `'AH'`, `'10S'`) where the last character is suit (`S, C, D, H`) and preceding characters are rank (`3-10, J, Q, K, A, 2`).
- Ranks are weighted from 3 (lowest) to 2 (highest), and suits are weighted Spades > Clubs > Diamonds > Hearts.

### Next milestone needs to know
- Each player's 13 cards are stored as a JSON array in `players.hand_cards`.
- The current turn player ID is stored in `game_state.current_turn_player_id`.
- Room status is `'playing'` and players are ready for Milestone 3 (In-Game UI, Polling Sync, Scoring & Leaderboard).

### Deviations from PRD
- None.
