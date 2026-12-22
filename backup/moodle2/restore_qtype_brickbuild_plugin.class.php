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
 * Restore of brickbuild questions.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restores brickbuild questions.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_qtype_brickbuild_plugin extends restore_qtype_plugin {
    /**
     * Returns the paths to be handled by the plugin at question level.
     *
     * @return restore_path_element[]
     */
    protected function define_question_plugin_structure() {
        return [
            new restore_path_element('brickbuild', $this->get_pathfor('/brickbuild')),
            new restore_path_element('brickbuild_brick', $this->get_pathfor('/bricks/brick')),
        ];
    }

    /**
     * Process the qtype/brickbuild element, the question options.
     *
     * @param array $data the options from the backup.
     */
    public function process_brickbuild($data) {
        global $DB;
        $data = (object) self::add_confetti_defaults($data);
        $oldid = $data->id;

        // Only add options when the restore creates the question.
        $oldquestionid = $this->get_old_parentid('question');
        if ($this->get_mappingid('question_created', $oldquestionid)) {
            $data->questionid = $this->get_new_parentid('question');
            $newitemid = $DB->insert_record('qtype_brickbuild_options', $data);
            $this->set_mapping('qtype_brickbuild_options', $oldid, $newitemid);
        }
    }

    /**
     * Process a brick type. Responses refer to it by typeno, which is kept, so
     * nothing else needs mapping.
     *
     * @param array $data the brick type from the backup.
     */
    public function process_brickbuild_brick($data) {
        global $DB;
        $data = (object) $data;

        $oldquestionid = $this->get_old_parentid('question');
        if ($this->get_mappingid('question_created', $oldquestionid)) {
            unset($data->id);
            $data->questionid = $this->get_new_parentid('question');
            $DB->insert_record('qtype_brickbuild_bricks', $data);
        }
    }

    /**
     * Backups from before confetti could be chosen have no confetti fields.
     * Those questions threw confetti like the realistic preset, so they keep it.
     *
     * @param array|stdClass $data the options from the backup.
     * @return array the options, with the confetti fields.
     */
    protected static function add_confetti_defaults($data): array {
        global $CFG;
        require_once($CFG->dirroot . '/question/type/brickbuild/questiontype.php');
        $data = (array) $data;
        $data['confetti'] = $data['confetti'] ?? qtype_brickbuild::CONFETTI_DEFAULT;
        $data['confettitext'] = $data['confettitext'] ?? '';
        return $data;
    }

    /**
     * Turn the backup of a question into the data get_question_options() gives,
     * for the identity hash: the brick types go in options->bricks, by typeno.
     *
     * @param array $backupdata the hierarchical array of tags from the backup.
     * @return stdClass
     */
    #[\Override]
    public static function convert_backup_to_questiondata(array $backupdata): stdClass {
        $questiondata = parent::convert_backup_to_questiondata($backupdata);
        foreach (self::add_confetti_defaults([]) as $field => $default) {
            $questiondata->options->$field = $questiondata->options->$field ?? $default;
        }
        $questiondata->options->bricks = [];
        foreach ($backupdata['plugin_qtype_brickbuild_question']['bricks']['brick'] ?? [] as $brick) {
            $questiondata->options->bricks[(int) $brick['typeno']] = (object) $brick;
        }
        return $questiondata;
    }

    #[\Override]
    protected function define_excluded_identity_hash_fields(): array {
        return [
            '/options/bricks/id',
            '/options/bricks/questionid',
        ];
    }

    /**
     * Return the contents of this qtype to be processed by the links decoder.
     *
     * @return restore_decode_content[]
     */
    public static function define_decode_contents() {
        return [
            new restore_decode_content(
                'qtype_brickbuild_options',
                ['correctfeedback', 'partiallycorrectfeedback', 'incorrectfeedback'],
                'qtype_brickbuild_options'
            ),
        ];
    }
}
