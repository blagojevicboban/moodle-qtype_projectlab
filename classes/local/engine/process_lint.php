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
 * Checks of a user story, the PHP copy of filter_projectlab/engine/process/lint.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_projectlab\local\engine;

/**
 * A user story with its acceptance criteria, in English and in Serbian (Latin or Cyrillic).
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_lint {
    /** @var string[] Serbian Cyrillic and marked Latin letters to plain Latin. */
    private const LETTERS = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'ђ' => 'dj', 'е' => 'e', 'ж' => 'z', 'з' => 'z',
        'и' => 'i', 'ј' => 'j', 'к' => 'k', 'л' => 'l', 'љ' => 'lj', 'м' => 'm', 'н' => 'n', 'њ' => 'nj', 'о' => 'o',
        'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'ћ' => 'c', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'c',
        'ч' => 'c', 'џ' => 'dz', 'ш' => 's', 'č' => 'c', 'ć' => 'c', 'š' => 's', 'ž' => 'z', 'đ' => 'dj',
    ];

    /** @var string[] The parts of a story. */
    private const PARTS = [
        'role' => '/(?:^|[^a-z])(as an|as a|kao)(?![a-z])/',
        'goal' => '/(?:^|[^a-z])(i want|i need|zelim|hocu|treba mi|potrebno mi je)(?![a-z])/',
        'benefit' => '/(?:^|[^a-z])(so that|in order to|so i can|kako bih|kako bi|da bih|da bi)(?![a-z])/',
    ];

    /** @var string[] The first word of a line of a scenario. */
    private const KEYWORDS = [
        'given' => '/^(given|dato je|dato|pod uslovom|pretpostavimo|neka je)(?![a-z])/',
        'when' => '/^(when|kada|kad|ako)(?![a-z])/',
        'then' => '/^(then|onda|tada)(?![a-z])/',
        'and' => '/^(and|but|i|ali|a)(?![a-z])/',
        'title' => '/^(scenario|scenarij|primer)(?![a-z])/',
    ];

    /** @var string[] Words that cannot be tested; pointed out and not marked. */
    private const VAGUE = ['fast', 'quickly', 'easy', 'easily', 'user friendly', 'nice', 'simple', 'brzo', 'lako',
        'jednostavno', 'lepo', 'pregledno', 'intuitivno'];

    /**
     * Lower case, Latin without diacritics, single spaces; lines stay.
     *
     * @param string $text
     * @return string
     */
    public static function normalize(string $text): string {
        $text = strtr(\core_text::strtolower($text), self::LETTERS);
        return preg_replace('/(?:[ \t\r]|\xc2\xa0)+/', ' ', $text);
    }

    /**
     * Is a word or phrase in a normalized text?
     *
     * @param string $text
     * @param string $word
     * @return bool
     */
    private static function has_word(string $text, string $word): bool {
        return (bool)preg_match('/(^|[^a-z0-9])' . preg_quote($word, '/') . '($|[^a-z0-9])/D', $text);
    }

    /**
     * Which of the three parts of a story are there, in this order and each with words of its own.
     *
     * @param string $text normalized
     * @return bool[]
     */
    private static function story(string $text): array {
        $flat = str_replace("\n", ' ', $text);
        $found = [];
        $from = 0;
        foreach (self::PARTS as $part => $pattern) {
            if (preg_match($pattern, substr($flat, $from), $match, PREG_OFFSET_CAPTURE)) {
                $start = $from + $match[1][1];
                $from = $start + strlen($match[1][0]);
                $found[] = ['part' => $part, 'start' => $start, 'end' => $from];
            }
        }
        $result = ['role' => false, 'goal' => false, 'benefit' => false];
        foreach ($found as $i => $f) {
            $end = $i + 1 < count($found) ? $found[$i + 1]['start'] : strlen($flat);
            $result[$f['part']] = (bool)preg_match('/[a-z0-9]/', substr($flat, $f['end'], $end - $f['end']));
        }
        return $result;
    }

    /**
     * How many scenarios are complete and how many lines or scenarios are not.
     *
     * @param string $text normalized
     * @return int[] complete, bad
     */
    private static function scenarios(string $text): array {
        $order = ['given' => 0, 'when' => 1, 'then' => 2];
        $complete = 0;
        $bad = 0;
        // The step of the open scenario: 0 given, 1 when, 2 then; -1 none.
        $at = -1;
        $close = function () use (&$complete, &$bad, &$at) {
            if ($at === 2) {
                $complete++;
            } else if ($at >= 0) {
                $bad++;
            }
            $at = -1;
        };
        foreach (explode("\n", $text) as $line) {
            $line = trim(preg_replace('/^[ *-]+/', '', $line));
            if ($line === '') {
                continue;
            }
            $key = null;
            foreach (self::KEYWORDS as $name => $pattern) {
                if (preg_match($pattern, $line)) {
                    $key = $name;
                    break;
                }
            }
            if ($key === 'title') {
                $close();
            } else if ($key === null || !preg_match('/[a-z0-9]/', preg_replace(self::KEYWORDS[$key], '', $line))) {
                $bad++;
            } else if ($key === 'and') {
                $bad += $at < 0 ? 1 : 0;
            } else if ($key === 'given') {
                // A second "given" in a row adds to the first one; after a later step it opens a new scenario.
                if ($at !== 0) {
                    $close();
                    $at = 0;
                }
            } else if ($order[$key] === $at + 1 && $at >= 0) {
                $at++;
            } else if ($order[$key] !== $at) {
                $bad++;
            }
        }
        $close();
        return [$complete, $bad];
    }

    /**
     * Check a story.
     *
     * @param array $doc story and criteria
     * @param array $rules scenarios and terms
     * @return array checks, complete, bad, missing, vague
     */
    public static function lint(array $doc, array $rules = []): array {
        $text = self::normalize($doc['story'] ?? '');
        $criteria = self::normalize($doc['criteria'] ?? '');
        $all = $text . "\n" . $criteria;
        [$complete, $bad] = self::scenarios($criteria);
        $checks = self::story($text) + ['scenarios' => $complete >= ($rules['scenarios'] ?? 1),
            'form' => $complete > 0 && $bad === 0];
        $missing = array_values(array_filter(
            $rules['terms'] ?? [],
            fn($term) => !self::has_word($all, trim(self::normalize($term)))
        ));
        if (!empty($rules['terms'])) {
            $checks['terms'] = !$missing;
        }
        $vague = array_values(array_filter(self::VAGUE, fn($word) => self::has_word($all, $word)));
        return ['checks' => $checks, 'complete' => $complete, 'bad' => $bad, 'missing' => $missing, 'vague' => $vague];
    }

    /**
     * The words of a text: the pieces between spaces and line ends that have a letter or a digit.
     *
     * @param mixed $text
     * @return int
     */
    private static function count_words($text): int {
        $pieces = preg_split('/[ \n]+/', self::normalize(is_string($text) ? $text : ''), -1, PREG_SPLIT_NO_EMPTY);
        return count(array_filter($pieces, fn($piece) => preg_match('/[a-z0-9]/', $piece)));
    }

    /**
     * Check a form of sections: every section needs enough words, the required terms must be used somewhere, and the words
     * that cannot be tested are pointed out.
     *
     * @param array $reference the sections (title, words) and the rules (terms)
     * @param array $answer the texts of the sections, in their order
     * @return array checks (section_1 and so on, and terms), words, titles, missing, vague
     */
    public static function lint_form(array $reference, array $answer): array {
        $texts = [];
        $words = [];
        $checks = [];
        foreach ($reference['sections'] as $i => $section) {
            $text = $answer['sections'][$i]['text'] ?? '';
            $texts[] = is_string($text) ? $text : '';
            $words[] = self::count_words($text);
            $checks['section_' . ($i + 1)] = $words[$i] >= ($section['words'] ?? 1);
        }
        $all = self::normalize(implode("\n", $texts));
        $terms = $reference['rules']['terms'] ?? [];
        $missing = array_values(array_filter($terms, fn($term) => !self::has_word($all, trim(self::normalize($term)))));
        if ($terms) {
            $checks['terms'] = !$missing;
        }
        return ['checks' => $checks, 'words' => $words, 'titles' => array_column($reference['sections'], 'title'),
            'missing' => $missing, 'vague' => array_values(array_filter(self::VAGUE, fn($word) => self::has_word($all, $word)))];
    }
}
