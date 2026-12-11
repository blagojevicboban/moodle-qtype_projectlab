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
$string['badresponse'] = 'The diagram of the response cannot be read.';
$string['check_uml_errors'] = 'Find and correct the errors of a diagram';
$string['check_uml_match'] = 'Draw or complete a diagram';
$string['checkheader'] = 'Check';
$string['checktype'] = 'Kind of check';
$string['checktype_help'] = 'Draw or complete: the diagram of the student is compared with the correct one; elements and relations that the starting diagram already has earn nothing.

Find errors: the student gets the faulty starting diagram and corrects it; each corrected error earns points and each new error costs some.';
$string['copyreference'] = 'Copy the correct diagram into the starting one';
$string['correctdiagram'] = 'The correct diagram';
$string['diagramkind'] = 'Kind of diagram';
$string['diagramlabel'] = 'Your diagram';
$string['elementweight'] = 'Weight of an element';
$string['error_diagram'] = 'This is not a ProjectLab diagram ({$a}).';
$string['error_kind'] = 'The diagram is of another kind than chosen above.';
$string['error_nodefects'] = 'The starting diagram has no errors compared with the correct one.';
$string['error_nofaulty'] = 'Draw the diagram with the errors that the student has to correct.';
$string['error_noreference'] = 'Draw the correct diagram.';
$string['error_notfull'] = 'The correct diagram would not get the full mark: check the weights, the forbidden names and the starting diagram.';
$string['error_synonyms'] = 'Write each line as Name = other name, other name.';
$string['feedback_errors'] = 'Errors corrected: {$a->fixed} of {$a->defects}. New errors: {$a->added}.';
$string['feedback_extra'] = 'Not expected: {$a}';
$string['feedback_forbidden'] = 'Forbidden names in the diagram: {$a}';
$string['feedback_missing_element'] = 'Missing elements: {$a}';
$string['feedback_missing_member'] = 'Missing attributes and operations: {$a}';
$string['feedback_missing_relation'] = 'Missing relations: {$a}';
$string['feedback_wrong'] = '{$a->item}: wrong {$a->aspects}';
$string['forbidden'] = 'Forbidden names';
$string['forbidden_help'] = 'One name per line. An element with such a name costs the weight of an element.';
$string['gradingheader'] = 'Grading';
$string['kind_activity'] = 'Activity diagram';
$string['kind_class'] = 'Class diagram';
$string['kind_component'] = 'Component diagram';
$string['kind_deployment'] = 'Deployment diagram';
$string['kind_sequence'] = 'Sequence diagram';
$string['kind_usecase'] = 'Use case diagram';
$string['memberweight'] = 'Weight of an attribute or operation';
$string['penaltyweight'] = 'Cost of an extra item or a new error';
$string['penaltyweight_help'] = 'Share of the weight of a correct item that an extra element, relation or member, or a new error, takes away.';
$string['pleasedraw'] = 'Please draw or change the diagram.';
$string['pluginname'] = 'ProjectLab';
$string['pluginname_help'] = 'The student draws, completes or corrects a UML class or use case diagram; the server compares it with the correct one.';
$string['pluginnameadding'] = 'Adding a ProjectLab question';
$string['pluginnameediting'] = 'Editing a ProjectLab question';
$string['pluginnamesummary'] = 'A UML class or use case diagram: draw it, complete it, or correct its errors.';
$string['privacy:metadata'] = 'The ProjectLab question type does not store any personal data.';
$string['referencediagram'] = 'Correct diagram';
$string['referencediagram_help'] = 'Draw the solution in the editor above; its JSON is kept in this field and can also be pasted here.';
$string['referencediagramjson'] = 'Correct diagram (JSON)';
$string['relationweight'] = 'Weight of a relation';
$string['startdiagram'] = 'Starting diagram';
$string['startdiagram_help'] = 'What the student sees at the start: part of the diagram to complete, or the diagram with errors. Leave it empty for a blank canvas.';
$string['startdiagramjson'] = 'Starting diagram (JSON)';
$string['summary'] = 'Elements: {$a->elements}; relations: {$a->relations}';
$string['synonyms'] = 'Accepted names';
$string['synonyms_help'] = 'Other names that count as correct, one line per name of the correct diagram: Member = Reader, User

They hold for elements, attributes, operations and types. Case, spaces and underscores never matter.';
