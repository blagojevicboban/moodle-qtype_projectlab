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
 * Procurement, the PHP copy of filter_projectlab/engine/process/procure.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * The cost of making or buying, and the weighted score of vendors.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_procure {
    /**
     * The cost of both ways at the quantity, the cheaper one and the quantity from which the one with the higher fixed
     * cost is the cheaper.
     *
     * @param array $model a valid makebuy model
     * @return array make, buy, best (make, buy or equal) and breakeven (null when the lines do not meet)
     */
    public static function make_buy(array $model): array {
        $make = $model['make']['fixed'] + $model['make']['unit'] * $model['quantity'];
        $buy = $model['buy']['fixed'] + $model['buy']['unit'] * $model['quantity'];
        $num = $model['make']['fixed'] - $model['buy']['fixed'];
        $den = $model['buy']['unit'] - $model['make']['unit'];
        if ($den < 0) {
            $num = -$num;
            $den = -$den;
        }
        return ['make' => $make, 'buy' => $buy, 'best' => $make < $buy ? 'make' : ($buy < $make ? 'buy' : 'equal'),
            'breakeven' => $den === 0 || $num < 0 ? null : fixed::div_ceil($num, $den)];
    }

    /**
     * The weighted score of each vendor: the sum of weight times rating.
     *
     * @param array $model a valid vendors model
     * @return array totals, best (the place, from 1, of the first vendor with the most points) and tied (all that have
     *      that many)
     */
    public static function rate(array $model): array {
        $totals = [];
        foreach ($model['vendors'] as $vendor) {
            $points = [];
            foreach ($model['criteria'] as $i => $criterion) {
                $points[] = $criterion['weight'] * $vendor['scores'][$i];
            }
            $totals[] = fixed::sum($points);
        }
        $most = max($totals);
        $tied = [];
        foreach ($totals as $i => $total) {
            if ($total === $most) {
                $tied[] = $i + 1;
            }
        }
        return ['totals' => $totals, 'best' => $tied[0], 'tied' => $tied];
    }
}
