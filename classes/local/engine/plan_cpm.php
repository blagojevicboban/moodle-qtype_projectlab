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
 * The critical path, resource load and shortening costs, the PHP copy of filter_projectlab/engine/plan/cpm.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * Calculations over the activities of a valid schedule; days are whole working days counted from 0.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class plan_cpm {
    /**
     * The duration of an activity: the one given, else the expected duration of its three estimates.
     *
     * @param \stdClass $activity
     * @return int
     */
    public static function duration_of(\stdClass $activity): int {
        return $activity->duration ??
            fixed::div_round($activity->optimistic + 4 * $activity->likely + $activity->pessimistic, 6);
    }

    /**
     * Every activity after all of its predecessors; of those that are ready, the earliest in the list first.
     *
     * @param \stdClass[] $activities
     * @return \stdClass[]
     */
    private static function order(array $activities): array {
        $done = [];
        $list = [];
        while (count($list) < count($activities)) {
            $next = null;
            foreach ($activities as $activity) {
                if (isset($done[$activity->id])) {
                    continue;
                }
                foreach ($activity->after ?? [] as $link) {
                    if (!isset($done[$link->id])) {
                        continue 2;
                    }
                }
                $next = $activity;
                break;
            }
            if (!$next) {
                throw new \RangeException('cycle');
            }
            $done[$next->id] = true;
            $list[] = $next;
        }
        return $list;
    }

    /**
     * Forward and backward pass.
     *
     * @param \stdClass[] $activities
     * @return array duration, rows by id (duration, es, ef, ls, lf, float, free, critical) and the critical ids
     */
    public static function schedule(array $activities): array {
        $sorted = self::order($activities);
        $rows = [];
        $duration = 0;
        $successors = [];
        foreach ($sorted as $activity) {
            $d = self::duration_of($activity);
            $es = $activity->delay ?? 0;
            foreach ($activity->after ?? [] as $link) {
                $before = $rows[$link->id];
                $type = $link->type ?? 'FS';
                $bound = ($type[0] === 'F' ? $before['ef'] : $before['es']) + ($link->lag ?? 0);
                $es = max($es, $type[1] === 'F' ? $bound - $d : $bound);
                $successors[$link->id][] = ['id' => $activity->id, 'type' => $type, 'lag' => $link->lag ?? 0];
            }
            $rows[$activity->id] = ['duration' => $d, 'es' => $es, 'ef' => $es + $d];
            $duration = max($duration, $es + $d);
        }
        foreach (array_reverse($sorted) as $activity) {
            $row = $rows[$activity->id];
            $lf = $duration;
            $free = null;
            foreach ($successors[$activity->id] ?? [] as $link) {
                $next = $rows[$link['id']];
                [$from, $to] = [$link['type'][0], $link['type'][1]];
                $bound = ($to === 'S' ? $next['ls'] : $next['lf']) - $link['lag'];
                $lf = min($lf, $from === 'F' ? $bound : $bound + $row['duration']);
                $slack = ($to === 'S' ? $next['es'] : $next['ef']) - $link['lag'] - ($from === 'F' ? $row['ef'] : $row['es']);
                $free = $free === null ? $slack : min($free, $slack);
            }
            $row['lf'] = $lf;
            $row['ls'] = $lf - $row['duration'];
            $row['float'] = $row['ls'] - $row['es'];
            $row['free'] = min($free ?? $duration - $row['ef'], $row['float']);
            $row['critical'] = $row['float'] <= 0;
            $rows[$activity->id] = $row;
        }
        $critical = [];
        foreach ($activities as $activity) {
            if ($rows[$activity->id]['critical']) {
                $critical[] = $activity->id;
            }
        }
        return ['duration' => $duration, 'rows' => $rows, 'critical' => $critical];
    }

    /**
     * How many activities use each resource on each day.
     *
     * @param \stdClass $model a schedule
     * @param array|null $result of schedule(), computed when not given
     * @return array[] name, capacity, days and over (the days above the capacity)
     */
    public static function load(\stdClass $model, ?array $result = null): array {
        $result = $result ?? self::schedule($model->activities);
        $resources = [];
        $resource = function (string $name, int $capacity = 1) use (&$resources, $result): void {
            if (!isset($resources[$name])) {
                $resources[$name] = ['name' => $name, 'capacity' => $capacity,
                    'days' => array_fill(0, $result['duration'], 0)];
            }
        };
        foreach ($model->resources ?? [] as $r) {
            $resource($r->name, $r->capacity ?? 1);
        }
        foreach ($model->activities as $activity) {
            foreach ($activity->who ?? [] as $name) {
                $resource($name);
                $row = $result['rows'][$activity->id];
                for ($day = $row['es']; $day < $row['ef']; $day++) {
                    $resources[$name]['days'][$day]++;
                }
            }
        }
        return array_map(function (array $r): array {
            $r['over'] = array_keys(array_filter($r['days'], fn($n) => $n > $r['capacity']));
            return $r;
        }, array_values($resources));
    }

    /**
     * What it costs to shorten the activities of a schedule to their durations.
     *
     * @param \stdClass[] $original the activities before shortening
     * @param \stdClass[] $activities the same ids; a missing one costs nothing
     * @return int
     */
    public static function crash_cost(array $original, array $activities): int {
        $now = [];
        foreach ($activities as $activity) {
            $now[$activity->id] = self::duration_of($activity);
        }
        $costs = [];
        foreach ($original as $activity) {
            if (isset($now[$activity->id])) {
                $costs[] = max(0, self::duration_of($activity) - $now[$activity->id]) * ($activity->cost ?? 0);
            }
        }
        return fixed::sum($costs);
    }

    /**
     * Expected duration and standard deviation of three estimates, times 1000.
     *
     * @param \stdClass $activity
     * @return int[] expected and deviation
     */
    public static function pert(\stdClass $activity): array {
        return [
            'expected' => fixed::div_round(($activity->optimistic + 4 * $activity->likely + $activity->pessimistic) * 1000, 6),
            'deviation' => fixed::div_round(($activity->pessimistic - $activity->optimistic) * 1000, 6),
        ];
    }

    /**
     * The standard deviation of the critical activities that have three estimates, times 1000, rounded down.
     *
     * @param \stdClass[] $activities
     * @param string[] $critical ids
     * @return int|null null when no critical activity has estimates
     */
    public static function path_deviation(array $activities, array $critical): ?int {
        $squares = [];
        foreach ($activities as $activity) {
            if (in_array($activity->id, $critical, true) && isset($activity->pessimistic)) {
                $squares[] = ($activity->pessimistic - $activity->optimistic) ** 2;
            }
        }
        if (!$squares) {
            return null;
        }
        $n = fixed::sum($squares) * 1000000;
        $root = (int)floor(sqrt($n));
        while ($root * $root > $n) {
            $root--;
        }
        while (($root + 1) * ($root + 1) <= $n) {
            $root++;
        }
        return fixed::div_floor($root, 6);
    }
}
