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

namespace qtype_brickbuild\hook;

use qtype_brickbuild\shape\shape;

/**
 * Lets other plugins add shapes of brick to brickbuild questions.
 *
 * A plugin adds a shape by subclassing \qtype_brickbuild\shape\shape and adding
 * it here from a callback registered in its db/hooks.php. Keys from other
 * plugins must be "component:name", such as "local_brickshapes:stairs", so they
 * cannot clash with each other or with the shapes that come with brickbuild.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\tags('question')]
#[\core\attribute\label('Allows plugins to add shapes of brick to brickbuild questions')]
final class collect_shapes {
    /** @var shape[] shapes added, by key. */
    private array $shapes = [];

    /**
     * Add a shape.
     *
     * @param shape $shape
     * @throws \coding_exception if its key is not "component:name", is too long, or is already used.
     */
    public function add_shape(shape $shape): void {
        $key = $shape->get_key();
        if (!preg_match('/^[a-z][a-z0-9_]*:[a-z0-9_]+$/', $key) || \core_text::strlen($key) > 100) {
            throw new \coding_exception("Brick shape keys from other plugins must be component:name, at most 100 characters: $key");
        }
        if (isset($this->shapes[$key])) {
            throw new \coding_exception("A brick shape with the key $key has already been added");
        }
        $this->shapes[$key] = $shape;
    }

    /**
     * The shapes added.
     *
     * @return shape[] by key.
     */
    public function get_shapes(): array {
        return $this->shapes;
    }
}
