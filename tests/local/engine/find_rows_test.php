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

namespace qtype_projectlab\local\engine;

/**
 * The rows, the defects and the mark of the task "find the errors".
 *
 * @package    qtype_projectlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_projectlab\local\engine\find_rows
 */
final class find_rows_test extends \basic_testcase {
    /**
     * An exercise with a list of activities and one of risks.
     *
     * @param int $duration of the activity B
     * @param bool $dropid drop the id of the second risk
     * @return \stdClass
     */
    private function exercise(int $duration = 3, bool $dropid = false): \stdClass {
        $risk2 = ['id' => 'R2', 'name' => 'Delay'];
        if ($dropid) {
            unset($risk2['id']);
        }
        return json_decode(json_encode(['schema' => 's', 'kind' => 'schedule',
            'activities' => [['id' => 'A', 'name' => 'Design', 'duration' => 2], ['id' => 'B', 'name' => 'Build',
                'duration' => $duration]],
            'risks' => [['id' => 'R1', 'name' => 'Cost'], $risk2]]));
    }

    /**
     * Rows are named by the list and the id, or by the index when there is no unique id.
     */
    public function test_rows(): void {
        $this->assertSame(['activities:A', 'activities:B', 'risks:R1', 'risks:R2'], array_keys(find_rows::rows($this->exercise())));
        $this->assertSame(
            ['activities:A', 'activities:B', 'risks:R1', 'risks:#1'],
            array_keys(find_rows::rows($this->exercise(3, true)))
        );
    }

    /**
     * The defects are the rows that differ from the correct exercise.
     */
    public function test_defects(): void {
        $this->assertSame([], find_rows::defects($this->exercise(), $this->exercise()));
        $this->assertSame(['activities:B'], find_rows::defects($this->exercise(3), $this->exercise(9)));
    }

    /**
     * Marks are read from the response and bounded.
     */
    public function test_marks(): void {
        $this->assertNull(find_rows::marks('not json'));
        $this->assertSame(
            ['activities:B' => 'Too long'],
            find_rows::marks('{"marks":[{"row":"activities:B","note":"Too long"},{"note":"x"}]}')
        );
    }

    /**
     * Every defect found earns its share and a wrong mark costs a part of it.
     */
    public function test_grade(): void {
        $right = $this->exercise(3);
        $faulty = $this->exercise(9);
        $good = find_rows::grade($right, $faulty, ['activities:B' => 'why'], 500);
        $this->assertSame(1000, $good['fraction']);
        $this->assertSame(1, $good['found']);
        $mixed = find_rows::grade($right, $faulty, ['activities:B' => '', 'risks:R1' => ''], 500);
        $this->assertSame(500, $mixed['fraction']);
        $this->assertSame(['risks:R1'], $mixed['wrong']);
        $none = find_rows::grade($right, $faulty, ['risks:R1' => ''], 500);
        $this->assertSame(0, $none['fraction']);
        $this->assertSame(1, $none['missed']);
        // A row that the faulty exercise does not have cannot be marked.
        $this->assertSame(0, find_rows::grade($right, $faulty, ['activities:Z' => ''], 500)['fraction']);
    }
}
