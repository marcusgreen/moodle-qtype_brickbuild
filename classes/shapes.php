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

use qtype_brickbuild\hook\collect_shapes;
use qtype_brickbuild\shape\shape;

/**
 * All the shapes of brick: the ones that come with brickbuild, then those other
 * plugins add with the hook \qtype_brickbuild\hook\collect_shapes.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class shapes {
    /** @var shape[]|null the shapes, by key, once collected. */
    protected static ?array $shapes = null;

    /**
     * All the shapes, in the order they are offered: built in first.
     *
     * @return shape[] by key.
     */
    public static function get_all(): array {
        if (self::$shapes === null) {
            $shapes = [];
            foreach (
                [
                new \qtype_brickbuild\shape\brick(),
                new \qtype_brickbuild\shape\plate(),
                new \qtype_brickbuild\shape\slopeleft(),
                new \qtype_brickbuild\shape\sloperight(),
                new \qtype_brickbuild\shape\arch(),
                new \qtype_brickbuild\shape\round(),
                new \qtype_brickbuild\shape\window(),
                ] as $shape
            ) {
                $shapes[$shape->get_key()] = $shape;
            }
            $hook = new collect_shapes();
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
            self::$shapes = $shapes + $hook->get_shapes();
        }
        return self::$shapes;
    }

    /**
     * A shape, if it is installed.
     *
     * @param string $key
     * @return shape|null
     */
    public static function get(string $key): ?shape {
        return self::get_all()[$key] ?? null;
    }

    /**
     * A shape, or a plain brick standing in for it when it is not installed.
     *
     * @param string $key
     * @return shape
     */
    public static function get_or_missing(string $key): shape {
        return self::get($key) ?? new \qtype_brickbuild\shape\missing($key);
    }

    /**
     * Forget the shapes collected, so they are collected again; for tests.
     */
    public static function reset(): void {
        self::$shapes = null;
    }
}
