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
 * Marking of the process exercises, the PHP copy of filter_projectlab/engine/process/check.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * The checks order_sort, scrum_sim, doc_lint and evm over models as arrays, and what a student starts from.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_check {
    /**
     * Length of the longest run, not necessarily side by side, that goes up.
     *
     * @param int[] $numbers
     * @return int
     */
    private static function rising(array $numbers): int {
        $tails = [];
        foreach ($numbers as $n) {
            $at = count($tails);
            foreach ($tails as $i => $tail) {
                if ($tail > $n) {
                    $at = $i;
                    break;
                }
            }
            $tails[$at] = $n;
        }
        return count($tails);
    }

    /**
     * Mark the order or the categories of cards.
     *
     * @param array $reference
     * @param array $answer a cards model of the same kind
     * @return array fraction, right, total, wrong, changed
     */
    public static function grade_cards(array $reference, array $answer): array {
        $index = array_flip(array_column($reference['cards'], 'text'));
        $total = count($reference['cards']);
        $changed = count($answer['cards']) !== $total;
        foreach ($answer['cards'] as $card) {
            $changed = $changed || !isset($index[$card['text']]);
        }
        if ($changed || !$total) {
            return ['fraction' => 0, 'right' => 0, 'total' => $total, 'wrong' => [], 'changed' => $changed];
        }
        $wrong = [];
        if ($reference['kind'] === 'order') {
            $places = [];
            foreach ($answer['cards'] as $i => $card) {
                $places[] = $index[$card['text']];
                if ($index[$card['text']] !== $i) {
                    $wrong[] = $card['text'];
                }
            }
            $right = self::rising($places);
            $fraction = $total > 1 ? fixed::ratio($right - 1, $total - 1) : 1000;
        } else {
            foreach ($answer['cards'] as $card) {
                if (($reference['cards'][$index[$card['text']]]['category'] ?? null) !== ($card['category'] ?? null)) {
                    $wrong[] = $card['text'];
                }
            }
            $right = $total - count($wrong);
            $fraction = fixed::ratio($right, $total);
        }
        return ['fraction' => $fraction, 'right' => $right, 'total' => $total, 'wrong' => $wrong, 'changed' => false];
    }

    /**
     * Mark the content of a sprint.
     *
     * @param array $reference
     * @param array $answer a scrum model; only its first plan counts
     * @return array|null fraction, met, committed, points, value; null without a plan
     */
    public static function grade_scrum(array $reference, array $answer): ?array {
        $known = array_column($reference['items'], 'id');
        $plan = array_values(array_filter($answer['plans'][0] ?? [], fn($id) => in_array($id, $known, true)));
        if (!$plan) {
            return null;
        }
        $sprint = process_scrum::simulate($reference, [$plan])['sprints'][0];
        $goal = $reference['goal'] ?? [];
        $finished = fn(array $ids) => !array_diff($ids, $sprint['done']);
        $met = ['capacity' => $sprint['committed'] <= $reference['capacity'], 'commitment' => $finished($plan),
            'value' => $sprint['value'] >= ($goal['value'] ?? 0)];
        if (!empty($goal['must'])) {
            $met['must'] = $finished($goal['must']);
        }
        $goals = array_intersect_key($met, ['value' => 1, 'must' => 1]);
        $broken = (int)!$met['capacity'] + (int)!$met['commitment'];
        $fraction = $broken > 1 ? 0 : fixed::ratio(count(array_filter($goals)), count($goals) * ($broken + 1));
        return ['fraction' => $fraction, 'met' => $met, 'committed' => $sprint['committed'],
            'points' => $sprint['points'], 'value' => $sprint['value']];
    }

    /**
     * Mark a user story with its acceptance criteria.
     *
     * @param array $reference its rules
     * @param array $answer a story model
     * @return array the result of the lint with fraction
     */
    public static function grade_doc(array $reference, array $answer): array {
        $result = process_lint::lint($answer, $reference['rules'] ?? []);
        $fraction = fixed::ratio(count(array_filter($result['checks'])), count($result['checks']));
        return ['fraction' => $fraction] + $result;
    }

    /**
     * Mark the numbers a student worked out from the status of a project: ratios are right within 0.005, a forecast of
     * the cost within 1 % of the budget, the variances exactly, and the words must be the same.
     *
     * @param array $reference an evm model with the ask list
     * @param array $answer an evm model with the answer
     * @return array fraction, right, total, wrong
     */
    public static function grade_evm(array $reference, array $answer): array {
        $result = process_evm::compute($reference);
        $keys = $reference['ask'] ?? ['cv', 'sv', 'cpi', 'spi', 'eac'];
        $asked = array_values(array_filter($keys, fn($key) => $result[$key] !== null));
        $given = $answer['answer'] ?? [];
        $wrong = [];
        foreach ($asked as $key) {
            $value = $given[$key] ?? null;
            if (isset(process_model::EVM_WORDS[$key])) {
                $near = $value === $result[$key];
            } else {
                $limit = in_array($key, ['eac', 'etc', 'vac'], true) ? fixed::div_round($reference['bac'], 100) : 0;
                if (in_array($key, process_evm::RATIOS, true)) {
                    $limit = 5;
                }
                $near = is_int($value) && abs($value - $result[$key]) <= $limit;
            }
            if (!$near) {
                $wrong[] = $key;
            }
        }
        $right = count($asked) - count($wrong);
        return ['fraction' => $asked ? fixed::ratio($right, count($asked)) : 0, 'right' => $right,
            'total' => count($asked), 'wrong' => $wrong];
    }

    /**
     * What a student starts an exercise with.
     *
     * @param \stdClass $model a valid process model
     * @return \stdClass
     */
    public static function start_of(\stdClass $model): \stdClass {
        $start = json_decode(json_encode($model));
        if ($model->kind === 'order' || $model->kind === 'sort') {
            $texts = array_column($model->cards, 'text');
            $shuffled = (new prng($model->seed ?? 1))->shuffle($texts);
            // A shuffle that happens to give the solution is turned by one place.
            if (count($texts) > 1 && $shuffled === $texts) {
                $shuffled[] = array_shift($shuffled);
            }
            $start->cards = array_map(fn($text) => (object)['text' => $text], $shuffled);
        } else if ($model->kind === 'scrum') {
            unset($start->plans);
        } else if ($model->kind === 'evm') {
            unset($start->answer);
        } else if ($model->kind === 'story') {
            $start->story = '';
            $start->criteria = '';
            if (isset($start->rules)) {
                unset($start->rules->terms);
            }
        }
        return $start;
    }
}
