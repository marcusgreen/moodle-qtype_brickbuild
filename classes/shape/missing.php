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
 * Stands in for a shape that is not installed, for example because the plugin
 * that added it was uninstalled, or a question was imported from a site that had
 * it. It is drawn and behaves as a plain brick, so the question still works, and
 * the question form says the shape is unknown, so the teacher can choose another.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class missing extends shape {
    /**
     * Stand in for a shape.
     *
     * @param string $key the key of the shape that is not installed.
     */
    public function __construct(
        /** @var string the key of the shape that is not installed. */
        protected string $key
    ) {
    }

    #[\Override]
    public function get_key(): string {
        return $this->key;
    }

    #[\Override]
    public function get_name(): string {
        return get_string('shapemissing', 'qtype_brickbuild', $this->key);
    }

    #[\Override]
    public function get_label_name(): string {
        return get_string('shapelabelmissing', 'qtype_brickbuild');
    }
}
