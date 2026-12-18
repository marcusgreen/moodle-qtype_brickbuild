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

namespace qtype_brickbuild\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/edit_question_form.php');
require_once($CFG->dirroot . '/question/type/brickbuild/edit_brickbuild_form.php');
require_once($CFG->dirroot . '/question/type/brickbuild/tests/helper.php');

/**
 * Unit tests for the brickbuild edit form.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_brickbuild_edit_form::class)]
final class edit_form_test extends \advanced_testcase {
    /**
     * Make a form for a question in a new question bank.
     *
     * @param bool $editing make the form for an existing tower question.
     * @return array the form and the question category.
     */
    protected function get_form(bool $editing = false): array {
        global $PAGE, $USER;
        $this->setAdminUser();
        $this->resetAfterTest();

        $course = self::getDataGenerator()->create_course();
        $qbank = self::getDataGenerator()->create_module('qbank', ['course' => $course->id]);
        $bankcontext = \context_module::instance($qbank->cmid);
        $PAGE->set_url('/question/bank/editquestion/question.php');
        $PAGE->set_context($bankcontext);
        $category = question_get_default_category($bankcontext->id, true);

        $question = new \stdClass();
        if ($editing) {
            $id = self::getDataGenerator()->get_plugin_generator('core_question')
                ->create_question('brickbuild', 'tower', ['category' => $category->id])->id;
            $question = \question_bank::load_question_data($id);
        }
        $question->qtype = 'brickbuild';
        $question->contextid = $bankcontext->id;
        $question->createdby = $USER->id;
        $question->category = $category->id;
        $question->beingcopied = false;
        $question->formoptions = new \stdClass();
        $question->formoptions->canedit = true;
        $question->formoptions->canmove = true;
        $question->formoptions->cansaveasnew = false;
        $question->formoptions->movecontext = false;
        $question->formoptions->repeatelements = true;
        $question->formoptions->mustbeusable = false;

        $form = new \qtype_brickbuild_edit_form(
            new \moodle_url('/'),
            $question,
            $category,
            new \core_question\local\bank\question_edit_contexts($bankcontext)
        );
        // As the edit page does, so data_preprocessing() runs.
        $form->set_data($question);
        return [$form, $category];
    }

    /**
     * Data that passes the brickbuild validation.
     *
     * @param \stdClass $category
     * @return array
     */
    protected function get_valid_data(\stdClass $category): array {
        $formdata = (new \qtype_brickbuild_test_helper())->get_brickbuild_question_form_data_tower();
        return [
            'category' => $category->id . ',' . $category->contextid,
            'name' => 'Tower',
            'questiontext' => ['text' => 'Build this tower.', 'format' => FORMAT_HTML],
            'generalfeedback' => ['text' => '', 'format' => FORMAT_HTML],
            'defaultmark' => 1,
            'penalty' => 0.3333333,
            'bricks' => $formdata->bricks,
            'canvaswidth' => 12,
            'canvasheight' => 8,
            'gravity' => 1,
            'answermodel' => '0:0,0;1:0,1;0:0,2',
            'imagesource' => \qtype_brickbuild_question::IMAGE_DRAWN,
            'imagealt' => '',
        ];
    }

    /**
     * The brickbuild validation errors only.
     *
     * @param \qtype_brickbuild_edit_form $form
     * @param array $data
     * @return array
     */
    protected function get_errors(\qtype_brickbuild_edit_form $form, array $data): array {
        $errors = $form->validation($data, []);
        return array_filter(
            $errors,
            fn($key) => preg_match('~^(bricks\[\d+\]|canvasgroup|answermodel|brickimage|imagealt)$~', $key),
            ARRAY_FILTER_USE_KEY
        );
    }

    public function test_fields_render(): void {
        [$form] = $this->get_form();
        $html = $form->render();

        $this->assertStringContainsString('data-maxsize="' . \qtype_brickbuild::IMAGE_MAX_SIZE . '"', $html);
        $names = ['extrahelp', 'questionaudio', 'guide', 'hintlockcorrect[0]', 'hintshownext[1]',
            'bricks[0][shape]', 'bricks[3][quantity]', 'canvaswidth', 'canvasheight', 'gravity', 'positionmode',
            'showgrid', 'answermodel', 'imagesource', 'imagealt', 'gradingmode', 'checkpartial', 'correctfeedback', 'hint[0]'];
        foreach ($names as $name) {
            $this->assertStringContainsString('name="' . $name, $html, $name);
        }
        // Places for the preview: a drawing beside each brick type, and of the answer model.
        $this->assertSame(4, substr_count($html, 'data-region="brickbuild-swatch"'));
        $this->assertStringContainsString('data-region="brickbuild-modelpreview"', $html);
        // A new question starts with the four starter brick types.
        $this->assertStringNotContainsString('name="bricks[4][shape]', $html);
    }

    public function test_editing_shows_the_saved_brick_types(): void {
        [$form] = $this->get_form(true);
        $html = $form->render();
        $this->assertStringContainsString('name="bricks[4][shape]', $html);
        // Every field of each row shows what was saved, not the defaults for new rows.
        $saved = [
            1 => ['shape' => 'brick', 'width' => 4, 'height' => 1, 'colour' => 'blue', 'quantity' => 2],
            3 => ['shape' => 'arch', 'width' => 3, 'height' => 1, 'colour' => 'yellow', 'quantity' => 0],
            4 => ['shape' => 'round', 'width' => 1, 'height' => 1, 'colour' => 'white', 'quantity' => 0],
        ];
        foreach ($saved as $typeno => $fields) {
            foreach ($fields as $field => $value) {
                $this->assertSame((string) $value, $this->get_selected($html, "bricks[{$typeno}][{$field}]"), "{$typeno} {$field}");
            }
        }
    }

    /**
     * The selected value of a select in some HTML.
     *
     * @param string $html
     * @param string $name
     * @return string|null
     */
    protected function get_selected(string $html, string $name): ?string {
        $doc = new \DOMDocument();
        @$doc->loadHTML('<?xml encoding="utf-8"?>' . $html);
        foreach ($doc->getElementsByTagName('select') as $select) {
            if ($select->getAttribute('name') !== $name) {
                continue;
            }
            foreach ($select->getElementsByTagName('option') as $option) {
                if ($option->hasAttribute('selected')) {
                    return $option->getAttribute('value');
                }
            }
        }
        return null;
    }

    public function test_valid_data(): void {
        [$form, $category] = $this->get_form();
        $this->assertSame([], $this->get_errors($form, $this->get_valid_data($category)));
    }

    public function test_brick_type_errors(): void {
        [$form, $category] = $this->get_form();
        $data = $this->get_valid_data($category);
        $data['bricks'][2] = ['shape' => 'arch', 'width' => 2, 'height' => 1, 'colour' => 'red', 'quantity' => 0];
        $data['bricks'][4] = $data['bricks'][0];
        $errors = $this->get_errors($form, $data);
        $this->assertSame(get_string('errorsize', 'qtype_brickbuild'), $errors['bricks[2]']);
        $this->assertSame(get_string('errorduplicatetype', 'qtype_brickbuild', 1), $errors['bricks[4]']);
    }

    public function test_no_brick_types(): void {
        [$form, $category] = $this->get_form();
        $data = $this->get_valid_data($category);
        foreach ($data['bricks'] as $typeno => $row) {
            $data['bricks'][$typeno]['shape'] = '';
        }
        $errors = $this->get_errors($form, $data);
        $this->assertSame(get_string('errornobricks', 'qtype_brickbuild'), $errors['bricks[0]']);
    }

    /**
     * Answer models and the error each gives.
     *
     * @return array
     */
    public static function answer_model_provider(): array {
        return [
            'empty' => ['', 'errormodelempty'],
            'unreadable' => ['0:0,0;red', 'errormodelunreadable'],
            'unknown type' => ['0:0,0;9:4,0', 'errormodeltype'],
            'off the canvas' => ['1:10,0', 'errormodelbounds'],
            'overlap' => ['0:0,0;0:1,0', 'errormodeloverlap'],
            'too many' => ['1:0,0;1:4,0;1:8,0', 'errormodelquantity'],
            'floating' => ['0:0,0;0:6,1', 'errormodelsupport'],
        ];
    }

    /**
     * Test the answer model errors.
     *
     * @param string $model
     * @param string $error the name of the expected error string.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('answer_model_provider')]
    public function test_answer_model_errors(string $model, string $error): void {
        [$form, $category] = $this->get_form();
        $data = $this->get_valid_data($category);
        $data['answermodel'] = $model;
        $errors = $this->get_errors($form, $data);
        $this->assertArrayHasKey('answermodel', $errors);
        $this->assertStringStartsWith(
            substr(get_string($error, 'qtype_brickbuild', (object) ['brick' => '', 'type' => '']), 0, 9),
            $errors['answermodel']
        );
    }

    public function test_floating_model_allowed_without_gravity(): void {
        [$form, $category] = $this->get_form();
        $data = $this->get_valid_data($category);
        $data['answermodel'] = '0:0,0;0:6,1';
        $data['gravity'] = 0;
        $this->assertSame([], $this->get_errors($form, $data));
    }

    public function test_canvas_size_checked(): void {
        [$form, $category] = $this->get_form();
        $data = $this->get_valid_data($category);
        $data['canvaswidth'] = 40;
        $this->assertArrayHasKey('canvasgroup', $this->get_errors($form, $data));
    }

    public function test_uploaded_picture_needs_picture_and_description(): void {
        [$form, $category] = $this->get_form();
        $data = $this->get_valid_data($category);
        $data['imagesource'] = \qtype_brickbuild_question::IMAGE_UPLOADED;
        $data['brickimage'] = file_get_unused_draft_itemid();
        $errors = $this->get_errors($form, $data);
        $this->assertSame(get_string('errornoimage', 'qtype_brickbuild'), $errors['brickimage']);
        $this->assertSame(get_string('errornoimagealt', 'qtype_brickbuild'), $errors['imagealt']);

        $data['brickimage'] = \qtype_brickbuild_test_helper::make_draft_picture();
        $data['imagealt'] = 'A photo of a tower';
        $this->assertSame([], $this->get_errors($form, $data));
    }
}
