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
 * Test questions of the ProjectLab question type.
 *
 * @package    qtype_projectlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Questions about a small library: draw a diagram, correct a faulty one, and the checks of plans and of processes.
 *
 * @package    qtype_projectlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_projectlab_test_helper extends question_test_helper {
    /**
     * The test questions.
     *
     * @return string[]
     */
    public function get_test_questions() {
        return ['match', 'errors', 'wbs', 'cpm', 'gantt', 'cards', 'scrum', 'story', 'evm', 'risk', 'form', 'stakeholders'];
    }

    /**
     * The correct class diagram: two classes and a composition.
     *
     * @return array
     */
    public static function reference(): array {
        return [
            'schema' => 'projectlab-uml-v1',
            'kind' => 'class',
            'elements' => [
                ['id' => 'book', 'type' => 'class', 'name' => 'Book', 'x' => 0, 'y' => 0, 'attrs' => ['- isbn: String']],
                ['id' => 'copy', 'type' => 'class', 'name' => 'Copy', 'x' => 320, 'y' => 0],
            ],
            'relations' => [
                ['type' => 'composition', 'from' => 'book', 'to' => 'copy', 'multFrom' => '1', 'multTo' => '1..*'],
            ],
        ];
    }

    /**
     * The same diagram with the composition drawn the wrong way round.
     *
     * @return array
     */
    public static function faulty(): array {
        $model = self::reference();
        $model['relations'][0] = ['type' => 'composition', 'from' => 'copy', 'to' => 'book', 'multFrom' => '1..*',
            'multTo' => '1'];
        return $model;
    }

    /**
     * The form data of a question.
     *
     * @param string $name
     * @param string $checktype
     * @param string $start
     * @return stdClass
     */
    private static function form_data(string $name, string $checktype, string $start): stdClass {
        $form = new stdClass();
        $form->name = $name;
        $form->questiontext = ['text' => '<p>A book has copies.</p>', 'format' => FORMAT_HTML];
        $form->generalfeedback = ['text' => '', 'format' => FORMAT_HTML];
        $form->defaultmark = 1;
        $form->penalty = 0;
        $form->status = \core_question\local\bank\question_version_status::QUESTION_STATUS_READY;
        $form->checktype = $checktype;
        $form->diagramkind = 'class';
        $form->referencediagram = json_encode(self::reference());
        $form->startdiagram = $start;
        $form->synonyms = 'Copy = Exemplar';
        $form->forbidden = '';
        $form->elementweight = 2;
        $form->relationweight = 2;
        $form->memberweight = 1;
        $form->penaltyweight = 500;
        $form->cpmcolumns = '';
        $form->targetdays = 0;
        $form->budget = -1;
        return $form;
    }

    /**
     * A correct work breakdown structure.
     *
     * @return array
     */
    public static function structure(): array {
        return ['schema' => 'projectlab-plan-v1', 'kind' => 'wbs', 'items' => [
            ['id' => 'p', 'name' => 'Library'],
            ['id' => 'a', 'name' => 'Analysis', 'parent' => 'p'],
            ['id' => 'b', 'name' => 'Design', 'parent' => 'p'],
        ]];
    }

    /**
     * A project of three activities: A, then B and C side by side. It lasts 7 days.
     *
     * @return array
     */
    public static function network(): array {
        return ['schema' => 'projectlab-plan-v1', 'kind' => 'schedule', 'activities' => [
            ['id' => 'A', 'name' => 'Analysis', 'duration' => 2, 'min' => 1, 'cost' => 100],
            ['id' => 'B', 'name' => 'Database', 'duration' => 5, 'min' => 3, 'cost' => 200,
                'after' => [['id' => 'A']], 'who' => ['Ana']],
            ['id' => 'C', 'name' => 'Screens', 'duration' => 3, 'after' => [['id' => 'A']], 'who' => ['Boris']],
        ]];
    }

    /**
     * The same project in 6 days: B one day shorter.
     *
     * @return array
     */
    public static function solution(): array {
        $model = self::network();
        $model['activities'][1]['duration'] = 4;
        return $model;
    }

    /**
     * Form data: the work breakdown structure.
     *
     * @return stdClass
     */
    public function get_projectlab_question_form_data_wbs(): stdClass {
        $form = self::form_data('Structure the library', 'wbs', '');
        $form->diagramkind = 'wbs';
        $form->referencediagram = json_encode(self::structure());
        $form->synonyms = 'Design = Planning';
        return $form;
    }

    /**
     * Form data: the numbers of the network.
     *
     * @return stdClass
     */
    public function get_projectlab_question_form_data_cpm(): stdClass {
        $form = self::form_data('Critical path', 'cpm', '');
        $form->diagramkind = 'schedule';
        $form->referencediagram = json_encode(self::network());
        $form->synonyms = '';
        $form->cpmcolumns = 'es,float,critical';
        return $form;
    }

    /**
     * Form data: finish the project in 6 days.
     *
     * @return stdClass
     */
    public function get_projectlab_question_form_data_gantt(): stdClass {
        $form = self::form_data('Shorten the project', 'gantt_target', json_encode(self::network()));
        $form->diagramkind = 'schedule';
        $form->referencediagram = json_encode(self::solution());
        $form->synonyms = '';
        $form->targetdays = 6;
        $form->budget = 200;
        return $form;
    }

    /**
     * Form data: draw the diagram.
     *
     * @return stdClass
     */
    public function get_projectlab_question_form_data_match(): stdClass {
        return self::form_data('Draw the library', 'uml_match', '');
    }

    /**
     * Form data: correct the diagram.
     *
     * @return stdClass
     */
    public function get_projectlab_question_form_data_errors(): stdClass {
        return self::form_data('Correct the library', 'uml_errors', json_encode(self::faulty()));
    }

    /**
     * Form data: sort the cards.
     *
     * @return stdClass
     */
    public function get_projectlab_question_form_data_cards(): stdClass {
        $form = self::form_data('Roles of the library team', 'order_sort', '');
        $form->diagramkind = 'sort';
        $form->referencediagram = json_encode(['schema' => 'projectlab-cards-v1', 'kind' => 'sort',
            'categories' => ['Keep', 'Stop'], 'cards' => [
                ['text' => 'Daily meetings', 'category' => 'Keep'],
                ['text' => 'Late changes', 'category' => 'Stop'],
                ['text' => 'Code reviews', 'category' => 'Keep'],
            ]]);
        $form->synonyms = '';
        return $form;
    }

    /**
     * The question: sort the cards.
     *
     * @return qtype_projectlab_question
     */
    public function make_projectlab_question_cards(): qtype_projectlab_question {
        return self::question($this->get_projectlab_question_form_data_cards());
    }

    /**
     * Form data: plan a sprint.
     *
     * @return stdClass
     */
    public function get_projectlab_question_form_data_scrum(): stdClass {
        $form = self::form_data('Plan the sprint', 'scrum_sim', '');
        $form->diagramkind = 'scrum';
        $form->referencediagram = json_encode(['schema' => 'projectlab-scrum-v1', 'kind' => 'scrum',
            'sprintDays' => 5, 'capacity' => 10, 'members' => [['name' => 'Ana', 'perDay' => 2]], 'items' => [
                ['id' => 'US1', 'name' => 'Borrow a book', 'points' => 5, 'value' => 80],
                ['id' => 'US2', 'name' => 'Search', 'points' => 3, 'value' => 40],
                ['id' => 'US3', 'name' => 'Reservations', 'points' => 13, 'value' => 90],
            ], 'goal' => ['value' => 100], 'plans' => [['US1', 'US2']]]);
        $form->synonyms = '';
        return $form;
    }

    /**
     * The question: plan a sprint.
     *
     * @return qtype_projectlab_question
     */
    public function make_projectlab_question_scrum(): qtype_projectlab_question {
        return self::question($this->get_projectlab_question_form_data_scrum());
    }

    /**
     * Form data: write a user story.
     *
     * @return stdClass
     */
    public function get_projectlab_question_form_data_story(): stdClass {
        $form = self::form_data('Write the story', 'doc_lint', '');
        $form->diagramkind = 'story';
        $form->referencediagram = json_encode(['schema' => 'projectlab-doc-v1', 'kind' => 'story',
            'story' => 'As a member I want to reserve a book so that it waits for me.',
            'criteria' => "Given a book on loan\nWhen I reserve it\nThen I am queued", 'rules' => ['scenarios' => 1]]);
        $form->synonyms = '';
        return $form;
    }

    /**
     * The question: write a user story.
     *
     * @return qtype_projectlab_question
     */
    public function make_projectlab_question_story(): qtype_projectlab_question {
        return self::question($this->get_projectlab_question_form_data_story());
    }

    /**
     * Form data: work out the earned value of a project.
     *
     * @return stdClass
     */
    public function get_projectlab_question_form_data_evm(): stdClass {
        $form = self::form_data('Work out the indices', 'evm', '');
        $form->diagramkind = 'evm';
        $form->referencediagram = json_encode(['schema' => 'projectlab-evm-v1', 'kind' => 'evm', 'bac' => 120000,
            'ask' => ['cv', 'cpi', 'eac', 'coststatus'], 'periods' => [
                ['name' => 'January', 'pv' => 20000, 'ev' => 18000, 'ac' => 21000],
                ['name' => 'February', 'pv' => 45000, 'ev' => 40000, 'ac' => 52000],
                ['name' => 'March', 'pv' => 75000],
            ]]);
        $form->synonyms = '';
        return $form;
    }

    /**
     * The question: work out the earned value of a project.
     *
     * @return qtype_projectlab_question
     */
    public function make_projectlab_question_evm(): qtype_projectlab_question {
        return self::question($this->get_projectlab_question_form_data_evm());
    }

    /**
     * Form data: work out the score and expected value of risks.
     *
     * @return stdClass
     */
    public function get_projectlab_question_form_data_risk(): stdClass {
        $form = self::form_data('Assess the risks', 'risk', '');
        $form->diagramkind = 'risk';
        $form->referencediagram = json_encode(['schema' => 'projectlab-risk-v1', 'kind' => 'risk',
            'ask' => ['score', 'emv', 'top'], 'risks' => [
                ['name' => 'Key developer leaves', 'p' => 3, 'i' => 4, 'prob' => 30, 'cost' => 20000],
                ['name' => 'Requirements change', 'p' => 4, 'i' => 3, 'prob' => 50, 'cost' => 15000],
                ['name' => 'Server delivered late', 'p' => 2, 'i' => 2, 'prob' => 20, 'cost' => 4000],
            ]]);
        $form->synonyms = '';
        return $form;
    }

    /**
     * The question: work out the score and expected value of risks.
     *
     * @return qtype_projectlab_question
     */
    public function make_projectlab_question_risk(): qtype_projectlab_question {
        return self::question($this->get_projectlab_question_form_data_risk());
    }

    /**
     * Form data: fill in a charter.
     *
     * @return stdClass
     */
    public function get_projectlab_question_form_data_form(): stdClass {
        $form = self::form_data('Write the charter', 'doc_lint', '');
        $form->diagramkind = 'form';
        $form->referencediagram = json_encode(['schema' => 'projectlab-doc-v1', 'kind' => 'form',
            'rules' => ['terms' => ['scope']], 'sections' => [
                ['title' => 'Purpose', 'words' => 4, 'text' => 'The library needs a web catalogue.'],
                ['title' => 'Scope', 'words' => 3, 'text' => 'The scope is the catalogue and the loans.'],
            ]]);
        $form->synonyms = '';
        return $form;
    }

    /**
     * The question: fill in a charter.
     *
     * @return qtype_projectlab_question
     */
    public function make_projectlab_question_form(): qtype_projectlab_question {
        return self::question($this->get_projectlab_question_form_data_form());
    }

    /**
     * Form data: place stakeholders on the grid.
     *
     * @return stdClass
     */
    public function get_projectlab_question_form_data_stakeholders(): stdClass {
        $form = self::form_data('Map the stakeholders', 'risk', '');
        $form->diagramkind = 'stakeholders';
        $form->referencediagram = json_encode(['schema' => 'projectlab-govern-v1', 'kind' => 'stakeholders',
            'ask' => ['quadrant', 'closely', 'top'], 'people' => [
                ['name' => 'Director', 'power' => 10, 'interest' => 4],
                ['name' => 'Readers', 'power' => 3, 'interest' => 9],
                ['name' => 'Librarian', 'power' => 9, 'interest' => 8],
            ]]);
        $form->synonyms = '';
        return $form;
    }

    /**
     * The question: place stakeholders on the grid.
     *
     * @return qtype_projectlab_question
     */
    public function make_projectlab_question_stakeholders(): qtype_projectlab_question {
        return self::question($this->get_projectlab_question_form_data_stakeholders());
    }

    /**
     * A question object from the form data.
     *
     * @param stdClass $form
     * @return qtype_projectlab_question
     */
    private static function question(stdClass $form): qtype_projectlab_question {
        question_bank::load_question_definition_classes('projectlab');
        $question = new qtype_projectlab_question();
        test_question_maker::initialise_a_question($question);
        $question->qtype = question_bank::get_qtype('projectlab');
        $question->name = $form->name;
        $question->questiontext = $form->questiontext['text'];
        foreach (array_slice($question->qtype->extra_question_fields(), 1) as $field) {
            $question->$field = $form->$field;
        }
        return $question;
    }

    /**
     * Draw the diagram.
     *
     * @return qtype_projectlab_question
     */
    public function make_projectlab_question_match(): qtype_projectlab_question {
        return self::question($this->get_projectlab_question_form_data_match());
    }

    /**
     * Correct the diagram.
     *
     * @return qtype_projectlab_question
     */
    public function make_projectlab_question_errors(): qtype_projectlab_question {
        return self::question($this->get_projectlab_question_form_data_errors());
    }

    /**
     * The work breakdown structure.
     *
     * @return qtype_projectlab_question
     */
    public function make_projectlab_question_wbs(): qtype_projectlab_question {
        return self::question($this->get_projectlab_question_form_data_wbs());
    }

    /**
     * The numbers of the network.
     *
     * @return qtype_projectlab_question
     */
    public function make_projectlab_question_cpm(): qtype_projectlab_question {
        return self::question($this->get_projectlab_question_form_data_cpm());
    }

    /**
     * The schedule to shorten.
     *
     * @return qtype_projectlab_question
     */
    public function make_projectlab_question_gantt(): qtype_projectlab_question {
        return self::question($this->get_projectlab_question_form_data_gantt());
    }
}
