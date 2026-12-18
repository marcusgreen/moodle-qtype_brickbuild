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

use qtype_brickbuild\hook\collect_shapes;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/brickbuild/tests/fixtures/stairs.php');
require_once($CFG->dirroot . '/question/type/brickbuild/tests/fixtures/ledge.php');

/**
 * Unit tests for shapes of brick, and for shapes added by other plugins with the hook.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(shapes::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(collect_shapes::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(shape\shape::class)]
final class shapes_test extends \advanced_testcase {
    #[\Override]
    protected function tearDown(): void {
        shapes::reset();
        parent::tearDown();
    }

    /**
     * Add the test shapes, as another plugin would from its db/hooks.php.
     */
    protected function add_test_shapes(): void {
        $this->redirectHook(collect_shapes::class, function (collect_shapes $hook): void {
            $hook->add_shape(new \qtype_brickbuild_test_stairs());
            $hook->add_shape(new \qtype_brickbuild_test_ledge());
        });
        shapes::reset();
    }

    /**
     * A brick type.
     *
     * @param string $shape
     * @param int $width
     * @param int $height
     * @return \stdClass
     */
    protected static function type(string $shape, int $width = 2, int $height = 2): \stdClass {
        return (object) ['shape' => $shape, 'width' => $width, 'height' => $height, 'colour' => 'red', 'quantity' => 0];
    }

    public function test_built_in_shapes(): void {
        // Only the shapes that come with brickbuild, whatever other plugins are installed.
        $this->redirectHook(collect_shapes::class, fn() => null);
        shapes::reset();
        $this->assertSame(['brick', 'plate', 'slopeleft', 'sloperight', 'arch', 'round', 'window'], array_keys(shapes::get_all()));
        $this->assertInstanceOf(shape\arch::class, shapes::get('arch'));
        $this->assertNull(shapes::get('local_test:stairs'));
    }

    public function test_hook_adds_shapes_after_the_built_in_ones(): void {
        $this->add_test_shapes();
        $this->assertSame(['brick', 'plate', 'slopeleft', 'sloperight', 'arch', 'round', 'window', 'local_test:stairs',
            'local_test:ledge'], array_keys(shapes::get_all()));
        $this->assertSame('Stairs', bricks::get_shape_options()['local_test:stairs']);
        $this->assertNull(bricks::get_type_error(self::type('local_test:stairs')));
        $this->assertSame('errorsize', bricks::get_type_error(self::type('local_test:stairs', 3)));
        $this->assertSame('red stairs, 2 wide and 2 high', bricks::get_label(self::type('local_test:stairs')));
    }

    /**
     * Keys that other plugins may not use.
     *
     * @return array
     */
    public static function bad_key_provider(): array {
        return [
            'built-in style, no component' => ['brick'],
            'capital letters' => ['Local_test:Star'],
            'space' => ['local_test:big star'],
            'too long' => ['local_test:' . str_repeat('a', 100)],
        ];
    }

    /**
     * Test that bad keys are refused.
     *
     * @param string $key
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('bad_key_provider')]
    public function test_hook_refuses_bad_keys(string $key): void {
        $shape = new class ($key) extends \qtype_brickbuild_test_stairs {
            /**
             * A shape with any key.
             *
             * @param string $key
             */
            public function __construct(
                /** @var string the key */
                private string $key
            ) {
            }

            #[\Override]
            public function get_key(): string {
                return $this->key;
            }
        };
        $this->expectException(\coding_exception::class);
        (new collect_shapes())->add_shape($shape);
    }

    public function test_hook_refuses_the_same_key_twice(): void {
        $hook = new collect_shapes();
        $hook->add_shape(new \qtype_brickbuild_test_stairs());
        $this->expectException(\coding_exception::class);
        $hook->add_shape(new \qtype_brickbuild_test_stairs());
    }

    public function test_shape_that_is_not_installed_stands_in_as_a_plain_brick(): void {
        $type = self::type('local_gone:star', 2, 1);
        $this->assertSame('errorshapemissing', bricks::get_type_error($type));
        $this->assertSame([[0, 0], [1, 0]], bricks::get_cells($type));
        $this->assertSame([[0, 1], [1, 1]], bricks::get_studs($type));
        $this->assertSame('M0,0H80V48H0Z', bricks::get_body_path($type));
        $this->assertSame('red brick of an unknown shape, 2 wide', bricks::get_label($type));
        // The question form keeps it, so saving does not change it unseen.
        $this->assertSame('Unknown shape (local_gone:star)', bricks::get_shape_options(['local_gone:star'])['local_gone:star']);
    }

    public function test_cells_studs_and_feet_follow_the_shape(): void {
        $this->add_test_shapes();
        $stairs = self::type('local_test:stairs');
        $this->assertSame([[0, 0], [1, 0], [1, 1]], bricks::get_cells($stairs));
        // A stud on each column, on top of its highest cell.
        $this->assertSame([[0, 1], [1, 2]], bricks::get_studs($stairs));
        $this->assertSame([[0, 0], [1, 0]], bricks::get_feet($stairs));
        // The ledge's right foot is under its overhang, in its top row.
        $this->assertSame([[0, 0], [1, 1]], bricks::get_feet(self::type('local_test:ledge')));
        // Studs are drawn at their own heights: the left one a row lower than the right.
        $this->assertStringStartsWith('M8,49', bricks::get_studs_path($stairs));
    }

    public function test_model_uses_the_cells_of_a_shape(): void {
        $this->add_test_shapes();
        $types = [0 => self::type('local_test:stairs'), 1 => self::type('brick', 1, 1)];
        foreach ($types as $typeno => $type) {
            $type->typeno = $typeno;
        }
        // The stairs leave the cell above their step empty, so a 1-wide brick fits there,
        // resting on the step's stud.
        [$model, $rejected] = model::parse('0:0,0;1:0,1')->clean($types, 6, 4, true);
        $this->assertSame('0:0,0;1:0,1', $model->to_string());
        $this->assertSame([], $rejected);
        // The top of the right column is filled, so a brick cannot go there.
        [, $rejected] = model::parse('0:0,0;1:1,1')->clean($types, 6, 4, true);
        $this->assertSame(model::REJECT_OVERLAP, $rejected[0][1]);
    }

    public function test_support_does_not_depend_on_the_order_of_bricks(): void {
        $this->add_test_shapes();
        $types = [0 => self::type('local_test:ledge'), 1 => self::type('brick', 1, 1)];
        // A tower of 1-wide bricks in column 1, and a ledge at row 2 whose overhang rests on the top of it.
        // The ledge comes before the top brick of the tower in the list, and stands only on that brick.
        [$model, $rejected] = model::parse('1:1,0;1:1,1;1:1,2;0:0,2')->clean($types, 6, 6, true);
        $this->assertSame([], $rejected);
        $this->assertSame(4, $model->count());
        // Without the tower, the ledge does not rest on anything.
        [, $rejected] = model::parse('0:0,2')->clean($types, 6, 6, true);
        $this->assertSame(model::REJECT_SUPPORT, $rejected[0][1]);
    }
}
