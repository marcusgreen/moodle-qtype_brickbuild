# Brick build question type: developer guide

This guide covers how `qtype_brickbuild` works and how to extend it. For what it does and how teachers use it, see the [user guide](userdocs.md).

- Component: `qtype_brickbuild`. Requires Moodle 4.5 (2024100700) or later, and `local_imageeditor` 2026121700 or later for uploaded pictures.
- Licence: GPL v3 or later.
- Optional: `local_confetti` 2026122100 or later, which throws the confetti.

## Contents

- [Files](#files)
- [Data](#data)
- [The model format](#the-model-format)
- [Rules and marking](#rules-and-marking)
- [Shapes](#shapes)
- [Adding shapes from another plugin](#adding-shapes-from-another-plugin)
- [Drawing](#drawing)
- [JavaScript](#javascript)
- [The edit form and its preview](#the-edit-form-and-its-preview)
- [Confetti](#confetti)
- [Hints](#hints)
- [Backup, restore and XML](#backup-restore-and-xml)
- [Testing and building](#testing-and-building)
- [Demo videos](#demo-videos)

## Files

| Path | What it does |
|---|---|
| `questiontype.php` | `qtype_brickbuild`: saving and loading options and brick types, files, hints, XML import/export, possible responses |
| `question.php` | `qtype_brickbuild_question`: response handling, matching, grading, countback, clearing wrong bricks |
| `renderer.php` | `qtype_brickbuild_renderer`: question, picture, canvas, tray, review marks, hints, feedback, JS config |
| `edit_brickbuild_form.php` | The edit form: brick type rows, canvas and answer, picture, help for students, grading, hint options |
| `settings.php` | `qtype_brickbuild/extrahelp`, the default for new questions |
| `classes/bricks.php` | Sizes, colours and drawing of brick types; checking a type; the shape-independent API |
| `classes/model.php` | A model as a list of bricks: parsing, canonical order, rule checking (`clean`) and matching |
| `classes/shape/*.php` | The `shape` base class and the built-in shapes; `missing` stands in for an uninstalled shape |
| `classes/shapes.php` | Registry of shapes: built-ins, then those added through the hook |
| `classes/hook/collect_shapes.php` | The hook other plugins use to add shapes |
| `classes/hint.php` | `\qtype_brickbuild\hint`: a hint with the lock and next options |
| `classes/external/get_preview.php` | Web service that draws the form's preview |
| `classes/privacy/provider.php` | Null provider: no personal data |
| `templates/*.mustache` | `question`, `model` (an SVG canvas), `brick` (one `<use>`), `swatch`, `tray` |
| `amd/src/*.js` | `builder`, `model`, `preview`, `audio`, `sound` (see [JavaScript](#javascript)) |
| `backup/moodle2/*` | Backup and restore |
| `db/install.xml`, `db/upgrade.php`, `db/services.php` | Tables, upgrade steps, the web service |
| `examples/local_brickshapes_example` | A complete plugin that adds a shape through the hook |
| `tests/` | PHPUnit tests, `helper.php` (test questions `tower`, `house`, ...) and fixtures |

## Data

**`qtype_brickbuild_options`** has one row per question:

- `canvaswidth`: studs, 6 to 24. `canvasheight`: rows, 4 to 16.
- `gravity`, `showgrid`, `checkpartial`, `extrahelp`: 0 or 1.
- `positionmode`: 0 exact, 1 anywhere. `gradingmode`: 0 partial, 1 all or nothing.
- `imagesource`: 0 drawn, 1 uploaded. `imagealt`.
- `guide`: 0 none, 1 outline.
- `confetti`: a `local_confetti` preset (`\local_confetti\api::PRESETS`), or empty for none. `confettitext`: the text or emoji for the `text` preset.
- `answermodel`, in the format below.
- The combined feedback fields and `shownumcorrect`.

**`qtype_brickbuild_bricks`** has one row per brick type:

- `questionid` and `typeno`, which are unique together. `typeno` is the number used in models, from 0.
- `shape`: char(100), either a built-in key or `component:name`.
- `width`, `height`, `colour` (a key of `bricks::COLOURS`) and `quantity` (0 means unlimited).

**File areas:**

- `brickimage`: the uploaded picture, saved at up to 1200 px on its longest side.
- `questionaudio`: one audio file.
- The usual question text, feedback and hint areas.

**Hint options** are kept in `question_hints.options`, as a comma-separated list of `lock` and `next`.

## The model format

A model is a string with one brick after another, separated by semicolons:

```
type:col,row;type:col,row;...
```

- `type` is the brick type's `typeno`.
- `col` counts from 0 at the left, in studs.
- `row` counts from 0, which is the row resting on the baseplate.
- A brick is placed by its bottom left cell.

Models are kept in **canonical order**, sorted by row, then column, then type. Two equal models are therefore equal strings. `model::to_string()` in PHP and `format()` in `amd/src/model.js` both produce this order. The question's response has a single field, `model`, in the same format. A model holds at most `model::MAX_BRICKS` (400) bricks.

## Rules and marking

`model::clean($types, $width, $height, $gravity)` returns the bricks that obey the rules and, for each brick left out, the reason (`model::REJECT_*`):

| Reason | Meaning |
|---|---|
| `type` | No such brick type |
| `bounds` | Some of its cells are off the canvas |
| `overlap` | One of its cells is filled already. This is checked by cells, so non-rectangular shapes can interlock |
| `quantity` | There are more bricks of the type than the tray holds |
| `support` | With gravity, no foot rests on the baseplate (row 0) or on a stud of a kept brick |

The support check is a fixed-point loop: it keeps adding the bricks that rest on bricks already kept, until nothing changes. The JS `Rules` class in `amd/src/model.js` follows the same rules. The builder uses it to drop bricks as they are placed and to show only places a brick can go. The server cleans every response before marking, so a tampered response can't score for impossible bricks.

**Matching.** `model::match($answer, $anywhere, $gravity)` returns `[response index => answer index]` for the correct bricks.

- Bricks match when they have the same type and the same place, after any offset. The form refuses two identical brick types, so each type number is a distinct brick.
- In exact mode a brick matches only in its place.
- In anywhere mode, `match_with_offset` tries every column offset and keeps the best. With gravity, the rows are fixed by the baseplate. Without gravity, row offsets are tried too.

**Grading** (`question.php`):

- **Partial credit** is matched / max(bricks in the answer, bricks placed), so extra bricks cost marks.
- **All or nothing** gives 1 only when every answer brick is matched and nothing extra is placed.
- `compute_final_grade` (countback) is the last try's score, less `penalty` for each earlier try.

`is_complete_response` needs at least as many bricks as the answer, unless `checkpartial` is on. Below that, `get_validation_error` returns `pleasefinish`, so Check doesn't use a try.

`clear_wrong_from_response` keeps the matched bricks and cleans them again, so nothing is left unsupported. Interactive mode uses it for "Clear incorrect responses".

## Shapes

A **shape** says which cells a brick of a given width and height fills, where it has studs (where others rest on it) and feet (where it rests), and how to draw it. Brick types are records of shape, width, height, colour and quantity. `bricks` turns them into shape calls:

```php
$shape = \qtype_brickbuild\shapes::get_or_missing($type->shape);
$cells = $shape->get_cells($type->width, $type->height);
```

Code outside the shape classes should call the `bricks::get_cells/get_studs/get_feet/get_label/get_body_path/...` wrappers, which take a brick type record.

**`\qtype_brickbuild\shape\shape`** is the abstract base class. Its defaults describe a plain rectangular brick:

| Method | Default |
|---|---|
| `get_key(): string` | Abstract. The built-ins use plain keys, and other plugins must use `component:name` |
| `get_name(): string` | Abstract. The name in the form's Shape menu |
| `get_label_name(): string` | Abstract. Used inside labels such as "red *slope down to the left*, 2 wide" |
| `get_sizes(): array` | `[minwidth, maxwidth, minheight, maxheight]`, by default 1–8 by 1–3 (`bricks::MAX_WIDTH/MAX_HEIGHT`) |
| `get_cells($w, $h)` | Every cell of the box, as `[col, row]` from the bottom left |
| `get_studs($w, $h)` | A stud on top of the highest cell of each column, as the cell `[col, row]` above it |
| `get_feet($w, $h)` | The lowest cell of each column |
| `get_body_path($w, $h)` | The outline of the cells, as an SVG path |
| `get_studs_path($w, $h)` | A stud drawn over each stud |
| `get_detail_paths($w, $h)` | `['shine' => ..., 'lines' => ..., 'glass' => ...]` for highlights, plate lines and window glass |

SVG units are `bricks::CELL_WIDTH` (40) by `bricks::CELL_HEIGHT` (48) per cell. (0, 0) is the top left of the brick's box, and studs stick up above it into negative y. Paths must use absolute commands, and the fill and edge colours are added by `bricks`.

The built-ins are `brick`, `plate`, `slopeleft`, `sloperight`, `arch`, `round` and `window`. Each one overrides only what differs: the arch's feet are its two ends, slopes have studs only on the high side, and the round top has none.

**`shapes`** is the registry:

- `get_all()` returns the built-ins in their fixed order, then the shapes added through the hook. The result is cached for the request.
- `get($key)` returns a shape, or null.
- `get_or_missing($key)` returns the `missing` shape for an unknown key. That shape is drawn and treated as a plain brick, and its label is "brick of an unknown shape".
- `reset()` clears the cache, for tests.

`bricks::get_type_error()` gives `errorshapemissing` for an unknown key. As a result, the form asks the teacher to choose another shape. `get_shape_options($keep)` keeps a missing key in the menu, so the saved value still shows.

## Adding shapes from another plugin

Moodle has no sub-plugins for question types, so shapes come in through the Hooks API (Moodle 4.4+).

1. **Write a shape class** extending `\qtype_brickbuild\shape\shape`.
2. **Register a callback** in your plugin's `db/hooks.php`:

   ```php
   $callbacks = [
       [
           'hook' => \qtype_brickbuild\hook\collect_shapes::class,
           'callback' => [\local_myshapes\hook_callbacks::class, 'collect_shapes'],
       ],
   ];
   ```

3. **Add the shape** in the callback:

   ```php
   public static function collect_shapes(\qtype_brickbuild\hook\collect_shapes $hook): void {
       $hook->add_shape(new shape\stairs());
   }
   ```

`collect_shapes::add_shape()` throws a `coding_exception` when:

- the key doesn't match `/^[a-z][a-z0-9_]*:[a-z0-9_]+$/`;
- the key is longer than 100 characters;
- the key is already taken.

The key is stored with each brick type, so it must never change once questions use it.

`examples/local_brickshapes_example` is a complete, installable example. Copy it to `local/brickshapes_example`. Its `stairs` shape is a step on the left that is one row lower than the column on the right. It overrides only `get_cells()` and `get_body_path()`. The studs and feet follow from the cells, so a brick can rest on the step beside the taller column. To test it without installing, see `tests/fixtures/stairs.php` and `tests/shapes_test.php`, which use `$this->redirectHook()`.

A shape is free to fill any cells within its box, but it must keep two things true:

- its feet and studs must be cells (or the cells above them) that make sense for the cells it fills;
- its drawing must stay within its box, apart from the studs.

The builder, the rules and the marking all work from the cells, studs and feet. Nothing else needs to change.

## Drawing

All drawing is server-side SVG:

- Each brick type becomes an SVG `<symbol>` (`bricks::get_symbol`), and each placed brick is a `<use>` of it (`brick.mustache`).
- Colours, strokes and opacity are SVG **attributes**, not CSS, because CSS doesn't reliably reach the inside of `<use>` copies.
- `model.mustache` draws the canvas: the grid, the baseplate with studs, the bricks, and, in review, the ✔/✘ marks, the guide outline and the next-brick outline.
- The picture of a drawn question is the same template with the answer model.
- The tray (`tray.mustache`) has a swatch of each type, its count and, with Extra help, dots, the bin, the show-me (?) and mute buttons.

`renderer::get_config()` passes these to the JS:

```json
{
  "canvaswidth": 12, "canvasheight": 8, "gravity": true, "extrahelp": false,
  "cellwidth": 40, "cellheight": 48, "top": 8,
  "types": [{"typeno": 0, "width": 2, "height": 1, "quantity": 4, "label": "red brick, 2 wide",
             "cells": [[0,0],[1,0]], "studs": [[0,1],[1,1]], "feet": [[0,0],[1,0]], "symbol": "q12-type0"}]
}
```

The JS never needs to know the shape names. It works from the cells, studs and feet, and copies the symbols the server drew.

## JavaScript

The AMD modules live in `amd/src` and are built to `amd/build`:

| Module | What it does |
|---|---|
| `builder` | The building UI. `init(id)` attaches to a question, and `attach(root, field)` to any root holding a canvas, a tray and a model field (the form's preview uses this). It handles drag with pointer events (on `window`, so drags released outside the question aren't lost), choose-then-click, the keyboard, undo/clear, the bin, announcements in a live region, locked bricks, the show-me animation and sounds |
| `model` | `parse()`, `format()` (canonical order) and `Rules`, the JS twin of `model::clean` |
| `preview` | The edit form: watches the brick rows, canvas fields and answer model, calls `qtype_brickbuild_get_preview` (debounced), and redraws the swatches and preview |
| `audio` | The listen button for question audio |
| `sound` | Short tones made with the Web Audio API (no audio files), and the mute setting |

**Local storage.** The show-me flag and mute are kept in `localStorage`. Moodle's `core/storage_validation` clears it at each login, and on every page when JS caching is off. So the show-me plays "once per login".

**Building the JS.** Run `./build-amd.sh`, which runs grunt (with ESLint, max-len 132) for this plugin with a suitable Node. Edit the paths in the script for your setup.

## The edit form and its preview

- The brick type rows are `repeat_elements` (four for a new question, up to `MAX_BRICK_TYPES` = 20), each with a swatch placeholder. Per-row defaults are deliberately not set, because they would override `set_data` when editing.
- `validation()` uses `bricks::get_type_error()` for each row and refuses duplicate rows. It parses the answer model and runs `model::clean` on it, so every rule error names the brick (`errormodel*`). It also needs a picture and description when the picture is uploaded.
- The preview calls the web service **`qtype_brickbuild_get_preview`** (ajax, read). It takes `contextid`, `bricks[]` (typeno, shape, width, height, colour, quantity), `canvaswidth`, `canvasheight`, `gravity` and `answermodel`. It returns `bricks` (a swatch or error per row), `model` (the SVG), `modelerror`, `tray` and `config` for `builder.attach`. It needs `moodle/question:add`, `editmine` or `editall` in the context, and it always draws without Extra help.

## Confetti

Confetti is thrown by the optional `local_confetti` plugin, as in `qtype_jigsaw`:

- `qtype_brickbuild::confetti_available()` is true when `\local_confetti\api` exists.
- The form offers `api::get_presets()` and `api::get_preview_button()` only then. Without the plugin, the fields are hidden and keep their saved values.
- `save_question_options()` empties an unknown preset. Questions saved without the form get none.
- `renderer::throw_confetti()` calls `api::throw_confetti($preset, $text, $page)` when a model was just marked right (within `JUST_MARKED_WINDOW` seconds, with correctness shown). `local_confetti` loads its own JavaScript, respects reduced motion and can be turned off for a course.
- New questions default to `qtype_brickbuild::CONFETTI_DEFAULT` (`realistic`). The upgrade to 2026122200, XML files and backups from before give existing questions `realistic` too, because the old built-in burst was that recipe.

## Hints

`\qtype_brickbuild\hint` extends `question_hint_with_parts`. It adds two options:

- **lockcorrect** (`lock`): the renderer marks the matched bricks as locked, by padlocks in the SVG and `locked` in the config. The builder won't move or delete them. With "Clear incorrect responses", Try again keeps them through `clear_wrong_from_response`.
- **shownext** (`next`): the renderer takes the model as it was at the last Check, finds the best offset, and picks the first unmatched answer brick in canonical order. It draws a dashed outline there, moved by that offset.

## Backup, restore and XML

- **Backup** writes the options and each brick type. **Restore** maps them back. `convert_backup_to_questiondata` and the identity-hash exclusions let Moodle 4.5+ find duplicate questions on restore.
- **Moodle XML:** `export_to_xml` writes the extra fields, a `<brick>` element per type, files and hint options, and `import_from_xml` reads them back.
- Shapes are stored by key, so a question using a plugin shape can move to a site without that plugin. It then shows the `missing` shape, as described above.

## Testing and building

From the Moodle root:

```bash
vendor/bin/phpunit --testsuite qtype_brickbuild_testsuite
vendor/bin/phpcs --standard=moodle-extra --ignore=tools question/type/brickbuild
```

From the plugin root:

```bash
./build-amd.sh
```

The tests cover bricks, shapes (including the hook, using a redirected hook and the fixtures `stairs.php` and `ledge.php`), model rules and matching, question grading, the question type (save, load, XML), the renderer, backup and restore, the edit form, and the web service. Tests that list shapes take only the first seven, or redirect the hook to a no-op, so they pass with shape plugins installed.

`tests/helper.php` gives test questions for `core_question` generators. For example:

```php
$q = $this->getDataGenerator()->get_plugin_generator('core_question')
    ->create_question('brickbuild', 'tower', ['category' => $cat->id]);
```

## Demo videos

`tools/video` isn't part of the plugin and is excluded from git. It holds Playwright scripts for the demo videos:

- `demo.js`: the teacher and student tour.
- `student.js`: the student view.
- `freeze.js` and `freeze.txt`: tidy the recording.
- `deletepreviews.php`: clears old previews.

To record:

1. Run `./login.sh` to save a session to `auth.json`.
2. Run the script.
3. Delete `auth.json` afterwards.
