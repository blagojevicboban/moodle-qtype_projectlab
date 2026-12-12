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
 * Puts the diagram editor of filter_projectlab into a question and into its editing form; the JSON of the diagram
 * is kept in a text field.
 *
 * @module     qtype_projectlab/embed
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import Templates from 'core/templates';
import {get_strings as getStrings} from 'core/str';
import {rows as findRows} from 'filter_projectlab/engine/rows';
import {SCHEMA} from 'filter_projectlab/engine/uml/model';
import {SCHEMA as PLAN, KINDS as PLANS} from 'filter_projectlab/engine/plan/model';
import {parseAny} from 'filter_projectlab/engine/parse';
import {SCHEMA_OF_KIND, blank as blankProcess} from 'filter_projectlab/engine/process/model';
import {createEditor} from 'filter_projectlab/ui/editor';
import {draw} from 'filter_projectlab/viewer';

const blank = (kind) => {
    if (Object.prototype.hasOwnProperty.call(SCHEMA_OF_KIND, kind)) {
        return blankProcess(kind);
    }
    if (!PLANS.includes(kind)) {
        return {schema: SCHEMA, kind, elements: [], relations: []};
    }
    return {schema: PLAN, kind, [kind === 'wbs' ? 'items' : 'activities']: []};
};

const empty = (model) => {
    if (model.kind === 'story') {
        return !(model.story || model.criteria);
    }
    if (model.kind === 'evm') {
        return model.periods.every((p) => !p.pv && !p.ev && !p.ac);
    }
    // Risks and procurement always have something to work with.
    if (['risk', 'makebuy', 'vendors', 'stakeholders', 'change', 'form'].includes(model.kind)) {
        return false;
    }
    return !(model.elements || model.items || model.activities || model.cards || model.causes || model.samples).length;
};

// The kinds of diagram that a check needs; the UML checks take any UML kind.
const KINDS_OF_CHECK = {wbs: ['wbs'], cpm: ['schedule'], 'gantt_target': ['schedule'], 'order_sort': ['order', 'sort'],
    'scrum_sim': ['scrum'], 'doc_lint': ['story', 'form'], evm: ['evm'],
    risk: ['risk', 'montecarlo', 'makebuy', 'vendors', 'stakeholders', 'change'],
    'find_errors': ['wbs', 'schedule', 'order', 'sort', 'scrum', 'story', 'form', 'evm', 'risk', 'montecarlo', 'makebuy',
        'vendors', 'stakeholders', 'change']};

const isUml = (kind) => !PLANS.includes(kind) && !Object.prototype.hasOwnProperty.call(SCHEMA_OF_KIND, kind);

const write = (field, value) => {
    field.value = value;
    // The quiz saves changed fields on its own (autosave) and asks before leaving a changed page.
    field.dispatchEvent(new Event('change', {bubbles: true}));
};

/**
 * Find the errors: the faulty exercise is drawn as it is and below it the rows with a mark and a reason for each.
 * What the student marks is written into the field as {"marks": [{"row": "...", "note": "..."}]}.
 *
 * @param {HTMLElement} host
 * @param {Object} model the faulty exercise
 * @param {Object} task
 * @param {HTMLTextAreaElement|null} field
 */
const find = async(host, model, task, field) => {
    const label = host.dataset.label;
    await draw(host, model, label);
    const keys = ['find_intro', 'find_table', 'find_row', 'find_mark', 'find_note'];
    const strings = await getStrings(keys.map((key) => ({key, component: 'qtype_projectlab'})));
    const marked = new Map((task.marks ?? []).map((m) => [m.row, m.note]));
    const rows = findRows(model).map((r, index) => ({id: r.id, property: r.property, label: r.label, index,
        checked: marked.has(r.id), note: marked.get(r.id) ?? ''}));
    const {html, js} = await Templates.renderForPromise('qtype_projectlab/find', {intro: strings[0], table: strings[1],
        rowlabel: strings[2], marklabel: strings[3], notelabel: strings[4], readonly: !!task.readonly, rows});
    const box = document.createElement('div');
    host.after(box);
    Templates.replaceNodeContents(box, html, js);
    if (!field) {
        return;
    }
    const collect = () => {
        const marks = [];
        box.querySelectorAll('tr[data-row]').forEach((tr) => {
            if (tr.querySelector('[data-find="mark"]').checked) {
                marks.push({row: tr.dataset.row, note: tr.querySelector('[data-find="note"]').value.trim()});
            }
        });
        write(field, marks.length ? JSON.stringify({marks}) : '');
    };
    box.addEventListener('change', collect);
    box.addEventListener('input', (e) => e.target.dataset.find === 'note' && collect());
    // The rows work: the field with the JSON is not needed on the screen.
    field.closest('.qtype-projectlab-answer').hidden = true;
};

/**
 * The editor or the drawing of a question.
 *
 * @param {string} hostId element with data-diagram (JSON), data-label and, for a plan exercise, data-task (JSON)
 * @param {string} fieldId id of the field the editor writes into, empty for a read-only drawing
 */
export const init = (hostId, fieldId) => {
    const host = document.getElementById(hostId);
    if (!host) {
        return;
    }
    const {model} = parseAny(host.dataset.diagram);
    if (!model) {
        return;
    }
    const label = host.dataset.label;
    const field = fieldId ? document.getElementById(fieldId) : null;
    const task = host.dataset.task ? JSON.parse(host.dataset.task) : undefined;
    if (task?.type === 'find') {
        find(host, model, task, field).catch(Notification.exception);
        return;
    }
    // The numbers of a network are shown in its editor also when they can no longer be changed.
    if (!field && task?.type !== 'cpm') {
        draw(host, model, label).catch(Notification.exception);
        return;
    }
    createEditor(host, {model, label, task, onChange: (json) => field && write(field, json)})
        .then(() => {
            // The editor works: the field with the JSON is not needed on the screen.
            if (field) {
                field.closest('.qtype-projectlab-answer').hidden = true;
            }
            return null;
        })
        .catch(Notification.exception);
};

/**
 * The editors of the correct and of the starting diagram in the editing form of a question.
 */
export const form = () => {
    const kind = document.getElementById('id_diagramkind');
    const editors = ['referencediagram', 'startdiagram'].map((name) => ({
        host: document.getElementById(`qtype-projectlab-${name}`),
        field: document.getElementById(`id_${name}`),
        built: 0,
    })).filter((e) => e.host && e.field);

    // Build an editor for the diagram of the field, or an empty one of the chosen kind.
    const build = async(e) => {
        const turn = ++e.built;
        const text = e.field.value.trim();
        const {model} = text === '' ? {model: blank(kind.value)} : parseAny(text);
        const box = document.createElement('div');
        e.host.replaceChildren(box);
        // A diagram that cannot be read stays in the field, for the teacher to mend.
        if (!model) {
            return;
        }
        await createEditor(box, {
            model,
            task: {type: 'author'},
            label: e.host.dataset.label,
            onChange: (json) => {
                if (turn === e.built) {
                    write(e.field, json);
                }
            },
        });
    };
    const rebuild = (e) => build(e).catch(Notification.exception);

    editors.forEach((e) => {
        // A change typed or pasted into the field itself.
        e.field.addEventListener('input', () => rebuild(e));
        rebuild(e);
    });

    const changeKind = () => {
        editors.forEach((e) => {
            const {model} = parseAny(e.field.value);
            // An empty diagram changes its kind; a drawn one stays, and saving says that the kinds differ.
            if (!model || empty(model)) {
                write(e.field, '');
                rebuild(e);
            }
        });
    };
    kind.addEventListener('change', changeKind);

    const check = document.getElementById('id_checktype');
    check?.addEventListener('change', () => {
        const needed = KINDS_OF_CHECK[check.value];
        const fits = needed ? needed.includes(kind.value) : isUml(kind.value);
        if (!fits) {
            kind.value = needed ? needed[0] : 'class';
            changeKind();
        }
    });

    document.querySelector('[data-projectlab-copy]')?.addEventListener('click', () => {
        const [reference, start] = editors;
        write(start.field, reference.field.value);
        rebuild(start);
    });
};
