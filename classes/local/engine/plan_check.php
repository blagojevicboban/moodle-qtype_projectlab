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
 * Marking of the plan exercises, the PHP copy of filter_projectlab/engine/plan/check.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * Marks of wbs, cpm and gantt_target; every fraction is an integer times 1000.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class plan_check {
    /** @var string[] Columns of a network that a cpm exercise can ask for, besides the duration of the project. */
    public const COLUMNS = ['es', 'ef', 'ls', 'lf', 'float', 'critical'];

    /**
     * Accepted canonical names by canonical name, from the reference and the question.
     *
     * @param \stdClass $reference
     * @param array $accept name => names
     * @return array
     */
    private static function synonyms(\stdClass $reference, array $accept): array {
        $map = [];
        foreach ([(array)($reference->meta->accept ?? []), $accept] as $list) {
            foreach ($list as $name => $others) {
                $key = uml_canon::canon_name((string)$name);
                $map[$key] = array_merge($map[$key] ?? [], array_map([uml_canon::class, 'canon_name'], $others));
            }
        }
        return $map;
    }

    /**
     * The first item without a parent.
     *
     * @param \stdClass[] $items
     * @return \stdClass|null
     */
    private static function root(array $items): ?\stdClass {
        foreach ($items as $item) {
            if (!isset($item->parent)) {
                return $item;
            }
        }
        return null;
    }

    /**
     * Pair the items of a reference with those of an answer: roots, then same names, then synonyms.
     *
     * @param \stdClass $reference
     * @param \stdClass $answer
     * @param array $accept
     * @return array [pairs by reference id, taken answer ids as keys]
     */
    private static function pair(\stdClass $reference, \stdClass $answer, array $accept): array {
        $names = self::synonyms($reference, $accept);
        $pairs = [];
        $taken = [];
        $root = self::root($reference->items);
        $other = self::root($answer->items);
        if ($root && $other) {
            $pairs[$root->id] = $other;
            $taken[$other->id] = true;
        }
        $canon = [uml_canon::class, 'canon_name'];
        $passes = [
            fn($item, $other) => $canon($other->name) === $canon($item->name),
            fn($item, $other) => in_array($canon($other->name), $names[$canon($item->name)] ?? [], true),
        ];
        foreach ($passes as $fits) {
            foreach ($reference->items as $item) {
                if (isset($pairs[$item->id])) {
                    continue;
                }
                foreach ($answer->items as $other) {
                    if (!isset($taken[$other->id]) && $fits($item, $other)) {
                        $pairs[$item->id] = $other;
                        $taken[$other->id] = true;
                        break;
                    }
                }
            }
        }
        return [$pairs, $taken];
    }

    /**
     * The items below an item.
     *
     * @param \stdClass[] $items
     * @param string $id
     * @return \stdClass[]
     */
    private static function children(array $items, string $id): array {
        return array_values(array_filter($items, fn($i) => ($i->parent ?? null) === $id));
    }

    /**
     * What an answer earns and what its extra and wrong items cost.
     *
     * @param \stdClass $reference
     * @param \stdClass $answer
     * @param array $options weight, penalty, accept
     * @return array
     */
    private static function measure(\stdClass $reference, \stdClass $answer, array $options): array {
        $weight = $options['weight'] ?? 2;
        $penalty = $options['penalty'] ?? 500;
        [$pairs, $taken] = self::pair($reference, $answer, $options['accept'] ?? []);
        $costs = ['parent' => 500, 'level' => 250, 'effort' => 250];
        $items = [];
        foreach ($reference->items as $item) {
            if (!isset($item->parent)) {
                continue;
            }
            $other = $pairs[$item->id] ?? null;
            if (!$other) {
                $items[] = ['label' => $item->name, 'present' => false, 'wrong' => [], 'score' => 0];
                continue;
            }
            $wrong = [];
            $parent = $pairs[$item->parent] ?? null;
            if (!$parent || ($other->parent ?? null) !== $parent->id) {
                $wrong[] = 'parent';
            }
            $leaf = !self::children($reference->items, $item->id);
            if ($leaf && self::children($answer->items, $other->id)) {
                $wrong[] = 'level';
            }
            if ($leaf && isset($item->effort) && ($other->effort ?? null) !== $item->effort) {
                $wrong[] = 'effort';
            }
            $score = 1000 - array_sum(array_map(fn($w) => $costs[$w], $wrong));
            $items[] = ['label' => $item->name, 'present' => true, 'wrong' => $wrong, 'score' => $score];
        }
        $extras = [];
        $rule = [];
        foreach ($answer->items as $item) {
            if (isset($item->parent) && !isset($taken[$item->id])) {
                $extras[] = $item->name;
            }
            $children = self::children($answer->items, $item->id);
            $efforts = array_filter($children, fn($c) => isset($c->effort));
            if (
                isset($item->effort) && $children && count($efforts) === count($children) &&
                fixed::sum(array_column($children, 'effort')) !== $item->effort
            ) {
                $rule[] = $item->name;
            }
        }
        $got = fixed::sum(array_map(fn($i) => $weight * $i['score'], $items));
        $cost = $weight * $penalty * (count($extras) + count($rule));
        return ['items' => $items, 'extras' => $extras, 'rule' => $rule, 'max' => $weight * 1000 * count($items),
            'net' => max(0, $got - $cost)];
    }

    /**
     * Mark a work breakdown structure.
     *
     * @param \stdClass $reference the correct one
     * @param \stdClass $answer
     * @param \stdClass|null $start what the student was given, which earns nothing
     * @param array $options weight, penalty, accept
     * @return array fraction, items, extras, rule
     */
    public static function grade_wbs(\stdClass $reference, \stdClass $answer, ?\stdClass $start, array $options = []): array {
        $result = self::measure($reference, $answer, $options);
        $base = $start && $start->items ? self::measure($reference, $start, $options)['net'] : 0;
        $open = $result['max'] - $base;
        $fraction = $open > 0 ? fixed::ratio(max(0, $result['net'] - $base), $open) : 0;
        return ['fraction' => $fraction, 'items' => $result['items'], 'extras' => $result['extras'],
            'rule' => $result['rule']];
    }

    /**
     * Mark the numbers a student filled into a network.
     *
     * @param \stdClass $reference the schedule of the exercise
     * @param mixed $answer decoded JSON {duration, rows: {id: {...}}}
     * @param string[] $columns the asked ones
     * @return array fraction, right, total, wrong ("id column")
     */
    public static function grade_cpm(\stdClass $reference, $answer, array $columns): array {
        $result = plan_cpm::schedule($reference->activities);
        $given = is_object($answer) ? (array)plan_model::integers($answer) : [];
        $rows = $given['rows'] ?? null;
        $rows = is_object($rows) || is_array($rows) ? (array)$rows : [];
        $row = fn(string $id) => is_object($rows[$id] ?? null) ? (array)$rows[$id] : [];
        $wrong = ($given['duration'] ?? null) === $result['duration'] ? [] : ['duration'];
        $right = $wrong ? 0 : 1;
        // Without a single mark, an unmarked activity does not count as "not critical".
        $marked = false;
        foreach ($reference->activities as $activity) {
            $marked = $marked || ($row($activity->id)['critical'] ?? null) === true;
        }
        foreach (array_intersect(self::COLUMNS, $columns) as $column) {
            foreach ($reference->activities as $activity) {
                $value = $row($activity->id)[$column] ?? null;
                $expected = $result['rows'][$activity->id][$column];
                $ok = $column === 'critical' ? $marked && ($value === true) === $expected : $value === $expected;
                if ($ok) {
                    $right++;
                } else {
                    $wrong[] = $activity->id . ' ' . $column;
                }
            }
        }
        $total = $right + count($wrong);
        return ['fraction' => fixed::ratio($right, $total), 'right' => $right, 'total' => $total, 'wrong' => $wrong];
    }

    /**
     * What a student must not change when meeting a target.
     *
     * @param \stdClass $model
     * @return array
     */
    private static function fixed_part(\stdClass $model): array {
        $list = array_map(function (\stdClass $activity): array {
            $links = [];
            foreach ($activity->after ?? [] as $link) {
                $links[$link->id] = [$link->id, $link->type ?? 'FS', $link->lag ?? 0];
            }
            ksort($links, SORT_STRING);
            $who = $activity->who ?? [];
            sort($who, SORT_STRING);
            return [$activity->id, array_values($links), $who];
        }, $model->activities);
        usort($list, fn($a, $b) => strcmp($a[0], $b[0]));
        $resources = array_map(fn($r) => [$r->name, $r->capacity ?? 1], $model->resources ?? []);
        return [$list, $resources];
    }

    /**
     * Is the answer the same project, only shortened where that is allowed and delayed?
     *
     * @param \stdClass $start
     * @param \stdClass $answer
     * @return bool
     */
    private static function same_project(\stdClass $start, \stdClass $answer): bool {
        if (self::fixed_part($start) !== self::fixed_part($answer)) {
            return false;
        }
        $given = [];
        foreach ($answer->activities as $activity) {
            $given[$activity->id] = plan_cpm::duration_of($activity);
        }
        foreach ($start->activities as $activity) {
            $full = plan_cpm::duration_of($activity);
            $duration = $given[$activity->id];
            if ($duration > $full || $duration < min($full, $activity->min ?? $full)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Mark a schedule that has to meet a target: the duration, no overloaded resource and a budget for shortening.
     *
     * @param \stdClass $start the schedule the student was given
     * @param \stdClass $answer
     * @param array $options target and budget (-1 for none)
     * @return array fraction, changed, duration, overload, cost, met, before
     */
    public static function grade_gantt(\stdClass $start, \stdClass $answer, array $options): array {
        $target = $options['target'];
        $budget = $options['budget'] ?? -1;
        $state = function (\stdClass $model) use ($start, $target, $budget): array {
            $result = plan_cpm::schedule($model->activities);
            $overload = fixed::sum(array_map(fn($r) => count($r['over']), plan_cpm::load($model, $result)));
            $cost = plan_cpm::crash_cost($start->activities, $model->activities);
            return ['duration' => $result['duration'], 'overload' => $overload, 'cost' => $cost, 'met' => [
                'duration' => $result['duration'] <= $target, 'overload' => $overload === 0,
                'budget' => $budget < 0 || $cost <= $budget]];
        };
        $before = $state($start);
        if (!self::same_project($start, $answer)) {
            return ['fraction' => 0, 'changed' => true] + $before + ['before' => $before['met']];
        }
        $now = $state($answer);
        $open = 0;
        $fixed = 0;
        $spoiled = 0;
        foreach ($now['met'] as $key => $met) {
            if (!$before['met'][$key]) {
                $open++;
                $fixed += (int)$met;
            } else if (!$met) {
                $spoiled++;
            }
        }
        $fraction = $open ? fixed::mul_div_round(max(0, $fixed - $spoiled), 1000, $open) : 0;
        return ['fraction' => $fraction, 'changed' => false] + $now + ['before' => $before['met']];
    }
}
