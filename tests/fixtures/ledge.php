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
 * A brick shape added by "another plugin" in the tests of qtype_brickbuild.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * A ledge, two wide and two high: a column on the left with an overhang at the top right.
 *
 * Cells (0,0), (0,1), (1,1): its right foot is in its top row, so it can rest on a brick
 * under the overhang, which may come after it in the list of bricks.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_brickbuild_test_ledge extends \qtype_brickbuild\shape\shape {
    #[\Override]
    public function get_key(): string {
        return 'local_test:ledge';
    }

    #[\Override]
    public function get_name(): string {
        return 'Ledge';
    }

    #[\Override]
    public function get_label_name(): string {
        return 'ledge';
    }

    #[\Override]
    public function get_sizes(): array {
        return [2, 2, 2, 2];
    }

    #[\Override]
    public function get_cells(int $width, int $height): array {
        return [[0, 0], [0, 1], [1, 1]];
    }
}
