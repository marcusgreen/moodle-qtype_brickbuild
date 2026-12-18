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
 * Unit tests for the brick shapes and colours.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(bricks::class)]
final class bricks_test extends \basic_testcase {
    /**
     * A brick type.
     *
     * @param string $shape
     * @param int $width
     * @param int $height
     * @param string $colour
     * @param int $quantity
     * @return \stdClass
     */
    protected static function type(
        string $shape,
        int $width,
        int $height = 1,
        string $colour = 'red',
        int $quantity = 0
    ): \stdClass {
        return (object) compact('shape', 'width', 'height', 'colour', 'quantity');
    }

    public function test_options_have_a_name_for_each_shape_and_colour(): void {
        $this->assertSame(array_keys(bricks::SIZES), array_keys(bricks::get_shape_options()));
        $this->assertSame(array_keys(bricks::COLOURS), array_keys(bricks::get_colour_options()));
        $this->assertSame('Slope down to the left', bricks::get_shape_options()['slopeleft']);
        $this->assertSame('red', bricks::get_colour_options()['red']);
    }

    /**
     * Types and the error each should give.
     *
     * @return array
     */
    public static function type_error_provider(): array {
        return [
            'brick' => [self::type('brick', 2), null],
            'tall brick' => [self::type('brick', 1, 3), null],
            'widest brick' => [self::type('brick', 8), null],
            'too wide' => [self::type('brick', 9), 'errorsize'],
            'no width' => [self::type('brick', 0), 'errorsize'],
            'too tall' => [self::type('brick', 2, 4), 'errorsize'],
            'tall plate' => [self::type('plate', 2, 2), 'errorsize'],
            'narrow slope' => [self::type('slopeleft', 1), 'errorsize'],
            'narrow arch' => [self::type('arch', 2), 'errorsize'],
            'arch' => [self::type('arch', 3), null],
            'low window' => [self::type('window', 2, 1), 'errorsize'],
            'window' => [self::type('window', 2, 2), null],
            'unknown shape' => [self::type('star', 2), 'errorshape'],
            'unknown colour' => [self::type('brick', 2, 1, 'gold'), 'errorcolour'],
            'quantity' => [self::type('brick', 2, 1, 'red', 99), null],
            'too many' => [self::type('brick', 2, 1, 'red', 100), 'errorquantity'],
            'negative quantity' => [self::type('brick', 2, 1, 'red', -1), 'errorquantity'],
        ];
    }

    /**
     * Test get_type_error().
     *
     * @param \stdClass $type
     * @param string|null $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('type_error_provider')]
    public function test_get_type_error(\stdClass $type, ?string $expected): void {
        $this->assertSame($expected, bricks::get_type_error($type));
    }

    public function test_stud_columns(): void {
        $this->assertSame([0, 1, 2], bricks::get_stud_columns(self::type('brick', 3)));
        $this->assertSame([0, 1, 2], bricks::get_stud_columns(self::type('arch', 3)));
        $this->assertSame([2], bricks::get_stud_columns(self::type('slopeleft', 3)));
        $this->assertSame([0], bricks::get_stud_columns(self::type('sloperight', 3)));
        $this->assertSame([], bricks::get_stud_columns(self::type('round', 2)));
    }

    public function test_feet_columns(): void {
        $this->assertSame([0, 1, 2, 3], bricks::get_feet_columns(self::type('brick', 4)));
        $this->assertSame([0, 3], bricks::get_feet_columns(self::type('arch', 4)));
        $this->assertSame([0, 1], bricks::get_feet_columns(self::type('slopeleft', 2)));
    }

    public function test_get_label(): void {
        $this->assertSame('red brick, 2 wide', bricks::get_label(self::type('brick', 2)));
        $this->assertSame('blue window, 2 wide and 3 high', bricks::get_label(self::type('window', 2, 3, 'blue')));
        $this->assertSame('green slope down to the left, 2 wide', bricks::get_label(self::type('slopeleft', 2, 1, 'green')));
    }
}
