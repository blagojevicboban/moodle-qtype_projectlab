<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Seeded random numbers, the PHP copy of filter_projectlab/engine/prng.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * Xorshift32: the same sequence for the same seed as in the browser.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class prng {
    /** @var int The state used for seed 0, which xorshift cannot leave. */
    private const ZERO_SEED = 0x9E3779B9;

    /** @var int How many values next() can give. */
    private const SPAN = 4294967295;

    /** @var int The state, 32 bits. */
    private $state;

    /**
     * A generator for a seed.
     *
     * @param int $seed its low 32 bits are used
     */
    public function __construct(int $seed) {
        $this->state = ($seed & 0xFFFFFFFF) ?: self::ZERO_SEED;
    }

    /**
     * The next value, 1 .. 2^32 - 1.
     *
     * @return int
     */
    public function next(): int {
        $state = ($this->state ^ ($this->state << 13)) & 0xFFFFFFFF;
        $state ^= $state >> 17;
        $this->state = ($state ^ ($state << 5)) & 0xFFFFFFFF;
        return $this->state;
    }

    /**
     * An integer from min to max, each with the same probability.
     *
     * @param int $min
     * @param int $max
     * @return int
     * @throws \RangeException
     */
    public function int(int $min, int $max): int {
        $range = $max - $min + 1;
        if ($range < 1 || $range > self::SPAN) {
            throw new \RangeException('bad_range');
        }
        $limit = self::SPAN - (self::SPAN % $range);
        do {
            $value = $this->next() - 1;
        } while ($value >= $limit);
        return $min + ($value % $range);
    }

    /**
     * A shuffled copy of a list (Fisher-Yates, from the end).
     *
     * @param array $items a list
     * @return array
     */
    public function shuffle(array $items): array {
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = $this->int(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }
        return $items;
    }
}
