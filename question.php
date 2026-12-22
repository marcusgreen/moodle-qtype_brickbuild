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

use qtype_brickbuild\bricks;
use qtype_brickbuild\model;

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

    /** Guide on the canvas: none. */
    const GUIDE_NONE = 0;
    /** Guide on the canvas: a faint outline of the whole model, where it goes. */
    const GUIDE_OUTLINE = 1;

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
    /** @var bool whether the question gives extra help with building. */
    public $extrahelp = false;
    /** @var int one of the GUIDE_ constants. */
    public $guide = self::GUIDE_NONE;
    /** @var string the local_confetti preset thrown when the model is right, or '' for none. */
    public $confetti = '';
    /** @var string the text or emoji thrown by the text preset. */
    public $confettitext = '';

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

    /** @var model[] cleaned models, by the response string they came from. */
    protected $models = [];

    /**
     * The model in a response, keeping only the bricks that could be there.
     *
     * @param array $response
     * @return model
     */
    public function get_model(array $response): model {
        $value = trim((string) ($response[self::FIELD] ?? ''));
        if (!isset($this->models[$value])) {
            [$this->models[$value]] = model::parse($value)->clean(
                $this->bricks,
                (int) $this->canvaswidth,
                (int) $this->canvasheight,
                (bool) $this->gravity
            );
        }
        return $this->models[$value];
    }

    /**
     * The model to build.
     *
     * @return model
     */
    public function get_answer(): model {
        return $this->get_model([self::FIELD => (string) $this->answermodel]);
    }

    /**
     * Match the bricks in a response with the answer.
     *
     * @param array $response
     * @return array [index in the response model => index in the answer] for each correct brick.
     */
    public function match_response(array $response): array {
        return $this->get_model($response)->match(
            $this->get_answer(),
            $this->positionmode == self::POSITION_ANYWHERE,
            (bool) $this->gravity
        );
    }

    /**
     * Count the correct bricks.
     *
     * @param array $response
     * @return array [correct bricks, bricks in the answer].
     */
    public function get_num_parts_right(array $response) {
        return [count($this->match_response($response)), $this->get_answer()->count()];
    }

    #[\Override]
    public function get_expected_data() {
        return [self::FIELD => PARAM_RAW_TRIMMED];
    }

    #[\Override]
    public function get_correct_response() {
        return [self::FIELD => $this->get_answer()->to_string()];
    }

    #[\Override]
    public function summarise_response(array $response) {
        $model = $this->get_model($response);
        if (!$model->count()) {
            return null;
        }
        $parts = [];
        foreach ($model->count_by_type() as $typeno => $count) {
            $parts[] = get_string('summarisetype', 'qtype_brickbuild', (object) [
                'count' => $count,
                'brick' => bricks::get_label($this->bricks[$typeno]),
            ]);
        }
        return get_string($model->count() === 1 ? 'summariseone' : 'summarise', 'qtype_brickbuild', (object) [
            'count' => $model->count(),
            'bricks' => implode('; ', $parts),
        ]);
    }

    #[\Override]
    public function classify_response(array $response) {
        $answer = $this->get_answer();
        if (!$this->get_model($response)->count()) {
            return array_fill(0, $answer->count(), question_classified_response::no_response());
        }
        $matched = array_flip($this->match_response($response));
        $classified = [];
        for ($i = 0; $i < $answer->count(); $i++) {
            if (isset($matched[$i])) {
                $classified[$i] = new question_classified_response(1, get_string('brickplaced', 'qtype_brickbuild'), 1);
            } else {
                $classified[$i] = new question_classified_response(0, get_string('bricknotplaced', 'qtype_brickbuild'), 0);
            }
        }
        return $classified;
    }

    /**
     * A response can be graded once it has a brick in it.
     *
     * @param array $response
     * @return bool
     */
    #[\Override]
    public function is_gradable_response(array $response) {
        return $this->get_model($response)->count() > 0;
    }

    /**
     * A response is complete when it has at least as many bricks as the
     * answer, or with checkpartial, as soon as it has a brick. Complete
     * responses are marked when Check is pressed, using a try; others are not.
     *
     * @param array $response
     * @return bool
     */
    #[\Override]
    public function is_complete_response(array $response) {
        if ($this->checkpartial) {
            return $this->is_gradable_response($response);
        }
        return $this->get_model($response)->count() >= $this->get_answer()->count();
    }

    #[\Override]
    public function get_validation_error(array $response) {
        if ($this->is_complete_response($response)) {
            return '';
        }
        $placed = $this->get_model($response)->count();
        if (!$placed) {
            return get_string('pleasebuild', 'qtype_brickbuild');
        }
        return get_string('pleasefinish', 'qtype_brickbuild', (object) [
            'placed' => $placed,
            'total' => $this->get_answer()->count(),
        ]);
    }

    /**
     * Responses are the same if they make the same model, whatever order the
     * bricks were listed in.
     *
     * @param array $prevresponse
     * @param array $newresponse
     * @return bool
     */
    #[\Override]
    public function is_same_response(array $prevresponse, array $newresponse) {
        return $this->get_model($prevresponse)->to_string() === $this->get_model($newresponse)->to_string();
    }

    /**
     * Take away the bricks that are wrong, and with gravity, any left with
     * nothing under them.
     *
     * @param array $response
     * @return array
     */
    #[\Override]
    public function clear_wrong_from_response(array $response) {
        $right = $this->get_model($response)->subset(array_keys($this->match_response($response)));
        [$right] = $right->clean($this->bricks, (int) $this->canvaswidth, (int) $this->canvasheight, (bool) $this->gravity);
        $response[self::FIELD] = $right->to_string();
        return $response;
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
     * Score one response. Partial credit is the correct bricks out of the
     * bricks in the answer or in the response, whichever is more, so extra
     * bricks cost marks. All or nothing is 1 only when the response is
     * exactly the answer.
     *
     * @param array $response
     * @return float
     */
    protected function score_response(array $response): float {
        [$right, $total] = $this->get_num_parts_right($response);
        $placed = $this->get_model($response)->count();
        if ($this->gradingmode == self::GRADING_ALL_OR_NOTHING) {
            return ($right === $total && $placed === $total) ? 1.0 : 0.0;
        }
        $outof = max($total, $placed);
        return $outof ? $right / $outof : 0.0;
    }

    #[\Override]
    public function check_file_access($qa, $options, $component, $filearea, $args, $forcedownload) {
        if (
            $component == 'qtype_brickbuild'
                && in_array($filearea, [qtype_brickbuild::FILEAREA_IMAGE, qtype_brickbuild::FILEAREA_AUDIO])
        ) {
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
