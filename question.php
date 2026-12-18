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
 * Brickbuild question definition class.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/question/type/questionbase.php');
require_once($CFG->dirroot . '/question/type/brickbuild/questiontype.php');

/**
 * Represents a brickbuild question.
 *
 * The response is one field, "model": "type:col,row" for each brick, separated
 * by semicolons, where type is the brick type's typeno and col, row is its
 * bottom left cell (row 0 at the bottom). The answer model has the same format.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_brickbuild_question extends question_graded_automatically_with_countback {
    /** Position: the model must be in the same place as the answer. */
    const POSITION_EXACT = 0;
    /** Position: the model may be anywhere on the baseplate. */
    const POSITION_ANYWHERE = 1;

    /** Grading: a share of the mark for each correct brick. */
    const GRADING_PARTIAL = 0;
    /** Grading: full marks only when the model is exactly right. */
    const GRADING_ALL_OR_NOTHING = 1;

    /** Picture: drawn from the answer model. */
    const IMAGE_DRAWN = 0;
    /** Picture: uploaded by the teacher. */
    const IMAGE_UPLOADED = 1;

    /** Name of the response field. */
    const FIELD = 'model';

    /** @var int width of the canvas in studs. */
    public $canvaswidth;
    /** @var int height of the canvas in rows. */
    public $canvasheight;
    /** @var bool whether bricks must be supported. */
    public $gravity;
    /** @var int one of the POSITION_ constants. */
    public $positionmode;
    /** @var bool whether grid lines are drawn. */
    public $showgrid;
    /** @var int one of the GRADING_ constants. */
    public $gradingmode;
    /** @var bool whether Check marks a model that is not finished. */
    public $checkpartial;
    /** @var int one of the IMAGE_ constants. */
    public $imagesource;
    /** @var string description of the picture. */
    public $imagealt;
    /** @var string the model to build, in the response format. */
    public $answermodel;
    /** @var array brick types, typeno => stdClass with shape, width, height, colour, quantity. */
    public $bricks = [];

    /** @var string feedback for a correct response. */
    public $correctfeedback;
    /** @var int format of $correctfeedback. */
    public $correctfeedbackformat;
    /** @var string feedback for a partially correct response. */
    public $partiallycorrectfeedback;
    /** @var int format of $partiallycorrectfeedback. */
    public $partiallycorrectfeedbackformat;
    /** @var string feedback for an incorrect response. */
    public $incorrectfeedback;
    /** @var int format of $incorrectfeedback. */
    public $incorrectfeedbackformat;
    /** @var bool whether to show the number of correct bricks in the feedback. */
    public $shownumcorrect;

    /**
     * The model in a response, trimmed.
     *
     * @param array $response
     * @return string
     */
    protected function get_model(array $response): string {
        return trim((string) ($response[self::FIELD] ?? ''));
    }

    /**
     * Count the correct bricks.
     *
     * Placeholder until the model class (phase 2): the whole model counts as
     * one part, right only when it is exactly the answer.
     *
     * @param array $response
     * @return array [correct parts, number of parts].
     */
    public function get_num_parts_right(array $response) {
        return [(int) ($this->get_model($response) === trim((string) $this->answermodel)), 1];
    }

    #[\Override]
    public function get_expected_data() {
        return [self::FIELD => PARAM_RAW_TRIMMED];
    }

    #[\Override]
    public function get_correct_response() {
        return [self::FIELD => (string) $this->answermodel];
    }

    #[\Override]
    public function summarise_response(array $response) {
        $model = $this->get_model($response);
        return $model === '' ? null : $model;
    }

    #[\Override]
    public function is_complete_response(array $response) {
        return $this->get_model($response) !== '';
    }

    #[\Override]
    public function get_validation_error(array $response) {
        return $this->is_complete_response($response) ? '' : get_string('pleasebuild', 'qtype_brickbuild');
    }

    #[\Override]
    public function is_same_response(array $prevresponse, array $newresponse) {
        return question_utils::arrays_same_at_key_missing_is_blank($prevresponse, $newresponse, self::FIELD);
    }

    #[\Override]
    public function grade_response(array $response) {
        $fraction = $this->score_response($response);
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }

    /**
     * The last try scored as in grade_response(), less the question penalty
     * for each earlier try.
     *
     * @param array $responses the response for each try.
     * @param int $totaltries the most tries allowed.
     * @return float
     */
    #[\Override]
    public function compute_final_grade($responses, $totaltries) {
        if (!$responses) {
            return 0.0;
        }
        $fraction = $this->score_response(end($responses)) - $this->penalty * (count($responses) - 1);
        return max(0.0, $fraction);
    }

    /**
     * Score one response: the share of correct parts, or with all-or-nothing
     * grading, 1 only when every part is correct.
     *
     * @param array $response
     * @return float
     */
    protected function score_response(array $response): float {
        [$right, $total] = $this->get_num_parts_right($response);
        if ($this->gradingmode == self::GRADING_ALL_OR_NOTHING) {
            return $right === $total ? 1.0 : 0.0;
        }
        return $total ? $right / $total : 0.0;
    }

    #[\Override]
    public function check_file_access($qa, $options, $component, $filearea, $args, $forcedownload) {
        if ($component == 'qtype_brickbuild' && $filearea == qtype_brickbuild::FILEAREA_IMAGE) {
            return (int) ($args[0] ?? 0) === (int) $this->id;
        }
        if ($component == 'question' && in_array($filearea, ['correctfeedback', 'partiallycorrectfeedback', 'incorrectfeedback'])) {
            return $this->check_combined_feedback_file_access($qa, $options, $filearea, $args);
        }
        if ($component == 'question' && $filearea == 'hint') {
            return $this->check_hint_file_access($qa, $options, $args);
        }
        return parent::check_file_access($qa, $options, $component, $filearea, $args, $forcedownload);
    }
}
