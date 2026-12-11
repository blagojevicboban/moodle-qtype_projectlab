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
 * Project governance, the PHP copy of filter_projectlab/engine/process/govern.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * The power and interest grid of stakeholders and the effect of change requests.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_govern {
    /** @var string[] The part of the grid a stakeholder is in. */
    public const QUADRANTS = ['closely', 'satisfied', 'informed', 'monitor'];

    /** @var string[] Who decides about a change request. */
    public const ROUTES = ['manager', 'board'];

    /** @var int The percent of the baseline that the project manager may approve alone, unless given. */
    public const TOLERANCE = 5;

    /** @var int A value above this on the scale of 1 to 10 is high, unless the exercise gives another limit. */
    public const SPLIT = 5;

    /**
     * The part of the grid by power and interest.
     *
     * @param int $power
     * @param int $interest
     * @param int $split
     * @return string one of QUADRANTS
     */
    public static function quadrant_of(int $power, int $interest, int $split = self::SPLIT): string {
        if ($power > $split) {
            return $interest > $split ? 'closely' : 'satisfied';
        }
        return $interest > $split ? 'informed' : 'monitor';
    }

    /**
     * The grid of stakeholders.
     *
     * @param array $model a valid stakeholders model
     * @return array rows (quadrant, product), closely (how many are to be managed closely) and top (the place, from 1,
     *      of the greatest power times interest, a tie going to the greater power and then to the earlier one)
     */
    public static function grid(array $model): array {
        $split = $model['split'] ?? self::SPLIT;
        $rows = [];
        foreach ($model['people'] as $person) {
            $rows[] = ['quadrant' => self::quadrant_of($person['power'], $person['interest'], $split),
                'product' => $person['power'] * $person['interest']];
        }
        $top = 0;
        foreach ($rows as $i => $row) {
            $better = $row['product'] > $rows[$top]['product'] || ($row['product'] === $rows[$top]['product']
                && $model['people'][$i]['power'] > $model['people'][$top]['power']);
            if ($better) {
                $top = $i;
            }
        }
        return ['rows' => $rows, 'closely' => count(array_filter($rows, fn($r) => $r['quadrant'] === 'closely')),
            'top' => $top + 1];
    }

    /**
     * The effect of the change requests on the baseline and who decides about each.
     *
     * @param array $model a valid change model
     * @return array newdays, newcost, dayspct, costpct (null for a baseline of no cost), route and boards; a request is
     *      the manager's when neither its days nor its cost is above the tolerance, in percent of the baseline
     */
    public static function impact(array $model): array {
        $tolerance = $model['tolerance'] ?? self::TOLERANCE;
        $base = $model['base'];
        $days = fixed::sum(array_column($model['requests'], 'days'));
        $cost = fixed::sum(array_column($model['requests'], 'cost'));
        $route = [];
        foreach ($model['requests'] as $request) {
            $route[] = abs($request['days']) * 100 <= $tolerance * $base['days']
                && abs($request['cost']) * 100 <= $tolerance * $base['cost'] ? 'manager' : 'board';
        }
        return ['newdays' => $base['days'] + $days, 'newcost' => $base['cost'] + $cost,
            'dayspct' => fixed::div_round(100 * $days, $base['days']),
            'costpct' => $base['cost'] > 0 ? fixed::div_round(100 * $cost, $base['cost']) : null, 'route' => $route,
            'boards' => count(array_filter($route, fn($r) => $r === 'board'))];
    }
}
