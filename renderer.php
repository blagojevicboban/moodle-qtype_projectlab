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
use qtype_projectlab\local\engine\find_rows;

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
        $task = [];
        if ($question->checktype === checker::FIND) {
            // The faulty exercise is shown as it is; the student marks rows and writes why.
            $marks = [];
            foreach (find_rows::marks($answer) ?? [] as $row => $note) {
                $marks[] = ['row' => $row, 'note' => $note];
            }
            $task = ['type' => 'find', 'readonly' => (bool)$options->readonly, 'marks' => $marks];
        } else if ($question->checktype === checker::CPM) {
            // The network is given; what the student writes are the numbers.
            $shown = $question->referencediagram;
            $task = ['type' => 'cpm', 'columns' => checker::columns($question), 'readonly' => (bool)$options->readonly,
                'answer' => checker::cpm_answer($answer) ?? (object)[]];
        } else if ($question->checktype === checker::GANTT && !$options->readonly) {
            $task = ['type' => 'lock', 'start' => json_decode($question->start())];
        } else if (checker::is_process($question->checktype) && !$options->readonly) {
            $task = ['type' => 'answer'];
        }

        $output = html_writer::div($question->format_questiontext($qa), 'qtext');
        if ($question->checktype === checker::GANTT) {
            $output .= $this->requirements($question);
        }
        $label = get_string('diagramlabel', 'qtype_projectlab');
        $host = $name . '_editor';
        $output .= $this->diagram($host, $shown, $label, $options->readonly ? '' : $name, $task);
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
     * What the changed schedule of a gantt_target question has to meet.
     *
     * @param qtype_projectlab_question $question
     * @return string
     */
    protected function requirements(qtype_projectlab_question $question): string {
        $lines = [get_string('requirement_target', 'qtype_projectlab', (int)$question->targetdays),
            get_string('requirement_overload', 'qtype_projectlab')];
        if ($question->budget >= 0) {
            $lines[] = get_string('requirement_budget', 'qtype_projectlab', (int)$question->budget);
        }
        $items = array_map(fn($line) => html_writer::tag('li', $line), $lines);
        return html_writer::tag('ul', implode('', $items), ['class' => 'qtype-projectlab-requirements']);
    }

    /**
     * An element that qtype_projectlab/embed fills with the editor or the drawing of a diagram.
     *
     * @param string $id
     * @param string $json the diagram to start with
     * @param string $label accessible name
     * @param string $fieldid id of the field to write into, empty for a read-only drawing
     * @param array $task of a plan editor
     * @return string
     */
    protected function diagram(string $id, string $json, string $label, string $fieldid, array $task = []): string {
        $this->page->requires->js_call_amd('qtype_projectlab/embed', 'init', [$id, $fieldid]);
        $attributes = ['id' => $id, 'data-diagram' => $json, 'data-label' => $label];
        if ($task) {
            $attributes['data-task'] = json_encode($task);
        }
        return html_writer::div('', 'qtype-projectlab-diagram my-2', $attributes);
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
        if ($question->checktype === checker::FIND) {
            return html_writer::tag('p', get_string('feedback_find', 'qtype_projectlab', [
                'found' => $check['found'], 'defects' => $check['defects'], 'wrong' => count($check['wrong'])]));
        }
        if ($question->checktype === checker::CPM) {
            return $this->cpm_feedback($check);
        }
        if ($question->checktype === checker::GANTT) {
            return $this->gantt_feedback($question, $check);
        }
        if ($question->checktype === checker::WBS) {
            return $this->wbs_feedback($check);
        }
        if ($question->checktype === checker::CARDS) {
            return $this->cards_feedback($check);
        }
        if ($question->checktype === checker::SCRUM) {
            return $this->scrum_feedback($check);
        }
        if ($question->checktype === checker::DOC) {
            return $this->doc_feedback($check);
        }
        if (checker::is_values($question->checktype)) {
            return $this->values_feedback($check, $question->checktype === checker::EVM ? 'evm' :
                checker::VALUE_PREFIX[$question->kind()]);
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
        return $this->differences($lines);
    }

    /**
     * A list of what differs.
     *
     * @param string[] $lines already escaped
     * @return string
     */
    protected function differences(array $lines): string {
        if (!$lines) {
            return '';
        }
        $items = array_map(fn($line) => html_writer::tag('li', $line), array_slice($lines, 0, self::MAX_LISTED));
        return html_writer::tag('ul', implode('', $items), ['class' => 'qtype-projectlab-differences']);
    }

    /**
     * How many numbers of a network are right and which are not.
     *
     * @param array $check
     * @return string
     */
    protected function cpm_feedback(array $check): string {
        $lines = [];
        foreach ($check['wrong'] as $wrong) {
            [$id, $column] = array_pad(explode(' ', $wrong, 2), 2, '');
            $lines[] = $column === '' ? get_string('plan_projectduration', 'filter_projectlab')
                : get_string('feedback_wrong', 'qtype_projectlab', ['item' => s($id),
                    'aspects' => get_string('col_' . $column, 'filter_projectlab')]);
        }
        return html_writer::tag('p', get_string('feedback_cpm', 'qtype_projectlab', $check)) . $this->differences($lines);
    }

    /**
     * Which requirements the changed schedule meets.
     *
     * @param qtype_projectlab_question $question
     * @param array $check
     * @return string
     */
    protected function gantt_feedback(qtype_projectlab_question $question, array $check): string {
        if ($check['changed']) {
            return html_writer::tag('p', get_string('feedback_gantt_changed', 'qtype_projectlab'));
        }
        $values = ['duration' => $check['duration'], 'overload' => $check['overload'], 'budget' => $check['cost']];
        $lines = [];
        foreach ($check['met'] as $key => $met) {
            if ($key === 'budget' && $question->budget < 0) {
                continue;
            }
            $detail = get_string('feedback_gantt_' . $key, 'qtype_projectlab', $values[$key]);
            $lines[] = get_string($met ? 'feedback_met' : 'feedback_notmet', 'qtype_projectlab', $detail);
        }
        return $this->differences($lines);
    }

    /**
     * What differs from the correct work breakdown structure.
     *
     * @param array $check
     * @return string
     */
    protected function wbs_feedback(array $check): string {
        $lines = [];
        $missing = 0;
        foreach ($check['items'] as $item) {
            if (!$item['present']) {
                $missing++;
            } else if ($item['wrong']) {
                $aspects = array_map(fn($a) => get_string('aspect_wbs_' . $a, 'qtype_projectlab'), $item['wrong']);
                $lines[] = get_string('feedback_wrong', 'qtype_projectlab', ['item' => s($item['label']),
                    'aspects' => implode(', ', $aspects)]);
            }
        }
        foreach ($check['extras'] as $extra) {
            $lines[] = get_string('feedback_extra', 'qtype_projectlab', s($extra));
        }
        foreach ($check['rule'] as $name) {
            $lines[] = get_string('feedback_rule', 'qtype_projectlab', s($name));
        }
        if ($missing) {
            $lines[] = get_string('feedback_missing_item', 'qtype_projectlab', $missing);
        }
        return $this->differences($lines);
    }

    /**
     * How many cards are right and which are not.
     *
     * @param array $check
     * @return string
     */
    protected function cards_feedback(array $check): string {
        $lines = array_map(fn($text) => get_string('feedback_misplaced', 'qtype_projectlab', s($text)), $check['wrong']);
        return html_writer::tag('p', get_string('feedback_cpm', 'qtype_projectlab', $check)) . $this->differences($lines);
    }

    /**
     * Which rules and goals of the sprint are met.
     *
     * @param array $check
     * @return string
     */
    protected function scrum_feedback(array $check): string {
        $lines = [];
        foreach ($check['met'] as $key => $met) {
            $detail = get_string('proc_met_' . $key, 'filter_projectlab');
            $lines[] = get_string($met ? 'feedback_met' : 'feedback_notmet', 'qtype_projectlab', $detail);
        }
        return html_writer::tag('p', get_string('feedback_sprint', 'qtype_projectlab', $check)) . $this->differences($lines);
    }

    /**
     * How many numbers of an earned value, risk or procurement exercise are right and which are not.
     *
     * @param array $check
     * @param string $prefix of the strings that name the values
     * @return string
     */
    protected function values_feedback(array $check, string $prefix): string {
        $lines = array_map(fn($key) => get_string('feedback_wrong', 'qtype_projectlab', ['item' => s($key),
            'aspects' => get_string($prefix . '_' . $key, 'filter_projectlab')]), $check['wrong']);
        return html_writer::tag('p', get_string('feedback_cpm', 'qtype_projectlab', $check)) . $this->differences($lines);
    }

    /**
     * Which checks of the story pass.
     *
     * @param array $check
     * @return string
     */
    protected function doc_feedback(array $check): string {
        $lines = [];
        foreach ($check['checks'] as $key => $met) {
            if (str_starts_with($key, 'section_')) {
                $title = s($check['titles'][(int)substr($key, 8) - 1]);
                $detail = get_string('form_section', 'filter_projectlab', $title);
            } else {
                $detail = get_string('proc_check_' . $key, 'filter_projectlab');
            }
            $lines[] = get_string($met ? 'feedback_met' : 'feedback_notmet', 'qtype_projectlab', $detail);
        }
        if ($check['vague']) {
            $lines[] = get_string('proc_vague', 'filter_projectlab', s(implode(', ', $check['vague'])));
        }
        return $this->differences($lines);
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
        if ($question->checktype === checker::CPM) {
            // The numbers filled in, as the student would write them.
            $task = ['type' => 'cpm', 'columns' => checker::columns($question), 'readonly' => true,
                'answer' => json_decode(checker::cpm_solution($question))];
            return html_writer::tag('p', $label) . $this->diagram($id, $question->referencediagram, $label, '', $task);
        }
        if (checker::is_values($question->checktype)) {
            return html_writer::tag('p', $label) . $this->diagram($id, checker::answer_solution($question), $label, '');
        }
        return html_writer::tag('p', $label) . $this->diagram($id, $question->referencediagram, $label, '');
    }
}
