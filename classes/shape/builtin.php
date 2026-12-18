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

namespace qtype_brickbuild\shape;

/**
 * A shape that comes with this plugin: its names are this plugin's strings
 * shape{key} and shapelabel{key}.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class builtin extends shape {
    #[\Override]
    public function get_name(): string {
        return get_string('shape' . $this->get_key(), 'qtype_brickbuild');
    }

    #[\Override]
    public function get_label_name(): string {
        return get_string('shapelabel' . $this->get_key(), 'qtype_brickbuild');
    }
}
