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
 * Brickbuild question renderer class.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_brickbuild\bricks;
use qtype_brickbuild\model;

/**
 * Generates the output for brickbuild questions.
 *
 * Models are drawn on the server as SVG: one symbol for each brick type, and
 * a <use> of it for each brick. The same drawing is used for the picture when
 * it is drawn from the answer, for the student's model, and for the answer in
 * review. The tray beside the canvas has a button for each brick type.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_brickbuild_renderer extends qtype_with_combined_feedback_renderer {
    /** Height of the baseplate under the canvas, in SVG units. */
    const BASEPLATE_HEIGHT = 14;

    /** Radius of the correct / incorrect marks in review. */
    const MARK_RADIUS = 11;

    /** Seconds after marking during which the model counts as just marked, so confetti is thrown. */
    const JUST_MARKED_WINDOW = 30;

    /** Most dots shown, with extra help, for the bricks left in the tray; beyond that only the number. */
    const MAX_DOTS = 10;

    #[\Override]
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        /** @var qtype_brickbuild_question $question */
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        $model = $question->get_model($response);
        $idprefix = $qa->get_outer_question_div_unique_id() . '-bb';
        $showcorrectness = $options->readonly && $options->correctness;

        $marks = $showcorrectness ? $question->get_model($response)->match_with_offset(
            $question->get_answer(),
            $question->positionmode == qtype_brickbuild_question::POSITION_ANYWHERE,
            (bool) $question->gravity
        ) : null;

        // Faint bricks drawn on the canvas: the guide, and the next brick when a hint shows it.
        $outlines = [];
        if ($question->guide == qtype_brickbuild_question::GUIDE_OUTLINE && !$showcorrectness) {
            foreach ($question->get_answer()->get_bricks() as $brick) {
                $outlines[] = [$brick, 'brickbuild-guide'];
            }
        }
        $locked = [];
        $hint = $options->readonly ? null : $this->get_try_hint($qa);
        if ($hint) {
            [$right, $next] = $this->get_hint_bricks($qa);
            if ($hint->shownext && $next) {
                $outlines[] = [$next, 'brickbuild-next'];
            }
            if ($hint->lockcorrect) {
                $locked = $right;
            }
        }
        $canvaslabel = $model->count()
            ? get_string('canvaslabel', 'qtype_brickbuild', $question->summarise_response($response))
            : get_string('canvasempty', 'qtype_brickbuild');
        $canvas = $this->get_model_context(
            $question,
            $model,
            $idprefix . '-canvas',
            $canvaslabel,
            (bool) $question->showgrid,
            $marks,
            $outlines
        );
        if (!$options->readonly) {
            // The canvas the builder works on.
            $canvas['region'] = 'canvas';
        }

        $picture = $this->get_picture($qa);
        $drawnpicture = null;
        if (!$picture) {
            $drawnpicture = $this->get_model_context(
                $question,
                $question->get_answer(),
                $idprefix . '-picture',
                $this->get_imagealt($question),
                false
            );
        }

        $context = [
            'id' => $idprefix,
            'questiontext' => $question->format_questiontext($qa),
            'readonly' => $options->readonly,
            'pictureurl' => $picture ? $picture->out(false) : '',
            'imagealt' => $this->get_imagealt($question),
            'drawnpicture' => $drawnpicture,
            'canvas' => $canvas,
            'tray' => $options->readonly ? [] : $this->get_tray($question, $model, $idprefix . '-canvas'),
            'fieldname' => $qa->get_qt_field_name(qtype_brickbuild_question::FIELD),
            'value' => $model->to_string(),
            'config' => json_encode($this->get_config($question, $idprefix . '-canvas') + ['locked' => $locked]),
            'audiourl' => $this->get_audio_url($qa),
            'summary' => $showcorrectness ? ($question->summarise_response($response) ?? '') : '',
            'extrahelp' => (bool) $question->extrahelp,
            'canvaswidth' => (int) $question->canvaswidth,
        ];
        $output = $this->render_from_template('qtype_brickbuild/question', $context);
        if (!$options->readonly) {
            $this->page->requires->js_call_amd('qtype_brickbuild/builder', 'init', [$idprefix]);
        }

        if ($this->get_audio_url($qa)) {
            $this->page->requires->js_call_amd('qtype_brickbuild/audio', 'init', [$idprefix]);
        }
        if (
            $showcorrectness && $qa->get_state() == question_state::$gradedright
                && $qa->get_last_step()->get_timecreated() >= time() - self::JUST_MARKED_WINDOW
        ) {
            $this->throw_confetti($question);
            if ($question->extrahelp) {
                $this->page->requires->js_call_amd('qtype_brickbuild/sound', 'play', ['right']);
            }
        }

        if ($qa->get_state() == question_state::$invalid) {
            $output .= html_writer::div($question->get_validation_error($response)
                . $this->brick_counter($model->count(), $question->get_answer()->count()), 'validationerror');
        }
        return $output;
    }

    /**
     * A row of brick outlines, one for each brick of the answer, filled for each brick
     * placed: "2 of 3" for children who cannot read the words beside it.
     *
     * @param int $placed
     * @param int $total
     * @return string HTML, empty when there is nothing to count.
     */
    protected function brick_counter(int $placed, int $total): string {
        if (!$total || $total > 30) {
            return '';
        }
        $bricks = '';
        for ($i = 0; $i < $total; $i++) {
            $bricks .= html_writer::span('', 'brickbuild-counter-brick' . ($i < $placed ? ' brickbuild-counter-filled' : ''));
        }
        return html_writer::div($bricks, 'brickbuild-counter', ['aria-hidden' => 'true']);
    }

    /**
     * The hint that applies to the try the student is on now, after Try again.
     *
     * The interactive behaviour shows a hint while it waits for Try again; its
     * picture options (lock the right bricks, show the next brick) then help
     * with the next try.
     *
     * @param question_attempt $qa
     * @return \qtype_brickbuild\hint|null
     */
    protected function get_try_hint(question_attempt $qa): ?\qtype_brickbuild\hint {
        $behaviour = $qa->get_behaviour();
        if (
            !($behaviour instanceof qbehaviour_interactive) || $behaviour->is_try_again_state()
                || !$qa->get_state()->is_active()
        ) {
            return null;
        }
        $triesleft = $qa->get_last_behaviour_var('_triesleft');
        $question = $qa->get_question();
        $used = count($question->hints) + 1 - (int) $triesleft;
        if ($triesleft === null || $used < 1) {
            return null;
        }
        $hint = $question->get_hint($used - 1, $qa);
        return $hint instanceof \qtype_brickbuild\hint ? $hint : null;
    }

    /**
     * What the last Check found: the bricks that were right, and the next brick
     * of the answer that was missing (the lowest), where it goes.
     *
     * @param question_attempt $qa
     * @return array [list of "type:col,row" for the right bricks, the next brick or null].
     */
    protected function get_hint_bricks(question_attempt $qa): array {
        /** @var qtype_brickbuild_question $question */
        $question = $qa->get_question();
        // The model as it was when Check was last pressed.
        $value = null;
        $checked = false;
        for ($i = $qa->get_num_steps() - 1; $i >= 0; $i--) {
            $step = $qa->get_step($i);
            $checked = $checked || $step->has_behaviour_var('submit');
            if ($checked && $step->has_qt_var(qtype_brickbuild_question::FIELD)) {
                $value = $step->get_qt_var(qtype_brickbuild_question::FIELD);
                break;
            }
        }
        $model = $question->get_model([qtype_brickbuild_question::FIELD => (string) $value]);
        [$matches, $dcol, $drow] = $model->match_with_offset(
            $question->get_answer(),
            $question->positionmode == qtype_brickbuild_question::POSITION_ANYWHERE,
            (bool) $question->gravity
        );
        $right = [];
        foreach (array_keys($matches) as $i) {
            $brick = $model->get_bricks()[$i];
            $right[] = "{$brick['type']}:{$brick['col']},{$brick['row']}";
        }
        $next = null;
        $found = array_flip($matches);
        foreach ($question->get_answer()->get_bricks() as $i => $brick) {
            if (!isset($found[$i])) {
                $next = ['type' => $brick['type'], 'col' => $brick['col'] - $dcol, 'row' => $brick['row'] - $drow];
                break;
            }
        }
        return [$right, $next];
    }

    /**
     * Throw the question's confetti for a model that was just marked right,
     * if it has some and local_confetti, which throws it, is installed.
     *
     * @param qtype_brickbuild_question $question
     */
    protected function throw_confetti(qtype_brickbuild_question $question): void {
        if (($question->confetti ?? '') === '' || !qtype_brickbuild::confetti_available()) {
            return;
        }
        \local_confetti\api::throw_confetti($question->confetti, $question->confettitext ?? '', $this->page);
    }

    /**
     * The description of the picture, filtered, so it can hold multilang text.
     *
     * Not escaped: the templates escape it.
     *
     * @param qtype_brickbuild_question $question
     * @return string
     */
    protected function get_imagealt(qtype_brickbuild_question $question): string {
        $context = $question->contextid ? context::instance_by_id($question->contextid, IGNORE_MISSING) : null;
        return format_string($question->imagealt ?? '', true, [
            'context' => $context ?: context_system::instance(),
            'escape' => false,
        ]);
    }

    /**
     * The URL of the question audio, if the question has any.
     *
     * @param question_attempt $qa
     * @return string the URL, or empty.
     */
    protected function get_audio_url(question_attempt $qa): string {
        $question = $qa->get_question();
        $files = get_file_storage()->get_area_files(
            $question->contextid,
            'qtype_brickbuild',
            qtype_brickbuild::FILEAREA_AUDIO,
            $question->id,
            'id',
            false
        );
        $file = reset($files);
        if (!$file) {
            return '';
        }
        return moodle_url::make_pluginfile_url(
            $question->contextid,
            'qtype_brickbuild',
            qtype_brickbuild::FILEAREA_AUDIO,
            $qa->get_usage_id() . '/' . $qa->get_slot() . '/' . $question->id,
            $file->get_filepath(),
            $file->get_filename()
        )->out(false);
    }

    /**
     * The template context for drawing a model.
     *
     * @param qtype_brickbuild_question $question
     * @param model $model
     * @param string $id the id of the SVG, also the prefix of its symbol ids.
     * @param string $label what the drawing shows, for screen readers.
     * @param bool $showgrid whether to draw grid lines.
     * @param array|null $marks [matches, columns moved, rows moved] from model::match_with_offset()
     *      to mark each brick correct or not and outline missing bricks, or null for no marks.
     * @param array $outlines [brick, class] for faint bricks drawn under the model: the guide, and
     *      the next brick when a hint shows it. Bricks that would be off the canvas are left out.
     * @return array for the qtype_brickbuild/model template.
     */
    public function get_model_context(
        qtype_brickbuild_question $question,
        model $model,
        string $id,
        string $label,
        bool $showgrid,
        ?array $marks = null,
        array $outlines = []
    ): array {
        $cw = bricks::CELL_WIDTH;
        $ch = bricks::CELL_HEIGHT;
        $width = $question->canvaswidth * $cw;
        $height = $question->canvasheight * $ch;
        $top = bricks::STUD_HEIGHT;
        $n = [bricks::class, 'format_number'];

        $symbols = [];
        foreach ($question->bricks as $typeno => $type) {
            $symbols[] = bricks::get_symbol($type, "{$id}-type{$typeno}");
        }

        $bricks = [];
        foreach ($model->get_bricks() as $i => $brick) {
            $type = $question->bricks[$brick['type']];
            $x = $brick['col'] * $cw;
            $y = $top + ($question->canvasheight - $brick['row'] - $type->height) * $ch;
            $item = [
                'index' => $i,
                'typeno' => $brick['type'],
                'col' => $brick['col'],
                'row' => $brick['row'],
                'x' => $n($x),
                'y' => $n($y),
                'symbol' => "{$id}-type{$brick['type']}",
                'label' => get_string('brickat', 'qtype_brickbuild', (object) [
                    'brick' => bricks::get_label($type),
                    'col' => $brick['col'] + 1,
                    'row' => $brick['row'] + 1,
                ]),
            ];
            if ($marks !== null) {
                $correct = isset($marks[0][$i]);
                $item['mark'] = [
                    'correct' => $correct,
                    'incorrect' => !$correct,
                    'cx' => $n($type->width * $cw / 2),
                    'cy' => $n($type->height * $ch / 2),
                    'r' => self::MARK_RADIUS,
                ];
            }
            $bricks[] = $item;
        }

        $missing = [];
        if ($marks !== null) {
            [$matches, $dcol, $drow] = $marks;
            $found = array_flip($matches);
            foreach ($question->get_answer()->get_bricks() as $i => $brick) {
                $type = $question->bricks[$brick['type']];
                $col = $brick['col'] - $dcol;
                $row = $brick['row'] - $drow;
                if (
                    isset($found[$i]) || $col < 0 || $row < 0 || $col + $type->width > $question->canvaswidth
                        || $row + $type->height > $question->canvasheight
                ) {
                    continue;
                }
                $missing[] = [
                    'x' => $n($col * $cw + 2),
                    'y' => $n($top + ($question->canvasheight - $row - $type->height) * $ch + 2),
                    'width' => $n($type->width * $cw - 4),
                    'height' => $n($type->height * $ch - 4),
                ];
            }
        }

        $faint = [];
        foreach ($outlines as [$brick, $class]) {
            $type = $question->bricks[$brick['type']] ?? null;
            if (
                !$type || $brick['col'] < 0 || $brick['row'] < 0 || $brick['col'] + $type->width > $question->canvaswidth
                    || $brick['row'] + $type->height > $question->canvasheight
            ) {
                continue;
            }
            $faint[] = [
                'class' => $class,
                'symbol' => "{$id}-type{$brick['type']}",
                'x' => $n($brick['col'] * $cw),
                'y' => $n($top + ($question->canvasheight - $brick['row'] - $type->height) * $ch),
                'width' => $n($type->width * $cw),
                'height' => $n($type->height * $ch),
            ];
        }

        $grid = '';
        if ($showgrid) {
            for ($c = 1; $c < $question->canvaswidth; $c++) {
                $grid .= 'M' . ($c * $cw) . ",{$top}V" . ($top + $height);
            }
            for ($r = 1; $r < $question->canvasheight; $r++) {
                $grid .= "M0," . ($top + $r * $ch) . "H{$width}";
            }
        }

        $baseplatestuds = '';
        for ($c = 0; $c < $question->canvaswidth; $c++) {
            $baseplatestuds .= bricks::stud_path($c * $cw, $top + $height);
        }

        $totalheight = $top + $height + self::BASEPLATE_HEIGHT;
        return [
            'id' => $id,
            'label' => $label,
            'viewbox' => "0 0 {$width} {$totalheight}",
            'aspectratio' => "{$width} / {$totalheight}",
            'width' => $width,
            'top' => $top,
            'height' => $height,
            'baseplatey' => $top + $height,
            'baseplateheight' => self::BASEPLATE_HEIGHT,
            'baseplatestuds' => $baseplatestuds,
            'grid' => $grid,
            'symbols' => $symbols,
            'bricks' => $bricks,
            'missing' => $missing,
            'outlines' => $faint,
            'hasmarks' => $marks !== null,
        ];
    }

    /**
     * The template context for drawing one brick type on its own.
     *
     * @param stdClass $type the brick type.
     * @return array for the qtype_brickbuild/swatch template.
     */
    public function get_swatch_context(stdClass $type): array {
        $n = [bricks::class, 'format_number'];
        $width = $type->width * bricks::CELL_WIDTH;
        $height = $type->height * bricks::CELL_HEIGHT;
        return [
            'label' => bricks::get_label($type),
            'viewbox' => '-2 ' . $n(-bricks::STUD_HEIGHT - 2) . ' ' . $n($width + 4) . ' ' . $n($height + bricks::STUD_HEIGHT + 4),
            'width' => $n(($width + 4) / 2),
            'brick' => bricks::get_symbol($type, ''),
        ];
    }

    /**
     * The tray: a button for each brick type, with how many are left.
     *
     * @param qtype_brickbuild_question $question
     * @param model $model the student's model, which uses up bricks.
     * @param string $symbolprefix the id of the SVG holding the brick symbols.
     * @return array[] for the qtype_brickbuild/question template.
     */
    public function get_tray(qtype_brickbuild_question $question, model $model, string $symbolprefix): array {
        $used = $model->count_by_type();
        $n = [bricks::class, 'format_number'];
        $tray = [];
        foreach ($question->bricks as $typeno => $type) {
            $label = bricks::get_label($type);
            $item = [
                'typeno' => $typeno,
                'symbol' => "{$symbolprefix}-type{$typeno}",
                'viewbox' => '-2 ' . $n(-bricks::STUD_HEIGHT - 2) . ' ' . $n($type->width * bricks::CELL_WIDTH + 4) . ' '
                    . $n($type->height * bricks::CELL_HEIGHT + bricks::STUD_HEIGHT + 4),
                'svgwidth' => $n(($type->width * bricks::CELL_WIDTH + 4) / 2),
                'unlimited' => $type->quantity == 0,
            ];
            if ($type->quantity == 0) {
                $item['label'] = get_string('traybrickunlimited', 'qtype_brickbuild', $label);
            } else {
                $item['left'] = max(0, $type->quantity - ($used[$typeno] ?? 0));
                $item['label'] = get_string('traybrick', 'qtype_brickbuild', (object) ['brick' => $label, 'left' => $item['left']]);
                $item['noneleft'] = $item['left'] === 0;
                // With extra help, dots a child can count beside the number, when there are few enough.
                if ($question->extrahelp && $item['left'] <= self::MAX_DOTS) {
                    $item['dots'] = array_fill(0, $item['left'], ['dot' => true]);
                }
            }
            $tray[] = $item;
        }
        return $tray;
    }

    /**
     * What the builder JavaScript needs to know about the question.
     *
     * @param qtype_brickbuild_question $question
     * @param string $symbolprefix the id of the SVG holding the brick symbols.
     * @return array
     */
    public function get_config(qtype_brickbuild_question $question, string $symbolprefix): array {
        $types = [];
        foreach ($question->bricks as $typeno => $type) {
            $types[] = [
                'typeno' => $typeno,
                'width' => $type->width,
                'height' => $type->height,
                'quantity' => $type->quantity,
                'label' => bricks::get_label($type),
                // Each is [column, row] from the brick's bottom left, from its shape.
                'cells' => bricks::get_cells($type),
                'studs' => bricks::get_studs($type),
                'feet' => bricks::get_feet($type),
                'symbol' => "{$symbolprefix}-type{$typeno}",
            ];
        }
        return [
            'canvaswidth' => (int) $question->canvaswidth,
            'canvasheight' => (int) $question->canvasheight,
            'extrahelp' => (bool) $question->extrahelp,
            'gravity' => (bool) $question->gravity,
            'cellwidth' => bricks::CELL_WIDTH,
            'cellheight' => bricks::CELL_HEIGHT,
            'top' => bricks::STUD_HEIGHT,
            'types' => $types,
        ];
    }

    /**
     * The URL of the uploaded picture, if the question uses one.
     *
     * @param question_attempt $qa
     * @return moodle_url|null
     */
    protected function get_picture(question_attempt $qa): ?moodle_url {
        $question = $qa->get_question();
        if ($question->imagesource != qtype_brickbuild_question::IMAGE_UPLOADED) {
            return null;
        }
        $files = get_file_storage()->get_area_files(
            $question->contextid,
            'qtype_brickbuild',
            qtype_brickbuild::FILEAREA_IMAGE,
            $question->id,
            'id',
            false
        );
        $file = reset($files);
        if (!$file) {
            return null;
        }
        return moodle_url::make_pluginfile_url(
            $question->contextid,
            'qtype_brickbuild',
            qtype_brickbuild::FILEAREA_IMAGE,
            $qa->get_usage_id() . '/' . $qa->get_slot() . '/' . $question->id,
            $file->get_filepath(),
            $file->get_filename()
        );
    }

    #[\Override]
    protected function num_parts_correct(question_attempt $qa) {
        [$right] = $qa->get_question()->get_num_parts_right($qa->get_last_qt_data());
        return get_string('numpartscorrect', 'qtype_brickbuild', $right);
    }

    #[\Override]
    public function specific_feedback(question_attempt $qa) {
        return $this->combined_feedback($qa);
    }

    #[\Override]
    public function correct_response(question_attempt $qa) {
        /** @var qtype_brickbuild_question $question */
        $question = $qa->get_question();
        $context = $this->get_model_context(
            $question,
            $question->get_answer(),
            $qa->get_outer_question_div_unique_id() . '-bb-answer',
            $this->get_imagealt($question),
            false
        );
        return html_writer::div(get_string('correctanswer', 'qtype_brickbuild'), 'brickbuild-correct-label')
            . html_writer::div($this->render_from_template('qtype_brickbuild/model', $context), 'brickbuild-correct-model');
    }
}
