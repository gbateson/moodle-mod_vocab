# Plan: the Knowledge Forest, new games and reminders

Status: 2026-12-31. Step 1 has been started.

## Goal

Make the Vocabulary activity more motivating, with a shared purpose: students
build a better self through effort, and build something together through
collaboration.

1. **"Grow a Word"**, a word-guessing game (recall).
2. **The Knowledge Tree and Forest.** Each student grows a tree, and the class
   grows a forest on bare, grey land.
3. **Word Builder**, a game of jumbled words and sentences (recall, produce).
4. **Reminders**, to help students keep on track.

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

### 3. Word Builder (`game/builder`, recall and produce)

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

### 4. Reminders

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
| Word Invaders (recognize) | Shoot the falling word that matches the clue. The most like an arcade game. |
| Challenge levels | Calm (no timer), Brave (timer) and Heroic (short timer, fewer lives). Needs coins or another reward. |
| Coins | Spent on hints, shields and extra time. They must not affect mastery or grades. Needs a new table. |
| Avatars | The tree does this job for now. |
| Sound effects | With a mute button. |
| More themes | E.g. a library, a song, a lantern, a penguin, a balloonist. |
| AI story cloze | Students choose the topic and genre, and the AI writes the story, with hints and a picture. Needs teachers' approval, as in the dictionary. |
| Group forests | Each group has its own forest. |
| Rankings | Optional, anonymous, and led by personal bests, effort and improvement. Not for small classes. |
| Wordle | Similar to "Grow a Word", and a word list may have few words of the chosen length. |
| Crossword | Making the grid is complicated, and it is awkward on phones. |
| Branching story | Needs the most content. |

Not planned:

- **Word search**: students match the shapes of letters, not meanings.
- **Escape room**: the stages already unlock in order.
- **Millionaire**: too close to the quiz. Challenge levels would give the same
  excitement.
- **H5P or the Game plugin**: their scores would not count towards each word's
  progress without extra work.
- **Hangman**: replaced by "Grow a Word".
