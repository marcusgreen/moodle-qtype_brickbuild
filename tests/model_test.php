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
require_once($CFG->dirroot . '/question/type/brickbuild/tests/helper.php');

/**
 * Unit tests for models built from bricks.
 *
 * The brick types are from the test helper: 0 red brick 2 wide, 1 blue brick
 * 4 wide (2 in the tray), 2 green slope down to the left 2 wide, 3 yellow arch
 * 3 wide, 4 white round top 1 wide.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(model::class)]
final class model_test extends \advanced_testcase {
    /**
     * Clean a model string on a 12 x 8 canvas.
     *
     * @param string $value
     * @param bool $gravity
     * @return array [cleaned model string, reasons for the bricks left out, in order].
     */
    protected function clean(string $value, bool $gravity = true): array {
        [$model, $rejected] = model::parse($value)->clean(\qtype_brickbuild_test_helper::make_brick_types(), 12, 8, $gravity);
        return [$model->to_string(), array_map(fn($r) => $r[1], $rejected)];
    }

    public function test_parse_and_to_string_is_canonical(): void {
        $this->assertSame('0:3,0;1:0,1;0:0,2', model::parse('0:0,2; 1:0,1;0:3,0')->to_string());
        $this->assertSame(3, model::parse('0:0,2;1:0,1;0:3,0')->count());
    }

    public function test_parse_empty(): void {
        $this->assertSame(0, model::parse('')->count());
        $this->assertSame(0, model::parse(null)->count());
        $this->assertSame('', model::parse('  ')->to_string());
    }

    public function test_parse_leaves_out_malformed_parts(): void {
        $value = '0:0,0;x:1,1;0:-1,0;0:1.5,0;0:100,0;1000:0,0;0:0;<b>;0:2,0';
        $this->assertSame('0:0,0;0:2,0', model::parse($value)->to_string());
    }

    public function test_parse_stops_at_max_bricks(): void {
        $this->assertSame('0:0,0;0:2,0', model::parse('0:0,0;0:2,0;0:4,0;0:6,0', 2)->to_string());
        $this->assertSame(model::MAX_BRICKS, model::parse(str_repeat('0:0,0;', model::MAX_BRICKS + 50))->count());
    }

    public function test_count_by_type(): void {
        $this->assertSame([0 => 2, 1 => 1], model::parse('1:0,1;0:0,0;0:0,2')->count_by_type());
    }

    public function test_clean_keeps_a_good_model(): void {
        $this->assertSame(['0:0,0;1:0,1;0:0,2', []], $this->clean('0:0,0;1:0,1;0:0,2'));
    }

    public function test_clean_unknown_type(): void {
        $this->assertSame(['0:0,0', [model::REJECT_TYPE]], $this->clean('0:0,0;9:4,0'));
    }

    public function test_clean_bounds(): void {
        // The blue brick is 4 wide, so column 8 is the furthest right it fits on 12 studs.
        $this->assertSame(['1:8,0', [model::REJECT_BOUNDS]], $this->clean('1:8,0;1:9,1', false));
        $this->assertSame(['0:0,7', [model::REJECT_BOUNDS]], $this->clean('0:0,7;0:4,8', false));
    }

    public function test_clean_overlap_keeps_the_lower_brick_first(): void {
        $this->assertSame(['0:0,0', [model::REJECT_OVERLAP]], $this->clean('0:0,0;0:1,0'));
        $this->assertSame(['0:0,0', [model::REJECT_OVERLAP]], $this->clean('0:0,0;0:0,0'));
    }

    public function test_clean_quantity(): void {
        $this->assertSame(['1:0,0;1:4,0', [model::REJECT_QUANTITY]], $this->clean('1:0,0;1:4,0;1:8,0'));
    }

    public function test_clean_gravity(): void {
        // Floating.
        $this->assertSame(['0:0,0', [model::REJECT_SUPPORT]], $this->clean('0:0,0;0:4,1'));
        // Overhanging by one stud is fine.
        $this->assertSame(['0:0,0;0:1,1', []], $this->clean('0:0,0;0:1,1'));
        // Resting on a floating brick falls too.
        $this->assertSame(['', [model::REJECT_SUPPORT, model::REJECT_SUPPORT]], $this->clean('0:0,1;0:0,2'));
        // Without gravity, anything on the canvas stays.
        $this->assertSame(['0:0,0;0:4,1', []], $this->clean('0:0,0;0:4,1', false));
    }

    public function test_clean_nothing_rests_on_a_round_top(): void {
        $this->assertSame(['4:0,0', [model::REJECT_SUPPORT]], $this->clean('4:0,0;0:0,1'));
    }

    public function test_clean_slope_has_a_stud_on_its_high_end_only(): void {
        // The slope down to the left is high on its right, column 1.
        $this->assertSame(['2:0,0;0:1,1', []], $this->clean('2:0,0;0:1,1'));
        $this->assertSame(['2:2,0', [model::REJECT_SUPPORT]], $this->clean('2:2,0;0:1,1'));
    }

    public function test_clean_arch_stands_on_its_ends(): void {
        // Types: 0 a 1-wide brick, 1 a 3-wide arch.
        $types = [
            0 => (object) ['shape' => 'brick', 'width' => 1, 'height' => 1, 'colour' => 'red', 'quantity' => 0],
            1 => (object) ['shape' => 'arch', 'width' => 3, 'height' => 1, 'colour' => 'yellow', 'quantity' => 0],
        ];
        // The arch at columns 0-2 stands on columns 0 and 2.
        foreach (['0:0,0;1:0,1' => 0, '0:2,0;1:0,1' => 0, '0:1,0;1:0,1' => 1] as $value => $rejected) {
            [, $left] = model::parse($value)->clean($types, 12, 8, true);
            $this->assertCount($rejected, $left, $value);
        }
    }

    /**
     * Match a response with an answer.
     *
     * @param string $response
     * @param string $answer
     * @param bool $anywhere
     * @param bool $gravity
     * @return int the number of bricks that match.
     */
    protected function count_matches(string $response, string $answer, bool $anywhere, bool $gravity = true): int {
        return count(model::parse($response)->match(model::parse($answer), $anywhere, $gravity));
    }

    public function test_match_exact(): void {
        $answer = '0:0,0;1:0,1;0:0,2';
        $this->assertSame(3, $this->count_matches($answer, $answer, false));
        $this->assertSame(0, $this->count_matches('0:3,0;1:3,1;0:3,2', $answer, false));
        // Same place, different type.
        $this->assertSame(2, $this->count_matches('0:0,0;1:0,1;2:0,2', $answer, false));
    }

    public function test_match_anywhere_moves_sideways(): void {
        $answer = '0:0,0;1:0,1;0:0,2';
        $this->assertSame(3, $this->count_matches('0:3,0;1:3,1;0:3,2', $answer, true));
    }

    public function test_match_anywhere_with_gravity_does_not_move_up(): void {
        $this->assertSame(0, $this->count_matches('0:0,3', '0:0,0', true, true));
        $this->assertSame(1, $this->count_matches('0:0,3', '0:0,0', true, false));
    }

    public function test_match_picks_the_best_offset(): void {
        // Two of the three bricks line up when moved 5 to the left; only one at no offset.
        $this->assertSame(2, $this->count_matches('0:0,0;0:5,0;1:5,1', '0:0,0;1:0,1;0:0,2', true));
    }

    public function test_match_returns_indexes(): void {
        $response = model::parse('0:0,0;0:6,0;1:0,1');
        $answer = model::parse('0:0,0;1:0,1;0:0,2');
        // In canonical order, response bricks 0 and 2 are answer bricks 0 and 1; response brick 1 is extra.
        $this->assertSame([0 => 0, 2 => 1], $response->match($answer, false, true));
    }

    public function test_subset(): void {
        $this->assertSame('0:0,0;1:0,1', model::parse('0:0,0;0:6,0;1:0,1')->subset([0, 2])->to_string());
    }

    public function test_match_with_offset(): void {
        $answer = model::parse('0:0,0;1:0,1;0:0,2');
        $this->assertSame([[0 => 0, 1 => 1], -5, 0], model::parse('0:5,0;1:5,1')->match_with_offset($answer, true, true));
        $this->assertSame([[], 0, 0], model::parse('0:5,0;1:5,1')->match_with_offset($answer, false, true));
    }
}
