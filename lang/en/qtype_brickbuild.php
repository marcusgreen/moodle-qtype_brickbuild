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

/**
 * Strings for component 'qtype_brickbuild', language 'en'.
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['addbricks'] = 'Add {$a} more brick types';
$string['announcecancelled'] = 'Put back.';
$string['announcecannot'] = 'It cannot go here.';
$string['announcecleared'] = 'All the bricks are gone. Undo puts them back.';
$string['announcelocked'] = 'The {$a} is right, so it is locked in place.';
$string['announcemove'] = '{$a->brick}: column {$a->col}, row {$a->row}.';
$string['announcenoneleft'] = 'There are no more {$a} in the tray.';
$string['announcepickedup'] = '{$a->brick} picked up. Column {$a->col}, row {$a->row}. Use the arrow keys to move it, Enter to put it down.';
$string['announceplaced'] = '{$a->brick} put down at column {$a->col}, row {$a->row}. Bricks on the canvas: {$a->count}.';
$string['announceremoved'] = '{$a->brick} taken away. Bricks on the canvas: {$a->count}.';
$string['announceundone'] = 'Undone. Bricks on the canvas: {$a}.';
$string['answermodel'] = 'Answer model';
$string['answermodel_help'] = 'The model students must build. Build it in the preview below with the bricks in its tray, as students will, and it is written here. It can also be typed: each brick as type:column,row, with the bricks separated by semicolons. The type is the number of the brick type less one, so Brick type 1 is 0. Columns count from 0 at the left and rows from 0 on the baseplate, and each brick is placed by its bottom left corner.

For example, 0:0,0;1:0,1 is a brick of type 1 on the baseplate at the left, with a brick of type 2 on top of it.';
$string['bin'] = 'Bin: drop a brick here to take it away';
$string['brickat'] = '{$a->brick}, at column {$a->col}, row {$a->row}';
$string['brickheight'] = 'Height';
$string['brickimage'] = 'Picture';
$string['brickimage_help'] = 'A picture of the model, such as a photo of real bricks. Upload or drop an image, then crop, rotate or flip it if needed. It is saved at up to 1200 pixels on its longest side. Check that the answer model matches the picture: students are marked on the answer model, not on the picture.';
$string['brickislocked'] = '(locked: it is right)';
$string['bricklabel'] = '{$a->colour} {$a->shape}, {$a->width} wide';
$string['bricklabeltall'] = '{$a->colour} {$a->shape}, {$a->width} wide and {$a->height} high';
$string['bricknotplaced'] = 'Not placed';
$string['brickplaced'] = 'Placed';
$string['bricksheader'] = 'Bricks';
$string['bricktype'] = 'Brick types';
$string['bricktype_help'] = 'The bricks students can use. Each type has a shape, a width in studs, a height in rows, a colour, and how many are in the tray. Set the shape to None to stop using a type. Types that are not in the answer model can be used as distractors.';
$string['bricktypex'] = 'Brick type {no}';
$string['brickwidth'] = 'Width';
$string['canvascaption'] = 'Your model';
$string['canvasempty'] = 'Your model has no bricks yet.';
$string['canvasheader'] = 'Canvas and answer';
$string['canvasheight'] = 'Height';
$string['canvaslabel'] = 'Your model: {$a}';
$string['canvassize'] = 'Canvas size';
$string['canvassize_help'] = 'The width of the canvas in studs, and its height in rows. A row is the height of one brick.';
$string['canvaswidth'] = 'Width';
$string['checkpartial'] = 'Check unfinished models';
$string['checkpartial_help'] = 'Without this, Check only marks a model that has at least as many bricks as the answer. Before then it says how many bricks the model has, and does not use a try.

With this, Check marks the model as it is, as soon as it has a brick. Each Check uses a try, the hints are shown, and the penalty applies to later tries.';
$string['clear'] = 'Clear';
$string['colour'] = 'Colour';
$string['colourblack'] = 'black';
$string['colourblue'] = 'blue';
$string['colourbrown'] = 'brown';
$string['colourgreen'] = 'green';
$string['colourorange'] = 'orange';
$string['colourpink'] = 'pink';
$string['colourpurple'] = 'purple';
$string['colourred'] = 'red';
$string['colourwhite'] = 'white';
$string['colouryellow'] = 'yellow';
$string['confetti'] = 'Throw confetti';
$string['confetti_help'] = 'Confetti to throw when a student checks a model and it is right. It is thrown once, straight after the model is marked, and not for students whose device asks for reduced motion. This needs the Confetti plugin (local_confetti).';
$string['confettinone'] = 'No confetti';
$string['confettitext'] = 'Confetti text';
$string['confettitext_help'] = 'The text or emoji to throw, for example ⭐ or Well done! If it is empty, ordinary confetti is thrown.';
$string['correctanswer'] = 'The model to build:';
$string['errorcanvas'] = 'Choose the width and height of the canvas.';
$string['errorcolour'] = 'Choose a colour.';
$string['errorduplicatetype'] = 'This is the same as brick type {$a}.';
$string['errormodelbounds'] = 'The brick {$a->brick} does not fit on the canvas.';
$string['errormodelempty'] = 'Give the model students must build.';
$string['errormodeloverlap'] = 'The brick {$a->brick} is in the same place as another brick.';
$string['errormodelquantity'] = 'The brick {$a->brick} is one more of its type than the tray holds.';
$string['errormodelsupport'] = 'The brick {$a->brick} is not resting on the baseplate or on studs of a brick below.';
$string['errormodeltype'] = 'The brick {$a->brick} uses brick type number {$a->type}, which is not set up.';
$string['errormodelunreadable'] = 'Write each brick as type:column,row, and separate the bricks with semicolons.';
$string['errornobricks'] = 'Set up at least one brick type.';
$string['errornoimage'] = 'Add a picture of the model, or choose to draw it from the answer model.';
$string['errornoimagealt'] = 'Describe the picture for students who use a screen reader.';
$string['errorquantity'] = 'The number in the tray must be from 0 (unlimited) to 99.';
$string['errorshape'] = 'Choose a shape.';
$string['errorshapemissing'] = 'This shape is not installed on this site. Choose another shape.';
$string['errorsize'] = 'This shape cannot be that size.';
$string['errortoomanytypes'] = 'A question can have at most {$a} brick types.';
$string['extrahelp'] = 'Extra help';
$string['extrahelp_help'] = 'Makes building easier to learn and to do, for example for young children who cannot read yet, beginners, or students on a small touchscreen: a short animation shows how to drag a brick, instead of written help; a bin shows where to drop bricks to take them away; targets are bigger; Check and Try again have pictures; and there are sounds, with a mute button. The marking is the same.';
$string['extrahelp_setting'] = 'Default for new questions: whether they give extra help with building.';
$string['gradingallornothing'] = 'All or nothing';
$string['gradingheader'] = 'Grading';
$string['gradingmode'] = 'Grading';
$string['gradingmode_help'] = 'Partial credit gives a share of the mark for each brick in its correct place, out of the bricks in the answer or in the model, whichever is more, so extra bricks lose marks. All or nothing gives the mark only when the model is exactly the answer.';
$string['gradingpartial'] = 'Partial credit';
$string['gravity'] = 'Gravity';
$string['gravity_help'] = 'Every brick must rest on the baseplate or on the studs of a brick below it, and bricks fall until they do. Turn this off for flat pictures and patterns where bricks can be anywhere.';
$string['guide'] = 'Guide on the canvas';
$string['guide_help'] = 'A faint outline of the whole model on the canvas, where it must be built, for students who need the most help, such as the youngest children. With a guide, the model must be built in the exact place.';
$string['guidenone'] = 'None';
$string['guideoutline'] = 'Outline of the model';
$string['helpheader'] = 'Help for students';
$string['hintlockcorrect'] = 'Lock the bricks that are right';
$string['hintpictures'] = 'Hint {no} pictures';
$string['hintshownext'] = 'Show where the next brick goes';
$string['imagealt'] = 'Description of the picture';
$string['imagealt_help'] = 'Describes the model for students who use a screen reader. If the picture is drawn from the answer model and this is left empty, a description is made from the bricks in the answer.';
$string['imagealtdrawn'] = 'A model of {$a->count} bricks: {$a->bricks}';
$string['imagealtdrawnone'] = 'A model of one brick: {$a->bricks}';
$string['imagedrawn'] = 'Draw it from the answer model';
$string['imageheader'] = 'Picture';
$string['imagesource'] = 'Picture of the model';
$string['imagesource_help'] = 'The picture students copy. Drawn from the answer model, it always matches the answer. An uploaded picture, such as a photo of real bricks, must be checked against the answer model by hand.';
$string['imageuploaded'] = 'Upload a picture';
$string['keyhelp'] = 'To add a brick, choose it in the tray, then move it with the arrow keys and press Enter to put it down. On a brick, press Enter to pick it up and move it, or Delete to take it away. Escape puts a brick back. Control and Z undoes.';
$string['modelpreview'] = 'Preview';
$string['modelpreview_help'] = 'The answer model as students will see it in the picture, drawn as you edit the brick types, the canvas and the answer model. Build the answer here: drag bricks from the tray, or choose one and click where it goes, as students will. If something is wrong with a typed answer model, the preview says what, and draws the bricks that can be placed.';
$string['mute'] = 'Sounds on or off';
$string['needsjavascript'] = 'Building the model needs JavaScript.';
$string['noshape'] = 'None';
$string['numpartscorrect'] = 'Bricks in the right place: {$a}.';
$string['picturecaption'] = 'Build this';
$string['placehelp'] = 'Drag bricks from the tray onto the baseplate, or choose a brick and click where it goes. Drag a brick off the canvas to take it away.';
$string['pleasebuild'] = 'Build the model before checking it.';
$string['pleasefinish'] = 'Your model has {$a->placed} bricks. The model in the picture has {$a->total}.';
$string['pluginname'] = 'Brick build';
$string['pluginname_help'] = 'Students look at a picture of a model and build the same model by dragging building bricks onto a baseplate.';
$string['pluginname_link'] = 'question/type/brickbuild';
$string['pluginnameadding'] = 'Adding a brick build question';
$string['pluginnameediting'] = 'Editing a brick build question';
$string['pluginnamesummary'] = 'Shows a picture of a model made of building bricks. Students build the same model by dragging bricks from a tray onto a baseplate. The bricks in the tray are set up in each question.';
$string['positionanywhere'] = 'Anywhere on the baseplate';
$string['positionexact'] = 'In the exact place';
$string['positionmode'] = 'Position';
$string['positionmode_help'] = 'Anywhere on the baseplate marks the model wherever it is built, as long as the bricks are in the right places relative to each other. In the exact place marks each brick only where it is in the answer model.';
$string['previewnojs'] = 'The preview needs JavaScript.';
$string['privacy:metadata'] = 'The brick build question type does not store any personal data.';
$string['quantity'] = 'Number in tray';
$string['questionaudio'] = 'Question audio';
$string['questionaudio_help'] = 'Optional. An audio file, such as the question read aloud, for children who cannot read yet. It plays when the student presses its big play button; it never plays by itself.';
$string['questionaudiolabel'] = 'Listen to the question';
$string['shape'] = 'Shape';
$string['shapearch'] = 'Arch';
$string['shapebrick'] = 'Brick';
$string['shapelabelarch'] = 'arch';
$string['shapelabelbrick'] = 'brick';
$string['shapelabelmissing'] = 'brick of an unknown shape';
$string['shapelabelplate'] = 'plate';
$string['shapelabelround'] = 'round top brick';
$string['shapelabelslopeleft'] = 'slope down to the left';
$string['shapelabelsloperight'] = 'slope down to the right';
$string['shapelabelwindow'] = 'window';
$string['shapemissing'] = 'Unknown shape ({$a})';
$string['shapeplate'] = 'Plate';
$string['shaperound'] = 'Round top';
$string['shapeslopeleft'] = 'Slope down to the left';
$string['shapesloperight'] = 'Slope down to the right';
$string['shapewindow'] = 'Window';
$string['showgrid'] = 'Show grid lines';
$string['showme'] = 'Show me how';
$string['summarise'] = '{$a->count} bricks: {$a->bricks}';
$string['summariseone'] = 'One brick: {$a->bricks}';
$string['summarisetype'] = '{$a->count} × {$a->brick}';
$string['traybrick'] = '{$a->brick}, {$a->left} left';
$string['traybrickunlimited'] = '{$a}, as many as you like';
$string['trayheading'] = 'Bricks to build with';
$string['undo'] = 'Undo';
$string['unlimited'] = 'Unlimited';
$string['widthbyheight'] = 'by';
