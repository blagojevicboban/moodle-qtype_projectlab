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
}
