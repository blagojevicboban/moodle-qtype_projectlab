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

use qtype_projectlab\local\checker;

defined('MOODLE_INTERNAL') || die();

global $CFG;

require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/projectlab/tests/helper.php');

/**
 * Grading and the question engine.
 *
 * @package    qtype_projectlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_projectlab_question
 * @covers     \qtype_projectlab_renderer
 * @covers     \qtype_projectlab\local\checker
 */
final class question_test extends \qbehaviour_walkthrough_test_base {
    /**
     * A diagram as the response.
     *
     * @param array $model
     * @return array
     */
    private static function response(array $model): array {
        return ['answer' => json_encode($model)];
    }

    /**
     * Drawing: the full mark for the diagram, a synonym included, and a part for a part.
     */
    public function test_match(): void {
        $question = \test_question_maker::make_question('projectlab', 'match');
        $full = \qtype_projectlab_test_helper::reference();
        $this->assertSame([1.0, \question_state::$gradedright], $question->grade_response(self::response($full)));
        $full['elements'][1]['name'] = 'exemplar';
        $this->assertSame(1.0, $question->grade_response(self::response($full))[0]);
        $full['relations'] = [];
        // Elements 2 and 2, member 1, the relation 2 is missing: 5 of 7.
        $this->assertSame(0.714, $question->grade_response(self::response($full))[0]);

        $this->assertSame('class', $question->kind());
        $this->assertSame(checker::blank('class'), $question->start());
        $this->assertFalse($question->is_complete_response([]));
        $this->assertFalse($question->is_complete_response(['answer' => '{']));
        $this->assertFalse($question->is_complete_response(['answer' => checker::blank('usecase')]));
        $this->assertTrue($question->is_complete_response(['answer' => checker::blank('class')]));
        $this->assertSame([0.0, \question_state::$gradedwrong], $question->grade_response(['answer' => '{']));
        $this->assertSame($question->referencediagram, $question->get_correct_response()['answer']);
        $this->assertStringContainsString('Book', $question->summarise_response(self::response($full)));
    }

    /**
     * Finding errors: nothing for the faulty diagram as it is, the full mark for the corrected one.
     */
    public function test_errors(): void {
        $question = \test_question_maker::make_question('projectlab', 'errors');
        $this->assertSame(0.0, $question->grade_response(['answer' => $question->start()])[0]);
        $right = self::response(\qtype_projectlab_test_helper::reference());
        $this->assertSame(1.0, $question->grade_response($right)[0]);
        $this->assertSame(1, $question->check($right)['defects']);
    }

    /**
     * A work breakdown structure: synonyms count, a missing item costs.
     */
    public function test_wbs(): void {
        $question = \test_question_maker::make_question('projectlab', 'wbs');
        $model = \qtype_projectlab_test_helper::structure();
        $model['items'][2]['name'] = 'planning';
        $this->assertSame(1.0, $question->grade_response(self::response($model))[0]);
        array_pop($model['items']);
        $this->assertSame(0.5, $question->grade_response(self::response($model))[0]);
        $this->assertSame('wbs', $question->kind());
        $this->assertSame(checker::blank('wbs'), $question->start());
        $this->assertTrue($question->is_complete_response(['answer' => checker::blank('wbs')]));
        $this->assertFalse($question->is_complete_response(['answer' => checker::blank('schedule')]));
        $this->assertStringContainsString('Analysis', $question->summarise_response(self::response($model)));
    }

    /**
     * The numbers of a network: nothing filled in is no response; the correct response gets the full mark.
     */
    public function test_cpm(): void {
        $question = \test_question_maker::make_question('projectlab', 'cpm');
        $this->assertFalse($question->is_complete_response([]));
        $this->assertFalse($question->is_complete_response(['answer' => '{"rows":{"A":{"critical":false}}}']));
        $this->assertNull($question->summarise_response(['answer' => '']));
        $correct = $question->get_correct_response();
        $this->assertTrue($question->is_complete_response($correct));
        $this->assertSame(1.0, $question->grade_response($correct)[0]);
        // The duration of the project and three columns of three activities.
        $this->assertSame(10, $question->check($correct)['total']);
        $this->assertSame(0.1, $question->grade_response(['answer' => '{"duration":7}'])[0]);
    }

    /**
     * Meeting a target: nothing for the schedule as it is, nothing for changing more than allowed.
     */
    public function test_gantt(): void {
        $question = \test_question_maker::make_question('projectlab', 'gantt');
        $this->assertSame(0.0, $question->grade_response(['answer' => $question->start()])[0]);
        $right = \qtype_projectlab_test_helper::solution();
        $this->assertSame(1.0, $question->grade_response(self::response($right))[0]);
        // Two days shorter costs 400, above the budget of 200.
        $right['activities'][1]['duration'] = 3;
        $this->assertSame(0.0, $question->grade_response(self::response($right))[0]);
        unset($right['activities'][2]['after']);
        $this->assertTrue($question->check(self::response($right))['changed']);
    }

    /**
     * The texts of synonyms and forbidden names.
     */
    public function test_lines(): void {
        $this->assertSame(['Copy' => ['Exemplar', 'Item', 'Piece']], checker::parse_synonyms(
            "Copy = Exemplar, Item\n\n Copy=Piece "
        ));
        $this->assertNull(checker::parse_synonyms('Copy'));
        $this->assertNull(checker::parse_synonyms('= x'));
        $this->assertSame(['a', 'b'], checker::lines(" a \r\n\r\nb\n"));
    }

    /**
     * One attempt: the editor and its field, then the mark, the differences and the correct diagram.
     */
    public function test_walkthrough(): void {
        $question = \test_question_maker::make_question('projectlab', 'match');
        $this->start_attempt_at_question($question, 'deferredfeedback', 1);
        $this->check_current_output(
            new \question_pattern_expectation('/class="qtype-projectlab-diagram[^>]+data-diagram=/'),
            new \question_pattern_expectation('/<textarea[^>]+name="[^"]*answer"/')
        );
        $model = \qtype_projectlab_test_helper::reference();
        $model['relations'][0]['type'] = 'aggregation';
        $this->process_submission(self::response($model));
        $this->check_current_state(\question_state::$complete);
        $this->finish();
        $this->check_current_state(\question_state::$gradedpartial);
        $this->check_current_output(
            new \question_pattern_expectation('/Book - Copy: wrong type/'),
            new \question_pattern_expectation('/The correct diagram/')
        );
        $this->assertStringNotContainsString('<textarea', $this->currentoutput);
    }

    /**
     * An attempt at each check of plans: the editor, the mark, the feedback and the correct answer.
     */
    public function test_plan_walkthroughs(): void {
        $cases = [
            'wbs' => [['answer' => json_encode(['schema' => 'projectlab-plan-v1', 'kind' => 'wbs',
                'items' => [['id' => 'p', 'name' => 'Library'], ['id' => 'x', 'name' => 'Extra', 'parent' => 'p']]])],
                '/Not expected: Extra/'],
            'cpm' => [['answer' => '{"duration":7,"rows":{"A":{"es":0,"float":3}}}'], '/Correct values: 2 of 10\./'],
            'gantt' => [['answer' => json_encode(\qtype_projectlab_test_helper::network())],
                '/Not met, duration of the project: 7/'],
        ];
        foreach ($cases as $which => [$response, $feedback]) {
            $question = \test_question_maker::make_question('projectlab', $which);
            $this->start_attempt_at_question($question, 'deferredfeedback', 1);
            $this->check_current_output(new \question_pattern_expectation('/data-diagram=/'));
            $this->process_submission($response);
            $this->check_current_state(\question_state::$complete);
            $this->finish();
            $this->check_current_output(
                new \question_pattern_expectation($feedback),
                new \question_pattern_expectation('/The correct diagram/')
            );
        }
    }

    /**
     * An attempt at each check of processes: the solution is not sent to the student, then mark, feedback and review.
     */
    public function test_process_walkthroughs(): void {
        $sprint = json_decode(
            (new \qtype_projectlab_test_helper())->get_projectlab_question_form_data_scrum()->referencediagram,
            true
        );
        $sprint['plans'] = [['US2']];
        $cases = [
            'cards' => [['schema' => 'projectlab-cards-v1', 'kind' => 'sort', 'categories' => ['Keep', 'Stop'],
                'cards' => [['text' => 'Daily meetings', 'category' => 'Keep'], ['text' => 'Late changes',
                    'category' => 'Keep'], ['text' => 'Code reviews', 'category' => 'Keep']]],
                '/Wrong place: Late changes/', '/"category"/'],
            'scrum' => [$sprint, '/Not met, The value to deliver is reached/', '/"plans"/'],
            'story' => [['schema' => 'projectlab-doc-v1', 'kind' => 'story', 'story' => 'As a member I want books.',
                'criteria' => 'Given a book'], '/Not met, The story says why/', '/Then I am queued/'],
            // The status date is February: CV is -12000, CPI 0.769, EAC 156000 and the cost is over.
            'evm' => [['schema' => 'projectlab-evm-v1', 'kind' => 'evm', 'bac' => 120000,
                'ask' => ['cv', 'cpi', 'eac', 'coststatus'], 'periods' => [
                    ['name' => 'January', 'pv' => 20000, 'ev' => 18000, 'ac' => 21000],
                    ['name' => 'February', 'pv' => 45000, 'ev' => 40000, 'ac' => 52000],
                    ['name' => 'March', 'pv' => 75000]],
                'answer' => ['cv' => -12000, 'cpi' => 900, 'eac' => 156000, 'coststatus' => 'over']],
                '/Correct values: 3 of 4\./', '/"answer":\{"cv"/'],
            // The scores are 12, 12 and 4, the values 6000, 7500 and 800, and of the equal scores the second is worth more.
            'risk' => [['schema' => 'projectlab-risk-v1', 'kind' => 'risk', 'ask' => ['score', 'emv', 'top'],
                'risks' => [
                    ['name' => 'Key developer leaves', 'p' => 3, 'i' => 4, 'prob' => 30, 'cost' => 20000],
                    ['name' => 'Requirements change', 'p' => 4, 'i' => 3, 'prob' => 50, 'cost' => 15000],
                    ['name' => 'Server delivered late', 'p' => 2, 'i' => 2, 'prob' => 20, 'cost' => 4000]],
                'answer' => ['score' => [12, 12, 4], 'emv' => [6000, 7500, 1000], 'top' => 2]],
                '/Correct values: 6 of 7\./', '/"emv":\[6000/'],
            'form' => [['schema' => 'projectlab-doc-v1', 'kind' => 'form', 'rules' => ['terms' => ['scope']], 'sections' => [
                ['title' => 'Purpose', 'words' => 4, 'text' => 'The library needs a web catalogue.'],
                ['title' => 'Scope', 'words' => 3, 'text' => 'Short.']]],
                '/Not met, Section Scope has enough words/', '/The library needs/'],
            'stakeholders' => [['schema' => 'projectlab-govern-v1', 'kind' => 'stakeholders',
                'ask' => ['quadrant', 'closely', 'top'], 'people' => [['name' => 'Director', 'power' => 10, 'interest' => 4],
                    ['name' => 'Readers', 'power' => 3, 'interest' => 9], ['name' => 'Librarian', 'power' => 9, 'interest' => 8]],
                'answer' => ['quadrant' => ['satisfied', 'informed', 'monitor'], 'closely' => 1, 'top' => 3]],
                '/Correct values: 4 of 5\./', '/"quadrant":\["satisfied"/'],
        ];
        foreach ($cases as $which => [$response, $feedback, $secret]) {
            $question = \test_question_maker::make_question('projectlab', $which);
            $this->assertSame(1.0, $question->grade_response($question->get_correct_response())[0], $which);
            $start = $question->start();
            $this->assertDoesNotMatchRegularExpression($secret, $start, $which);
            $this->assertSame(0.0, $question->grade_response(['answer' => $start])[0] > 0.9 ? 1.0 : 0.0, $which);
            $this->start_attempt_at_question($question, 'deferredfeedback', 1);
            $this->check_current_output(new \question_pattern_expectation('/data-diagram=/'));
            $this->process_submission(self::response($response));
            $this->check_current_state(\question_state::$complete);
            $this->finish();
            // The sprint misses its only goal; the other two get a part of the mark.
            $this->check_current_state($which === 'scrum' ? \question_state::$gradedwrong
                : \question_state::$gradedpartial);
            $this->check_current_output(
                new \question_pattern_expectation($feedback),
                new \question_pattern_expectation('/The correct diagram/')
            );
        }
    }
}
