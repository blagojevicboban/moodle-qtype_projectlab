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
 * Integer and fixed-point helpers, the PHP copy of filter_projectlab/engine/fixed.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * All values are integers within the safe range of JavaScript; a half rounds up. See SEMANTICS.md of filter_projectlab.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fixed {
    /** @var int Fixed-point scale of ratios and percentages. */
    public const SCALE = 1000;

    /** @var int The largest integer both sides work with (2^53 - 1). */
    public const MAX_SAFE = 9007199254740991;

    /**
     * Check that a value is a safe integer. An overflowed PHP sum or product is a float and is refused here.
     *
     * @param mixed $value
     * @return int
     * @throws \RangeException
     */
    public static function check_int($value): int {
        if (!is_int($value) || $value > self::MAX_SAFE || $value < -self::MAX_SAFE) {
            throw new \RangeException('not_safe_integer');
        }
        return $value;
    }

    /**
     * Quotient rounded down, the remainder and the positive divisor.
     *
     * @param int $num
     * @param int $den not zero
     * @return int[] quotient, rest, divisor
     * @throws \RangeException
     */
    private static function split($num, $den): array {
        self::check_int($num);
        self::check_int($den);
        if ($den === 0) {
            throw new \RangeException('division_by_zero');
        }
        $top = $den < 0 ? -$num : $num;
        $divisor = abs($den);
        $rest = $top % $divisor;
        $quotient = intdiv($top - $rest, $divisor);
        if ($rest < 0) {
            $rest += $divisor;
            $quotient--;
        }
        return [$quotient, $rest, $divisor];
    }

    /**
     * Division rounded down.
     *
     * @param int $num
     * @param int $den
     * @return int
     */
    public static function div_floor($num, $den): int {
        return self::split($num, $den)[0];
    }

    /**
     * Division rounded up.
     *
     * @param int $num
     * @param int $den
     * @return int
     */
    public static function div_ceil($num, $den): int {
        [$quotient, $rest] = self::split($num, $den);
        return $rest === 0 ? $quotient : $quotient + 1;
    }

    /**
     * Division rounded to the nearest integer, a half goes up.
     *
     * @param int $num
     * @param int $den
     * @return int
     */
    public static function div_round($num, $den): int {
        [$quotient, $rest, $divisor] = self::split($num, $den);
        return $rest >= $divisor - $rest ? $quotient + 1 : $quotient;
    }

    /**
     * The product of two integers divided by a third, rounded like div_round.
     *
     * @param int $a
     * @param int $b
     * @param int $den
     * @return int
     */
    public static function mul_div_round($a, $b, $den): int {
        return self::div_round(self::check_int(self::check_int($a) * self::check_int($b)), $den);
    }

    /**
     * A fixed-point ratio (times 1000).
     *
     * @param int $num
     * @param int $den
     * @return int
     */
    public static function ratio($num, $den): int {
        return self::mul_div_round($num, self::SCALE, $den);
    }

    /**
     * A value times a fixed-point ratio.
     *
     * @param int $value
     * @param int $fixedratio
     * @return int
     */
    public static function apply_ratio($value, $fixedratio): int {
        return self::mul_div_round($value, $fixedratio, self::SCALE);
    }

    /**
     * The sum of safe integers.
     *
     * @param int[] $values
     * @return int
     */
    public static function sum(array $values): int {
        $total = 0;
        foreach ($values as $value) {
            $total = self::check_int($total + self::check_int($value));
        }
        return $total;
    }

    /**
     * Read a decimal number typed with a point or a comma into an integer with a fixed number of decimals.
     *
     * @param string $text
     * @param int $decimals 0 to 6
     * @return int|null
     */
    public static function parse_fixed(string $text, int $decimals): ?int {
        $pattern = '/^[ \t\r\n]*(-?)([0-9]{1,15})(?:[.,]([0-9]+))?[ \t\r\n]*$/D';
        if (!preg_match($pattern, $text, $match) || strlen($match[3] ?? '') > $decimals) {
            return null;
        }
        // A string of more than 19 digits becomes PHP_INT_MAX, which is also refused.
        $value = (int)($match[2] . str_pad($match[3] ?? '', $decimals, '0'));
        if ($value > self::MAX_SAFE) {
            return null;
        }
        return $match[1] === '-' ? -$value : $value;
    }

    /**
     * Write an integer with a fixed number of decimals.
     *
     * @param int $value
     * @param int $decimals 0 to 6
     * @param string $separator
     * @return string
     */
    public static function format_fixed($value, int $decimals, string $separator = '.'): string {
        self::check_int($value);
        $digits = str_pad((string)abs($value), $decimals + 1, '0', STR_PAD_LEFT);
        $whole = substr($digits, 0, strlen($digits) - $decimals);
        $fraction = substr($digits, strlen($digits) - $decimals);
        return ($value < 0 ? '-' : '') . $whole . ($decimals ? $separator . $fraction : '');
    }
}
