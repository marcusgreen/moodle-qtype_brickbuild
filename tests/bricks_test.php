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
        // The shapes that come with brickbuild come first; other plugins may add more after them.
        $this->assertSame(
            ['brick', 'plate', 'slopeleft', 'sloperight', 'arch', 'round', 'window'],
            array_slice(array_keys(bricks::get_shape_options()), 0, 7)
        );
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
            'no shape' => [self::type('', 2), 'errorshape'],
            'shape not installed' => [self::type('local_gone:star', 2), 'errorshapemissing'],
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

    public function test_studs(): void {
        $this->assertSame([[0, 1], [1, 1], [2, 1]], bricks::get_studs(self::type('brick', 3)));
        $this->assertSame([[0, 2], [1, 2]], bricks::get_studs(self::type('brick', 2, 2)));
        $this->assertSame([[0, 1], [1, 1], [2, 1]], bricks::get_studs(self::type('arch', 3)));
        $this->assertSame([[2, 1]], bricks::get_studs(self::type('slopeleft', 3)));
        $this->assertSame([[0, 1]], bricks::get_studs(self::type('sloperight', 3)));
        $this->assertSame([], bricks::get_studs(self::type('round', 2)));
    }

    public function test_feet(): void {
        $this->assertSame([[0, 0], [1, 0], [2, 0], [3, 0]], bricks::get_feet(self::type('brick', 4)));
        $this->assertSame([[0, 0], [3, 0]], bricks::get_feet(self::type('arch', 4)));
        $this->assertSame([[0, 0], [1, 0]], bricks::get_feet(self::type('slopeleft', 2)));
    }

    public function test_cells(): void {
        $this->assertSame([[0, 0], [0, 1], [1, 0], [1, 1]], bricks::get_cells(self::type('window', 2, 2)));
    }

    public function test_get_label(): void {
        $this->assertSame('red brick, 2 wide', bricks::get_label(self::type('brick', 2)));
        $this->assertSame('blue window, 2 wide and 3 high', bricks::get_label(self::type('window', 2, 3, 'blue')));
        $this->assertSame('green slope down to the left, 2 wide', bricks::get_label(self::type('slopeleft', 2, 1, 'green')));
    }

    public function test_body_paths(): void {
        $this->assertSame('M0,0H80V48H0Z', bricks::get_body_path(self::type('brick', 2)));
        $this->assertSame('M0,0H40V144H0Z', bricks::get_body_path(self::type('brick', 1, 3)));
        foreach (\qtype_brickbuild\shapes::get_all() as $shape) {
            [$minwidth, , $minheight] = $shape->get_sizes();
            $path = bricks::get_body_path(self::type($shape->get_key(), $minwidth, $minheight));
            $this->assertMatchesRegularExpression('~^M[-0-9.,A-Z ]+Z$~', $path, $shape->get_key());
        }
        // The arch has an opening, the round top a dome, both drawn as arcs.
        $this->assertStringContainsString('A', bricks::get_body_path(self::type('arch', 3)));
        $this->assertStringContainsString('A', bricks::get_body_path(self::type('round', 2)));
    }

    public function test_studs_path_has_a_stud_for_each_stud_column(): void {
        $this->assertSame(4, substr_count(bricks::get_studs_path(self::type('brick', 4)), 'M'));
        $this->assertSame(1, substr_count(bricks::get_studs_path(self::type('slopeleft', 3)), 'M'));
        $this->assertSame('', bricks::get_studs_path(self::type('round', 2)));
        // The stud of a slope down to the left is over its right column.
        $this->assertStringStartsWith('M88,', bricks::get_studs_path(self::type('slopeleft', 3)));
    }

    public function test_detail_paths(): void {
        $this->assertNotSame('', bricks::get_detail_paths(self::type('window', 2, 2))['glass']);
        $this->assertNotSame('', bricks::get_detail_paths(self::type('plate', 2))['lines']);
        $this->assertSame('', bricks::get_detail_paths(self::type('brick', 2))['glass']);
        $this->assertSame('', bricks::get_detail_paths(self::type('round', 2))['shine']);
    }

    public function test_get_symbol(): void {
        $symbol = bricks::get_symbol(self::type('brick', 2, 1, 'blue'), 'q1-type0');
        $this->assertSame('q1-type0', $symbol['id']);
        $this->assertSame(bricks::COLOURS['blue'][0], $symbol['fill']);
        $this->assertSame(bricks::COLOURS['blue'][1], $symbol['edge']);
        $this->assertSame('M0,0H80V48H0Z', $symbol['body']);
    }
}
