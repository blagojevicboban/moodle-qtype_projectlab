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
 * Editing form for ProjectLab questions.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_projectlab\local\checker;
use qtype_projectlab\local\engine\find_rows;
use qtype_projectlab\local\engine\plan_check;
use qtype_projectlab\local\engine\plan_model;
use qtype_projectlab\local\engine\process_model;
use qtype_projectlab\local\engine\uml_model;

/**
 * The teacher draws the correct diagram and, when there is one, the diagram the students start from.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_projectlab_edit_form extends question_edit_form {
    /**
     * Add the ProjectLab fields.
     *
     * @param MoodleQuickForm $mform
     */
    protected function definition_inner($mform) {
        global $PAGE;

        $mform->addElement('header', 'checkheader', get_string('checkheader', 'qtype_projectlab'));
        $mform->setExpanded('checkheader');
        $checks = [];
        foreach (checker::CHECKS as $check) {
            $checks[$check] = get_string('check_' . $check, 'qtype_projectlab');
        }
        $mform->addElement('select', 'checktype', get_string('checktype', 'qtype_projectlab'), $checks);
        $mform->addHelpButton('checktype', 'checktype', 'qtype_projectlab');
        $kinds = [];
        $others = array_merge(...array_values(checker::KINDS));
        foreach (array_unique(array_merge(array_keys(uml_model::TYPES), $others)) as $kind) {
            $kinds[$kind] = get_string('kind_' . $kind, 'qtype_projectlab');
        }
        $mform->addElement('select', 'diagramkind', get_string('diagramkind', 'qtype_projectlab'), $kinds);

        foreach (['referencediagram', 'startdiagram'] as $field) {
            $mform->addElement('header', $field . 'header', get_string($field, 'qtype_projectlab'));
            $mform->setExpanded($field . 'header');
            $mform->addElement('static', $field . 'editor', '', html_writer::div('', 'qtype-projectlab-diagram', [
                'id' => 'qtype-projectlab-' . $field, 'data-label' => get_string($field, 'qtype_projectlab')]));
            $mform->addElement(
                'textarea',
                $field,
                get_string($field . 'json', 'qtype_projectlab'),
                ['rows' => 4, 'cols' => 80, 'class' => 'font-monospace', 'spellcheck' => 'false']
            );
            $mform->setType($field, PARAM_RAW);
            $mform->addHelpButton($field, $field, 'qtype_projectlab');
        }
        $mform->addElement('static', 'copyreference', '', html_writer::tag(
            'button',
            get_string('copyreference', 'qtype_projectlab'),
            ['type' => 'button', 'class' => 'btn btn-secondary', 'data-projectlab-copy' => '1']
        ));
        $PAGE->requires->js_call_amd('qtype_projectlab/embed', 'form');

        $columns = [];
        foreach (plan_check::COLUMNS as $column) {
            $columns[] = $mform->createElement('advcheckbox', $column, '', get_string('col_' . $column, 'filter_projectlab'));
            $mform->setDefault("columns[{$column}]", 1);
        }
        $mform->addGroup($columns, 'columns', get_string('columns', 'qtype_projectlab'), ' ');
        $mform->addHelpButton('columns', 'columns', 'qtype_projectlab');
        $mform->hideIf('columns', 'checktype', 'neq', checker::CPM);
        foreach (['targetdays' => '', 'budget' => ''] as $field => $default) {
            $mform->addElement('text', $field, get_string($field, 'qtype_projectlab'), ['size' => 8]);
            $mform->setType($field, PARAM_RAW_TRIMMED);
            $mform->setDefault($field, $default);
            $mform->addHelpButton($field, $field, 'qtype_projectlab');
            $mform->hideIf($field, 'checktype', 'neq', checker::GANTT);
        }

        $mform->addElement('header', 'gradingheader', get_string('gradingheader', 'qtype_projectlab'));
        $mform->setExpanded('gradingheader');
        $mform->addElement('textarea', 'synonyms', get_string('synonyms', 'qtype_projectlab'), ['rows' => 4, 'cols' => 60]);
        $mform->setType('synonyms', PARAM_TEXT);
        $mform->addHelpButton('synonyms', 'synonyms', 'qtype_projectlab');
        $mform->addElement('textarea', 'forbidden', get_string('forbidden', 'qtype_projectlab'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('forbidden', PARAM_TEXT);
        $mform->addHelpButton('forbidden', 'forbidden', 'qtype_projectlab');
        $weights = array_combine(range(0, 10), range(0, 10));
        foreach (['elementweight' => 2, 'relationweight' => 2, 'memberweight' => 1] as $field => $default) {
            $mform->addElement('select', $field, get_string($field, 'qtype_projectlab'), $weights);
            $mform->setDefault($field, $default);
        }
        $penalties = [];
        foreach (range(0, 1000, 250) as $penalty) {
            $penalties[$penalty] = ($penalty / 10) . '%';
        }
        $mform->addElement('select', 'penaltyweight', get_string('penaltyweight', 'qtype_projectlab'), $penalties);
        $mform->setDefault('penaltyweight', 500);
        $mform->addHelpButton('penaltyweight', 'penaltyweight', 'qtype_projectlab');

        // Fields that a check does not use.
        $process = [checker::CARDS, checker::SCRUM, checker::DOC, checker::EVM, checker::RISK];
        $find = [checker::FIND];
        $uml = array_merge([checker::WBS, checker::CPM, checker::GANTT], $process, $find);
        foreach (['relationweight', 'memberweight', 'forbidden'] as $field) {
            $mform->hideIf($field, 'checktype', 'in', $uml);
        }
        foreach (['synonyms', 'elementweight', 'penaltyweight'] as $field) {
            $hidden = array_merge([checker::CPM, checker::GANTT], $process, $field === 'penaltyweight' ? [] : $find);
            $mform->hideIf($field, 'checktype', 'in', $hidden);
        }
        foreach (['startdiagram', 'startdiagrameditor', 'copyreference'] as $field) {
            $mform->hideIf($field, 'checktype', 'in', array_merge([checker::CPM], $process));
        }
    }

    /**
     * Fill the fields from the stored options.
     *
     * @param stdClass $question
     * @return stdClass
     */
    protected function data_preprocessing($question) {
        $question = parent::data_preprocessing($question);
        foreach (
            ['checktype', 'referencediagram', 'startdiagram', 'synonyms', 'forbidden', 'elementweight',
                'relationweight', 'memberweight', 'penaltyweight', 'targetdays', 'budget'] as $field
        ) {
            if (isset($question->options->$field)) {
                $question->$field = $question->options->$field;
            }
        }
        if (($question->checktype ?? '') !== checker::GANTT) {
            $question->targetdays = '';
            $question->budget = '';
        } else if ((int)($question->budget ?? -1) < 0) {
            $question->budget = '';
        }
        if (!empty($question->options->cpmcolumns)) {
            $chosen = explode(',', $question->options->cpmcolumns);
            foreach (plan_check::COLUMNS as $column) {
                $question->columns[$column] = (int)in_array($column, $chosen, true);
            }
        }
        $reference = checker::diagram($question->referencediagram ?? null);
        if ($reference) {
            $question->diagramkind = $reference->kind;
        }
        return $question;
    }

    /**
     * Check the diagrams, the synonyms and that there is something to earn.
     *
     * @param array $fromform
     * @param array $files
     * @return array errors by field
     */
    public function validation($fromform, $files) {
        $errors = parent::validation($fromform, $files);

        $check = $fromform['checktype'] ?? '';
        $kind = (string)($fromform['diagramkind'] ?? '');
        $needed = checker::KINDS[$check] ?? array_keys(uml_model::TYPES);
        if (!in_array($kind, $needed, true)) {
            $errors['diagramkind'] = get_string('error_checkkind', 'qtype_projectlab');
            return $errors;
        }
        if ($check === checker::CPM || checker::is_process($check)) {
            // There is no starting diagram.
            $fromform['startdiagram'] = '';
        }

        $diagrams = [];
        foreach (['referencediagram', 'startdiagram'] as $field) {
            $json = trim((string)($fromform[$field] ?? ''));
            if ($json === '') {
                continue;
            }
            [$model, $codes] = checker::parse($json);
            if (!$model) {
                $errors[$field] = get_string('error_diagram', 'qtype_projectlab', implode(', ', $codes));
            } else if ($model->kind !== ($fromform['diagramkind'] ?? '')) {
                $errors[$field] = get_string('error_kind', 'qtype_projectlab');
            } else {
                $diagrams[$field] = $model;
            }
        }
        $reference = $diagrams['referencediagram'] ?? null;
        if (!isset($errors['referencediagram']) && (!$reference || !self::filled($reference))) {
            $errors['referencediagram'] = get_string('error_noreference', 'qtype_projectlab');
        }
        if (checker::parse_synonyms((string)($fromform['synonyms'] ?? '')) === null) {
            $errors['synonyms'] = get_string('error_synonyms', 'qtype_projectlab');
        }
        $matcherrors = $check === checker::ERRORS;
        if ($matcherrors && !isset($diagrams['startdiagram']) && !isset($errors['startdiagram'])) {
            $errors['startdiagram'] = get_string('error_nofaulty', 'qtype_projectlab');
        }
        if ($check === checker::FIND && !isset($diagrams['startdiagram']) && !isset($errors['startdiagram'])) {
            $errors['startdiagram'] = get_string('error_nofaulty', 'qtype_projectlab');
        }
        if ($check === checker::GANTT) {
            if (!isset($diagrams['startdiagram']) && !isset($errors['startdiagram'])) {
                $errors['startdiagram'] = get_string('error_noproblem', 'qtype_projectlab');
            }
            if (!preg_match('/\A[0-9]{1,4}\z/', (string)($fromform['targetdays'] ?? ''))) {
                $errors['targetdays'] = get_string('error_number', 'qtype_projectlab');
            }
            if (!preg_match('/\A[0-9]{0,9}\z/', (string)($fromform['budget'] ?? ''))) {
                $errors['budget'] = get_string('error_number', 'qtype_projectlab');
            }
        }
        if ($check === checker::CPM && !array_filter((array)($fromform['columns'] ?? []))) {
            $errors['columns'] = get_string('error_columns', 'qtype_projectlab');
        }
        if ($errors) {
            return $errors;
        }

        // The correct diagram must earn the full mark, and the starting one must leave something to do.
        $question = (object)$fromform;
        $question->startdiagram = trim((string)($fromform['startdiagram'] ?? ''));
        if ($check === checker::CPM) {
            return $errors;
        }
        if ($check === checker::FIND) {
            if (!find_rows::defects($reference, $diagrams['startdiagram'])) {
                $errors['startdiagram'] = get_string('error_nodefects', 'qtype_projectlab');
            }
            return $errors;
        }
        if (checker::is_process($check)) {
            $error = self::process_error($question, $reference);
            if ($error !== null) {
                $errors['referencediagram'] = get_string($error, 'qtype_projectlab');
            }
            return $errors;
        }
        if ($check === checker::GANTT) {
            $question->budget = (string)$question->budget === '' ? -1 : (int)$question->budget;
            $full = checker::grade($question, $question->referencediagram);
            $start = checker::grade($question, $question->startdiagram);
            if (!in_array(false, $start['met'], true)) {
                $errors['startdiagram'] = get_string('error_nothingtodo', 'qtype_projectlab');
            } else if ($full['fraction'] < 1000) {
                $errors['referencediagram'] = get_string('error_notsolved', 'qtype_projectlab');
            }
            return $errors;
        }
        $full = checker::grade($question, $question->referencediagram);
        if ($matcherrors) {
            // Finding errors does not take marks for forbidden names, so look for them in the comparison itself.
            if (!$full['defects']) {
                $errors['startdiagram'] = get_string('error_nodefects', 'qtype_projectlab');
            } else if ($full['fraction'] < 1000 || $full['result']['forbidden']) {
                $errors['referencediagram'] = get_string('error_notfull', 'qtype_projectlab');
            }
        } else if ($full['fraction'] < 1000) {
            $field = $question->startdiagram === '' ? 'referencediagram' : 'startdiagram';
            $errors[$field] = get_string('error_notfull', 'qtype_projectlab');
        }
        return $errors;
    }

    /**
     * Is there anything in a diagram or plan?
     *
     * @param stdClass $model
     * @return bool
     */
    private static function filled(stdClass $model): bool {
        if (isset($model->story) || isset($model->criteria)) {
            return trim(($model->story ?? '') . ($model->criteria ?? '')) !== '';
        }
        if (isset($model->periods)) {
            // An exercise of earned value with nothing but zeros has not been written yet.
            return (bool)array_filter($model->periods, fn($p) => $p->pv || ($p->ev ?? 0) || ($p->ac ?? 0));
        }
        $content = ['risks', 'quantity', 'vendors', 'people', 'requests'];
        if (array_filter($content, fn($field) => isset($model->$field))) {
            // These cannot be valid without content.
            return true;
        }
        if (isset($model->sections)) {
            // A form is written when a section has a text to be the example.
            return (bool)array_filter($model->sections, fn($s) => trim($s->text ?? '') !== '');
        }
        return (bool)($model->elements ?? $model->items ?? $model->activities ?? $model->cards ?? []);
    }

    /**
     * What is wrong with the exercise of a process check.
     *
     * @param stdClass $question
     * @param stdClass $reference
     * @return string|null a string identifier
     */
    private static function process_error(stdClass $question, stdClass $reference): ?string {
        if (in_array($reference->schema, [process_model::SCHEMA_OF_KIND['order']], true)) {
            $sort = $reference->kind === 'sort';
            $categorised = !$sort || count(array_filter($reference->cards, fn($c) => isset($c->category)))
                === count($reference->cards);
            if (count($reference->cards) < 2 || ($sort && count($reference->categories) < 2) || !$categorised) {
                return 'error_cards';
            }
        }
        if ($reference->kind === 'scrum' && !isset($reference->goal->value) && empty($reference->goal->must)) {
            return 'error_nogoal';
        }
        $values = checker::is_values($question->checktype);
        $answer = $values ? checker::answer_solution($question) : $question->referencediagram;
        $full = checker::grade($question, $answer);
        if ($values && $full && !$full['total']) {
            return 'error_noask';
        }
        return $full && $full['fraction'] === 1000 ? null : 'error_notsolution';
    }

    /**
     * Question type identifier.
     *
     * @return string
     */
    public function qtype(): string {
        return 'projectlab';
    }
}
