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
 * Language strings for qtype_projectlab, language 'en'.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['answerjson'] = 'The diagram as JSON (filled by the editor)';
$string['aspect_direction'] = 'direction';
$string['aspect_fragment'] = 'fragment';
$string['aspect_multFrom'] = 'multiplicity at the start';
$string['aspect_multTo'] = 'multiplicity at the end';
$string['aspect_name'] = 'text';
$string['aspect_order'] = 'order';
$string['aspect_params'] = 'parameters';
$string['aspect_parent'] = 'system boundary';
$string['aspect_type'] = 'type';
$string['aspect_visibility'] = 'visibility';
$string['aspect_wbs_effort'] = 'effort';
$string['aspect_wbs_level'] = 'it should be a work package, without parts';
$string['aspect_wbs_parent'] = 'place in the structure';
$string['badresponse'] = 'The diagram of the response cannot be read.';
$string['budget'] = 'Largest cost of shortening';
$string['budget_help'] = 'The sum of days saved times the cost per day of each activity. Leave it empty for no limit.';
$string['check_cpm'] = 'Fill in the numbers of a network (critical path)';
$string['check_doc_lint'] = 'Write a user story or fill in a form';
$string['check_evm'] = 'Work out earned value (CPI, SPI, forecast)';
$string['check_find_errors'] = 'Find the errors of a plan or process exercise and say why';
$string['check_gantt_target'] = 'Change a schedule to meet a target';
$string['check_order_sort'] = 'Put cards in order or into categories';
$string['check_risk'] = 'Work out risks, procurement, stakeholders or change requests';
$string['check_scrum_sim'] = 'Plan a Scrum sprint';
$string['check_uml_errors'] = 'Find and correct the errors of a diagram';
$string['check_uml_match'] = 'Draw or complete a diagram';
$string['check_wbs'] = 'Draw or complete a work breakdown structure (WBS)';
$string['checkheader'] = 'Check';
$string['checktype'] = 'Kind of check';
$string['checktype_help'] = 'Draw or complete a diagram: it is compared with the correct one; what the starting diagram already has earns nothing.

Find errors: the student corrects the faulty starting diagram.

WBS: the structure is compared with the correct one.

Network: the activities of the correct diagram are given and the student fills in the numbers.

Schedule target: the student gets the starting schedule and shortens and delays activities; the correct diagram is one solution.

Cards, sprint, user story and form: the exercise is written in the correct diagram only; the student gets it without the solution.

Earned value: the periods with planned value, earned value and actual cost are given; the student works out the asked indices and the forecast. Which ones, and how the forecast is worked out, is written in the correct diagram.

Risks, procurement, stakeholders and change requests: the register, the schedule with estimates, the costs, the matrix, the grid or the baseline with its requests are given; the student works out the asked values. Which ones is written in the correct diagram.

Find the errors of a plan or process exercise: the student gets the faulty exercise from the starting diagram, marks the rows that are wrong and writes why. The correct diagram decides which rows are wrong; the reasons are read by the teacher in the review of the attempt.';
$string['columns'] = 'Asked columns';
$string['columns_help'] = 'The duration of the project is always asked as well.';
$string['copyreference'] = 'Copy the correct diagram into the starting one';
$string['correctdiagram'] = 'The correct diagram';
$string['diagramkind'] = 'Kind of diagram';
$string['diagramlabel'] = 'Your diagram';
$string['elementweight'] = 'Weight of an element';
$string['error_cards'] = 'Enter at least two cards; cards to sort need two categories and a category each.';
$string['error_checkkind'] = 'This check needs another kind of diagram.';
$string['error_columns'] = 'Choose at least one column.';
$string['error_diagram'] = 'This is not a ProjectLab diagram ({$a}).';
$string['error_kind'] = 'The diagram is of another kind than chosen above.';
$string['error_noask'] = 'Nothing can be asked: the status date has no value to work out (check the amounts and the list of asked values).';
$string['error_nodefects'] = 'The starting diagram has no errors compared with the correct one.';
$string['error_nofaulty'] = 'Draw the diagram with the errors that the student has to correct.';
$string['error_nogoal'] = 'Set the goal of the sprint: a line "goal" or "must".';
$string['error_noproblem'] = 'Enter the schedule that the student gets.';
$string['error_noreference'] = 'Draw the correct diagram.';
$string['error_notfull'] = 'The correct diagram would not get the full mark: check the weights, the forbidden names and the starting diagram.';
$string['error_nothingtodo'] = 'The starting schedule already meets every requirement.';
$string['error_notsolution'] = 'The example answer would not get the full mark.';
$string['error_notsolved'] = 'The correct schedule does not meet the requirements, or it changes more than durations (not below the shortest) and delays.';
$string['error_number'] = 'Enter a whole number.';
$string['error_synonyms'] = 'Write each line as Name = other name, other name.';
$string['feedback_cpm'] = 'Correct values: {$a->right} of {$a->total}.';
$string['feedback_errors'] = 'Errors corrected: {$a->fixed} of {$a->defects}. New errors: {$a->added}.';
$string['feedback_extra'] = 'Not expected: {$a}';
$string['feedback_find'] = 'Errors found: {$a->found} of {$a->defects}. Rows marked without an error: {$a->wrong}.';
$string['feedback_forbidden'] = 'Forbidden names in the diagram: {$a}';
$string['feedback_gantt_budget'] = 'cost of shortening: {$a}';
$string['feedback_gantt_changed'] = 'Only durations (not below the shortest) and delays may change; activities, dependencies and resources may not.';
$string['feedback_gantt_duration'] = 'duration of the project: {$a}';
$string['feedback_gantt_overload'] = 'overloaded days of resources: {$a}';
$string['feedback_met'] = 'Met, {$a}';
$string['feedback_misplaced'] = 'Wrong place: {$a}';
$string['feedback_missing_element'] = 'Missing elements: {$a}';
$string['feedback_missing_item'] = 'Missing items: {$a}';
$string['feedback_missing_member'] = 'Missing attributes and operations: {$a}';
$string['feedback_missing_relation'] = 'Missing relations: {$a}';
$string['feedback_notmet'] = 'Not met, {$a}';
$string['feedback_rule'] = 'The effort of {$a} is not the sum of its parts (100% rule)';
$string['feedback_sprint'] = 'Planned points: {$a->committed}. Done: {$a->points}. Value: {$a->value}.';
$string['feedback_wrong'] = '{$a->item}: wrong {$a->aspects}';
$string['find_intro'] = 'Mark the rows that are wrong and write why. Rows without a mark are taken as correct.';
$string['find_mark'] = 'Wrong';
$string['find_note'] = 'Why is it wrong?';
$string['find_row'] = 'Row';
$string['find_table'] = 'Rows of the exercise';
$string['forbidden'] = 'Forbidden names';
$string['forbidden_help'] = 'One name per line. An element with such a name costs the weight of an element.';
$string['gradingheader'] = 'Grading';
$string['kind_activity'] = 'Activity diagram';
$string['kind_change'] = 'Change requests against a baseline';
$string['kind_class'] = 'Class diagram';
$string['kind_component'] = 'Component diagram';
$string['kind_deployment'] = 'Deployment diagram';
$string['kind_evm'] = 'Earned value of a project';
$string['kind_form'] = 'Form of sections (charter, minutes, report)';
$string['kind_makebuy'] = 'Make or buy';
$string['kind_montecarlo'] = 'Monte Carlo simulation of a schedule';
$string['kind_order'] = 'Cards to put in order';
$string['kind_risk'] = 'Risk register';
$string['kind_schedule'] = 'Schedule of activities';
$string['kind_scrum'] = 'Scrum sprint';
$string['kind_sequence'] = 'Sequence diagram';
$string['kind_sort'] = 'Cards to sort into categories';
$string['kind_stakeholders'] = 'Stakeholders: power and interest grid';
$string['kind_story'] = 'User story';
$string['kind_usecase'] = 'Use case diagram';
$string['kind_vendors'] = 'Weighted matrix of vendors';
$string['kind_wbs'] = 'Work breakdown structure (WBS)';
$string['memberweight'] = 'Weight of an attribute or operation';
$string['penaltyweight'] = 'Cost of an extra item or a new error';
$string['penaltyweight_help'] = 'Share of the weight of a correct item that an extra element, relation or member, or a new error, takes away.';
$string['pleasedraw'] = 'Please give your answer: draw, change or fill in.';
$string['pluginname'] = 'ProjectLab';
$string['pluginname_help'] = 'UML diagrams to draw, complete or correct, work breakdown structures, critical paths and schedules to meet a target; everything is checked on the server. It also checks cards to put in order or sort, the plan of a Scrum sprint and user stories.';
$string['pluginnameadding'] = 'Adding a ProjectLab question';
$string['pluginnameediting'] = 'Editing a ProjectLab question';
$string['pluginnamesummary'] = 'A UML diagram, a work breakdown structure, a critical path or a schedule target.';
$string['privacy:metadata'] = 'The ProjectLab question type does not store any personal data.';
$string['referencediagram'] = 'Correct diagram';
$string['referencediagram_help'] = 'Draw the solution in the editor above; its JSON is kept in this field and can also be pasted here.';
$string['referencediagramjson'] = 'Correct diagram (JSON)';
$string['relationweight'] = 'Weight of a relation';
$string['requirement_budget'] = 'Cost of shortening: at most {$a}';
$string['requirement_overload'] = 'No resource is overloaded';
$string['requirement_target'] = 'The project lasts at most {$a} working days';
$string['startdiagram'] = 'Starting diagram';
$string['startdiagram_help'] = 'What the student sees at the start: part of the diagram to complete, or the diagram with errors. Leave it empty for a blank canvas.';
$string['startdiagramjson'] = 'Starting diagram (JSON)';
$string['summary'] = 'Elements: {$a->elements}; relations: {$a->relations}';
$string['summary_plan'] = 'Plan: {$a}';
$string['synonyms'] = 'Accepted names';
$string['synonyms_help'] = 'Other names that count as correct, one line per name of the correct diagram: Member = Reader, User

They hold for elements, attributes, operations and types. Case, spaces and underscores never matter.';
$string['targetdays'] = 'Duration to reach (working days)';
$string['targetdays_help'] = 'The project of the answer must not last longer.';
