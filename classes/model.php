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
 * A model built from bricks: a response, or the answer a question wants.
 *
 * As a string a model is "type:col,row" for each brick, separated by
 * semicolons, where type is the typeno of the brick type and col, row is the
 * brick's bottom left cell, with row 0 on the baseplate. The canonical string
 * lists the bricks by row, then column, then type, so equal models give equal
 * strings.
 *
 * A model only holds what was parsed. clean() checks it against a question's
 * brick types and canvas and keeps only the bricks that could really be there.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class model {
    /** Reason a brick was left out: its type is not in the question. */
    const REJECT_TYPE = 'type';
    /** Reason a brick was left out: it is not all on the canvas. */
    const REJECT_BOUNDS = 'bounds';
    /** Reason a brick was left out: it is where another brick is. */
    const REJECT_OVERLAP = 'overlap';
    /** Reason a brick was left out: there are no more of its type. */
    const REJECT_QUANTITY = 'quantity';
    /** Reason a brick was left out: it is not resting on anything. */
    const REJECT_SUPPORT = 'support';

    /** Most bricks a model can have, whatever the canvas. */
    const MAX_BRICKS = 400;

    /** @var array[] the bricks, each ['type' => int, 'col' => int, 'row' => int], in canonical order. */
    protected $bricks = [];

    /**
     * Make a model from bricks.
     *
     * @param array[] $bricks each ['type' => int, 'col' => int, 'row' => int].
     */
    public function __construct(array $bricks = []) {
        foreach ($bricks as $brick) {
            $this->bricks[] = ['type' => (int) $brick['type'], 'col' => (int) $brick['col'], 'row' => (int) $brick['row']];
        }
        usort($this->bricks, [self::class, 'compare']);
    }

    /**
     * Order bricks by row, then column, then type.
     *
     * @param array $a
     * @param array $b
     * @return int
     */
    protected static function compare(array $a, array $b): int {
        return [$a['row'], $a['col'], $a['type']] <=> [$b['row'], $b['col'], $b['type']];
    }

    /**
     * Read a model from its string. Parts that are not "type:col,row" with
     * small whole numbers are left out, as is anything after the first
     * $maxbricks parts.
     *
     * @param string|null $value
     * @param int $maxbricks
     * @return self
     */
    public static function parse(?string $value, int $maxbricks = self::MAX_BRICKS): self {
        $bricks = [];
        $value = trim((string) $value);
        if ($value === '') {
            return new self();
        }
        foreach (array_slice(explode(';', $value, $maxbricks + 1), 0, $maxbricks) as $part) {
            if (preg_match('/^(\d{1,3}):(\d{1,2}),(\d{1,2})$/', trim($part), $matches)) {
                $bricks[] = ['type' => (int) $matches[1], 'col' => (int) $matches[2], 'row' => (int) $matches[3]];
            }
        }
        return new self($bricks);
    }

    /**
     * The model as a canonical string.
     *
     * @return string
     */
    public function to_string(): string {
        return implode(';', array_map(fn($brick) => "{$brick['type']}:{$brick['col']},{$brick['row']}", $this->bricks));
    }

    /**
     * The bricks, in canonical order.
     *
     * @return array[] each ['type' => int, 'col' => int, 'row' => int].
     */
    public function get_bricks(): array {
        return $this->bricks;
    }

    /**
     * The number of bricks.
     *
     * @return int
     */
    public function count(): int {
        return count($this->bricks);
    }

    /**
     * How many bricks there are of each type.
     *
     * @return array typeno => count.
     */
    public function count_by_type(): array {
        $counts = [];
        foreach ($this->bricks as $brick) {
            $counts[$brick['type']] = ($counts[$brick['type']] ?? 0) + 1;
        }
        ksort($counts);
        return $counts;
    }

    /**
     * Check the model against a question, bottom up, keeping the bricks that
     * could be there: of a known type, on the canvas, not where another brick
     * is, not more of a type than the tray holds and, with gravity, resting on
     * the baseplate or on studs of a brick below.
     *
     * @param \stdClass[] $types brick types, typeno => record.
     * @param int $width canvas width in studs.
     * @param int $height canvas height in rows.
     * @param bool $gravity whether bricks must be supported.
     * @return array [the model of the bricks kept, [[brick, reason], ...] for those left out].
     */
    public function clean(array $types, int $width, int $height, bool $gravity): array {
        $placed = [];
        $rejected = [];
        // Cell "col,row" => true, for the cells filled by placed bricks.
        $filled = [];
        $used = [];

        foreach ($this->bricks as $brick) {
            $type = $types[$brick['type']] ?? null;
            $reason = null;
            if (!$type) {
                $reason = self::REJECT_TYPE;
            } else if ($brick['col'] + $type->width > $width || $brick['row'] + $type->height > $height) {
                $reason = self::REJECT_BOUNDS;
            } else if ($this->overlaps($brick, $type, $filled)) {
                $reason = self::REJECT_OVERLAP;
            } else if ($type->quantity > 0 && ($used[$brick['type']] ?? 0) >= $type->quantity) {
                $reason = self::REJECT_QUANTITY;
            }
            if ($reason) {
                $rejected[] = [$brick, $reason];
                continue;
            }
            foreach (bricks::get_cells($type) as [$c, $r]) {
                $filled[($brick['col'] + $c) . ',' . ($brick['row'] + $r)] = true;
            }
            $used[$brick['type']] = ($used[$brick['type']] ?? 0) + 1;
            $placed[] = $brick;
        }

        if ($gravity) {
            [$placed, $unsupported] = $this->supported_only($placed, $types);
            foreach ($unsupported as $brick) {
                $rejected[] = [$brick, self::REJECT_SUPPORT];
            }
        }
        return [new self($placed), $rejected];
    }

    /**
     * Keep the bricks that rest on something: on the baseplate, or with a foot on
     * a stud of a brick that rests on something, and so on up. Worked out until
     * nothing changes, so it does not matter which order the bricks are in, even
     * for shapes whose feet are higher than their lowest cells.
     *
     * @param array[] $bricks
     * @param \stdClass[] $types
     * @return array [bricks that rest on something, bricks that do not].
     */
    protected function supported_only(array $bricks, array $types): array {
        $supported = [];
        // Cell "col,row" => true, for the cells just above the studs of supported bricks.
        $studs = [];
        do {
            $changed = false;
            foreach ($bricks as $i => $brick) {
                if (isset($supported[$i])) {
                    continue;
                }
                $type = $types[$brick['type']];
                foreach (bricks::get_feet($type) as [$c, $r]) {
                    $row = $brick['row'] + $r;
                    if ($row === 0 || isset($studs[($brick['col'] + $c) . ',' . $row])) {
                        $supported[$i] = true;
                        foreach (bricks::get_studs($type) as [$sc, $sr]) {
                            $studs[($brick['col'] + $sc) . ',' . ($brick['row'] + $sr)] = true;
                        }
                        $changed = true;
                        break;
                    }
                }
            }
        } while ($changed);
        return [array_values(array_intersect_key($bricks, $supported)), array_values(array_diff_key($bricks, $supported))];
    }

    /**
     * Whether a brick would fill a cell that is already filled.
     *
     * @param array $brick
     * @param \stdClass $type
     * @param array $filled filled cells, "col,row" => true.
     * @return bool
     */
    protected function overlaps(array $brick, \stdClass $type, array $filled): bool {
        foreach (bricks::get_cells($type) as [$c, $r]) {
            if (isset($filled[($brick['col'] + $c) . ',' . ($brick['row'] + $r)])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Match this model with an answer. A brick matches an answer brick of the
     * same type in the same cell. When the model may be anywhere, it is moved
     * by whichever offset matches the most bricks; with gravity it only moves
     * sideways, since both stand on the baseplate.
     *
     * @param model $answer
     * @param bool $anywhere whether the model may be moved to match.
     * @param bool $gravity whether bricks must be supported.
     * @return array [index in this model => index in the answer] for each brick that matches.
     */
    public function match(model $answer, bool $anywhere, bool $gravity): array {
        return $this->match_with_offset($answer, $anywhere, $gravity)[0];
    }

    /**
     * Match this model with an answer, as match(), and say how far this model
     * was moved to match it.
     *
     * @param model $answer
     * @param bool $anywhere whether the model may be moved to match.
     * @param bool $gravity whether bricks must be supported.
     * @return array [matches as from match(), columns moved, rows moved].
     */
    public function match_with_offset(model $answer, bool $anywhere, bool $gravity): array {
        $offsets = ['0,0' => [0, 0]];
        if ($anywhere) {
            foreach ($this->bricks as $brick) {
                foreach ($answer->bricks as $answerbrick) {
                    if ($brick['type'] !== $answerbrick['type']) {
                        continue;
                    }
                    $dcol = $answerbrick['col'] - $brick['col'];
                    $drow = $gravity ? 0 : $answerbrick['row'] - $brick['row'];
                    $offsets["{$dcol},{$drow}"] = [$dcol, $drow];
                }
            }
        }

        $answerindex = [];
        foreach ($answer->bricks as $i => $brick) {
            $answerindex["{$brick['type']}:{$brick['col']},{$brick['row']}"] = $i;
        }

        $best = [[], 0, 0];
        foreach ($offsets as [$dcol, $drow]) {
            $matches = [];
            foreach ($this->bricks as $i => $brick) {
                $key = $brick['type'] . ':' . ($brick['col'] + $dcol) . ',' . ($brick['row'] + $drow);
                if (isset($answerindex[$key])) {
                    $matches[$i] = $answerindex[$key];
                }
            }
            if (count($matches) > count($best[0])) {
                $best = [$matches, $dcol, $drow];
            }
        }
        return $best;
    }

    /**
     * A model of only some of the bricks.
     *
     * @param int[] $indexes indexes in this model.
     * @return self
     */
    public function subset(array $indexes): self {
        return new self(array_intersect_key($this->bricks, array_flip($indexes)));
    }
}
