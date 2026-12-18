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

namespace qtype_brickbuild\shape;

use qtype_brickbuild\bricks;

/**
 * A brick with a rounded top and no studs, so nothing can go on it.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class round extends builtin {
    #[\Override]
    public function get_key(): string {
        return bricks::SHAPE_ROUND;
    }

    #[\Override]
    public function get_studs(int $width, int $height): array {
        return [];
    }

    #[\Override]
    public function get_body_path(int $width, int $height): string {
        $n = [bricks::class, 'format_number'];
        $w = $width * bricks::CELL_WIDTH;
        $h = $height * bricks::CELL_HEIGHT;
        $dome = min($w / 2, 0.5 * bricks::CELL_HEIGHT);
        return "M0,{$h}V" . $n($dome) . 'A' . $n($w / 2) . ',' . $n($dome) . " 0 0 1 {$w}," . $n($dome) . "V{$h}Z";
    }
}
