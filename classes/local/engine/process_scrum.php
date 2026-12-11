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
 * The Scrum simulation, the PHP copy of filter_projectlab/engine/process/scrum.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * Whole numbers only, and the same result for the same seed as in the browser.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_scrum {
    /**
     * Is something of this type scripted for this subject on this day?
     *
     * @param array $events
     * @param string $type
     * @param string $subject
     * @param int $sprint
     * @param int $day
     * @return bool
     */
    private static function active(array $events, string $type, string $subject, int $sprint, int $day): bool {
        $field = $type === 'absence' ? 'member' : 'item';
        foreach ($events as $e) {
            if (
                $e['type'] === $type && $e['sprint'] === $sprint && $e[$field] === $subject
                && $day >= $e['day'] && $day < $e['day'] + ($e['days'] ?? 1)
            ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Run the sprints that have a plan.
     *
     * @param array $model a valid scrum model as arrays
     * @param array|null $plans ids of the items of each sprint; the plans of the model by default
     * @return array ['sprints' => committed, done, points, value, burndown, output; 'remaining' => points left by id]
     */
    public static function simulate(array $model, ?array $plans = null): array {
        $plans = $plans ?? $model['plans'] ?? [];
        $items = array_column($model['items'], null, 'id');
        $events = $model['events'] ?? [];
        $remaining = array_column($model['items'], 'points', 'id');
        $rng = new prng($model['seed'] ?? 1);
        $spread = $model['spread'] ?? 0;
        $total = fn(array $ids) => array_sum(array_map(fn($id) => $items[$id]['points'], $ids));
        $sprints = [];
        foreach (array_values($plans) as $index => $plan) {
            $sprint = $index + 1;
            $work = array_values(array_filter($plan, fn($id) => $remaining[$id] > 0));
            $committed = $total($work);
            $left = function () use (&$work, &$remaining) {
                return array_sum(array_map(fn($id) => $remaining[$id], $work));
            };
            $burndown = [$left()];
            $output = [];
            $done = [];
            for ($day = 1; $day <= $model['sprintDays']; $day++) {
                foreach ($events as $e) {
                    if ($e['type'] === 'add' && $e['sprint'] === $sprint && $e['day'] === $day) {
                        if (!in_array($e['item'], $work, true) && $remaining[$e['item']] > 0) {
                            $work[] = $e['item'];
                        }
                    }
                }
                $capacity = 0;
                foreach ($model['members'] as $member) {
                    if (!self::active($events, 'absence', $member['name'], $sprint, $day)) {
                        $capacity += $member['perDay'];
                    }
                }
                if ($spread) {
                    $capacity = max(0, $capacity + $rng->int(-$spread, $spread));
                }
                $output[] = $capacity;
                foreach ($work as $id) {
                    if ($capacity > 0 && $remaining[$id] > 0 && !self::active($events, 'block', (string)$id, $sprint, $day)) {
                        $used = min($capacity, $remaining[$id]);
                        $capacity -= $used;
                        $remaining[$id] -= $used;
                        if ($remaining[$id] === 0) {
                            $done[] = $id;
                        }
                    }
                }
                $burndown[] = $left();
            }
            $value = array_sum(array_map(fn($id) => $items[$id]['value'] ?? 0, $done));
            $sprints[] = ['committed' => $committed, 'done' => array_map('strval', $done), 'points' => $total($done),
                'value' => $value, 'burndown' => $burndown, 'output' => $output];
        }
        return ['sprints' => $sprints, 'remaining' => $remaining];
    }
}
