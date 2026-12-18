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

/**
 * A hint for a brickbuild question: as question_hint_with_parts, and it can
 * lock the bricks that are right and show where the next brick goes, which
 * help children who cannot read the hint's text.
 *
 * Stored in question_hints.options as a comma separated list of "lock" and "next".
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hint extends \question_hint_with_parts {
    /** Option: the bricks that are right cannot be moved. */
    const LOCK = 'lock';
    /** Option: the next brick of the answer is outlined where it goes. */
    const NEXT = 'next';

    /** @var bool whether the bricks that are right are locked. */
    public $lockcorrect;
    /** @var bool whether the next brick is outlined. */
    public $shownext;

    /**
     * Make a hint.
     *
     * @param int $id the hint id.
     * @param string $hint the hint text.
     * @param int $hintformat the format of the hint text.
     * @param bool $shownumcorrect whether to show the number of bricks that are right.
     * @param bool $clearwrong whether to take away the wrong bricks.
     * @param bool $lockcorrect whether to lock the bricks that are right.
     * @param bool $shownext whether to outline the next brick.
     */
    public function __construct($id, $hint, $hintformat, $shownumcorrect, $clearwrong, $lockcorrect, $shownext) {
        parent::__construct($id, $hint, $hintformat, $shownumcorrect, $clearwrong);
        $this->lockcorrect = (bool) $lockcorrect;
        $this->shownext = (bool) $shownext;
    }

    /**
     * Make a hint from a question_hints record.
     *
     * @param \stdClass $row
     * @return hint
     */
    public static function load_from_record($row) {
        $options = self::parse_options($row->options ?? '');
        return new self(
            $row->id,
            $row->hint,
            $row->hintformat,
            $row->shownumcorrect,
            $row->clearwrong,
            in_array(self::LOCK, $options),
            in_array(self::NEXT, $options)
        );
    }

    /**
     * The options in a question_hints.options value.
     *
     * @param string|null $value
     * @return string[] LOCK and NEXT, as set.
     */
    public static function parse_options(?string $value): array {
        return array_values(array_intersect(array_map('trim', explode(',', (string) $value)), [self::LOCK, self::NEXT]));
    }
}
