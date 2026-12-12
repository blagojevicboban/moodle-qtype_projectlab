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
 * The checks of the question type, over the texts stored with a question.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local;

use qtype_projectlab\local\engine\find_rows;
use qtype_projectlab\local\engine\plan_check;
use qtype_projectlab\local\engine\plan_cpm;
use qtype_projectlab\local\engine\plan_model;
use qtype_projectlab\local\engine\process_check;
use qtype_projectlab\local\engine\process_evm;
use qtype_projectlab\local\engine\process_govern;
use qtype_projectlab\local\engine\process_procure;
use qtype_projectlab\local\engine\process_risk;
use qtype_projectlab\local\engine\process_model;
use qtype_projectlab\local\engine\uml_canon;
use qtype_projectlab\local\engine\uml_model;

/**
 * Reads the synonyms, the forbidden names and the diagrams of a question and grades a response.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class checker {
    /** @var string Compare the diagram with the correct one. */
    public const MATCH = 'uml_match';

    /** @var string Correct the deliberate errors of a diagram. */
    public const ERRORS = 'uml_errors';

    /** @var string Draw or complete a work breakdown structure. */
    public const WBS = 'wbs';

    /** @var string Fill in the numbers of a network. */
    public const CPM = 'cpm';

    /** @var string Change a schedule so that it meets a target. */
    public const GANTT = 'gantt_target';

    /** @var string Put cards in order or into categories. */
    public const CARDS = 'order_sort';

    /** @var string Choose the content of a sprint. */
    public const SCRUM = 'scrum_sim';

    /** @var string Write a user story with acceptance criteria. */
    public const DOC = 'doc_lint';

    /** @var string Work out the indices and forecasts of earned value. */
    public const EVM = 'evm';

    /** @var string Work out the numbers of risks, a Monte Carlo run, make or buy or a weighted matrix. */
    public const RISK = 'risk';

    /** @var string Mark the rows of a faulty plan or process exercise that are wrong, and say why. */
    public const FIND = 'find_errors';

    /** @var string[] All checks. */
    public const CHECKS = [self::MATCH, self::ERRORS, self::WBS, self::CPM, self::GANTT, self::CARDS, self::SCRUM, self::DOC,
        self::EVM, self::RISK, self::FIND];

    /** @var string[][] The kinds each check that is not one of UML works with. */
    public const KINDS = [self::WBS => ['wbs'], self::CPM => ['schedule'], self::GANTT => ['schedule'],
        self::CARDS => ['order', 'sort'], self::SCRUM => ['scrum'], self::DOC => ['story', 'form'], self::EVM => ['evm'],
        self::RISK => ['risk', 'montecarlo', 'makebuy', 'vendors', 'stakeholders', 'change'],
        self::FIND => ['wbs', 'schedule', 'order', 'sort', 'scrum', 'story', 'form', 'evm', 'risk', 'montecarlo', 'makebuy',
            'vendors', 'stakeholders', 'change']];

    /** @var string[] The prefix of the strings that name the values of each kind of the check risk. */
    public const VALUE_PREFIX = ['risk' => 'risk', 'montecarlo' => 'mc', 'makebuy' => 'mb', 'vendors' => 'vendor',
        'stakeholders' => 'sh', 'change' => 'chg'];

    /**
     * Is the check find the errors (the response is a list of marked rows, not an exercise)?
     *
     * @param string $checktype
     * @return bool
     */
    public static function is_find(string $checktype): bool {
        return $checktype === self::FIND;
    }

    /**
     * Is the check one of a plan rather than of a UML diagram?
     *
     * @param string $checktype
     * @return bool
     */
    public static function is_plan(string $checktype): bool {
        return in_array($checktype, [self::WBS, self::CPM, self::GANTT], true);
    }

    /**
     * Is the check one of a process exercise?
     *
     * @param string $checktype
     * @return bool
     */
    public static function is_process(string $checktype): bool {
        return in_array($checktype, [self::CARDS, self::SCRUM, self::DOC, self::EVM, self::RISK], true);
    }

    /**
     * Read the accepted names: one "Name = other, other" per line.
     *
     * @param string $text
     * @return array|null name => list of other names; null when a line cannot be read
     */
    public static function parse_synonyms(string $text): ?array {
        $accept = [];
        foreach (self::lines($text) as $line) {
            $parts = explode('=', $line, 2);
            $name = trim($parts[0]);
            $others = array_values(array_filter(array_map('trim', explode(',', $parts[1] ?? '')), 'strlen'));
            if ($name === '' || !$others) {
                return null;
            }
            $accept[$name] = array_merge($accept[$name] ?? [], $others);
        }
        return $accept;
    }

    /**
     * The lines of a text that are not blank, trimmed.
     *
     * @param string $text
     * @return string[]
     */
    public static function lines(string $text): array {
        return array_values(array_filter(array_map('trim', explode("\n", $text)), 'strlen'));
    }

    /**
     * A diagram or plan of a given kind, or of any supported kind.
     *
     * @param mixed $json
     * @param string|null $kind
     * @return \stdClass|null null when it is not a valid diagram of that kind
     */
    public static function diagram($json, ?string $kind = null): ?\stdClass {
        if (!is_string($json)) {
            return null;
        }
        [$model] = self::parse($json);
        return $model && ($kind === null || $model->kind === $kind) ? $model : null;
    }

    /**
     * Parse the JSON of a UML diagram, a plan or a process exercise, whichever its schema names.
     *
     * @param string $json
     * @return array [\stdClass|null $model, string[] $errors]
     */
    public static function parse(string $json): array {
        $decoded = json_decode($json);
        $schema = is_object($decoded) ? ($decoded->schema ?? null) : null;
        if (in_array($schema, process_model::SCHEMA_OF_KIND, true)) {
            return process_model::parse($json);
        }
        $plan = $schema === plan_model::SCHEMA;
        return $plan ? plan_model::parse($json) : uml_model::parse($json);
    }

    /**
     * An empty diagram or plan.
     *
     * @param string $kind
     * @return string JSON
     */
    public static function blank(string $kind): string {
        if (isset(process_model::SCHEMA_OF_KIND[$kind])) {
            $head = ['schema' => process_model::SCHEMA_OF_KIND[$kind], 'kind' => $kind];
            $more = [
                'order' => ['cards' => []],
                'sort' => ['categories' => [], 'cards' => []],
                'scrum' => ['sprintDays' => 10, 'capacity' => 20, 'members' => [], 'items' => []],
                'story' => ['story' => '', 'criteria' => ''],
                'evm' => ['bac' => 100000, 'periods' => [['name' => 'P1', 'pv' => 0, 'ev' => 0, 'ac' => 0]]],
                'risk' => ['risks' => [['name' => 'Risk 1', 'p' => 3, 'i' => 3]]],
                'montecarlo' => ['activities' => [['id' => 'A', 'name' => 'Activity', 'optimistic' => 2, 'likely' => 4,
                    'pessimistic' => 8]]],
                'makebuy' => ['quantity' => 100, 'make' => ['fixed' => 10000, 'unit' => 20],
                    'buy' => ['fixed' => 0, 'unit' => 60]],
                'vendors' => ['criteria' => [['name' => 'Price', 'weight' => 5], ['name' => 'Quality', 'weight' => 3]],
                    'vendors' => [['name' => 'Vendor A', 'scores' => [3, 3]], ['name' => 'Vendor B', 'scores' => [3, 3]]]],
                'form' => ['sections' => [['title' => 'Section 1', 'words' => 5]]],
                'stakeholders' => ['people' => [['name' => 'Stakeholder 1', 'power' => 5, 'interest' => 5]]],
                'change' => ['base' => ['days' => 100, 'cost' => 100000],
                    'requests' => [['name' => 'Request 1', 'days' => 2, 'cost' => 1000]]],
            ];
            return json_encode($head + ($more[$kind] ?? []));
        }
        if (in_array($kind, plan_model::KINDS, true)) {
            $list = $kind === 'wbs' ? 'items' : 'activities';
            return json_encode(['schema' => plan_model::SCHEMA, 'kind' => $kind, $list => []]);
        }
        return json_encode(['schema' => uml_model::SCHEMA, 'kind' => $kind, 'elements' => [], 'relations' => []]);
    }

    /**
     * The options of the comparison, from the fields of a question.
     *
     * @param object $question with synonyms, forbidden and the weights
     * @return array
     */
    public static function options(object $question): array {
        return [
            'weights' => [
                'element' => (int)$question->elementweight,
                'relation' => (int)$question->relationweight,
                'member' => (int)$question->memberweight,
            ],
            'penalty' => (int)$question->penaltyweight,
            'accept' => self::parse_synonyms((string)$question->synonyms) ?? [],
            'forbidden' => self::lines((string)$question->forbidden),
        ];
    }

    /**
     * The asked columns of a cpm question.
     *
     * @param object $question
     * @return string[]
     */
    public static function columns(object $question): array {
        $columns = explode(',', (string)($question->cpmcolumns ?? ''));
        $columns = array_values(array_intersect(plan_check::COLUMNS, $columns));
        return $columns ?: plan_check::COLUMNS;
    }

    /**
     * The correct answers of a cpm question.
     *
     * @param object $question
     * @return string JSON {duration, rows}
     */
    public static function cpm_solution(object $question): string {
        $result = plan_cpm::schedule(self::diagram($question->referencediagram, 'schedule')->activities);
        $rows = [];
        foreach ($result['rows'] as $id => $row) {
            $rows[$id] = array_intersect_key($row, array_flip(self::columns($question)));
        }
        return json_encode(['duration' => $result['duration'], 'rows' => (object)$rows]);
    }

    /**
     * The decoded answers of a cpm response, when at least one thing is filled in.
     *
     * @param mixed $json
     * @return \stdClass|null
     */
    public static function cpm_answer($json): ?\stdClass {
        $answer = is_string($json) && strlen($json) <= plan_model::LIMITS['bytes'] ? json_decode($json) : null;
        if (!is_object($answer)) {
            return null;
        }
        $filled = isset($answer->duration);
        foreach ((array)($answer->rows ?? []) as $row) {
            $filled = $filled || (is_object($row) && array_filter((array)$row, fn($v) => $v !== null && $v !== false));
        }
        return $filled ? $answer : null;
    }

    /**
     * The correct response of an earned value question: the exercise with the asked numbers filled in.
     *
     * @param object $question
     * @return string JSON
     */
    public static function evm_solution(object $question): string {
        $reference = json_decode(json_encode(self::diagram($question->referencediagram, 'evm')), true);
        $result = process_evm::compute($reference);
        $keys = $reference['ask'] ?? ['cv', 'sv', 'cpi', 'spi', 'eac'];
        $values = array_filter(array_intersect_key($result, array_flip($keys)), fn($value) => $value !== null);
        return json_encode(['answer' => (object)$values] + $reference);
    }

    /**
     * The correct response of a question of risks or procurement: the exercise with the asked values filled in.
     *
     * @param object $question
     * @return string JSON
     */
    public static function risk_solution(object $question): string {
        $reference = json_decode(json_encode(self::diagram($question->referencediagram)), true);
        $kind = $reference['kind'];
        $keys = $reference['ask'] ?? process_model::ASK_OF_KIND[$kind];
        if ($kind === 'risk') {
            $result = process_risk::assess($reference);
            $values = ['score' => array_column($result['rows'], 'score'), 'level' => array_column($result['rows'], 'level'),
                'emv' => array_column($result['rows'], 'emv'), 'total' => $result['total'], 'top' => $result['top']];
        } else if ($kind === 'montecarlo') {
            $values = process_risk::simulate($reference);
        } else if ($kind === 'makebuy') {
            $values = process_procure::make_buy($reference);
        } else if ($kind === 'stakeholders') {
            $result = process_govern::grid($reference);
            $values = ['quadrant' => array_column($result['rows'], 'quadrant'), 'closely' => $result['closely'],
                'top' => $result['top']];
        } else if ($kind === 'change') {
            $values = process_govern::impact($reference);
        } else {
            $result = process_procure::rate($reference);
            $values = ['totals' => $result['totals'], 'best' => $result['best']];
        }
        $answer = array_filter(array_intersect_key($values, array_flip($keys)), fn($value) => $value !== null);
        return json_encode(['answer' => (object)$answer] + $reference);
    }

    /**
     * The correct response of a question whose answer is a list of values worked out.
     *
     * @param object $question
     * @return string JSON
     */
    public static function answer_solution(object $question): string {
        return $question->checktype === self::RISK ? self::risk_solution($question) : self::evm_solution($question);
    }

    /**
     * Is the answer of the check a list of values worked out (earned value, risks and procurement)?
     *
     * @param string $checktype
     * @return bool
     */
    public static function is_values(string $checktype): bool {
        return in_array($checktype, [self::EVM, self::RISK], true);
    }

    /**
     * Grade a response.
     *
     * @param object $question with checktype, referencediagram, startdiagram and the options
     * @param mixed $answer JSON text of the diagram of the student, or of the numbers of a cpm question
     * @return array|null the result of the check (fraction times 1000, result, ...), null when it cannot be graded
     */
    public static function grade(object $question, $answer): ?array {
        $reference = self::diagram($question->referencediagram);
        if ($question->checktype === self::FIND) {
            $faulty = $reference ? self::diagram($question->startdiagram, $reference->kind) : null;
            $marks = find_rows::marks($answer);
            return $faulty && $marks ? find_rows::grade($reference, $faulty, $marks, (int)$question->penaltyweight) : null;
        }
        if ($question->checktype === self::CPM) {
            $filled = $reference ? self::cpm_answer($answer) : null;
            return $filled ? plan_check::grade_cpm($reference, $filled, self::columns($question)) : null;
        }
        $given = $reference ? self::diagram($answer, $reference->kind) : null;
        if (!$given) {
            return null;
        }
        $start = self::diagram($question->startdiagram, $reference->kind);
        if (self::is_process($question->checktype)) {
            return self::grade_process($question->checktype, $reference, $given);
        }
        $options = self::options($question);
        if ($question->checktype === self::GANTT) {
            $options = ['target' => (int)$question->targetdays, 'budget' => (int)$question->budget];
            return $start ? plan_check::grade_gantt($start, $given, $options) : null;
        }
        if ($question->checktype === self::WBS) {
            $options = ['weight' => $options['weights']['element'], 'penalty' => $options['penalty'],
                'accept' => $options['accept']];
            return plan_check::grade_wbs($reference, $given, $start, $options);
        }
        if ($question->checktype === self::ERRORS) {
            return $start ? uml_canon::grade_errors($reference, $start, $given, $options) : null;
        }
        return uml_canon::grade_match($reference, $given, $start, $options);
    }

    /**
     * Grade a process exercise.
     *
     * @param string $checktype
     * @param \stdClass $reference
     * @param \stdClass $given of the same kind
     * @return array|null
     */
    private static function grade_process(string $checktype, \stdClass $reference, \stdClass $given): ?array {
        $reference = json_decode(json_encode($reference), true);
        $given = json_decode(json_encode($given), true);
        if ($checktype === self::CARDS) {
            return process_check::grade_cards($reference, $given);
        }
        if ($checktype === self::SCRUM) {
            return process_check::grade_scrum($reference, $given);
        }
        if ($checktype === self::EVM) {
            return process_check::grade_evm($reference, $given);
        }
        if ($checktype === self::RISK) {
            return process_check::grade_risk($reference, $given);
        }
        return process_check::grade_doc($reference, $given);
    }
}
