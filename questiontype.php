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
 * Question type class for the brickbuild question type.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/brickbuild/question.php');

/**
 * The brickbuild question type.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_brickbuild extends question_type {
    /** File area holding the uploaded picture of the model (itemid is the question id). */
    const FILEAREA_IMAGE = 'brickimage';

    /** Longest side, in pixels, an uploaded picture is saved at. */
    const IMAGE_MAX_SIZE = 1200;

    /** Table holding the brick types of each question. */
    const BRICKS_TABLE = 'qtype_brickbuild_bricks';

    #[\Override]
    public function extra_question_fields() {
        return [
            'qtype_brickbuild_options',
            'canvaswidth',
            'canvasheight',
            'gravity',
            'positionmode',
            'showgrid',
            'gradingmode',
            'checkpartial',
            'imagesource',
            'imagealt',
            'answermodel',
        ];
    }

    /**
     * Options for the draft area of the uploaded picture.
     *
     * @return array
     */
    public static function image_file_options(): array {
        return ['subdirs' => 0, 'maxbytes' => 0, 'maxfiles' => 1, 'accepted_types' => ['web_image']];
    }

    #[\Override]
    public function move_files($questionid, $oldcontextid, $newcontextid) {
        parent::move_files($questionid, $oldcontextid, $newcontextid);
        get_file_storage()->move_area_files_to_new_context(
            $oldcontextid,
            $newcontextid,
            'qtype_brickbuild',
            self::FILEAREA_IMAGE,
            $questionid
        );
        $this->move_files_in_combined_feedback($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_hints($questionid, $oldcontextid, $newcontextid);
    }

    #[\Override]
    protected function delete_files($questionid, $contextid) {
        parent::delete_files($questionid, $contextid);
        get_file_storage()->delete_area_files($contextid, 'qtype_brickbuild', self::FILEAREA_IMAGE, $questionid);
        $this->delete_files_in_combined_feedback($questionid, $contextid);
        $this->delete_files_in_hints($questionid, $contextid);
    }

    #[\Override]
    public function delete_question($questionid, $contextid) {
        global $DB;
        $DB->delete_records(self::BRICKS_TABLE, ['questionid' => $questionid]);
        parent::delete_question($questionid, $contextid);
    }

    #[\Override]
    protected function make_hint($hint) {
        return question_hint_with_parts::load_from_record($hint);
    }

    #[\Override]
    public function save_question_options($formdata) {
        global $DB;

        foreach (['gravity', 'showgrid', 'checkpartial'] as $field) {
            if (isset($formdata->$field)) {
                $formdata->$field = empty($formdata->$field) ? 0 : 1;
            }
        }

        parent::save_question_options($formdata);

        $options = $DB->get_record('qtype_brickbuild_options', ['questionid' => $formdata->id], '*', MUST_EXIST);
        $options = $this->save_combined_feedback_helper($options, $formdata, $formdata->context, true);
        $DB->update_record('qtype_brickbuild_options', $options);

        $this->save_hints($formdata, true);
    }

    #[\Override]
    public function get_question_options($question) {
        global $DB;
        // All the fields, including the combined feedback.
        $question->options = $DB->get_record('qtype_brickbuild_options', ['questionid' => $question->id], '*', MUST_EXIST);
        $question->options->bricks = [];
        foreach ($DB->get_records(self::BRICKS_TABLE, ['questionid' => $question->id], 'typeno') as $brick) {
            $question->options->bricks[(int) $brick->typeno] = $brick;
        }
        return parent::get_question_options($question);
    }

    #[\Override]
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        $question->gravity = (bool) $question->gravity;
        $question->showgrid = (bool) $question->showgrid;
        $question->checkpartial = (bool) $question->checkpartial;
        $question->bricks = self::normalise_bricks($questiondata->options->bricks ?? []);
        $this->initialise_combined_feedback($question, $questiondata, true);
    }

    /**
     * Brick types with whole numbers where they should be, keyed by typeno.
     *
     * @param \stdClass[] $bricks records from the bricks table.
     * @return \stdClass[] typeno => brick type.
     */
    public static function normalise_bricks(array $bricks): array {
        $types = [];
        foreach ($bricks as $brick) {
            $types[(int) $brick->typeno] = (object) [
                'typeno' => (int) $brick->typeno,
                'shape' => (string) $brick->shape,
                'width' => (int) $brick->width,
                'height' => (int) $brick->height,
                'colour' => (string) $brick->colour,
                'quantity' => (int) $brick->quantity,
            ];
        }
        ksort($types);
        return $types;
    }

    #[\Override]
    public function get_random_guess_score($questiondata) {
        return 0;
    }

    /**
     * For response analysis, each brick of the answer is a part that is either
     * placed or not.
     *
     * @param stdClass $questiondata
     * @return array answer brick index => [class => question_possible_response].
     */
    #[\Override]
    public function get_possible_responses($questiondata) {
        $types = self::normalise_bricks($questiondata->options->bricks ?? []);
        [$answer] = \qtype_brickbuild\model::parse($questiondata->options->answermodel)->clean(
            $types,
            (int) $questiondata->options->canvaswidth,
            (int) $questiondata->options->canvasheight,
            (bool) $questiondata->options->gravity
        );
        $responses = [];
        foreach ($answer->get_bricks() as $i => $brick) {
            $responses[$i] = [
                1 => new question_possible_response(get_string('brickplaced', 'qtype_brickbuild'), 1),
                0 => new question_possible_response(get_string('bricknotplaced', 'qtype_brickbuild'), 0),
                null => question_possible_response::no_response(),
            ];
        }
        return $responses;
    }
}
