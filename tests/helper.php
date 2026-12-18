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
        $fromform->penalty = 0.3333333;
        $fromform->hint = [
            ['text' => 'First hint', 'format' => FORMAT_HTML],
            ['text' => 'Second hint', 'format' => FORMAT_HTML],
        ];
        $fromform->hintshownumcorrect = [1, 1];
        $fromform->hintclearwrong = [0, 1];
        test_question_maker::set_standard_combined_feedback_form_data($fromform);
        return $fromform;
    }
}
