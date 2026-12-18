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
 * An arch: it stands on its two end columns, with an opening between them.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class arch extends builtin {
    #[\Override]
    public function get_key(): string {
        return bricks::SHAPE_ARCH;
    }

    #[\Override]
    public function get_sizes(): array {
        return [3, bricks::MAX_WIDTH, 1, bricks::MAX_HEIGHT];
    }

    #[\Override]
    public function get_feet(int $width, int $height): array {
        return [[0, 0], [$width - 1, 0]];
    }

    #[\Override]
    public function get_body_path(int $width, int $height): string {
        $n = [bricks::class, 'format_number'];
        $w = $width * bricks::CELL_WIDTH;
        $h = $height * bricks::CELL_HEIGHT;
        $cell = bricks::CELL_WIDTH;
        // An opening between the end columns, as high as it can be below a band at the top.
        $rx = ($w - 2 * $cell) / 2;
        $ry = $h - 0.35 * bricks::CELL_HEIGHT;
        return "M0,{$h}V0H{$w}V{$h}H" . $n($w - $cell) . 'A' . $n($rx) . ',' . $n($ry) . " 0 0 0 {$cell},{$h}Z";
    }

    #[\Override]
    public function get_detail_paths(int $width, int $height): array {
        return ['shine' => self::shine($width)] + parent::get_detail_paths($width, $height);
    }
}
