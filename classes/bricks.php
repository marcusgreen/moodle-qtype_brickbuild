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

namespace qtype_brickbuild;

/**
 * The shapes and colours bricks can have, and what each shape allows.
 *
 * A brick type is a record with shape, width (studs), height (rows), colour
 * and quantity (0 for unlimited), as stored in qtype_brickbuild_bricks. A brick
 * fills the whole rectangle of cells it covers. Its stud columns are where a
 * brick above can rest on it, and its feet columns are where it can rest on a
 * brick below (or the baseplate).
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bricks {
    /** Shape: a plain brick with studs on top. */
    const SHAPE_BRICK = 'brick';
    /** Shape: a plain brick drawn thinner, one row high. */
    const SHAPE_PLATE = 'plate';
    /** Shape: a slope going down to the left, with a stud on its high right end. */
    const SHAPE_SLOPE_LEFT = 'slopeleft';
    /** Shape: a slope going down to the right, with a stud on its high left end. */
    const SHAPE_SLOPE_RIGHT = 'sloperight';
    /** Shape: an arch standing on its two end columns. */
    const SHAPE_ARCH = 'arch';
    /** Shape: a brick with a rounded top and no studs, so nothing goes on it. */
    const SHAPE_ROUND = 'round';
    /** Shape: a brick with a window in it. */
    const SHAPE_WINDOW = 'window';

    /** The widest a brick can be, in studs. */
    const MAX_WIDTH = 8;
    /** The tallest a brick can be, in rows. */
    const MAX_HEIGHT = 3;
    /** The most of one type a tray can hold, when it is not unlimited. */
    const MAX_QUANTITY = 99;

    /** Width of one stud column, in SVG units. */
    const CELL_WIDTH = 40;
    /** Height of one row, in SVG units. */
    const CELL_HEIGHT = 48;
    /** Width of a stud. */
    const STUD_WIDTH = 24;
    /** How far a stud sticks up above the top of a brick. */
    const STUD_HEIGHT = 8;
    /** Height of the low end of a slope, as a fraction of a row. */
    const SLOPE_LOW = 0.3;

    /** @var array shape => [min width, max width, min height, max height]. */
    const SIZES = [
        self::SHAPE_BRICK => [1, self::MAX_WIDTH, 1, self::MAX_HEIGHT],
        self::SHAPE_PLATE => [1, self::MAX_WIDTH, 1, 1],
        self::SHAPE_SLOPE_LEFT => [2, self::MAX_WIDTH, 1, self::MAX_HEIGHT],
        self::SHAPE_SLOPE_RIGHT => [2, self::MAX_WIDTH, 1, self::MAX_HEIGHT],
        self::SHAPE_ARCH => [3, self::MAX_WIDTH, 1, self::MAX_HEIGHT],
        self::SHAPE_ROUND => [1, self::MAX_WIDTH, 1, self::MAX_HEIGHT],
        self::SHAPE_WINDOW => [2, self::MAX_WIDTH, 2, self::MAX_HEIGHT],
    ];

    /**
     * @var array colour => [fill, edge, highlight]. Named colours only, so they
     * can be announced and told apart. Each edge has a contrast of at least 3:1
     * with its fill, so bricks of one colour side by side can be told apart,
     * and the edge or the fill has at least 3:1 with the canvas (#e8eef3).
     */
    const COLOURS = [
        'red' => ['#d32f2f', '#4c1111', '#ef6f6f'],
        'blue' => ['#1565c0', '#061b34', '#5a9be0'],
        'yellow' => ['#f9c80e', '#8b7008', '#fde27a'],
        'green' => ['#2e7d32', '#102a11', '#6ab26e'],
        'orange' => ['#ef6c00', '#753500', '#f8a65a'],
        'purple' => ['#6a1b9a', '#ad82c7', '#a35fc6'],
        'white' => ['#f5f5f5', '#878787', '#ffffff'],
        'black' => ['#212121', '#6c6c6c', '#5c5c5c'],
        'brown' => ['#6d4c41', '#b2a09a', '#a1887f'],
        'pink' => ['#ec407a', '#6a1d37', '#f48fb1'],
    ];

    /**
     * The shapes, for a select.
     *
     * @return array shape => name.
     */
    public static function get_shape_options(): array {
        $options = [];
        foreach (array_keys(self::SIZES) as $shape) {
            $options[$shape] = get_string('shape' . $shape, 'qtype_brickbuild');
        }
        return $options;
    }

    /**
     * The colours, for a select.
     *
     * @return array colour => name.
     */
    public static function get_colour_options(): array {
        $options = [];
        foreach (array_keys(self::COLOURS) as $colour) {
            $options[$colour] = get_string('colour' . $colour, 'qtype_brickbuild');
        }
        return $options;
    }

    /**
     * Why a brick type is not allowed.
     *
     * @param \stdClass $type
     * @return string|null the name of the error string, or null if the type is fine.
     */
    public static function get_type_error(\stdClass $type): ?string {
        if (!isset(self::SIZES[$type->shape ?? ''])) {
            return 'errorshape';
        }
        if (!isset(self::COLOURS[$type->colour ?? ''])) {
            return 'errorcolour';
        }
        [$minwidth, $maxwidth, $minheight, $maxheight] = self::SIZES[$type->shape];
        $width = (int) ($type->width ?? 0);
        $height = (int) ($type->height ?? 0);
        if ($width < $minwidth || $width > $maxwidth || $height < $minheight || $height > $maxheight) {
            return 'errorsize';
        }
        $quantity = (int) ($type->quantity ?? 0);
        if ($quantity < 0 || $quantity > self::MAX_QUANTITY) {
            return 'errorquantity';
        }
        return null;
    }

    /**
     * The columns, counted from the brick's left, where a brick above can rest.
     *
     * @param \stdClass $type
     * @return int[]
     */
    public static function get_stud_columns(\stdClass $type): array {
        $width = (int) $type->width;
        switch ($type->shape) {
            case self::SHAPE_ROUND:
                return [];
            case self::SHAPE_SLOPE_LEFT:
                return [$width - 1];
            case self::SHAPE_SLOPE_RIGHT:
                return [0];
            default:
                return range(0, $width - 1);
        }
    }

    /**
     * The columns, counted from the brick's left, that the brick stands on.
     *
     * @param \stdClass $type
     * @return int[]
     */
    public static function get_feet_columns(\stdClass $type): array {
        $width = (int) $type->width;
        if ($type->shape === self::SHAPE_ARCH) {
            return [0, $width - 1];
        }
        return range(0, $width - 1);
    }

    /**
     * A name for a brick type that says what it looks like, e.g. "red brick, 2 wide".
     *
     * @param \stdClass $type
     * @return string
     */
    public static function get_label(\stdClass $type): string {
        $a = (object) [
            'colour' => get_string('colour' . $type->colour, 'qtype_brickbuild'),
            'shape' => get_string('shapelabel' . $type->shape, 'qtype_brickbuild'),
            'width' => (int) $type->width,
            'height' => (int) $type->height,
        ];
        return get_string($a->height > 1 ? 'bricklabeltall' : 'bricklabel', 'qtype_brickbuild', $a);
    }

    /**
     * A number for SVG, to 2 decimal places.
     *
     * @param float $number
     * @return string
     */
    public static function format_number(float $number): string {
        return (string) round($number, 2);
    }

    /**
     * The outline of a brick's body, with (0, 0) at its top left.
     *
     * @param \stdClass $type
     * @return string SVG path data.
     */
    public static function get_body_path(\stdClass $type): string {
        $w = $type->width * self::CELL_WIDTH;
        $h = $type->height * self::CELL_HEIGHT;
        $cell = self::CELL_WIDTH;
        $low = self::SLOPE_LOW * self::CELL_HEIGHT;
        $n = [self::class, 'format_number'];
        switch ($type->shape) {
            case self::SHAPE_SLOPE_LEFT:
                return "M0,{$h}H{$w}V0H" . $n($w - $cell) . "L0," . $n($h - $low) . 'Z';
            case self::SHAPE_SLOPE_RIGHT:
                return "M0,{$h}H{$w}V" . $n($h - $low) . "L{$cell},0H0Z";
            case self::SHAPE_ARCH:
                // An opening between the end columns, as high as it can be below a band at the top.
                $rx = ($w - 2 * $cell) / 2;
                $ry = $h - 0.35 * self::CELL_HEIGHT;
                return "M0,{$h}V0H{$w}V{$h}H" . $n($w - $cell) . 'A' . $n($rx) . ',' . $n($ry) . " 0 0 0 {$cell},{$h}Z";
            case self::SHAPE_ROUND:
                $dome = min($w / 2, 0.5 * self::CELL_HEIGHT);
                return "M0,{$h}V" . $n($dome) . 'A' . $n($w / 2) . ',' . $n($dome) . " 0 0 1 {$w}," . $n($dome) . "V{$h}Z";
            default:
                return "M0,0H{$w}V{$h}H0Z";
        }
    }

    /**
     * The studs on top of a brick, with (0, 0) at the top left of its body.
     *
     * @param \stdClass $type
     * @return string SVG path data, empty if it has no studs.
     */
    public static function get_studs_path(\stdClass $type): string {
        $path = '';
        foreach (self::get_stud_columns($type) as $c) {
            $path .= self::stud_path($c * self::CELL_WIDTH, 0);
        }
        return $path;
    }

    /**
     * One stud standing on the line y, in the stud column starting at x.
     *
     * @param float $x
     * @param float $y
     * @return string SVG path data.
     */
    public static function stud_path(float $x, float $y): string {
        $n = [self::class, 'format_number'];
        $left = $x + (self::CELL_WIDTH - self::STUD_WIDTH) / 2;
        return 'M' . $n($left) . ',' . $n($y + 1) . 'V' . $n($y - self::STUD_HEIGHT + 2)
            . 'Q' . $n($left) . ',' . $n($y - self::STUD_HEIGHT) . ' ' . $n($left + 2) . ',' . $n($y - self::STUD_HEIGHT)
            . 'H' . $n($left + self::STUD_WIDTH - 2)
            . 'Q' . $n($left + self::STUD_WIDTH) . ',' . $n($y - self::STUD_HEIGHT) . ' '
            . $n($left + self::STUD_WIDTH) . ',' . $n($y - self::STUD_HEIGHT + 2)
            . 'V' . $n($y + 1) . 'Z';
    }

    /**
     * Lines drawn over a brick's body: the shine along its top, the seam of a
     * plate, the glass and bars of a window.
     *
     * @param \stdClass $type
     * @return array ['shine' => path, 'glass' => path, 'lines' => path], each possibly empty.
     */
    public static function get_detail_paths(\stdClass $type): array {
        $w = $type->width * self::CELL_WIDTH;
        $h = $type->height * self::CELL_HEIGHT;
        $n = [self::class, 'format_number'];
        $details = ['shine' => '', 'glass' => '', 'lines' => ''];
        if (in_array($type->shape, [self::SHAPE_BRICK, self::SHAPE_PLATE, self::SHAPE_WINDOW, self::SHAPE_ARCH])) {
            $details['shine'] = 'M4,5H' . $n($w - 4);
        }
        if ($type->shape === self::SHAPE_PLATE) {
            $details['lines'] = 'M0,' . $n($h / 2) . "H{$w}";
        }
        if ($type->shape === self::SHAPE_WINDOW) {
            $left = 0.4 * self::CELL_WIDTH;
            $top = 0.35 * self::CELL_HEIGHT;
            $right = $w - $left;
            $bottom = $h - $top;
            $details['glass'] = 'M' . $n($left) . ',' . $n($top) . 'H' . $n($right) . 'V' . $n($bottom) . 'H' . $n($left) . 'Z';
            $details['lines'] = 'M' . $n($w / 2) . ',' . $n($top) . 'V' . $n($bottom)
                . 'M' . $n($left) . ',' . $n($h / 2) . 'H' . $n($right);
        }
        return $details;
    }

    /**
     * Everything needed to draw a brick type as an SVG symbol.
     *
     * @param \stdClass $type
     * @param string $id the id of the symbol.
     * @return array for the qtype_brickbuild/model template.
     */
    public static function get_symbol(\stdClass $type, string $id): array {
        [$fill, $edge, $shine] = self::COLOURS[$type->colour] ?? self::COLOURS['white'];
        return [
            'id' => $id,
            'body' => self::get_body_path($type),
            'studs' => self::get_studs_path($type),
            'fill' => $fill,
            'edge' => $edge,
            'shinecolour' => $shine,
        ] + self::get_detail_paths($type);
    }
}
