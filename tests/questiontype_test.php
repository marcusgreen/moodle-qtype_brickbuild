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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/brickbuild/tests/helper.php');

/**
 * Unit tests for the brickbuild question type class.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_brickbuild::class)]
final class questiontype_test extends \advanced_testcase {
    /**
     * Create a tower question.
     *
     * @return \stdClass the question.
     */
    protected function create_question(): \stdClass {
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        return $generator->create_question('brickbuild', 'tower', ['category' => $category->id]);
    }

    public function test_name(): void {
        $qtype = \question_bank::get_qtype('brickbuild');
        $this->assertInstanceOf(\qtype_brickbuild::class, $qtype);
        $this->assertSame('brickbuild', $qtype->name());
    }

    public function test_random_guess_score(): void {
        $this->assertSame(0, \question_bank::get_qtype('brickbuild')->get_random_guess_score(new \stdClass()));
    }

    public function test_save_and_load(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $question = $this->create_question();

        $data = \question_bank::load_question_data($question->id);
        $this->assertSame('brickbuild', $data->qtype);
        $this->assertEquals(12, $data->options->canvaswidth);
        $this->assertEquals(8, $data->options->canvasheight);
        $this->assertEquals(1, $data->options->gravity);
        $this->assertEquals(\qtype_brickbuild_question::POSITION_ANYWHERE, $data->options->positionmode);
        $this->assertSame('A tower of three bricks', $data->options->imagealt);
        $this->assertSame('0:0,0;1:0,1;0:0,2', $data->options->answermodel);
        $this->assertSame([], $data->options->bricks);
        $this->assertCount(2, $data->hints);

        $definition = \question_bank::load_question($question->id);
        $this->assertInstanceOf(\qtype_brickbuild_question::class, $definition);
        $this->assertTrue($definition->gravity);
        $this->assertFalse($definition->checkpartial);
        $this->assertSame('0:0,0;1:0,1;0:0,2', $definition->answermodel);
    }

    public function test_load_brick_types(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $question = $this->create_question();
        foreach ([1 => 'blue', 0 => 'red'] as $typeno => $colour) {
            $DB->insert_record(\qtype_brickbuild::BRICKS_TABLE, (object) [
                'questionid' => $question->id, 'typeno' => $typeno, 'shape' => 'brick',
                'width' => 2, 'height' => 1, 'colour' => $colour, 'quantity' => 0,
            ]);
        }

        $data = \question_bank::load_question_data($question->id);
        $this->assertSame([0, 1], array_keys($data->options->bricks));
        $this->assertSame('red', $data->options->bricks[0]->colour);
        $this->assertSame('blue', \question_bank::load_question($question->id)->bricks[1]->colour);
    }

    public function test_delete_question_removes_options_and_bricks(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $question = $this->create_question();
        $DB->insert_record(\qtype_brickbuild::BRICKS_TABLE, (object) [
            'questionid' => $question->id, 'typeno' => 0, 'shape' => 'brick',
            'width' => 2, 'height' => 1, 'colour' => 'red', 'quantity' => 0,
        ]);

        question_delete_question($question->id);

        $this->assertFalse($DB->record_exists('qtype_brickbuild_options', ['questionid' => $question->id]));
        $this->assertFalse($DB->record_exists(\qtype_brickbuild::BRICKS_TABLE, ['questionid' => $question->id]));
    }
}
