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
 * Editing form for the brickbuild question type.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/question/type/brickbuild/questiontype.php');

\local_imageeditor\imageeditor::register_form_element();

use qtype_brickbuild\bricks;

/**
 * Brickbuild editing form: the brick types, the canvas, the answer model, the
 * picture and how the model is graded.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_brickbuild_edit_form extends question_edit_form {
    /** Brick type rows to add at a time. */
    const ADD_BRICK_ROWS = 2;

    #[\Override]
    protected function definition_inner($mform) {
        global $PAGE;

        $mform->addElement('header', 'helpheader', get_string('helpheader', 'qtype_brickbuild'));
        $mform->setExpanded('helpheader');
        $mform->addElement('advcheckbox', 'extrahelp', get_string('extrahelp', 'qtype_brickbuild'));
        $mform->setDefault('extrahelp', (int) get_config('qtype_brickbuild', 'extrahelp'));
        $mform->addHelpButton('extrahelp', 'extrahelp', 'qtype_brickbuild');
        $mform->addElement(
            'filemanager',
            'questionaudio',
            get_string('questionaudio', 'qtype_brickbuild'),
            null,
            qtype_brickbuild::audio_file_options()
        );
        $mform->addHelpButton('questionaudio', 'questionaudio', 'qtype_brickbuild');
        $mform->addElement('select', 'guide', get_string('guide', 'qtype_brickbuild'), qtype_brickbuild::get_guide_options());
        $mform->addHelpButton('guide', 'guide', 'qtype_brickbuild');
        // With a guide the model is built where the guide shows, so the position is exact.
        $mform->disabledIf('positionmode', 'guide', 'neq', qtype_brickbuild_question::GUIDE_NONE);

        $this->definition_bricks($mform);

        $mform->addElement('header', 'canvasheader', get_string('canvasheader', 'qtype_brickbuild'));
        $mform->setExpanded('canvasheader');
        $mform->addGroup([
            $mform->createElement(
                'select',
                'canvaswidth',
                get_string('canvaswidth', 'qtype_brickbuild'),
                qtype_brickbuild::get_canvas_width_options()
            ),
            $mform->createElement('static', 'by', '', get_string('widthbyheight', 'qtype_brickbuild')),
            $mform->createElement(
                'select',
                'canvasheight',
                get_string('canvasheight', 'qtype_brickbuild'),
                qtype_brickbuild::get_canvas_height_options()
            ),
        ], 'canvasgroup', get_string('canvassize', 'qtype_brickbuild'), ' ', false);
        $mform->setDefault('canvaswidth', qtype_brickbuild::DEFAULT_CANVAS_WIDTH);
        $mform->setDefault('canvasheight', qtype_brickbuild::DEFAULT_CANVAS_HEIGHT);
        $mform->addHelpButton('canvasgroup', 'canvassize', 'qtype_brickbuild');

        $mform->addElement('advcheckbox', 'gravity', get_string('gravity', 'qtype_brickbuild'));
        $mform->setDefault('gravity', 1);
        $mform->addHelpButton('gravity', 'gravity', 'qtype_brickbuild');

        $mform->addElement(
            'select',
            'positionmode',
            get_string('positionmode', 'qtype_brickbuild'),
            qtype_brickbuild::get_position_mode_options()
        );
        $mform->setDefault('positionmode', qtype_brickbuild_question::POSITION_ANYWHERE);
        $mform->addHelpButton('positionmode', 'positionmode', 'qtype_brickbuild');

        $mform->addElement('advcheckbox', 'showgrid', get_string('showgrid', 'qtype_brickbuild'));

        // Filled by the builder in the preview below; it can also be typed, and must be without JavaScript.
        $mform->addElement('textarea', 'answermodel', get_string('answermodel', 'qtype_brickbuild'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('answermodel', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('answermodel', 'answermodel', 'qtype_brickbuild');

        // The preview is drawn by JavaScript, from the same code as the question.
        $mform->addElement(
            'static',
            'modelpreview',
            get_string('modelpreview', 'qtype_brickbuild'),
            html_writer::div(
                get_string('previewnojs', 'qtype_brickbuild'),
                'brickbuild-model-preview',
                ['data-region' => 'brickbuild-modelpreview']
            )
        );
        $mform->addHelpButton('modelpreview', 'modelpreview', 'qtype_brickbuild');
        $PAGE->requires->js_call_amd('qtype_brickbuild/preview', 'init', [$this->context->id]);

        $mform->addElement('header', 'imageheader', get_string('imageheader', 'qtype_brickbuild'));
        $mform->setExpanded('imageheader');
        $mform->addElement(
            'select',
            'imagesource',
            get_string('imagesource', 'qtype_brickbuild'),
            qtype_brickbuild::get_image_source_options()
        );
        $mform->addHelpButton('imagesource', 'imagesource', 'qtype_brickbuild');
        $mform->addElement(
            \local_imageeditor\imageeditor::ELEMENT_TYPE,
            'brickimage',
            get_string('brickimage', 'qtype_brickbuild'),
            null,
            [
                'component' => 'qtype_brickbuild',
                'filearea' => qtype_brickbuild::FILEAREA_IMAGE,
                'contextid' => $this->context->id,
                'maxsize' => qtype_brickbuild::IMAGE_MAX_SIZE,
            ]
        );
        $mform->addHelpButton('brickimage', 'brickimage', 'qtype_brickbuild');
        $mform->hideIf('brickimage', 'imagesource', 'neq', qtype_brickbuild_question::IMAGE_UPLOADED);

        $mform->addElement('textarea', 'imagealt', get_string('imagealt', 'qtype_brickbuild'), ['rows' => 2, 'cols' => 60]);
        $mform->setType('imagealt', PARAM_TEXT);
        $mform->addHelpButton('imagealt', 'imagealt', 'qtype_brickbuild');

        $mform->addElement('header', 'gradingheader', get_string('gradingheader', 'qtype_brickbuild'));
        $mform->addElement(
            'select',
            'gradingmode',
            get_string('gradingmode', 'qtype_brickbuild'),
            qtype_brickbuild::get_grading_mode_options()
        );
        $mform->addHelpButton('gradingmode', 'gradingmode', 'qtype_brickbuild');
        $mform->addElement('advcheckbox', 'checkpartial', get_string('checkpartial', 'qtype_brickbuild'));
        $mform->addHelpButton('checkpartial', 'checkpartial', 'qtype_brickbuild');
        $this->definition_confetti($mform);

        $this->add_combined_feedback_fields(true);
        $this->add_interactive_settings(true, true);
    }

    /**
     * The confetti thrown when the model is right, with a preview. Only
     * offered when local_confetti, which throws it, is installed. Otherwise
     * the saved choice is kept, so it is not lost if local_confetti is
     * removed for a while.
     *
     * @param MoodleQuickForm $mform
     */
    protected function definition_confetti($mform): void {
        if (!qtype_brickbuild::confetti_available()) {
            $mform->addElement('hidden', 'confetti', '');
            $mform->setType('confetti', PARAM_ALPHANUMEXT);
            $mform->addElement('hidden', 'confettitext', '');
            $mform->setType('confettitext', PARAM_TEXT);
            return;
        }
        $api = \local_confetti\api::class;

        $options = ['' => get_string('confettinone', 'qtype_brickbuild')] + $api::get_presets();
        $mform->addElement('select', 'confetti', get_string('confetti', 'qtype_brickbuild'), $options);
        $mform->addHelpButton('confetti', 'confetti', 'qtype_brickbuild');
        $mform->setDefault('confetti', qtype_brickbuild::CONFETTI_DEFAULT);

        $mform->addElement('text', 'confettitext', get_string('confettitext', 'qtype_brickbuild'), ['size' => 10]);
        $mform->setType('confettitext', PARAM_TEXT);
        $mform->addHelpButton('confettitext', 'confettitext', 'qtype_brickbuild');
        $mform->hideIf('confettitext', 'confetti', 'neq', 'text');

        $button = $api::get_preview_button('confetti', 'confettitext', 'id_confettipreview');
        $mform->addElement('static', 'confettipreview', '', $button);
        $mform->hideIf('confettipreview', 'confetti', 'eq', '');
    }

    /**
     * Add the repeated rows of brick types.
     *
     * @param MoodleQuickForm $mform
     */
    protected function definition_bricks($mform) {
        $mform->addElement('header', 'bricksheader', get_string('bricksheader', 'qtype_brickbuild'));
        $mform->setExpanded('bricksheader');

        $widths = range(1, bricks::MAX_WIDTH);
        $heights = range(1, bricks::MAX_HEIGHT);
        $quantities = [0 => get_string('unlimited', 'qtype_brickbuild')] + array_combine(range(1, 20), range(1, 20));
        $group = [
            $mform->createElement(
                'select',
                'shape',
                get_string('shape', 'qtype_brickbuild'),
                // Shapes of this question that are not installed are kept, so saving does not change them unseen.
                ['' => get_string('noshape', 'qtype_brickbuild')] + bricks::get_shape_options(
                    array_column((array) ($this->question->options->bricks ?? []), 'shape')
                )
            ),
            $mform->createElement(
                'select',
                'width',
                get_string('brickwidth', 'qtype_brickbuild'),
                array_combine($widths, $widths)
            ),
            $mform->createElement(
                'select',
                'height',
                get_string('brickheight', 'qtype_brickbuild'),
                array_combine($heights, $heights)
            ),
            $mform->createElement('select', 'colour', get_string('colour', 'qtype_brickbuild'), bricks::get_colour_options()),
            $mform->createElement('select', 'quantity', get_string('quantity', 'qtype_brickbuild'), $quantities),
            // Filled with a drawing of the brick by the preview JavaScript.
            $mform->createElement('static', 'swatch', '', html_writer::span(
                '',
                'brickbuild-swatch-region',
                ['data-region' => 'brickbuild-swatch']
            )),
        ];
        $repeated = [$mform->createElement('group', 'bricks', get_string('bricktypex', 'qtype_brickbuild'), $group, ' ', true)];

        $rows = count(qtype_brickbuild::STARTER_BRICKS);
        if (!empty($this->question->options->bricks)) {
            $rows = max(array_keys($this->question->options->bricks)) + 1;
        }
        // No defaults here: a default set for each repeated element wins over the
        // saved values given to set_data(). New rows start on the first option of each select.
        $repeatedoptions = [];
        $this->repeat_elements(
            $repeated,
            $rows,
            $repeatedoptions,
            'nobricks',
            'addbricks',
            self::ADD_BRICK_ROWS,
            get_string('addbricks', 'qtype_brickbuild', self::ADD_BRICK_ROWS),
            true
        );
        $mform->addHelpButton('bricks[0]', 'bricktype', 'qtype_brickbuild');
    }

    /**
     * The hint fields, with two that help children who cannot read the hint:
     * lock the bricks that are right, and outline the next brick.
     *
     * @param bool $withclearwrong
     * @param bool $withshownumpartscorrect
     * @return array [repeated elements, repeated options].
     */
    #[\Override]
    protected function get_hint_fields($withclearwrong = false, $withshownumpartscorrect = false) {
        [$repeated, $repeatedoptions] = parent::get_hint_fields($withclearwrong, $withshownumpartscorrect);
        $mform = $this->_form;
        $repeated[] = $mform->createElement('group', 'hintpictures', get_string('hintpictures', 'qtype_brickbuild'), [
            $mform->createElement('advcheckbox', 'hintlockcorrect', '', get_string('hintlockcorrect', 'qtype_brickbuild')),
            $mform->createElement('advcheckbox', 'hintshownext', '', get_string('hintshownext', 'qtype_brickbuild')),
        ], null, false);
        return [$repeated, $repeatedoptions];
    }

    #[\Override]
    protected function data_preprocessing_hints($question, $withclearwrong = false, $withshownumpartscorrect = false) {
        $question = parent::data_preprocessing_hints($question, $withclearwrong, $withshownumpartscorrect);
        foreach (array_values($question->hints ?? []) as $key => $hint) {
            $options = \qtype_brickbuild\hint::parse_options($hint->options ?? '');
            $question->hintlockcorrect[$key] = (int) in_array(\qtype_brickbuild\hint::LOCK, $options);
            $question->hintshownext[$key] = (int) in_array(\qtype_brickbuild\hint::NEXT, $options);
        }
        return $question;
    }

    #[\Override]
    protected function data_preprocessing($question) {
        $question = parent::data_preprocessing($question);
        $question = $this->data_preprocessing_combined_feedback($question, true);
        $question = $this->data_preprocessing_hints($question, true, true);

        $question->bricks = [];
        if (!empty($question->options->bricks)) {
            foreach ($question->options->bricks as $typeno => $brick) {
                foreach (qtype_brickbuild::BRICK_FIELDS as $field) {
                    $question->bricks[$typeno][$field] = $brick->$field;
                }
            }
        } else if (empty($question->id)) {
            foreach (qtype_brickbuild::STARTER_BRICKS as $typeno => $values) {
                $question->bricks[$typeno] = array_combine(qtype_brickbuild::BRICK_FIELDS, $values);
            }
        }

        $draftitemid = file_get_submitted_draft_itemid('brickimage');
        file_prepare_draft_area(
            $draftitemid,
            $this->context->id,
            'qtype_brickbuild',
            qtype_brickbuild::FILEAREA_IMAGE,
            $question->id ?? null,
            qtype_brickbuild::image_file_options()
        );
        $question->brickimage = $draftitemid;

        $draftitemid = file_get_submitted_draft_itemid('questionaudio');
        file_prepare_draft_area(
            $draftitemid,
            $this->context->id,
            'qtype_brickbuild',
            qtype_brickbuild::FILEAREA_AUDIO,
            $question->id ?? null,
            qtype_brickbuild::audio_file_options()
        );
        $question->questionaudio = $draftitemid;
        return $question;
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        // Brick types: each one allowed, and no two the same.
        $rows = $data['bricks'] ?? [];
        $types = qtype_brickbuild::bricks_from_form($rows);
        $seen = [];
        foreach ($types as $typeno => $type) {
            if ($error = bricks::get_type_error($type)) {
                $errors["bricks[{$typeno}]"] = get_string($error, 'qtype_brickbuild');
                continue;
            }
            $key = "{$type->shape}/{$type->width}/{$type->height}/{$type->colour}";
            if (isset($seen[$key])) {
                $errors["bricks[{$typeno}]"] = get_string('errorduplicatetype', 'qtype_brickbuild', $seen[$key] + 1);
            }
            $seen[$key] = $typeno;
        }
        if (!$types) {
            $errors['bricks[0]'] = get_string('errornobricks', 'qtype_brickbuild');
        } else if (count($types) > qtype_brickbuild::MAX_BRICK_TYPES) {
            $errors['bricks[0]'] = get_string('errortoomanytypes', 'qtype_brickbuild', qtype_brickbuild::MAX_BRICK_TYPES);
        }

        $width = (int) ($data['canvaswidth'] ?? 0);
        $height = (int) ($data['canvasheight'] ?? 0);
        if (
            !isset(qtype_brickbuild::get_canvas_width_options()[$width])
                || !isset(qtype_brickbuild::get_canvas_height_options()[$height])
        ) {
            $errors['canvasgroup'] = get_string('errorcanvas', 'qtype_brickbuild');
        } else if (
            $error = qtype_brickbuild::get_answer_model_error(
                (string) ($data['answermodel'] ?? ''),
                $types,
                $width,
                $height,
                !empty($data['gravity'])
            )
        ) {
            $errors['answermodel'] = $error;
        }

        if (($data['imagesource'] ?? null) == qtype_brickbuild_question::IMAGE_UPLOADED) {
            $draftitemid = (int) ($data['brickimage'] ?? 0);
            if (!$draftitemid || !file_get_draft_area_info($draftitemid)['filecount']) {
                $errors['brickimage'] = get_string('errornoimage', 'qtype_brickbuild');
            }
            if (trim($data['imagealt'] ?? '') === '') {
                $errors['imagealt'] = get_string('errornoimagealt', 'qtype_brickbuild');
            }
        }

        return $errors;
    }

    #[\Override]
    public function qtype() {
        return 'brickbuild';
    }
}
