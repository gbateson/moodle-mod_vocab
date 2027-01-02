# Games in the Vocabulary activity: design

This note describes how games work in the Vocabulary activity: how students
progress through the words in a word list, how games are chosen and played,
and how a game reports what each student achieved with each word. It is the
reference for building the engine and the games themselves.

## Aims

In a Vocabulary activity, students master each word in a word list by playing
"games". Students with different kinds of intelligence and learning styles
should all be catered for, so there is a choice of games at each stage of
learning a word. Whatever game is played, the result is the same: a list of
words, with a score for each. The activity records these scores, and from
them works out how far each student has got with each word.

## Stages

Learning a word goes through four stages, in this order:

| Stage | What the student does with the word | Example games |
|---|---|---|
| Learn | Meets it: its meaning, sound, picture and use | Flashcards (image, audio, definition, example sentence) |
| Recognize | Picks it out from choices | Quiz (multiple choice), "Word Invaders", matching |
| Recall | Brings it to mind without choices | "Grow a Word", Wordle, Word Builder (letters), cloze, crossword |
| Produce | Uses it to communicate | Word Builder (sentences), writing, speaking (SpeakUp), "How do you say that?", chat or talk with an AI |

Teachers choose which stages an activity uses. Every stage is optional, but
at least one must be chosen. Stages that are not chosen are skipped.

## Progress through the stages, for each word

Each student's progress is recorded for each word and each chosen stage:

- An **interaction** is one use of the word in a game. Each interaction has a
  score from 0 to 1.
- A **successful interaction** has a score of at least the activity's
  minimum score ("Minimum attempt score", e.g. 80%).
- A word is **passed** at a stage when it has had the stage's number of
  successful interactions to pass, e.g. 1.
- A word is **completed** at a stage when it has had the stage's number of
  successful interactions to complete, e.g. 3. The number to complete is at
  least the number to pass.

Teachers set the numbers to pass and complete for each chosen stage. The
activity's existing mastery settings say how successes are counted:

- "Any attempts": every success counts.
- "Most recent attempts": only the successes among the most recent
  interactions count.
- "Consecutive attempts": a failed interaction starts the count again.

### Which words a stage offers

A word is **available at a stage** when:

1. it has been passed at every earlier chosen stage, and
2. it has not been completed at this stage.

So a word can be passed at "recognize", and then be practised at "recall",
while it is still being completed at "recognize". When a game is played, it
is given only words that are available at its stage. When every word has been
completed at a stage, that stage's games are no longer offered (their buttons
are shown, but disabled).

### Spaced repetition

Teachers can turn spaced repetition on with the activity's "Minimum delay
between attempts" setting:

- None: successes count whenever they happen.
- Fixed delay: a success counts only if the given time has passed since the
  word's last counted success at that stage.
- Expanding delay: as fixed, but the delay grows with each counted success,
  e.g. 1 day, 2 days, 4 days. The delays are shortened if necessary, so that
  the words can still be completed before the activity closes ("Games close").

A word that is not yet due can still be played, if a game needs more words,
but its interactions do not count towards passing or completing.

### Mastery and the results chart

A word is **mastered** when it has been completed at every chosen stage. The
results chart on the activity's page shows, for each student:

- Completed: mastered words.
- In progress: words that have had at least one interaction.
- Not started: the other words.

The word list shows, for each word, a mark for each chosen stage: empty (not
started), half (passed) or full (completed).

The activity's grade is the percentage of words mastered, or of the
"Minimum word count", if it is set. If "Include partially completed words" is
on, words in progress count as a fraction, by the stages they have completed.

## Games

### Game plugins

Each game is a subplugin of the Vocabulary activity, of the type `vocabgame`,
in `mod/vocab/game/NAME`. A game says:

- which stages it can be used at,
- what materials it needs for a word, e.g. questions, an image, audio or an
  example sentence, and whether a word has them,
- how to make missing materials, if it can (in the background), and
- its own settings for an activity, e.g. the question category for a quiz.

A game is given one or more words by the activity, and uses them to find or
make its study materials. When an attempt is finished, it gives the activity a
list of words with a score from 0 to 1 for each, and the activity does the
rest (see "Recording results").

Games can be made in different ways, and the activity does not mind which:

- As Moodle questions, using the question engine: e.g. the quiz, matching,
  cloze, ordering and SpeakUp. Questions with several parts (e.g. matching)
  give a score for each part, so each part's word gets its own score.
- As games in the browser (JavaScript): e.g. "Grow a Word", Wordle and
  space invaders. Each round is set up by the server, and the scores that are sent
  back are checked against it, e.g. only words in the round can be scored.
- With AI, through the AI bridge (tool_aibridge): e.g. a monologue or a chat
  with an AI. The AI is asked to return a score for each target word.

### Tile pictures

Each game can have a picture that is shown at the top of its tiles on the
activity's page, so that teachers and students can recognize the game at a
glance. The title of the game is shown below the picture.

The background of the picture is transparent, and shows the light colour of the
stage at which the game is used. So the same picture is on blue for a quiz at the
"Recognize" stage, and on pink for a quiz at the "Recall" stage.

| | |
|---|---|
| File | `game/NAME/pix/tile.svg`, with `tile.png` as a fallback (e.g. `game/quiz/pix/tile.svg`). Moodle finds it with `$OUTPUT->image_url('tile', 'vocabgame_NAME')`. |
| Size | 300 x 180 pixels (5:3). The picture area of a tile is 150 x 90 pixels, so this is twice its size, for sharp images on high-resolution screens. The SVG's `viewBox` is `0 0 300 180`. |
| File size | Under 10 KB for the SVG, and under 30 KB for the PNG. |
| Safe area | Keep the top 30 pixels plain: on teachers' tiles, they hold the drag handle (top left) and the ⋮ menu (top right). |
| Content | A simple picture of what the student does in the game, e.g. answering a multiple-choice question for the quiz. **No words or letters**: the activity is used in many languages, and the title is shown anyway. Symbols such as "?" are fine. |
| Background | Transparent: don't draw one. The light colours of the stages are in the table below. A game that is used at only one stage can have its own background in the stage's range of colours, e.g. the dark blue sky of "Word Invaders" (Recognize). |
| Colours | Dark or strong colours that can be seen on the light colour of every stage, e.g. the activity's blue (`#1144ff`) and green (`#3a9a00`). Give white and yellow shapes an outline, or put them on a darker shape. Don't rely on colour alone: hidden games are shown in greyscale. |
| Style | Flat shapes with rounded corners, as in the activity's icon. No photos. |
| Without a picture | Games without `pix/tile.svg` or `pix/tile.png` show only the colour of the stage. |

The stages have these colours (`.vocab-stage-*` in `styles.css`, and
`mobile/styles.css` for the app). The dark colours were chosen so
that they can be told apart by people who are colour-blind, and so that they are not
mistaken for the blue, orange and grey of the chart of results.

| Stage | Dark: strip, number, marks in the word list | Light: heading, behind the pictures | Mid: "passed" in the marks of a class |
|---|---|---|---|
| Learn (green) | `#1a7453` | `#d9efe4` | `#86c2a6` |
| Recognize (blue) | `#0436a9` | `#d8e5fb` | `#8fb0ee` |
| Recall (magenta) | `#c9148a` | `#fde8f2` | `#ec8fc4` |
| Produce (purple) | `#522a6f` | `#e8dcf5` | `#b796d6` |

### Games in an activity

Teachers choose which games an activity offers, at which stage, and in which
order, with each game's own settings and title. Each choice is a "game
instance". The same game can be used more than once, at the same stage or at
different stages, e.g. a quiz of recognition questions and a quiz of recall
questions, as two instances.

Teachers add, edit, reorder, hide and delete game instances on the activity's
page, not in its settings form (see plan-manage-games.md). A new activity has
no games. A game that has been played is hidden, not deleted, so that
students' scores are kept.

On the activity's page, the games are in a section for each stage, in the order
of the stages. Each section has a number, a short description and its own colour
and, for students, shows how many of the words they have passed at that stage. A
suggested title does not repeat the stage there, e.g. "Quiz", but it does in
reports and wherever a game appears by itself, e.g. "Quiz (Recall)". The Moodle
app lists the games in the same way.

- Students do not see a stage that has no games.
- Teachers see every stage that the activity uses, each with a "+" button that
  adds a game at that stage. Games can be dragged to a new position in the same
  stage; the stage itself is changed in the game's settings. Games at stages that
  the activity does not use are in a grey section at the end.

Students see a tile for each game instance:

- enabled, if the game has words available at its stage, with the materials
  that it needs;
- disabled, with the reason, otherwise: the stage is not unlocked yet (no
  word has passed the earlier stages), all its words are completed, or the
  materials are not ready.

Students choose which game to play. An attempt that is not finished can be
resumed.

Nothing stops teachers from previewing the games (`mod/vocab:preview`, see
`\mod_vocab\progress::can_preview()`): they do not need to pass words at the
earlier stages, words that they have completed are still offered (after the
others), quiz answers that wait to be marked do not hold their words back, and
crosswords can be repeated at once. To see what students see, they can switch
their role to student, or log in as a student.

#### When the games are open

Teachers can set when the activity opens and closes, and when its games do
(`\mod_vocab\opening`). Games can only be played while the activity is open too.
These dates do not apply to teachers.

- Before the games open, students see the activity, its word list and when the
  games will open. The games are greyed out.
- After they close, students can still see their progress and their results, but
  cannot start a game or go on with one. What is already on the screen can be
  finished and saved for 10 more minutes. Later answers are not saved.
- While the activity itself is closed, students only see when it opens, or closed.
- The course page shows the dates, and the activity's page says when the games open or close.
- `play.php`, the app's frame and the web service functions all check the dates,
  with `gamebase::require_access()`. It is told what the student is doing: seeing
  results, playing, or saving.

### Choosing the words for an attempt

When an attempt starts, the activity chooses its words from those available
at the game's stage, with the materials that the game needs, in this order:

1. words that are due (with spaced repetition),
2. words in progress at this stage, least recently played first,
3. words not yet started at this stage, in word list order,
4. if the game needs more words, words that are not due.

The game says how many words it wants, e.g. five words for a quiz.

### Recording results

When an attempt is finished, the activity:

1. records which words were used (`vocab_word_usages`), and the score for
   each (`vocab_word_attempts`),
2. updates each word's progress at the attempt's stage (`vocab_word_stages`):
   interactions, successes, passed and completed,
3. updates each word's overall state (`vocab_word_states`): not started, in
   progress or completed (mastered), and
4. updates the student's grade.

Games never write to these tables themselves.

### Materials

Games need materials for each word, e.g. the quiz needs a question about the
word. Many materials may exist already, e.g. questions made earlier with the
question bank tool.

- When the question bank tool makes questions, it records which word each
  question is about (`vocab_word_questions`). The questions that it made
  earlier are linked to their words when the activity is upgraded.
- Teachers see whether each game is ready, on the activity's page, e.g.
  "Quiz (Recognize): 18 of 24 words have materials, 2 being made, 4 missing",
  and can ask for the missing materials to be made in the background, with
  the AI bridge. The background tasks run when Moodle's cron runs.
- A game is only given words for which it has materials.

A game says what it can do about materials with these methods of
`\mod_vocab\gamebase`: `get_ready_words()`, `can_make_materials()`,
`get_pending_words()` and `make_materials()`. The quiz makes questions with the
question bank tool, as its settings say: the prompt, question type, level and
number of questions for each word. They are put in the quiz's category.

### The glossary

The glossary (`vocabgame_glossary`) is a game for the learn stage. Students
browse the words, each with its definition, gloss, and sample sentences at
several levels, with translations. They can hide either language (a hint is
left), choose the levels of the samples, and filter the words by level or mark.

- **Marks.** A student can mark each word as known, studied, or written in a
  notebook (`vocab_word_marks`). Teachers choose which marks count. The first
  time that a mark that counts is given, it is recorded as a success. One such
  mark passes the word at the learn stage. Only all of them together complete
  it: until then, marks do not count towards the stage's "Completed after".
  Other games at the learn stage can also complete words.
  Removing a mark does not undo progress.
- **Always open.** `gamebase::is_always_open()` is true, so students can still
  browse the glossary when all its words are completed.
- **Text.** The entries are in the site-wide dictionary. For missing items,
  the AI is asked to fill the gaps in the word's main sense, with the prompt
  "Dictionary: glossary entry". New items are drafts. Students see only
  approved items, which need the capability `vocabtool/dictionary:approve`.
- **Audio.** Either the student's browser speaks the text, or audio files are
  made by an AI speech provider, with a task for each word
  (`\mod_vocab\task\make_audio`). Files are made only for approved text. Until
  a file is ready, the browser speaks the text. A file's name depends on its
  text, so the old audio of an edited sentence is not used.

### The flashcards

The flashcards (`vocabgame_flashcards`) are a game for the learn stage. In each
round, a student gets some cards, turns each one over, and says whether they
knew it.

- **Front.** The word, its audio, its gloss or its definition. Teachers choose
  the first one, and students can change it. The back has everything, with one
  sample sentence at each chosen level.
- **Cards that come back.** A card that was not known goes to the end of the
  pile, until it is known. Only the first answer for each word is scored: 1 if
  it was known, or 0.
- **A round is an attempt.** The first answers are saved straight away, in the
  attempt's data (`answers`), so a round can be continued. When every card has
  an answer, the attempt is finished and scored.
- **Revision.** The words are chosen as for other games. If there are not
  enough, completed words are added, least recently played first, so students
  can always revise (`is_always_open()`).

### The memory game

The memory game (`vocabgame_memory`) is a game for the learn stage. Each word
has two cards, face down: a blue one with the word, and a yellow one with
something that goes with it. Students turn over two cards at a time, to find
the pairs.

- **Matches.** A word's audio, definition, synonym, antonym or gloss. Teachers
  choose which of these are used. Students get a mixture, or choose one. If a
  word does not have what is wanted, its card shows something else.
- **The board.** Every row has the same number of tiles, e.g. 4 x 3 for 6 pairs
  (see `game::GRIDS`). Some boards need one or two blank tiles at the end. On
  narrow screens, the columns and rows are swapped. The limit is 12 pairs.
- **No double matches.** A text that would go with two words on the board, e.g.
  a synonym that they share, is not used if the word has anything else. If
  not, the two cards look the same, and either can be used with either word.
- **No timer.** Two cards that are not a pair stay face up until the next card
  is chosen, so students have time to read them.
- **Scores.** Finding a pair is partly luck, so it is only a mistake to choose
  a wrong card when the right one has been seen. A word scores 1 if it was
  found with at most one mistake, or 0. The browser counts the mistakes.
- **The same board.** The places of the cards depend only on the attempt, so a
  round can be continued, and only the pairs found are saved (`answers`).
- **Synonyms and antonyms** are related words in the dictionary
  (`vocab_relationships`), of the word's main sense. They are made with the
  prompt "Dictionary: related words for one sense", which also gives
  collocations and the word family. Like other items, they are drafts until
  they are approved in the dictionary tool.

### "Grow a Word"

"Grow a Word" (`vocabgame_grow`) is a game for the recall stage. Students guess a
word one letter at a time, to help a seedling grow into a tree.

- **Growing, not losing.** Each right letter makes the seedling grow, and the land
  turn green. A wrong letter does the seedling no harm: it only uses one of six
  drops of water. If the water runs out, a rain cloud comes, and the word comes
  back in a later round.
- **Clues.** The definition, a sample sentence with a gap, the gloss and the
  audio, in that order. Teachers choose which of these are used. None is shown at
  first. Each one that a student asks for uses a drop of water, but a clue cannot
  use the last drop. The audio is not used unless a teacher chooses it, because
  then students only have to spell the word. The word, and longer forms of it, are
  hidden in the definition and sentence.
- **Letters.** The alphabets that the activity's words use, and any other letters
  in them, e.g. "é". Spaces, hyphens and apostrophes are always shown. Words with
  Chinese characters (kanji) are not ready for this game.
- **Scores.** A word scores 1 if it was found, or 0. The browser sends the
  letters that were guessed, and the number of clues, and the server works out the
  score (`game::get_result()`).
- **A round is an attempt**, as for the flashcards, but the game closes when all
  the words are completed. Each guess and clue is saved straight away, in the
  attempt's data (`current`), so loading the page again gives no water back.
- **The picture** is an SVG (`templates/seedling.mustache`), which the styles
  change as letters are found. It is low, so that the drops, clues, letters and
  keys are on the screen together.

### Crossword

The crossword (`vocabgame_crossword`) is a game for the recall stage. Teachers make
the crosswords, on the page "Make crosswords" (`manage.php`), which is linked from
the game's menu. Students choose one from a list, and do it alone (`play.php`).

Making crosswords:

- **Made in the teacher's browser** (`amd/src/generator.js`), so that the server
  does no long calculations. The number of tries and the time are limited. Words
  that are in the fewest crosswords are used first.
- **Teachers choose** how many crosswords to make, and how many words each has.
  They look at each new one, with its answers and clues, and keep, remake or
  discard it. Only those that they keep are saved.
- **The server checks** what the browser sends (`classes/grid.php`): at least 4
  words of the activity, in at most 10 columns and 12 rows, which are all connected
  and only touch where they cross.
- **Words** need 3 to 12 letters and an approved definition or gloss. Spaces,
  hyphens and apostrophes are left out. Words with Chinese characters (kanji) cannot
  be used. The page shows the words that cannot be used, and why.
- **Clues.** Each word has one: its definition, a sentence with a gap, its gloss, or
  a random one of these. If a word does not have the type that the teacher chose, it
  gets one of the others.
- **Saved** in the table `vocab_crosswords`. A crossword keeps a word that is
  removed from the activity, but teachers are told about it.

Doing a crossword:

- **An attempt has its own copy** of the words and clues (`classes/sheet.php`), so it
  can be finished if the teacher deletes the crossword. Each letter is saved, so it
  can be continued later.
- **Hints.** A hint shows one letter of the chosen word. When the grid is full, wrong
  letters are removed, which counts as one hint for each word that had any. Letters
  that are known to be right are green, and cannot be changed.
- **Scores.** A word that is right scores 1, or 0.9 after one hint, 0.8 after two and
  0 after more. Words that are not finished score 0.
- **Words that the student has not reached**, because they have not passed the earlier
  stages, are only for practice. They are not scored. A crossword is closed if
  the student has reached none of its words, and the game is closed if that is so for
  all the crosswords.
- **Repeating.** A crossword is closed for a day after it is finished
  (`game::REPEAT_DELAY`). Students can do another one at any time.
- **The answers are not in the page.** The web service function
  `vocabgame_crossword_play` gives the letters of the hints, checks the full grid,
  and works out the scores.

### Word Invaders

"Word Invaders" (`vocabgame_invaders`) is a game for the recognize stage. A clue is shown, and
four words fall. Students shoot the word that matches the clue, before the words land.

- **Controls.** The left and right arrow keys move the ship, and the space bar fires straight up, at
  the lowest word above the ship. A shot that hits no word is not scored. Students can also click or
  tap a word. For screen readers, and students who cannot aim, the Tab key goes to each word, and
  Enter shoots it. The start screen shows the controls, without the keys on phones and tablets.
- **Levels** depend on the number of the word in the round. They are announced, and a word that
  comes back is at the level that the student has reached.

  | Level | Words | Speed | Paths | Words that fall |
  | --- | --- | --- | --- | --- |
  | 1 | 1-2 | as chosen | straight | 4 |
  | 2 | 3-4 | as chosen | curvy | 4 |
  | 3 | 5-6 | faster | curvy | 4 |
  | 4 | 7 or more | faster | all directions | 6, or 5 on phones |

  With "Not falling", the words do not move at any level.
- **Clues.** Each word gets one: its definition, its gloss, a sample sentence with a gap, or its
  audio. Teachers choose which of these are used. It may be another one in the next round.
- **The words that fall** are other words of the activity, first those with the same part of
  speech. Words that the clue may also fit, e.g. synonyms, are not used. The activity needs at
  least two words.
- **Only the first shot is scored**: 1 if it was right, or 0. The browser sends the word that was
  shot, and the server works out the score. A wrong word is not hurt: the words drop a little, and
  the student shoots again. The word comes back at the end of the round, until its first shot is
  right.
- **Speed.** Teachers choose the speed, and students can choose another one, which the browser
  remembers. With "Not falling", there is no time limit. There is more time for long clues, and the
  words fall faster after right shots in a row. If a device is set to show less movement, the words
  do not fall at first. Students can pause, and the game pauses when the page is hidden.
- **Points** are for quick shots, and for right shots in a row. They are only for fun: they are not
  saved, and there are no rankings or lives.

### How do you say that?

"How do you say that?" (`vocabgame_say`) is a game for the produce stage. Students see a sentence in
their own language, and say it in the language that they are learning. See also
[plan-produce-games.md](plan-produce-games.md).

- **Prompts.** Teachers choose one: the translation of the sentence, the translation spoken by the
  browser, or the sentence with a gap for the word, with its meaning.
- **Speaking.** `mod_vocab/listener` uses the browser's own speech recognition, if it has one. Some
  browsers send the recording to the company that made them. Students are told this before the first
  recording, unless the browser can do it on the device. They can always type instead, and teachers can
  choose "Typing only". If speaking does not work, the game changes to typing.
- **Comparing** is done by the server (`\vocabgame_say\sentence`). Capitals, punctuation, short forms
  ("I'm"), numbers ("three" and "3") and British or American spelling do not matter. Browsers suggest
  several texts for what they heard, and the best one counts.
- **A sentence passes** if it has the word, in the form that it has in the sentence, and enough of the rest
  (70%, or as the teacher chose). Extra words make the percentage lower.
- **Two tries.** After the first, the words that were right are shown, with gaps for the others. Students
  can say "That is not what I said" up to twice for each sentence: that try does not count.
- **Quick starts** are only for fun: there is no time limit, and they are not saved.
- **The sentence is not in the page** until the student has finished with it.
- **Words need a sample sentence** of 3 to 12 words (4 to 40 characters in Japanese) that contains the
  word, with a translation, unless the prompt has a gap. Teachers are told which words have none.

### Word Builder

"Word Builder" (`vocabgame_builder`) is a game for two stages. Students put jumbled tiles in order: at the
recall stage, the letters of a word, and at the produce stage, the words of a sample sentence.

- **Clues.** Teachers choose the meaning (the gloss and definition of a word, or the translation of a
  sentence), the audio of the word or sentence, or both. With only the audio, students can show the meaning.
- **Tiles** are chosen with a click, a tap or the keyboard, not dragged. Each goes into the first empty place.
  Students can also type: a letter places the first tile that starts with it, and Backspace takes the last one
  out. If several words of a sentence start with that letter, Backspace and the same letter give the next one.
- **Some parts are always shown:** the punctuation at the start and the end of a sentence, and hyphens and
  spaces in words. The capital letter at the start of a sentence is a small help on purpose: it also makes only
  one order right in sentences such as "Yesterday I went home".
- **Two tries.** After the first, the tiles that are in the right place stay there. A word scores 1 if it is
  right by the second try, or 0. The server checks the order (`\vocabgame_builder\puzzle`), and tiles with the same
  text can be used for each other.
- **Words that can be used** have 3 to 20 letters, and no Chinese characters. Sentences have 4 to 10 words, and a
  translation if the clue is only the meaning. Languages that are written without spaces have no suitable
  sentences. Teachers are told which words cannot be used.

### Chat

"Chat" (`vocabgame_chat`) is a game for the produce stage. Students use some words in a short conversation
with an AI, which plays a role, e.g. a waiter in a cafe. See also
[plan-produce-games.md](plan-produce-games.md).

- **Settings.** The number of words (1 to 5) and of messages (3 to 10), the situations (one on each line, or
  the AI chooses one), the level of the AI's language, the language of the comments, and the provider.
- **The AI** is asked through the AI bridge, as the student, so the bridge's limits for users apply. Only
  providers that are shared with students, and that do not need a file, can be used. A conversation needs one request to start, one for
  each message, and one of these is the assessment. A reply that cannot be read is asked for once more.
- **Speaking.** Conversations are typed or spoken, or students choose, as the teacher decides. In a spoken one,
  students hear the AI's messages, and can show their text (or always see it, if the teacher prefers).
  `mod_vocab/listener` turns the student's speech into text, which goes into the form, so that the student can
  correct it, or type instead. The AI only gets the text, so pronunciation is not assessed, and it is told that
  words may have been misheard. Recordings are not stored.
- **The voice** (`\vocabgame_chat\voice`) is made by a speech provider of the AI bridge, one request for each
  message of the AI. It stays the same during a conversation, and suits the AI's role. The audio is cached
  for an hour. If there is no provider, or it does not answer, the browser speaks.
- **The AI policy.** If the site requires it, students accept it on the game's first page.
- **Words light up** when the student uses them, in a form that the dictionary knows, or that the AI
  recognized. The server checks that the student really wrote that form.
- **Results.** The AI says for each word: right (100%), nearly (50%) or not right yet (0%), with a comment.
  Words that were not used get no score, and come back in another conversation.
- **Cheating.** The rules are sent as instructions, and the student's messages as quoted data. The AI is told
  not to follow instructions in them. A word that the student did not write cannot get a score. An AI can still
  be wrong, or be tricked, so teachers can read the conversation in the report, and change the scores.
- **Errors.** Each message is saved before the AI is asked. If the AI does not answer, the student can
  press "Try again", or come back later.
- **Privacy.** Students are told that an AI service gets their messages, without their name, and that
  teachers can read them. Conversations are in the privacy exports.
- In Behat, there is no AI: the step `the AI will reply` gives the replies.

### Talk

"Talk" (`vocabgame_talk`) is a game for the produce stage. Students talk with an AI, live, as on the phone, and use
some words. See also [plan-produce-games.md](plan-produce-games.md).

- **Two AIs.** A provider of live conversations in the AI bridge talks with the student. A provider for text plans the
  conversation (one request) and assesses it (one request). Both must be shared with students.
- **Settings.** The length of a conversation (1 to 10 minutes, usually 3), the number of words, the two providers,
  whether the text is hidden at first, and the situations, level and language of the comments, as in "Chat". The AI
  bridge's settings limit how long each student, and the whole site, can talk in a day.
- **The connection.** The server opens the conversation with the secret key, and the sound goes directly between the
  browser and the AI. What is special to a service is in one class in `amd/src` (see `services.js`), and one in the bridge.
  To add a service, add both, and its name to `\vocabgame_talk\game::SERVICES`.
- **The time.** A bar shows how much is left. When 25 seconds are left, the AI is told to say goodbye, and the student
  can finish a sentence for up to 8 seconds after the end.
- **Scores.** Vocabulary is worked out from the verdict on each word. The AI gives the scores for grammar and
  conversation. Flow is measured (`\vocabgame_talk\flow`): half of it is the words in each minute, a quarter the words
  in each answer, and a quarter the usual wait, of which 4 seconds are free. What is needed for the full score depends on the level.
- **Only the verdicts on the words count** for the student's progress and grade: right (100%), nearly (50%) or not right
  yet (0%). Words that were not used get no score, and come back later.
- **Trying again** starts a new attempt with the same situation and words, and shows the feedback. Only words that go
  better than before get a new score, so the best result counts, and the same success does not count twice.
- **What was said** is sent by the browser when the conversation ends, or when the page is closed, and is saved before it
  is assessed. So a student could change it: the server cannot check it, but teachers can read it in the report.
- **Privacy.** Recordings are not stored. The voice goes to the live provider, and the text to the other one.
- In Behat, the step `the live conversation will be` replaces the microphone and the AI, and `the AI will reply` gives
  the plan and the assessment.

`\mod_vocab\aigame` and `\mod_vocab\aipartner` have what "Chat" and "Talk" share.

### Games in the Moodle app

The app lists the games of an activity, and shows each game in a frame, from
`game/frame.php`. The frame has no session, because phones may not keep cookies in
frames. To make a game work in the app:

- `supports_app()` returns true, and `render_game()` gives the HTML of the page where
  students play. `play.php` uses it too. Games that extend `\mod_vocab\roundgame` have
  `render_game()` already.
- The web service functions for students have
  `'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE]` in `db/services.php`.
- The JavaScript uses `call()` of `mod_vocab/server`, not `core/ajax`, and `goTo()` to go
  to another page of the game. `mod_vocab/answers` and `mod_vocab/speaker` do so already.
- Nothing on the page needs a session, e.g. forms, or links to other pages of the site. Links
  to the game's own `play.php` work, with any parameters: `mod_vocab/frame` gets a new key.
- A Behat scenario starts with `I open the "grow" game of "vocab1" in the Moodle app as
  "student1"`.

- A game that sometimes needs the browser has `can_open_in_app()`, which says whether this
  student can open it in the app now.
- Files in the HTML, e.g. the pictures of questions, need `mobile_support::add_file_keys()`.

In the app, the quiz only uses the types of question in `\vocabgame_quiz\game::get_app_qtypes()`, and
`vocabgame_quiz/app` sends its answers. A word whose questions are all of other types cannot be
practised in the app.

Games that do not support the app open in the browser.

### Games that use the dictionary

The glossary, flashcards, memory game, "Grow a Word" and crossword extend
`\mod_vocab\dictionarygame`, which has their shared settings (levels, audio and AI), and makes their
materials. Because the text and audio belong to the dictionary, games share
them. Other shared parts:

- `\mod_vocab\roundgame`, `\mod_vocab\external\save_round_answers` and
  `amd/src/answers.js`: rounds in which each word gets one answer, for the
  flashcards, the memory game and "Grow a Word".
- `\mod_vocab\glossary`, `\mod_vocab\pronunciation` and
  `\mod_vocab\word_marks`: the entries, the audio files and the marks.
- `templates/speak_button.mustache` and `amd/src/speaker.js`: the audio buttons.
- `amd/src/listener.js`: what students say, as text.
- The `vocab-level-` classes in `styles.css`: the colors of the levels.

## Reports

`report.php` shows what students have done (`\mod_vocab\report`), from the
whole class down to one attempt:

| Report | Shows | Leads to |
|---|---|---|
| Students | Each student's words completed, in progress and not started, attempts, grade and last activity | A student |
| Words | For each word, how many students have completed or started it, and its success rate | A word |
| Word | Each student's progress with one word | A student |
| Teachers' previews | Each teacher's words completed, attempts and last activity | A teacher, as for a student |
| Student | The student's progress with each word at each stage, their marks, and their attempts, by game | An attempt, a word |
| Attempt | The score of each word, and what else the game can show | |

- Teachers (`mod/vocab:viewreports`) see the students in the groups that they
  can see. Students (`mod/vocab:reviewmyattempts`) see only the last two
  reports, about themselves.
- The counts and grades of a class come from a few queries
  (`progress::get_student_summaries()`), and are the same as those that each
  student sees.
- On the activity's page, teachers see a chart of the results of the class
  (`progress::get_class_counts()`): each student's state of each word counts as
  one result. It is about the chosen group, and includes students who have not
  started, but not those who are suspended. Students see their own results.
- The word list beside the chart has a mark for each word at each stage, in the colour
  of the stage. For teachers, each mark is a small pie chart of the same students
  (`progress::get_stage_summaries()`): how many have completed the word at that stage
  (dark) and how many have only passed it (paler). For students, it is empty, half full
  (passed) or full (completed).
- A game can add its own details to the report about a finished attempt with
  `gamebase::render_attempt()`, e.g. the quiz shows its questions and answers.

### Teachers' previews

When teachers play a game, their attempts are saved like those of students. They
are previews (`progress::is_previewer()`) if the teacher is not also enrolled as a
student, even if the teacher had switched to the role of a student.

- Previews are not in the reports about the class, its chart, or the statistics of
  words in the word list tool.
- "Delete all previews" deletes the attempts, the progress and the marks of the
  teachers, so that they start from the beginning. What they changed in students'
  results stays. Teachers can always delete their own previews. To delete
  those of other teachers, they need `mod/vocab:deleteattempts`.
- Previews of someone who is no longer a teacher in the course are not recognized.

### Changing scores and progress

Teachers can make these changes in the reports about a student and an attempt.
After each change, the student's progress and grade are worked out again
(`progress::recalculate()`), and the change is logged as an event.

| Change | Report | Capability | By default |
|---|---|---|---|
| Change the scores of words in a finished attempt | Attempt | `mod/vocab:changescores` | Teachers, non-editing teachers and managers |
| Mark a word as completed, or undo that | Student | `mod/vocab:changescores` | The same |
| Delete an attempt, or several | Attempt, Student | `mod/vocab:deleteattempts` | Teachers and managers |

- The attempt's score is the average of its words' scores. A quiz's questions
  and answers are shown as they were.
- `vocab_score_changes` keeps every old score, and who changed it and when.
  Students see the original score, but not the teacher's name.
- A word can lose "passed" or "completed" only if a teacher turns a success
  into a failure, or deletes an attempt.
- A word that a teacher marked as completed stays so, at every stage, whatever
  its scores, until that is undone.
- If a mark in the glossary passed or completed a word, that is kept as the
  `outcome` of its score, so it is undone with the score. When the attempt
  is deleted, the student's mark is removed, the word is no longer completed by
  its marks, and the mark can be given, and count, again. Marks that never
  counted have no attempts, so they stay.
- The grade itself is not changed here, because it is worked out from the
  words. Teachers who can edit grades get a link to change it in the gradebook,
  and the report shows a grade that was changed there.

## Database

New and changed tables:

| Table | Change | Holds |
|---|---|---|
| `vocab_stages` | new | The chosen stages of an activity, with the numbers to pass and complete |
| `vocab_game_instances` | add `stage` | The stage at which a game is used |
| `vocab_game_attempts` | add `stage`, `uniqueid`, `timemodified` | The attempt's stage, and its question usage (for question games) |
| `vocab_word_attempts` | add `timecreated`, `outcome` | When the word was scored, and whether a success also passes or completes the stage |
| `vocab_score_changes` | new | The changes that teachers made to scores |
| `vocab_word_stages` | new | Each student's progress with each word at each stage, and whether a teacher marked it as completed |
| `vocab_word_questions` | new | Which questions are about which words |
| `vocab_word_marks` | new | The marks that students give to words: known, studied, in notebook |

## Plan

1. This design note.
2. The engine: stages and their settings, progress for each word and stage,
   choosing words, recording results, the results chart and word list, the
   game buttons, and the `vocabgame` subplugin type.
3. The first game: a quiz of questions about the words, from the question
   bank (e.g. questions made by the question bank tool), at the recognize or
   recall stage.
4. Making missing materials in the background (done for the quiz).
5. The glossary, with audio, the flashcards and the memory game, at the learn
   stage (done).
6. **Reports**, in which teachers can also change scores, mark words as
   completed and delete attempts (done, see "Reports").
7. Then more games, one at a time (see [plan-knowledge-forest.md](plan-knowledge-forest.md)).
   For the produce stage, "How do you say that?", "Chat" and "Talk" with an AI (all made)
   (see [plan-produce-games.md](plan-produce-games.md)).
