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
 * The PHP engine gives the same results as the JavaScript engine of filter_projectlab: both are tested against the
 * vectors in tests/fixtures, written by filter_projectlab/tests/fixtures/make-vectors.mjs.
 *
 * @package    qtype_projectlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_projectlab\local\engine\fixed
 * @covers     \qtype_projectlab\local\engine\prng
 * @covers     \qtype_projectlab\local\engine\uml_model
 * @covers     \qtype_projectlab\local\engine\uml_canon
 */
final class vectors_test extends \basic_testcase {
    /**
     * A file of vectors.
     *
     * @param string $name
     * @return array
     */
    private function load(string $name): array {
        return json_decode(file_get_contents(__DIR__ . '/../../fixtures/' . $name), true);
    }

    /**
     * Rounding, ratios, sums and typed numbers, with the same errors.
     */
    public function test_fixed(): void {
        $methods = [
            'divFloor' => 'div_floor', 'divCeil' => 'div_ceil', 'divRound' => 'div_round',
            'mulDivRound' => 'mul_div_round', 'ratio' => 'ratio', 'applyRatio' => 'apply_ratio', 'sum' => 'sum',
            'parseFixed' => 'parse_fixed', 'formatFixed' => 'format_fixed',
        ];
        foreach ($this->load('fixed-vectors.json') as $function => $cases) {
            foreach ($cases as $case) {
                $message = $function . ' ' . json_encode($case['args']);
                try {
                    $result = fixed::{$methods[$function]}(...$case['args']);
                } catch (\RangeException $e) {
                    $this->assertSame($case['error'] ?? null, $e->getMessage(), $message);
                    continue;
                }
                $this->assertArrayNotHasKey('error', $case, $message);
                $this->assertSame($case['result'], $result, $message);
            }
        }
    }

    /**
     * The random sequences are the same bit for bit.
     */
    public function test_prng(): void {
        foreach ($this->load('prng-vectors.json') as $case) {
            $message = 'seed ' . $case['seed'];
            $rng = new prng($case['seed']);
            foreach ($case['next'] as $value) {
                $this->assertSame($value, $rng->next(), $message);
            }
            $rng = new prng($case['seed']);
            foreach ($case['int'] as $draw) {
                $this->assertSame($draw['value'], $rng->int($draw['min'], $draw['max']), $message);
            }
            $this->assertSame($case['shuffle'], (new prng($case['seed']))->shuffle(range(1, 10)), $message);
        }
    }

    /**
     * Valid and invalid diagrams give the same error codes in the same order.
     */
    public function test_uml_model(): void {
        foreach ($this->load('uml-vectors.json') as $case) {
            [$model, $errors] = uml_model::parse($case['raw']);
            $message = substr($case['raw'], 0, 300);
            $this->assertSame($case['errors'], $errors, $message);
            $this->assertSame(empty($case['errors']), $model !== null, $message);
        }
    }

    /**
     * Names, members and multiplicities have the same canonical form.
     */
    public function test_uml_canon_forms(): void {
        $vectors = $this->load('canon-vectors.json');
        foreach ($vectors['names'] as [$name, $expected]) {
            $this->assertSame($expected, uml_canon::canon_name($name), $name);
        }
        foreach ($vectors['members'] as [$line, $expected]) {
            $this->assertSame($expected, uml_canon::parse_member($line), $line);
        }
        foreach ($vectors['multiplicities'] as [$text, $expected]) {
            $this->assertSame($expected, uml_canon::canon_multiplicity($text), $text);
        }
    }

    /**
     * Comparing many damaged diagrams gives the same items, marks and errors.
     */
    public function test_uml_canon_cases(): void {
        $vectors = $this->load('canon-vectors.json');
        $diagram = function (string $json): \stdClass {
            [$model, $errors] = uml_model::parse($json);
            $this->assertSame([], $errors);
            return $model;
        };
        $references = array_map($diagram, $vectors['references']);
        foreach ($vectors['cases'] as $i => $case) {
            $reference = $references[$case['reference']];
            $answer = $diagram($case['answer']);
            $start = $case['start'] === null ? null : $diagram($case['start']);
            $result = uml_canon::compare($reference, $answer, $case['options']);
            $match = uml_canon::grade_match($reference, $answer, $start, $case['options']);
            $message = "case {$i}";
            if (isset($case['result'])) {
                $this->assertSame($case['result'], $result, $message);
            }
            $marks = [$result['got'], $result['max'], $result['cost'], $result['net'], $result['fraction'],
                $match['fraction']];
            $this->assertSame($case['marks'], $marks, $message);
            $this->assertSame($case['keys'], array_column($result['extras'], 'key'), $message);
            $wrong = [];
            foreach ($result['items'] as $item) {
                if (!$item['present'] || $item['wrong']) {
                    $wrong[] = $item['key'] . ' ' . ($item['present'] ? implode(',', $item['wrong']) : 'absent');
                }
            }
            $this->assertSame($case['wrong'], $wrong, $message);
            if ($start) {
                $errors = uml_canon::grade_errors($reference, $start, $answer, $case['options']);
                $this->assertSame(
                    $case['errors'],
                    [$errors['fraction'], $errors['defects'], $errors['fixed'], $errors['added']],
                    $message
                );
            }
        }
    }
}
