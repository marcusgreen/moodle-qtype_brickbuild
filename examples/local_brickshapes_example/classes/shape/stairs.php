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

namespace local_brickshapes_example\shape;

use qtype_brickbuild\bricks;

/**
 * Stairs: a step on the left and a column one row higher on the right.
 *
 * The bounding box is width studs wide and height rows high. The left half of the
 * columns is one row lower than the right half, so its studs are lower too: a brick
 * can sit on the step, beside the top of the right half. Only get_cells() and the
 * drawing differ from a plain brick; the studs and feet follow from the cells.
 *
 * @package    local_brickshapes_example
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class stairs extends \qtype_brickbuild\shape\shape {
    #[\Override]
    public function get_key(): string {
        return 'local_brickshapes_example:stairs';
    }

    #[\Override]
    public function get_name(): string {
        return get_string('stairs', 'local_brickshapes_example');
    }

    #[\Override]
    public function get_label_name(): string {
        return get_string('stairslabel', 'local_brickshapes_example');
    }

    #[\Override]
    public function get_sizes(): array {
        // At least two wide, for a step and a column, and two high, for the step to be lower.
        return [2, bricks::MAX_WIDTH, 2, bricks::MAX_HEIGHT];
    }

    /**
     * The columns of the step: the left half, rounded down.
     *
     * @param int $width
     * @return int
     */
    protected static function step_columns(int $width): int {
        return intdiv($width, 2);
    }

    #[\Override]
    public function get_cells(int $width, int $height): array {
        $cells = [];
        for ($c = 0; $c < $width; $c++) {
            $top = $c < self::step_columns($width) ? $height - 1 : $height;
            for ($r = 0; $r < $top; $r++) {
                $cells[] = [$c, $r];
            }
        }
        return $cells;
    }

    #[\Override]
    public function get_body_path(int $width, int $height): string {
        $w = $width * bricks::CELL_WIDTH;
        $h = $height * bricks::CELL_HEIGHT;
        $stepx = self::step_columns($width) * bricks::CELL_WIDTH;
        $stepy = bricks::CELL_HEIGHT;
        return "M0,{$h}H{$w}V0H{$stepx}V{$stepy}H0Z";
    }
}
