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
 * Upgrade steps for the brickbuild question type.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the brickbuild question type.
 *
 * @param int $oldversion the version being upgraded from.
 * @return bool
 */
function xmldb_qtype_brickbuild_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026121802) {
        // Young learners mode, and a guide on the canvas.
        $table = new xmldb_table('qtype_brickbuild_options');
        $fields = [
            new xmldb_field('youngmode', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'answermodel'),
            new xmldb_field('guide', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'youngmode'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_plugin_savepoint(true, 2026121802, 'qtype', 'brickbuild');
    }

    if ($oldversion < 2026121803) {
        // Young mode is extra help for any student who needs it, not only young learners.
        $table = new xmldb_table('qtype_brickbuild_options');
        $field = new xmldb_field('youngmode', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'answermodel');
        if ($dbman->field_exists($table, $field)) {
            $dbman->rename_field($table, $field, 'extrahelp');
        }
        $value = get_config('qtype_brickbuild', 'youngmode');
        if ($value !== false) {
            set_config('extrahelp', $value, 'qtype_brickbuild');
            unset_config('youngmode', 'qtype_brickbuild');
        }
        upgrade_plugin_savepoint(true, 2026121803, 'qtype', 'brickbuild');
    }

    if ($oldversion < 2026121804) {
        // Shapes from other plugins have keys "component:name", longer than the built-in ones.
        $table = new xmldb_table('qtype_brickbuild_bricks');
        $field = new xmldb_field('shape', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null, 'typeno');
        $dbman->change_field_precision($table, $field);
        upgrade_plugin_savepoint(true, 2026121804, 'qtype', 'brickbuild');
    }

    if ($oldversion < 2026122200) {
        // Confetti is thrown by local_confetti, in a style chosen for each question.
        $table = new xmldb_table('qtype_brickbuild_options');
        $field = new xmldb_field('confetti', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null, 'guide');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
            // Existing questions threw confetti like the realistic preset, so they keep it.
            $DB->set_field('qtype_brickbuild_options', 'confetti', 'realistic');
        }
        $field = new xmldb_field('confettitext', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, 'confetti');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026122200, 'qtype', 'brickbuild');
    }

    return true;
}
