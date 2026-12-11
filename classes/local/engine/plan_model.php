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
 * The projectlab-plan-v1 format, the PHP copy of filter_projectlab/engine/plan/model.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * Structural validation of a work breakdown structure or of the activities of a schedule.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class plan_model {
    /** @var string The schema of the format. */
    public const SCHEMA = 'projectlab-plan-v1';

    /** @var string[] Kinds of plan. */
    public const KINDS = ['wbs', 'schedule'];

    /** @var string[] Types of dependency. */
    public const LINKS = ['FS', 'SS', 'FF', 'SF'];

    /** @var int[] Limits, as in the JavaScript engine. */
    public const LIMITS = ['bytes' => 262144, 'items' => 200, 'activities' => 200, 'links' => 20, 'who' => 10,
        'resources' => 50, 'holidays' => 200, 'name' => 100, 'note' => 500, 'effort' => 100000, 'duration' => 999,
        'lag' => 999, 'delay' => 9999, 'cost' => 1000000000, 'capacity' => 100];

    /** @var string[] Error codes found, as keys, in the order found. */
    private $errors = [];

    /**
     * Parse and validate the JSON text of a plan. Whole numbers written with a point become integers.
     *
     * @param string $raw
     * @return array [\stdClass|null $model, string[] $errors]
     */
    public static function parse(string $raw): array {
        if (strlen($raw) > self::LIMITS['bytes']) {
            return [null, ['too_large']];
        }
        $model = json_decode($raw);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [null, ['not_json']];
        }
        $errors = self::validate($model);
        return [$errors ? null : self::integers($model), $errors];
    }

    /**
     * Validate a decoded plan.
     *
     * @param mixed $model
     * @return string[] error codes, empty when valid
     */
    public static function validate($model): array {
        $validator = new self();
        $validator->check($model);
        return array_keys($validator->errors);
    }

    /**
     * Every whole float of a decoded value as an integer.
     *
     * @param mixed $value
     * @return mixed
     */
    public static function integers($value) {
        if (is_float($value) && floor($value) === $value && abs($value) <= fixed::MAX_SAFE) {
            return (int)$value;
        }
        if (is_array($value)) {
            return array_map([self::class, 'integers'], $value);
        }
        if (is_object($value)) {
            return (object)array_map([self::class, 'integers'], (array)$value);
        }
        return $value;
    }

    /**
     * Note an error.
     *
     * @param string $code
     */
    private function add(string $code): void {
        $this->errors[$code] = true;
    }

    /**
     * Check the whole plan.
     *
     * @param mixed $model
     */
    private function check($model): void {
        if (!is_object($model)) {
            $this->add('not_object');
            return;
        }
        if (($model->schema ?? null) !== self::SCHEMA) {
            $this->add('schema');
        }
        $kind = $model->kind ?? null;
        if (!in_array($kind, self::KINDS, true)) {
            $this->add('kind');
            return;
        }
        $this->check_meta($model);
        if ($kind === 'wbs') {
            $items = $model->items ?? null;
            if (!is_array($items) || count($items) > self::LIMITS['items']) {
                $this->add('items');
            } else {
                $this->check_items($items);
            }
            return;
        }
        $this->check_calendar($model);
        $resource = fn($r) => is_object($r) && self::is_name($r->name ?? null) &&
            self::optional_int($r, 'capacity', 1, self::LIMITS['capacity']);
        if (!self::is_list_of($model, 'resources', self::LIMITS['resources'], $resource)) {
            $this->add('resources');
        }
        $activities = $model->activities ?? null;
        if (!is_array($activities) || count($activities) > self::LIMITS['activities']) {
            $this->add('activities');
        } else {
            $this->check_activities($activities);
        }
    }

    /**
     * The title and the accepted names.
     *
     * @param \stdClass $model
     */
    private function check_meta(\stdClass $model): void {
        if (!property_exists($model, 'meta')) {
            return;
        }
        $meta = $model->meta;
        $ok = is_object($meta) && self::is_text($meta, 'title', 200);
        if ($ok && property_exists($meta, 'accept')) {
            $ok = is_object($meta->accept);
            foreach ($ok ? (array)$meta->accept : [] as $names) {
                $ok = $ok && is_array($names) && count(array_filter($names, [self::class, 'is_name'])) === count($names);
            }
        }
        if (!$ok) {
            $this->add('meta');
        }
    }

    /**
     * Is there a chain of references that comes back to where it started?
     *
     * @param array $next id => ids it refers to
     * @return bool
     */
    private static function has_cycle(array $next): bool {
        $state = [];
        foreach (array_keys($next) as $root) {
            $stack = [[$root, 0]];
            while ($stack) {
                $top = count($stack) - 1;
                [$id, $i] = $stack[$top];
                if ($i === 0) {
                    if (($state[$id] ?? 0) === 2) {
                        array_pop($stack);
                        continue;
                    }
                    $state[$id] = 1;
                }
                $list = $next[$id] ?? [];
                if ($i < count($list)) {
                    $stack[$top][1] = $i + 1;
                    $other = $list[$i];
                    if (($state[$other] ?? 0) === 1) {
                        return true;
                    }
                    if (!isset($state[$other])) {
                        $stack[] = [$other, 0];
                    }
                } else {
                    $state[$id] = 2;
                    array_pop($stack);
                }
            }
        }
        return false;
    }

    /**
     * The items of a work breakdown structure: one root and no cycles.
     *
     * @param array $items
     */
    private function check_items(array $items): void {
        $ids = [];
        foreach ($items as $item) {
            if (!is_object($item)) {
                $this->add('item');
                continue;
            }
            $id = $item->id ?? null;
            if (!self::is_id($id) || isset($ids[$id])) {
                $this->add('item_id');
            } else {
                $ids[$id] = true;
            }
            if (!self::is_name($item->name ?? null) || !self::is_text($item, 'note', self::LIMITS['note'])) {
                $this->add('item_name');
            }
            if (!self::optional_int($item, 'effort', 0, self::LIMITS['effort'])) {
                $this->add('item_effort');
            }
        }
        $objects = array_filter($items, 'is_object');
        $parents = true;
        $roots = 0;
        foreach ($objects as $item) {
            if (!property_exists($item, 'parent')) {
                $roots++;
                continue;
            }
            $parent = $item->parent;
            if (!is_string($parent) || !isset($ids[$parent]) || $parent === ($item->id ?? null)) {
                $this->add('item_parent');
                $parents = false;
            }
        }
        if ($items && $roots !== 1) {
            $this->add('root');
        }
        if (!$parents) {
            return;
        }
        $next = [];
        foreach ($objects as $item) {
            if (self::is_id($item->id ?? null)) {
                $next[$item->id] = property_exists($item, 'parent') ? [$item->parent] : [];
            }
        }
        if (self::has_cycle($next)) {
            $this->add('cycle');
        }
    }

    /**
     * The activities of a schedule: their fields, dependencies and no cycles.
     *
     * @param array $activities
     */
    private function check_activities(array $activities): void {
        $ids = [];
        $objects = [];
        foreach ($activities as $activity) {
            if (!is_object($activity)) {
                $this->add('activity');
                continue;
            }
            $id = $activity->id ?? null;
            if (!self::is_id($id) || isset($ids[$id])) {
                $this->add('activity_id');
            } else {
                $ids[$id] = true;
                $objects[] = $activity;
            }
        }
        foreach (array_filter($activities, 'is_object') as $activity) {
            $this->check_activity($activity, $ids);
        }
        if (isset($this->errors['activity_link'])) {
            return;
        }
        $next = [];
        foreach ($objects as $activity) {
            $next[$activity->id] = array_column((array)($activity->after ?? []), 'id');
        }
        if (self::has_cycle($next)) {
            $this->add('cycle');
        }
    }

    /**
     * One activity.
     *
     * @param \stdClass $activity
     * @param array $ids valid ids of all activities, as keys
     */
    private function check_activity(\stdClass $activity, array $ids): void {
        $limits = self::LIMITS;
        if (!self::is_name($activity->name ?? null) || !self::is_text($activity, 'note', $limits['note'])) {
            $this->add('activity_name');
        }
        $fields = ['optimistic', 'likely', 'pessimistic'];
        $given = count(array_filter($fields, fn($f) => property_exists($activity, $f)));
        if ($given) {
            $ok = $given === 3;
            foreach ($fields as $field) {
                $ok = $ok && self::is_whole($activity->$field, 0, $limits['duration']);
            }
            if (!$ok || $activity->optimistic > $activity->likely || $activity->likely > $activity->pessimistic) {
                $this->add('activity_pert');
            }
        }
        $duration = property_exists($activity, 'duration') ? self::is_whole($activity->duration, 0, $limits['duration'])
            : $given === 3;
        if (!$duration) {
            $this->add('activity_duration');
        }
        $seen = [];
        $link = function ($l) use ($activity, $ids, &$seen): bool {
            $id = is_object($l) ? ($l->id ?? null) : null;
            if (
                !is_string($id) || !isset($ids[$id]) || $id === ($activity->id ?? null) || isset($seen[$id]) ||
                (property_exists($l, 'type') && !in_array($l->type, self::LINKS, true)) ||
                !self::optional_int($l, 'lag', -self::LIMITS['lag'], self::LIMITS['lag'])
            ) {
                return false;
            }
            $seen[$id] = true;
            return true;
        };
        if (!self::is_list_of($activity, 'after', $limits['links'], $link)) {
            $this->add('activity_link');
        }
        $names = self::is_list_of($activity, 'who', $limits['who'], [self::class, 'is_name']);
        if (!$names || count(array_unique((array)($activity->who ?? []))) !== count((array)($activity->who ?? []))) {
            $this->add('activity_resources');
        }
        $numbers = [['delay', $limits['delay']], ['min', $limits['duration']], ['cost', $limits['cost']],
            ['baseStart', 999999], ['baseDuration', $limits['duration']]];
        foreach ($numbers as [$field, $max]) {
            if (!self::optional_int($activity, $field, 0, $max)) {
                $this->add('activity_number');
            }
        }
    }

    /**
     * The calendar, which only serves the dates shown.
     *
     * @param \stdClass $model
     */
    private function check_calendar(\stdClass $model): void {
        if (!property_exists($model, 'calendar')) {
            return;
        }
        $calendar = $model->calendar;
        $date = fn($v) => is_string($v) && preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $v) === 1;
        $ok = is_object($calendar) && $date($calendar->start ?? null) &&
            self::is_list_of($calendar, 'holidays', self::LIMITS['holidays'], $date);
        if ($ok && property_exists($calendar, 'workdays')) {
            $days = $calendar->workdays;
            $ok = is_array($days) && count($days) >= 1 && count($days) <= 7 &&
                count(array_filter($days, fn($d) => self::is_whole($d, 1, 7))) === count($days);
        }
        if (!$ok) {
            $this->add('calendar');
        }
    }

    /**
     * An id of an item or an activity.
     *
     * @param mixed $value
     * @return bool
     */
    private static function is_id($value): bool {
        return is_string($value) && preg_match('/\A[A-Za-z0-9_-]{1,32}\z/', $value) === 1;
    }

    /**
     * A name that is not blank.
     *
     * @param mixed $value
     * @return bool
     */
    private static function is_name($value): bool {
        return is_string($value) && preg_match('/\A[ \t\r\n]*\z/', $value) !== 1 &&
            mb_strlen($value, 'UTF-8') <= self::LIMITS['name'];
    }

    /**
     * An absent or short enough text.
     *
     * @param \stdClass $object
     * @param string $property
     * @param int $max
     * @return bool
     */
    private static function is_text(\stdClass $object, string $property, int $max): bool {
        return !property_exists($object, $property) ||
            (is_string($object->$property) && mb_strlen($object->$property, 'UTF-8') <= $max);
    }

    /**
     * A whole number in a range.
     *
     * @param mixed $value
     * @param int $min
     * @param int $max
     * @return bool
     */
    private static function is_whole($value, int $min, int $max): bool {
        $whole = is_int($value) || (is_float($value) && floor($value) === $value);
        return $whole && $value >= $min && $value <= $max;
    }

    /**
     * An absent whole number or one in a range.
     *
     * @param \stdClass $object
     * @param string $property
     * @param int $min
     * @param int $max
     * @return bool
     */
    private static function optional_int(\stdClass $object, string $property, int $min, int $max): bool {
        return !property_exists($object, $property) || self::is_whole($object->$property, $min, $max);
    }

    /**
     * An absent list or one whose every entry passes a test.
     *
     * @param \stdClass $object
     * @param string $property
     * @param int $max
     * @param callable $test
     * @return bool
     */
    private static function is_list_of(\stdClass $object, string $property, int $max, callable $test): bool {
        if (!property_exists($object, $property)) {
            return true;
        }
        $list = $object->$property;
        if (!is_array($list) || count($list) > $max) {
            return false;
        }
        foreach ($list as $entry) {
            if (!$test($entry)) {
                return false;
            }
        }
        return true;
    }
}
