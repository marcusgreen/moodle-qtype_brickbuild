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

use qtype_brickbuild_question;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/brickbuild/tests/helper.php');

/**
 * Unit tests for the brickbuild question definition: marking a model.
 *
 * The tower answer is 0:0,0;1:0,1;0:0,2: a red 2-wide brick, a blue 4-wide
 * brick on it, and a red brick on top.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_brickbuild_question::class)]
final class question_test extends \advanced_testcase {
    /**
     * The tower question.
     *
     * @param array $overrides properties to change.
     * @return qtype_brickbuild_question
     */
    protected function make_question(array $overrides = []): qtype_brickbuild_question {
        $question = \test_question_maker::make_question('brickbuild', 'tower');
        foreach ($overrides as $field => $value) {
            $question->$field = $value;
        }
        return $question;
    }

    /**
     * A response.
     *
     * @param string $model
     * @return array
     */
    protected static function response(string $model): array {
        return [qtype_brickbuild_question::FIELD => $model];
    }

    public function test_get_expected_data(): void {
        $this->assertSame(['model' => PARAM_RAW_TRIMMED], $this->make_question()->get_expected_data());
    }

    public function test_correct_response_grades_right(): void {
        $question = $this->make_question();
        $correct = $question->get_correct_response();
        $this->assertSame(['model' => '0:0,0;1:0,1;0:0,2'], $correct);
        $this->assertEquals([1.0, \question_state::$gradedright], $question->grade_response($correct));
        $this->assertSame([3, 3], $question->get_num_parts_right($correct));
    }

    public function test_grade_anywhere_moves_the_model(): void {
        $question = $this->make_question();
        $this->assertEquals([1.0, \question_state::$gradedright], $question->grade_response(self::response('0:5,0;1:5,1;0:5,2')));
    }

    public function test_grade_exact_does_not_move_the_model(): void {
        $question = $this->make_question(['positionmode' => qtype_brickbuild_question::POSITION_EXACT]);
        $this->assertEquals([0.0, \question_state::$gradedwrong], $question->grade_response(self::response('0:5,0;1:5,1;0:5,2')));
    }

    public function test_grade_partial_for_missing_bricks(): void {
        [$fraction, $state] = $this->make_question()->grade_response(self::response('0:0,0;1:0,1'));
        $this->assertEqualsWithDelta(2 / 3, $fraction, 0.0001);
        $this->assertEquals(\question_state::$gradedpartial, $state);
    }

    public function test_grade_partial_extra_bricks_cost_marks(): void {
        $question = $this->make_question();
        $response = self::response('0:0,0;1:0,1;0:0,2;0:8,0');
        $this->assertSame([3, 3], $question->get_num_parts_right($response));
        $this->assertEqualsWithDelta(3 / 4, $question->grade_response($response)[0], 0.0001);
    }

    public function test_grade_all_or_nothing(): void {
        $question = $this->make_question(['gradingmode' => qtype_brickbuild_question::GRADING_ALL_OR_NOTHING]);
        $this->assertEquals(1.0, $question->grade_response(self::response('0:0,0;1:0,1;0:0,2'))[0]);
        $this->assertEquals(0.0, $question->grade_response(self::response('0:0,0;1:0,1'))[0]);
        $this->assertEquals(0.0, $question->grade_response(self::response('0:0,0;1:0,1;0:0,2;0:8,0'))[0]);
    }

    public function test_grade_ignores_impossible_bricks(): void {
        // A floating brick and an unknown type, as only a tampered request could send.
        $question = $this->make_question();
        $response = self::response('0:0,0;1:0,1;0:0,2;0:9,5;7:6,0');
        $this->assertEquals(1.0, $question->grade_response($response)[0]);
    }

    public function test_is_complete_response(): void {
        $question = $this->make_question();
        $this->assertFalse($question->is_complete_response([]));
        $this->assertFalse($question->is_complete_response(self::response('0:0,0;1:0,1')));
        $this->assertTrue($question->is_complete_response(self::response('0:6,0;0:8,0;0:10,0')));
        $this->assertTrue($question->is_gradable_response(self::response('0:0,0')));
        $this->assertFalse($question->is_gradable_response(self::response('0:0,5')));
    }

    public function test_is_complete_response_with_checkpartial(): void {
        $question = $this->make_question(['checkpartial' => true]);
        $this->assertFalse($question->is_complete_response([]));
        $this->assertTrue($question->is_complete_response(self::response('0:0,0')));
    }

    public function test_get_validation_error(): void {
        $question = $this->make_question();
        $this->assertSame(get_string('pleasebuild', 'qtype_brickbuild'), $question->get_validation_error([]));
        $this->assertSame(
            'Your model has 2 bricks. The model in the picture has 3.',
            $question->get_validation_error(self::response('0:0,0;1:0,1'))
        );
        $this->assertSame('', $question->get_validation_error(self::response('0:0,0;1:0,1;0:0,2')));
    }

    public function test_is_same_response_ignores_order(): void {
        $question = $this->make_question();
        $this->assertTrue($question->is_same_response(self::response('0:0,0;1:0,1'), self::response('1:0,1; 0:0,0')));
        $this->assertFalse($question->is_same_response(self::response('0:0,0'), self::response('0:2,0')));
        $this->assertTrue($question->is_same_response([], self::response('')));
    }

    public function test_summarise_response(): void {
        $question = $this->make_question();
        $this->assertNull($question->summarise_response([]));
        $this->assertSame(
            '3 bricks: 2 × red brick, 2 wide; 1 × blue brick, 4 wide',
            $question->summarise_response(self::response('0:0,0;1:0,1;0:0,2'))
        );
        $this->assertSame('One brick: 1 × red brick, 2 wide', $question->summarise_response(self::response('0:0,0')));
    }

    public function test_classify_response(): void {
        $question = $this->make_question();
        $classified = $question->classify_response(self::response('0:0,0;1:0,1'));
        $this->assertCount(3, $classified);
        $this->assertEquals(1, $classified[0]->fraction);
        $this->assertEquals(1, $classified[1]->fraction);
        $this->assertEquals(0, $classified[2]->fraction);
        $this->assertEquals(\question_classified_response::no_response(), $question->classify_response([])[0]);
    }

    public function test_clear_wrong_from_response(): void {
        $question = $this->make_question();
        // The yellow arch is wrong and is taken away.
        $response = self::response('0:0,0;1:0,1;3:6,0');
        $this->assertSame(self::response('0:0,0;1:0,1'), $question->clear_wrong_from_response($response));
        // The green slope is wrong; the top red brick is right but rests on it, so it falls too.
        $response = self::response('0:0,0;2:0,1;0:0,2');
        $this->assertSame([2, 3], $question->get_num_parts_right($response));
        $this->assertSame(self::response('0:0,0'), $question->clear_wrong_from_response($response));
    }

    public function test_compute_final_grade(): void {
        $question = $this->make_question();
        $wrong = self::response('0:0,0');
        $right = self::response('0:0,0;1:0,1;0:0,2');
        $this->assertEqualsWithDelta(1.0, $question->compute_final_grade([$right], 3), 0.0001);
        $this->assertEqualsWithDelta(1 - 0.3333333, $question->compute_final_grade([$wrong, $right], 3), 0.0001);
        $this->assertEqualsWithDelta(0.0, $question->compute_final_grade([], 3), 0.0001);
    }
}
