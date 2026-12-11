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

namespace qtype_projectlab;

defined('MOODLE_INTERNAL') || die();

global $CFG;

require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/projectlab/tests/helper.php');
require_once($CFG->dirroot . '/question/type/edit_question_form.php');
require_once($CFG->dirroot . '/question/type/projectlab/edit_projectlab_form.php');
require_once($CFG->dirroot . '/question/type/projectlab/tests/helper.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

use qtype_projectlab\local\checker;

/**
 * Saving, the editing form and the course backup.
 *
 * @package    qtype_projectlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_projectlab
 * @covers     \qtype_projectlab_edit_form
 * @covers     \backup_qtype_projectlab_plugin
 * @covers     \restore_qtype_projectlab_plugin
 */
final class questiontype_test extends \advanced_testcase {
    /**
     * A course with a quiz that has one question of each check.
     *
     * @return array [\stdClass $course, \question_definition[] $questions]
     */
    private function make_quiz(): array {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $quiz = $generator->get_plugin_generator('mod_quiz')->create_instance(['course' => $course->id]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category(['contextid' => \context_module::instance($quiz->cmid)->id]);
        $created = [];
        $all = ['match', 'errors', 'wbs', 'cpm', 'gantt', 'cards', 'scrum', 'story', 'evm', 'risk', 'form', 'stakeholders'];
        foreach ($all as $which) {
            $question = $questions->create_question('projectlab', $which, ['category' => $category->id]);
            quiz_add_quiz_question($question->id, $quiz);
            $created[$which] = \question_bank::load_question($question->id);
        }
        return [$course, $created];
    }

    /**
     * The fields are stored and loaded again.
     */
    public function test_save_and_load(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [, $questions] = $this->make_quiz();
        $helper = new \qtype_projectlab_test_helper();
        foreach ($questions as $which => $question) {
            $form = $helper->{"get_projectlab_question_form_data_{$which}"}();
            foreach (array_slice($question->qtype->extra_question_fields(), 1) as $field) {
                $this->assertEquals($form->$field, $question->$field, "{$which} {$field}");
            }
        }
    }

    /**
     * What the form refuses.
     */
    public function test_validation(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->get_plugin_generator('mod_quiz')->create_instance(['course' => $course->id]);
        $context = \context_module::instance($quiz->cmid);
        $category = $this->getDataGenerator()->get_plugin_generator('core_question')
            ->create_question_category(['contextid' => $context->id]);
        $category = $DB->get_record('question_categories', ['id' => $category->id]);
        $question = (object)['category' => $category->id, 'contextid' => $context->id, 'qtype' => 'projectlab',
            'createdby' => 2, 'modifiedby' => 2, 'formoptions' => (object)['canmove' => false, 'cansaveasnew' => false,
                'canedit' => true, 'repeatelements' => true]];
        $form = new \qtype_projectlab_edit_form(
            new \moodle_url('/'),
            $question,
            $category,
            new \core_question\local\bank\question_edit_contexts($context),
            true
        );
        $helper = new \qtype_projectlab_test_helper();
        $errors = function (array $changes) use ($form, $helper, $category, $context): array {
            $data = (array)$helper->get_projectlab_question_form_data_errors();
            $data['category'] = $category->id . ',' . $context->id;
            return array_keys(array_intersect_key(
                $form->validation(array_merge($data, $changes), []),
                array_flip(['diagramkind', 'referencediagram', 'startdiagram', 'synonyms', 'targetdays', 'budget', 'columns'])
            ));
        };
        $reference = json_encode(\qtype_projectlab_test_helper::reference());

        $this->assertSame([], $errors([]));
        $this->assertSame([], $errors(['checktype' => 'uml_match', 'startdiagram' => '']));
        $this->assertSame(['referencediagram'], $errors(['referencediagram' => '']));
        $this->assertSame(['referencediagram'], $errors(['referencediagram' => '{']));
        $this->assertSame(['referencediagram', 'startdiagram'], $errors(['diagramkind' => 'usecase']));
        $this->assertSame(['diagramkind'], $errors(['diagramkind' => 'wbs']));
        $this->assertSame(['startdiagram'], $errors(['startdiagram' => '']));
        // No errors to find, or nothing left to draw.
        $this->assertSame(['startdiagram'], $errors(['startdiagram' => $reference]));
        $this->assertSame(['startdiagram'], $errors(['checktype' => 'uml_match', 'startdiagram' => $reference]));
        $this->assertSame(['referencediagram'], $errors(['forbidden' => 'Book']));
        $this->assertSame(['synonyms'], $errors(['synonyms' => 'Book']));

        // The checks of plans.
        $plan = function (string $which, array $changes) use ($errors, $helper): array {
            $data = (array)$helper->{"get_projectlab_question_form_data_{$which}"}();
            unset($data['category']);
            return $errors($changes + $data);
        };
        $this->assertSame([], $plan('wbs', []));
        $this->assertSame(['referencediagram'], $plan('wbs', ['referencediagram' => checker::blank('wbs')]));
        $this->assertSame([], $plan('cpm', ['columns' => ['es' => 1]]));
        $this->assertSame(['columns'], $plan('cpm', ['columns' => ['es' => 0]]));
        $this->assertSame(['diagramkind'], $plan('cpm', ['diagramkind' => 'class']));
        $this->assertSame([], $plan('gantt', []));
        $this->assertSame([], $plan('gantt', ['budget' => '']));
        $this->assertSame(['targetdays'], $plan('gantt', ['targetdays' => 'x']));
        // Nothing to do, and a solution that does not reach the target.
        $this->assertSame(['startdiagram'], $plan('gantt', ['targetdays' => '7']));
        $this->assertSame(['referencediagram'], $plan('gantt', ['targetdays' => '5']));

        // The checks of processes.
        $this->assertSame([], $plan('cards', []));
        $this->assertSame(['diagramkind'], $plan('cards', ['diagramkind' => 'scrum']));
        $this->assertSame(['referencediagram'], $plan('cards', ['referencediagram' => checker::blank('sort')]));
        $this->assertSame([], $plan('scrum', []));
        $nogoal = (array)json_decode($helper->get_projectlab_question_form_data_scrum()->referencediagram);
        unset($nogoal['goal']);
        $this->assertSame(['referencediagram'], $plan('scrum', ['referencediagram' => json_encode($nogoal)]));
        $this->assertSame([], $plan('story', []));
        $this->assertSame(['referencediagram'], $plan('story', ['referencediagram' => checker::blank('story')]));
        $this->assertSame([], $plan('evm', []));
        $this->assertSame(['referencediagram'], $plan('evm', ['referencediagram' => checker::blank('evm')]));
        $noask = (array)json_decode($helper->get_projectlab_question_form_data_evm()->referencediagram);
        $noask['ask'] = ['tcpi'];
        $noask['periods'] = [['name' => 'A', 'pv' => 0, 'ev' => 0, 'ac' => 100000]];
        $noask['bac'] = 100000;
        $this->assertSame(['referencediagram'], $plan('evm', ['referencediagram' => json_encode($noask)]));
        $this->assertSame([], $plan('risk', []));
        // Nothing to work out: the values of money are asked, but the risks have no money.
        $nomoney = (array)json_decode($helper->get_projectlab_question_form_data_risk()->referencediagram);
        $nomoney['ask'] = ['emv', 'total'];
        $nomoney['risks'] = [['name' => 'A', 'p' => 1, 'i' => 1]];
        $this->assertSame(['referencediagram'], $plan('risk', ['referencediagram' => json_encode($nomoney)]));
        $this->assertSame([], $plan('stakeholders', []));
        // A form without any example text is not written yet.
        $bare = (array)json_decode($helper->get_projectlab_question_form_data_form()->referencediagram);
        $bare['sections'] = [['title' => 'A', 'words' => 2]];
        $this->assertSame(['referencediagram'], $plan('form', ['referencediagram' => json_encode($bare)]));
        $this->assertSame(['diagramkind'], $errors(['diagramkind' => 'story']));
    }

    /**
     * Export to Moodle XML and import give the same options.
     */
    public function test_xml(): void {
        global $CFG;
        require_once($CFG->dirroot . '/question/format/xml/format.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        [, $questions] = $this->make_quiz();
        $format = new \qformat_xml();
        foreach (['errors', 'cpm', 'gantt', 'cards', 'scrum', 'story', 'evm', 'risk', 'form', 'stakeholders'] as $which) {
            $questiondata = \question_bank::load_question_data($questions[$which]->id);
            $xml = $format->writequestion($questiondata);
            $imported = $format->readquestions(explode("\n", "<quiz>{$xml}</quiz>"));
            $this->assertCount(1, $imported);
            foreach (array_slice($questions[$which]->qtype->extra_question_fields(), 1) as $field) {
                $this->assertEquals($questiondata->options->$field, $imported[0]->$field, "{$which} {$field}");
            }
        }
    }

    /**
     * A restored course has the options of its questions.
     */
    public function test_backup_and_restore(): void {
        global $DB, $USER, $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course] = $this->make_quiz();
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $before = $DB->get_records('qtype_projectlab_options', null, 'id');

        $backup = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $backup->execute_plan();
        $file = $backup->get_results()['backup_destination'];
        $folder = 'projectlab' . random_string(8);
        $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), make_backup_temp_directory($folder));
        $backup->destroy();

        // Without the originals the restore has to make the questions anew.
        delete_course($course, false);
        $new = \restore_dbops::create_new_course('Restored', 'restored', $course->category);
        $restore = new \restore_controller(
            $folder,
            $new,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($restore->execute_precheck());
        $restore->execute_plan();
        $restore->destroy();

        $strip = fn($records) => array_values(array_map(function ($r) {
            unset($r->id, $r->questionid);
            return (array)$r;
        }, $records));
        $after = $DB->get_records('qtype_projectlab_options', null, 'id');
        $this->assertCount(12, $before);
        $this->assertEquals($strip($before), $strip($after));
    }
}
