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
require_once($CFG->dirroot . '/question/format/xml/format.php');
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
     * @param array $overrides form data to change.
     * @return array the question and its category.
     */
    protected function create_question(array $overrides = []): array {
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $question = $generator->create_question('brickbuild', 'tower', ['category' => $category->id] + $overrides);
        return [$question, $category];
    }

    /**
     * Save the tower form data again over a question, with changes.
     *
     * @param \stdClass $question
     * @param \stdClass $category
     * @param array $overrides form data to change.
     */
    protected function save_again(\stdClass $question, \stdClass $category, array $overrides): void {
        $formdata = (new \qtype_brickbuild_test_helper())->get_brickbuild_question_form_data_tower();
        foreach ($overrides as $field => $value) {
            $formdata->$field = $value;
        }
        $formdata->id = $question->id;
        $formdata->context = \context::instance_by_id($category->contextid);
        \question_bank::get_qtype('brickbuild')->save_question_options($formdata);
        \question_bank::notify_question_edited($question->id);
    }

    /**
     * The names of the files in the picture file area.
     *
     * @param int $contextid
     * @param int $questionid
     * @return string[]
     */
    protected function get_picture_names(int $contextid, int $questionid): array {
        $files = get_file_storage()->get_area_files(
            $contextid,
            'qtype_brickbuild',
            \qtype_brickbuild::FILEAREA_IMAGE,
            $questionid,
            'id',
            false
        );
        return array_values(array_map(fn($file) => $file->get_filename(), $files));
    }

    /**
     * Import a question from Moodle XML into a new question bank.
     *
     * @param string $xml the XML, inside <quiz>.
     * @return array [the id of the new question, the context of its bank].
     */
    protected function import_question(string $xml): array {
        global $DB;
        $xmlfile = make_request_directory() . '/question.xml';
        file_put_contents($xmlfile, $xml);

        $course = $this->getDataGenerator()->create_course();
        $qbank = $this->getDataGenerator()->create_module('qbank', ['course' => $course->id]);
        $context = \context_module::instance($qbank->cmid);
        $importer = new \qformat_xml();
        $importer->setContexts([$context]);
        $importer->setCourse($course);
        $importer->setCategory(question_get_default_category($context->id, true));
        $importer->setFilename($xmlfile);
        $importer->setRealfilename('question.xml');
        $importer->setMatchgrades('error');
        $importer->setStoponerror(true);
        $importer->set_display_progress(false);
        $this->assertTrue($importer->importprocess());
        return [(int) $DB->get_field_sql('SELECT MAX(id) FROM {question} WHERE qtype = ?', ['brickbuild']), $context];
    }

    /**
     * Export a question to Moodle XML.
     *
     * @param int $questionid
     * @return string the XML for the question, inside <quiz>.
     */
    protected function export_question(int $questionid): string {
        $questiondata = \question_bank::load_question_data($questionid);
        $exporter = new \qformat_xml();
        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<quiz>\n" . $exporter->writequestion($questiondata) . "</quiz>\n";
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
        [$question] = $this->create_question(['answermodel' => ' 0:0,2;1:0,1; 0:0,0', 'canvaswidth' => 16]);

        $data = \question_bank::load_question_data($question->id);
        $this->assertSame('brickbuild', $data->qtype);
        $this->assertEquals(16, $data->options->canvaswidth);
        $this->assertEquals(8, $data->options->canvasheight);
        $this->assertEquals(1, $data->options->gravity);
        $this->assertEquals(\qtype_brickbuild_question::POSITION_ANYWHERE, $data->options->positionmode);
        $this->assertSame('A tower of three bricks', $data->options->imagealt);
        // Stored in canonical order.
        $this->assertSame('0:0,0;1:0,1;0:0,2', $data->options->answermodel);
        $this->assertSame([0, 1, 2, 3, 4], array_keys($data->options->bricks));
        $this->assertSame('slopeleft', $data->options->bricks[2]->shape);
        $this->assertEquals(2, $data->options->bricks[1]->quantity);
        $this->assertSame(\test_question_maker::STANDARD_OVERALL_CORRECT_FEEDBACK, $data->options->correctfeedback);
        $this->assertCount(2, $data->hints);

        $definition = \question_bank::load_question($question->id);
        $this->assertInstanceOf(\qtype_brickbuild_question::class, $definition);
        $this->assertTrue($definition->gravity);
        $this->assertSame(4, $definition->bricks[1]->width);
        $this->assertEquals([1.0, \question_state::$gradedright], $definition->grade_response($definition->get_correct_response()));
    }

    public function test_empty_brick_row_is_not_saved_and_typenos_are_kept(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $formdata = (new \qtype_brickbuild_test_helper())->get_brickbuild_question_form_data_tower();
        $bricks = $formdata->bricks;
        $bricks[2]['shape'] = '';
        [$question] = $this->create_question(['bricks' => $bricks]);

        $data = \question_bank::load_question_data($question->id);
        $this->assertSame([0, 1, 3, 4], array_keys($data->options->bricks));
        $this->assertSame('arch', $data->options->bricks[3]->shape);
    }

    public function test_save_again_replaces_brick_types(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question, $category] = $this->create_question();

        $this->save_again($question, $category, ['bricks' => [
            0 => ['shape' => 'brick', 'width' => 2, 'height' => 1, 'colour' => 'red', 'quantity' => 0],
            1 => ['shape' => 'plate', 'width' => 4, 'height' => 1, 'colour' => 'pink', 'quantity' => 3],
        ]]);

        $this->assertEquals(2, $DB->count_records(\qtype_brickbuild::BRICKS_TABLE, ['questionid' => $question->id]));
        $data = \question_bank::load_question_data($question->id);
        $this->assertSame('pink', $data->options->bricks[1]->colour);
        $this->assertEquals(1, $DB->count_records('qtype_brickbuild_options', ['questionid' => $question->id]));
    }

    public function test_description_made_for_a_drawn_picture(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question] = $this->create_question(['imagealt' => '']);
        $this->assertSame(
            'A model of 3 bricks: 2 × red brick, 2 wide; 1 × blue brick, 4 wide',
            \question_bank::load_question_data($question->id)->options->imagealt
        );
    }

    public function test_uploaded_picture_saved_and_removed_when_drawn(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question, $category] = $this->create_question([
            'imagesource' => \qtype_brickbuild_question::IMAGE_UPLOADED,
            'brickimage' => \qtype_brickbuild_test_helper::make_draft_picture(),
        ]);
        $this->assertSame(['picture.jpg'], $this->get_picture_names($category->contextid, $question->id));

        $this->save_again($question, $category, ['imagesource' => \qtype_brickbuild_question::IMAGE_DRAWN]);
        $this->assertSame([], $this->get_picture_names($category->contextid, $question->id));
    }

    public function test_move_files(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question, $category] = $this->create_question([
            'imagesource' => \qtype_brickbuild_question::IMAGE_UPLOADED,
            'brickimage' => \qtype_brickbuild_test_helper::make_draft_picture(),
        ]);
        $newcategory = $this->getDataGenerator()->get_plugin_generator('core_question')->create_question_category();

        \question_bank::get_qtype('brickbuild')->move_files($question->id, $category->contextid, $newcategory->contextid);
        $this->assertSame([], $this->get_picture_names($category->contextid, $question->id));
        $this->assertSame(['picture.jpg'], $this->get_picture_names($newcategory->contextid, $question->id));
    }

    public function test_delete_question_removes_options_bricks_and_files(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question, $category] = $this->create_question([
            'imagesource' => \qtype_brickbuild_question::IMAGE_UPLOADED,
            'brickimage' => \qtype_brickbuild_test_helper::make_draft_picture(),
        ]);

        question_delete_question($question->id);

        $this->assertFalse($DB->record_exists('qtype_brickbuild_options', ['questionid' => $question->id]));
        $this->assertFalse($DB->record_exists(\qtype_brickbuild::BRICKS_TABLE, ['questionid' => $question->id]));
        $this->assertSame([], $this->get_picture_names($category->contextid, $question->id));
    }

    public function test_get_possible_responses(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question] = $this->create_question();
        $responses = \question_bank::get_qtype('brickbuild')->get_possible_responses(
            \question_bank::load_question_data($question->id)
        );
        $this->assertCount(3, $responses);
    }

    public function test_extra_help_guide_hints_and_audio(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question, $category] = $this->create_question([
            'extrahelp' => 1,
            'guide' => \qtype_brickbuild_question::GUIDE_OUTLINE,
            'questionaudio' => \qtype_brickbuild_test_helper::make_draft_audio(),
        ]);

        $data = \question_bank::load_question_data($question->id);
        $this->assertEquals(1, $data->options->extrahelp);
        $this->assertEquals(\qtype_brickbuild_question::GUIDE_OUTLINE, $data->options->guide);
        // A guide shows where to build, so the position becomes exact.
        $this->assertEquals(\qtype_brickbuild_question::POSITION_EXACT, $data->options->positionmode);
        $this->assertSame(['next', 'lock,next'], array_values(array_map(fn($h) => $h->options, $data->hints)));

        $files = get_file_storage()->get_area_files(
            $category->contextid,
            'qtype_brickbuild',
            'questionaudio',
            $question->id,
            'id',
            false
        );
        $this->assertSame(['sound.mp3'], array_values(array_map(fn($file) => $file->get_filename(), $files)));

        $definition = \question_bank::load_question($question->id);
        $this->assertTrue($definition->extrahelp);
        $this->assertSame(\qtype_brickbuild_question::GUIDE_OUTLINE, $definition->guide);
        $this->assertInstanceOf(\qtype_brickbuild\hint::class, $definition->hints[0]);
        $this->assertFalse($definition->hints[0]->lockcorrect);
        $this->assertTrue($definition->hints[0]->shownext);
        $this->assertTrue($definition->hints[1]->lockcorrect);
        $this->assertEquals(1, $definition->hints[1]->clearwrong);
    }

    public function test_hint_with_only_picture_options_is_kept(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question] = $this->create_question([
            // A hint with no text but a picture option is kept; one with nothing at all is not.
            'hint' => [['text' => '', 'format' => FORMAT_HTML], ['text' => '', 'format' => FORMAT_HTML]],
            'hintshownumcorrect' => [0, 0],
            'hintclearwrong' => [0, 0],
            'hintlockcorrect' => [0, 0],
            'hintshownext' => [1, 0],
        ]);
        $hints = array_values(\question_bank::load_question_data($question->id)->hints);
        $this->assertCount(1, $hints);
        $this->assertSame('next', $hints[0]->options);
    }

    public function test_xml_round_trip(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question] = $this->create_question([
            'canvasheight' => 10,
            'gradingmode' => \qtype_brickbuild_question::GRADING_ALL_OR_NOTHING,
            'imagesource' => \qtype_brickbuild_question::IMAGE_UPLOADED,
            'brickimage' => \qtype_brickbuild_test_helper::make_draft_picture(),
            'questionaudio' => \qtype_brickbuild_test_helper::make_draft_audio(),
            'extrahelp' => 1,
            'confetti' => 'text',
            'confettitext' => 'Hooray',
        ]);
        $xml = $this->export_question($question->id);
        $this->assertStringContainsString('<extrahelp>1</extrahelp>', $xml);
        $this->assertStringContainsString('<questionaudio>', $xml);
        $this->assertStringContainsString('<options>lock,next</options>', $xml);
        $this->assertStringContainsString('<canvasheight>10</canvasheight>', $xml);
        $this->assertStringContainsString('<shape>slopeleft</shape>', $xml);
        $this->assertStringContainsString('<brickimage>', $xml);
        $this->assertStringContainsString('<confetti>text</confetti>', $xml);
        [$newid, $context] = $this->import_question($xml);
        $this->assertNotEquals($question->id, $newid);
        $new = \question_bank::load_question_data($newid);
        $old = \question_bank::load_question_data($question->id);
        $fields = ['canvaswidth', 'canvasheight', 'gravity', 'positionmode', 'showgrid', 'gradingmode', 'checkpartial',
            'imagesource', 'imagealt', 'answermodel', 'extrahelp', 'guide', 'confetti', 'confettitext',
            'partiallycorrectfeedback', 'shownumcorrect'];
        foreach ($fields as $field) {
            $this->assertEquals($old->options->$field, $new->options->$field, $field);
        }
        $strip = fn($bricks) => array_map(fn($b) => array_diff_key((array) $b, ['id' => 1, 'questionid' => 1]), $bricks);
        $this->assertEquals($strip($old->options->bricks), $strip($new->options->bricks));
        $this->assertCount(2, $new->hints);
        $this->assertSame(['next', 'lock,next'], array_values(array_map(fn($h) => $h->options, $new->hints)));
        $this->assertSame(['picture.jpg'], $this->get_picture_names($context->id, $newid));
        $audio = get_file_storage()->get_area_files($context->id, 'qtype_brickbuild', 'questionaudio', $newid, 'id', false);
        $this->assertCount(1, $audio);

        // A second export of the imported question gives the same XML, apart from the question id.
        $this->assertEquals(
            preg_replace('~<!-- question: \d+  -->~', '', $xml),
            preg_replace('~<!-- question: \d+  -->~', '', $this->export_question($newid))
        );
    }

    /**
     * Skip the test if local_confetti, which throws the confetti, is not installed.
     */
    protected function require_local_confetti(): void {
        if (!\qtype_brickbuild::confetti_available()) {
            $this->markTestSkipped('local_confetti is not installed.');
        }
    }

    public function test_confetti_saved(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->require_local_confetti();
        [$own] = $this->create_question(['confetti' => 'text', 'confettitext' => ' Hooray ']);
        $loaded = \question_bank::load_question($own->id);
        $this->assertSame('text', $loaded->confetti);
        $this->assertSame('Hooray', $loaded->confettitext);

        // Made without the form: no confetti.
        [$none] = $this->create_question(['confetti' => null, 'confettitext' => null]);
        $this->assertSame('', $DB->get_field('qtype_brickbuild_options', 'confetti', ['questionid' => $none->id]));
    }

    public function test_unknown_confetti_preset_is_not_saved(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->require_local_confetti();
        [$question] = $this->create_question(['confetti' => 'glitter']);
        $this->assertSame('', $DB->get_field('qtype_brickbuild_options', 'confetti', ['questionid' => $question->id]));
    }

    public function test_xml_from_before_confetti_keeps_it(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        [$question] = $this->create_question();
        $xml = preg_replace('~\s*<confetti(text)?>[^<]*</confetti(text)?>~', '', $this->export_question($question->id));
        $this->assertStringNotContainsString('<confetti', $xml);
        [$newid] = $this->import_question($xml);
        $new = \question_bank::load_question_data($newid);
        $this->assertSame(\qtype_brickbuild::CONFETTI_DEFAULT, $new->options->confetti);
        $this->assertSame('', $new->options->confettitext);
    }
}
