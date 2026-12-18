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

namespace qtype_brickbuild\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use qtype_brickbuild;
use qtype_brickbuild\bricks;
use qtype_brickbuild\model;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/brickbuild/questiontype.php');

/**
 * Drawings of the brick types and the answer model, for the preview in the question form.
 *
 * The drawings come from the same code and templates as the question, so the
 * form shows exactly what students will see.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_preview extends external_api {
    /** Most brick type rows drawn, whatever the form sends. */
    const MAX_ROWS = 50;

    /** Id of the preview canvas, and prefix of its symbol ids. */
    const ID = 'brickbuild-preview';

    /**
     * Parameters for execute().
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context of the question being edited'),
            'bricks' => new external_multiple_structure(new external_single_structure([
                'typeno' => new external_value(PARAM_INT, 'Row of the brick type in the form'),
                // Shapes from other plugins are "component:name"; the key is checked against the installed shapes.
                'shape' => new external_value(PARAM_RAW_TRIMMED, 'Shape key'),
                'width' => new external_value(PARAM_INT, 'Width in studs'),
                'height' => new external_value(PARAM_INT, 'Height in rows'),
                'colour' => new external_value(PARAM_ALPHA, 'Colour'),
                'quantity' => new external_value(PARAM_INT, 'Number in the tray, 0 for unlimited'),
            ]), 'The brick type rows that have a shape'),
            'canvaswidth' => new external_value(PARAM_INT, 'Canvas width in studs'),
            'canvasheight' => new external_value(PARAM_INT, 'Canvas height in rows'),
            'gravity' => new external_value(PARAM_BOOL, 'Whether bricks must be supported'),
            'answermodel' => new external_value(PARAM_RAW_TRIMMED, 'The answer model as typed'),
        ]);
    }

    /**
     * Draw the preview.
     *
     * @param int $contextid
     * @param array $bricks
     * @param int $canvaswidth
     * @param int $canvasheight
     * @param bool $gravity
     * @param string $answermodel
     * @return array see execute_returns().
     */
    public static function execute(
        int $contextid,
        array $bricks,
        int $canvaswidth,
        int $canvasheight,
        bool $gravity,
        string $answermodel
    ): array {
        global $PAGE;

        $params = self::validate_parameters(self::execute_parameters(), [
            'contextid' => $contextid,
            'bricks' => $bricks,
            'canvaswidth' => $canvaswidth,
            'canvasheight' => $canvasheight,
            'gravity' => $gravity,
            'answermodel' => $answermodel,
        ]);
        $context = \context::instance_by_id($params['contextid']);
        self::validate_context($context);
        $capabilities = ['moodle/question:add', 'moodle/question:editmine', 'moodle/question:editall'];
        if (!has_any_capability($capabilities, $context)) {
            throw new \required_capability_exception($context, 'moodle/question:add', 'nopermissions', '');
        }

        /** @var \qtype_brickbuild_renderer $renderer */
        $renderer = $PAGE->get_renderer('qtype_brickbuild');

        // Each brick type, or why it cannot be used. Only allowed types go in the model.
        $types = [];
        $result = ['bricks' => [], 'model' => '', 'modelerror' => '', 'tray' => '', 'config' => ''];
        foreach (array_slice($params['bricks'], 0, self::MAX_ROWS) as $row) {
            $type = (object) $row;
            $typeno = (int) $type->typeno;
            if ($typeno < 0 || $typeno >= 1000) {
                continue;
            }
            $error = bricks::get_type_error($type);
            $result['bricks'][] = [
                'typeno' => $typeno,
                'html' => $error ? '' : $renderer->render_from_template(
                    'qtype_brickbuild/swatch',
                    $renderer->get_swatch_context($type)
                ),
                'error' => $error ? get_string($error, 'qtype_brickbuild') : '',
            ];
            if (!$error) {
                $types[$typeno] = $type;
            }
        }

        if (
            !isset(qtype_brickbuild::get_canvas_width_options()[$params['canvaswidth']])
                || !isset(qtype_brickbuild::get_canvas_height_options()[$params['canvasheight']])
        ) {
            $result['modelerror'] = get_string('errorcanvas', 'qtype_brickbuild');
            return $result;
        }

        // Draw the bricks that could be there, and say what is wrong with the rest.
        $question = new \qtype_brickbuild_question();
        $question->canvaswidth = $params['canvaswidth'];
        $question->canvasheight = $params['canvasheight'];
        $question->gravity = $params['gravity'];
        $question->positionmode = \qtype_brickbuild_question::POSITION_ANYWHERE;
        $question->bricks = $types;
        $question->answermodel = $params['answermodel'];
        $answer = $question->get_answer();
        $result['modelerror'] = qtype_brickbuild::get_answer_model_error(
            $params['answermodel'],
            $types,
            $params['canvaswidth'],
            $params['canvasheight'],
            $params['gravity']
        ) ?? '';
        $label = $answer->count() ? qtype_brickbuild::describe_model($answer, $types)
            : get_string('canvasempty', 'qtype_brickbuild');
        $canvas = $renderer->get_model_context($question, $answer, self::ID, $label, true);
        $canvas['region'] = 'canvas';
        $result['model'] = $renderer->render_from_template('qtype_brickbuild/model', $canvas);
        // The tray and settings for building the answer with the builder.
        $result['tray'] = $renderer->render_from_template('qtype_brickbuild/tray', [
            'id' => self::ID,
            'tray' => $renderer->get_tray($question, $answer, self::ID),
        ]);
        // Teachers build the answer with the ordinary builder, whatever help students get.
        $result['config'] = json_encode(['extrahelp' => false] + $renderer->get_config($question, self::ID));
        return $result;
    }

    /**
     * What execute() returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'bricks' => new external_multiple_structure(new external_single_structure([
                'typeno' => new external_value(PARAM_INT, 'Row of the brick type in the form'),
                'html' => new external_value(PARAM_RAW, 'SVG drawing of the brick, empty if it cannot be used'),
                'error' => new external_value(PARAM_TEXT, 'Why the brick type cannot be used, or empty'),
            ])),
            'model' => new external_value(PARAM_RAW, 'SVG drawing of the answer model, empty if the canvas is not set'),
            'modelerror' => new external_value(PARAM_TEXT, 'What is wrong with the answer model, or empty'),
            'tray' => new external_value(PARAM_RAW, 'The tray and controls of the builder, empty if the canvas is not set'),
            'config' => new external_value(PARAM_RAW, 'JSON settings of the builder, empty if the canvas is not set'),
        ]);
    }
}
