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
 * Language strings for qtype_projectlab, language 'sr_cr'.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['answerjson'] = 'Дијаграм у облику JSON (попуњава га уређивач)';
$string['aspect_direction'] = 'смер';
$string['aspect_fragment'] = 'фрагмент';
$string['aspect_multFrom'] = 'мултиплицитет на почетку';
$string['aspect_multTo'] = 'мултиплицитет на крају';
$string['aspect_name'] = 'текст';
$string['aspect_order'] = 'редослед';
$string['aspect_params'] = 'параметри';
$string['aspect_parent'] = 'граница система';
$string['aspect_type'] = 'врста';
$string['aspect_visibility'] = 'видљивост';
$string['badresponse'] = 'Дијаграм одговора не може да се прочита.';
$string['check_uml_errors'] = 'Проналажење и исправљање грешака у дијаграму';
$string['check_uml_match'] = 'Цртање или допуна дијаграма';
$string['checkheader'] = 'Провера';
$string['checktype'] = 'Врста провере';
$string['checktype_help'] = 'Цртање или допуна: дијаграм ученика се пореди са тачним; елементи и везе које почетни дијаграм већ има не доносе поене.

Проналажење грешака: ученик добија почетни дијаграм са грешкама и исправља га; свака исправљена грешка доноси поене, а свака нова их умањује.';
$string['copyreference'] = 'Копирај тачан дијаграм у почетни';
$string['correctdiagram'] = 'Тачан дијаграм';
$string['diagramkind'] = 'Врста дијаграма';
$string['diagramlabel'] = 'Ваш дијаграм';
$string['elementweight'] = 'Тежина елемента';
$string['error_diagram'] = 'Ово није ProjectLab дијаграм ({$a}).';
$string['error_kind'] = 'Дијаграм није врсте која је изабрана горе.';
$string['error_nodefects'] = 'Почетни дијаграм нема грешака у односу на тачан.';
$string['error_nofaulty'] = 'Нацртајте дијаграм са грешкама које ученик треба да исправи.';
$string['error_noreference'] = 'Нацртајте тачан дијаграм.';
$string['error_notfull'] = 'Тачан дијаграм не би добио све поене: проверите тежине, забрањена имена и почетни дијаграм.';
$string['error_synonyms'] = 'Сваки ред пишите као Име = друго име, друго име.';
$string['feedback_errors'] = 'Исправљене грешке: {$a->fixed} од {$a->defects}. Нове грешке: {$a->added}.';
$string['feedback_extra'] = 'Вишак: {$a}';
$string['feedback_forbidden'] = 'Забрањена имена у дијаграму: {$a}';
$string['feedback_missing_element'] = 'Елемената који недостају: {$a}';
$string['feedback_missing_member'] = 'Атрибута и операција који недостају: {$a}';
$string['feedback_missing_relation'] = 'Веза које недостају: {$a}';
$string['feedback_wrong'] = '{$a->item}: погрешно ({$a->aspects})';
$string['forbidden'] = 'Забрањена имена';
$string['forbidden_help'] = 'По једно име у реду. Елемент са таквим именом одузима тежину елемента.';
$string['gradingheader'] = 'Оцењивање';
$string['kind_activity'] = 'Дијаграм активности';
$string['kind_class'] = 'Дијаграм класа';
$string['kind_component'] = 'Дијаграм компоненти';
$string['kind_deployment'] = 'Дијаграм распоређивања';
$string['kind_sequence'] = 'Дијаграм секвенце';
$string['kind_usecase'] = 'Дијаграм случајева употребе';
$string['memberweight'] = 'Тежина атрибута или операције';
$string['penaltyweight'] = 'Цена вишка или нове грешке';
$string['penaltyweight_help'] = 'Део тежине тачне ставке који одузима сувишан елемент, веза или члан, односно нова грешка.';
$string['pleasedraw'] = 'Нацртајте или измените дијаграм.';
$string['pluginname'] = 'ProjectLab';
$string['pluginname_help'] = 'Ученик црта, допуњава или исправља UML дијаграм класа или случајева употребе; сервер га пореди са тачним.';
$string['pluginnameadding'] = 'Додавање ProjectLab питања';
$string['pluginnameediting'] = 'Измена ProjectLab питања';
$string['pluginnamesummary'] = 'UML дијаграм класа или случајева употребе: нацртати га, допунити или исправити грешке.';
$string['privacy:metadata'] = 'Тип питања ProjectLab не чува личне податке.';
$string['referencediagram'] = 'Тачан дијаграм';
$string['referencediagram_help'] = 'Нацртајте решење у уређивачу изнад; његов JSON је у овом пољу и може се овде и налепити.';
$string['referencediagramjson'] = 'Тачан дијаграм (JSON)';
$string['relationweight'] = 'Тежина везе';
$string['startdiagram'] = 'Почетни дијаграм';
$string['startdiagram_help'] = 'Оно што ученик види на почетку: део дијаграма који треба допунити или дијаграм са грешкама. Оставите празно за празно платно.';
$string['startdiagramjson'] = 'Почетни дијаграм (JSON)';
$string['summary'] = 'Елементи: {$a->elements}; веза: {$a->relations}';
$string['synonyms'] = 'Прихваћена имена';
$string['synonyms_help'] = 'Друга имена која се признају, по један ред за име из тачног дијаграма: Члан = Читалац, Корисник

Важе за елементе, атрибуте, операције и типове. Велика и мала слова, размаци и доње црте никад нису битни.';
