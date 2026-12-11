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
 * The checks order_sort, scrum_sim, doc_lint, evm and risk over models as arrays, and what a student starts from.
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
     * Mark a user story with its acceptance criteria, or the sections of a form.
     *
     * @param array $reference its rules; for a form (kind form) also its sections
     * @param array $answer a story model, or a form with the texts of its sections
     * @return array the result of the lint with fraction
     */
    public static function grade_doc(array $reference, array $answer): array {
        $result = ($reference['kind'] ?? '') === 'form' ? process_lint::lint_form($reference, $answer)
            : process_lint::lint($answer, $reference['rules'] ?? []);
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
     * A whole number within a distance of the right one.
     *
     * @param mixed $value
     * @param int $right
     * @param int $limit
     * @return bool
     */
    private static function within($value, int $right, int $limit = 0): bool {
        return is_int($value) && abs($value - $right) <= $limit;
    }

    /**
     * The single checks of a risk register: [key, right] pairs.
     *
     * @param array $reference
     * @param array $given
     * @return array[]
     */
    private static function risk_checks(array $reference, array $given): array {
        $result = process_risk::assess($reference);
        $keys = array_filter(
            $reference['ask'] ?? process_model::ASK_OF_KIND['risk'],
            fn($key) => ($key !== 'emv' && $key !== 'total') || $result['total'] !== null
        );
        $checks = [];
        foreach ($keys as $key) {
            if ($key === 'total') {
                $known = count(array_filter(array_column($result['rows'], 'emv'), fn($v) => $v !== null));
                $checks[] = [$key, self::within($given['total'] ?? null, $result['total'], $known)];
            } else if ($key === 'top') {
                $checks[] = [$key, ($given['top'] ?? null) === $result['top']];
            } else {
                foreach ($result['rows'] as $i => $row) {
                    if ($row[$key] === null) {
                        continue;
                    }
                    $value = $given[$key][$i] ?? null;
                    $checks[] = [$key, $key === 'level' ? $value === $row['level']
                        : self::within($value, $row[$key], $key === 'emv' ? 1 : 0)];
                }
            }
        }
        return $checks;
    }

    /**
     * The single checks of a Monte Carlo run.
     *
     * @param array $reference
     * @param array $given
     * @return array[]
     */
    private static function montecarlo_checks(array $reference, array $given): array {
        $result = process_risk::simulate($reference);
        $checks = [];
        foreach ($reference['ask'] ?? process_model::ASK_OF_KIND['montecarlo'] as $key) {
            if ($result[$key] !== null) {
                $checks[] = [$key, self::within($given[$key] ?? null, $result[$key], $key === 'chance' ? 1 : 0)];
            }
        }
        return $checks;
    }

    /**
     * The single checks of make or buy.
     *
     * @param array $reference
     * @param array $given
     * @return array[]
     */
    private static function makebuy_checks(array $reference, array $given): array {
        $result = process_procure::make_buy($reference);
        $checks = [];
        foreach ($reference['ask'] ?? process_model::ASK_OF_KIND['makebuy'] as $key) {
            if ($result[$key] !== null) {
                $checks[] = [$key, $key === 'best' ? ($given['best'] ?? null) === $result['best']
                    : self::within($given[$key] ?? null, $result[$key])];
            }
        }
        return $checks;
    }

    /**
     * The single checks of the weighted score of vendors.
     *
     * @param array $reference
     * @param array $given
     * @return array[]
     */
    private static function vendors_checks(array $reference, array $given): array {
        $result = process_procure::rate($reference);
        $checks = [];
        foreach ($reference['ask'] ?? process_model::ASK_OF_KIND['vendors'] as $key) {
            if ($key === 'best') {
                $checks[] = [$key, in_array($given['best'] ?? null, $result['tied'], true)];
                continue;
            }
            foreach ($result['totals'] as $i => $total) {
                $checks[] = [$key, self::within($given['totals'][$i] ?? null, $total)];
            }
        }
        return $checks;
    }

    /**
     * The single checks of the grid of stakeholders.
     *
     * @param array $reference
     * @param array $given
     * @return array[]
     */
    private static function stakeholders_checks(array $reference, array $given): array {
        $result = process_govern::grid($reference);
        $checks = [];
        foreach ($reference['ask'] ?? process_model::ASK_OF_KIND['stakeholders'] as $key) {
            if ($key === 'quadrant') {
                foreach ($result['rows'] as $i => $row) {
                    $checks[] = [$key, ($given['quadrant'][$i] ?? null) === $row['quadrant']];
                }
            } else {
                $checks[] = [$key, ($given[$key] ?? null) === $result[$key]];
            }
        }
        return $checks;
    }

    /**
     * The single checks of the effect of change requests.
     *
     * @param array $reference
     * @param array $given
     * @return array[]
     */
    private static function change_checks(array $reference, array $given): array {
        $result = process_govern::impact($reference);
        $checks = [];
        foreach ($reference['ask'] ?? process_model::ASK_OF_KIND['change'] as $key) {
            if ($result[$key] === null) {
                continue;
            }
            if ($key === 'route') {
                foreach ($result['route'] as $i => $route) {
                    $checks[] = [$key, ($given['route'][$i] ?? null) === $route];
                }
            } else {
                $checks[] = [$key, self::within($given[$key] ?? null, $result[$key], str_ends_with($key, 'pct') ? 1 : 0)];
            }
        }
        return $checks;
    }

    /**
     * Mark the numbers a student worked out in an exercise of risk or procurement: a risk register, a Monte Carlo run,
     * make or buy, the weighted score of vendors, the grid of stakeholders and the effect of change requests. Each asked
     * number counts the same; the money of a risk may be one off, the total as many off as there are values, and the
     * chance and the percents of a change one percent.
     *
     * @param array $reference a risk, montecarlo, makebuy, vendors, stakeholders or change model with the ask list
     * @param array $answer a model of the same kind with the answer
     * @return array fraction, right, total, wrong (the keys that were not right) and keys (all that were asked)
     */
    public static function grade_risk(array $reference, array $answer): array {
        $given = $answer['answer'] ?? [];
        $checks = match ($reference['kind']) {
            'risk' => self::risk_checks($reference, $given),
            'montecarlo' => self::montecarlo_checks($reference, $given),
            'makebuy' => self::makebuy_checks($reference, $given),
            'stakeholders' => self::stakeholders_checks($reference, $given),
            'change' => self::change_checks($reference, $given),
            default => self::vendors_checks($reference, $given),
        };
        $wrong = [];
        $keys = [];
        $right = 0;
        foreach ($checks as [$key, $ok]) {
            $keys[$key] = true;
            $right += (int)$ok;
            if (!$ok) {
                $wrong[$key] = true;
            }
        }
        return ['fraction' => $checks ? fixed::ratio($right, count($checks)) : 0, 'right' => $right,
            'total' => count($checks), 'wrong' => array_keys($wrong), 'keys' => array_keys($keys)];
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
        } else if (in_array($model->kind, ['evm', 'risk', 'montecarlo', 'makebuy', 'vendors', 'stakeholders', 'change'], true)) {
            unset($start->answer);
        } else if ($model->kind === 'form') {
            $start->sections = array_map(function ($s) {
                return (object)array_intersect_key((array)$s, ['title' => 1, 'words' => 1]);
            }, $start->sections);
            unset($start->rules);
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
