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

namespace qtype_brickbuild;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/type/brickbuild/tests/helper.php');
require_once($CFG->libdir . '/phpunit/classes/restore_date_testcase.php');

/**
 * Backup and restore of brickbuild questions.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\backup_qtype_brickbuild_plugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_qtype_brickbuild_plugin::class)]
final class backup_test extends \restore_date_testcase {
    /**
     * Create a course with a question bank holding one tower question with an
     * uploaded picture, used in a quiz.
     *
     * @return array the course, the quiz and the question.
     */
    protected function create_course_with_question(): array {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $qbank = $generator->create_module('qbank', ['course' => $course->id]);
        $category = question_get_default_category(\context_module::instance($qbank->cmid)->id, true);
        $question = $generator->get_plugin_generator('core_question')->create_question('brickbuild', 'tower', [
            'category' => $category->id,
            'canvaswidth' => 14,
            'imagesource' => \qtype_brickbuild_question::IMAGE_UPLOADED,
            'brickimage' => \qtype_brickbuild_test_helper::make_draft_picture(),
            'questionaudio' => \qtype_brickbuild_test_helper::make_draft_audio(),
            'extrahelp' => 1,
        ]);
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        quiz_add_quiz_question($question->id, $quiz);
        return [$course, $quiz, $question];
    }

    /**
     * The brick types of a question, without ids.
     *
     * @param int $questionid
     * @return array
     */
    protected function get_bricks(int $questionid): array {
        global $DB;
        $bricks = $DB->get_records(
            \qtype_brickbuild::BRICKS_TABLE,
            ['questionid' => $questionid],
            'typeno',
            'typeno, shape, width, height, colour, quantity'
        );
        return array_values(array_map(fn($brick) => (array) $brick, $bricks));
    }

    public function test_backup_and_restore_course(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course, , $question] = $this->create_course_with_question();
        $oldoptions = $DB->get_record('qtype_brickbuild_options', ['questionid' => $question->id], '*', MUST_EXIST);

        $newcourseid = $this->backup_and_restore($course);

        $newquestion = $DB->get_record_sql(
            "SELECT q.*, qc.contextid
               FROM {question} q
               JOIN {question_versions} qv ON qv.questionid = q.id
               JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
               JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
               JOIN {context} ctx ON ctx.id = qc.contextid
               JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = ?
              WHERE cm.course = ? AND q.qtype = ?",
            [CONTEXT_MODULE, $newcourseid, 'brickbuild'],
            MUST_EXIST
        );
        $this->assertNotEquals($question->id, $newquestion->id);

        $options = $DB->get_record('qtype_brickbuild_options', ['questionid' => $newquestion->id], '*', MUST_EXIST);
        unset($oldoptions->id, $oldoptions->questionid, $options->id, $options->questionid);
        $this->assertEquals($oldoptions, $options);
        $this->assertCount(5, $this->get_bricks($newquestion->id));
        $this->assertEquals($this->get_bricks($question->id), $this->get_bricks($newquestion->id));

        $files = get_file_storage()->get_area_files(
            $newquestion->contextid,
            'qtype_brickbuild',
            'brickimage',
            $newquestion->id,
            'id',
            false
        );
        $this->assertSame(['picture.jpg'], array_values(array_map(fn($file) => $file->get_filename(), $files)));
        $audio = get_file_storage()->get_area_files(
            $newquestion->contextid,
            'qtype_brickbuild',
            'questionaudio',
            $newquestion->id,
            'id',
            false
        );
        $this->assertSame(['sound.mp3'], array_values(array_map(fn($file) => $file->get_filename(), $audio)));
    }

    public function test_identity_hash_matches_question_in_database(): void {
        global $CFG, $DB, $USER;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course, $quiz, $question] = $this->create_course_with_question();

        $bc = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $quiz->cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        // The hash the restore makes from questions.xml.
        $processor = new class ($backupid) extends \restore_questions_parser_processor {
            /** @var string[] question id => identity hash. */
            public array $hashes = [];

            #[\Override]
            protected function dispatch_chunk($data) {
                if (str_ends_with($data['path'], '/questions/question')) {
                    $restore = self::get_qtype_restore($data['tags']['qtype']);
                    $questiondata = $restore->convert_backup_to_questiondata($data['tags']);
                    $this->hashes[$data['tags']['id']] = self::generate_question_identity_hash($questiondata);
                }
            }
        };
        $parser = new \progressive_parser();
        $parser->set_file($CFG->tempdir . '/backup/' . $backupid . '/questions.xml');
        $parser->set_processor($processor);
        $parser->process();
        $this->assertArrayHasKey($question->id, $processor->hashes);

        // The hash the restore makes from the database, as in restore_dbops.
        $dbquestion = $DB->get_record('question', ['id' => $question->id]);
        $dbquestion->export_process = true;
        get_question_options($dbquestion);
        unset($dbquestion->export_process, $dbquestion->categoryobject, $dbquestion->questioncategoryid);
        $dbhash = \restore_questions_parser_processor::generate_question_identity_hash(
            $dbquestion,
            new \backup_xml_transformer($course->id)
        );

        $this->assertEquals($dbhash, $processor->hashes[$question->id]);
    }
}
