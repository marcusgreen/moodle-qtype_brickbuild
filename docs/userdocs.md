# Brick build question type: user guide

Brick build is a Moodle question type for building things. Students see a picture of a model made of toy building bricks, and they build the same model on a baseplate with bricks from a tray. They can drag the bricks with a mouse or a finger, or use the keyboard.

It suits young children, early years and primary maths, and anyone learning about shape, space, position, counting, symmetry, patterns or following a plan. Questions can be made easier with **Extra help**: a "show me how" animation, a bin, big targets, sounds, and a play button for a spoken question. A child who cannot read yet can still use it.

![Finishing a Christmas tree model: the last bricks land, Check marks the star wrong, Try again keeps the right bricks, the star is moved, and Check marks it right](images/xmastree.gif)

![A student building a house: the picture at the top, the canvas with some bricks placed, and the tray of bricks below](images/attempt.png)

## Contents

- [What the student sees](#what-the-student-sees)
- [Building a model](#building-a-model)
- [Checking, marking and feedback](#checking-marking-and-feedback)
- [Extra help](#extra-help)
- [Creating a question](#creating-a-question)
- [Hints and multiple tries](#hints-and-multiple-tries)
- [Site settings](#site-settings)
- [Tips for good questions](#tips-for-good-questions)
- [Accessibility](#accessibility)
- [Backup, import and export](#backup-import-and-export)

## What the student sees

1. **The question text**, for example "Build this house".
2. **The picture of the model (Build this).** The picture is either drawn from the answer or a picture the teacher uploaded, such as a photo of real bricks.
3. **The canvas (Your model).** This is a grid on a green baseplate. Bricks rest on the baseplate or on the studs of the bricks below them.
4. **The tray (Bricks to build with).** It holds one button for each brick type. The number by each brick is how many are left, and ∞ means as many as you like.
5. **Undo and Clear** buttons.

## Building a model

There are three ways to build, and students can use whichever suits them:

- **Drag.** Drag a brick from the tray onto the canvas. While dragging, a shadow shows where the brick will land. Bricks already on the canvas can be dragged to a new place.
- **Choose, then click.** Click a brick in the tray, then click where it should go on the canvas.
- **Keyboard.** Tab to a brick in the tray and press Enter. Move it with the arrow keys and press Enter to put it down. On a placed brick, Enter picks it up and Delete takes it away. Escape puts a brick back, and Ctrl+Z undoes.

The canvas follows simple rules:

- When **gravity** is on (the default), a brick falls until it rests on the baseplate or on the studs of a brick below it. Some shapes have no studs on part of their top, such as a slope's slanted side or a round top, so nothing can rest there.
- Two bricks can't be in the same place, and a brick can't go off the canvas.
- When a brick type has a set number, it can't be used more times than that. Its count in the tray goes down as bricks are placed, and back up when they are taken away.
- To take a brick away, drag it off the canvas or press Delete. It goes back to the tray.

**Undo** takes back the last change. **Clear** takes every brick away, and Undo can bring them all back.

### Brick shapes

| Shape | Notes |
|---|---|
| Brick | 1 to 8 studs wide, 1 to 3 rows high |
| Plate | A thin brick, one row high |
| Slope down to the left / right | At least 2 wide. Studs only on the high side |
| Arch | At least 3 wide, with an opening underneath. It rests on its two ends |
| Round top | No studs, so nothing can go on top of it |
| Window | At least 2 rows high, with glass panes |

Each shape can be any of ten colours: red, blue, yellow, green, white, black, orange, purple, brown and pink. Other Moodle plugins can add more shapes (see the [developer documentation](devdocs.md)).

## Checking, marking and feedback

The student presses **Check** in interactive mode, or the quiz is submitted, and the model is compared with the answer.

- **Partial credit** (the default) gives a share of the mark for each brick in its correct place. The share is out of the number of bricks in the answer or on the canvas, whichever is more, so extra bricks lose marks.
- **All or nothing** gives the mark only when the model is exactly the answer.
- **Position: Anywhere on the baseplate** (the default) marks the model wherever it is built, as long as the bricks are in the right places relative to each other. **In the exact place** marks each brick only where it is in the answer.

By default, Check only marks a model once it has at least as many bricks as the answer. Before that, it tells the student how many bricks they have and how many the picture has, and it doesn't use a try. Turn on **Check unfinished models** to mark the model as it is at every Check.

In review, a tick or cross on each brick shows whether it is right, and the right answer is drawn beside the student's model.

![Review of a house that is partly right: crosses on the wrong bricks, ticks on the rest, and the right answer below](images/review.png)

The usual combined feedback is available: correct, partially correct and incorrect, plus the number of bricks in the right place.

## Extra help

**Extra help** makes building easier to learn and to do. It is for young children who cannot read yet, beginners, or students on a small touchscreen. The marking doesn't change.

![The castle gate question with Extra help: a big listen button, dots under each tray brick, a bin, a "?" button, a mute button and a Check button with a tick](images/extrahelp.png)

With Extra help on:

- **Show me how.** A short animation shows a hand dragging a brick onto the canvas. It plays once per login, and the **?** button plays it again.
- **Dots** under each tray brick show how many are left, so children who can't read numbers yet can count them.
- **A bin** shows where to drop a brick to take it away.
- **Bigger targets**, and **Check** and **Try again** buttons with pictures as well as words.
- **Sounds** when a brick clicks into place, is taken away, or the model is right, with a mute button.

Two things work with or without Extra help: **question audio** (if the teacher added a sound file, a big listen button with a speaker plays it, never by itself), and **confetti** when a model is checked and right, in the style the teacher chose (see [Grading](#grading)).

### Guide on the canvas

For students who need the most help, **Guide on the canvas** draws a faint outline of the whole model where it must be built. With a guide, the model must be built in the exact place.

## Creating a question

In the question bank, choose **Create a new question → Brick build**. Most settings have help (?) icons.

### General

These are the standard fields: name, question text, default mark and general feedback. The question text can be short, such as "Build this", because the picture does most of the work.

### Help for students

![Help for students: the Extra help checkbox, the Question audio file picker and Guide on the canvas](images/edithelp.png)

- **Extra help**, described above. The default for new questions is a site setting.
- **Question audio**: an optional sound file, such as the question read aloud. Students play it with a big listen button.
- **Guide on the canvas**: None, or Outline of the model.

### Bricks

![Brick type rows: shape, width, height, colour and number in tray, with a drawing of each brick](images/editbricks.png)

Each row is a **brick type**, with these fields:

- **Shape**: choose None to stop using the row.
- **Width** in studs and **Height** in rows. The form tells you if a shape can't be that size.
- **Colour**.
- **Number in tray**: from 1 to 99, or Unlimited.

A drawing of each brick appears beside its row as you change it. A new question starts with four brick types, and **Add 2 more brick types** adds rows (up to 20). Brick types that aren't in the answer act as distractors.

### Canvas and answer

![The answer model field and the preview: the castle gate built on the canvas with the tray below, and Undo and Clear](images/editanswer.png)

- **Canvas size**: 6 to 24 studs wide, and 4 to 16 rows high.
- **Gravity**: bricks must rest on the baseplate or on studs. Turn this off for flat pictures and patterns, where bricks can go anywhere.
- **Position**: Anywhere on the baseplate, or In the exact place.
- **Show grid lines** on the canvas.
- **Answer model and Preview.** Build the answer in the preview the same way students will: drag bricks from the tray, or choose one and click. The answer model field fills in as you build. You can also type the model in the field:
  - write each brick as `type:column,row`, with the bricks separated by semicolons;
  - the type is the brick type number less one, so Brick type 1 is `0`;
  - columns count from 0 at the left, and rows from 0 on the baseplate;
  - each brick is placed by its bottom left corner;
  - for example, `0:0,0;1:0,1` is a Brick type 1 on the baseplate at the left, with a Brick type 2 on top of it.

  If something is wrong, the preview says what, for example a brick that isn't resting on anything.

### Picture

- **Draw it from the answer model** (the default). The picture always matches the answer.
- **Upload a picture**, such as a photo of real bricks. You can crop, rotate or flip it in the form. Check that the answer model matches it: students are marked on the answer model, not on the picture. Give a **Description of the picture** for screen reader users. For a drawn picture, a description is made from the bricks if you leave it empty.

### Grading

- **Grading**: Partial credit or All or nothing.
- **Check unfinished models**, as described above.
- **Throw confetti**: the confetti thrown when a student checks a model and it is right: Realistic (the default), Fireworks, Snow, School pride, Emoji, Text, or No confetti. With Text, **Confetti text** sets the text or emoji to throw, such as ⭐. A preview button shows it. It isn't thrown for students whose device asks for reduced motion. This setting appears only when the [Confetti plugin](https://github.com/marcusgreen/moodle-local_confetti) (`local_confetti`) is installed; without it, no confetti is thrown, and each question's choice is kept for when it is installed.

### Combined feedback and Multiple tries

These are the standard Moodle sections: feedback for correct, partially correct and incorrect answers, and "Show the number of correct responses". Each hint also has brick build options, described below.

## Hints and multiple tries

In interactive mode, after a wrong Check, each hint can:

- **Lock the bricks that are right.** These get a padlock, can't be moved, and stay when the student presses Try again.
- **Show where the next brick goes.** A dashed outline shows where one missing brick should go.

When "Clear incorrect responses" is set, Try again takes away the wrong bricks and keeps the right ones.

![After Try again: padlocks on the bricks that are right, and a dashed outline where the next slope goes](images/hints.png)

Each try after the first costs the question's penalty.

## Site settings

*Site administration → Plugins → Question types → Brick build*

- **Extra help**: whether new questions have Extra help turned on to start with.

## Tips for good questions

- Start small: a tower of three bricks for the youngest children, a house or castle gate for older ones.
- Give a few more bricks than needed, or a distractor colour, so students must look carefully.
- With limited numbers in the tray, a student who runs out of a brick knows something is wrong.
- Use **Anywhere on the baseplate** unless the position matters. It is kinder to young students.
- For non-readers, turn on Extra help, record the question as audio, and consider a guide for the first questions.
- Turn off gravity for flat mosaics and patterns.

## Accessibility

- Everything can be done with the keyboard, and every action is announced to screen readers, for example "red brick, 2 wide put down at column 3, row 0".
- The canvas has a text summary of the model, and the picture has a description.
- Colours come with names, and the bricks have edges and highlights so their shapes can be told apart.
- The audio never plays by itself.

## Backup, import and export

Brick build questions are included in course backups, and they can be exported and imported in Moodle XML with their pictures and audio. A question that uses a shape from another plugin still works on a site without that plugin: the brick is drawn as a plain brick, and the form asks the teacher to choose another shape.
