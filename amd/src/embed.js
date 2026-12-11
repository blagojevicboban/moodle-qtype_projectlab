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
import {parseModel, SCHEMA} from 'filter_projectlab/engine/uml/model';
import {createEditor} from 'filter_projectlab/ui/editor';
import {draw} from 'filter_projectlab/viewer';

const blank = (kind) => ({schema: SCHEMA, kind, elements: [], relations: []});

const write = (field, value) => {
    field.value = value;
    // The quiz saves changed fields on its own (autosave) and asks before leaving a changed page.
    field.dispatchEvent(new Event('change', {bubbles: true}));
};

/**
 * The editor or the drawing of a question.
 *
 * @param {string} hostId element with data-diagram (JSON) and data-label
 * @param {string} fieldId id of the field the editor writes into, empty for a read-only drawing
 */
export const init = (hostId, fieldId) => {
    const host = document.getElementById(hostId);
    if (!host) {
        return;
    }
    const {model} = parseModel(host.dataset.diagram);
    if (!model) {
        return;
    }
    const label = host.dataset.label;
    const field = fieldId ? document.getElementById(fieldId) : null;
    if (!field) {
        draw(host, model, label).catch(Notification.exception);
        return;
    }
    createEditor(host, {model, label, onChange: (json) => write(field, json)})
        .then(() => {
            // The editor works: the field with the JSON is not needed on the screen.
            field.closest('.qtype-projectlab-answer').hidden = true;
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
        const {model} = text === '' ? {model: blank(kind.value)} : parseModel(text);
        const box = document.createElement('div');
        e.host.replaceChildren(box);
        // A diagram that cannot be read stays in the field, for the teacher to mend.
        if (!model) {
            return;
        }
        await createEditor(box, {
            model,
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

    kind.addEventListener('change', () => {
        editors.forEach((e) => {
            const {model} = parseModel(e.field.value);
            // An empty diagram changes its kind; a drawn one stays, and saving says that the kinds differ.
            if (!model || !model.elements.length) {
                write(e.field, '');
                rebuild(e);
            }
        });
    });

    document.querySelector('[data-projectlab-copy]')?.addEventListener('click', () => {
        const [reference, start] = editors;
        write(start.field, reference.field.value);
        rebuild(start);
    });
};
