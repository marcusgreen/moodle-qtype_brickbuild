# Brick build Moodle Question Type

*by Marcus Green*

A Moodle question type where students look at a picture of a model made of building bricks, and build the same model by dragging bricks from a tray onto a baseplate. The bricks in the tray (shape, size, colour and how many) are set up in each question.

> **Status:** alpha. Students build models by dragging bricks, by clicking or with the keyboard, and teachers build the answer the same way. Extra help suits children who cannot read yet. Other plugins can add brick shapes.

## Documentation

- [User guide](docs/userdocs.md): what it does, creating questions, building, marking, Extra help and hints, with screenshots.
- [Developer guide](docs/devdocs.md): files, data, the model format and rules, shapes and the hook, drawing, JavaScript, testing.

## Requirements

- Moodle 4.5 or later.
- [`local_imageeditor`](https://github.com/marcusgreen/moodle-local_imageeditor) version 2026121700 or later, for teachers who upload a picture instead of having it drawn from the model.
- Optional: [`local_confetti`](https://github.com/marcusgreen/moodle-local_confetti) version 2026122100 or later, to throw confetti when a model is right.

## Installation

Install `local_imageeditor` first. Then place the files in `question/type/brickbuild` and go to *Site administration > Notifications*.

## Adding brick shapes

Other plugins can add shapes of brick, which then appear in the shapes of the brick types in the question form, are drawn, built and marked like the shapes that come with brickbuild. `examples/local_brickshapes_example` is a complete example: copy it to `local/brickshapes_example` to try it.

1. **A shape class** extending `\qtype_brickbuild\shape\shape`. The defaults describe a plain rectangular brick; override what is different:
   - `get_key()` – `component:name`, for example `local_brickshapes_example:stairs`. Stored with each brick type, so keep it the same once questions use it. At most 100 characters.
   - `get_name()` and `get_label_name()` – for the form ("Stairs") and inside a brick's label ("red [stairs], 2 wide"). Use your plugin's strings.
   - `get_sizes()` – the smallest and largest width (studs) and height (rows), at most 8 by 3.
   - `get_cells($width, $height)` – the cells it fills, as `[column, row]` from its bottom left. A shape need not fill its whole box.
   - `get_studs()` and `get_feet()` – where other bricks rest on it and where it rests. By default a stud on top of each column and a foot under each column, worked out from the cells.
   - `get_body_path()` and `get_detail_paths()` – SVG paths in units of `bricks::CELL_WIDTH` by `bricks::CELL_HEIGHT` per cell, with (0, 0) at the top left of its box. Fill and edge colours are added for you.
2. **A hook callback** in your `db/hooks.php` for `\qtype_brickbuild\hook\collect_shapes`, calling `$hook->add_shape(new your_shape())`.

Questions keep working if a shape's plugin is uninstalled, or a question is imported on a site without it: the brick is drawn and treated as a plain brick, and the question form says the shape is not installed, so the teacher can choose another.

## Privacy

The plugin stores no personal data of its own. Responses are stored by the question engine.

## Development

- JavaScript is in `amd/src`. Build it with `./build-amd.sh`, which runs grunt with a suitable Node version (edit the paths in the script for your setup).
- PHPUnit: `vendor/bin/phpunit --testsuite qtype_brickbuild_testsuite`

## License

Licensed under the [GNU GPL v3 or later](https://www.gnu.org/licenses/gpl-3.0.html).
