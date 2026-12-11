<?php
/**
 * Capsa Banting Game Engine
 * Handles deck generation, dealing, card ranking, combination validation, and turn logic.
 */

class CapsaGameEngine {
    // Rank weights (3 is lowest, 2 is highest)
    public static $ranks = [
        '3' => 3, '4' => 4, '5' => 5, '6' => 6, '7' => 7, '8' => 8,
        '9' => 9, '10' => 10, 'J' => 11, 'Q' => 12, 'K' => 13, 'A' => 14, '2' => 15
    ];

    // Suit weights (Diamonds < Clubs < Hearts < Spades)
    public static $suits = [
        'D' => 1, 'C' => 2, 'H' => 3, 'S' => 4
    ];

    /**
     * Generate standard 52-card deck
     */
    public static function generateDeck() {
        $deck = [];
        foreach (array_keys(self::$ranks) as $rank) {
            foreach (array_keys(self::$suits) as $suit) {
                $deck[] = $rank . $suit;
            }
        }
        shuffle($deck);
        return $deck;
    }

    /**
     * Parse card string into rank and suit weights
     */
    public static function parseCard($card) {
        $suit = substr($card, -1);
        $rank = substr($card, 0, -1);
        return [
            'card' => $card,
            'rank' => $rank,
            'suit' => $suit,
            'rank_val' => self::$ranks[$rank] ?? 0,
            'suit_val' => self::$suits[$suit] ?? 0
        ];
    }

    /**
     * Compare two individual cards
     */
    public static function compareCards($c1, $c2) {
        $p1 = self::parseCard($c1);
        $p2 = self::parseCard($c2);

        if ($p1['rank_val'] !== $p2['rank_val']) {
            return $p1['rank_val'] <=> $p2['rank_val'];
        }
        return $p1['suit_val'] <=> $p2['suit_val'];
    }

    /**
     * Determine combination type and its highest card value
     * Returns ['type' => ..., 'value' => ...] or false if invalid
     */
    public static function evaluateCombo($cards) {
        $n = count($cards);
        if ($n === 0) return false;

        // Sort cards by rank then suit
        usort($cards, function($a, $b) {
            return self::compareCards($a, $b);
        });

        $parsed = array_map([self::class, 'parseCard'], $cards);

        // 1. Single card
        if ($n === 1) {
            return ['type' => 'single', 'weight' => $parsed[0]['rank_val'] * 10 + $parsed[0]['suit_val']];
        }

        // 2. Pair
        if ($n === 2) {
            if ($parsed[0]['rank_val'] === $parsed[1]['rank_val']) {
                return ['type' => 'pair', 'weight' => $parsed[1]['rank_val'] * 10 + $parsed[1]['suit_val']];
            }
            return false;
        }

        // 3. Three of a Kind
        if ($n === 3) {
            if ($parsed[0]['rank_val'] === $parsed[1]['rank_val'] && $parsed[1]['rank_val'] === $parsed[2]['rank_val']) {
                return ['type' => 'three', 'weight' => $parsed[2]['rank_val'] * 10 + $parsed[2]['suit_val']];
            }
            return false;
        }

        // 4. Five-card combinations (Straight, Flush, Full House, Four of a Kind, Straight Flush)
        if ($n === 5) {
            $isFlush = ($parsed[0]['suit'] === $parsed[1]['suit'] &&
                        $parsed[1]['suit'] === $parsed[2]['suit'] &&
                        $parsed[2]['suit'] === $parsed[3]['suit'] &&
                        $parsed[3]['suit'] === $parsed[4]['suit']);

            // Check straight (consecutive ranks)
            // Note: special case for A-2-3-4-5 or similar if needed, standard is consecutive rank_vals
            $isStraight = true;
            for ($i = 0; $i < 4; $i++) {
                if ($parsed[$i + 1]['rank_val'] !== $parsed[$i]['rank_val'] + 1) {
                    $isStraight = false;
                    break;
                }
            }

            // Straight Flush
            if ($isStraight && $isFlush) {
                return ['type' => 'straight_flush', 'weight' => 5000 + $parsed[4]['rank_val'] * 10 + $parsed[4]['suit_val']];
            }

            // Four of a Kind (4 same rank + 1 kicker)
            $rankCounts = [];
            foreach ($parsed as $p) {
                $rankCounts[$p['rank_val']] = ($rankCounts[$p['rank_val']] ?? 0) + 1;
            }
            if (in_array(4, $rankCounts)) {
                $quadRank = array_search(4, $rankCounts);
                return ['type' => 'four_of_a_kind', 'weight' => 4000 + $quadRank];
            }

            // Full House (3 same rank + 2 same rank)
            if (in_array(3, $rankCounts) && in_array(2, $rankCounts)) {
                $tripleRank = array_search(3, $rankCounts);
                return ['type' => 'full_house', 'weight' => 3000 + $tripleRank];
            }

            // Flush
            if ($isFlush) {
                return ['type' => 'flush', 'weight' => 2000 + $parsed[4]['rank_val'] * 10 + $parsed[4]['suit_val']];
            }

            // Straight
            if ($isStraight) {
                return ['type' => 'straight', 'weight' => 1000 + $parsed[4]['rank_val'] * 10 + $parsed[4]['suit_val']];
            }

            return false;
        }

        return false;
    }

    /**
     * Validate if new play beats current table play
     */
    public static function isValidPlay($newCards, $tableCombo) {
        $newCombo = self::evaluateCombo($newCards);
        if (!$newCombo) return false;

        // If table is empty (new trick), any valid combo is allowed
        if (!$tableCombo) {
            return $newCombo;
        }

        // Must be exact same number of cards
        if (count($newCards) !== count($tableCombo['cards'])) {
            return false;
        }

        // For 5-card combinations, allow hierarchical beating (Straight < Flush < Full House < Four of a Kind < Straight Flush)
        if (count($newCards) === 5) {
            $rankOrder = [
                'straight' => 1,
                'flush' => 2,
                'full_house' => 3,
                'four_of_a_kind' => 4,
                'straight_flush' => 5
            ];

            $tType = $tableCombo['type'] ?? '';
            $nType = $newCombo['type'] ?? '';

            $tRank = $rankOrder[$tType] ?? 0;
            $nRank = $rankOrder[$nType] ?? 0;

            if ($nRank > $tRank) {
                return $newCombo;
            }
            if ($nRank === $tRank && $newCombo['weight'] > $tableCombo['weight']) {
                return $newCombo;
            }
            return false;
        }

        // For 1, 2, or 3 cards, type must match and weight must be higher
        if ($newCombo['type'] !== $tableCombo['type']) {
            return false;
        }

        // Compare weights
        if ($newCombo['weight'] > $tableCombo['weight']) {
            return $newCombo;
        }

        return false;
    }

    /**
     * Find which player holds 3 of Diamonds ('3D') to start the game
     */
    public static function findPlayerHolding3D($playersCards) {
        foreach ($playersCards as $playerId => $cards) {
            if (in_array('3D', $cards)) {
                return $playerId;
            }
        }
        return array_key_first($playersCards);
    }
}
?>
