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
 * Throws confetti when a student's model is right.
 *
 * The burst comes from qtype_imageselect, which took it from local_confetti by
 * Odei Alba. Nothing is thrown for users who ask for reduced motion, and only
 * one burst is thrown per page even when several questions on it are right.
 *
 * @module     qtype_brickbuild/confetti
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import confetti from 'qtype_brickbuild/confetti/confetti';

let thrown = false;

/**
 * Fire part of a 200 particle burst from near the bottom of the screen.
 *
 * @param {Number} particleRatio the share of the 200 particles.
 * @param {Object} options canvas-confetti options.
 */
const fire = (particleRatio, options) => {
    confetti({
        origin: {y: 0.7},
        ...options,
        particleCount: Math.floor(200 * particleRatio),
    });
};

/**
 * Celebrate a right model, once per page.
 */
export const init = () => {
    if (thrown || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }
    thrown = true;
    fire(0.25, {spread: 26, startVelocity: 55});
    fire(0.2, {spread: 60});
    fire(0.35, {spread: 100, decay: 0.91, scalar: 0.8});
    fire(0.1, {spread: 120, startVelocity: 25, decay: 0.92, scalar: 1.2});
    fire(0.1, {spread: 120, startVelocity: 45});
};
