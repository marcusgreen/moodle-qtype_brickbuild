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

    public function test_picture_description_is_filtered_and_escaped_once(): void {
        $this->resetAfterTest();
        filter_set_global_state('multilang', TEXTFILTER_ON);
        filter_set_applies_to_strings('multilang', true);
        $alt = '<span lang="en" class="multilang">Bricks & more</span><span lang="de" class="multilang">Steine</span>';
        $html = $this->render('', false, ['imagealt' => $alt]);
        $this->assertStringContainsString('aria-label="Bricks &amp; more"', $html);
        $this->assertStringNotContainsString('Steine', $html);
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

    /**
     * Render the tower question with interactive behaviour after some steps.
     *
     * @param array $steps each [field => value] posted in turn, e.g. ['model' => ..., '-submit' => 1].
     * @param array $hints the hints of the question.
     * @return string the HTML.
     */
    protected function render_interactive(array $steps, array $hints): string {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/');
        $question = \test_question_maker::make_question('brickbuild', 'tower');
        $question->hints = $hints;
        $quba = \question_engine::make_questions_usage_by_activity('qtype_brickbuild', \context_system::instance());
        $quba->set_preferred_behaviour('interactive');
        $slot = $quba->add_question($question, 1);
        $quba->start_all_questions();
        foreach ($steps as $data) {
            $quba->process_all_actions(time(), $quba->prepare_simulated_post_data([$slot => $data]));
        }
        return $quba->render_question($slot, new \question_display_options());
    }

    public function test_tray_shows_how_many_are_left(): void {
        $html = $this->render('0:0,0;1:0,1');
        $count = '~brickbuild-tray-brick[^"]*" data-type="%d".*?data-region="count"[^>]*>(.*?)</button>~s';
        // The blue brick: 2 in the tray, 1 used. Red is unlimited.
        preg_match(sprintf($count, 1), $html, $blue);
        $this->assertStringContainsString('>×1<', $blue[1]);
        preg_match(sprintf($count, 0), $html, $red);
        $this->assertStringContainsString('>∞<', $red[1]);
        // Dots only with extra help.
        $this->assertStringNotContainsString('brickbuild-dot"', $html);
        $html = $this->render('0:0,0;1:0,1', false, ['extrahelp' => true]);
        preg_match(sprintf($count, 1), $html, $blue);
        $this->assertSame(1, substr_count($blue[1], 'brickbuild-dot"'));
    }

    public function test_guide_outlines_the_answer_on_the_canvas(): void {
        $html = $this->render('', false, ['guide' => \qtype_brickbuild_question::GUIDE_OUTLINE]);
        $this->assertSame(3, substr_count($html, 'brickbuild-outline brickbuild-guide'));
        $this->assertStringNotContainsString('brickbuild-guide', $this->render(''));
    }

    public function test_question_audio_has_a_play_button(): void {
        global $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        $context = \context_system::instance();
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'qtype_brickbuild', 'filearea' => 'questionaudio',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'question.mp3',
        ], 'not really a sound');
        $html = $this->render('', false, ['id' => 0, 'contextid' => $context->id]);
        $this->assertStringContainsString('data-action="play"', $html);
        $player = '~<audio controls preload="none" src="[^"]*/questionaudio/[^"]*/question.mp3"~';
        $this->assertMatchesRegularExpression($player, $html);
        $this->assertStringNotContainsString('data-region="audio"', $this->render(''));
    }

    public function test_too_few_bricks_shows_a_brick_counter(): void {
        $html = $this->render_interactive([['model' => '0:0,0', '-submit' => 1]], []);
        $this->assertStringContainsString(
            get_string('pleasefinish', 'qtype_brickbuild', (object) ['placed' => 1, 'total' => 3]),
            $html
        );
        $this->assertSame(3, substr_count($html, 'brickbuild-counter-brick'));
        $this->assertSame(1, substr_count($html, 'brickbuild-counter-filled'));
    }

    public function test_hint_shows_the_next_brick_and_locks_the_right_ones(): void {
        $hints = [new \qtype_brickbuild\hint(1, 'Look again.', FORMAT_HTML, true, false, true, true)];
        // Three bricks, so Check marks them: the red brick is right, the yellow arch on it and the
        // second red brick are not.
        $html = $this->render_interactive([
            ['model' => '0:0,0;3:0,1;0:6,0', '-submit' => 1],
            ['-tryagain' => 1],
        ], $hints);

        // The next brick of the answer, the blue one, is outlined where it goes.
        $this->assertSame(1, substr_count($html, 'brickbuild-outline brickbuild-next'));
        $this->assertStringContainsString('-type1"', $html);
        // The red brick is locked; the arch is not.
        $this->assertStringContainsString('&quot;locked&quot;:[&quot;0:0,0&quot;]', $html);
    }

    public function test_no_picture_hints_before_a_try_or_without_the_options(): void {
        $plain = [new \qtype_brickbuild\hint(1, 'Look again.', FORMAT_HTML, true, false, false, false)];
        $html = $this->render_interactive([
            ['model' => '0:0,0;3:0,1;0:6,0', '-submit' => 1],
            ['-tryagain' => 1],
        ], $plain);
        $this->assertStringNotContainsString('brickbuild-next', $html);
        $this->assertStringContainsString('&quot;locked&quot;:[]', $html);

        $html = $this->render_interactive([['model' => '0:0,0']], [new \qtype_brickbuild\hint(
            1,
            'x',
            FORMAT_HTML,
            true,
            false,
            true,
            true
        )]);
        $this->assertStringNotContainsString('brickbuild-next', $html);
    }

    public function test_extra_help_has_bin_show_me_and_mute(): void {
        $html = $this->render('', false, ['extrahelp' => true]);
        $this->assertStringContainsString('class="brickbuild-question brickbuild-extrahelp"', $html);
        $this->assertStringContainsString('data-region="bin"', $html);
        $this->assertStringContainsString('data-action="showme"', $html);
        $this->assertStringContainsString('data-action="mute"', $html);
        // The written help is only for screen readers.
        $this->assertStringContainsString('class="brickbuild-help visually-hidden"', $html);
        $this->assertStringContainsString('&quot;extrahelp&quot;:true', $html);
        $this->assertStringContainsString('--brickbuild-cols: 12', $html);
    }

    public function test_no_extra_help_parts_otherwise(): void {
        $html = $this->render('');
        $this->assertStringContainsString('class="brickbuild-question"', $html);
        $this->assertStringNotContainsString('data-region="bin"', $html);
        $this->assertStringNotContainsString('data-action="showme"', $html);
        $this->assertStringContainsString('class="brickbuild-help"', $html);
        $this->assertStringContainsString('&quot;extrahelp&quot;:false', $html);
    }

    /**
     * The JavaScript the page will run, after rendering.
     *
     * @return string
     */
    protected function get_page_js(): string {
        global $PAGE;
        return $PAGE->requires->get_end_code();
    }

    public function test_confetti_thrown_when_the_model_is_just_marked_right(): void {
        if (!\qtype_brickbuild::confetti_available()) {
            $this->markTestSkipped('local_confetti is not installed.');
        }
        $this->render('0:0,0;1:0,1;0:0,2', true, ['confetti' => 'text', 'confettitext' => 'Hooray']);
        $js = $this->get_page_js();
        $this->assertStringContainsString('local_confetti/confetti', $js);
        $this->assertStringContainsString('Hooray', $js);
        $this->assertStringNotContainsString('qtype_brickbuild/confetti', $js);
    }

    public function test_no_confetti_when_the_question_has_none(): void {
        $this->render('0:0,0;1:0,1;0:0,2', true, ['confetti' => '']);
        $this->assertStringNotContainsString('local_confetti/confetti', $this->get_page_js());
    }

    public function test_no_confetti_for_a_wrong_model(): void {
        $this->render('0:0,0', true, ['confetti' => 'snow']);
        $this->assertStringNotContainsString('local_confetti/confetti', $this->get_page_js());
    }
}
