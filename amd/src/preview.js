/**
 * This file is part of Moodle - http://moodle.org/
 *
 * Moodle is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Moodle is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Moodle.  If not, see <http://www.gnu.org/licenses/>.
 */

/**
 * Live preview in the brickbuild question form: a drawing of each brick type
 * beside its row, and of the answer model under it, which is also a builder:
 * teachers build the answer with the bricks in its tray, as students will.
 *
 * The drawings come from the server, from the same code as the question, so
 * the form shows what students will see. They are redrawn when a brick type,
 * the canvas or gravity changes, and as the answer model is typed. The builder
 * writes the answer model; that does not redraw, the builder draws itself.
 *
 * @module     qtype_brickbuild/preview
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import {attach} from 'qtype_brickbuild/builder';
import Notification from 'core/notification';
import Pending from 'core/pending';
import Templates from 'core/templates';

/** Milliseconds to wait for changes to settle before asking for a new preview. */
const DELAY = 300;

const SELECTORS = {
    MODEL: '[data-region="brickbuild-modelpreview"]',
    SWATCH: '[data-region="brickbuild-swatch"]',
};

/** The fields of a brick type row, as in the form. */
const BRICK_FIELDS = ['shape', 'width', 'height', 'colour', 'quantity'];

/**
 * The brick type rows of the form, with their row numbers.
 *
 * @param {HTMLFormElement} form
 * @returns {Array} of {typeno, shape, width, height, colour, quantity} for the rows with a shape.
 */
const getBricks = (form) => {
    const bricks = [];
    for (let typeno = 0; form.elements.namedItem(`bricks[${typeno}][shape]`); typeno++) {
        const value = (field) => form.elements.namedItem(`bricks[${typeno}][${field}]`)?.value ?? '';
        if (value('shape') === '') {
            continue;
        }
        const brick = {typeno};
        BRICK_FIELDS.forEach((field) => {
            brick[field] = ['shape', 'colour'].includes(field) ? value(field) : parseInt(value(field)) || 0;
        });
        bricks.push(brick);
    }
    return bricks;
};

/**
 * The swatch region of a brick type row.
 *
 * @param {HTMLFormElement} form
 * @param {number} typeno
 * @returns {HTMLElement|null}
 */
const getSwatch = (form, typeno) => {
    // Each element of the row has its own .fitem, so look in the row's group.
    const shape = form.elements.namedItem(`bricks[${typeno}][shape]`);
    return shape?.closest('[id^="fgroup_id_bricks_"]')?.querySelector(SELECTORS.SWATCH) ?? null;
};

/**
 * Put some HTML from the server in a region, or a message if there is none.
 *
 * @param {HTMLElement} region
 * @param {string} html
 * @param {string} error
 */
const show = (region, html, error) => {
    region.replaceChildren();
    if (html) {
        Templates.replaceNodeContents(region, html, '');
    }
    if (error) {
        const message = document.createElement('div');
        message.className = 'text-danger small';
        message.dataset.region = 'brickbuild-modelerror';
        message.setAttribute('role', 'status');
        message.textContent = error;
        region.append(message);
    }
};

/**
 * Set up the preview.
 *
 * @param {number} contextId the context of the question being edited.
 */
export const init = (contextId) => {
    const modelRegion = document.querySelector(SELECTORS.MODEL);
    if (!modelRegion || modelRegion.dataset.initialised) {
        return;
    }
    modelRegion.dataset.initialised = '1';
    const form = modelRegion.closest('form');
    const field = (name) => form.elements.namedItem(name);
    let timer = null;
    let latest = 0;

    const refresh = () => {
        const request = ++latest;
        const pending = new Pending('qtype_brickbuild/preview');
        // A native promise: the jQuery one from core/ajax has no finally().
        Promise.resolve(Ajax.call([{
            methodname: 'qtype_brickbuild_get_preview',
            args: {
                contextid: contextId,
                bricks: getBricks(form),
                canvaswidth: parseInt(field('canvaswidth').value) || 0,
                canvasheight: parseInt(field('canvasheight').value) || 0,
                gravity: !!form.querySelector('input[type="checkbox"][name="gravity"]')?.checked,
                answermodel: field('answermodel').value,
            },
        }])[0])
        .then((preview) => {
            // Only show the answer to the latest request.
            if (request !== latest) {
                return null;
            }
            form.querySelectorAll(SELECTORS.SWATCH).forEach((region) => region.replaceChildren());
            preview.bricks.forEach((brick) => {
                const region = getSwatch(form, brick.typeno);
                if (region) {
                    show(region, brick.html, brick.error);
                }
            });
            show(modelRegion, preview.model + preview.tray, preview.modelerror);
            if (preview.config) {
                modelRegion.dataset.config = preview.config;
                return attach(modelRegion, field('answermodel'));
            }
            return null;
        })
        .catch(Notification.exception)
        .finally(() => pending.resolve());
    };

    const schedule = () => {
        clearTimeout(timer);
        timer = setTimeout(refresh, DELAY);
    };

    const watched = (name) => /^bricks\[\d+\]\[/.test(name) || ['canvaswidth', 'canvasheight', 'gravity'].includes(name);
    form.addEventListener('change', (e) => {
        if (watched(e.target.name ?? '')) {
            schedule();
        }
    });
    field('answermodel')?.addEventListener('input', schedule);
    // A model built with the builder has no mistakes to show.
    field('answermodel')?.addEventListener('change', () => {
        modelRegion.querySelector('[data-region="brickbuild-modelerror"]')?.remove();
    });

    refresh();
};
