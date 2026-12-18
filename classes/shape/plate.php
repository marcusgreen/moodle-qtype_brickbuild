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
 * A plate: one row high, drawn with a seam so it looks thinner than a brick.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class plate extends builtin {
    #[\Override]
    public function get_key(): string {
        return bricks::SHAPE_PLATE;
    }

    #[\Override]
    public function get_sizes(): array {
        return [1, bricks::MAX_WIDTH, 1, 1];
    }

    #[\Override]
    public function get_detail_paths(int $width, int $height): array {
        $w = $width * bricks::CELL_WIDTH;
        $h = $height * bricks::CELL_HEIGHT;
        return [
            'shine' => self::shine($width),
            'glass' => '',
            'lines' => 'M0,' . bricks::format_number($h / 2) . "H{$w}",
        ];
    }
}
