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
$string['aspect_wbs_effort'] = 'обим посла';
$string['aspect_wbs_level'] = 'треба да буде радни пакет, без делова';
$string['aspect_wbs_parent'] = 'место у структури';
$string['badresponse'] = 'Дијаграм одговора не може да се прочита.';
$string['budget'] = 'Највећи трошак скраћивања';
$string['budget_help'] = 'Збир скраћених дана пута трошак по дану сваке активности. Оставите празно ако нема ограничења.';
$string['check_cpm'] = 'Попунити бројеве мреже (критични пут)';
$string['check_doc_lint'] = 'Написати корисничку причу или попунити образац';
$string['check_evm'] = 'Израчунати зарађену вредност (CPI, SPI, прогнозу)';
$string['check_find_errors'] = 'Пронаћи грешке у вежби плана или процеса и образложити';
$string['check_gantt_target'] = 'Изменити план да достигне циљ';
$string['check_order_sort'] = 'Поређати картице или их разврстати';
$string['check_risk'] = 'Израчунати ризике, набавку, заинтересоване стране или захтеве за промену';
$string['check_scrum_sim'] = 'Испланирати Scrum спринт';
$string['check_uml_errors'] = 'Проналажење и исправљање грешака у дијаграму';
$string['check_uml_match'] = 'Цртање или допуна дијаграма';
$string['check_wbs'] = 'Нацртати или допунити структуру посла (WBS)';
$string['checkheader'] = 'Провера';
$string['checktype'] = 'Врста провере';
$string['checktype_help'] = 'Нацртати или допунити дијаграм: пореди се са тачним; оно што почетни дијаграм већ има не доноси поене.

Пронаћи грешке: ученик исправља погрешан почетни дијаграм.

WBS: структура се пореди са тачном.

Мрежа: дате су активности тачног дијаграма, а ученик попуњава бројеве.

Циљ плана: ученик добија почетни план и скраћује и одлаже активности; тачан дијаграм је једно решење.

Картице, спринт, корисничка прича и образац: задатак се пише само у тачном дијаграму; ученик га добија без решења.

Зарађена вредност: задати су периоди са планираном вредношћу, зарађеном вредношћу и стварним трошком; ученик рачуна тражене индексе и прогнозу. Који се траже и како се рачуна прогноза пише у тачном дијаграму.

Ризици, набавке, заинтересоване стране и захтеви за промену: дати су регистар, распоред са проценама, трошкови, матрица, мрежа или основни план са захтевима; ученик рачуна тражене вредности. Које, пише у тачном дијаграму.

Пронаћи грешке у вежби плана или процеса: ученик добија погрешну вежбу из почетног дијаграма, означава редове који су погрешни и пише зашто. Тачан дијаграм одређује који су редови погрешни; образложења наставник чита у прегледу покушаја.';
$string['columns'] = 'Колоне које се попуњавају';
$string['columns_help'] = 'Трајање пројекта се увек пита.';
$string['copyreference'] = 'Копирај тачан дијаграм у почетни';
$string['correctdiagram'] = 'Тачан дијаграм';
$string['diagramkind'] = 'Врста дијаграма';
$string['diagramlabel'] = 'Ваш дијаграм';
$string['elementweight'] = 'Тежина елемента';
$string['error_cards'] = 'Унесите најмање две картице; за разврставање су потребне две категорије и категорија за сваку картицу.';
$string['error_checkkind'] = 'Овој провери треба друга врста дијаграма.';
$string['error_columns'] = 'Изаберите бар једну колону.';
$string['error_diagram'] = 'Ово није ProjectLab дијаграм ({$a}).';
$string['error_kind'] = 'Дијаграм није врсте која је изабрана горе.';
$string['error_noask'] = 'Нема шта да се тражи: на дан статуса ниједна вредност не може да се израчуна (проверите износе и списак тражених вредности).';
$string['error_nodefects'] = 'Почетни дијаграм нема грешака у односу на тачан.';
$string['error_nofaulty'] = 'Нацртајте дијаграм са грешкама које ученик треба да исправи.';
$string['error_nogoal'] = 'Задајте циљ спринта: ред „goal” или „must”.';
$string['error_noproblem'] = 'Унесите план који ученик добија.';
$string['error_noreference'] = 'Нацртајте тачан дијаграм.';
$string['error_notfull'] = 'Тачан дијаграм не би добио све поене: проверите тежине, забрањена имена и почетни дијаграм.';
$string['error_nothingtodo'] = 'Почетни план већ испуњава све захтеве.';
$string['error_notsolution'] = 'Пример решења не би добио све бодове.';
$string['error_notsolved'] = 'Тачан план не испуњава захтеве или мења више од трајања (не испод најкраћег) и одлагања.';
$string['error_number'] = 'Унесите цео број.';
$string['error_synonyms'] = 'Сваки ред пишите као Име = друго име, друго име.';
$string['feedback_cpm'] = 'Тачних вредности: {$a->right} од {$a->total}.';
$string['feedback_errors'] = 'Исправљене грешке: {$a->fixed} од {$a->defects}. Нове грешке: {$a->added}.';
$string['feedback_extra'] = 'Вишак: {$a}';
$string['feedback_find'] = 'Пронађене грешке: {$a->found} од {$a->defects}. Означени редови без грешке: {$a->wrong}.';
$string['feedback_forbidden'] = 'Забрањена имена у дијаграму: {$a}';
$string['feedback_gantt_budget'] = 'трошак скраћивања: {$a}';
$string['feedback_gantt_changed'] = 'Смеју се мењати само трајања (не испод најкраћег) и одлагања; активности, зависности и ресурси не.';
$string['feedback_gantt_duration'] = 'трајање пројекта: {$a}';
$string['feedback_gantt_overload'] = 'дана преоптерећења ресурса: {$a}';
$string['feedback_met'] = 'Испуњено, {$a}';
$string['feedback_misplaced'] = 'На погрешном месту: {$a}';
$string['feedback_missing_element'] = 'Елемената који недостају: {$a}';
$string['feedback_missing_item'] = 'Недостајућих ставки: {$a}';
$string['feedback_missing_member'] = 'Атрибута и операција који недостају: {$a}';
$string['feedback_missing_relation'] = 'Веза које недостају: {$a}';
$string['feedback_notmet'] = 'Није испуњено, {$a}';
$string['feedback_rule'] = 'Обим посла ставке {$a} није збир њених делова (правило 100%)';
$string['feedback_sprint'] = 'Планирано бодова: {$a->committed}. Завршено: {$a->points}. Вредност: {$a->value}.';
$string['feedback_wrong'] = '{$a->item}: погрешно ({$a->aspects})';
$string['find_intro'] = 'Означите редове који су погрешни и напишите зашто. Редови без ознаке сматрају се тачним.';
$string['find_mark'] = 'Погрешно';
$string['find_note'] = 'Зашто је погрешно?';
$string['find_row'] = 'Ред';
$string['find_table'] = 'Редови вежбе';
$string['forbidden'] = 'Забрањена имена';
$string['forbidden_help'] = 'По једно име у реду. Елемент са таквим именом одузима тежину елемента.';
$string['gradingheader'] = 'Оцењивање';
$string['kind_activity'] = 'Дијаграм активности';
$string['kind_change'] = 'Захтеви за промену основног плана';
$string['kind_class'] = 'Дијаграм класа';
$string['kind_component'] = 'Дијаграм компоненти';
$string['kind_deployment'] = 'Дијаграм распоређивања';
$string['kind_evm'] = 'Зарађена вредност пројекта';
$string['kind_form'] = 'Образац са одељцима (повеља, записник, извештај)';
$string['kind_makebuy'] = 'Направити или купити';
$string['kind_montecarlo'] = 'Монте Карло симулација распореда';
$string['kind_order'] = 'Картице за ређање';
$string['kind_risk'] = 'Регистар ризика';
$string['kind_schedule'] = 'План активности';
$string['kind_scrum'] = 'Scrum спринт';
$string['kind_sequence'] = 'Дијаграм секвенце';
$string['kind_sort'] = 'Картице за разврставање';
$string['kind_stakeholders'] = 'Заинтересоване стране: мрежа моћи и интереса';
$string['kind_story'] = 'Корисничка прича';
$string['kind_usecase'] = 'Дијаграм случајева употребе';
$string['kind_vendors'] = 'Тежинска матрица понуђача';
$string['kind_wbs'] = 'Структура поделе посла (WBS)';
$string['memberweight'] = 'Тежина атрибута или операције';
$string['penaltyweight'] = 'Цена вишка или нове грешке';
$string['penaltyweight_help'] = 'Део тежине тачне ставке који одузима сувишан елемент, веза или члан, односно нова грешка.';
$string['pleasedraw'] = 'Дајте одговор: нацртајте, измените или попуните.';
$string['pluginname'] = 'ProjectLab';
$string['pluginname_help'] = 'UML дијаграми за цртање, допуну или исправку, структуре посла, критични путеви и планови који треба да достигну циљ; све се проверава на серверу. Проверава и ређање и разврставање картица, план Scrum спринта и корисничке приче.';
$string['pluginnameadding'] = 'Додавање ProjectLab питања';
$string['pluginnameediting'] = 'Измена ProjectLab питања';
$string['pluginnamesummary'] = 'UML дијаграм, структура посла, критични пут или циљ плана.';
$string['privacy:metadata'] = 'Тип питања ProjectLab не чува личне податке.';
$string['referencediagram'] = 'Тачан дијаграм';
$string['referencediagram_help'] = 'Нацртајте решење у уређивачу изнад; његов JSON је у овом пољу и може се овде и налепити.';
$string['referencediagramjson'] = 'Тачан дијаграм (JSON)';
$string['relationweight'] = 'Тежина везе';
$string['requirement_budget'] = 'Трошак скраћивања: највише {$a}';
$string['requirement_overload'] = 'Ниједан ресурс није преоптерећен';
$string['requirement_target'] = 'Пројекат траје највише {$a} радних дана';
$string['startdiagram'] = 'Почетни дијаграм';
$string['startdiagram_help'] = 'Оно што ученик види на почетку: део дијаграма који треба допунити или дијаграм са грешкама. Оставите празно за празно платно.';
$string['startdiagramjson'] = 'Почетни дијаграм (JSON)';
$string['summary'] = 'Елементи: {$a->elements}; веза: {$a->relations}';
$string['summary_plan'] = 'План: {$a}';
$string['synonyms'] = 'Прихваћена имена';
$string['synonyms_help'] = 'Друга имена која се признају, по један ред за име из тачног дијаграма: Члан = Читалац, Корисник

Важе за елементе, атрибуте, операције и типове. Велика и мала слова, размаци и доње црте никад нису битни.';
$string['targetdays'] = 'Трајање које треба достићи (радни дани)';
$string['targetdays_help'] = 'Пројекат у одговору не сме трајати дуже.';
