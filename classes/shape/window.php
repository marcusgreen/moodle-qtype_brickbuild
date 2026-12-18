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
 * A brick with a window in it, at least two wide and two high.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class window extends builtin {
    #[\Override]
    public function get_key(): string {
        return bricks::SHAPE_WINDOW;
    }

    #[\Override]
    public function get_sizes(): array {
        return [2, bricks::MAX_WIDTH, 2, bricks::MAX_HEIGHT];
    }

    #[\Override]
    public function get_detail_paths(int $width, int $height): array {
        $n = [bricks::class, 'format_number'];
        $w = $width * bricks::CELL_WIDTH;
        $h = $height * bricks::CELL_HEIGHT;
        $left = 0.4 * bricks::CELL_WIDTH;
        $top = 0.35 * bricks::CELL_HEIGHT;
        $right = $w - $left;
        $bottom = $h - $top;
        return [
            'shine' => self::shine($width),
            'glass' => 'M' . $n($left) . ',' . $n($top) . 'H' . $n($right) . 'V' . $n($bottom) . 'H' . $n($left) . 'Z',
            'lines' => 'M' . $n($w / 2) . ',' . $n($top) . 'V' . $n($bottom)
                . 'M' . $n($left) . ',' . $n($h / 2) . 'H' . $n($right),
        ];
    }
}
