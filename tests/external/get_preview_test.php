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

namespace qtype_brickbuild\external;

use core_external\external_api;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/brickbuild/tests/helper.php');

/**
 * Tests for the web service behind the preview in the question form.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(get_preview::class)]
final class get_preview_test extends \core_external\tests\externallib_testcase {
    /**
     * Call the web service as it is called from the page.
     *
     * @param int $contextid
     * @param array $bricks brick type rows, as the form sends them.
     * @param string $answermodel
     * @param array $canvas [width, height, gravity].
     * @return array
     */
    protected function call(int $contextid, array $bricks, string $answermodel, array $canvas = [12, 8, true]): array {
        $result = get_preview::execute($contextid, $bricks, $canvas[0], $canvas[1], $canvas[2], $answermodel);
        return external_api::clean_returnvalue(get_preview::execute_returns(), $result);
    }

    /**
     * The test helper's brick types, as the form sends them.
     *
     * @return array
     */
    protected static function bricks(): array {
        return array_values(array_map(fn($type) => (array) $type, \qtype_brickbuild_test_helper::make_brick_types()));
    }

    /**
     * A course with a user in a role, logged in.
     *
     * @param string $role
     * @return \context the course context.
     */
    protected function set_up_user(string $role = 'editingteacher'): \context {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_and_enrol($course, $role);
        $this->setUser($user);
        return \context_course::instance($course->id);
    }

    public function test_preview_of_bricks_and_model(): void {
        $context = $this->set_up_user();
        $result = $this->call($context->id, self::bricks(), '0:0,0;1:0,1;0:0,2');

        $this->assertCount(5, $result['bricks']);
        $this->assertSame([0, 1, 2, 3, 4], array_column($result['bricks'], 'typeno'));
        $this->assertStringContainsString('<svg class="brickbuild-swatch"', $result['bricks'][0]['html']);
        $this->assertStringContainsString('aria-label="red brick, 2 wide"', $result['bricks'][0]['html']);
        $this->assertSame('', $result['bricks'][0]['error']);

        // The model is drawn with its three bricks and described.
        $this->assertSame(3, substr_count($result['model'], 'class="brickbuild-brick"'));
        $this->assertStringContainsString(
            'aria-label="A model of 3 bricks: 2 × red brick, 2 wide; 1 × blue brick, 4 wide"',
            $result['model']
        );
        $this->assertSame('', $result['modelerror']);

        // The builder: the canvas it works on, the tray with the blue brick's limit of 2, one used, and its settings.
        $this->assertStringContainsString('data-region="canvas"', $result['model']);
        $this->assertSame(5, substr_count($result['tray'], 'class="brickbuild-tray-brick'));
        $this->assertStringContainsString('aria-label="blue brick, 4 wide, 1 left"', $result['tray']);
        $config = json_decode($result['config'], true);
        $this->assertSame(12, $config['canvaswidth']);
        $this->assertSame('brickbuild-preview-type1', $config['types'][1]['symbol']);
        $this->assertSame([[1, 1]], $config['types'][2]['studs']);
        $this->assertSame([[0, 0], [1, 0]], $config['types'][2]['cells']);
        // Teachers build with the ordinary builder, even when students get extra help.
        $this->assertFalse($config['extrahelp']);
    }

    public function test_bad_brick_type_is_explained_and_not_used(): void {
        $context = $this->set_up_user();
        $bricks = self::bricks();
        $bricks[1]['width'] = 9;
        $result = $this->call($context->id, $bricks, '0:0,0;1:0,1');

        $this->assertSame('', $result['bricks'][1]['html']);
        $this->assertSame(get_string('errorsize', 'qtype_brickbuild'), $result['bricks'][1]['error']);
        // The answer uses the bad type, so that brick is left out and the error says why.
        $this->assertSame(1, substr_count($result['model'], 'class="brickbuild-brick"'));
        $this->assertStringContainsString('1:0,1', $result['modelerror']);
    }

    public function test_model_errors(): void {
        $context = $this->set_up_user();
        $this->assertSame(
            get_string('errormodelempty', 'qtype_brickbuild'),
            $this->call($context->id, self::bricks(), '')['modelerror']
        );
        $this->assertSame(
            get_string('errormodelunreadable', 'qtype_brickbuild'),
            $this->call($context->id, self::bricks(), '0:0,0;red')['modelerror']
        );
        // A floating brick: the one on the baseplate is still drawn.
        $result = $this->call($context->id, self::bricks(), '0:0,0;0:6,3');
        $this->assertStringContainsString('0:6,3', $result['modelerror']);
        $this->assertSame(1, substr_count($result['model'], 'class="brickbuild-brick"'));
        // Without gravity it can float.
        $result = $this->call($context->id, self::bricks(), '0:0,0;0:6,3', [12, 8, false]);
        $this->assertSame('', $result['modelerror']);
    }

    public function test_bad_canvas_size(): void {
        $context = $this->set_up_user();
        $result = $this->call($context->id, self::bricks(), '0:0,0', [40, 8, true]);
        $this->assertSame('', $result['model']);
        $this->assertSame('', $result['tray'] . $result['config']);
        $this->assertSame(get_string('errorcanvas', 'qtype_brickbuild'), $result['modelerror']);
        $this->assertCount(5, $result['bricks']);
    }

    public function test_bad_shape_and_colour_are_not_drawn(): void {
        $context = $this->set_up_user();
        $bricks = [
            ['typeno' => 0, 'shape' => 'local_gone:star', 'width' => 2, 'height' => 1, 'colour' => 'red', 'quantity' => 0],
            ['typeno' => 1, 'shape' => 'brick', 'width' => 2, 'height' => 1, 'colour' => 'gold', 'quantity' => 0],
        ];
        $result = $this->call($context->id, $bricks, '');
        $this->assertSame(get_string('errorshapemissing', 'qtype_brickbuild'), $result['bricks'][0]['error']);
        $this->assertSame(get_string('errorcolour', 'qtype_brickbuild'), $result['bricks'][1]['error']);
        $this->assertSame('', $result['bricks'][0]['html'] . $result['bricks'][1]['html']);
    }

    public function test_students_cannot_use_it(): void {
        $context = $this->set_up_user('student');
        $this->expectException(\required_capability_exception::class);
        $this->call($context->id, self::bricks(), '0:0,0');
    }
}
