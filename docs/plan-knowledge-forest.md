# Plan: the Knowledge Forest, new games, the mobile app and reminders

Status: 2027-01-01. "Grow a Word" can be played, with one theme (step 1). Teachers can
make crosswords, and students can do them (step 4). All the games work in the mobile app
(step 5), including "Word Invaders". The Knowledge Tree and Forest (step 2) is paused.
The next games are for the produce stage: see [plan-produce-games.md](plan-produce-games.md).

## Goal

Make the Vocabulary activity more motivating, with a shared purpose: students
build a better self through effort, and build something together through
collaboration.

1. **"Grow a Word"**, a word-guessing game (recall).
2. **The Knowledge Tree and Forest.** Each student grows a tree, and the class
   grows a forest on bare, grey land.
3. **Word Builder**, a game of jumbled words and sentences (recall, produce).
4. **Crossword**, made from the words of the activity (recall).
5. **The mobile app**: all the games work in the Moodle app, because students use it
   more and more.
6. **Reminders**, to help students keep on track.

The game comes before the forest because the forest is worked out from progress
that is recorded already: words passed before it is built will still count.

The common enemy is the bare land, not a person or a monster. It is never
called "ignorance", because weaker students might think that it means them.

## Principles

- **Every student's effort counts the same.** A step by a beginner is worth as
  much as a step by an expert.
- **Quiet times do no damage.** The tree and the forest never shrink because
  students were inactive.
- **No rankings.** The class total is shown without names, or numbers for each
  student.
- **No effect on grades.** The tree and forest show progress. They do not
  change it.
- **Growing, not losing.** Mistakes never harm anything. A word that was not found
  is shown with its meaning and audio, and comes back later.

## Decisions made

| Topic | Decision |
|---|---|
| Common goal | Grow the class's forest. Every student's progress, in any game, adds to it. |
| Class forest | One picture for the whole class. It does not have a tree for each student, because small trees would be a ranking. |
| Student's tree | Private: seen by the student, and by teachers in the report about that student. |
| Hangman | Replaced by "Grow a Word". Students choose what to grow. |
| Crosswords | Each student does a crossword alone. An activity can have several, and students choose one by its number of words. |
| Making crosswords | In the teacher's browser, not on the server. Teachers see each crossword before students can use it. |
| Size of crosswords | At least 4 words. |
| Mistakes in crosswords | When the grid is full, wrong letters are removed, and a message invites the student to continue. This counts as one hint for each word that had wrong letters. |
| Repeating a crossword | Not until a day after finishing it. Students can do a different one at any time. |
| Clues in crosswords | One for each word. Teachers choose one type for all the words, or a random mixture. |
| Hints in crosswords | No limit, but each one lowers the score. More than two for a word gives it 0 in that attempt. |
| Mobile app | All the games must work in the Moodle app. The app shows the games' normal web pages in a frame, without cookies, so each game is only made once. |
| Rankings | Not now. |
| Other players | Only through the forest. No live play, because standard Moodle has no real-time channel. |

## Open questions

Each has a suggested answer, which the steps below assume.

1. **How fast should the forest grow?** One tree for every 20 steps (see
   step 2), as an activity setting. The right number depends on the size of
   the class and word list, so it should be tried with a real class.
2. **Should existing activities get the forest when the plugin is upgraded?**
   Yes, because it needs no setting up, and can be switched off.
3. **Should reminders be on by default?** Off for existing activities, so that
   students do not suddenly get messages, and on for new ones.
4. **With separate groups, does each group have its own forest?** Not at first:
   there is one forest for the activity.
5. **What does a word in a crossword score after one or two hints?** 0.9 and 0.8.
   A word only counts as a success if it reaches the activity's "Minimum attempt
   score", which is 80% by default. With lower scores, e.g. 0.75 and 0.5, even one
   hint would mean that the word does not count.
6. **What if a crossword has words that a student has not reached yet?** They can
   do the crossword if at least one of its words is available to them at the recall
   stage. Words that have not passed the earlier stages are for practice: they are
   in the crossword, but are not scored.

## What existed before

- `vocab_word_stages` has each student's progress with each word at each stage
  (`timepassed`, `timecompleted`), and when it is due (`timedue`). The tree and
  forest can be worked out from it, so they need no new tables.
- [renderer.php](renderer.php): `view_page()` puts together the activity page,
  and `view_results()` draws each student's pie chart.
- [classes/roundgame.php](classes/roundgame.php) is the base of the flashcards
  and memory game. For the new games, four things needed changing (done in step 1):
  - it supports only the learn stage;
  - it is always open, and adds completed words to fill a round;
  - `save_answers()` replaces all of the attempt's `data` with the answers, so
    anything else kept there, e.g. the theme, would be lost;
  - the browser says whether the student knew the word, which is fine for
    learning, but not for recall.
- [classes/dictionarygame.php](classes/dictionarygame.php) gives games their
  definitions, glosses, sample sentences and audio, and makes missing ones.
- `vocab_sample_words` records which form of a word a sample sentence uses,
  e.g. "went" for "go", so the right word can be left out of a sentence.
- [classes/notification.php](classes/notification.php) sends messages, but only
  to teachers, about problems with games.
- There is no `db/tasks.php`, so the plugin has no scheduled tasks yet.

## Steps

Each step should leave the plugin working, and be committed to SVN and GitHub
on its own.

### 1. "Grow a Word" (`game/grow`, recall) — in progress

Done: the shared code, and the game with its first theme, the seedling. Next: the
owl's nest and the beehive, and the choice of theme, after the seedling has been
tried.

Students guess a word one letter at a time, to help something grow. Nothing is
harmed by a wrong letter: right letters make it grow, and wrong ones only use up
water, or whatever helps it. When there is none left, it waits for the next round.

**Themes.** Students choose one at the start of a round. Each has a picture that
grows with each right letter, and six of something that helps it.

| Theme | Each right letter | A wrong letter or a clue uses | If the word is found |
|---|---|---|---|
| The seedling | It grows a little | A drop of water | It becomes a tree |
| The owl's nest | A twig is added to the nest | A twig from the pile | The owls move in |
| The beehive | The honeycomb fills a little | A flower | The bees make honey |

**Playing:**

- Clues: the definition, gloss, a sample sentence with a gap, or the audio.
  Teachers choose which are used. None is shown at first, and each one uses a
  drop of water, but never the last drop. If the word itself is in a definition, it is hidden.
- Letters are chosen on the screen or with the keyboard. The letters on the
  screen are those used by the activity's words, together with the usual
  alphabet of the language. Spaces, hyphens and apostrophes are shown from the
  start.
- When the word is found, or the water runs out, it is shown with its meaning and audio.
- There is no timer.

**Scores:**

- A word scores 1 if it was found, or 0.
- The browser sends the letters that were guessed, in order, and the number of
  clues, and the server works out the score from them. A determined student could still find the
  word in the page, as with any game in the browser.
- A round can be continued, even in the middle of a word: each guess and clue is
  saved straight away, so loading the page again gives no water back.

**Languages.** The game needs words that are spelled with an alphabet or kana. A
word written with kanji is "not ready" for this game, so it is not chosen.

**How it is made:**

- Change `roundgame` so that each game can say which stages it supports and
  whether it is always open, and so that `save_answers()` keeps the rest of the
  attempt's `data`. The flashcards and memory game must work as before.
- `vocabgame_grow` extends `roundgame`, and has its own web service function for
  the guesses.
- `pix/tile.svg` (see "Tile background" in [games.md](docs/games.md)).
- PHPUnit tests: scores from guesses, words that cannot be used, hidden words in
  definitions, gaps in sentences. Behat: find a word, and run out of water.

### 2. The Knowledge Tree and Forest

**The student's tree.** Each word is one place on the tree, which shows how far
the student has got with it:

| The word is | On the tree |
|---|---|
| not passed at any stage | nothing yet |
| passed at learn | a bud |
| passed at recognize | a leaf |
| passed at recall | a flower |
| passed at produce | an unripe fruit |
| mastered (completed at every chosen stage) | a ripe fruit |

- The furthest stage passed is shown. If an activity does not use a stage, its
  step is skipped, but a mastered word is always a ripe fruit.
- A new student has a seedling, not an empty space. The trunk and branches grow
  with the number of words started.
- A tree has at most 60 places. With a longer word list, each place stands for
  several words, in proportion.

**The class forest.** Its size depends on the class's **steps**:

- One step is one word passed at one stage by one student.
- Everyone's steps count, including those of students who have left the course,
  so that the forest does not shrink. Steps by users with `mod/vocab:manage`
  do not count, because teachers try the games out.
- Every 20 steps adds a tree (see open question 1). The forest spreads sideways
  across the bare land, which turns green.
- At some sizes, something new appears, e.g. flowers, birds, a stream, a deer.
- At most 60 trees are drawn. After that, only the number goes up.
- The forest can still get smaller in a few cases: a teacher deletes an attempt
  or lowers a score, a student's data is deleted, or the course is reset. Words
  that are removed from the word list still count.

**On the activity page.** The forest is above the results, with a line of text,
e.g. "Our class has grown 14 trees. 6 more steps will grow the next one." The
student's tree is beside the pie chart. After a round, the game shows what the
student added, e.g. "You added 5 steps to the forest."

**How it is made:**

- `\mod_vocab\forest`: `get_tree(int $userid)`, `count_steps()` and
  `get_forest()`. One query counts the steps.
- `templates/tree.mustache` and `templates/forest.mustache`: drawn as SVG by the
  server, so they work without JavaScript. The places of the trees depend only
  on their number, so the picture is the same each time.
- Accessibility: a text alternative with the numbers. Buds, leaves, flowers and
  fruit differ in shape as well as colour, including unripe and ripe fruit.
  Any movement respects the browser's "reduced motion" setting.
- Two new fields in `vocab`: `forest` (on or off) and `foreststeps` (steps for
  each tree), with settings in `mod_form.php`. Backup copies all the fields of
  `vocab`, so it should need no changes.
- PHPUnit tests: steps, skipped stages, mastered words, teachers' attempts,
  students who left, long word lists. Behat: the tree and forest after a game.

### 3. Word Builder (`game/builder`, recall and produce) — done

Students tap jumbled tiles to put them in order.

| Stage | The tiles are | They make | The clue is |
|---|---|---|---|
| Recall | letters | the word | the definition, gloss or audio |
| Produce | words | a sample sentence that uses the word | the translation or audio |

- Tiles are tapped or chosen with the keyboard, not dragged, so that the game
  works on phones and for everyone.
- Two tiles with the same text can be used in either place.
- Students have two tries at each word or sentence. It scores 1 if it is right
  by the second, or 0. The browser sends the order of the tiles, and the server
  checks it.
- Only sentences of 4 to 10 words are used. Some sentences have more than one
  correct order, so the clue must make the meaning clear, and the original is
  shown at the end.
- Sentences are split at spaces, so sentences in languages without them, e.g.
  Japanese, are not ready for this game.
- `vocabgame_builder` extends `roundgame`, as changed in step 1.
- PHPUnit tests: jumbling (never already in order), repeated tiles, scores,
  sentences that cannot be used. Behat: one round at each stage.

### 4. Crossword (`game/crossword`, recall) — done

Students do a crossword made from the words of the activity. Each student works
alone, although two students can of course look at one screen together.

**Making crosswords (teachers):**

- On a page of the game, a teacher chooses how many crosswords to make, and how
  many words are in each, e.g. 6, 8 or 10. The words are shared out so that each
  word is in at least one crossword, if possible.
- The crosswords are made by JavaScript in the teacher's browser, and shown to
  the teacher, who can keep, remake or delete each one. A slow or failed attempt
  cannot affect the server.
- It must not run for ever in the browser either. It places the longest word, adds
  each other word where it crosses a letter, and tries again with the words in
  another order. Every loop has a limit: at most e.g. 200 tries or 2 seconds for
  each crossword. Then the best one is used: the most words, the most crossings,
  and the smallest grid.
- A word that does not fit is left out, and the teacher is told which.
- A crossword has at least 4 words. One with only 1, 2 or 3 is ignored: it is not
  shown to the teacher or saved. If no crossword with 4 words can be made, e.g.
  because the word list is too short, the teacher is told why.
- The grid has at most 10 columns, so that it fits on a phone.
- The server checks each crossword before it is saved: there are at least 4 words, they
  belong to the activity, the letters agree where words cross, all the words are connected, and
  no words touch by accident.

**Words that can be used.** At least 3 letters, no longer than the grid, spelled
with an alphabet or kana, not kanji. Spaces and hyphens are left out of the grid,
and the clue gives the lengths, e.g. "(3, 5)". Accented letters are different
letters: "é" only crosses "é".

**Playing (students):**

- Students choose a crossword from a list, by its number of words. The list shows
  which ones they have done, and their best score. One that was finished less than
  a day ago is closed, and the list shows when it can be tried again.
- Each word has one clue: its definition, a sample sentence with a gap, or its
  gloss. The teacher chooses one type for all the words, or a random mixture. A
  word that does not have the chosen type gets one of the others.
- The clue of the chosen word is shown beside or below the grid. The list of all
  the clues can be opened.
- Letters are typed, or chosen on the screen, as in "Grow a Word". The arrow keys
  move around the grid. Choosing a square where two words cross again changes the
  direction.
- Each letter is saved, so a crossword can be continued later.
- Screen readers get the clues as a list, each with its number, direction, length
  and the letters so far.
- When the grid is full, the server checks it. If there are mistakes, the wrong
  letters are removed, and a message invites the student to continue.
  Each time that this happens, it counts as one hint for each word that had wrong
  letters, however many there were. Otherwise students could find the letters free,
  by filling the grid with guesses.
- When every letter is right, or the student chooses to stop, the crossword is
  finished, and all the words are shown, with their meanings.

**Hints and scores:**

- A hint shows one letter of the chosen word. There is no limit, and students see
  the cost before they ask. It only lowers the score of the chosen word, even if
  the letter is also in another word.

| Hints and corrections for the word | Score, if the word is right |
|---|---|
| 0 | 1 |
| 1 | 0.9 |
| 2 | 0.8 |
| 3 or more | 0 |

- A word that is wrong or not finished scores 0. The score of the crossword is the
  average of its words, so every hint lowers it.
- The answers are not in the page. The server gives the letters of the hints, and
  works out the scores.

**How it is made:**

- A new table in mod_vocab, `vocab_crosswords`: the game instance, the number of
  words, and the layout as JSON (each word with its place, direction and random clue). It must be
  added to backup and restore, with the ids of the words mapped.
- An attempt keeps its own copy of the grid, so that it can still be finished, and
  shown in reports, if the teacher deletes the crossword.
- If a word is removed from the activity, its crosswords still work, but the word
  is not scored, and the teacher is told that a crossword needs attention.
- `\mod_vocab\letters` has the code for letters that "Grow a Word" and the crossword
  share.
- The game extends `dictionarygame`, not `roundgame`, because its words come from
  the crossword, and its scores are not only 0 or 1.
- The method is our own. The generator that Very Good Ventures made for Google
  (github.com/VGVentures/io_crossword) has no licence, so its code cannot be used,
  and it is meant for much larger lists of words.
- PHPUnit tests: checking grids, too few words, hints, scores, words not reached yet, removed
  words, backup. Behat: make crosswords; do one with hints; continue one.

### 5. The mobile app — made, but not yet tried on all phones

Students can open the activity in the Moodle app, and play all its games, without
leaving the app or logging in again. This comes before more games, so that each new
game is designed for the app from the start.

**What there is now.** `db/mobile.php` and `classes/output/mobile.php` send the HTML of
the activity's page to the app, without its JavaScript and styles. The games have
nothing for the app.

**What other plugins do:**

| Approach | Used by |
|---|---|
| Screens in the app's own code | The main core activities, e.g. quiz and forum. Only Moodle HQ can add these. |
| Templates with the app's own components | Choicegroup, Custom certificate. Good for simple screens, but each game would have to be made and maintained twice. |
| The normal web page, in a frame in the app | Poodll ReadAloud, MiniLesson, Solo and Wordcards, EnglishCentral, and the older H5P plugin. Core SCORM also plays its packages in a frame. |

We use the third, because our games are mostly JavaScript. SpeakUp questions
(`qtype_speakup`) use it too. Its code works in the app already, so ours is based on it.

**How it is made:**

- **No cookies.** Phones may not keep cookies in frames, so a game in the app has no
  session. `game/frame.php` is opened with a key that can be used once, within 5
  minutes (`\mod_vocab\mobile_support`). Then the game uses the app's web service
  token, which the app sends only to the site's own address.
- **The list of games** is a simple screen of the app
  (`templates/mobile_view.mustache`), with how many words are completed. Each game opens
  on its own screen, so the app's Back button works.
- **The list stays up to date.** The app keeps copies of pages, so the list could say
  that a game is locked after the student has opened it. `mobile/view.js` refreshes
  the list when the app shows a copy, and when the student comes back from a game or
  from the browser.
- **The frame** is made by `mobile/game.js`, which is run by the app.
- **`mod_vocab/server`** (JavaScript) is used by the games to call the site, load audio
  files and go to another page. In a browser it uses the session, and in the app the
  token.
- A game that works in the app has `supports_app()` and `render_game()` (see
  `\mod_vocab\gamebase`). The other games open in the browser from the app.
- Teachers' pages, e.g. "Make crosswords", can wait: teachers can use a browser.

**Order:**

1. The shared code and "Grow a Word" — made, to be tried on phones.
2. Flashcards, memory game and glossary — made, to be tried on phones.
3. Crossword, which has several pages — made.
4. Quiz, in three steps:
   1. The types of question that are ordinary forms: true/false, multiple choice, short answer,
      numerical, matching, cloze, and choosing or dragging missing words — made.
   2. Marks that arrive later, on the website too — made. See below.
   3. SpeakUp questions in the app — made. See below.

**The quiz in the app.** It shows Moodle's own questions in the same frame as the other games:

- The answers are sent by `vocabgame_quiz/app` to a web service function, and are also saved
  as the student goes.
- The pictures and audio of questions load with the user's key for files, as the pictures in
  Moodle's emails do.
- Only the types in `\vocabgame_quiz\game::get_app_qtypes()` are used in the app. Each type must be
  tried there before it is added. If a student has no words with such questions, or has started
  a quiz with another type on the website, the app opens the quiz in the browser.

**SpeakUp in the app.** In Moodle's own quiz, the app shows the recorder in its own frame
(`respond.php`), which has no session. Our quiz is in such a frame already, so the recorder is
put straight in it, without a second frame:

- SpeakUp uses the app's token in our frame too (`qtype_speakup/appframe`), to save and play
  recordings, and to check whether an answer has been marked.
- `speakup` is one of the types that work in the app if SpeakUp's own setting allows it
  (`\qtype_speakup\mobile_support::works_in_frames()`).
- The quiz does not send the answers while something is being recorded or saved. If a student
  presses "Finish" while recording, they are asked whether to stop, and the recording is saved
  first. Each recording is also saved as soon as it is made.
- Links to the site's other pages, e.g. the AI policy, open in the browser.
- Question sets (`questionset`) with SpeakUp parts come later.
- Recording must still be tried on real phones, both iPhone and Android.

**Marks that arrive later.** SpeakUp questions that AI assesses, and essays that a teacher
marks, have no mark when the quiz is finished.

- Their words are "waiting to be marked". They have no score (`vocab_word_attempts.score` is
  null), and do not change the student's progress or grade. An answer that was left empty gets 0.
- The quiz does not choose a waiting word again for a day, or until it has a score.
- The quiz asks SpeakUp to assess its answers (`\qtype_speakup\ai_queue::queue_attempt()`). When
  a mark arrives, SpeakUp calls `mod_vocab_qtype_speakup_assessed()`, and the word, the attempt and
  the grade are updated. SpeakUp tells the student, or tells the teachers if it failed.
- Teachers give a score to a waiting word with "Change scores" on the attempt's report. A mark
  that comes later does not replace it.
- SpeakUp parts of question sets are not assessed in our quiz yet. A teacher can give a score.

**To check on real phones**, both Android and iPhone:

- Opening a game, saving, and starting another round, without a session.
- Audio. The speech that is built into browsers may not work in the app on some
  phones. AI audio files should be safer.
- The size of the screen, the Back button, and turning the phone.
- Each game: the quiz, glossary, flashcards, memory game, "Grow a Word" and crossword.

**Limits.** The games need an internet connection, as Poodll's activities do.

**Testing.** PHPUnit tests check the keys, the access and the templates. Behat acts as
the app: it runs `mobile/game.js` on a page of another site, with only a token. The app
itself is tried by hand, on a development site that the phone reaches through a tunnel.
A free ngrok tunnel does not work for this: it sends a warning page to browsers instead
of each script and style, and a frame without cookies cannot accept the warning, so the
game stays at "Loading...".

The app also has a version for browsers, at <https://latest.apps.moodledemo.net>, which
can use a site on `localhost`. Chromium must be started with `--disable-web-security`
and its own profile. This is the quickest way to try a game in the app, but it does not
show how phones treat frames, cookies and audio.

### Word Invaders (`game/invaders`, recognize) — made

Students shoot the falling word that matches the clue. It is the most like an arcade
game, and it gives the recognize stage a game that is not a quiz. It works in the Moodle
app. See "Word Invaders" in games.md.

### 6. Reminders

A daily scheduled task sends students a message when it would help.

**When.** The student still has words to master, and one of these is true:

- some words are due for review (with spaced repetition);
- they have not played for some days, e.g. 7;
- the games close soon, e.g. in 3 days.

**Limits:**

- At most one message a week for each student, with all their activities in it.
- After three messages without a game being played, no more are sent until the
  student plays again.
- No message if the student cannot play: the activity is hidden or restricted,
  the games are not open, or the student is suspended.
- Students can switch them off, or choose email, the web or the mobile app, in
  their Moodle notification preferences.

**Tone.** Inviting, never blaming, e.g. "5 words are ready to review. They will
help your forest grow." The forest is only mentioned if it is switched on.

**How it is made:**

- `db/tasks.php` and `\mod_vocab\task\send_reminders`. Messages are written in
  each student's own language.
- A new message provider, `reminder`, in `db/messages.php`.
- `\mod_vocab\notification` is changed so that both kinds of message share the
  code that sends them.
- Two new fields in `vocab`: `reminders` (on or off) and `reminderdays` (days
  without playing).
- A new table, `vocab_reminders`: the student, when the last message was sent,
  and how many were sent since they last played. It must be added to the
  privacy provider. It belongs to the site, so it is not backed up.
- PHPUnit tests: each reason, each limit, and that nothing is sent twice.

Reminders do not depend on the other steps, so they could be done first.

## Later

Ideas to keep, in no fixed order:

| Idea | Notes |
|---|---|
| Challenge levels | Calm (no timer), Brave (timer) and Heroic (short timer, fewer lives). Needs coins or another reward. |
| Coins | Spent on hints, shields and extra time. They must not affect mastery or grades. Needs a new table. |
| Avatars | The tree does this job for now. |
| Sound effects | With a mute button. |
| More themes | E.g. a library, a song, a lantern, a penguin, a balloonist. |
| AI story cloze | Students choose the topic and genre, and the AI writes the story, with hints and a picture. Needs teachers' approval, as in the dictionary. |
| Group forests | Each group has its own forest. |
| Rankings | Optional, anonymous, and led by personal bests, effort and improvement. Not for small classes. |
| Wordle | Similar to "Grow a Word", and a word list may have few words of the chosen length. |
| Crosswords from words that are due | A new crossword for each student. It would have to be made in the student's browser or on the server. |
| Branching story | Needs the most content. |

Not planned:

- **Word search**: students match the shapes of letters, not meanings.
- **Escape room**: the stages already unlock in order.
- **Millionaire**: too close to the quiz. Challenge levels would give the same
  excitement.
- **H5P or the Game plugin**: their scores would not count towards each word's
  progress without extra work.
- **Hangman**: replaced by "Grow a Word".
