# Brick build Moodle Question Type

*by Marcus Green*

A Moodle question type where students look at a picture of a model made of building bricks, and build the same model by dragging bricks from a tray onto a baseplate. The bricks in the tray (shape, size, colour and how many) are set up in each question.

> **Status:** in development (phase 5 of [PLAN.md](PLAN.md) is done). Students build models by dragging bricks or with the keyboard, and teachers build the answer the same way. Still to come: hints that lock bricks, settings, example questions and the Moodle app.

## Requirements

- Moodle 4.5 or later.
- [`local_imageeditor`](https://github.com/marcusgreen/moodle-local_imageeditor) version 2026121700 or later, for teachers who upload a picture instead of having it drawn from the model.

## Installation

Install `local_imageeditor` first. Then place the files in `question/type/brickbuild` and go to *Site administration > Notifications*.

## Privacy

The plugin stores no personal data of its own. Responses are stored by the question engine.

## Development

- JavaScript is in `amd/src`. Build it with `./build-amd.sh`, which runs grunt with a suitable Node version (edit the paths in the script for your setup).
- PHPUnit: `vendor/bin/phpunit --testsuite qtype_brickbuild_testsuite`

## License

Licensed under the [GNU GPL v3 or later](https://www.gnu.org/licenses/gpl-3.0.html).
