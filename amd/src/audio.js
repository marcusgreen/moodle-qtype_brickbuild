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
 * A big play button for the question audio, for children who cannot read the
 * question. Without JavaScript the browser's own player is shown instead.
 *
 * @module     qtype_brickbuild/audio
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Replace the audio player of a question with a big play button.
 *
 * @param {string} id the id of the question's root element.
 */
export const init = (id) => {
    const region = document.getElementById(id)?.querySelector('[data-region="audio"]');
    if (!region || region.dataset.initialised) {
        return;
    }
    region.dataset.initialised = '1';
    const audio = region.querySelector('audio');
    const button = region.querySelector('[data-action="play"]');
    audio.hidden = true;
    button.hidden = false;
    button.addEventListener('click', () => {
        if (audio.paused) {
            audio.currentTime = 0;
            audio.play();
        } else {
            audio.pause();
        }
    });
    const playing = (on) => button.classList.toggle('brickbuild-audio-playing', on);
    audio.addEventListener('play', () => playing(true));
    audio.addEventListener('pause', () => playing(false));
    audio.addEventListener('ended', () => playing(false));
};
