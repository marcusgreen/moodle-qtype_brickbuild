# Changelog

## 0.1 (in development)

- Skeleton: database tables for the options and brick types, saving and loading the options, combined feedback and hints, privacy provider.
- Brick shapes (brick, plate, slopes, arch, round top, window) with their sizes, and ten named colours.
- Marking: a model is checked on the server (known types, on the canvas, no overlaps, no more than the tray holds, resting on something when gravity is on), then each brick is matched with the answer, in the exact place or moved to fit. Partial credit counts extra bricks against the student; all or nothing; countback. Hints can clear wrong bricks, and anything left floating.
- Response analysis for each brick of the answer.
- Question form: brick types (shape, width, height, colour, number in the tray), canvas size, gravity, position, grid lines, the answer model (typed in for now), the picture (drawn from the model, or uploaded with `local_imageeditor` at up to 1200 pixels), its description (made from the model if left empty), grading and checking unfinished models. The form checks brick types and the answer model.
- Moodle XML import and export, and backup and restore, including the brick types and the picture.
- Drawing: models are drawn by the server as SVG, with studs, a shine and details for each shape, on a canvas with a baseplate and optional grid lines. Edge colours give at least 3:1 contrast. The picture is drawn from the answer unless one was uploaded. The tray shows each brick type and how many are left.
- Review: a tick or cross on each brick, dashed outlines where answer bricks are missing, and the answer drawn as the right answer.
- Live preview in the question form: a drawing of each brick type beside its row, and of the answer model under it, redrawn as they are edited, with what is wrong if anything. Drawn by the `qtype_brickbuild_get_preview` web service from the same code and templates as the question.
- The builder: drag bricks from the tray onto the canvas, or choose one and click where it goes; drag bricks to move them, or off the canvas to take them away. With gravity, bricks fall until they rest on something, and bricks above a moved one fall too. The tray counts down and stops at the limit. Undo and Clear.
- Everything works from the keyboard: choose a brick in the tray, move it with the arrow keys, Enter puts it down, Escape cancels; on a placed brick, Enter picks it up and Delete takes it away; Control+Z undoes. Moves are announced to screen readers.
- The same builder in the question form: teachers build the answer model with the question's bricks, and it is written to the answer model box.
- Young learners who cannot read yet (plan section 19). For everyone: a big play button for question audio recorded by the teacher; dots in the tray for how many bricks are left; Undo and Clear with icons; a row of bricks counting how many are placed when a model is not finished; a guide on the canvas (a faint outline of the model); hints that lock the bricks that are right and outline where the next brick goes; confetti when the model is right.
- Extra help, a per-question switch with a site default ("Help for students" in the form, with the question audio and the guide), for young children who cannot read yet and any student who needs it: a show-me animation of a hand dragging a brick, in place of the written help (once per login, and from a ? button); a bin to drop bricks on to take them away (dragging a brick off the canvas does the same); bigger tray buttons and cells, scrolling sideways on small screens; pictures on Check and Try again; sounds made in the browser, with a mute button.
- Shapes from other plugins: shapes are classes, and other plugins add theirs with the hook `\qtype_brickbuild\hook\collect_shapes`. Shapes need not fill their bounding box; studs and feet can be at different heights. A shape that is not installed stands in as a plain brick. Example plugin in `examples/local_brickshapes_example`.
- The description of the picture is filtered like other question text, so it can be given in several languages with a multi-language filter.
- German language pack (`lang/de`): teachers are addressed with "Sie", students with "du".
- User and developer documentation in `docs/`, with screenshots.
- Confetti is thrown by the optional local_confetti plugin, as in qtype_jigsaw, in a style chosen for each question (Throw confetti, under Grading), with a preview. Existing questions keep the realistic style they had. The bundled copy of canvas-confetti is gone.
