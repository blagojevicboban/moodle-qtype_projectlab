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
 * Language strings for qtype_projectlab, language 'sr_lt'.
 *
 * @package    qtype_projectlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['answerjson'] = 'Dijagram u obliku JSON (popunjava ga uređivač)';
$string['aspect_direction'] = 'smer';
$string['aspect_fragment'] = 'fragment';
$string['aspect_multFrom'] = 'multiplicitet na početku';
$string['aspect_multTo'] = 'multiplicitet na kraju';
$string['aspect_name'] = 'tekst';
$string['aspect_order'] = 'redosled';
$string['aspect_params'] = 'parametri';
$string['aspect_parent'] = 'granica sistema';
$string['aspect_type'] = 'vrsta';
$string['aspect_visibility'] = 'vidljivost';
$string['aspect_wbs_effort'] = 'obim posla';
$string['aspect_wbs_level'] = 'treba da bude radni paket, bez delova';
$string['aspect_wbs_parent'] = 'mesto u strukturi';
$string['badresponse'] = 'Dijagram odgovora ne može da se pročita.';
$string['budget'] = 'Najveći trošak skraćivanja';
$string['budget_help'] = 'Zbir skraćenih dana puta trošak po danu svake aktivnosti. Ostavite prazno ako nema ograničenja.';
$string['check_cpm'] = 'Popuniti brojeve mreže (kritični put)';
$string['check_doc_lint'] = 'Napisati korisničku priču ili popuniti obrazac';
$string['check_evm'] = 'Izračunati zarađenu vrednost (CPI, SPI, prognozu)';
$string['check_find_errors'] = 'Pronaći greške u vežbi plana ili procesa i obrazložiti';
$string['check_gantt_target'] = 'Izmeniti plan da dostigne cilj';
$string['check_order_sort'] = 'Poređati kartice ili ih razvrstati';
$string['check_risk'] = 'Izračunati rizike, nabavku, zainteresovane strane ili zahteve za promenu';
$string['check_scrum_sim'] = 'Isplanirati Scrum sprint';
$string['check_uml_errors'] = 'Pronalaženje i ispravljanje grešaka u dijagramu';
$string['check_uml_match'] = 'Crtanje ili dopuna dijagrama';
$string['check_wbs'] = 'Nacrtati ili dopuniti strukturu posla (WBS)';
$string['checkheader'] = 'Provera';
$string['checktype'] = 'Vrsta provere';
$string['checktype_help'] = 'Nacrtati ili dopuniti dijagram: poredi se sa tačnim; ono što početni dijagram već ima ne donosi poene.

Pronaći greške: učenik ispravlja pogrešan početni dijagram.

WBS: struktura se poredi sa tačnom.

Mreža: date su aktivnosti tačnog dijagrama, a učenik popunjava brojeve.

Cilj plana: učenik dobija početni plan i skraćuje i odlaže aktivnosti; tačan dijagram je jedno rešenje.

Kartice, sprint, korisnička priča i obrazac: zadatak se piše samo u tačnom dijagramu; učenik ga dobija bez rešenja.

Zarađena vrednost: zadati su periodi sa planiranom vrednošću, zarađenom vrednošću i stvarnim troškom; učenik računa tražene indekse i prognozu. Koji se traže i kako se računa prognoza piše u tačnom dijagramu.

Rizici, nabavke, zainteresovane strane i zahtevi za promenu: dati su registar, raspored sa procenama, troškovi, matrica, mreža ili osnovni plan sa zahtevima; učenik računa tražene vrednosti. Koje, piše u tačnom dijagramu.

Pronaći greške u vežbi plana ili procesa: učenik dobija pogrešnu vežbu iz početnog dijagrama, označava redove koji su pogrešni i piše zašto. Tačan dijagram određuje koji su redovi pogrešni; obrazloženja nastavnik čita u pregledu pokušaja.';
$string['columns'] = 'Kolone koje se popunjavaju';
$string['columns_help'] = 'Trajanje projekta se uvek pita.';
$string['copyreference'] = 'Kopiraj tačan dijagram u početni';
$string['correctdiagram'] = 'Tačan dijagram';
$string['diagramkind'] = 'Vrsta dijagrama';
$string['diagramlabel'] = 'Vaš dijagram';
$string['elementweight'] = 'Težina elementa';
$string['error_cards'] = 'Unesite najmanje dve kartice; za razvrstavanje su potrebne dve kategorije i kategorija za svaku karticu.';
$string['error_checkkind'] = 'Ovoj proveri treba druga vrsta dijagrama.';
$string['error_columns'] = 'Izaberite bar jednu kolonu.';
$string['error_diagram'] = 'Ovo nije ProjectLab dijagram ({$a}).';
$string['error_kind'] = 'Dijagram nije vrste koja je izabrana gore.';
$string['error_noask'] = 'Nema šta da se traži: na dan statusa nijedna vrednost ne može da se izračuna (proverite iznose i spisak traženih vrednosti).';
$string['error_nodefects'] = 'Početni dijagram nema grešaka u odnosu na tačan.';
$string['error_nofaulty'] = 'Nacrtajte dijagram sa greškama koje učenik treba da ispravi.';
$string['error_nogoal'] = 'Zadajte cilj sprinta: red „goal” ili „must”.';
$string['error_noproblem'] = 'Unesite plan koji učenik dobija.';
$string['error_noreference'] = 'Nacrtajte tačan dijagram.';
$string['error_notfull'] = 'Tačan dijagram ne bi dobio sve poene: proverite težine, zabranjena imena i početni dijagram.';
$string['error_nothingtodo'] = 'Početni plan već ispunjava sve zahteve.';
$string['error_notsolution'] = 'Primer rešenja ne bi dobio sve bodove.';
$string['error_notsolved'] = 'Tačan plan ne ispunjava zahteve ili menja više od trajanja (ne ispod najkraćeg) i odlaganja.';
$string['error_number'] = 'Unesite ceo broj.';
$string['error_synonyms'] = 'Svaki red pišite kao Ime = drugo ime, drugo ime.';
$string['feedback_cpm'] = 'Tačnih vrednosti: {$a->right} od {$a->total}.';
$string['feedback_errors'] = 'Ispravljene greške: {$a->fixed} od {$a->defects}. Nove greške: {$a->added}.';
$string['feedback_extra'] = 'Višak: {$a}';
$string['feedback_find'] = 'Pronađene greške: {$a->found} od {$a->defects}. Označeni redovi bez greške: {$a->wrong}.';
$string['feedback_forbidden'] = 'Zabranjena imena u dijagramu: {$a}';
$string['feedback_gantt_budget'] = 'trošak skraćivanja: {$a}';
$string['feedback_gantt_changed'] = 'Smeju se menjati samo trajanja (ne ispod najkraćeg) i odlaganja; aktivnosti, zavisnosti i resursi ne.';
$string['feedback_gantt_duration'] = 'trajanje projekta: {$a}';
$string['feedback_gantt_overload'] = 'dana preopterećenja resursa: {$a}';
$string['feedback_met'] = 'Ispunjeno, {$a}';
$string['feedback_misplaced'] = 'Na pogrešnom mestu: {$a}';
$string['feedback_missing_element'] = 'Elemenata koji nedostaju: {$a}';
$string['feedback_missing_item'] = 'Nedostajućih stavki: {$a}';
$string['feedback_missing_member'] = 'Atributa i operacija koji nedostaju: {$a}';
$string['feedback_missing_relation'] = 'Veza koje nedostaju: {$a}';
$string['feedback_notmet'] = 'Nije ispunjeno, {$a}';
$string['feedback_rule'] = 'Obim posla stavke {$a} nije zbir njenih delova (pravilo 100%)';
$string['feedback_sprint'] = 'Planirano bodova: {$a->committed}. Završeno: {$a->points}. Vrednost: {$a->value}.';
$string['feedback_wrong'] = '{$a->item}: pogrešno ({$a->aspects})';
$string['find_intro'] = 'Označite redove koji su pogrešni i napišite zašto. Redovi bez oznake smatraju se tačnim.';
$string['find_mark'] = 'Pogrešno';
$string['find_note'] = 'Zašto je pogrešno?';
$string['find_row'] = 'Red';
$string['find_table'] = 'Redovi vežbe';
$string['forbidden'] = 'Zabranjena imena';
$string['forbidden_help'] = 'Po jedno ime u redu. Element sa takvim imenom oduzima težinu elementa.';
$string['gradingheader'] = 'Ocenjivanje';
$string['kind_activity'] = 'Dijagram aktivnosti';
$string['kind_change'] = 'Zahtevi za promenu osnovnog plana';
$string['kind_class'] = 'Dijagram klasa';
$string['kind_component'] = 'Dijagram komponenti';
$string['kind_deployment'] = 'Dijagram raspoređivanja';
$string['kind_evm'] = 'Zarađena vrednost projekta';
$string['kind_form'] = 'Obrazac sa odeljcima (povelja, zapisnik, izveštaj)';
$string['kind_makebuy'] = 'Napraviti ili kupiti';
$string['kind_montecarlo'] = 'Monte Karlo simulacija rasporeda';
$string['kind_order'] = 'Kartice za ređanje';
$string['kind_risk'] = 'Registar rizika';
$string['kind_schedule'] = 'Plan aktivnosti';
$string['kind_scrum'] = 'Scrum sprint';
$string['kind_sequence'] = 'Dijagram sekvence';
$string['kind_sort'] = 'Kartice za razvrstavanje';
$string['kind_stakeholders'] = 'Zainteresovane strane: mreža moći i interesa';
$string['kind_story'] = 'Korisnička priča';
$string['kind_usecase'] = 'Dijagram slučajeva upotrebe';
$string['kind_vendors'] = 'Težinska matrica ponuđača';
$string['kind_wbs'] = 'Struktura podele posla (WBS)';
$string['memberweight'] = 'Težina atributa ili operacije';
$string['penaltyweight'] = 'Cena viška ili nove greške';
$string['penaltyweight_help'] = 'Deo težine tačne stavke koji oduzima suvišan element, veza ili član, odnosno nova greška.';
$string['pleasedraw'] = 'Dajte odgovor: nacrtajte, izmenite ili popunite.';
$string['pluginname'] = 'ProjectLab';
$string['pluginname_help'] = 'UML dijagrami za crtanje, dopunu ili ispravku, strukture posla, kritični putevi i planovi koji treba da dostignu cilj; sve se proverava na serveru. Proverava i ređanje i razvrstavanje kartica, plan Scrum sprinta i korisničke priče.';
$string['pluginnameadding'] = 'Dodavanje ProjectLab pitanja';
$string['pluginnameediting'] = 'Izmena ProjectLab pitanja';
$string['pluginnamesummary'] = 'UML dijagram, struktura posla, kritični put ili cilj plana.';
$string['privacy:metadata'] = 'Tip pitanja ProjectLab ne čuva lične podatke.';
$string['referencediagram'] = 'Tačan dijagram';
$string['referencediagram_help'] = 'Nacrtajte rešenje u uređivaču iznad; njegov JSON je u ovom polju i može se ovde i nalepiti.';
$string['referencediagramjson'] = 'Tačan dijagram (JSON)';
$string['relationweight'] = 'Težina veze';
$string['requirement_budget'] = 'Trošak skraćivanja: najviše {$a}';
$string['requirement_overload'] = 'Nijedan resurs nije preopterećen';
$string['requirement_target'] = 'Projekat traje najviše {$a} radnih dana';
$string['startdiagram'] = 'Početni dijagram';
$string['startdiagram_help'] = 'Ono što učenik vidi na početku: deo dijagrama koji treba dopuniti ili dijagram sa greškama. Ostavite prazno za prazno platno.';
$string['startdiagramjson'] = 'Početni dijagram (JSON)';
$string['summary'] = 'Elementi: {$a->elements}; veza: {$a->relations}';
$string['summary_plan'] = 'Plan: {$a}';
$string['synonyms'] = 'Prihvaćena imena';
$string['synonyms_help'] = 'Druga imena koja se priznaju, po jedan red za ime iz tačnog dijagrama: Član = Čitalac, Korisnik

Važe za elemente, atribute, operacije i tipove. Velika i mala slova, razmaci i donje crte nikad nisu bitni.';
$string['targetdays'] = 'Trajanje koje treba dostići (radni dani)';
$string['targetdays_help'] = 'Projekat u odgovoru ne sme trajati duže.';
