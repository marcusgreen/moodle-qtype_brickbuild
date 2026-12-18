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
 * Unit tests for drawing brickbuild questions.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_brickbuild_renderer::class)]
final class renderer_test extends \advanced_testcase {
    /**
     * Start the tower question, save a model and render it.
     *
     * @param string $model the response.
     * @param bool $review render it as review, with correctness and the right answer.
     * @param array $overrides question properties to change.
     * @return string the HTML.
     */
    protected function render(string $model, bool $review = false, array $overrides = []): string {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/');
        $question = \test_question_maker::make_question('brickbuild', 'tower');
        foreach ($overrides as $field => $value) {
            $question->$field = $value;
        }
        $quba = \question_engine::make_questions_usage_by_activity('qtype_brickbuild', \context_system::instance());
        $quba->set_preferred_behaviour('deferredfeedback');
        $slot = $quba->add_question($question, 1);
        $quba->start_all_questions();
        if ($model !== '') {
            $quba->process_all_actions(time(), $quba->prepare_simulated_post_data([$slot => ['model' => $model]]));
        }
        $options = new \question_display_options();
        if ($review) {
            $quba->finish_all_questions();
            $options->readonly = true;
            $options->correctness = \question_display_options::VISIBLE;
            $options->rightanswer = \question_display_options::VISIBLE;
        }
        return $quba->render_question($slot, $options);
    }

    public function test_attempt_shows_picture_canvas_tray_and_field(): void {
        $html = $this->render('0:0,0;1:0,1');

        // The picture is drawn from the answer: three bricks.
        $this->assertMatchesRegularExpression('~id="[^"]*-bb-picture"~', $html);
        $this->assertStringContainsString('aria-label="A tower of three bricks"', $html);
        // The canvas has the two bricks, bottom up, with a symbol for each of the five types.
        $this->assertSame(2 + 3, substr_count($html, 'class="brickbuild-brick"'));
        $this->assertSame(10, substr_count($html, '<symbol '));
        $this->assertStringContainsString('<title>red brick, 2 wide, at column 1, row 1</title>', $html);
        $this->assertStringContainsString('<title>blue brick, 4 wide, at column 1, row 2</title>', $html);
        // The tray: the blue brick is limited to 2, one is used.
        $this->assertSame(5, substr_count($html, 'class="brickbuild-tray-brick'));
        $this->assertStringContainsString('aria-label="blue brick, 4 wide, 1 left"', $html);
        $this->assertStringContainsString('aria-label="red brick, 2 wide, as many as you like"', $html);
        // The model is in the hidden field, and the builder has its settings.
        $this->assertMatchesRegularExpression('~<input type="hidden" name="[^"]*_model" value="0:0,0;1:0,1"~', $html);
        $this->assertStringContainsString('data-config="{&quot;canvaswidth&quot;:12', $html);
        // The builder: the canvas it works on, its controls and help, and where it announces moves.
        $this->assertMatchesRegularExpression('~<svg class="brickbuild-model" id="[^"]*-bb-canvas" data-region="canvas"~', $html);
        $this->assertStringContainsString('data-action="undo"', $html);
        $this->assertStringContainsString('data-action="clear"', $html);
        $this->assertStringContainsString('-bb-keyhelp"', $html);
        $this->assertStringContainsString('data-region="announce"', $html);
        // No marks while attempting.
        $this->assertStringNotContainsString('brickbuild-mark', $html);
    }

    public function test_bricks_are_placed_from_the_bottom(): void {
        $html = $this->render('0:3,0');
        // The canvas is 8 rows of 48 below 8 units of room for studs; a brick in row 0 starts at 8 + 7 * 48.
        $this->assertStringContainsString('transform="translate(120 344)"', $html);
    }

    public function test_uploaded_picture_shown_instead_of_drawing(): void {
        global $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        $context = \context_system::instance();
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'qtype_brickbuild', 'filearea' => 'brickimage',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'photo.png',
        ], 'not really a picture');
        $html = $this->render('', false, [
            'imagesource' => \qtype_brickbuild_question::IMAGE_UPLOADED,
            'id' => 0,
            'contextid' => $context->id,
        ]);
        $this->assertMatchesRegularExpression('~<img src="[^"]*/qtype_brickbuild/brickimage/[^"]*/photo.png" alt="A tower~', $html);
        $this->assertDoesNotMatchRegularExpression('~id="[^"]*-bb-picture"~', $html);
    }

    public function test_review_marks_bricks_and_outlines_missing_ones(): void {
        // The tower moved 5 to the right, without its top brick, and a wrong yellow arch.
        $html = $this->render('0:5,0;1:5,1;3:0,0', true);

        $this->assertSame(2, substr_count($html, 'brickbuild-brick-correct'));
        $this->assertSame(1, substr_count($html, 'brickbuild-brick-incorrect'));
        // The missing red brick is outlined where it would be: column 5, row 2 (y = 8 + 5 * 48 + 2).
        $this->assertStringContainsString('<rect class="brickbuild-missing" x="202" y="250"', $html);
        // Read only: no builder, no tray, no field.
        $this->assertStringNotContainsString('data-region="canvas"', $html);
        $this->assertStringNotContainsString('data-action="undo"', $html);
        $this->assertStringNotContainsString('brickbuild-tray', $html);
        $this->assertStringNotContainsString('_model" value=', $html);
        // The right answer is drawn.
        $this->assertStringContainsString(get_string('correctanswer', 'qtype_brickbuild'), $html);
        $this->assertMatchesRegularExpression('~id="[^"]*-bb-answer"~', $html);
    }

    public function test_empty_model(): void {
        $html = $this->render('');
        $this->assertStringContainsString('aria-label="' . get_string('canvasempty', 'qtype_brickbuild') . '"', $html);
        $this->assertStringContainsString('value=""', $html);
    }

    public function test_grid_lines(): void {
        $this->assertStringNotContainsString('brickbuild-grid', $this->render(''));
        $this->assertStringContainsString('brickbuild-grid', $this->render('', false, ['showgrid' => true]));
    }
}
