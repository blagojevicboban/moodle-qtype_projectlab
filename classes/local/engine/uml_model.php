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
 * Structural validation of projectlab-uml-v1 diagrams, the PHP copy of filter_projectlab/engine/uml/model.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * The same error codes in the same order as in the browser. Diagrams are decoded as objects, so that {} and [] differ.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class uml_model {
    /** @var string The format. */
    public const SCHEMA = 'projectlab-uml-v1';

    /** @var string[] All diagram kinds of the format. */
    public const KINDS = ['class', 'usecase', 'component', 'deployment', 'sequence', 'activity'];

    /** @var array Element and relation types by kind. */
    public const TYPES = [
        'class' => [
            'elements' => ['class', 'interface', 'abstract', 'enum'],
            'relations' => ['association', 'aggregation', 'composition', 'generalization', 'realization', 'dependency'],
        ],
        'usecase' => [
            'elements' => ['actor', 'usecase', 'system'],
            'relations' => ['association', 'include', 'extend', 'generalization'],
        ],
        'component' => [
            'elements' => ['component', 'interface'],
            'relations' => ['association', 'realization', 'dependency'],
        ],
        'deployment' => [
            'elements' => ['node', 'artifact'],
            'relations' => ['association', 'dependency'],
        ],
        'sequence' => [
            'elements' => ['lifeline', 'actor', 'loop', 'opt', 'alt', 'else'],
            'relations' => ['sync', 'async', 'reply', 'create'],
        ],
        'activity' => [
            'elements' => ['start', 'end', 'action', 'decision', 'fork', 'lane'],
            'relations' => ['flow'],
        ],
    ];

    /** @var array The element that holds others of a kind: they name it as their parent. */
    public const CONTAINERS = ['usecase' => 'system', 'activity' => 'lane', 'deployment' => 'node'];

    /** @var string[] Elements drawn as areas, with a width and a height. */
    public const AREAS = ['system', 'lane', 'node'];

    /** @var string[] Fragments of a sequence diagram: a message can name one of them. */
    public const FRAGMENTS = ['loop', 'opt', 'alt', 'else'];

    /** @var string[] Elements whose name may be empty: they are recognised by their place, not by their name. */
    public const NAMELESS = ['start', 'end', 'decision', 'fork', 'loop', 'opt', 'alt', 'else'];

    /** @var array Limits. */
    public const LIMITS = [
        'bytes' => 262144, 'elements' => 200, 'relations' => 400, 'members' => 50, 'name' => 100, 'member' => 200,
        'coordinate' => 10000, 'minSystem' => 100,
    ];

    /** @var string[] Error codes found, as keys, in the order found. */
    private $errors = [];

    /**
     * Parse and validate the JSON text of a diagram.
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
        return [$errors ? null : $model, $errors];
    }

    /**
     * Validate a decoded diagram.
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
     * Note an error.
     *
     * @param string $code
     */
    private function add(string $code): void {
        $this->errors[$code] = true;
    }

    /**
     * Check the whole diagram.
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
        $elements = $model->elements ?? null;
        if (!is_array($elements) || count($elements) > self::LIMITS['elements']) {
            $this->add('elements');
            return;
        }
        $ids = $this->check_elements($elements, $kind);
        $relations = $model->relations ?? null;
        if (!is_array($relations) || count($relations) > self::LIMITS['relations']) {
            $this->add('relations');
            return;
        }
        $this->check_relations($relations, $kind, $ids);
    }

    /**
     * A string of at most a number of code points, or an absent property.
     *
     * @param object $object
     * @param string $property
     * @param int $max
     * @return bool
     */
    private static function optional_text(object $object, string $property, int $max): bool {
        if (!property_exists($object, $property)) {
            return true;
        }
        return is_string($object->$property) && mb_strlen($object->$property, 'UTF-8') <= $max;
    }

    /**
     * A name that is not blank and not too long.
     *
     * @param mixed $value
     * @return bool
     */
    private static function is_name($value): bool {
        return is_string($value) && !preg_match('/^[ \t\r\n]*$/D', $value)
            && mb_strlen($value, 'UTF-8') <= self::LIMITS['name'];
    }

    /**
     * A list of names.
     *
     * @param mixed $list
     * @return bool
     */
    private static function is_names($list): bool {
        return is_array($list) && count(array_filter($list, [self::class, 'is_name'])) === count($list);
    }

    /**
     * Is a multiplicity such as "1", "*", "0..*" or "2..5" well formed?
     *
     * @param mixed $value
     * @return bool
     */
    public static function is_multiplicity($value): bool {
        if (!is_string($value) || !preg_match('/^(?:\*|([0-9]{1,4})(?:\.\.([0-9]{1,4}|\*))?)$/D', $value, $match)) {
            return false;
        }
        $upper = $match[2] ?? '';
        return $upper === '' || $upper === '*' || (int)$match[1] <= (int)$upper;
    }

    /**
     * Check the title and the accepted synonyms.
     *
     * @param object $model
     */
    private function check_meta(object $model): void {
        if (!property_exists($model, 'meta')) {
            return;
        }
        $meta = $model->meta;
        $ok = is_object($meta) && self::optional_text($meta, 'title', self::LIMITS['member']);
        if ($ok && property_exists($meta, 'accept')) {
            $ok = is_object($meta->accept);
            foreach ($ok ? get_object_vars($meta->accept) : [] as $list) {
                $ok = $ok && self::is_names($list);
            }
        }
        if ($ok && property_exists($meta, 'forbidden')) {
            $ok = self::is_names($meta->forbidden);
        }
        if (!$ok) {
            $this->add('meta');
        }
    }

    /**
     * Attributes and operations: an absent property or a short list of short strings.
     *
     * @param object $element
     * @param string $property
     * @return bool
     */
    private static function is_members(object $element, string $property): bool {
        if (!property_exists($element, $property)) {
            return true;
        }
        $lines = $element->$property;
        if (!is_array($lines) || count($lines) > self::LIMITS['members']) {
            return false;
        }
        foreach ($lines as $line) {
            if (!is_string($line) || mb_strlen($line, 'UTF-8') > self::LIMITS['member']) {
                return false;
            }
        }
        return true;
    }

    /**
     * An absent coordinate or a whole number in range.
     *
     * @param object $element
     * @param string $property
     * @return bool
     */
    private static function is_coordinate(object $element, string $property): bool {
        if (!property_exists($element, $property)) {
            return true;
        }
        $value = $element->$property;
        $whole = is_int($value) || (is_float($value) && floor($value) === $value);
        return $whole && $value >= 0 && $value <= self::LIMITS['coordinate'];
    }

    /**
     * An absent side, or the side of a system boundary.
     *
     * @param object $element
     * @param string $property
     * @return bool
     */
    private static function is_side(object $element, string $property): bool {
        if (!property_exists($element, $property)) {
            return true;
        }
        return in_array($element->type ?? null, self::AREAS, true) && self::is_coordinate($element, $property)
            && $element->$property >= self::LIMITS['minSystem'];
    }

    /**
     * Check the elements.
     *
     * @param array $elements
     * @param string $kind
     * @return array element types by id
     */
    private function check_elements(array $elements, string $kind): array {
        $types = [];
        foreach ($elements as $element) {
            if (!is_object($element)) {
                $this->add('element');
                continue;
            }
            $id = $element->id ?? null;
            if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,32}$/D', $id) || array_key_exists($id, $types)) {
                $this->add('element_id');
            } else {
                $types[$id] = $element->type ?? null;
            }
            if (!in_array($element->type ?? null, self::TYPES[$kind]['elements'], true)) {
                $this->add('element_type');
            }
            $name = $element->name ?? null;
            $named = in_array($element->type ?? null, self::NAMELESS, true)
                ? is_string($name) && mb_strlen($name, 'UTF-8') <= self::LIMITS['name'] : self::is_name($name);
            if (!$named) {
                $this->add('element_name');
            }
            if (!self::is_members($element, 'attrs') || !self::is_members($element, 'ops')) {
                $this->add('element_members');
            }
            if (
                !self::is_coordinate($element, 'x') || !self::is_coordinate($element, 'y')
                    || !self::is_side($element, 'w') || !self::is_side($element, 'h')
            ) {
                $this->add('element_position');
            }
        }
        // The element that holds this one: a boundary, a lane or a node; the alternative of an else.
        foreach ($elements as $element) {
            if (!is_object($element) || !property_exists($element, 'parent')) {
                continue;
            }
            $parent = $element->parent;
            $type = $element->type ?? null;
            $container = $type === 'else' ? 'alt' : (self::CONTAINERS[$kind] ?? null);
            if (!$container || $type === $container || !is_string($parent) || ($types[$parent] ?? null) !== $container) {
                $this->add('element_parent');
            }
        }
        return $types;
    }

    /**
     * Check the relations.
     *
     * @param array $relations
     * @param string $kind
     * @param array $ids element types by id
     */
    private function check_relations(array $relations, string $kind, array $ids): void {
        foreach ($relations as $relation) {
            if (!is_object($relation)) {
                $this->add('relation');
                continue;
            }
            if (!in_array($relation->type ?? null, self::TYPES[$kind]['relations'], true)) {
                $this->add('relation_type');
            }
            foreach (['from', 'to'] as $end) {
                $id = $relation->$end ?? null;
                if (!is_string($id) || !array_key_exists($id, $ids)) {
                    $this->add('relation_end');
                }
            }
            foreach (['multFrom', 'multTo'] as $property) {
                if (property_exists($relation, $property) && !self::is_multiplicity($relation->$property)) {
                    $this->add('multiplicity');
                }
            }
            foreach (['name', 'roleFrom', 'roleTo'] as $property) {
                if (!self::optional_text($relation, $property, self::LIMITS['name'])) {
                    $this->add('relation_name');
                }
            }
            if (property_exists($relation, 'fragment')) {
                $fragment = $relation->fragment;
                if (
                    $kind !== 'sequence' || !is_string($fragment)
                        || !in_array($ids[$fragment] ?? null, self::FRAGMENTS, true)
                ) {
                    $this->add('relation_fragment');
                }
            }
        }
    }
}
