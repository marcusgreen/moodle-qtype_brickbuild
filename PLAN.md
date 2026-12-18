# qtype_brickbuild — Implementation Plan

*Moodle 4.5+ / 5.x question type. Author: Marcus Green.*

## 1. Summary

A question type where the teacher shows **a picture of a model** built from toy
building bricks (the chunky, stackable kind small children play with). The student
builds the same model on a canvas by dragging bricks from a tray. The tray holds the
**brick types set up in the question**: size, shape, colour and how many of each.
The response is graded by comparing the student's model with the teacher's model.

Audience: young learners and anyone practising visual matching, counting, colours,
spatial reasoning, symmetry and following a plan ("build this tower", "copy this
bridge", "make the house with 3 red bricks and 2 blue").

Do not use the word LEGO (or Duplo) in the plugin, strings or docs; it is a
trademark. Use "bricks" or "building bricks".

### Reference plugins and what we take from each

| Plugin | Borrow |
|---|---|
| `local_imageeditor` | The picture element in the edit form: upload, drop, crop, rotate, flip, AI generation. `maxsize` option (already exists, clamped to `MAX_SIZE_LIMIT` 2000) |
| `qtype_jigsaw` | Overall shape of the plugin: server-rendered SVG with JS only adding interaction, normalised/grid coordinates, pointer + keyboard drag, live region, `core/pending`, edit-form live preview through a web service (one copy of the drawing code, in PHP), hints with extra options, "check unfinished" setting, settings defaults, examples XML, behat helpers, build-amd.sh |
| `qtype_imageselect` | Combined feedback, countback grading, confetti on correct, mobile app pattern |
| `qtype_ddimageortext` | Unlimited "infinite" drag sources (a tray item that can be dragged out many times) |

## 2. Key design decisions (see section 18)

1. **2D side view on a grid.** The canvas is a wall of stud-sized cells seen from the
   front, like a child building upwards on a baseplate. A brick is *w* studs wide and
   *h* units high and occupies a rectangle of cells. Side view is what children
   recognise from a photo of a tower, it is easy to drag on touch screens and it can
   be graded exactly. Isometric 3D is out of scope (could be a later "view" option).
2. **The model, not the picture, is the answer.** The picture is only what the student
   looks at. The teacher builds the answer model in the edit form with the same builder
   the student uses. The picture can be:
   - **uploaded** with `local_imageeditor` (a photo of a real model, or an AI image), or
   - **drawn from the model** by the server (SVG of the answer), so the picture can never
     disagree with the answer. This is the default; a teacher who uploads a photo is
     told to check that the model in the form matches it.
3. **Brick types belong to the question.** Each question has its own list of brick
   types (a repeat group in the form). A type is shape + width + height + colour +
   quantity. Types not used in the answer are allowed and act as distractors.
4. **Bricks are drawn by the server as SVG.** `classes/bricks.php` makes the outline of
   each shape (studs on top, simple shading). The page gets one `<symbol>` per brick
   type and every brick is a `<use>` of its symbol, so the JS never needs to know how
   to draw a shape. Review and no-JS pages show the real model.
5. **Grid coordinates, integers only.** Positions are whole cells (`col,row`, row 0 at
   the bottom). No tolerance maths, no floats, nothing to clamp except bounds.
6. **Gravity (support rule).** Optional per question, on by default: a brick must rest
   on the baseplate or on at least one stud of a brick below it. The builder drops a
   released brick to the lowest free place below it (a short fall animation), so
   children cannot leave bricks floating. Off allows free placement (useful for
   pictures and patterns rather than structures).
7. **Server never trusts the client.** Grading re-parses every brick, rejects unknown
   types, out-of-bounds and overlapping bricks, and enforces quantities.

## 3. Teacher experience (edit form)

`edit_brickbuild_form.php` extends `question_edit_form`.

- **General** – name, question text ("Build this model"), default mark, general feedback.
- **Bricks** (repeat group, starts with 4 rows, "Add 2 more brick types")
  - Shape: *Brick* / *Slope left* / *Slope right* / *Arch* / *Round top* / *Plate*
    (one row high, drawn thinner, see 18.4) / *Window*.
  - Width (1–8 studs), Height (1–3 units). Some shapes fix or limit these (arch ≥ 3 wide,
    slope ≥ 2 wide).
  - Colour: a select of ~10 named, high-contrast colours (red, blue, yellow, green,
    orange, purple, white, black, brown, pink). Named colours, not a free picker, so
    colours can be announced ("red brick, 4 wide") and tell apart in the answer.
  - Quantity: number available in the tray, or *Unlimited*.
  - Defaults: a starter set (2×1 red, 4×1 blue, 2×1 yellow, 2×1 slope green) from the
    site settings.
- **Canvas**
  - Width (6–24 studs) and height (4–16 units). Default 12 × 8.
  - Gravity (checkbox, default on).
  - Position matters: *Exact place* / *Anywhere on the baseplate* (default) – see 7.
  - Show grid lines on the canvas (checkbox).
- **Answer model** – the builder (same AMD module as the attempt, in "author" mode)
  with the tray of the brick types above. Writes the hidden `answermodel` field.
  Re-reads the brick type rows when they change (live preview, as jigsaw's preview).
  Editing or deleting a brick type that is in the model removes those bricks with a
  warning.
- **Picture**
  - Source: *Draw it from the answer model* (default) / *Upload a picture*.
  - `local_imageeditor` element (`brickimage`, `maxsize` 1200), shown when *Upload*.
  - Alt text for the picture (required when uploaded; generated when drawn, e.g.
    "A model of 7 bricks: 2 red 2-wide bricks at the bottom…", which teachers can edit).
- **Grading** – *Partial* (per brick, see 7) or *All or nothing*.
- **Combined feedback** + **Multiple tries** (penalty, hints with `shownumcorrect`,
  `clearwrong`, plus brickbuild hint options in 9).

Validation: at least one brick type; no duplicate types (same shape, size, colour);
answer model not empty; every answer brick uses a defined type; answer fits the canvas,
has no overlaps and (with gravity) is supported; answer does not use more of a type
than its quantity; upload chosen ⇒ picture present.

## 4. Student experience (attempt)

```
+---------------------------------------------------------------+
| Build this model.                                             |
|                                                               |
|  +-------------+   +---------------------------------------+  |
|  |  [picture]  |   |                canvas                 |  |
|  |   of the    |   |            ▭▭                         |  |
|  |   model     |   |          ▭▭▭▭▭▭                       |  |
|  +-------------+   |██████████ baseplate ██████████████████|  |
|                    +---------------------------------------+  |
|  Tray:  [▭▭ red ×3] [▭▭▭▭ blue ∞] [◢ green ×2] [▭▭ yellow ×1] |
|  [Undo] [Remove brick] [Clear]          5 bricks placed (live) |
+---------------------------------------------------------------+
```

- Picture beside the canvas on wide screens, above it on narrow ones. Picture can be
  opened larger (modal) for small screens.
- **Tray**: one button per brick type showing the brick and how many are left. Dragging
  from the tray makes a new brick; when a type runs out its button is disabled
  ("none left").
- **Drag**: Pointer Events with `setPointerCapture` (mouse, touch, pen). A ghost shows
  where the brick will land, snapped to the grid; red ghost if the place is blocked.
  With gravity the brick falls to rest. Drag a placed brick to move it; drag it back to
  the tray (or off the canvas) to remove it.
- **Click/tap to place**: tap a tray brick, then tap a canvas cell.
- **Keyboard** (WCAG 2.1.1, 2.5.7):
  - Tray buttons and placed bricks are in a roving tabindex group.
  - `Enter/Space` on a tray brick picks up a new one onto the canvas at a start cell;
    arrows move it a cell; `Enter` puts it down; `Esc` cancels.
  - On a placed brick: `Enter` picks it up, `Delete`/`Backspace` removes it.
  - `Ctrl+Z` undo.
- **Live region** (`aria-live="polite"`): "Red brick, 2 wide, placed at column 3, row 1,
  on top of the blue brick. 5 bricks placed."
- Every change writes the hidden response input immediately (autosave and Check
  need no extra hooks).
- **Undo** (client-side stack, per page load), **Clear** (remove all, with confirm in
  the page, not a JS `confirm()`).
- Readonly (review): model shown with ✓/✗ on each brick; missing answer bricks shown as
  dashed outlines; "Show correct answer" shows the answer model.
- Correct → confetti (as jigsaw), off with reduced motion.

## 5. Data model

### `qtype_brickbuild_options` (one row per question)

| Field | Type | Notes |
|---|---|---|
| id | int | |
| questionid | int FK | |
| canvaswidth | int(2) | studs, default 12 |
| canvasheight | int(2) | units, default 8 |
| gravity | int(1) | default 1 |
| positionmode | int(2) | 0 exact, 1 anywhere (translation) |
| showgrid | int(1) | |
| gradingmode | int(2) | 0 partial, 1 all-or-nothing |
| checkpartial | int(1) | as jigsaw: whether Check marks an unfinished model |
| imagesource | int(2) | 0 drawn from model, 1 uploaded |
| imagealt | text | |
| answermodel | text | canonical brick list (format in 6) |
| correctfeedback(+format), partiallycorrectfeedback(+format), incorrectfeedback(+format), shownumcorrect | | standard combined feedback |

### `qtype_brickbuild_bricks` (brick types, one row per type)

| Field | Type | Notes |
|---|---|---|
| id | int | |
| questionid | int FK | |
| typeno | int(3) | 0-based, stable key used in responses (not the row id, so backup/restore and XML need no remapping) |
| shape | char(20) | `brick`, `slopeleft`, `sloperight`, `arch`, `round`, `plate`, `window` |
| width | int(2) | studs |
| height | int(2) | units |
| colour | char(20) | named colour key |
| quantity | int(3) | 0 = unlimited |

### File areas (component `qtype_brickbuild`)

- `brickimage` (itemid = question id) — the uploaded picture, only if `imagesource` = 1.
- Standard `questiontext`, `generalfeedback`, combined feedback, `hint`.

## 6. Response format

Unlike jigsaw the number of bricks varies, so the response is **one field**:

- `model` → `PARAM_RAW_TRIMMED`, `"t:c,r;t:c,r;…"` where `t` is `typeno`, `c` column,
  `r` row of the brick's bottom-left cell. Stored **sorted** (by r, c, t) so equal
  models give equal strings (`is_same_response`, response analysis).
- Hard cap on bricks in a response so a crafted request cannot make grading slow:
  `model::MAX_BRICKS` (400) when parsing; the canvas size limits it further, since
  overlapping bricks are dropped.
- Same format for `answermodel`. One parser, `model::parse()`, used for both.

`summarise_response()`: "7 bricks: 3 red 2-wide, 2 blue 4-wide, …".

No first-step qt vars are needed (the tray is the same at every start). Hints that
lock bricks store `_locked` (see 9).

## 7. Grading

`classes/model.php` – value object: parse, validate (bounds, overlaps, unknown types,
quantities, support), canonical string, compare.

- A student brick **matches** an answer brick if it is the same type (shape, size,
  colour) at the same cell.
- **Anywhere** mode: the student model may be shifted left/right (and up, if gravity is
  off) by any offset. Try each offset that lines up one student brick with one answer
  brick of the same type (at most n × m offsets, n,m ≤ 100) and keep the best. With
  gravity on only horizontal shifts make sense, since both rest on the baseplate.
- **Partial**: `matched / max(answer bricks, student bricks)` – extra bricks cost marks,
  so "use every brick" never earns full marks.
- **All or nothing**: 1 when matched = answer bricks = student bricks, else 0.
- Invalid responses (overlap, floating with gravity on, too many of a type) can only
  come from a tampered request; parse drops the invalid bricks, then grades the rest.

Same-coloured bricks that make the same shape in a different way (two 2-wide
instead of one 4-wide) score 0 for those cells (decision 18.3).

Support (gravity): each shape has *stud columns* (where a brick above can rest) and
*feet columns* (where it rests on a brick below). Bricks, plates, windows and arches
have studs on every column; a slope only on its high end; a round top on none. Every
shape stands on all its columns except an arch, which stands on its two ends.

## 8. Server classes

### `questiontype.php` — `qtype_brickbuild extends question_type`

- `extra_question_fields()` – options table.
- `save_question_options()` – options, brick type rows (delete + insert by typeno),
  `file_save_draft_area_files()` for `brickimage`, combined feedback, hints.
- `get_question_options()` – loads brick types into `$question->options->bricks`.
- `initialise_question_instance()`, `move_files()`, `delete_files()`.
- `import_from_xml()` / `export_to_xml()` – options, `<brick>` elements, answer model,
  picture as base64 `<file>`.
- `get_random_guess_score()` – 0. `get_possible_responses()` – per answer brick:
  placed / not placed.

### `question.php` — `qtype_brickbuild_question extends question_graded_automatically_with_countback`

- `get_expected_data()` → `['model' => PARAM_RAW_TRIMMED]`.
- `get_correct_response()` → answer model string.
- `get_num_parts_right()` → `[matched, answer bricks]`.
- `grade_response()`, `compute_final_grade()` (countback).
- `is_gradable_response()` – at least one valid brick.
- `is_complete_response()` – the model has at least as many bricks as the answer
  (it looks finished); with `checkpartial`, as soon as it has one brick.
- `get_validation_error()` – "Your model has 2 bricks. The model in the picture has 3."
  The count is no give-away: the picture shows it.
- `is_same_response()` – canonical string compare.
- `clear_wrong_from_response()` – remove unmatched bricks (and, with gravity, anything
  left floating above them).
- `check_file_access()` – `brickimage` plus combined feedback and hints.

### `renderer.php` — `qtype_brickbuild_renderer extends qtype_with_combined_feedback_renderer`

- `formulation_and_controls()` – question text, picture (uploaded file URL or the drawn
  SVG), canvas SVG with `<symbol>` defs, tray, controls, hidden input, live region.
  Data attributes: canvas size, gravity, brick types (typeno, w, h, quantity, label),
  readonly, locked bricks.
- Templates `templates/question.mustache`, `templates/tray.mustache`,
  `templates/model.mustache` (SVG of a model, reused for picture, review, correct
  answer and preview).
- `js_call_amd('qtype_brickbuild/builder', 'init', [$qa->get_outer_question_div_unique_id()])`.
- `specific_feedback()`, `correct_response()`.
- No JS: picture plus a notice; response stays empty.

### `classes/bricks.php`

Shapes with their allowed sizes, stud and feet columns, labels ("red brick, 2 wide"),
validation of a brick type, the SVG paths of each shape, and the colour table (fill,
edge, highlight). The canvas is the same light colour (#e8eef3) in light and dark
themes. Every edge has at least 3:1 contrast with its fill, so two bricks of one
colour side by side can be told apart, and the edge or the fill has at least 3:1
with the canvas. A plate fills its row, with a seam across it: drawn thinner, it
would leave a gap under the brick on top.

### `classes/external/get_preview.php`

*(Done early, for a live preview in the form.)* `qtype_brickbuild_get_preview` (AJAX, logged in, `moodle/question:add`, `editmine` or `editall` in the context):
brick type rows in → `<symbol>` defs + tray HTML out. Used by the edit form so the
builder there draws the types the teacher is editing. Same pattern as jigsaw.

## 9. Hints

`question_hint_with_parts` (`shownumcorrect`, `clearwrong`) plus options stored in
`question_hints.options`:

- **Lock correct bricks** – matched bricks stay and cannot be moved (`_locked`).
- **Show next brick** – the next answer brick (bottom-up order) appears as a dashed
  outline on the canvas.

## 10. Settings (`settings.php`)

- Default canvas width / height, gravity, position mode, grid lines.
- Default starter brick types (shape, size, colour) for new questions.
- Max bricks per response (default 100).
- Check unfinished models (as jigsaw).
- Confetti on correct.
- Link to `local_imageeditor` settings for AI pictures.

## 11. JavaScript (AMD, ES6 `amd/src`, grunt via `build-amd.sh`)

| Module | Responsibility |
|---|---|
| `builder.js` | Entry: scope by unique id, read config, mode (attempt / author / readonly), wire parts |
| `grid.js` | Occupancy grid, pixel ↔ cell, `canPlace()`, `dropToRest()` (gravity), `ResizeObserver` |
| `drag.js` | Pointer drag from tray and canvas, ghost, remove by dropping on tray |
| `keyboard.js` | Roving tabindex, pick up / move / put down / delete / undo, announcements (`core/str`) |
| `state.js` | Brick list ↔ canonical string ↔ hidden input, undo stack, quantity counts |
| `confetti.js` | Copied from jigsaw |

- `grid.js` and `state.js` mirror `model.php` rules; PHP stays the authority.
- `transform: translate()` while dragging; DOM updated on drop.
- `core/pending` around fall/snap animations for behat; `prefers-reduced-motion`
  turns them off.
- No globals, so several questions (and the edit form's builder) work on one page.

## 12. Moodle app

Later phase, as jigsaw/imageselect: `db/mobile.php`, `classes/output/mobile.php`,
bundled builder JS in `mobile/`.

## 13. Backup / restore, privacy, import/export

- Backup: options element + `bricks` child elements; file area `brickimage`. Responses
  use `typeno`, so nothing to remap.
- Privacy: `null_provider`.
- XML round-trip including brick types, answer model and picture.

## 14. Accessibility

- Building is possible with the keyboard alone; dragging is never the only way.
- Bricks announced by colour **and** size/shape ("red brick, 2 wide"); colours also
  given a pattern or letter in the tray for colour-blind users (setting or always on,
  decide in phase 6).
- Picture alt text required (or generated for drawn pictures).
- ✓/✗ in review by shape as well as colour.
- Touch targets ≥ 44 px: cells shrink only to a minimum size, then the canvas scrolls.
- Reduced motion respected.

## 15. Security

- `model` parsed strictly: integers only, typeno must exist, cap on brick count,
  bounds/overlap/quantity checks; nothing echoed unescaped.
- Colours and shapes are keys from fixed lists, never raw CSS/SVG from the form.
- `answermodel` validated on save with the same parser.
- `check_file_access()` limited to own areas; web service checks context capability
  and validates every brick type parameter.
- No new capabilities.

## 16. Testing

- **PHPUnit**: `model_test.php` (parse, canonical order, bounds, overlap, gravity
  support, quantities, malformed input), `bricks_test.php` (sizes, studs, feet, labels; SVG per shape in phase 4),
  `question_test.php` (exact vs anywhere, partial with extra bricks, all-or-nothing,
  clear wrong), `questiontype_test.php` (save/load, XML), `walkthrough_test.php`
  (deferred, interactive with hints/lock, immediate), `backup_test.php`,
  `form/edit_form_test.php` (validation), `external/get_preview_test.php`.
- **Behat**: create question with brick types and answer model (keyboard steps),
  attempt with keyboard, custom step "I place brickbuild brick "red 2-wide" at column C
  row R", review, two questions on one page.
- **Manual**: Chrome, Firefox, Safari iPad, Android; mouse, touch, keyboard, NVDA,
  VoiceOver.

## 17. Phases

1. **Skeleton** *(done)* – version.php (depends on `local_imageeditor` 2026121700), install.xml
   (two tables), lang, privacy, stubs, icon. Installs cleanly.
2. **Model + grading** – `model.php`, `bricks.php` (geometry, no drawing yet),
   question.php grading, response analysis. PHPUnit. Testable with no UI. *Done.*
3. **Edit form + storage** *(done)* – brick type repeat group, canvas options,
   picture, `answermodel` typed in as text for now, save/load, XML, backup. The typeno
   of a brick type is its row number in the form, so emptying a row (shape *None*)
   does not renumber the others.
4. **Rendering** *(done)* – SVG paths in `bricks.php`, SVG symbols, model template, picture drawn from model, tray, review
   marks.
5. **Builder JS** *(done, without Behat)* – drag, gravity, keyboard, hidden input, undo/clear, live region;
   then author mode in the edit form via `get_preview`. Behat.
6. **Young learners** *(done; colour patterns still to do)* – everything a child who cannot read needs, section 19.
   It takes in the hints (lock, next brick), confetti and colour-blind aids that were
   planned for polishing.
7. **Polish** – settings defaults, responsive layout, Behat, README, user docs,
   example questions.
8. **Moodle app**.

## 18. Decisions (agreed 2026-12-18)

1. **View** – 2D side view on a grid (section 2.1). Top-down and isometric 3D are out
   of scope.
2. **Picture** – drawn from the answer model by default; uploading a picture with
   `local_imageeditor` is optional, with a warning to check the model matches it.
3. **Matching** – per brick: same type at the same cell (section 7). Cell-colour
   matching is not offered.
4. **Grid unit** – one brick height = one row. The *Plate* shape is a whole row
   high and drawn thinner, not a third-height brick.
5. **Slopes** – left and right slopes are separate brick types; there is no flip
   action (drop the `F` key in section 4).
6. **Position** – default *Anywhere on the baseplate*; *Exact* stays as a per-question
   option.
7. **Gravity** – on by default.

## 19. Young learners who cannot read yet (agreed 2026-12-18)

The bricks, the picture and the ticks are already pictures, so the building itself
needs no reading. What still needs reading is listed here, with the change for each.
The teacher's side (the edit form) is unchanged: teachers can read.

### 19.1 What a child has to read today

| Where | Text now | Change |
|---|---|---|
| Question text | "Build the house in the picture." | **Question audio** (19.2), and the picture is the main instruction |
| Captions | "Build this", "Your model" | An icon (eye, hand) before each; the words stay, small |
| Help under the tray | "Drag bricks from the tray onto..." | Young mode: hidden, replaced by a **show-me animation** (19.4) |
| Undo, Clear | Words on buttons | **Icon buttons** (undo arrow, bin) with the words as their labels |
| Tray counts | "×3", "∞" | **Dots**: three dots for 3 left, no mark for unlimited, an empty greyed button for none left |
| Check, Try again | Moodle's own buttons | Young mode: a big tick icon added to Check and a round arrow to Try again, by CSS for this question type only |
| Validation | "Your model has 2 bricks. The model in the picture has 3." | **A brick counter**: 3 brick outlines with 2 filled, beside the words |
| Feedback | "Well done! ..." | **Confetti** and a happy tune when right, a gentle sound when not (19.5); the ticks and the brick counter say the rest |
| Hints | "Start with the bricks at the bottom." | **Picture hints** (19.3) |
| Brick names | "red brick, 2 wide" | Only for screen readers and tooltips; nothing to change |

### 19.2 Hearing the words

- **Question audio**, as in qtype_imageselect: an optional audio file in the form
  (file area `questionaudio`), played with a large play button beside the question
  text. Backup, restore and XML carry it, as imageselect does.
- **Recorded audio only** (decision 2): no speech made by the browser, whose voices
  vary too much between devices. So feedback and hints must work without words:
  the ticks, the brick counter, the picture hints, confetti and sounds.
- Nothing plays by itself: browsers block sound before a tap, and a classroom of
  tablets talking at once is not wanted.

### 19.3 Hints with pictures, not words

From the plan's section 9, built now because they need no reading. Each hint can turn
on any of these, beside its text:

- **Show the next brick** – the next brick of the answer, bottom up, appears as a
  dashed outline on the canvas, where it goes.
- **Lock the right bricks** – bricks that are right stay put, with a small padlock,
  so a child cannot knock them off by mistake.
- **Clear the wrong bricks** – Moodle's own option, already there.

And a question option **Guide on the canvas**: none, or a faint outline of the whole
model on the canvas, for the youngest children. With a guide, the position is
exact, since the guide shows where to build.

### 19.4 Learning how to build without words

- **Show-me animation**: the first time a child opens a brickbuild question (and again
  from a "?" button), a hand drags a brick from the tray onto the canvas and lets go;
  the brick falls into place. A still arrow from tray to canvas when the device asks
  for reduced motion. Remembered in the browser's local storage, so it is not repeated
  on every question. Moodle empties local storage at each login (and, with JavaScript
  caching off, on every page), so in practice it plays once per login.
- **Forgiving drags** (young mode): letting go of a brick outside the canvas puts it
  back where it was instead of taking it away; to take a brick away, drop it on a
  **bin** beside the tray. Small hands drag off the canvas by accident; a bin is a
  thing a child can see and understand.
- **Bigger targets** (young mode): tray buttons at least 64 px, and the canvas keeps
  cells at least 48 px wide, scrolling sideways on small screens rather than
  shrinking.

### 19.5 Feedback a child can see and hear

- **Confetti** when the whole model is right, copied from qtype_imageselect (as
  jigsaw did), off when the device asks for reduced motion.
- **Sounds** made with the browser's Web Audio API, so there are no sound files to
  license: a soft click when a brick lands, a pop when one is taken away, a short
  tune when the model is right. A mute button (speaker icon) beside Undo; muted is
  remembered until the student next logs in (local storage, which Moodle empties at login).
- In review the ticks and crosses already say right or wrong by shape and colour.

### 19.6 Settings

*Renamed 2026-12-18:* the switch is **Extra help** (field `extrahelp`), under the form
heading **Help for students** with the question audio and the guide. It helps young
children who cannot read, and equally beginners or students on a small touchscreen,
so it is not named after young learners. Below, "young mode" means extra help.


- A per-question checkbox **Young learners**, default from a site setting, which turns
  on the young-mode parts above: the hidden help text and show-me animation,
  forgiving drags with the bin, bigger targets, sounds, and the icons on Check and
  Try again.
- Always on, for everyone, because they help older students too: icon buttons with
  their words, tray dots, the brick counter, question audio, picture hints, the guide
  option, confetti.

### 19.7 Accessibility

Hiding words on screen must not hide them from screen readers: every icon keeps its
words as its accessible name, the help text stays in the keyboard help, and sounds
and speech never replace the live-region announcements. Colour-blind aids (a pattern
or letter on each colour, section 14) are part of this phase, since young children
are also told bricks apart by colour.

### 19.8 Testing

PHPUnit for the new options, hints, file area, backup and XML; Behat for hints and the
bin; and, most useful, watching a few children of 4 to 6 try two or three questions
on a tablet, without help, before calling it done.

### 19.9 Decisions (agreed 2026-12-18)

1. **Young-mode switch** per question, with the parts in 19.6 always on.
2. **Recorded audio only**: question audio from the teacher; no browser speech.
3. **Sounds** on by default in young mode, with a mute button.
4. **Guide on the canvas** as a question option.
5. **Bin** for taking bricks away in young mode. *Changed 2026-12-18:* dragging a brick
   off the canvas takes it away in every mode, and its tray count goes back up; the bin
   is a visible place to do the same.

### 19.10 Order of work

1. Settings and storage: `youngmode`, `guide` and the hint options (lock, next brick);
   the `questionaudio` file area; form, XML, backup. PHPUnit.
2. Always-on parts: icon buttons, tray dots, brick counter, question audio player,
   guide, picture hints, confetti, colour patterns.
3. Young mode: hidden help, show-me animation, bin and forgiving drags, bigger
   targets, Check and Try again icons, sounds with mute.
4. Test in Chrome on a tablet-sized window, then with children.

## 20. Shapes from other plugins (done 2026-12-18)

Moodle lets only activity modules, editors, admin tools and local plugins have
sub-plugins, so other plugins add shapes with a hook instead:
`\qtype_brickbuild\hook\collect_shapes`, dispatched once per request by
`\qtype_brickbuild\shapes`. The shapes that come with brickbuild are classes in
`classes/shape` like any other, so third-party shapes work the same way.

- A shape is a class extending `\qtype_brickbuild\shape\shape`: key, names, sizes,
  the cells it fills, its studs and feet as `[column, row]` cells, and its drawing.
  Shapes need not fill their bounding box (an L, stairs, a ledge).
- Keys from other plugins are `component:name`; `shape` is now char(100).
- Support is worked out until nothing changes, on the server and in the builder, so a
  brick may rest on one that comes later in the list (feet above a shape's lowest row).
- A shape that is not installed stands in as a plain brick; the form keeps it in the
  select as "Unknown shape (key)" and asks the teacher to choose another.
- Example plugin: `examples/local_brickshapes_example` (Stairs). Guide: README,
  "Adding brick shapes".

