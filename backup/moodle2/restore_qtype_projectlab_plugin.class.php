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
 * Restore of the ProjectLab question options.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restores qtype_projectlab_options.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_qtype_projectlab_plugin extends restore_qtype_plugin {
    /**
     * Returns the paths to be handled by the plugin at question level.
     *
     * @return restore_path_element[]
     */
    protected function define_question_plugin_structure() {
        return [new restore_path_element('projectlab', $this->get_pathfor('/projectlab'))];
    }

    /**
     * Process the qtype/projectlab element.
     *
     * @param array $data
     */
    public function process_projectlab($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;

        if ($this->get_mappingid('question_created', $this->get_old_parentid('question'))) {
            $data->questionid = $this->get_new_parentid('question');
            $newid = $DB->insert_record('qtype_projectlab_options', $data);
            $this->set_mapping('qtype_projectlab_options', $oldid, $newid);
        }
    }

    /**
     * Exclude primary and foreign keys from identity hash.
     *
     * @return array
     */
    protected function define_excluded_identity_hash_fields(): array {
        return ['/options/id', '/options/questionid'];
    }
}
