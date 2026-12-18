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
 * A shape of brick: its sizes, the cells it fills, where other bricks rest on it
 * and how it is drawn.
 *
 * Positions are in cells of the brick's own bounding box, which is width studs
 * wide and height rows high: [column, row] with [0, 0] at the bottom left. The
 * defaults describe a plain rectangular brick, so a shape only overrides what is
 * different about it. Other plugins add shapes with the hook
 * \qtype_brickbuild\hook\collect_shapes.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class shape {
    /**
     * The key of the shape, stored with each brick type. Shapes from other plugins
     * use "component:name", for example "local_brickshapes:stairs".
     *
     * @return string
     */
    abstract public function get_key(): string;

    /**
     * The name of the shape, for the select in the question form, e.g. "Slope down to the left".
     *
     * @return string
     */
    abstract public function get_name(): string;

    /**
     * The shape in a brick's label, after its colour: "red [brick], 2 wide".
     *
     * @return string
     */
    abstract public function get_label_name(): string;

    /**
     * The sizes the shape can have.
     *
     * @return int[] [min width, max width, min height, max height].
     */
    public function get_sizes(): array {
        return [1, bricks::MAX_WIDTH, 1, bricks::MAX_HEIGHT];
    }

    /**
     * The cells the brick fills; no other brick can be in them.
     *
     * @param int $width
     * @param int $height
     * @return array[] [column, row] for each cell.
     */
    public function get_cells(int $width, int $height): array {
        $cells = [];
        for ($c = 0; $c < $width; $c++) {
            for ($r = 0; $r < $height; $r++) {
                $cells[] = [$c, $r];
            }
        }
        return $cells;
    }

    /**
     * Where a brick above can rest on this one: the cells just above its studs.
     * By default a stud on top of every column.
     *
     * @param int $width
     * @param int $height
     * @return array[] [column, row] of the cell above each stud.
     */
    public function get_studs(int $width, int $height): array {
        $studs = [];
        foreach ($this->column_extents($width, $height) as $c => [, $top]) {
            $studs[] = [$c, $top + 1];
        }
        return $studs;
    }

    /**
     * Where the brick rests on what is below it: its lowest cell in every column, by default.
     * It stands on the baseplate, or on a stud of another brick, in one of these cells.
     *
     * @param int $width
     * @param int $height
     * @return array[] [column, row] of each foot.
     */
    public function get_feet(int $width, int $height): array {
        $feet = [];
        foreach ($this->column_extents($width, $height) as $c => [$bottom]) {
            $feet[] = [$c, $bottom];
        }
        return $feet;
    }

    /**
     * The lowest and highest filled row of each column.
     *
     * @param int $width
     * @param int $height
     * @return array column => [lowest row, highest row], for the columns with cells.
     */
    protected function column_extents(int $width, int $height): array {
        $extents = [];
        foreach ($this->get_cells($width, $height) as [$c, $r]) {
            $extents[$c] = [min($extents[$c][0] ?? $r, $r), max($extents[$c][1] ?? $r, $r)];
        }
        ksort($extents);
        return $extents;
    }

    /**
     * The outline of the brick's body in SVG units, with (0, 0) at the top left
     * of its bounding box. By default the rectangle.
     *
     * @param int $width
     * @param int $height
     * @return string SVG path data.
     */
    public function get_body_path(int $width, int $height): string {
        $w = $width * bricks::CELL_WIDTH;
        $h = $height * bricks::CELL_HEIGHT;
        return "M0,0H{$w}V{$h}H0Z";
    }

    /**
     * The studs, drawn on top of the cells from get_studs().
     *
     * @param int $width
     * @param int $height
     * @return string SVG path data, empty if it has no studs.
     */
    public function get_studs_path(int $width, int $height): string {
        $path = '';
        foreach ($this->get_studs($width, $height) as [$c, $r]) {
            $path .= bricks::stud_path($c * bricks::CELL_WIDTH, ($height - $r) * bricks::CELL_HEIGHT);
        }
        return $path;
    }

    /**
     * Lines over the body: a shine along the top, the glass of a window, other lines.
     *
     * @param int $width
     * @param int $height
     * @return array ['shine' => path, 'glass' => path, 'lines' => path], each possibly empty.
     */
    public function get_detail_paths(int $width, int $height): array {
        return ['shine' => '', 'glass' => '', 'lines' => ''];
    }

    /**
     * A shine along a flat top, for shapes that have one.
     *
     * @param int $width
     * @return string SVG path data.
     */
    protected static function shine(int $width): string {
        return 'M4,5H' . bricks::format_number($width * bricks::CELL_WIDTH - 4);
    }
}
