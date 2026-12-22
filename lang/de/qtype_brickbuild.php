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
 * Strings for component 'qtype_brickbuild', language 'de'.
 *
 * Teachers are addressed with "Sie", as in Moodle's German language pack.
 * Students, who may be young children, are addressed with "du".
 *
 * @package    qtype_brickbuild
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['addbricks'] = '{$a} weitere Steinarten hinzufügen';
$string['announcecancelled'] = 'Zurückgelegt.';
$string['announcecannot'] = 'Hier passt er nicht hin.';
$string['announcecleared'] = 'Alle Steine sind weg. Rückgängig holt sie zurück.';
$string['announcelocked'] = 'Dieser Stein ist richtig und deshalb festgemacht: {$a}.';
$string['announcemove'] = '{$a->brick}: Spalte {$a->col}, Reihe {$a->row}.';
$string['announcenoneleft'] = 'Davon ist keiner mehr im Vorrat: {$a}.';
$string['announcepickedup'] = '{$a->brick} aufgenommen. Spalte {$a->col}, Reihe {$a->row}. Mit den Pfeiltasten bewegen, mit der Eingabetaste ablegen.';
$string['announceplaced'] = '{$a->brick} abgelegt in Spalte {$a->col}, Reihe {$a->row}. Steine auf der Baufläche: {$a->count}.';
$string['announceremoved'] = '{$a->brick} weggenommen. Steine auf der Baufläche: {$a->count}.';
$string['announceundone'] = 'Rückgängig gemacht. Steine auf der Baufläche: {$a}.';
$string['answermodel'] = 'Lösungsmodell';
$string['answermodel_help'] = 'Das Modell, das die Lernenden bauen müssen. Bauen Sie es unten in der Vorschau mit den Steinen aus dem Vorrat, so wie die Lernenden es tun, dann wird es hier eingetragen. Es kann auch eingegeben werden: jeder Stein als Art:Spalte,Reihe, die Steine durch Semikolons getrennt. Die Art ist die Nummer der Steinart minus eins, Steinart 1 ist also 0. Spalten werden ab 0 von links gezählt, Reihen ab 0 auf der Grundplatte, und jeder Stein wird an seiner linken unteren Ecke platziert.

Zum Beispiel ist 0:0,0;1:0,1 ein Stein der Art 1 links auf der Grundplatte, mit einem Stein der Art 2 darauf.';
$string['bin'] = 'Mülleimer: Lege einen Stein hier ab, um ihn wegzunehmen';
$string['brickat'] = '{$a->brick}, in Spalte {$a->col}, Reihe {$a->row}';
$string['brickheight'] = 'Höhe';
$string['brickimage'] = 'Bild';
$string['brickimage_help'] = 'Ein Bild des Modells, zum Beispiel ein Foto echter Bausteine. Laden Sie ein Bild hoch oder ziehen Sie es hierher, und schneiden Sie es bei Bedarf zu, drehen oder spiegeln Sie es. Es wird mit höchstens 1200 Pixeln an der längsten Seite gespeichert. Prüfen Sie, ob das Lösungsmodell zum Bild passt: Bewertet wird nach dem Lösungsmodell, nicht nach dem Bild.';
$string['brickislocked'] = '(festgemacht: er ist richtig)';
$string['bricklabel'] = '{$a->shape} in {$a->colour}, {$a->width} breit';
$string['bricklabeltall'] = '{$a->shape} in {$a->colour}, {$a->width} breit und {$a->height} hoch';
$string['bricknotplaced'] = 'Nicht platziert';
$string['brickplaced'] = 'Platziert';
$string['bricksheader'] = 'Steine';
$string['bricktype'] = 'Steinarten';
$string['bricktype_help'] = 'Die Steine, die die Lernenden verwenden können. Jede Art hat eine Form, eine Breite in Noppen, eine Höhe in Reihen, eine Farbe und eine Anzahl im Vorrat. Setzen Sie die Form auf Keine, um eine Art nicht mehr zu verwenden. Arten, die nicht im Lösungsmodell vorkommen, können als Ablenker dienen.';
$string['bricktypex'] = 'Steinart {no}';
$string['brickwidth'] = 'Breite';
$string['canvascaption'] = 'Dein Modell';
$string['canvasempty'] = 'Dein Modell hat noch keine Steine.';
$string['canvasheader'] = 'Baufläche und Lösung';
$string['canvasheight'] = 'Höhe';
$string['canvaslabel'] = 'Dein Modell: {$a}';
$string['canvassize'] = 'Größe der Baufläche';
$string['canvassize_help'] = 'Die Breite der Baufläche in Noppen und ihre Höhe in Reihen. Eine Reihe ist so hoch wie ein Stein.';
$string['canvaswidth'] = 'Breite';
$string['checkpartial'] = 'Unfertige Modelle prüfen';
$string['checkpartial_help'] = 'Ohne diese Option bewertet Prüfen ein Modell erst, wenn es mindestens so viele Steine wie die Lösung hat. Vorher wird nur angezeigt, wie viele Steine das Modell hat, und es wird kein Versuch verbraucht.

Mit dieser Option bewertet Prüfen das Modell so, wie es ist, sobald es einen Stein hat. Jedes Prüfen verbraucht einen Versuch, die Hinweise werden angezeigt, und für spätere Versuche gilt der Abzug.';
$string['clear'] = 'Alles weg';
$string['colour'] = 'Farbe';
$string['colourblack'] = 'Schwarz';
$string['colourblue'] = 'Blau';
$string['colourbrown'] = 'Braun';
$string['colourgreen'] = 'Grün';
$string['colourorange'] = 'Orange';
$string['colourpink'] = 'Rosa';
$string['colourpurple'] = 'Lila';
$string['colourred'] = 'Rot';
$string['colourwhite'] = 'Weiß';
$string['colouryellow'] = 'Gelb';
$string['confetti'] = 'Konfetti werfen';
$string['confetti_help'] = 'Konfetti, das geworfen wird, wenn Lernende ein Modell prüfen und es richtig ist. Es wird einmal geworfen, direkt nach der Bewertung, und nicht für Lernende, deren Gerät reduzierte Bewegung wünscht. Dafür wird das Konfetti-Plugin (local_confetti) benötigt.';
$string['confettinone'] = 'Kein Konfetti';
$string['confettitext'] = 'Konfetti-Text';
$string['confettitext_help'] = 'Der Text oder das Emoji, das geworfen wird, zum Beispiel ⭐ oder Gut gemacht! Bleibt das Feld leer, wird normales Konfetti geworfen.';
$string['correctanswer'] = 'Das Modell, das gebaut werden soll:';
$string['errorcanvas'] = 'Wählen Sie die Breite und Höhe der Baufläche.';
$string['errorcolour'] = 'Wählen Sie eine Farbe.';
$string['errorduplicatetype'] = 'Diese ist gleich wie Steinart {$a}.';
$string['errormodelbounds'] = 'Der Stein {$a->brick} passt nicht auf die Baufläche.';
$string['errormodelempty'] = 'Geben Sie das Modell an, das die Lernenden bauen müssen.';
$string['errormodeloverlap'] = 'Der Stein {$a->brick} ist an derselben Stelle wie ein anderer Stein.';
$string['errormodelquantity'] = 'Der Stein {$a->brick} ist einer mehr von seiner Art, als der Vorrat enthält.';
$string['errormodelsupport'] = 'Der Stein {$a->brick} steht weder auf der Grundplatte noch auf den Noppen eines Steins darunter.';
$string['errormodeltype'] = 'Der Stein {$a->brick} verwendet die Steinart Nummer {$a->type}, die nicht eingerichtet ist.';
$string['errormodelunreadable'] = 'Schreiben Sie jeden Stein als Art:Spalte,Reihe und trennen Sie die Steine durch Semikolons.';
$string['errornobricks'] = 'Richten Sie mindestens eine Steinart ein.';
$string['errornoimage'] = 'Fügen Sie ein Bild des Modells hinzu, oder lassen Sie es aus dem Lösungsmodell zeichnen.';
$string['errornoimagealt'] = 'Beschreiben Sie das Bild für Lernende, die einen Screenreader verwenden.';
$string['errorquantity'] = 'Die Anzahl im Vorrat muss zwischen 0 (unbegrenzt) und 99 liegen.';
$string['errorshape'] = 'Wählen Sie eine Form.';
$string['errorshapemissing'] = 'Diese Form ist auf dieser Website nicht installiert. Wählen Sie eine andere Form.';
$string['errorsize'] = 'Diese Form kann nicht so groß sein.';
$string['errortoomanytypes'] = 'Eine Frage kann höchstens {$a} Steinarten haben.';
$string['extrahelp'] = 'Extra-Hilfe';
$string['extrahelp_help'] = 'Macht das Bauen leichter zu lernen und zu bedienen, zum Beispiel für kleine Kinder, die noch nicht lesen können, für Anfänger oder für Lernende an einem kleinen Touchscreen: Eine kurze Animation zeigt statt eines Hilfetexts, wie man einen Stein zieht; ein Mülleimer zeigt, wo man Steine zum Wegnehmen ablegt; die Ziele sind größer; Prüfen und Erneut versuchen haben Bilder; und es gibt Töne, mit einer Taste zum Stummschalten. Die Bewertung bleibt gleich.';
$string['extrahelp_setting'] = 'Standard für neue Fragen: ob sie Extra-Hilfe beim Bauen geben.';
$string['gradingallornothing'] = 'Alles oder nichts';
$string['gradingheader'] = 'Bewertung';
$string['gradingmode'] = 'Bewertung';
$string['gradingmode_help'] = 'Teilpunkte geben für jeden Stein an der richtigen Stelle einen Anteil der Punkte, bezogen auf die Steine in der Lösung oder im Modell, je nachdem, welche mehr sind. Zusätzliche Steine kosten also Punkte. Alles oder nichts gibt die Punkte nur, wenn das Modell genau der Lösung entspricht.';
$string['gradingpartial'] = 'Teilpunkte';
$string['gravity'] = 'Schwerkraft';
$string['gravity_help'] = 'Jeder Stein muss auf der Grundplatte oder auf den Noppen eines Steins darunter stehen, und Steine fallen, bis sie das tun. Schalten Sie dies für flache Bilder und Muster aus, bei denen Steine überall liegen können.';
$string['guide'] = 'Vorlage auf der Baufläche';
$string['guide_help'] = 'Ein blasser Umriss des ganzen Modells auf der Baufläche, dort, wo es gebaut werden muss, für Lernende, die die meiste Hilfe brauchen, etwa die jüngsten Kinder. Mit einer Vorlage muss das Modell genau an dieser Stelle gebaut werden.';
$string['guidenone'] = 'Keine';
$string['guideoutline'] = 'Umriss des Modells';
$string['helpheader'] = 'Hilfe für Lernende';
$string['hintlockcorrect'] = 'Richtige Steine festmachen';
$string['hintpictures'] = 'Hinweis {no}: Bilder';
$string['hintshownext'] = 'Zeigen, wohin der nächste Stein gehört';
$string['imagealt'] = 'Beschreibung des Bildes';
$string['imagealt_help'] = 'Beschreibt das Modell für Lernende, die einen Screenreader verwenden. Wenn das Bild aus dem Lösungsmodell gezeichnet wird und dieses Feld leer bleibt, wird eine Beschreibung aus den Steinen der Lösung erstellt.';
$string['imagealtdrawn'] = 'Ein Modell aus {$a->count} Steinen: {$a->bricks}';
$string['imagealtdrawnone'] = 'Ein Modell aus einem Stein: {$a->bricks}';
$string['imagedrawn'] = 'Aus dem Lösungsmodell zeichnen';
$string['imageheader'] = 'Bild';
$string['imagesource'] = 'Bild des Modells';
$string['imagesource_help'] = 'Das Bild, das die Lernenden nachbauen. Aus dem Lösungsmodell gezeichnet, passt es immer zur Lösung. Ein hochgeladenes Bild, etwa ein Foto echter Bausteine, muss von Hand mit dem Lösungsmodell abgeglichen werden.';
$string['imageuploaded'] = 'Bild hochladen';
$string['keyhelp'] = 'Um einen Stein hinzuzufügen, wähle ihn im Vorrat, bewege ihn mit den Pfeiltasten und drücke die Eingabetaste, um ihn abzulegen. Auf einem Stein nimmt die Eingabetaste ihn auf, um ihn zu bewegen, und Entf nimmt ihn weg. Escape legt einen Stein zurück. Strg und Z macht rückgängig.';
$string['modelpreview'] = 'Vorschau';
$string['modelpreview_help'] = 'Das Lösungsmodell so, wie die Lernenden es im Bild sehen, gezeichnet, während Sie die Steinarten, die Baufläche und das Lösungsmodell bearbeiten. Bauen Sie die Lösung hier: Ziehen Sie Steine aus dem Vorrat, oder wählen Sie einen und klicken Sie, wohin er gehört, so wie die Lernenden es tun. Stimmt etwas mit einem eingegebenen Lösungsmodell nicht, sagt die Vorschau, was, und zeichnet die Steine, die platziert werden können.';
$string['mute'] = 'Töne an oder aus';
$string['needsjavascript'] = 'Zum Bauen des Modells wird JavaScript benötigt.';
$string['noshape'] = 'Keine';
$string['numpartscorrect'] = 'Steine an der richtigen Stelle: {$a}.';
$string['picturecaption'] = 'Bau das nach';
$string['placehelp'] = 'Ziehe Steine aus dem Vorrat auf die Grundplatte, oder wähle einen Stein und klicke, wohin er gehört. Zieh einen Stein von der Baufläche, um ihn wegzunehmen.';
$string['pleasebuild'] = 'Bau das Modell, bevor du es prüfst.';
$string['pleasefinish'] = 'Dein Modell hat {$a->placed} Steine. Das Modell im Bild hat {$a->total}.';
$string['pluginname'] = 'Bausteine';
$string['pluginname_help'] = 'Die Lernenden sehen ein Bild eines Modells und bauen dasselbe Modell nach, indem sie Bausteine auf eine Grundplatte ziehen.';
$string['pluginname_link'] = 'question/type/brickbuild';
$string['pluginnameadding'] = 'Bausteine-Frage hinzufügen';
$string['pluginnameediting'] = 'Bausteine-Frage bearbeiten';
$string['pluginnamesummary'] = 'Zeigt ein Bild eines Modells aus Bausteinen. Die Lernenden bauen dasselbe Modell nach, indem sie Steine aus einem Vorrat auf eine Grundplatte ziehen. Die Steine im Vorrat werden in jeder Frage festgelegt.';
$string['positionanywhere'] = 'Irgendwo auf der Grundplatte';
$string['positionexact'] = 'Genau an der Stelle';
$string['positionmode'] = 'Position';
$string['positionmode_help'] = 'Irgendwo auf der Grundplatte bewertet das Modell, wo auch immer es gebaut wird, solange die Steine zueinander richtig liegen. Genau an der Stelle bewertet jeden Stein nur dort, wo er im Lösungsmodell liegt.';
$string['previewnojs'] = 'Für die Vorschau wird JavaScript benötigt.';
$string['privacy:metadata'] = 'Der Fragetyp Bausteine speichert keine personenbezogenen Daten.';
$string['quantity'] = 'Anzahl im Vorrat';
$string['questionaudio'] = 'Audio zur Frage';
$string['questionaudio_help'] = 'Optional. Eine Audiodatei, etwa die vorgelesene Frage, für Kinder, die noch nicht lesen können. Sie wird abgespielt, wenn die Lernenden auf die große Abspieltaste drücken; sie startet nie von selbst.';
$string['questionaudiolabel'] = 'Frage anhören';
$string['shape'] = 'Form';
$string['shapearch'] = 'Bogen';
$string['shapebrick'] = 'Stein';
$string['shapelabelarch'] = 'Bogen';
$string['shapelabelbrick'] = 'Stein';
$string['shapelabelmissing'] = 'Stein mit unbekannter Form';
$string['shapelabelplate'] = 'Platte';
$string['shapelabelround'] = 'Rundstein';
$string['shapelabelslopeleft'] = 'Dachstein nach links abfallend';
$string['shapelabelsloperight'] = 'Dachstein nach rechts abfallend';
$string['shapelabelwindow'] = 'Fenster';
$string['shapemissing'] = 'Unbekannte Form ({$a})';
$string['shapeplate'] = 'Platte';
$string['shaperound'] = 'Rundstein';
$string['shapeslopeleft'] = 'Dachstein nach links abfallend';
$string['shapesloperight'] = 'Dachstein nach rechts abfallend';
$string['shapewindow'] = 'Fenster';
$string['showgrid'] = 'Gitterlinien anzeigen';
$string['showme'] = 'Zeig mir, wie es geht';
$string['summarise'] = '{$a->count} Steine: {$a->bricks}';
$string['summariseone'] = 'Ein Stein: {$a->bricks}';
$string['summarisetype'] = '{$a->count} × {$a->brick}';
$string['traybrick'] = '{$a->brick}, noch {$a->left}';
$string['traybrickunlimited'] = '{$a}, so viele du willst';
$string['trayheading'] = 'Steine zum Bauen';
$string['undo'] = 'Rückgängig';
$string['unlimited'] = 'Unbegrenzt';
$string['widthbyheight'] = 'mal';
