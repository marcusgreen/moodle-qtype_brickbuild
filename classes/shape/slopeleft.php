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
 * A slope going down to the left, with a stud on its high right end only.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class slopeleft extends builtin {
    #[\Override]
    public function get_key(): string {
        return bricks::SHAPE_SLOPE_LEFT;
    }

    #[\Override]
    public function get_sizes(): array {
        return [2, bricks::MAX_WIDTH, 1, bricks::MAX_HEIGHT];
    }

    #[\Override]
    public function get_studs(int $width, int $height): array {
        return [[$width - 1, $height]];
    }

    #[\Override]
    public function get_body_path(int $width, int $height): string {
        $n = [bricks::class, 'format_number'];
        $w = $width * bricks::CELL_WIDTH;
        $h = $height * bricks::CELL_HEIGHT;
        return "M0,{$h}H{$w}V0H" . $n($w - bricks::CELL_WIDTH) . 'L0,' . $n($h - bricks::SLOPE_LOW * bricks::CELL_HEIGHT) . 'Z';
    }
}
