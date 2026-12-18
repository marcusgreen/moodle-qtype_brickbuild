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
     * @var array colour => [fill, darker edge, lighter highlight]. Named colours
     * only, so they can be announced and told apart.
     */
    const COLOURS = [
        'red' => ['#d32f2f', '#8e1b1b', '#ef6f6f'],
        'blue' => ['#1565c0', '#0b3c78', '#5a9be0'],
        'yellow' => ['#f9c80e', '#b08a00', '#fde27a'],
        'green' => ['#2e7d32', '#1a4d1d', '#6ab26e'],
        'orange' => ['#ef6c00', '#a34800', '#f8a65a'],
        'purple' => ['#6a1b9a', '#420f60', '#a35fc6'],
        'white' => ['#f5f5f5', '#9e9e9e', '#ffffff'],
        'black' => ['#212121', '#000000', '#5c5c5c'],
        'brown' => ['#6d4c41', '#432e27', '#a1887f'],
        'pink' => ['#ec407a', '#a3204e', '#f48fb1'],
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
}
