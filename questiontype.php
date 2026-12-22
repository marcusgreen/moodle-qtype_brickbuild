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

    /** File area holding the question audio, such as the question read aloud (itemid is the question id). */
    const FILEAREA_AUDIO = 'questionaudio';

    /** Longest side, in pixels, an uploaded picture is saved at. */
    const IMAGE_MAX_SIZE = 1200;

    /** Table holding the brick types of each question. */
    const BRICKS_TABLE = 'qtype_brickbuild_bricks';

    /** Narrowest canvas, in studs. */
    const MIN_CANVAS_WIDTH = 6;
    /** Widest canvas, in studs. */
    const MAX_CANVAS_WIDTH = 24;
    /** Default canvas width. */
    const DEFAULT_CANVAS_WIDTH = 12;
    /** Lowest canvas, in rows. */
    const MIN_CANVAS_HEIGHT = 4;
    /** Highest canvas, in rows. */
    const MAX_CANVAS_HEIGHT = 16;
    /** Default canvas height. */
    const DEFAULT_CANVAS_HEIGHT = 8;
    /** Most brick types a question can have. */
    const MAX_BRICK_TYPES = 20;

    /** @var array the brick types a new question starts with: [shape, width, height, colour, quantity]. */
    const STARTER_BRICKS = [
        ['brick', 2, 1, 'red', 0],
        ['brick', 4, 1, 'blue', 0],
        ['brick', 2, 1, 'yellow', 0],
        ['slopeleft', 2, 1, 'green', 0],
    ];

    /** The fields of a brick type, as in the form and the bricks table. */
    const BRICK_FIELDS = ['shape', 'width', 'height', 'colour', 'quantity'];

    /** The confetti for new questions, and for those from before it could be chosen. */
    const CONFETTI_DEFAULT = 'realistic';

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
            'extrahelp',
            'guide',
            'confetti',
            'confettitext',
        ];
    }

    /**
     * Whether confetti can be thrown: local_confetti, which throws it, is installed.
     *
     * @return bool
     */
    public static function confetti_available(): bool {
        return class_exists(\local_confetti\api::class);
    }

    /**
     * The choices for the canvas width.
     *
     * @return array studs => studs.
     */
    public static function get_canvas_width_options(): array {
        $range = range(self::MIN_CANVAS_WIDTH, self::MAX_CANVAS_WIDTH);
        return array_combine($range, $range);
    }

    /**
     * The choices for the canvas height.
     *
     * @return array rows => rows.
     */
    public static function get_canvas_height_options(): array {
        $range = range(self::MIN_CANVAS_HEIGHT, self::MAX_CANVAS_HEIGHT);
        return array_combine($range, $range);
    }

    /**
     * The choices for where the model must be.
     *
     * @return array mode => name.
     */
    public static function get_position_mode_options(): array {
        return [
            qtype_brickbuild_question::POSITION_ANYWHERE => get_string('positionanywhere', 'qtype_brickbuild'),
            qtype_brickbuild_question::POSITION_EXACT => get_string('positionexact', 'qtype_brickbuild'),
        ];
    }

    /**
     * The choices for the grading mode.
     *
     * @return array mode => name.
     */
    public static function get_grading_mode_options(): array {
        return [
            qtype_brickbuild_question::GRADING_PARTIAL => get_string('gradingpartial', 'qtype_brickbuild'),
            qtype_brickbuild_question::GRADING_ALL_OR_NOTHING => get_string('gradingallornothing', 'qtype_brickbuild'),
        ];
    }

    /**
     * The choices for where the picture comes from.
     *
     * @return array source => name.
     */
    public static function get_image_source_options(): array {
        return [
            qtype_brickbuild_question::IMAGE_DRAWN => get_string('imagedrawn', 'qtype_brickbuild'),
            qtype_brickbuild_question::IMAGE_UPLOADED => get_string('imageuploaded', 'qtype_brickbuild'),
        ];
    }

    /**
     * The brick types in form data, as records keyed by typeno. Rows without
     * a shape are not used. The typeno is the row number, so the answer model
     * keeps working when a row above is emptied.
     *
     * @param array $rows row number => [shape, width, height, colour, quantity], as from the form.
     * @return \stdClass[] typeno => brick type.
     */
    public static function bricks_from_form(array $rows): array {
        $types = [];
        foreach ($rows as $typeno => $row) {
            $row = (array) $row;
            if (trim((string) ($row['shape'] ?? '')) === '') {
                continue;
            }
            $type = (object) ['typeno' => (int) $typeno];
            foreach (self::BRICK_FIELDS as $field) {
                $type->$field = $row[$field] ?? '';
            }
            $types[(int) $typeno] = $type;
        }
        return self::normalise_bricks($types);
    }

    /**
     * A description of a model for the picture, e.g. "A model of 3 bricks: ...".
     *
     * @param \qtype_brickbuild\model $model
     * @param \stdClass[] $types typeno => brick type.
     * @return string
     */
    public static function describe_model(\qtype_brickbuild\model $model, array $types): string {
        $parts = [];
        foreach ($model->count_by_type() as $typeno => $count) {
            if (isset($types[$typeno])) {
                $parts[] = get_string('summarisetype', 'qtype_brickbuild', (object) [
                    'count' => $count,
                    'brick' => \qtype_brickbuild\bricks::get_label($types[$typeno]),
                ]);
            }
        }
        return get_string($model->count() === 1 ? 'imagealtdrawnone' : 'imagealtdrawn', 'qtype_brickbuild', (object) [
            'count' => $model->count(),
            'bricks' => implode('; ', $parts),
        ]);
    }

    /**
     * What is wrong with the answer model, if anything.
     *
     * @param string $value the answer model as typed.
     * @param \stdClass[] $types brick types, typeno => type.
     * @param int $width canvas width.
     * @param int $height canvas height.
     * @param bool $gravity
     * @return string|null the error, or null if the model is fine.
     */
    public static function get_answer_model_error(string $value, array $types, int $width, int $height, bool $gravity): ?string {
        $parts = array_filter(array_map('trim', explode(';', $value)), fn($part) => $part !== '');
        if (!$parts) {
            return get_string('errormodelempty', 'qtype_brickbuild');
        }
        $model = \qtype_brickbuild\model::parse($value);
        if ($model->count() !== count($parts)) {
            return get_string('errormodelunreadable', 'qtype_brickbuild');
        }
        [, $rejected] = $model->clean($types, $width, $height, $gravity);
        if ($rejected) {
            [$brick, $reason] = $rejected[0];
            return get_string('errormodel' . $reason, 'qtype_brickbuild', (object) [
                'brick' => "{$brick['type']}:{$brick['col']},{$brick['row']}",
                'type' => $brick['type'],
            ]);
        }
        return null;
    }

    /**
     * The choices for the guide on the canvas.
     *
     * @return array guide => name.
     */
    public static function get_guide_options(): array {
        return [
            qtype_brickbuild_question::GUIDE_NONE => get_string('guidenone', 'qtype_brickbuild'),
            qtype_brickbuild_question::GUIDE_OUTLINE => get_string('guideoutline', 'qtype_brickbuild'),
        ];
    }

    /**
     * Options for the draft area of the question audio.
     *
     * @return array
     */
    public static function audio_file_options(): array {
        return ['subdirs' => 0, 'maxbytes' => 0, 'maxfiles' => 1, 'accepted_types' => ['web_audio']];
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
        foreach ([self::FILEAREA_IMAGE, self::FILEAREA_AUDIO] as $filearea) {
            get_file_storage()->move_area_files_to_new_context(
                $oldcontextid,
                $newcontextid,
                'qtype_brickbuild',
                $filearea,
                $questionid
            );
        }
        $this->move_files_in_combined_feedback($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_hints($questionid, $oldcontextid, $newcontextid);
    }

    #[\Override]
    protected function delete_files($questionid, $contextid) {
        parent::delete_files($questionid, $contextid);
        get_file_storage()->delete_area_files($contextid, 'qtype_brickbuild', self::FILEAREA_IMAGE, $questionid);
        get_file_storage()->delete_area_files($contextid, 'qtype_brickbuild', self::FILEAREA_AUDIO, $questionid);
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
        return \qtype_brickbuild\hint::load_from_record($hint);
    }

    /**
     * The options of a hint, from the form (lock and next checkboxes) or from an
     * import (the options as they were stored).
     *
     * @param stdClass $formdata
     * @param int $number the hint number.
     * @param bool $withparts
     * @return string|null "lock", "next", "lock,next", or null for none.
     */
    #[\Override]
    protected function save_hint_options($formdata, $number, $withparts) {
        if (isset($formdata->hintoptions[$number])) {
            $options = \qtype_brickbuild\hint::parse_options($formdata->hintoptions[$number]);
        } else {
            $options = [];
            if (!empty($formdata->hintlockcorrect[$number])) {
                $options[] = \qtype_brickbuild\hint::LOCK;
            }
            if (!empty($formdata->hintshownext[$number])) {
                $options[] = \qtype_brickbuild\hint::NEXT;
            }
        }
        return $options ? implode(',', $options) : null;
    }

    #[\Override]
    protected function is_hint_empty_in_form_data($formdata, $number, $withparts) {
        return parent::is_hint_empty_in_form_data($formdata, $number, $withparts)
            && $this->save_hint_options($formdata, $number, $withparts) === null;
    }

    #[\Override]
    public function save_question_options($formdata) {
        global $DB;

        foreach (['gravity', 'showgrid', 'checkpartial', 'extrahelp'] as $field) {
            if (isset($formdata->$field)) {
                $formdata->$field = empty($formdata->$field) ? 0 : 1;
            }
        }

        // Questions made without the form, for example by a generator, have no confetti.
        $formdata->confetti = clean_param($formdata->confetti ?? '', PARAM_ALPHANUMEXT);
        $formdata->confettitext = core_text::substr(trim($formdata->confettitext ?? ''), 0, 255);
        if (self::confetti_available() && !\local_confetti\api::is_preset($formdata->confetti)) {
            $formdata->confetti = '';
        }

        // The guide shows where to build, so the model must be built there.
        if (!empty($formdata->guide)) {
            $formdata->guide = qtype_brickbuild_question::GUIDE_OUTLINE;
            $formdata->positionmode = qtype_brickbuild_question::POSITION_EXACT;
        }

        $types = self::bricks_from_form($formdata->bricks ?? []);
        $model = \qtype_brickbuild\model::parse($formdata->answermodel ?? '');
        $formdata->answermodel = $model->to_string();
        $uploaded = ($formdata->imagesource ?? null) == qtype_brickbuild_question::IMAGE_UPLOADED;
        if (!$uploaded && trim($formdata->imagealt ?? '') === '') {
            $formdata->imagealt = self::describe_model($model, $types);
        }

        parent::save_question_options($formdata);

        $options = $DB->get_record('qtype_brickbuild_options', ['questionid' => $formdata->id], '*', MUST_EXIST);
        $options = $this->save_combined_feedback_helper($options, $formdata, $formdata->context, true);
        $DB->update_record('qtype_brickbuild_options', $options);

        $DB->delete_records(self::BRICKS_TABLE, ['questionid' => $formdata->id]);
        foreach ($types as $type) {
            $type->questionid = $formdata->id;
            $DB->insert_record(self::BRICKS_TABLE, $type);
        }

        $this->save_hints($formdata, true);

        if (isset($formdata->questionaudio)) {
            file_save_draft_area_files(
                $formdata->questionaudio,
                $formdata->context->id,
                'qtype_brickbuild',
                self::FILEAREA_AUDIO,
                $formdata->id,
                self::audio_file_options()
            );
        }

        if (!$uploaded) {
            // A drawn picture needs no file; drop any left from an earlier upload.
            get_file_storage()->delete_area_files($formdata->context->id, 'qtype_brickbuild', self::FILEAREA_IMAGE, $formdata->id);
        } else if (isset($formdata->brickimage)) {
            file_save_draft_area_files(
                $formdata->brickimage,
                $formdata->context->id,
                'qtype_brickbuild',
                self::FILEAREA_IMAGE,
                $formdata->id,
                self::image_file_options()
            );
        }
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
        $question->extrahelp = (bool) $question->extrahelp;
        $question->guide = (int) $question->guide;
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

    /**
     * Import a brickbuild question from Moodle XML.
     *
     * Returns the same data as the edit form, with the picture in a draft
     * area, so save_question_options() saves it.
     *
     * @param array $data the question XML, as parsed by xmlize().
     * @param stdClass $question not used.
     * @param qformat_xml $format the importer.
     * @param mixed $extra not used.
     * @return stdClass|false the question data, or false if this is not a brickbuild question.
     */
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        if (!isset($data['@']['type']) || $data['@']['type'] != $this->name()) {
            return false;
        }
        $question = $format->import_headers($data);
        $question->qtype = $this->name();

        $defaults = [
            'canvaswidth' => self::DEFAULT_CANVAS_WIDTH,
            'canvasheight' => self::DEFAULT_CANVAS_HEIGHT,
            'gravity' => 1,
            'positionmode' => qtype_brickbuild_question::POSITION_ANYWHERE,
            'showgrid' => 0,
            'gradingmode' => qtype_brickbuild_question::GRADING_PARTIAL,
            'checkpartial' => 0,
            'imagesource' => qtype_brickbuild_question::IMAGE_DRAWN,
            'answermodel' => '',
            'extrahelp' => 0,
            'guide' => qtype_brickbuild_question::GUIDE_NONE,
        ];
        foreach ($defaults as $field => $default) {
            $question->$field = $format->getpath($data, ['#', $field, 0, '#'], $default);
        }
        $question->imagealt = $format->getpath($data, ['#', 'imagealt', 0, '#', 'text', 0, '#'], '', true);
        // Files from before confetti could be chosen threw it like the realistic preset.
        $question->confetti = $format->getpath($data, ['#', 'confetti', 0, '#'], self::CONFETTI_DEFAULT);
        $question->confettitext = $format->getpath($data, ['#', 'confettitext', 0, '#'], '', true);

        $question->bricks = [];
        foreach ($format->getpath($data, ['#', 'brick'], []) as $brickxml) {
            $typeno = (int) $format->getpath($brickxml, ['#', 'typeno', 0, '#'], count($question->bricks));
            foreach (self::BRICK_FIELDS as $field) {
                $question->bricks[$typeno][$field] = $format->getpath($brickxml, ['#', $field, 0, '#'], '');
            }
        }

        $filexml = $format->getpath($data, ['#', 'brickimage', 0, '#', 'file'], []);
        if ($filexml) {
            $question->brickimage = $format->import_files_as_draft($filexml);
        }
        $audioxml = $format->getpath($data, ['#', 'questionaudio', 0, '#', 'file'], []);
        if ($audioxml) {
            $question->questionaudio = $format->import_files_as_draft($audioxml);
        }

        $format->import_combined_feedback($question, $data, true);
        $format->import_hints($question, $data, true, true, $format->get_format($question->questiontextformat));

        return $question;
    }

    /**
     * Export a brickbuild question to Moodle XML, including its brick types and picture.
     *
     * @param stdClass $question the question data.
     * @param qformat_xml $format the exporter.
     * @param mixed $extra not used.
     * @return string the XML for the question type specific part.
     */
    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        $options = $question->options;
        $output = '';
        $fields = ['canvaswidth', 'canvasheight', 'gravity', 'positionmode', 'showgrid', 'gradingmode', 'checkpartial',
            'imagesource', 'answermodel', 'extrahelp', 'guide', 'confetti', 'confettitext'];
        foreach ($fields as $field) {
            $output .= "    <{$field}>" . s($options->$field) . "</{$field}>\n";
        }
        $output .= "    <imagealt>\n" . $format->writetext($options->imagealt ?? '', 3) . "    </imagealt>\n";

        foreach ($options->bricks ?? [] as $brick) {
            $output .= "    <brick>\n      <typeno>" . (int) $brick->typeno . "</typeno>\n";
            foreach (self::BRICK_FIELDS as $field) {
                $output .= "      <{$field}>" . s($brick->$field) . "</{$field}>\n";
            }
            $output .= "    </brick>\n";
        }

        $files = get_file_storage()->get_area_files($question->contextid, 'qtype_brickbuild', self::FILEAREA_IMAGE, $question->id);
        if ($image = $format->write_files($files)) {
            $output .= "    <brickimage>\n      {$image}    </brickimage>\n";
        }
        $files = get_file_storage()->get_area_files($question->contextid, 'qtype_brickbuild', self::FILEAREA_AUDIO, $question->id);
        if ($audio = $format->write_files($files)) {
            $output .= "    <questionaudio>\n      {$audio}    </questionaudio>\n";
        }

        $output .= $format->write_combined_feedback($options, $question->id, $question->contextid);
        return $output;
    }
}
