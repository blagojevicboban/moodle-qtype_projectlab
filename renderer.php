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
 * ProjectLab question renderer class.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_projectlab\local\checker;

/**
 * Renders a ProjectLab question: the question text and the diagram editor, whose JSON goes into the answer field; in
 * review the diagram of the student, what is wrong with it and the correct one.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_projectlab_renderer extends qtype_renderer {
    /** @var int Most differences listed one by one. */
    protected const MAX_LISTED = 40;

    /**
     * The question text, the editor or the drawing, and the answer field.
     *
     * @param question_attempt $qa
     * @param question_display_options $options
     * @return string
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options): string {
        $question = $qa->get_question();
        $name = $qa->get_qt_field_name('answer');
        $answer = $qa->get_last_qt_var('answer');
        $answer = is_string($answer) ? $answer : '';
        $shown = checker::diagram($answer, $question->kind()) ? $answer : $question->start();

        $output = html_writer::div($question->format_questiontext($qa), 'qtext');
        $label = get_string('diagramlabel', 'qtype_projectlab');
        $host = $name . '_editor';
        $output .= $this->diagram($host, $shown, $label, $options->readonly ? '' : $name);
        if (!$options->readonly) {
            $field = html_writer::tag('label', get_string('answerjson', 'qtype_projectlab'), ['for' => $name]);
            $field .= html_writer::tag('textarea', s($answer), ['name' => $name, 'id' => $name, 'rows' => 4,
                'class' => 'form-control font-monospace', 'spellcheck' => 'false']);
            // The editor writes into the field; without JavaScript the field is what there is.
            $output .= html_writer::div($field, 'ablock qtype-projectlab-answer');
        }
        if ($qa->get_state() == question_state::$invalid) {
            $output .= html_writer::div($question->get_validation_error(['answer' => $answer]), 'validationerror');
        }
        return $output;
    }

    /**
     * An element that qtype_projectlab/embed fills with the editor or the drawing of a diagram.
     *
     * @param string $id
     * @param string $json the diagram to start with
     * @param string $label accessible name
     * @param string $fieldid id of the field to write into, empty for a read-only drawing
     * @return string
     */
    protected function diagram(string $id, string $json, string $label, string $fieldid): string {
        $this->page->requires->js_call_amd('qtype_projectlab/embed', 'init', [$id, $fieldid]);
        return html_writer::div('', 'qtype-projectlab-diagram my-2', ['id' => $id, 'data-diagram' => $json,
            'data-label' => $label]);
    }

    /**
     * What differs from the correct diagram: for uml_errors only the counts, for uml_match also the wrong and extra
     * items of the student.
     *
     * @param question_attempt $qa
     * @return string
     */
    public function specific_feedback(question_attempt $qa): string {
        $question = $qa->get_question();
        $check = $question->check($qa->get_last_qt_data());
        if (!$check) {
            return '';
        }
        if ($question->checktype === checker::ERRORS) {
            return html_writer::tag('p', get_string('feedback_errors', 'qtype_projectlab', [
                'fixed' => $check['fixed'], 'defects' => $check['defects'], 'added' => $check['added']]));
        }
        $result = $check['result'];
        $lines = [];
        $missing = [];
        foreach ($result['items'] as $item) {
            if (!$item['present']) {
                $missing[$item['group']] = ($missing[$item['group']] ?? 0) + 1;
            } else if ($item['wrong']) {
                $aspects = array_map(fn($a) => get_string('aspect_' . $a, 'qtype_projectlab'), $item['wrong']);
                $lines[] = get_string('feedback_wrong', 'qtype_projectlab', ['item' => s($item['label']),
                    'aspects' => implode(', ', $aspects)]);
            }
        }
        foreach ($result['extras'] as $extra) {
            $lines[] = get_string('feedback_extra', 'qtype_projectlab', s($extra['label']));
        }
        foreach ($missing as $group => $count) {
            $lines[] = get_string('feedback_missing_' . $group, 'qtype_projectlab', $count);
        }
        if ($result['forbidden']) {
            $lines[] = get_string('feedback_forbidden', 'qtype_projectlab', $result['forbidden']);
        }
        if (!$lines) {
            return '';
        }
        $items = array_map(fn($line) => html_writer::tag('li', $line), array_slice($lines, 0, self::MAX_LISTED));
        return html_writer::tag('ul', implode('', $items), ['class' => 'qtype-projectlab-differences']);
    }

    /**
     * The correct diagram.
     *
     * @param question_attempt $qa
     * @return string
     */
    public function correct_response(question_attempt $qa): string {
        $question = $qa->get_question();
        if (!checker::diagram($question->referencediagram)) {
            return '';
        }
        $label = get_string('correctdiagram', 'qtype_projectlab');
        $id = $qa->get_qt_field_name('answer') . '_correct';
        return html_writer::tag('p', $label) . $this->diagram($id, $question->referencediagram, $label, '');
    }
}
