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

/**
 * Test helpers for the brickbuild question type.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/brickbuild/questiontype.php');

/**
 * Test questions for the brickbuild question type.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_brickbuild_test_helper extends question_test_helper {
    #[\Override]
    public function get_test_questions() {
        return ['tower'];
    }

    /**
     * Put the fixture picture into a new draft area of the current user.
     *
     * @return int the draft item id.
     */
    public static function make_draft_picture(): int {
        global $CFG, $USER;
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_pathname([
            'contextid' => context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'picture.jpg',
        ], $CFG->dirroot . '/question/type/brickbuild/tests/fixtures/picture.jpg');
        return $draftitemid;
    }

    /**
     * Form data for a small tower, as from the edit form. Used by the question
     * generator, e.g. the Behat step "the following questions exist" with
     * template "tower".
     *
     * @return stdClass
     */
    public function get_brickbuild_question_form_data_tower() {
        $fromform = new stdClass();
        $fromform->name = 'Brick tower';
        $fromform->questiontext = ['text' => '<p>Build this tower.</p>', 'format' => FORMAT_HTML];
        $fromform->generalfeedback = ['text' => 'It is a tower.', 'format' => FORMAT_HTML];
        $fromform->defaultmark = 1;
        $fromform->canvaswidth = 12;
        $fromform->canvasheight = 8;
        $fromform->gravity = 1;
        $fromform->positionmode = qtype_brickbuild_question::POSITION_ANYWHERE;
        $fromform->showgrid = 0;
        $fromform->gradingmode = qtype_brickbuild_question::GRADING_PARTIAL;
        $fromform->checkpartial = 0;
        $fromform->imagesource = qtype_brickbuild_question::IMAGE_DRAWN;
        $fromform->imagealt = 'A tower of three bricks';
        $fromform->answermodel = '0:0,0;1:0,1;0:0,2';
        $fromform->bricks = [];
        foreach (self::make_brick_types() as $typeno => $type) {
            foreach (qtype_brickbuild::BRICK_FIELDS as $field) {
                $fromform->bricks[$typeno][$field] = $type->$field;
            }
        }
        $fromform->penalty = 0.3333333;
        $fromform->hint = [
            ['text' => 'First hint', 'format' => FORMAT_HTML],
            ['text' => 'Second hint', 'format' => FORMAT_HTML],
        ];
        $fromform->hintshownumcorrect = [1, 1];
        $fromform->hintclearwrong = [0, 1];
        $fromform->hintlockcorrect = [0, 1];
        $fromform->hintshownext = [1, 1];
        $fromform->extrahelp = 0;
        $fromform->guide = qtype_brickbuild_question::GUIDE_NONE;
        $fromform->confetti = qtype_brickbuild::CONFETTI_DEFAULT;
        $fromform->confettitext = '';
        test_question_maker::set_standard_combined_feedback_form_data($fromform);
        return $fromform;
    }

    /**
     * Put the fixture sound into a new draft area of the current user.
     *
     * @return int the draft item id.
     */
    public static function make_draft_audio(): int {
        global $CFG, $USER;
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_pathname([
            'contextid' => context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'sound.mp3',
        ], $CFG->dirroot . '/question/type/brickbuild/tests/fixtures/sound.mp3');
        return $draftitemid;
    }

    /**
     * Brick types for unit tests: red 2-wide brick, blue 4-wide brick (2 in the
     * tray), green 2-wide slope down to the left, yellow 3-wide arch and white
     * 1-wide round top.
     *
     * @return stdClass[] typeno => brick type.
     */
    public static function make_brick_types(): array {
        $rows = [
            [0, 'brick', 2, 1, 'red', 0],
            [1, 'brick', 4, 1, 'blue', 2],
            [2, 'slopeleft', 2, 1, 'green', 0],
            [3, 'arch', 3, 1, 'yellow', 0],
            [4, 'round', 1, 1, 'white', 0],
        ];
        $types = [];
        foreach ($rows as [$typeno, $shape, $width, $height, $colour, $quantity]) {
            $types[$typeno] = (object) compact('typeno', 'shape', 'width', 'height', 'colour', 'quantity');
        }
        return $types;
    }

    /**
     * A tower question definition for unit tests: a red brick on the
     * baseplate, a blue 4-wide brick on it, and a red brick on top.
     *
     * @return qtype_brickbuild_question
     */
    public function make_brickbuild_question_tower() {
        question_bank::load_question_definition_classes('brickbuild');
        $question = new qtype_brickbuild_question();
        test_question_maker::initialise_a_question($question);
        $question->name = 'Brick tower';
        $question->questiontext = 'Build this tower.';
        $question->generalfeedback = '';
        $question->qtype = question_bank::get_qtype('brickbuild');
        $question->canvaswidth = 12;
        $question->canvasheight = 8;
        $question->gravity = true;
        $question->positionmode = qtype_brickbuild_question::POSITION_ANYWHERE;
        $question->showgrid = false;
        $question->gradingmode = qtype_brickbuild_question::GRADING_PARTIAL;
        $question->checkpartial = false;
        $question->imagesource = qtype_brickbuild_question::IMAGE_DRAWN;
        $question->imagealt = 'A tower of three bricks';
        $question->answermodel = '0:0,0;1:0,1;0:0,2';
        $question->bricks = self::make_brick_types();
        $question->confetti = qtype_brickbuild::CONFETTI_DEFAULT;
        $question->confettitext = '';
        $question->penalty = 0.3333333;
        test_question_maker::set_standard_combined_feedback_fields($question);
        return $question;
    }
}
