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
 * ProjectLab question definition class.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/question/type/questionbase.php');

use qtype_projectlab\local\checker;
use qtype_projectlab\local\engine\find_rows;
use qtype_projectlab\local\engine\plan_model;
use qtype_projectlab\local\engine\process_check;

/**
 * A ProjectLab question: the response is the diagram of the student as JSON; the server compares it.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_projectlab_question extends question_graded_automatically {
    /** @var string One of checker::CHECKS. */
    public $checktype = checker::MATCH;

    /** @var string The correct diagram. */
    public $referencediagram = '';

    /** @var string The diagram the student starts from, empty for a blank canvas. */
    public $startdiagram = '';

    /** @var string Accepted names, one "Name = other, other" per line. */
    public $synonyms = '';

    /** @var string Names that must not appear, one per line. */
    public $forbidden = '';

    /** @var int Weight of an element. */
    public $elementweight = 2;

    /** @var int Weight of a relation. */
    public $relationweight = 2;

    /** @var int Weight of an attribute or operation. */
    public $memberweight = 1;

    /** @var int Share of the weight that an extra item or a new error costs, times 1000. */
    public $penaltyweight = 500;

    /** @var string Asked columns of a cpm question, separated by commas. */
    public $cpmcolumns = '';

    /** @var int Duration a gantt_target question asks for, in working days. */
    public $targetdays = 0;

    /** @var int Largest cost of shortening of a gantt_target question, -1 for none. */
    public $budget = -1;

    /**
     * The kind of diagram or plan of the question.
     *
     * @return string one of uml_model::KINDS or plan_model::KINDS
     */
    public function kind(): string {
        return checker::diagram($this->referencediagram)->kind ?? 'class';
    }

    /**
     * The diagram the editor opens with when there is no response yet.
     *
     * @return string JSON
     */
    public function start(): string {
        // A process exercise starts from the correct one, with the solution taken out.
        if (checker::is_process($this->checktype)) {
            $reference = checker::diagram($this->referencediagram);
            return $reference ? json_encode(process_check::start_of($reference)) : checker::blank($this->kind());
        }
        return checker::diagram($this->startdiagram) ? $this->startdiagram : checker::blank($this->kind());
    }

    /**
     * Expected response variables.
     *
     * @return array
     */
    public function get_expected_data(): array {
        return ['answer' => PARAM_RAW];
    }

    /**
     * The result of the check of a response.
     *
     * @param array $response
     * @return array|null null when the response is not a diagram of the right kind
     */
    public function check(array $response): ?array {
        return checker::grade($this, $response['answer'] ?? null);
    }

    /**
     * Complete when the response is a diagram of the right kind.
     *
     * @param array $response
     * @return bool
     */
    public function is_complete_response(array $response): bool {
        if ($this->checktype === checker::FIND) {
            return (bool)find_rows::marks($response['answer'] ?? null);
        }
        if ($this->checktype === checker::CPM) {
            return checker::cpm_answer($response['answer'] ?? null) !== null;
        }
        $model = checker::diagram($response['answer'] ?? null, $this->kind());
        if ($model === null) {
            return false;
        }
        if ($this->checktype === checker::SCRUM) {
            return !empty($model->plans[0]);
        }
        if ($this->checktype === checker::DOC) {
            $texts = implode('', array_column($model->sections ?? [], 'text'));
            return trim(($model->story ?? '') . ($model->criteria ?? '') . $texts) !== '';
        }
        if (checker::is_values($this->checktype)) {
            return !empty((array)($model->answer ?? []));
        }
        return true;
    }

    /**
     * Validation message for a missing or unreadable response.
     *
     * @param array $response
     * @return string
     */
    public function get_validation_error(array $response): string {
        if ($this->is_complete_response($response)) {
            return '';
        }
        return get_string(($response['answer'] ?? '') === '' ? 'pleasedraw' : 'badresponse', 'qtype_projectlab');
    }

    /**
     * Are two responses the same?
     *
     * @param array $prevresponse
     * @param array $newresponse
     * @return bool
     */
    public function is_same_response(array $prevresponse, array $newresponse): bool {
        return question_utils::arrays_same_at_key_missing_is_blank($prevresponse, $newresponse, 'answer');
    }

    /**
     * Plain-text summary of the response: the names of the elements and the number of relations.
     *
     * @param array $response
     * @return string|null
     */
    public function summarise_response(array $response) {
        if ($this->checktype === checker::FIND) {
            $marks = find_rows::marks($response['answer'] ?? null);
            $lines = [];
            foreach ($marks ?? [] as $row => $note) {
                $lines[] = $note === '' ? $row : "{$row}: {$note}";
            }
            return $marks === null ? null : shorten_text(implode('; ', $lines), 300);
        }
        if ($this->checktype === checker::CPM) {
            $answer = checker::cpm_answer($response['answer'] ?? null);
            return $answer ? shorten_text($response['answer'], 300) : null;
        }
        $model = checker::diagram($response['answer'] ?? null);
        if (!$model) {
            return null;
        }
        if ($this->checktype === checker::CARDS) {
            $cards = array_map(fn($c) => isset($c->category) ? "{$c->text} ({$c->category})" : $c->text, $model->cards);
            return get_string('summary_plan', 'qtype_projectlab', shorten_text(implode(', ', $cards), 200));
        }
        if ($this->checktype === checker::SCRUM) {
            $plan = implode(', ', $model->plans[0] ?? []);
            return get_string('summary_plan', 'qtype_projectlab', shorten_text($plan, 200));
        }
        if ($this->checktype === checker::DOC) {
            return shorten_text(trim(($model->story ?? '') . ' ' . ($model->criteria ?? '') . ' ' .
                implode(' ', array_column($model->sections ?? [], 'text'))), 300);
        }
        if (checker::is_values($this->checktype)) {
            $pairs = [];
            foreach ((array)($model->answer ?? []) as $key => $value) {
                $pairs[] = $key . ' = ' . (is_array($value) ? json_encode($value) : $value);
            }
            return get_string('summary_plan', 'qtype_projectlab', shorten_text(implode(', ', $pairs), 200));
        }
        if ($model->schema === plan_model::SCHEMA) {
            $list = $model->kind === 'wbs' ? $model->items : $model->activities;
            return get_string('summary_plan', 'qtype_projectlab', shorten_text(implode(', ', array_column($list, 'name')), 200));
        }
        $names = implode(', ', array_column($model->elements, 'name'));
        return get_string('summary', 'qtype_projectlab', ['elements' => shorten_text($names, 200),
            'relations' => count($model->relations)]);
    }

    /**
     * The correct diagram.
     *
     * @return array|null
     */
    public function get_correct_response(): ?array {
        if ($this->checktype === checker::FIND) {
            $reference = checker::diagram($this->referencediagram);
            $faulty = $reference ? checker::diagram($this->startdiagram, $reference->kind) : null;
            $marks = $faulty ? array_map(
                fn($row) => ['row' => $row, 'note' => ''],
                find_rows::defects($reference, $faulty)
            ) : [];
            return ['answer' => json_encode(['marks' => $marks])];
        }
        if ($this->checktype === checker::CPM) {
            return ['answer' => checker::cpm_solution($this)];
        }
        if (checker::is_values($this->checktype)) {
            return ['answer' => checker::answer_solution($this)];
        }
        return ['answer' => $this->referencediagram];
    }

    /**
     * Grade the response on the server.
     *
     * @param array $response
     * @return array [fraction, question_state]
     */
    public function grade_response(array $response): array {
        $fraction = ($this->check($response)['fraction'] ?? 0) / 1000;
        return [(float)$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}
