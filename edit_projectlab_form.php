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
        $mform->addElement('select', 'checktype', get_string('checktype', 'qtype_projectlab'), [
            checker::MATCH => get_string('check_uml_match', 'qtype_projectlab'),
            checker::ERRORS => get_string('check_uml_errors', 'qtype_projectlab'),
        ]);
        $mform->addHelpButton('checktype', 'checktype', 'qtype_projectlab');
        $kinds = [];
        foreach (array_keys(uml_model::TYPES) as $kind) {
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
                'relationweight', 'memberweight', 'penaltyweight'] as $field
        ) {
            if (isset($question->options->$field)) {
                $question->$field = $question->options->$field;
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

        $diagrams = [];
        foreach (['referencediagram', 'startdiagram'] as $field) {
            $json = trim((string)($fromform[$field] ?? ''));
            if ($json === '') {
                continue;
            }
            [$model, $codes] = uml_model::parse($json);
            if (!$model) {
                $errors[$field] = get_string('error_diagram', 'qtype_projectlab', implode(', ', $codes));
            } else if ($model->kind !== ($fromform['diagramkind'] ?? '')) {
                $errors[$field] = get_string('error_kind', 'qtype_projectlab');
            } else {
                $diagrams[$field] = $model;
            }
        }
        $reference = $diagrams['referencediagram'] ?? null;
        if (!isset($errors['referencediagram']) && (!$reference || !$reference->elements)) {
            $errors['referencediagram'] = get_string('error_noreference', 'qtype_projectlab');
        }
        if (checker::parse_synonyms((string)($fromform['synonyms'] ?? '')) === null) {
            $errors['synonyms'] = get_string('error_synonyms', 'qtype_projectlab');
        }
        $matcherrors = ($fromform['checktype'] ?? '') === checker::ERRORS;
        if ($matcherrors && !isset($diagrams['startdiagram']) && !isset($errors['startdiagram'])) {
            $errors['startdiagram'] = get_string('error_nofaulty', 'qtype_projectlab');
        }
        if ($errors) {
            return $errors;
        }

        // The correct diagram must earn the full mark, and the starting one must leave something to do.
        $question = (object)$fromform;
        $question->startdiagram = trim((string)($fromform['startdiagram'] ?? ''));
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
     * Question type identifier.
     *
     * @return string
     */
    public function qtype(): string {
        return 'projectlab';
    }
}
