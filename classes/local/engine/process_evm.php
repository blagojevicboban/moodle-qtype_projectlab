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
 * Earned value, the PHP copy of filter_projectlab/engine/process/evm.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * The indices and forecasts at the status date of a project, in whole numbers.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_evm {
    /** @var string[] Values that are ratios, times 1000. */
    public const RATIOS = ['cpi', 'spi', 'tcpi'];

    /**
     * The status date is the last period with actual values.
     *
     * @param array $model a valid evm model
     * @return int its index
     */
    public static function status_of(array $model): int {
        return count(array_filter($model['periods'], fn($p) => array_key_exists('ev', $p))) - 1;
    }

    /**
     * The numbers at the status date; a value that cannot be told (a division by zero) is null.
     *
     * @param array $model a valid evm model
     * @return array bac, pv, ev, ac, cv, sv, cpi, spi, eac, etc, vac, tcpi, coststatus, timestatus
     */
    public static function compute(array $model): array {
        $bac = $model['bac'];
        $period = $model['periods'][self::status_of($model)];
        [$pv, $ev, $ac] = [$period['pv'], $period['ev'], $period['ac']];
        $method = $model['method'] ?? 'typical';
        if ($method === 'atypical') {
            $eac = $ac + $bac - $ev;
        } else if ($method === 'combined') {
            $eac = $ev > 0 && $ac > 0 && $pv > 0
                ? $ac + fixed::mul_div_round(fixed::mul_div_round($bac - $ev, $ac, $ev), $pv, $ev) : null;
        } else {
            $eac = $ev > 0 ? fixed::mul_div_round($bac, $ac, $ev) : null;
        }
        $cv = $ev - $ac;
        $sv = $ev - $pv;
        $sign = fn($value, $less, $more) => $value < 0 ? $less : ($value > 0 ? $more : 'on');
        return [
            'bac' => $bac, 'pv' => $pv, 'ev' => $ev, 'ac' => $ac, 'cv' => $cv, 'sv' => $sv,
            'cpi' => $ac > 0 ? fixed::ratio($ev, $ac) : null,
            'spi' => $pv > 0 ? fixed::ratio($ev, $pv) : null,
            'eac' => $eac,
            'etc' => $eac === null ? null : $eac - $ac,
            'vac' => $eac === null ? null : $bac - $eac,
            'tcpi' => $bac !== $ac ? fixed::ratio($bac - $ev, $bac - $ac) : null,
            'coststatus' => $sign($cv, 'over', 'under'),
            'timestatus' => $sign($sv, 'behind', 'ahead'),
        ];
    }
}
