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
 * Risks and the Monte Carlo simulation of a schedule, the PHP copy of filter_projectlab/engine/process/risk.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * The score, level and expected value of risks, and runs of a schedule with three-point estimates.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_risk {
    /**
     * The level of a score: low up to 4, medium up to 12, high above.
     *
     * @param int $score probability times impact
     * @return string
     */
    public static function level_of(int $score): string {
        return $score <= 4 ? 'low' : ($score <= 12 ? 'medium' : 'high');
    }

    /**
     * The numbers of a risk register.
     *
     * @param array $model a valid risk model
     * @return array rows (score, level, emv), total (null without any value) and top (the place, from 1, of the highest
     *      score, a tie going to the greater value and then to the earlier risk)
     */
    public static function assess(array $model): array {
        $rows = [];
        foreach ($model['risks'] as $r) {
            $score = $r['p'] * $r['i'];
            $rows[] = ['score' => $score, 'level' => self::level_of($score),
                'emv' => array_key_exists('prob', $r) ? fixed::mul_div_round($r['cost'], $r['prob'], 100) : null];
        }
        $known = array_values(array_filter(array_column($rows, 'emv'), fn($v) => $v !== null));
        $worth = fn(array $row) => $row['emv'] ?? PHP_INT_MIN;
        $top = 0;
        foreach ($rows as $i => $row) {
            if (
                $row['score'] > $rows[$top]['score']
                || ($row['score'] === $rows[$top]['score'] && $worth($row) > $worth($rows[$top]))
            ) {
                $top = $i;
            }
        }
        return ['rows' => $rows, 'total' => $known ? fixed::sum($known) : null, 'top' => $top + 1];
    }

    /**
     * A duration from a to b with the most likely c: the weights go up from a to c and down from c to b.
     *
     * @param prng $rng
     * @param int $a
     * @param int $c
     * @param int $b
     * @return int
     */
    private static function sample(prng $rng, int $a, int $c, int $b): int {
        if ($a === $b) {
            return $a;
        }
        $weight = fn(int $v) => $v <= $c ? ($v - $a + 1) * ($b - $c + 1) : ($b - $v + 1) * ($c - $a + 1);
        $weights = [];
        for ($v = $a; $v <= $b; $v++) {
            $weights[] = $weight($v);
        }
        $left = $rng->int(0, array_sum($weights) - 1);
        for ($v = $a; $v < $b; $v++) {
            $left -= $weights[$v - $a];
            if ($left < 0) {
                return $v;
            }
        }
        return $b;
    }

    /**
     * Run the schedule many times, each activity with three estimates getting a duration of its own.
     *
     * @param array $model a valid montecarlo model (1000 runs and seed 1 unless given)
     * @return array runs, base, p50, p80, p90, chance (null without a deadline) and the histogram
     */
    public static function simulate(array $model): array {
        $runs = $model['runs'] ?? 1000;
        $rng = new prng($model['seed'] ?? 1);
        $activities = json_decode(json_encode($model['activities']), false);
        $durations = [];
        for ($run = 0; $run < $runs; $run++) {
            $drawn = [];
            foreach ($activities as $a) {
                $copy = clone $a;
                if (isset($a->optimistic)) {
                    $copy->duration = self::sample($rng, $a->optimistic, $a->likely, $a->pessimistic);
                }
                $drawn[] = $copy;
            }
            $durations[] = plan_cpm::schedule($drawn)['duration'];
        }
        sort($durations);
        $counts = array_count_values($durations);
        ksort($counts);
        $at = fn(int $percent) => $durations[fixed::div_ceil($percent * $runs, 100) - 1];
        $chance = null;
        if (isset($model['deadline'])) {
            $within = count(array_filter($durations, fn($d) => $d <= $model['deadline']));
            $chance = fixed::div_round(100 * $within, $runs);
        }
        $histogram = [];
        foreach ($counts as $duration => $count) {
            $histogram[] = ['duration' => $duration, 'count' => $count];
        }
        return ['runs' => $runs, 'base' => plan_cpm::schedule($activities)['duration'], 'p50' => $at(50),
            'p80' => $at(80), 'p90' => $at(90), 'chance' => $chance, 'histogram' => $histogram];
    }
}
