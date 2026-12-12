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

namespace qtype_projectlab\local\engine;

/**
 * Find the errors: a faulty exercise of any plan or process kind is split into rows, every object of every list of the
 * exercise (the activities, the risks, the cards, the periods, ...). The student marks the rows that are wrong; the rows
 * that really differ from the correct exercise are the defects. The same rule of rows is in
 * filter_projectlab/engine/rows.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class find_rows {
    /** @var string[] Properties that are not part of the exercise. */
    private const SKIP = ['schema', 'kind', 'meta'];

    /**
     * Sort the keys of objects, so equal values give equal text.
     *
     * @param mixed $value decoded with associative arrays
     * @return mixed
     */
    private static function canonical($value) {
        if (!is_array($value)) {
            return $value;
        }
        $value = array_map([self::class, 'canonical'], $value);
        if (array_keys($value) !== range(0, count($value) - 1)) {
            ksort($value);
        }
        return $value;
    }

    /**
     * Is the value a non-empty list (not an object)?
     *
     * @param mixed $value
     * @return bool
     */
    private static function is_list($value): bool {
        return is_array($value) && $value && array_keys($value) === range(0, count($value) - 1);
    }

    /**
     * The rows of an exercise.
     *
     * @param \stdClass|array $model
     * @return array row id => canonical text of the object
     */
    public static function rows($model): array {
        $model = json_decode(json_encode($model), true);
        $rows = [];
        foreach ($model as $property => $list) {
            if (in_array($property, self::SKIP, true) || !self::is_list($list)) {
                continue;
            }
            $ids = array_map(fn($item) => is_array($item) && isset($item['id']) && is_scalar($item['id'])
                ? (string)$item['id'] : null, $list);
            $counts = array_count_values(array_filter($ids, fn($id) => $id !== null));
            foreach ($list as $index => $item) {
                if (!is_array($item) || self::is_list($item)) {
                    continue;
                }
                $id = $ids[$index];
                $key = $id !== null && $counts[$id] === 1 ? $id : '#' . $index;
                $rows[$property . ':' . $key] = json_encode(self::canonical($item));
            }
        }
        return $rows;
    }

    /**
     * The rows of the faulty exercise that differ from the correct one, or that the correct one does not have.
     *
     * @param \stdClass $reference
     * @param \stdClass $faulty
     * @return string[] row ids
     */
    public static function defects(\stdClass $reference, \stdClass $faulty): array {
        $right = self::rows($reference);
        $rows = self::rows($faulty);
        return array_values(array_filter(array_keys($rows), fn($id) => ($right[$id] ?? null) !== $rows[$id]));
    }

    /**
     * Read the marks of a response.
     *
     * @param mixed $json
     * @return array|null row id => note; null when it is not a list of marks
     */
    public static function marks($json): ?array {
        $data = is_string($json) && strlen($json) <= 100000 ? json_decode($json, true) : null;
        if (!is_array($data) || !isset($data['marks']) || !is_array($data['marks'])) {
            return null;
        }
        $marks = [];
        foreach ($data['marks'] as $mark) {
            if (is_array($mark) && isset($mark['row']) && is_string($mark['row'])) {
                $marks[$mark['row']] = mb_substr(is_string($mark['note'] ?? null) ? $mark['note'] : '', 0, 500);
            }
        }
        return $marks;
    }

    /**
     * The mark of a find-the-errors task: every defect found earns its share, every row marked without a defect costs
     * the share of a penalty.
     *
     * @param \stdClass $reference the correct exercise
     * @param \stdClass $faulty the exercise given to the student
     * @param array $marks row id => note
     * @param int $penalty share of a defect that a wrong mark costs, times 1000
     * @return array fraction (times 1000), defects, found, wrong (row ids marked without a defect), missed
     */
    public static function grade(\stdClass $reference, \stdClass $faulty, array $marks, int $penalty): array {
        $defects = self::defects($reference, $faulty);
        $rows = array_keys(self::rows($faulty));
        $marked = array_values(array_intersect($rows, array_keys($marks)));
        $found = array_values(array_intersect($defects, $marked));
        $wrong = array_values(array_diff($marked, $defects));
        $total = count($defects);
        $fraction = 0;
        if ($total) {
            $score = max(0, count($found) * 1000 - count($wrong) * $penalty);
            // Each defect is worth 1000 / total; round half up.
            $fraction = min(1000, intdiv(2 * $score + $total, 2 * $total));
        }
        return ['fraction' => $fraction, 'defects' => $total, 'found' => count($found), 'wrong' => $wrong,
            'missed' => $total - count($found)];
    }
}
