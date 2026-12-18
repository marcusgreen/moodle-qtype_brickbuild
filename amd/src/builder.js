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
 * The brick builder: students (or teachers, in the question form) put bricks
 * from the tray onto the canvas, move them and take them away.
 *
 * Every way of building works with the pointer (drag, or choose then click)
 * and with the keyboard. Each change is written to the model field at once,
 * in the same format the server marks. The server checks the model again; the
 * rules here only show what will happen.
 *
 * @module     qtype_brickbuild/builder
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';
import Pending from 'core/pending';
import {Rules, format, parse} from 'qtype_brickbuild/model';

const SVGNS = 'http://www.w3.org/2000/svg';

/** How far, in pixels, the pointer must move before a press becomes a drag. */
const DRAG_THRESHOLD = 5;

const SELECTORS = {
    ANNOUNCE: '[data-region="announce"]',
    BRICK: '.brickbuild-brick',
    BRICKS: '[data-region="bricks"]',
    CANVAS: 'svg[data-region="canvas"]',
    CONTROLS: '[data-region="controls"]',
    COUNT: '[data-region="count"]',
    TRAY: '[data-region="tray"]',
    TRAY_BRICK: '.brickbuild-tray-brick',
};

/** Strings, with {name} where a value goes. Loaded once, then filled in without waiting. */
let strings = null;

/**
 * Load the strings the builder uses.
 *
 * @returns {Promise}
 */
const loadStrings = () => {
    if (strings) {
        return strings;
    }
    const a = (...names) => Object.fromEntries(names.map((name) => [name, `{${name}}`]));
    const wanted = [
        ['brickat', a('brick', 'col', 'row')],
        ['traybrick', a('brick', 'left')],
        ['traybrickunlimited', '{brick}'],
        ['announcecancelled'],
        ['announcecannot'],
        ['announcecleared'],
        ['announcemove', a('brick', 'col', 'row')],
        ['announcenoneleft', '{brick}'],
        ['announcepickedup', a('brick', 'col', 'row')],
        ['announceplaced', a('brick', 'col', 'row', 'count')],
        ['announceremoved', a('brick', 'count')],
        ['announceundone', '{count}'],
        ['canvasempty'],
    ];
    strings = getStrings(wanted.map(([key, param]) => ({key, component: 'qtype_brickbuild', param})))
        .then((values) => Object.fromEntries(wanted.map(([key], i) => [key, values[i]])));
    return strings;
};

/**
 * Fill in a string loaded by loadStrings().
 *
 * @param {Object} loaded the strings.
 * @param {string} key
 * @param {Object} values name => value.
 * @returns {string}
 */
const fill = (loaded, key, values = {}) => loaded[key].replace(/\{(\w+)\}/g, (match, name) => values[name] ?? match);

/**
 * One builder, on one canvas.
 */
class Builder {
    /**
     * @param {HTMLElement} root holds the canvas, tray and controls, and data-config.
     * @param {HTMLInputElement|HTMLTextAreaElement} field holds the model.
     * @param {Object} loaded the strings.
     */
    constructor(root, field, loaded) {
        this.root = root;
        this.field = field;
        this.strings = loaded;
        this.undoStack = [];
        // The brick being placed or moved: {brick, from, cursor}. from is the brick as it was, when moving one.
        this.holding = null;
        // A press on the tray or a brick that may become a drag.
        this.press = null;
        this.reload();
        this.listen();
    }

    /**
     * Read the configuration, canvas and model again, as after the page redraws the canvas.
     */
    reload() {
        this.config = JSON.parse(this.root.dataset.config);
        this.rules = new Rules(this.config);
        this.bricks = this.rules.settle(parse(this.field.value).filter((brick) => this.rules.types.has(brick.type)));
        this.canvas = this.root.querySelector(SELECTORS.CANVAS);
        this.holding = null;
        // The bricks are buttons now; the caption "Your model" names the canvas.
        this.canvas.setAttribute('role', 'group');
        this.canvas.removeAttribute('aria-label');
        this.canvas.setAttribute('tabindex', '-1');
        this.canvas.setAttribute('aria-describedby', this.root.querySelector('[id$="-keyhelp"]')?.id ?? '');
        this.root.querySelector(SELECTORS.CONTROLS)?.removeAttribute('hidden');
        this.root.querySelectorAll(SELECTORS.TRAY_BRICK).forEach((button) => {
            button.disabled = false;
        });
        // Drawing what the field holds is not a change: leave the field as it is,
        // so the form can still say what is wrong with what was typed.
        this.render(null, false);
    }

    /**
     * The brick type of a brick.
     *
     * @param {Object} brick
     * @returns {Object}
     */
    type(brick) {
        return this.rules.types.get(brick.type);
    }

    /**
     * Where a brick is drawn, in SVG units.
     *
     * @param {Object} brick
     * @returns {{x: number, y: number}}
     */
    position(brick) {
        const type = this.type(brick);
        return {
            x: brick.col * this.config.cellwidth,
            y: this.config.top + (this.config.canvasheight - brick.row - type.height) * this.config.cellheight,
        };
    }

    /**
     * Draw one brick.
     *
     * @param {Object} brick
     * @param {string} className
     * @returns {SVGGElement}
     */
    drawBrick(brick, className) {
        const type = this.type(brick);
        const {x, y} = this.position(brick);
        const g = document.createElementNS(SVGNS, 'g');
        g.setAttribute('class', className);
        g.setAttribute('transform', `translate(${x} ${y})`);
        const use = document.createElementNS(SVGNS, 'use');
        use.setAttribute('href', '#' + type.symbol);
        const ring = document.createElementNS(SVGNS, 'rect');
        ring.setAttribute('class', 'brickbuild-ring');
        ring.setAttribute('x', -3);
        ring.setAttribute('y', -3);
        ring.setAttribute('width', type.width * this.config.cellwidth + 6);
        ring.setAttribute('height', type.height * this.config.cellheight + 6);
        ring.setAttribute('rx', 4);
        // Unstyled, a rect is filled black: keep the ring hollow even if the stylesheet is late.
        ring.setAttribute('fill', 'none');
        ring.setAttribute('stroke', 'none');
        g.append(use, ring);
        return g;
    }

    /**
     * Words for where a brick is, counted from 1 as people do.
     *
     * @param {Object} brick
     * @returns {Object} brick, col and row for the strings.
     */
    describe(brick) {
        return {brick: this.type(brick).label, col: brick.col + 1, row: brick.row + 1};
    }

    /**
     * Redraw the bricks, the tray and the controls from the model, and save it in the field.
     *
     * @param {number|null} focusIndex the brick to focus afterwards, if any.
     * @param {boolean} save whether to save the model in the field.
     */
    render(focusIndex = null, save = true) {
        const group = this.canvas.querySelector(SELECTORS.BRICKS);
        group.replaceChildren();
        this.bricks.forEach((brick, index) => {
            const g = this.drawBrick(brick, 'brickbuild-brick');
            const label = fill(this.strings, 'brickat', this.describe(brick));
            g.dataset.index = index;
            g.setAttribute('role', 'button');
            g.setAttribute('tabindex', index === (focusIndex ?? 0) ? '0' : '-1');
            g.setAttribute('aria-label', label);
            const title = document.createElementNS(SVGNS, 'title');
            title.textContent = label;
            g.prepend(title);
            group.append(g);
        });
        if (this.holding) {
            this.drawGhost();
        }

        this.root.querySelectorAll(SELECTORS.TRAY_BRICK).forEach((button) => {
            const typeno = Number(button.dataset.type);
            const type = this.rules.types.get(typeno);
            if (!type) {
                return;
            }
            const left = this.rules.left(typeno, this.bricks);
            const label = left === Infinity
                ? fill(this.strings, 'traybrickunlimited', {brick: type.label})
                : fill(this.strings, 'traybrick', {brick: type.label, left});
            button.setAttribute('aria-label', label);
            button.title = label;
            button.querySelector(SELECTORS.COUNT).textContent = left === Infinity ? '∞' : '×' + left;
            button.classList.toggle('brickbuild-noneleft', left <= 0);
            button.setAttribute('aria-pressed', this.holding && !this.holding.from && this.holding.brick.type === typeno
                ? 'true' : 'false');
        });
        const undo = this.root.querySelector('[data-action="undo"]');
        const clear = this.root.querySelector('[data-action="clear"]');
        if (undo) {
            undo.disabled = !this.undoStack.length;
        }
        if (clear) {
            clear.disabled = !this.bricks.length;
        }

        // Not while a brick is in the air: an autosave then would lose it.
        const value = format(this.bricks);
        if (save && !this.holding && this.field.value !== value) {
            this.field.value = value;
            this.field.dispatchEvent(new Event('change', {bubbles: true}));
        }
        if (focusIndex !== null) {
            group.querySelector(`[data-index="${focusIndex}"]`)?.focus();
        }
    }

    /**
     * Change the model, keeping the old one for Undo.
     *
     * @param {Array} bricks
     * @param {number|null} focusIndex
     */
    change(bricks, focusIndex = null) {
        this.undoStack.push(format(this.bricks));
        this.bricks = this.rules.settle(bricks);
        this.render(focusIndex);
    }

    /**
     * Say something to screen reader users.
     *
     * @param {string} key
     * @param {Object} values
     */
    announce(key, values = {}) {
        const region = this.root.querySelector(SELECTORS.ANNOUNCE);
        if (region) {
            region.textContent = fill(this.strings, key, values);
        }
    }

    /**
     * The bricks other than the one being moved.
     *
     * @returns {Array}
     */
    others() {
        return this.bricks;
    }

    /**
     * Draw where the held brick will land, or show that it cannot go there.
     */
    drawGhost() {
        this.canvas.querySelector('.brickbuild-ghost')?.remove();
        if (!this.holding) {
            return;
        }
        const landed = this.rules.land(this.holding.cursor, this.others());
        this.holding.landed = landed;
        const shown = landed ?? this.clamp(this.holding.cursor);
        const ghost = this.drawBrick(shown, 'brickbuild-ghost' + (landed ? '' : ' brickbuild-ghost-invalid'));
        ghost.setAttribute('aria-hidden', 'true');
        this.canvas.append(ghost);
    }

    /**
     * A brick moved onto the canvas, as near as it can be.
     *
     * @param {Object} brick
     * @returns {Object}
     */
    clamp(brick) {
        const type = this.type(brick);
        return {
            ...brick,
            col: Math.max(0, Math.min(brick.col, this.config.canvaswidth - type.width)),
            row: Math.max(0, Math.min(brick.row, this.config.canvasheight - type.height)),
        };
    }

    /**
     * Start holding a new brick from the tray, or a brick from the canvas.
     *
     * @param {Object} brick where it starts.
     * @param {Object|null} from the brick on the canvas being moved, or null for a new one.
     */
    hold(brick, from = null) {
        if (from) {
            this.bricks = this.bricks.filter((other) => other !== from);
        }
        this.holding = {brick, from, cursor: {...brick}};
        this.render();
    }

    /**
     * Stop holding, putting a moved brick back where it was.
     *
     * @param {boolean} announce
     */
    cancel(announce = true) {
        if (!this.holding) {
            return;
        }
        const from = this.holding.from;
        this.holding = null;
        this.canvas.querySelector('.brickbuild-ghost')?.remove();
        if (from) {
            this.bricks = this.rules.settle([...this.bricks, from]);
        }
        this.render(from ? this.indexOf(from) : null);
        if (announce) {
            this.announce('announcecancelled');
        }
    }

    /**
     * Put the held brick down where it lands.
     *
     * @param {boolean} focus focus the brick afterwards, as for keyboard use.
     * @returns {boolean} whether it was put down.
     */
    drop(focus = false) {
        if (!this.holding) {
            return false;
        }
        const landed = this.rules.land(this.holding.cursor, this.others());
        if (!landed) {
            this.announce('announcecannot');
            return false;
        }
        const from = this.holding.from;
        this.holding = null;
        this.canvas.querySelector('.brickbuild-ghost')?.remove();
        if (from) {
            // Undo goes back to before the brick was picked up.
            this.undoStack.push(format(this.rules.settle([...this.bricks, from])));
            this.bricks = this.rules.settle([...this.bricks, landed]);
            this.render(focus ? this.indexOf(landed) : null);
        } else {
            this.change([...this.bricks, landed], null);
            if (focus) {
                this.render(this.indexOf(landed));
            }
        }
        this.announce('announceplaced', {...this.describe(landed), count: this.bricks.length});
        return true;
    }

    /**
     * The index of a brick in the model, by where it is.
     *
     * @param {Object} brick
     * @returns {number|null}
     */
    indexOf(brick) {
        const index = this.bricks.findIndex((b) => b.type === brick.type && b.col === brick.col && b.row === brick.row);
        return index < 0 ? null : index;
    }

    /**
     * Take a brick away.
     *
     * @param {number} index
     */
    remove(index) {
        const brick = this.bricks[index];
        if (!brick) {
            return;
        }
        this.change(this.bricks.filter((other) => other !== brick), Math.min(index, this.bricks.length - 2));
        this.announce('announceremoved', {brick: this.type(brick).label, count: this.bricks.length});
    }

    /**
     * Start placing a new brick from the tray, near the middle at the top of the canvas.
     *
     * @param {number} typeno
     */
    takeFromTray(typeno) {
        const type = this.rules.types.get(typeno);
        if (this.rules.left(typeno, this.bricks) <= 0) {
            this.announce('announcenoneleft', {brick: type.label});
            return;
        }
        this.cancel(false);
        const col = Math.floor((this.config.canvaswidth - type.width) / 2);
        this.hold({type: typeno, col, row: this.config.canvasheight - type.height});
        const landed = this.holding.landed ?? this.holding.cursor;
        this.announce('announcepickedup', this.describe(landed));
    }

    /**
     * The canvas cell under a pointer event, or null if it is not over the canvas.
     *
     * @param {PointerEvent|MouseEvent} e
     * @returns {{col: number, row: number}|null}
     */
    cellAt(e) {
        const matrix = this.canvas.getScreenCTM();
        if (!matrix) {
            return null;
        }
        const point = new DOMPoint(e.clientX, e.clientY).matrixTransform(matrix.inverse());
        const col = Math.floor(point.x / this.config.cellwidth);
        const row = this.config.canvasheight - 1 - Math.floor((point.y - this.config.top) / this.config.cellheight);
        const over = point.x >= 0 && point.x <= this.config.canvaswidth * this.config.cellwidth
            && point.y >= 0 && point.y <= this.config.top + (this.config.canvasheight + 0.5) * this.config.cellheight;
        return over ? {col, row: Math.max(0, row)} : null;
    }

    /**
     * Move the held brick to follow the pointer.
     *
     * @param {PointerEvent} e
     */
    follow(e) {
        const cell = this.cellAt(e);
        if (!this.holding || !cell) {
            this.canvas.querySelector('.brickbuild-ghost')?.classList.add('brickbuild-ghost-away');
            return;
        }
        const grab = this.holding.grab ?? {col: Math.floor((this.type(this.holding.brick).width - 1) / 2), row: 0};
        this.holding.cursor = {...this.holding.brick, col: cell.col - grab.col, row: cell.row - grab.row};
        this.drawGhost();
    }

    /**
     * The pointer moved during a press: start dragging once it has moved far enough.
     *
     * @param {PointerEvent} e
     */
    pointerMove(e) {
        if (this.press && !this.press.dragging) {
            if (Math.hypot(e.clientX - this.press.x, e.clientY - this.press.y) < DRAG_THRESHOLD) {
                return;
            }
            this.press.dragging = true;
            if (this.press.brick) {
                this.hold(this.press.brick, this.press.brick);
                this.holding.grab = this.press.grab;
            } else if (this.rules.left(this.press.typeno, this.bricks) > 0) {
                this.cancel(false);
                this.hold({type: this.press.typeno, col: 0, row: this.config.canvasheight});
            } else {
                this.announce('announcenoneleft', {brick: this.rules.types.get(this.press.typeno).label});
                this.press = null;
                return;
            }
        }
        if (this.holding) {
            this.follow(e);
        }
    }

    /**
     * The press ended: put the dragged brick down, or take it away if it left the canvas.
     *
     * @param {PointerEvent} e
     */
    pointerUp(e) {
        const press = this.press;
        this.press = null;
        if (!press?.dragging || !this.holding) {
            return;
        }
        const pending = new Pending('qtype_brickbuild/drop');
        if (this.cellAt(e)) {
            if (!this.drop()) {
                this.cancel(false);
            }
        } else if (this.holding.from) {
            // Dragged off the canvas: take it away.
            const from = this.holding.from;
            this.holding = null;
            this.canvas.querySelector('.brickbuild-ghost')?.remove();
            this.undoStack.push(format(this.rules.settle([...this.bricks, from])));
            this.bricks = this.rules.settle(this.bricks);
            this.render();
            this.announce('announceremoved', {brick: this.type(from).label, count: this.bricks.length});
        } else {
            this.cancel(false);
        }
        // A drag ends with a click on what it started on; do not treat that as a choice.
        this.ignoreClick = true;
        setTimeout(() => {
            this.ignoreClick = false;
        }, 0);
        pending.resolve();
    }

    /**
     * Listen for the pointer and the keyboard, on the root so redrawn parts keep working.
     */
    listen() {
        const root = this.root;

        root.addEventListener('pointerdown', (e) => {
            if (e.button !== 0) {
                return;
            }
            const trayButton = e.target.closest(SELECTORS.TRAY_BRICK);
            const brickElement = e.target.closest(`${SELECTORS.CANVAS} ${SELECTORS.BRICK}`);
            if (trayButton && !trayButton.disabled) {
                this.press = {x: e.clientX, y: e.clientY, typeno: Number(trayButton.dataset.type), dragging: false};
            } else if (brickElement && !this.holding) {
                const brick = this.bricks[Number(brickElement.dataset.index)];
                const cell = this.cellAt(e);
                this.press = {
                    x: e.clientX, y: e.clientY, brick, dragging: false,
                    grab: cell ? {col: cell.col - brick.col, row: cell.row - brick.row} : {col: 0, row: 0},
                };
                e.preventDefault();
            } else {
                return;
            }
            // Follow the pointer on the whole window: a drag may end outside the question, and the
            // element pressed may be redrawn (a brick picked up leaves the canvas), losing a capture.
            const move = (event) => this.pointerMove(event);
            const end = (event) => {
                window.removeEventListener('pointermove', move);
                window.removeEventListener('pointerup', end);
                window.removeEventListener('pointercancel', end);
                if (event.type === 'pointercancel') {
                    this.press = null;
                    this.cancel(false);
                } else {
                    this.pointerUp(event);
                }
            };
            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', end);
            window.addEventListener('pointercancel', end);
            trayButton?.setPointerCapture?.(e.pointerId);
        });

        root.addEventListener('click', (e) => {
            if (this.ignoreClick) {
                e.preventDefault();
                return;
            }
            const trayButton = e.target.closest(SELECTORS.TRAY_BRICK);
            const action = e.target.closest('[data-action]')?.dataset.action;
            if (trayButton && !trayButton.disabled) {
                e.preventDefault();
                const typeno = Number(trayButton.dataset.type);
                if (this.holding && !this.holding.from && this.holding.brick.type === typeno) {
                    this.cancel();
                    return;
                }
                this.takeFromTray(typeno);
                // A keyboard user carries on with the arrow keys on the canvas.
                if (e.detail === 0) {
                    this.canvas.focus();
                }
            } else if (action === 'undo') {
                this.undo();
            } else if (action === 'clear') {
                this.cancel(false);
                if (this.bricks.length) {
                    this.change([]);
                    this.announce('announcecleared');
                }
            } else if (this.holding && e.target.closest(SELECTORS.CANVAS)) {
                // Choose, then click where it goes.
                this.follow(e);
                this.drop();
            } else if (e.target.closest(SELECTORS.BRICK)) {
                e.target.closest(SELECTORS.BRICK).focus();
            }
        });

        root.addEventListener('pointermove', (e) => {
            // After choosing a brick in the tray, it follows the pointer over the canvas.
            if (this.holding && !this.press && e.pointerType !== 'touch') {
                this.follow(e);
            }
        });

        root.addEventListener('keydown', (e) => this.key(e));
    }

    /**
     * Handle a key.
     *
     * @param {KeyboardEvent} e
     */
    key(e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') {
            e.preventDefault();
            this.undo();
            return;
        }
        if (this.holding) {
            const moves = {ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, 1], ArrowDown: [0, -1]};
            if (moves[e.key]) {
                e.preventDefault();
                const [dcol, drow] = moves[e.key];
                const cursor = this.clamp({...this.holding.cursor, col: this.holding.cursor.col + dcol,
                    row: this.holding.cursor.row + drow});
                this.holding.cursor = cursor;
                this.drawGhost();
                const landed = this.holding.landed;
                if (landed) {
                    this.announce('announcemove', this.describe(landed));
                } else {
                    this.announce('announcecannot');
                }
            } else if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.drop(true);
            } else if (e.key === 'Escape') {
                e.preventDefault();
                this.cancel();
            }
            return;
        }
        const brickElement = e.target.closest?.(SELECTORS.BRICK);
        if (!brickElement || !this.canvas.contains(brickElement)) {
            return;
        }
        const index = Number(brickElement.dataset.index);
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            const brick = this.bricks[index];
            this.hold(brick, brick);
            this.canvas.focus();
            this.announce('announcepickedup', this.describe(brick));
        } else if (e.key === 'Delete' || e.key === 'Backspace') {
            e.preventDefault();
            this.remove(index);
        } else if (['ArrowLeft', 'ArrowUp', 'ArrowRight', 'ArrowDown', 'Home', 'End'].includes(e.key)) {
            e.preventDefault();
            const last = this.bricks.length - 1;
            const next = {Home: 0, End: last}[e.key]
                ?? Math.max(0, Math.min(last, index + (['ArrowLeft', 'ArrowUp'].includes(e.key) ? -1 : 1)));
            this.render(next);
        }
    }

    /**
     * Go back to the model before the last change.
     */
    undo() {
        this.cancel(false);
        const previous = this.undoStack.pop();
        if (previous === undefined) {
            return;
        }
        this.bricks = this.rules.settle(parse(previous).filter((brick) => this.rules.types.has(brick.type)));
        this.render();
        this.announce('announceundone', {count: this.bricks.length});
    }
}

/** Builders by root element, so a redrawn canvas reuses its builder. */
const builders = new WeakMap();

/**
 * Start, or restart after the canvas is redrawn, the builder in a root element.
 *
 * @param {HTMLElement} root holds the canvas, tray, controls and data-config.
 * @param {HTMLInputElement|HTMLTextAreaElement} field holds the model.
 * @returns {Promise<Builder>}
 */
export const attach = (root, field) => loadStrings().then((loaded) => {
    let builder = builders.get(root);
    if (builder) {
        builder.field = field;
        builder.reload();
    } else {
        builder = new Builder(root, field, loaded);
        builders.set(root, builder);
    }
    return builder;
});

/**
 * Start the builder of a question.
 *
 * @param {string} id the id of the question's root element.
 */
export const init = (id) => {
    const root = document.getElementById(id);
    const field = root?.querySelector('input[data-region="model"]');
    if (!root || !field) {
        return;
    }
    const pending = new Pending('qtype_brickbuild/builder');
    attach(root, field).finally(() => pending.resolve());
};
