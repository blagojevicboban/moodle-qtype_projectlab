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
 * Canonical form and comparison of projectlab-uml-v1 diagrams, the PHP copy of filter_projectlab/engine/uml/canon.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * The rules are in filter_projectlab/docs/SEMANTICS.md sections 4 to 6. Diagrams are the objects that uml_model::parse
 * returns; both have to be valid and of the same kind.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class uml_canon {
    /** @var array Weights and the penalty (times 1000) used when the question gives none. */
    public const DEFAULTS = ['element' => 2, 'relation' => 2, 'member' => 1, 'penalty' => 500];

    /** @var string[] Aspects in the order they are reported. */
    private const ASPECTS = [
        'type', 'parent', 'visibility', 'params', 'direction', 'multFrom', 'multTo', 'name', 'order', 'fragment',
    ];

    /** @var string The white space that is not part of a line. */
    private const SPACE = " \t\r\n";

    /** @var array Accepted names: canonical name => [canonical other name => true]. */
    private $accept = [];

    /** @var array Forbidden canonical names as keys. */
    private $forbidden = [];

    /** @var array Weights by group, and the penalty. */
    private $weights = [];

    /** @var array Graded reference items. */
    private $items = [];

    /** @var array Answer items that are not in the reference. */
    private $extras = [];

    /**
     * The canonical form of a name.
     *
     * @param string $name
     * @return string
     */
    public static function canon_name(string $name): string {
        $normalised = \Normalizer::normalize($name, \Normalizer::FORM_C);
        $lower = '';
        foreach (mb_str_split($normalised === false ? $name : $normalised, 1, 'UTF-8') as $char) {
            $lower .= $char === "\u{0130}" ? 'i' : mb_strtolower($char, 'UTF-8');
        }
        return preg_replace('/[ \t\r\n\x{00a0}_]/u', '', $lower);
    }

    /**
     * The canonical form of a multiplicity, or '' for none.
     *
     * @param string $text a valid multiplicity
     * @return string
     */
    public static function canon_multiplicity(string $text): string {
        if ($text === '') {
            return '';
        }
        if ($text === '*') {
            return '0..*';
        }
        $parts = explode('..', $text);
        $number = fn($n) => $n === '*' ? '*' : (string)(int)$n;
        return $number($parts[0]) . '..' . $number($parts[1] ?? $parts[0]);
    }

    /**
     * The canonical form of the text of a message or of the guard of a flow: without the arguments of a call and
     * without the square brackets of a guard.
     *
     * @param string $text
     * @return string
     */
    public static function canon_label(string $text): string {
        return self::canon_name(explode('(', preg_replace('/^\[|\]$/D', '', trim($text, self::SPACE)))[0]);
    }

    /**
     * Split at the commas that are not inside the angle brackets of a generic type.
     *
     * @param string $text
     * @return string[]
     */
    private static function split_params(string $text): array {
        $parts = [];
        $depth = 0;
        $part = '';
        for ($i = 0, $length = strlen($text); $i < $length; $i++) {
            $c = $text[$i];
            if ($c === '<') {
                $depth++;
            } else if ($c === '>') {
                $depth--;
            }
            if ($c === ',' && $depth <= 0) {
                $parts[] = $part;
                $part = '';
            } else {
                $part .= $c;
            }
        }
        $parts[] = $part;
        return $parts;
    }

    /**
     * What follows the first colon.
     *
     * @param string $text
     * @return string
     */
    private static function after_colon(string $text): string {
        $colon = strpos($text, ':');
        return $colon === false ? '' : substr($text, $colon + 1);
    }

    /**
     * The canonical form of a type: without a default value, void is no type.
     *
     * @param string $text
     * @return string
     */
    private static function canon_type(string $text): string {
        $type = self::canon_name(explode('=', $text)[0]);
        return $type === 'void' ? '' : $type;
    }

    /**
     * Read a line of attributes or operations.
     *
     * @param string $line
     * @return array kind, visibility, name, type, params
     */
    public static function parse_member(string $line): array {
        $text = ltrim($line, self::SPACE);
        $visibility = $text !== '' && strpos('+-#~', $text[0]) !== false ? $text[0] : '';
        $text = substr($text, strlen($visibility));
        $open = strpos($text, '(');
        if ($open === false) {
            $colon = strpos($text, ':');
            $head = $colon === false ? $text : substr($text, 0, $colon);
            return ['kind' => 'attribute', 'visibility' => $visibility,
                'name' => self::canon_name(explode('=', $head)[0]),
                'type' => self::canon_type(self::after_colon($text)), 'params' => []];
        }
        $close = strrpos($text, ')');
        $closed = $close !== false && $close > $open;
        $inside = $closed ? substr($text, $open + 1, $close - $open - 1) : substr($text, $open + 1);
        $params = [];
        if (self::canon_name($inside) !== '') {
            foreach (self::split_params($inside) as $param) {
                $params[] = self::canon_type(strpos($param, ':') === false ? $param : self::after_colon($param));
            }
        }
        return ['kind' => 'operation', 'visibility' => $visibility, 'name' => self::canon_name(substr($text, 0, $open)),
            'type' => $closed ? self::canon_type(self::after_colon(substr($text, $close + 1))) : '', 'params' => $params];
    }

    /**
     * Take the accepted and forbidden names and the weights from the reference and the question.
     *
     * @param \stdClass $reference
     * @param array $options weights, penalty, accept, forbidden
     */
    private function __construct(\stdClass $reference, array $options) {
        $meta = $reference->meta ?? new \stdClass();
        $sources = [
            [isset($meta->accept) ? get_object_vars($meta->accept) : [], $meta->forbidden ?? []],
            [(array)($options['accept'] ?? []), $options['forbidden'] ?? []],
        ];
        foreach ($sources as [$accept, $forbidden]) {
            foreach ($accept as $name => $others) {
                $key = self::canon_name((string)$name);
                foreach ($others as $other) {
                    $this->accept[$key][self::canon_name($other)] = true;
                }
            }
            foreach ($forbidden as $name) {
                $this->forbidden[self::canon_name($name)] = true;
            }
        }
        foreach (['element', 'relation', 'member'] as $group) {
            $this->weights[$group] = $options['weights'][$group] ?? self::DEFAULTS[$group];
        }
        $this->weights['penalty'] = $options['penalty'] ?? self::DEFAULTS['penalty'];
    }

    /**
     * Is a name an accepted synonym of the wanted one?
     *
     * @param string $wanted
     * @param string $given
     * @return bool
     */
    private function synonym(string $wanted, string $given): bool {
        return isset($this->accept[$wanted][$given]);
    }

    /**
     * Is a name the wanted one or a synonym of it?
     *
     * @param string $wanted
     * @param string $given
     * @return bool
     */
    private function same(string $wanted, string $given): bool {
        return $wanted === $given || $this->synonym($wanted, $given);
    }

    /**
     * Note a reference item, unless its group has no weight.
     *
     * @param string $key
     * @param string $group
     * @param string $label
     * @param bool $present
     * @param string[] $wrong
     * @param int $score
     * @param array $more
     */
    private function item(
        string $key,
        string $group,
        string $label,
        bool $present,
        array $wrong,
        int $score,
        array $more = []
    ): void {
        if ($this->weights[$group] > 0) {
            $this->items[] = ['key' => $key, 'group' => $group, 'label' => $label, 'present' => $present,
                'wrong' => array_values(array_intersect(self::ASPECTS, $wrong)), 'score' => $score,
                'weight' => $this->weights[$group]] + $more;
        }
    }

    /**
     * Note an answer item that is not in the reference, unless its group has no weight.
     *
     * @param string $key
     * @param string $group
     * @param string $label
     * @param array $more
     */
    private function extra(string $key, string $group, string $label, array $more = []): void {
        if ($this->weights[$group] > 0) {
            $this->extras[] = ['key' => $key, 'group' => $group, 'label' => $label,
                'weight' => $this->weights[$group]] + $more;
        }
    }

    /**
     * Pair the elements: by name and type, then synonym, then the other type.
     *
     * @param \stdClass $referencemodel
     * @param \stdClass $answermodel
     * @return array answer index by reference index
     */
    private function pair_elements(\stdClass $referencemodel, \stdClass $answermodel): array {
        $reference = $referencemodel->elements;
        $answer = $answermodel->elements;
        $names = array_map(fn($e) => self::canon_name($e->name), $answer);
        $wanted = array_map(fn($e) => self::canon_name($e->name), $reference);
        $pairs = [];
        $used = [];
        foreach ([[false, true], [true, true], [false, false], [true, false]] as [$synonym, $type]) {
            foreach ($reference as $r => $element) {
                if (isset($pairs[$r]) || self::nameless($element)) {
                    continue;
                }
                foreach ($answer as $a => $other) {
                    if (
                        !isset($used[$a]) && !self::nameless($other)
                            && ($synonym ? $this->synonym($wanted[$r], $names[$a]) : $wanted[$r] === $names[$a])
                            && (!$type || $other->type === $element->type)
                    ) {
                        $pairs[$r] = $a;
                        $used[$a] = true;
                        break;
                    }
                }
            }
        }
        // The one system boundary of each diagram is the same boundary, whatever it is called.
        $systems = fn($elements) => array_keys(array_filter($elements, fn($e) => $e->type === 'system'));
        $r = $systems($reference);
        $a = $systems($answer);
        if (count($r) === 1 && count($a) === 1 && !isset($pairs[$r[0]]) && !isset($used[$a[0]])) {
            $pairs[$r[0]] = $a[0];
            $used[$a[0]] = true;
        }
        $this->pair_nameless($referencemodel, $answermodel, $pairs, $used);
        return $pairs;
    }

    /**
     * Is an element recognised by its place rather than by its name?
     *
     * @param \stdClass $element
     * @return bool
     */
    private static function nameless(\stdClass $element): bool {
        return in_array($element->type, uml_model::NAMELESS, true);
    }

    /**
     * Control nodes and fragments of the same family may be paired with each other, as an element of a wrong type.
     *
     * @param string $type
     * @return string
     */
    private static function family(string $type): string {
        if ($type === 'decision' || $type === 'fork') {
            return 'branch';
        }
        return in_array($type, ['loop', 'opt', 'alt'], true) ? 'fragment' : $type;
    }

    /**
     * What a nameless element shares with another: its relations to paired elements, or the messages inside a fragment.
     *
     * @param \stdClass $reference
     * @param \stdClass $answer
     * @param array $pairs
     * @param \stdClass $element of the reference
     * @param \stdClass $other of the answer
     * @return int
     */
    private static function shared(
        \stdClass $reference,
        \stdClass $answer,
        array $pairs,
        \stdClass $element,
        \stdClass $other
    ): int {
        $mate = [];
        foreach ($pairs as $r => $a) {
            $mate[$reference->elements[$r]->id] = $answer->elements[$a]->id;
        }
        $used = [];
        $count = 0;
        foreach ($reference->relations as $wanted) {
            $from = $mate[$wanted->from] ?? null;
            $to = $mate[$wanted->to] ?? null;
            if (($wanted->fragment ?? null) === $element->id) {
                $match = fn($given) => ($given->fragment ?? null) === $other->id && $given->from === $from
                    && $given->to === $to
                    && self::canon_label($given->name ?? '') === self::canon_label($wanted->name ?? '');
            } else if ($wanted->from === $element->id && $wanted->to !== $element->id) {
                $match = fn($given) => $given->from === $other->id && $given->to === $to;
            } else if ($wanted->to === $element->id && $wanted->from !== $element->id) {
                $match = fn($given) => $given->to === $other->id && $given->from === $from;
            } else {
                continue;
            }
            foreach ($answer->relations as $k => $given) {
                if (!isset($used[$k]) && $match($given)) {
                    $used[$k] = true;
                    $count++;
                    break;
                }
            }
        }
        return $count;
    }

    /**
     * The nameless elements that are still free and could be paired.
     *
     * @param \stdClass $reference
     * @param \stdClass $answer
     * @param array $pairs
     * @param array $used answer indices as keys
     * @param bool $type only elements of the same type
     * @return array of [reference index, answer index]
     */
    private static function open_pairs(
        \stdClass $reference,
        \stdClass $answer,
        array $pairs,
        array $used,
        bool $type
    ): array {
        $found = [];
        foreach ($reference->elements as $r => $element) {
            if (isset($pairs[$r]) || !self::nameless($element)) {
                continue;
            }
            foreach ($answer->elements as $a => $other) {
                $fits = $type ? $other->type === $element->type
                    : self::family($other->type) === self::family($element->type);
                if (!isset($used[$a]) && $fits) {
                    $found[] = [$r, $a];
                }
            }
        }
        return $found;
    }

    /**
     * Pair the nameless elements: those that share the most first, of the same type before another type of the family;
     * the ones that share nothing are paired by type, in their order.
     *
     * @param \stdClass $reference
     * @param \stdClass $answer
     * @param array $pairs
     * @param array $used answer indices as keys
     */
    private function pair_nameless(\stdClass $reference, \stdClass $answer, array &$pairs, array &$used): void {
        foreach ([true, false] as $type) {
            while (true) {
                $best = null;
                foreach (self::open_pairs($reference, $answer, $pairs, $used, $type) as [$r, $a]) {
                    $count = self::shared($reference, $answer, $pairs, $reference->elements[$r], $answer->elements[$a]);
                    if ($count > 0 && ($best === null || $count > $best[2])) {
                        $best = [$r, $a, $count];
                    }
                }
                if ($best === null) {
                    break;
                }
                $pairs[$best[0]] = $best[1];
                $used[$best[1]] = true;
            }
        }
        foreach ([true, false] as $type) {
            foreach (self::open_pairs($reference, $answer, $pairs, $used, $type) as [$r, $a]) {
                if (!isset($pairs[$r]) && !isset($used[$a])) {
                    $pairs[$r] = $a;
                    $used[$a] = true;
                }
            }
        }
    }

    /**
     * The members of an element.
     *
     * @param \stdClass $element
     * @return array
     */
    private static function members_of(\stdClass $element): array {
        $members = [];
        foreach (array_merge($element->attrs ?? [], $element->ops ?? []) as $line) {
            $member = ['line' => trim($line, self::SPACE)] + self::parse_member($line);
            if ($member['name'] !== '') {
                $members[] = $member;
            }
        }
        return $members;
    }

    /**
     * The wrong aspects of a found member.
     *
     * @param array $wanted
     * @param array $given
     * @return string[]
     */
    private function compare_member(array $wanted, array $given): array {
        $wrong = [];
        if ($wanted['visibility'] !== '' && $wanted['visibility'] !== $given['visibility']) {
            $wrong[] = 'visibility';
        }
        if ($wanted['type'] !== '' && !$this->same($wanted['type'], $given['type'])) {
            $wrong[] = 'type';
        }
        if ($wanted['kind'] === 'operation') {
            $same = count($wanted['params']) === count($given['params']);
            foreach ($same ? $wanted['params'] : [] as $i => $type) {
                $same = $same && $this->same($type, $given['params'][$i]);
            }
            if (!$same) {
                $wrong[] = 'params';
            }
        }
        return $wrong;
    }

    /**
     * Compare the members of the paired elements.
     *
     * @param array $reference elements
     * @param array $answer elements
     * @param array $pairs
     */
    private function compare_members(array $reference, array $answer, array $pairs): void {
        foreach ($reference as $r => $element) {
            $wanted = self::members_of($element);
            $given = isset($pairs[$r]) ? self::members_of($answer[$pairs[$r]]) : [];
            $used = [];
            $found = [];
            foreach ([false, true] as $synonym) {
                foreach ($wanted as $i => $member) {
                    if (isset($found[$i])) {
                        continue;
                    }
                    foreach ($given as $k => $other) {
                        if (
                            !isset($used[$k]) && $other['kind'] === $member['kind']
                                && ($synonym ? $this->synonym($member['name'], $other['name'])
                                    : $member['name'] === $other['name'])
                        ) {
                            $found[$i] = $k;
                            $used[$k] = true;
                            break;
                        }
                    }
                }
            }
            foreach ($wanted as $i => $member) {
                $key = "member:{$r}:{$i}";
                $label = $element->name . ': ' . $member['line'];
                if (!isset($found[$i])) {
                    $this->item($key, 'member', $label, false, [], 0);
                    continue;
                }
                $wrong = $this->compare_member($member, $given[$found[$i]]);
                $this->item($key, 'member', $label, true, $wrong, 1000 - 250 * count($wrong));
            }
            if (!$wanted) {
                continue;
            }
            foreach ($given as $k => $member) {
                if (!isset($used[$k])) {
                    $key = 'member:' . self::canon_name($element->name) . ":{$member['kind']}:{$member['name']}";
                    $this->extra($key, 'member', $element->name . ': ' . $member['line']);
                }
            }
        }
    }

    /**
     * Score and wrong aspects of a message of a sequence diagram or of a flow of an activity diagram.
     *
     * @param string $kind
     * @param \stdClass $wanted
     * @param \stdClass $given
     * @param bool $forward drawn in the right direction
     * @return array score, wrong
     */
    private function compare_directed(string $kind, \stdClass $wanted, \stdClass $given, bool $forward): array {
        $sequence = $kind === 'sequence';
        $wrong = [];
        $score = 400;
        if ($wanted->type === $given->type) {
            $score += $sequence ? 200 : 300;
        } else {
            $wrong[] = 'type';
        }
        if ($forward) {
            $score += 100;
        } else {
            $wrong[] = 'direction';
        }
        $label = self::canon_label($wanted->name ?? '');
        if ($label === '' || $this->same($label, self::canon_label($given->name ?? ''))) {
            $score += $sequence ? 300 : 200;
        } else {
            $wrong[] = 'name';
        }
        return ['score' => $score, 'wrong' => $wrong];
    }

    /**
     * Score and wrong aspects of an answer relation for a reference relation, joined to the same paired elements.
     *
     * @param string $kind
     * @param \stdClass $wanted
     * @param \stdClass $given
     * @param string $from id of the answer element paired with the from of the reference
     * @param string $to
     * @return array|null score, wrong; null when it does not join these elements
     */
    private function compare_relation(
        string $kind,
        \stdClass $wanted,
        \stdClass $given,
        string $from,
        string $to
    ): ?array {
        $straight = $given->from === $from && $given->to === $to;
        $reversed = $given->from === $to && $given->to === $from;
        if (!$straight && !$reversed) {
            return null;
        }
        if ($kind === 'sequence' || $kind === 'activity') {
            return $this->compare_directed($kind, $wanted, $given, $straight || $from === $to);
        }
        $sametype = $wanted->type === $given->type;
        $directed = $wanted->type !== 'association';
        $orientations = [];
        if ($straight) {
            $orientations[] = [$given->multFrom ?? '', $given->multTo ?? '', false];
        }
        if ($reversed) {
            // From to itself the direction cannot be wrong.
            $orientations[] = [$given->multTo ?? '', $given->multFrom ?? '', $from !== $to];
        }
        $best = null;
        foreach ($orientations as [$multfrom, $multto, $swapped]) {
            $wrong = [];
            $score = 400;
            if ($sametype) {
                $score += 300;
                if ($directed && $swapped) {
                    $wrong[] = 'direction';
                } else {
                    $score += 100;
                }
            } else {
                $wrong[] = 'type';
            }
            $ends = [['multFrom', $wanted->multFrom ?? '', $multfrom], ['multTo', $wanted->multTo ?? '', $multto]];
            foreach ($ends as [$aspect, $w, $g]) {
                $expected = self::canon_multiplicity($w);
                if ($expected === '' || $expected === self::canon_multiplicity($g)) {
                    $score += 100;
                } else {
                    $wrong[] = $aspect;
                }
            }
            if ($best === null || $score > $best['score']) {
                $best = ['score' => $score, 'wrong' => $wrong];
            }
        }
        return $best;
    }

    /**
     * The positions, in the order of the reference, that form a longest increasing sequence.
     *
     * @param int[] $positions
     * @return array indices of $positions as keys
     */
    private static function in_order(array $positions): array {
        $length = [];
        $before = [];
        foreach ($positions as $i => $a) {
            $length[$i] = 1;
            $before[$i] = -1;
            for ($j = 0; $j < $i; $j++) {
                if ($positions[$j] < $a && $length[$j] + 1 > $length[$i]) {
                    $length[$i] = $length[$j] + 1;
                    $before[$i] = $j;
                }
            }
        }
        $kept = [];
        $last = $length ? array_search(max($length), $length) : -1;
        while ($last >= 0) {
            $kept[$last] = true;
            $last = $before[$last];
        }
        return $kept;
    }

    /**
     * A message out of order or in another fragment loses part of its score.
     *
     * @param \stdClass $reference
     * @param \stdClass $answer
     * @param array $pairs
     * @param array $refids element index by id
     * @param array $matched candidate by reference relation index
     */
    private static function check_messages(
        \stdClass $reference,
        \stdClass $answer,
        array $pairs,
        array $refids,
        array &$matched
    ): void {
        $found = array_values(array_filter(array_keys($reference->relations), fn($r) => isset($matched[$r])));
        $kept = self::in_order(array_map(fn($r) => $matched[$r]['a'], $found));
        foreach ($found as $i => $r) {
            $wanted = $reference->relations[$r]->fragment ?? null;
            $given = $answer->relations[$matched[$r]['a']]->fragment ?? null;
            $score = $matched[$r]['score'];
            if (!isset($kept[$i])) {
                $matched[$r]['wrong'][] = 'order';
                $score -= 250;
            }
            $mate = $wanted === null ? null : ($pairs[$refids[$wanted]] ?? null);
            $expected = $mate === null ? null : $answer->elements[$mate]->id;
            if ($wanted === null ? $given !== null : $expected === null || $given !== $expected) {
                $matched[$r]['wrong'][] = 'fragment';
                $score -= 150;
            }
            $matched[$r]['score'] = max(0, $score);
        }
    }

    /**
     * Compare the relations, the best pairs first.
     *
     * @param \stdClass $reference
     * @param \stdClass $answer
     * @param array $pairs
     */
    private function compare_relations(\stdClass $reference, \stdClass $answer, array $pairs): void {
        $byid = function (array $elements): array {
            $ids = [];
            foreach ($elements as $i => $element) {
                $ids[$element->id] = $i;
            }
            return $ids;
        };
        $refids = $byid($reference->elements);
        $ansids = $byid($answer->elements);
        $texted = $reference->kind === 'sequence' || $reference->kind === 'activity';
        $label = function ($model, $ids, $relation) use ($texted) {
            $ends = self::called($model->elements[$ids[$relation->from]]) . ' - '
                . self::called($model->elements[$ids[$relation->to]]);
            $text = $texted ? trim($relation->name ?? '', self::SPACE) : '';
            return $text === '' ? $ends : "{$ends}: {$text}";
        };

        $candidates = [];
        foreach ($reference->relations as $r => $wanted) {
            $from = $pairs[$refids[$wanted->from]] ?? null;
            $to = $pairs[$refids[$wanted->to]] ?? null;
            if ($from === null || $to === null) {
                continue;
            }
            foreach ($answer->relations as $a => $given) {
                $result = $this->compare_relation(
                    $reference->kind,
                    $wanted,
                    $given,
                    $answer->elements[$from]->id,
                    $answer->elements[$to]->id
                );
                if ($result) {
                    $candidates[] = ['r' => $r, 'a' => $a] + $result;
                }
            }
        }
        usort($candidates, fn($x, $y) => [$y['score'], $x['r'], $x['a']] <=> [$x['score'], $y['r'], $y['a']]);
        $matched = [];
        $taken = [];
        foreach ($candidates as $c) {
            if (!isset($matched[$c['r']]) && !isset($taken[$c['a']])) {
                $matched[$c['r']] = $c;
                $taken[$c['a']] = true;
            }
        }
        if ($reference->kind === 'sequence') {
            self::check_messages($reference, $answer, $pairs, $refids, $matched);
        }
        foreach ($reference->relations as $r => $wanted) {
            $c = $matched[$r] ?? null;
            $this->item(
                "relation:{$r}",
                'relation',
                $label($reference, $refids, $wanted),
                $c !== null,
                $c['wrong'] ?? [],
                $c['score'] ?? 0,
                ['type' => $wanted->type]
            );
        }
        // Name elements as the reference does, so that the same extra relation is recognised in another diagram.
        $namekey = fn($element) => self::nameless($element) ? ":{$element->type}" : self::canon_name($element->name);
        $referencename = [];
        foreach ($pairs as $r => $a) {
            $referencename[$answer->elements[$a]->id] = $namekey($reference->elements[$r]);
        }
        $canonend = fn($id) => $referencename[$id] ?? $namekey($answer->elements[$ansids[$id]]);
        foreach ($answer->relations as $a => $relation) {
            if (isset($taken[$a])) {
                continue;
            }
            $ends = [$canonend($relation->from), $canonend($relation->to)];
            if ($relation->type === 'association') {
                // The order of UTF-16 code units, as the sort of JavaScript.
                usort($ends, fn($x, $y) => strcmp(
                    mb_convert_encoding($x, 'UTF-16BE', 'UTF-8'),
                    mb_convert_encoding($y, 'UTF-16BE', 'UTF-8')
                ));
            }
            $text = $texted ? ':' . self::canon_label($relation->name ?? '') : '';
            $this->extra(
                "relation:{$relation->type}:{$ends[0]}:{$ends[1]}{$text}",
                'relation',
                $label($answer, $ansids, $relation),
                ['type' => $relation->type]
            );
        }
    }

    /**
     * A nameless element is called by its type.
     *
     * @param \stdClass $element
     * @return string
     */
    private static function called(\stdClass $element): string {
        return $element->name !== '' ? $element->name : $element->type;
    }

    /**
     * Compare an answer with the reference.
     *
     * @param \stdClass $reference a valid diagram
     * @param \stdClass $answer a valid diagram of the same kind
     * @param array $options weights, penalty, accept, forbidden
     * @return array items, extras, forbidden, got, max, cost, net, fraction (times 1000)
     */
    public static function compare(\stdClass $reference, \stdClass $answer, array $options = []): array {
        $c = new self($reference, $options);
        $pairs = $c->pair_elements($reference, $answer);
        $refids = [];
        foreach ($reference->elements as $i => $element) {
            $refids[$element->id] = $i;
        }

        // Elements.
        foreach ($reference->elements as $r => $element) {
            if (!isset($pairs[$r])) {
                $c->item("element:{$r}", 'element', self::called($element), false, [], 0);
                continue;
            }
            $given = $answer->elements[$pairs[$r]];
            $wrong = [];
            $score = 1000;
            if ($given->type !== $element->type) {
                $wrong[] = 'type';
                $score -= 500;
            }
            if (isset($element->parent)) {
                $parent = $pairs[$refids[$element->parent]] ?? null;
                if ($parent === null || ($given->parent ?? null) !== $answer->elements[$parent]->id) {
                    $wrong[] = 'parent';
                    $score -= 250;
                }
            }
            $c->item("element:{$r}", 'element', self::called($element), true, $wrong, $score);
        }
        $paired = array_flip($pairs);
        $forbidden = 0;
        foreach ($answer->elements as $a => $element) {
            $name = self::nameless($element) ? '' : self::canon_name($element->name);
            if ($name !== '' && isset($c->forbidden[$name])) {
                $forbidden++;
            }
            if (!isset($paired[$a])) {
                $key = $name !== '' ? $name : ":{$element->type}";
                $c->extra("element:{$key}", 'element', self::called($element));
            }
        }

        $c->compare_members($reference->elements, $answer->elements, $pairs);
        $c->compare_relations($reference, $answer, $pairs);

        $got = 0;
        $max = 0;
        foreach ($c->items as $item) {
            $got += $item['weight'] * $item['score'];
            $max += $item['weight'] * 1000;
        }
        $cost = $forbidden * max(1, $c->weights['element']) * 1000;
        foreach ($c->extras as $extra) {
            $cost += $extra['weight'] * $c->weights['penalty'];
        }
        $net = max(0, $got - $cost);
        return ['items' => $c->items, 'extras' => $c->extras, 'forbidden' => $forbidden, 'got' => $got, 'max' => $max,
            'cost' => $cost, 'net' => $net, 'fraction' => $max > 0 ? fixed::ratio($net, $max) : 0];
    }

    /**
     * The mark of a uml_match task: what the starting diagram already has earns nothing.
     *
     * @param \stdClass $reference
     * @param \stdClass $answer
     * @param \stdClass|null $start the diagram the student started from
     * @param array $options as in compare()
     * @return array fraction (times 1000), result of compare() for the answer
     */
    public static function grade_match(
        \stdClass $reference,
        \stdClass $answer,
        ?\stdClass $start = null,
        array $options = []
    ): array {
        $result = self::compare($reference, $answer, $options);
        $base = $start ? self::compare($reference, $start, $options)['net'] : 0;
        $open = $result['max'] - $base;
        return ['fraction' => $open > 0 ? fixed::ratio(max(0, $result['net'] - $base), $open) : 0, 'result' => $result];
    }

    /**
     * The defects of a comparison: the reference items that are absent or have a wrong aspect.
     *
     * @param array $result
     * @return array item by key
     */
    private static function defects_of(array $result): array {
        $defects = [];
        foreach ($result['items'] as $item) {
            if (!$item['present'] || $item['wrong']) {
                $defects[$item['key']] = $item;
            }
        }
        return $defects;
    }

    /**
     * The mark of a uml_errors task.
     *
     * @param \stdClass $reference the correct diagram
     * @param \stdClass $faulty the diagram with the errors, given to the student
     * @param \stdClass $answer
     * @param array $options as in compare()
     * @return array fraction (times 1000), defects, fixed, added, result of compare() for the answer
     */
    public static function grade_errors(
        \stdClass $reference,
        \stdClass $faulty,
        \stdClass $answer,
        array $options = []
    ): array {
        $before = self::compare($reference, $faulty, $options);
        $after = self::compare($reference, $answer, $options);
        $then = self::defects_of($before);
        $now = self::defects_of($after);
        $defects = 0;
        $fixed = 0;
        $added = 0;
        foreach ($before['items'] as $item) {
            $old = $then[$item['key']] ?? null;
            $current = $now[$item['key']] ?? null;
            if (!$old) {
                $added += $current ? 1 : 0;
            } else if (!$old['present']) {
                $defects++;
                $fixed += $current ? 0 : 1;
            } else {
                foreach ($old['wrong'] as $aspect) {
                    $defects++;
                    $stays = $current && (!$current['present'] || in_array($aspect, $current['wrong'], true));
                    $fixed += $stays ? 0 : 1;
                }
                $added += $current ? count(array_diff($current['wrong'], $old['wrong'])) : 0;
            }
        }
        $had = array_count_values(array_column($before['extras'], 'key'));
        $has = array_count_values(array_column($after['extras'], 'key'));
        foreach ($had as $key => $count) {
            $defects += $count;
            $fixed += max(0, $count - ($has[$key] ?? 0));
        }
        foreach ($has as $key => $count) {
            $added += max(0, $count - ($had[$key] ?? 0));
        }
        $penalty = $options['penalty'] ?? self::DEFAULTS['penalty'];
        $fraction = $defects > 0 ? fixed::ratio(max(0, $fixed * 1000 - $added * $penalty), $defects * 1000) : 0;
        return ['fraction' => $fraction, 'defects' => $defects, 'fixed' => $fixed, 'added' => $added, 'result' => $after];
    }
}
