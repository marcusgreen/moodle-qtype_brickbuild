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
 * Short sounds for questions with extra help, made with the Web Audio API, so there are
 * no sound files: a click when a brick lands, a pop when one is taken away, a
 * low note when a brick cannot go somewhere, and a tune when the model is right.
 *
 * Muting is remembered in local storage, which Moodle empties at each login (and on
 * every page when JavaScript caching is off). Browsers only allow sound after the
 * user has done something on the page, so a sound may stay silent until then.
 *
 * @module     qtype_brickbuild/sound
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const STORAGE_KEY = 'qtype_brickbuild_muted';

/** @type {AudioContext|null} */
let context = null;

/**
 * Whether sounds are muted.
 *
 * @returns {boolean}
 */
export const isMuted = () => {
    try {
        return window.localStorage.getItem(STORAGE_KEY) === '1';
    } catch (e) {
        return false;
    }
};

/**
 * Mute or unmute sounds.
 *
 * @param {boolean} muted
 */
export const setMuted = (muted) => {
    try {
        window.localStorage.setItem(STORAGE_KEY, muted ? '1' : '0');
    } catch (e) {
        // Storage may be blocked; the sounds then follow the button until the page is left.
    }
};

/**
 * Play one note.
 *
 * @param {number} frequency in hertz.
 * @param {number} start seconds from now.
 * @param {number} length seconds.
 * @param {string} type oscillator type.
 * @param {number} volume from 0 to 1.
 */
const note = (frequency, start, length, type = 'sine', volume = 0.2) => {
    const time = context.currentTime + start;
    const oscillator = context.createOscillator();
    const gain = context.createGain();
    oscillator.type = type;
    oscillator.frequency.setValueAtTime(frequency, time);
    gain.gain.setValueAtTime(volume, time);
    gain.gain.exponentialRampToValueAtTime(0.001, time + length);
    oscillator.connect(gain).connect(context.destination);
    oscillator.start(time);
    oscillator.stop(time + length);
};

/** The sounds, by name. */
const SOUNDS = {
    land: () => {
        note(180, 0, 0.08, 'square', 0.12);
        note(90, 0, 0.12, 'sine', 0.25);
    },
    remove: () => note(520, 0, 0.12, 'triangle', 0.18),
    cannot: () => note(140, 0, 0.25, 'sawtooth', 0.08),
    right: () => [523, 659, 784, 1047].forEach((frequency, i) => note(frequency, i * 0.12, 0.3, 'triangle', 0.2)),
};

/**
 * Play a sound, unless muted.
 *
 * @param {string} name land, remove, cannot or right.
 */
export const play = (name) => {
    if (isMuted() || !SOUNDS[name] || !window.AudioContext) {
        return;
    }
    try {
        context = context ?? new window.AudioContext();
        if (context.state === 'suspended') {
            context.resume();
        }
        SOUNDS[name]();
    } catch (e) {
        // No sound is better than an error in the middle of building.
    }
};
