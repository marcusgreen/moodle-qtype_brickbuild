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
 * and quantity (0 for unlimited), as stored in qtype_brickbuild_bricks. What a
 * shape is like (its sizes, the cells it fills, its studs and feet, its drawing)
 * comes from its class in \qtype_brickbuild\shape; see \qtype_brickbuild\shapes.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bricks {
    /** Shape that comes with brickbuild: a plain brick with studs on top. */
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
     * @param string[] $keep keys of shapes to offer even if they are not installed, such as
     *      the shapes of a question being edited, so they are not changed without the teacher seeing.
     * @return array shape => name.
     */
    public static function get_shape_options(array $keep = []): array {
        $options = [];
        foreach (shapes::get_all() as $key => $shape) {
            $options[$key] = $shape->get_name();
        }
        foreach ($keep as $key) {
            if ($key !== '' && !isset($options[$key])) {
                $options[$key] = shapes::get_or_missing($key)->get_name();
            }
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
        $key = (string) ($type->shape ?? '');
        if ($key === '') {
            return 'errorshape';
        }
        $shape = shapes::get($key);
        if (!$shape) {
            return 'errorshapemissing';
        }
        if (!isset(self::COLOURS[$type->colour ?? ''])) {
            return 'errorcolour';
        }
        [$minwidth, $maxwidth, $minheight, $maxheight] = $shape->get_sizes();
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
     * The shape of a brick type, or a plain brick standing in for one that is not installed.
     *
     * @param \stdClass $type
     * @return shape\shape
     */
    public static function get_shape(\stdClass $type): shape\shape {
        return shapes::get_or_missing((string) $type->shape);
    }

    /**
     * The cells a brick of this type fills.
     *
     * @param \stdClass $type
     * @return array[] [column, row] from its bottom left.
     */
    public static function get_cells(\stdClass $type): array {
        return self::get_shape($type)->get_cells((int) $type->width, (int) $type->height);
    }

    /**
     * Where a brick above can rest: the cells just above the studs.
     *
     * @param \stdClass $type
     * @return array[] [column, row] from its bottom left.
     */
    public static function get_studs(\stdClass $type): array {
        return self::get_shape($type)->get_studs((int) $type->width, (int) $type->height);
    }

    /**
     * Where the brick rests on what is below it.
     *
     * @param \stdClass $type
     * @return array[] [column, row] from its bottom left.
     */
    public static function get_feet(\stdClass $type): array {
        return self::get_shape($type)->get_feet((int) $type->width, (int) $type->height);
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
            'shape' => self::get_shape($type)->get_label_name(),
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
        return self::get_shape($type)->get_body_path((int) $type->width, (int) $type->height);
    }

    /**
     * The studs on top of a brick, with (0, 0) at the top left of its body.
     *
     * @param \stdClass $type
     * @return string SVG path data, empty if it has no studs.
     */
    public static function get_studs_path(\stdClass $type): string {
        return self::get_shape($type)->get_studs_path((int) $type->width, (int) $type->height);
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
        return self::get_shape($type)->get_detail_paths((int) $type->width, (int) $type->height)
            + ['shine' => '', 'glass' => '', 'lines' => ''];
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
