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
 * Models of bricks for the builder: the same rules as classes/model.php.
 *
 * A brick is {type, col, row}: its typeno and its bottom left cell, with row 0
 * on the baseplate. A model is an array of bricks. The server checks every
 * model again when it is saved; these functions only let the builder show what
 * will happen.
 *
 * @module     qtype_brickbuild/model
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Compare bricks by row, then column, then type.
 *
 * @param {Object} a
 * @param {Object} b
 * @returns {number}
 */
const compare = (a, b) => (a.row - b.row) || (a.col - b.col) || (a.type - b.type);

/**
 * Read a model from its string, "type:col,row;...". Parts that cannot be read are left out.
 *
 * @param {string} value
 * @returns {Array} bricks, in canonical order.
 */
export const parse = (value) => (value || '').split(';')
    .map((part) => part.trim().match(/^(\d{1,3}):(\d{1,2}),(\d{1,2})$/))
    .filter((match) => match)
    .map((match) => ({type: Number(match[1]), col: Number(match[2]), row: Number(match[3])}))
    .sort(compare);

/**
 * The canonical string of a model.
 *
 * @param {Array} bricks
 * @returns {string}
 */
export const format = (bricks) => [...bricks].sort(compare).map((b) => `${b.type}:${b.col},${b.row}`).join(';');

/**
 * The rules of one question: its canvas, gravity and brick types.
 */
export class Rules {
    /**
     * @param {Object} config as from the renderer: canvaswidth, canvasheight, gravity, types.
     */
    constructor(config) {
        this.width = config.canvaswidth;
        this.height = config.canvasheight;
        this.gravity = !!config.gravity;
        this.types = new Map(config.types.map((type) => [type.typeno, type]));
    }

    /**
     * The cells a brick fills, from its shape, as "col,row" strings.
     *
     * @param {Object} brick
     * @returns {string[]}
     */
    cells(brick) {
        const type = this.types.get(brick.type);
        return type.cells.map(([c, r]) => `${brick.col + c},${brick.row + r}`);
    }

    /**
     * Whether a brick is all on the canvas and not where another brick is.
     *
     * @param {Object} brick
     * @param {Array} others the other bricks.
     * @returns {boolean}
     */
    fits(brick, others) {
        const type = this.types.get(brick.type);
        if (!type || brick.col < 0 || brick.row < 0 || brick.col + type.width > this.width
                || brick.row + type.height > this.height) {
            return false;
        }
        const filled = new Set(others.flatMap((other) => this.cells(other)));
        return !this.cells(brick).some((cell) => filled.has(cell));
    }

    /**
     * Whether a brick stands on the baseplate, or has a foot on a stud of another brick.
     * Studs and feet are [column, row] from each brick's bottom left, from its shape.
     *
     * @param {Object} brick
     * @param {Array} others the other bricks.
     * @returns {boolean}
     */
    supported(brick, others) {
        const studs = new Set();
        others.forEach((other) => {
            const type = this.types.get(other.type);
            (type?.studs ?? []).forEach(([c, r]) => studs.add(`${other.col + c},${other.row + r}`));
        });
        return this.types.get(brick.type).feet.some(
            ([c, r]) => brick.row + r === 0 || studs.has(`${brick.col + c},${brick.row + r}`)
        );
    }

    /**
     * Where a brick ends up if it is let go at a cell: moved up until it fits,
     * then, with gravity, down until it rests on something.
     *
     * @param {Object} brick the brick, where it is let go.
     * @param {Array} others the other bricks.
     * @returns {Object|null} the brick where it lands, or null if it cannot go in this column.
     */
    land(brick, others) {
        const type = this.types.get(brick.type);
        if (!type) {
            return null;
        }
        const col = Math.max(0, Math.min(brick.col, this.width - type.width));
        let row = Math.max(0, Math.min(brick.row, this.height - type.height));
        while (row + type.height <= this.height && !this.fits({...brick, col, row}, others)) {
            row++;
        }
        if (row + type.height > this.height) {
            return null;
        }
        if (this.gravity) {
            while (row > 0 && !this.supported({...brick, col, row}, others)
                    && this.fits({...brick, col, row: row - 1}, others)) {
                row--;
            }
            if (!this.supported({...brick, col, row}, others)) {
                return null;
            }
        }
        return {...brick, col, row};
    }

    /**
     * With gravity, let every brick fall until it rests on something, as after a
     * brick under others is moved or removed.
     *
     * @param {Array} bricks
     * @param {Function} isFixed bricks for which it returns true stay where they are (locked by a hint).
     * @returns {Array} the bricks where they end up.
     */
    settle(bricks, isFixed = () => false) {
        if (!this.gravity) {
            return [...bricks];
        }
        // Let bricks fall, bottom up, again and again until none can: shapes whose feet are
        // higher than their lowest cells can rest on bricks that come later in the list.
        const settled = [...bricks].sort(compare);
        let moved = true;
        while (moved) {
            moved = false;
            for (let i = 0; i < settled.length; i++) {
                const brick = settled[i];
                if (isFixed(brick)) {
                    continue;
                }
                const others = [...settled.slice(0, i), ...settled.slice(i + 1)];
                let row = brick.row;
                while (row > 0 && !this.supported({...brick, row}, others) && this.fits({...brick, row: row - 1}, others)) {
                    row--;
                }
                if (row !== brick.row) {
                    settled[i] = {...brick, row};
                    moved = true;
                }
            }
        }
        return settled.sort(compare);
    }

    /**
     * How many of a brick type are left in the tray.
     *
     * @param {number} typeno
     * @param {Array} bricks the bricks on the canvas.
     * @returns {number} Infinity when the tray holds as many as are wanted.
     */
    left(typeno, bricks) {
        const quantity = this.types.get(typeno)?.quantity ?? 0;
        return quantity ? quantity - bricks.filter((brick) => brick.type === typeno).length : Infinity;
    }
}
