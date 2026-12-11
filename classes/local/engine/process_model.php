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
 * The formats of the process exercises, the PHP copy of filter_projectlab/engine/process/model.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * Validates cards, Scrum, Kanban and story models with the same error codes as in the browser.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_model {
    /** @var string[] Schema of every kind. */
    public const SCHEMA_OF_KIND = [
        'order' => 'projectlab-cards-v1', 'sort' => 'projectlab-cards-v1', 'scrum' => 'projectlab-scrum-v1',
        'kanban' => 'projectlab-kanban-v1', 'story' => 'projectlab-doc-v1', 'evm' => 'projectlab-evm-v1',
        'risk' => 'projectlab-risk-v1', 'montecarlo' => 'projectlab-risk-v1', 'makebuy' => 'projectlab-procure-v1',
        'vendors' => 'projectlab-procure-v1', 'form' => 'projectlab-doc-v1', 'stakeholders' => 'projectlab-govern-v1',
        'change' => 'projectlab-govern-v1',
    ];

    /** @var string[][] The values the exercises of risk and procurement can ask for. */
    public const ASK_OF_KIND = [
        'risk' => ['score', 'level', 'emv', 'total', 'top'],
        'montecarlo' => ['chance', 'p50', 'p80', 'p90', 'base'],
        'makebuy' => ['make', 'buy', 'best', 'breakeven'],
        'vendors' => ['totals', 'best'],
        'stakeholders' => ['quadrant', 'closely', 'top'],
        'change' => ['newdays', 'newcost', 'dayspct', 'costpct', 'route', 'boards'],
    ];

    /** @var string[] The levels of a risk. */
    public const LEVELS = ['low', 'medium', 'high'];

    /** @var string[] The words that tell whether to make or to buy. */
    public const BEST_WORDS = ['make', 'buy', 'equal'];

    /** @var string[] The values an earned value exercise can ask for; the last two are words. */
    public const EVM_KEYS = ['cv', 'sv', 'cpi', 'spi', 'eac', 'etc', 'vac', 'tcpi', 'coststatus', 'timestatus'];

    /** @var string[] How the estimate at completion is worked out. */
    public const EVM_METHODS = ['typical', 'atypical', 'combined'];

    /** @var string[][] The words of the values that are words. */
    public const EVM_WORDS = ['coststatus' => ['over', 'on', 'under'], 'timestatus' => ['behind', 'on', 'ahead']];

    /** @var int[] The same limits as in the browser. */
    public const LIMITS = ['bytes' => 131072, 'cards' => 60, 'card' => 200, 'categories' => 12, 'name' => 100,
        'text' => 4000, 'members' => 20, 'items' => 100, 'events' => 50, 'sprints' => 10, 'days' => 20, 'perday' => 50,
        'points' => 100, 'value' => 1000, 'capacity' => 1000, 'spread' => 20, 'columns' => 8, 'wip' => 50, 'workers' => 20,
        'work' => 100, 'board' => 200, 'scenarios' => 10, 'terms' => 20, 'seed' => 4294967295, 'periods' => 24,
        'money' => 1000000000, 'answer' => 1000000000000, 'risks' => 30, 'scale' => 5, 'percent' => 100,
        'runs' => 2000, 'deadline' => 9999, 'mcactivities' => 50, 'quantity' => 1000000, 'unit' => 1000000,
        'criteria' => 10, 'vendors' => 10, 'weight' => 100, 'rating' => 10, 'sections' => 20, 'words' => 500,
        'people' => 30, 'grade' => 10, 'requests' => 20, 'change' => 9999];

    /**
     * Parse and validate the JSON text of a process model.
     *
     * @param mixed $raw
     * @return array [\stdClass|null $model, string[] $errors]
     */
    public static function parse($raw): array {
        if (!is_string($raw)) {
            return [null, ['not_json']];
        }
        if (strlen($raw) > self::LIMITS['bytes']) {
            return [null, ['too_large']];
        }
        $model = json_decode($raw);
        if ($model === null && trim($raw) !== 'null') {
            return [null, ['not_json']];
        }
        $errors = self::validate($model);
        return [$errors ? null : $model, $errors];
    }

    /**
     * Validate a decoded model.
     *
     * @param mixed $model
     * @return string[] error codes in the order found, each once
     */
    public static function validate($model): array {
        if (!($model instanceof \stdClass)) {
            return ['not_object'];
        }
        $kind = $model->kind ?? null;
        if (!is_string($kind) || !isset(self::SCHEMA_OF_KIND[$kind])) {
            return ['kind'];
        }
        $errors = [];
        if (($model->schema ?? null) !== self::SCHEMA_OF_KIND[$kind]) {
            $errors['schema'] = true;
        }
        if (property_exists($model, 'meta')) {
            $meta = $model->meta;
            $ok = $meta instanceof \stdClass && (!property_exists($meta, 'title') ||
                (is_string($meta->title) && self::length($meta->title) <= 200));
            if (!$ok) {
                $errors['meta'] = true;
            }
        }
        if (!self::optional_int($model, 'seed', 0, self::LIMITS['seed'])) {
            $errors['seed'] = true;
        }
        if ($kind === 'order' || $kind === 'sort') {
            self::check_cards($model, $errors);
        } else if ($kind === 'scrum') {
            self::check_scrum($model, $errors);
        } else if ($kind === 'kanban') {
            self::check_kanban($model, $errors);
        } else if ($kind === 'evm') {
            self::check_evm($model, $errors);
        } else if ($kind === 'risk') {
            self::check_risk($model, $errors);
        } else if ($kind === 'montecarlo') {
            self::check_montecarlo($model, $errors);
        } else if ($kind === 'makebuy') {
            self::check_makebuy($model, $errors);
        } else if ($kind === 'vendors') {
            self::check_vendors($model, $errors);
        } else if ($kind === 'form') {
            self::check_form($model, $errors);
        } else if ($kind === 'stakeholders') {
            self::check_stakeholders($model, $errors);
        } else if ($kind === 'change') {
            self::check_change($model, $errors);
        } else {
            self::check_doc($model, $errors);
        }
        return array_keys($errors);
    }

    /**
     * Length in characters.
     *
     * @param string $text
     * @return int
     */
    private static function length(string $text): int {
        return \core_text::strlen($text);
    }

    /**
     * A text that is not blank and not too long.
     *
     * @param mixed $value
     * @param int $max
     * @return bool
     */
    private static function is_name($value, int $max = 100): bool {
        return is_string($value) && !preg_match('/\A[ \t\r\n]*\z/', $value) && self::length($value) <= $max;
    }

    /**
     * An integer in a range.
     *
     * @param mixed $value
     * @param int $min
     * @param int $max
     * @return bool
     */
    private static function is_int_in($value, int $min, int $max): bool {
        return is_int($value) && $value >= $min && $value <= $max;
    }

    /**
     * A property that is missing or an integer in a range.
     *
     * @param \stdClass $object
     * @param string $name
     * @param int $min
     * @param int $max
     * @return bool
     */
    private static function optional_int(\stdClass $object, string $name, int $min, int $max): bool {
        return !property_exists($object, $name) || self::is_int_in($object->$name, $min, $max);
    }

    /**
     * A list that is not too long and whose entries all pass.
     *
     * @param mixed $value
     * @param int $max
     * @param callable $test
     * @return bool
     */
    private static function is_list($value, int $max, callable $test): bool {
        if (!is_array($value) || count($value) > $max) {
            return false;
        }
        foreach ($value as $entry) {
            if (!$test($entry)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Has a list no value twice?
     *
     * @param array $list of strings
     * @return bool
     */
    private static function unique(array $list): bool {
        return count(array_unique($list, SORT_STRING)) === count($list);
    }

    /**
     * Cards to order or sort.
     *
     * @param \stdClass $model
     * @param array $errors added to
     */
    private static function check_cards(\stdClass $model, array &$errors): void {
        $sort = $model->kind === 'sort';
        $categories = $model->categories ?? null;
        if (
            $sort && !(self::is_list($categories, self::LIMITS['categories'], fn($c) => self::is_name($c))
                && self::unique($categories))
        ) {
            $errors['categories'] = true;
        }
        $card = fn($c) => $c instanceof \stdClass && self::is_name($c->text ?? null, self::LIMITS['card'])
            && (!property_exists($c, 'category') || ($sort && self::is_name($c->category)));
        $cards = $model->cards ?? null;
        if (!self::is_list($cards, self::LIMITS['cards'], $card)) {
            $errors['cards'] = true;
            return;
        }
        if (!self::unique(array_column($cards, 'text'))) {
            $errors['card_twice'] = true;
        }
        if ($sort && !isset($errors['categories'])) {
            foreach ($cards as $one) {
                if (property_exists($one, 'category') && !in_array($one->category, $categories, true)) {
                    $errors['card_category'] = true;
                }
            }
        }
    }

    /**
     * Objects with unique ids and a name.
     *
     * @param mixed $list
     * @param int $max
     * @param string $code
     * @param array $errors added to
     * @param callable $test
     * @return array the ids as keys
     */
    private static function check_ids($list, int $max, string $code, array &$errors, callable $test): array {
        $ids = [];
        $shape = fn($i) => $i instanceof \stdClass && is_string($i->id ?? null)
            && preg_match('/\A[A-Za-z0-9_-]{1,32}\z/', $i->id) && self::is_name($i->name ?? null);
        if (!self::is_list($list, $max, $shape)) {
            $errors[$code] = true;
            return $ids;
        }
        foreach ($list as $item) {
            if (isset($ids[$item->id]) || !$test($item)) {
                $errors[$code] = true;
            }
            $ids[$item->id] = true;
        }
        return $ids;
    }

    /**
     * A Scrum team, backlog and its events.
     *
     * @param \stdClass $model
     * @param array $errors added to
     */
    private static function check_scrum(\stdClass $model, array &$errors): void {
        if (
            !self::is_int_in($model->sprintDays ?? null, 1, self::LIMITS['days'])
            || !self::optional_int($model, 'sprints', 1, self::LIMITS['sprints'])
            || !self::is_int_in($model->capacity ?? null, 0, self::LIMITS['capacity'])
            || !self::optional_int($model, 'spread', 0, self::LIMITS['spread'])
        ) {
            $errors['sprint'] = true;
        }
        $member = fn($m) => $m instanceof \stdClass && self::is_name($m->name ?? null)
            && self::is_int_in($m->perDay ?? null, 0, self::LIMITS['perday']);
        $members = self::is_list($model->members ?? null, self::LIMITS['members'], $member)
            ? array_column($model->members, 'name') : null;
        if ($members === null || !self::unique($members)) {
            $errors['members'] = true;
        }
        $ids = self::check_ids(
            $model->items ?? null,
            self::LIMITS['items'],
            'backlog',
            $errors,
            fn($i) => self::is_int_in($i->points ?? null, 1, self::LIMITS['points'])
                && self::optional_int($i, 'value', 0, self::LIMITS['value'])
        );
        $known = fn($id) => is_string($id) && isset($ids[$id]);
        $event = fn($e) => $e instanceof \stdClass && in_array($e->type ?? null, ['block', 'absence', 'add'], true)
            && self::is_int_in($e->sprint ?? null, 1, self::LIMITS['sprints'])
            && self::is_int_in($e->day ?? null, 1, self::LIMITS['days'])
            && self::optional_int($e, 'days', 1, self::LIMITS['days'])
            && ($e->type === 'absence' ? in_array($e->member ?? null, $members ?? [], true) : $known($e->item ?? null));
        if (property_exists($model, 'events') && !self::is_list($model->events, self::LIMITS['events'], $event)) {
            $errors['events'] = true;
        }
        $refs = fn($list) => self::is_list($list, self::LIMITS['items'], $known) && self::unique($list);
        if (property_exists($model, 'plans') && !self::is_list($model->plans, self::LIMITS['sprints'], $refs)) {
            $errors['plan'] = true;
        }
        if (property_exists($model, 'goal')) {
            $goal = $model->goal;
            $ok = $goal instanceof \stdClass && self::optional_int($goal, 'value', 0, 1000000)
                && (!property_exists($goal, 'must') || $refs($goal->must));
            if (!$ok) {
                $errors['goal'] = true;
            }
        }
    }

    /**
     * A Kanban board.
     *
     * @param \stdClass $model
     * @param array $errors added to
     */
    private static function check_kanban(\stdClass $model, array &$errors): void {
        $columns = self::check_ids(
            $model->columns ?? null,
            self::LIMITS['columns'],
            'columns',
            $errors,
            fn($c) => self::optional_int($c, 'wip', 0, self::LIMITS['wip'])
                && self::optional_int($c, 'workers', 0, self::LIMITS['workers'])
        );
        if (count($columns) < 3) {
            $errors['columns'] = true;
        }
        self::check_ids(
            $model->items ?? null,
            self::LIMITS['board'],
            'board_items',
            $errors,
            function ($item) use ($columns) {
                if (!property_exists($item, 'work')) {
                    return true;
                }
                if (!($item->work instanceof \stdClass)) {
                    return false;
                }
                foreach ((array)$item->work as $id => $points) {
                    if (!isset($columns[$id]) || !self::is_int_in($points, 0, self::LIMITS['work'])) {
                        return false;
                    }
                }
                return true;
            }
        );
    }

    /**
     * An earned value exercise.
     *
     * @param \stdClass $model
     * @param array $errors added to
     */
    private static function check_evm(\stdClass $model, array &$errors): void {
        if (!self::is_int_in($model->bac ?? null, 1, self::LIMITS['money'])) {
            $errors['bac'] = true;
        }
        $period = fn($p) => $p instanceof \stdClass && self::is_name($p->name ?? null)
            && self::is_int_in($p->pv ?? null, 0, self::LIMITS['money'])
            && self::optional_int($p, 'ev', 0, self::LIMITS['money'])
            && self::optional_int($p, 'ac', 0, self::LIMITS['money'])
            && property_exists($p, 'ev') === property_exists($p, 'ac');
        $periods = $model->periods ?? null;
        if (!self::is_list($periods, self::LIMITS['periods'], $period) || !$periods) {
            $errors['periods'] = true;
        } else {
            // The actual values run from the first period to the status date without a gap.
            $known = array_map(fn($p) => property_exists($p, 'ev'), array_values($periods));
            $gap = false;
            foreach ($known as $i => $value) {
                $gap = $gap || ($i > 0 && $value && !$known[$i - 1]);
            }
            if (!$known[0] || $gap) {
                $errors['status'] = true;
            }
        }
        if (property_exists($model, 'ask')) {
            $ok = self::is_list(
                $model->ask,
                count(self::EVM_KEYS),
                fn($k) => is_string($k) && in_array($k, self::EVM_KEYS, true)
            ) && self::unique($model->ask);
            if (!$ok) {
                $errors['ask'] = true;
            }
        }
        $method = $model->method ?? null;
        if (property_exists($model, 'method') && !(is_string($method) && in_array($method, self::EVM_METHODS, true))) {
            $errors['method'] = true;
        }
        if (property_exists($model, 'answer')) {
            $ok = $model->answer instanceof \stdClass;
            foreach ($ok ? get_object_vars($model->answer) : [] as $key => $value) {
                $key = (string)$key;
                $good = in_array($key, self::EVM_KEYS, true) && (isset(self::EVM_WORDS[$key])
                    ? is_string($value) && in_array($value, self::EVM_WORDS[$key], true)
                    : self::is_int_in($value, -self::LIMITS['answer'], self::LIMITS['answer']));
                $ok = $ok && $good;
            }
            if (!$ok) {
                $errors['answer'] = true;
            }
        }
    }

    /**
     * A list whose entries are integers in a range or null (not filled in yet).
     *
     * @param mixed $list
     * @param int $max
     * @param int $min
     * @param int $top
     * @return bool
     */
    private static function is_filled($list, int $max, int $min, int $top): bool {
        return self::is_list($list, $max, fn($v) => $v === null || self::is_int_in($v, $min, $top));
    }

    /**
     * Is a list of the keys that an exercise may ask for valid?
     *
     * @param \stdClass $model
     * @param string $kind
     * @return bool
     */
    private static function ask_ok(\stdClass $model, string $kind): bool {
        $keys = self::ASK_OF_KIND[$kind];
        return !property_exists($model, 'ask') || (self::is_list(
            $model->ask,
            count($keys),
            fn($k) => is_string($k) && in_array($k, $keys, true)
        ) && self::unique($model->ask));
    }

    /**
     * A risk register.
     *
     * @param \stdClass $model
     * @param array $errors added to
     */
    private static function check_risk(\stdClass $model, array &$errors): void {
        $risk = fn($r) => $r instanceof \stdClass && self::is_name($r->name ?? null)
            && self::is_int_in($r->p ?? null, 1, self::LIMITS['scale'])
            && self::is_int_in($r->i ?? null, 1, self::LIMITS['scale'])
            && self::optional_int($r, 'prob', 0, self::LIMITS['percent'])
            && self::optional_int($r, 'cost', -self::LIMITS['money'], self::LIMITS['money'])
            && property_exists($r, 'prob') === property_exists($r, 'cost');
        $risks = $model->risks ?? null;
        if (
            !self::is_list($risks, self::LIMITS['risks'], $risk) || !$risks
            || !self::unique(array_column($risks, 'name'))
        ) {
            $errors['risks'] = true;
        }
        if (!self::ask_ok($model, 'risk')) {
            $errors['ask'] = true;
        }
        if (property_exists($model, 'answer')) {
            $answer = $model->answer;
            $count = is_array($risks) ? count($risks) : 0;
            $money = self::LIMITS['answer'];
            $ok = $answer instanceof \stdClass
                && !array_diff(array_map('strval', array_keys(get_object_vars($answer))), self::ASK_OF_KIND['risk'])
                && (!property_exists($answer, 'score') || self::is_filled($answer->score, $count, 0, 25))
                && (!property_exists($answer, 'level')
                    || self::is_list($answer->level, $count, fn($v) => $v === null || in_array($v, self::LEVELS, true)))
                && (!property_exists($answer, 'emv') || self::is_filled($answer->emv, $count, -$money, $money))
                && self::optional_int($answer, 'total', -$money, $money)
                && self::optional_int($answer, 'top', 1, self::LIMITS['risks']);
            if (!$ok) {
                $errors['answer'] = true;
            }
        }
    }

    /**
     * A schedule with three-point estimates to simulate.
     *
     * @param \stdClass $model
     * @param array $errors added to
     */
    private static function check_montecarlo(\stdClass $model, array &$errors): void {
        $activities = is_array($model->activities ?? null) ? $model->activities : [];
        $plan = plan_model::validate((object)['schema' => plan_model::SCHEMA, 'kind' => 'schedule',
            'activities' => $activities, 'resources' => []]);
        if ($plan || !$activities || count($activities) > self::LIMITS['mcactivities']) {
            $errors['activities'] = true;
        }
        if (!self::optional_int($model, 'runs', 10, self::LIMITS['runs'])) {
            $errors['runs'] = true;
        }
        if (!self::optional_int($model, 'deadline', 1, self::LIMITS['deadline'])) {
            $errors['deadline'] = true;
        }
        if (!self::ask_ok($model, 'montecarlo')) {
            $errors['ask'] = true;
        }
        if (property_exists($model, 'answer')) {
            $ok = $model->answer instanceof \stdClass;
            foreach ($ok ? get_object_vars($model->answer) : [] as $key => $value) {
                $ok = $ok && in_array((string)$key, self::ASK_OF_KIND['montecarlo'], true)
                    && self::is_int_in($value, 0, self::LIMITS['answer']);
            }
            if (!$ok) {
                $errors['answer'] = true;
            }
        }
    }

    /**
     * Make or buy.
     *
     * @param \stdClass $model
     * @param array $errors added to
     */
    private static function check_makebuy(\stdClass $model, array &$errors): void {
        $side = fn($s) => $s instanceof \stdClass && self::is_int_in($s->fixed ?? null, 0, self::LIMITS['money'])
            && self::is_int_in($s->unit ?? null, 0, self::LIMITS['unit']);
        if (
            !$side($model->make ?? null) || !$side($model->buy ?? null)
            || !self::is_int_in($model->quantity ?? null, 1, self::LIMITS['quantity'])
        ) {
            $errors['makebuy'] = true;
        }
        if (!self::ask_ok($model, 'makebuy')) {
            $errors['ask'] = true;
        }
        if (property_exists($model, 'answer')) {
            $ok = $model->answer instanceof \stdClass;
            foreach ($ok ? get_object_vars($model->answer) : [] as $key => $value) {
                $key = (string)$key;
                $ok = $ok && in_array($key, self::ASK_OF_KIND['makebuy'], true)
                    && ($key === 'best' ? in_array($value, self::BEST_WORDS, true)
                        : self::is_int_in($value, 0, self::LIMITS['answer']));
            }
            if (!$ok) {
                $errors['answer'] = true;
            }
        }
    }

    /**
     * A weighted matrix of vendors.
     *
     * @param \stdClass $model
     * @param array $errors added to
     */
    private static function check_vendors(\stdClass $model, array &$errors): void {
        $criterion = fn($c) => $c instanceof \stdClass && self::is_name($c->name ?? null)
            && self::is_int_in($c->weight ?? null, 1, self::LIMITS['weight']);
        $criteria = $model->criteria ?? null;
        $good = self::is_list($criteria, self::LIMITS['criteria'], $criterion) && count($criteria) >= 2
            && self::unique(array_column($criteria, 'name'));
        if (!$good) {
            $errors['criteria'] = true;
        }
        $width = $good ? count($criteria) : 0;
        $vendor = fn($v) => $v instanceof \stdClass && self::is_name($v->name ?? null)
            && self::is_list($v->scores ?? null, $width, fn($n) => self::is_int_in($n, 0, self::LIMITS['rating']))
            && count($v->scores) === $width;
        $vendors = $model->vendors ?? null;
        if (
            !self::is_list($vendors, self::LIMITS['vendors'], $vendor) || count($vendors) < 2
            || !self::unique(array_column($vendors, 'name'))
        ) {
            $errors['vendors'] = true;
        }
        if (!self::ask_ok($model, 'vendors')) {
            $errors['ask'] = true;
        }
        if (property_exists($model, 'answer')) {
            $answer = $model->answer;
            $count = is_array($vendors) ? count($vendors) : 0;
            $ok = $answer instanceof \stdClass
                && !array_diff(array_map('strval', array_keys(get_object_vars($answer))), self::ASK_OF_KIND['vendors'])
                && (!property_exists($answer, 'totals')
                    || self::is_filled($answer->totals, $count, 0, self::LIMITS['answer']))
                && self::optional_int($answer, 'best', 1, self::LIMITS['vendors']);
            if (!$ok) {
                $errors['answer'] = true;
            }
        }
    }

    /**
     * A form of sections and its rules.
     *
     * @param \stdClass $model
     * @param array $errors added to
     */
    private static function check_form(\stdClass $model, array &$errors): void {
        $section = fn($s) => $s instanceof \stdClass && self::is_name($s->title ?? null)
            && self::optional_int($s, 'words', 1, self::LIMITS['words'])
            && (!property_exists($s, 'text') || (is_string($s->text) && self::length($s->text) <= self::LIMITS['text']));
        $sections = $model->sections ?? null;
        if (
            !self::is_list($sections, self::LIMITS['sections'], $section) || !$sections
            || !self::unique(array_column($sections, 'title'))
        ) {
            $errors['sections'] = true;
        }
        if (property_exists($model, 'rules')) {
            $rules = $model->rules;
            $ok = $rules instanceof \stdClass && (!property_exists($rules, 'terms')
                || self::is_list($rules->terms, self::LIMITS['terms'], fn($t) => self::is_name($t)));
            if (!$ok) {
                $errors['doc_rules'] = true;
            }
        }
    }

    /**
     * The stakeholders of a project with power and interest.
     *
     * @param \stdClass $model
     * @param array $errors added to
     */
    private static function check_stakeholders(\stdClass $model, array &$errors): void {
        $person = fn($p) => $p instanceof \stdClass && self::is_name($p->name ?? null)
            && self::is_int_in($p->power ?? null, 1, self::LIMITS['grade'])
            && self::is_int_in($p->interest ?? null, 1, self::LIMITS['grade']);
        $people = $model->people ?? null;
        if (
            !self::is_list($people, self::LIMITS['people'], $person) || !$people
            || !self::unique(array_column($people, 'name'))
        ) {
            $errors['people'] = true;
        }
        if (!self::optional_int($model, 'split', 1, self::LIMITS['grade'] - 1)) {
            $errors['split'] = true;
        }
        if (!self::ask_ok($model, 'stakeholders')) {
            $errors['ask'] = true;
        }
        if (property_exists($model, 'answer')) {
            $answer = $model->answer;
            $count = is_array($people) ? count($people) : 0;
            $ok = $answer instanceof \stdClass
                && !array_diff(array_map('strval', array_keys(get_object_vars($answer))), self::ASK_OF_KIND['stakeholders'])
                && (!property_exists($answer, 'quadrant') || self::is_list(
                    $answer->quadrant,
                    $count,
                    fn($v) => $v === null || in_array($v, process_govern::QUADRANTS, true)
                ))
                && self::optional_int($answer, 'closely', 0, self::LIMITS['people'])
                && self::optional_int($answer, 'top', 1, self::LIMITS['people']);
            if (!$ok) {
                $errors['answer'] = true;
            }
        }
    }

    /**
     * A baseline and the change requests against it.
     *
     * @param \stdClass $model
     * @param array $errors added to
     */
    private static function check_change(\stdClass $model, array &$errors): void {
        $base = $model->base ?? null;
        if (
            !($base instanceof \stdClass && self::is_int_in($base->days ?? null, 1, self::LIMITS['deadline'])
            && self::is_int_in($base->cost ?? null, 0, self::LIMITS['money']))
        ) {
            $errors['base'] = true;
        }
        if (!self::optional_int($model, 'tolerance', 0, self::LIMITS['percent'])) {
            $errors['tolerance'] = true;
        }
        $request = fn($r) => $r instanceof \stdClass && self::is_name($r->name ?? null)
            && self::is_int_in($r->days ?? null, -self::LIMITS['change'], self::LIMITS['change'])
            && self::is_int_in($r->cost ?? null, -self::LIMITS['money'], self::LIMITS['money']);
        $requests = $model->requests ?? null;
        if (
            !self::is_list($requests, self::LIMITS['requests'], $request) || !$requests
            || !self::unique(array_column($requests, 'name'))
        ) {
            $errors['requests'] = true;
        }
        if (!self::ask_ok($model, 'change')) {
            $errors['ask'] = true;
        }
        if (property_exists($model, 'answer')) {
            $answer = $model->answer;
            $count = is_array($requests) ? count($requests) : 0;
            $money = self::LIMITS['answer'];
            $ok = $answer instanceof \stdClass
                && !array_diff(array_map('strval', array_keys(get_object_vars($answer))), self::ASK_OF_KIND['change'])
                && self::optional_int($answer, 'newdays', -$money, $money)
                && self::optional_int($answer, 'newcost', -$money, $money)
                && self::optional_int($answer, 'dayspct', -$money, $money)
                && self::optional_int($answer, 'costpct', -$money, $money)
                && (!property_exists($answer, 'route') || self::is_list(
                    $answer->route,
                    $count,
                    fn($v) => $v === null || in_array($v, process_govern::ROUTES, true)
                ))
                && self::optional_int($answer, 'boards', 0, self::LIMITS['requests']);
            if (!$ok) {
                $errors['answer'] = true;
            }
        }
    }

    /**
     * A story and its rules.
     *
     * @param \stdClass $model
     * @param array $errors added to
     */
    private static function check_doc(\stdClass $model, array &$errors): void {
        foreach (['story', 'criteria'] as $field) {
            if (
                property_exists($model, $field)
                && !(is_string($model->$field) && self::length($model->$field) <= self::LIMITS['text'])
            ) {
                $errors['doc_text'] = true;
            }
        }
        if (property_exists($model, 'rules')) {
            $rules = $model->rules;
            $ok = $rules instanceof \stdClass && self::optional_int($rules, 'scenarios', 1, self::LIMITS['scenarios'])
                && (!property_exists($rules, 'terms')
                    || self::is_list($rules->terms, self::LIMITS['terms'], fn($t) => self::is_name($t)));
            if (!$ok) {
                $errors['doc_rules'] = true;
            }
        }
    }
}
