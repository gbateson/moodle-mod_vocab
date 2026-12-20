# Plan: populating the dictionary

Status: 2026-11-27. The open questions are answered. Step 1 (data model) is done, in version 2026112700, and step 2 (AI prompts) in version 2026112701.

## Goal

Fill in the information that mod_vocab can store about each word, so that
games (e.g. flashcards at the Learn stage) and the question bank tool can use
it. Most of it is generated with AI, through the AI bridge (tool_aibridge),
at the CEFR level that students need.

## What the tables hold now

The dictionary belongs to the whole site: activities only link to words
(`vocab_word_instances`).

| Information | Tables | Fields |
|---|---|---|
| Words and headwords | `vocab_words` → `vocab_lemmas` → `vocab_langs` | A form ("ran") points to its lemma, i.e. its dictionary form ("run"), which has a language code. |
| Attributes | `vocab_attributes`, `vocab_attribute_names`, `vocab_attribute_values` | Any name/value pair for a word, e.g. part of speech = noun. |
| Frequency | `vocab_frequencies`, `vocab_corpuses` | A frequency and a rank in a named corpus or word list (name, description, URL). |
| Definitions | `vocab_definitions` | Text (255 characters), with a language and a level. |
| Multimedia | `vocab_multimedia` | A media type (image, audio, video) and HTML, with a language and a level. |
| Pronunciation | `vocab_pronunciations` | A phonetic spelling (e.g. IPA) and an audio file, with a language. |
| Related words | `vocab_relationships`, `vocab_relationship_names` | Word → named relation (e.g. synonym, antonym) → word. |
| Example sentences | `vocab_samples`, `vocab_sample_words` | A sentence with a language and a level, linked to each word in it. |
| Levels | `vocab_levels`, `vocab_levelnames` | Level codes and their names in each language. |

On the 4.5 development site, only words, lemmas and one language have data.
The levels table is empty, so not even A1 to C2 exist yet.

## Terms

- **Lemma**: a word's dictionary form, the headword that you look up: "run"
  for "runs", "ran" and "running"; "good" for "better". It is not the root:
  "happy", "happiness" and "unhappy" share a root, but are three lemmas.
- **Sense**: one meaning of a word, like the numbered meanings in a
  dictionary entry. For example, "bank" (noun) is a place that keeps money, or
  the land beside a river; "bank" (verb) is to keep money in a bank. A
  definition, example sentence, picture or level belongs to one sense.

## What is missing

1. **Senses.** Definitions, samples and attributes are attached to a word
   form, with no part of speech or sense, so "bank" (money) and "bank"
   (river) cannot be told apart, and "runs" would need its own definitions.
   Proposal: attach them to a sense, i.e. lemma + part of speech + sense number.
2. **Source.** Nothing records where an item came from. Each definition,
   sample, pronunciation and media item should record its source, e.g.
   "AI: provider and prompt", "teacher", or "imported from (file)".
   `vocab_corpuses` could become a general table of sources.
3. **Review status.** AI content needs a status, e.g. draft, approved or
   rejected, so that games can choose what to use.
4. **Levels.** Add the CEFR levels A1 to C2, with their names in English and
   Japanese.
5. **Smaller points:**
   - 255 characters is enough for a definition, but perhaps not for notes.
   - Pronunciations have no accent; language codes such as `en_us` and
     `en_gb` might be enough.
   - The import tool (`tool/import`) still lists tables that do not exist,
     e.g. `vocab_word_samples` (the table is `vocab_sample_words`) and
     `vocab_ai_*`.
   - The "Edit dictionary data" tool (`tool/dictionary`) is only a stub.

## Decisions made

| Topic | Decision |
|---|---|
| Where definitions and senses come from | AI, through the AI bridge, at a chosen CEFR level. |
| Web dictionaries with CC BY-SA content (e.g. Wiktionary) | Not used for now. CC BY-SA (Creative Commons Attribution-ShareAlike) would require crediting the source wherever the content is shown, and sharing edited versions under the same licence. |
| Commercial dictionaries (e.g. Oxford, Cambridge, Merriam-Webster) | Not used: they need API keys, and their terms usually forbid keeping their content. |
| AI content | Marked as AI-generated (see *Source* above). |

## What AI could generate

- The senses of a lemma: part of speech and a short meaning for each.
- For each sense:
  - a definition at a chosen CEFR level, using simpler words than the word itself;
  - a short gloss in the students' language, e.g. Japanese;
  - example sentences at the level;
  - an estimated CEFR level, marked as an estimate;
  - related words, e.g. synonyms, antonyms, collocations and the word family.
- Pronunciation: IPA from a text model, and audio from a text-to-speech
  provider (the AI bridge already makes audio for questions).
- Pictures, with an image provider (the AI bridge already makes images for
  questions).

Output would be JSON, so that it can be checked and saved field by field.

## Proposed steps

1. **Data model:** senses, a source and a review status for each item, the
   CEFR levels, and fixes to the import tool's table names. Upgrade steps for
   existing data.
2. **AI prompts:** AI bridge templates, like the question bank tool's, for
   senses, definitions, glosses, samples and related words, with the CEFR
   level and the students' language as variables.
3. **Background tasks:** a "Fill in the dictionary" action for a word list,
   run as ad hoc tasks, like the question bank tool, showing progress. Items
   are saved with their source and status.
4. **Review and editing:** build out `tool/dictionary`, so that teachers can
   see a word's entry, approve, edit or reject AI items, and add their own.
5. **Using the data:** a Learn stage game (e.g. flashcards) that uses the
   materials mechanism (`gamebase::get_ready_words()`, `make_materials()`),
   as the quiz uses questions; definitions and samples in the question bank
   tool's prompts; and, perhaps, approved entries in backups.
6. **Optional, later:** import free frequency and level lists (e.g. NGSL or
   the CEFR-J Wordlist, licences to be checked) with the import tool.

## Any language

Vocabulary will be learned in **any** language, not only English, so nothing in
the data model or the prompts may assume English:

- Every word, definition, sample and pronunciation has a language.
- Codes are language-neutral: parts of speech use the Universal Dependencies
  tags (`NOUN`, `VERB`, ...), shown to users through language strings.
- Levels can come from any framework (CEFR, JLPT, HSK, Lexile, ...). CEFR is
  the first, and it applies to any language.
- Pronunciation records its notation: IPA, kana, pinyin, romaji, ...
- Prompts are written in English, with the vocabulary items in their own
  language, e.g. *"Create 2 CEFR-level A2 sample sentences in Japanese for the
  phrase 'すみません' in the sense of 'だれかいますか？'"*.
- The word language and the students' language are variables. Prompts are
  tuned first for English words with Japanese glosses.

## Answers to the open questions (2026-11-27)

1. **Senses:** definitions, samples, media and sense attributes belong to a
   sense, i.e. lemma + part of speech + sense number, in a table of its own.
   Frequencies, pronunciations and word-form attributes (e.g. past tense) stay
   with the word form. A word in a word list can name a sense.
2. **Review:** AI items are saved as drafts and games use them at once,
   marked as AI-generated. Rejected items are never used, and approved items
   are preferred. A site setting can limit games to approved items.
3. **Languages:** general from the start (see *Any language*). English words
   with Japanese glosses are tested first.
4. **When to fill in:** when a teacher asks, with "Fill in the dictionary" on
   a word list. Words that already have senses are skipped, so each word is
   filled in once for the whole site. Later, an activity setting could fill in
   new words automatically.
5. **Which information first:** senses, definitions, glosses, example
   sentences and the estimated level; then IPA and related words; then audio
   and pictures.

## Step 1: data model (done)

### New tables

**`vocab_senses`**: one meaning of a lemma.

| Field | Notes |
|---|---|
| `lemmaid` | The lemma. |
| `pos` | Part of speech, as a Universal Dependencies tag (`NOUN`, `VERB`, `ADJ`, `ADV`, `INTJ`, ...), or `PHRASE` for a multi-word expression. Empty if not known. |
| `sensenum` | 1, 2, 3, ... within the lemma and part of speech. |
| `meaning` | A short label to tell senses apart, e.g. "money" or "river" for "bank", or "だれかいますか？" for "すみません". |
| `langid` | The language of `meaning`; usually the lemma's own language. |
| `levelid` | The estimated level of this sense, e.g. CEFR A2. |
| `sourceid`, `status`, `timecreated`, `timemodified` | See below. |

Unique index: `lemmaid, pos, sensenum`.

**`vocab_sources`**: where items came from.

| Field | Notes |
|---|---|
| `sourcetype` | `ai`, `teacher`, `import` or `other`. |
| `name` | E.g. "OpenAI gpt-4o: Dictionary senses", or the name of an imported file. |
| `description`, `url` | Optional. |
| `providerid`, `templateid` | For AI: the AI bridge provider and prompt template. |
| `timecreated` | |

`vocab_corpuses` stays as it is, for frequency lists.

### Fields that every content item gets

These go on senses, definitions, samples, multimedia, pronunciations,
attributes and relationships:

- `sourceid`: a `vocab_sources` record, or 0 if not known.
- `status`: 0 = draft, 1 = approved, 2 = rejected. Items that teachers write
  are approved; AI items are drafts.
- `timecreated`, `timemodified`.

User IDs are not stored for now, as that would need the privacy API for
site-wide data. This can be added when the review tool is built.

### Changes to existing tables

| Table | Change |
|---|---|
| `vocab_langs` | `langcode` from 5 to 20 characters, for codes such as `es_mx_kids` or `zh_hant`. |
| `vocab_levels` | New `framework` (e.g. `CEFR`, `JLPT`) and `sortorder`. Unique index on `framework, levelcode`. |
| `vocab_definitions` | `wordid` becomes `senseid`. New `deftype`: 0 = definition (explains the meaning, usually in the word's own language, at a level), 1 = gloss (a short translation in another language). |
| `vocab_multimedia` | `wordid` becomes `senseid`. |
| `vocab_samples` | New `senseid`: the sense that the sample shows. New `originalid`: for a translation, the sample that it translates. |
| `vocab_sample_words` | No change: it lists the word forms used in each sample. For languages without spaces (e.g. Japanese), the AI returns the form used, so no word splitting is needed. |
| `vocab_pronunciations` | New `senseid` (0 = all senses), for words such as "read" or 今日 (きょう / こんにち). New `notation`: `ipa`, `kana`, `pinyin`, `romaji`, ... The language can show the variety, e.g. `en_us` or `en_gb`. |
| `vocab_attributes` | New `senseid`: 0 for a word-form attribute (e.g. tense), or a sense (e.g. gender, countable). |
| `vocab_relationships` | New `senseid` and `relsenseid` (0 = any sense). |
| `vocab_word_instances` | New `senseid` (0 = not chosen): the sense that a word in a word list means. |

### Upgrade

- Existing definitions and media are moved to a sense of their word's lemma
  (part of speech empty, sense 1), with status "approved" and an unknown
  source. A word with no lemma gets a lemma with the same spelling.
- The CEFR levels A1 to C2 are added, with names in English and Japanese
  (the names that the question bank tool already uses). New sites get them
  on install.
- The import tool's list of tables is corrected: `vocab_sample_words`, not
  `vocab_word_samples`; no `vocab_ai_*` tables; and the new tables added.

### Not in step 1

- The word list tool still adds every word as English (`$langcode = 'en'` in
  `tool/wordlist/classes/form.php`). Activity settings for the word language
  and the students' language are added in step 3, where the prompts need them
  (done).
- Backups do not yet include a word instance's sense. Restored words have no
  sense chosen. This is done with the backups in step 5.

## Step 2: AI prompts (done)

The prompts are templates in the AI bridge's library, shipped in
`db/aibridge_templates.php`, so teachers can see, copy and adapt them like the
question bank tool's prompts. They are in English, and the vocabulary items
are in their own language. Every reply is JSON.

### Prompts

| Prompt | Asks for | Reply |
|---|---|---|
| `dictionary-entry` | The most common senses of a word, each with a definition, a gloss and sample sentences. | `{"lemma", "senses": [{"pos", "meaning", "level", "definition", "gloss", "samples": [...]}]}` |
| `dictionary-definition` | A definition and a gloss, for one sense. | `{"definition", "gloss"}` |
| `dictionary-samples` | Sample sentences, with translations, for one sense. | `[{"sentence", "form", "translation"}]` |
| `dictionary-related` | Synonyms, antonyms, collocations and the word family, for one sense. | `[{"relation", "item", "pos", "meaning"}]` |

The other three prompts extend `dictionary-entry`, so they share its role,
rules and parameters. Each prompt has its own JSON format, and shared
fragments hold the rules for JSON output, parts of speech, definitions and
samples.

For example, the samples prompt renders as: *"Create 2 CEFR level A2 sample
sentences in Japanese for the interjection "すみません" in the sense of
"だれかいますか？". Translate each sample sentence into English."*

### Parameters

| Parameter | Default | Notes |
|---|---|---|
| `vocabulary-item` | | The word or phrase. |
| `word-language` | English | The language of the word, as a name, e.g. "Japanese". |
| `gloss-language` | Japanese | The students' language, for glosses and translations. |
| `level-framework`, `level` | CEFR, B1 | The level of the definitions and samples. |
| `number-of-senses`, `number-of-samples` | 3, 2 | |
| `part-of-speech`, `sense-meaning` | | For the prompts about one sense, e.g. "noun" and "money". |
| `number-of-related` | 3 | The most items for each relation. |

### Details

- **The sample's "form"** is the word exactly as it is used in the sentence,
  e.g. "ran" for "run", or 食べた for 食べる. It is used to fill in
  `vocab_sample_words` without splitting the sentence into words, which
  matters for languages that are written without spaces.
- **The sense's "meaning"** is a short label in the word's own language, like
  "だれかいますか？" for すみません. Glosses give the meaning in the students'
  language.
- **Menus:** `aibridge::get_prompt_menu()` lists the dictionary prompts (and
  teachers' prompts that extend them) only when asked for them, so they do not
  appear in the question bank tool or the quiz game.
- **Checking replies:** `dictionary_ai::parse_entry()`, `parse_definition()`,
  `parse_samples()` and `parse_related()` read a reply into plain arrays.
  Markdown and chatter around the JSON are removed. Unknown parts of speech
  and levels are left empty, text is cut to 255 characters, a "form" that is
  not in its sentence is left empty, and empty or repeated senses are left
  out. Each fix is reported as a warning; a reply with nothing usable is an
  error.

### Tested with an AI provider (2026-11-27)

The prompts were sent to OpenAI gpt-4o through the AI bridge, for English
(bank, run, happiness, decision), Japanese (すみません, 食べる) and German
(Bank). Every reply was valid JSON, and passed the checks with no errors or
warnings. Each reply took 1 to 5 seconds. Two changes were made to the wording:

- **Made-up senses:** the AI padded entries to the number of senses, e.g. 食べる
  got "to taste", and "happiness" was split in two. The task now says that many
  items have only one common sense, and asks for a second sense only if a
  dictionary would list it separately. Afterwards, 食べる and "happiness" got
  one sense each, "bank" still got two and "run" three.
- **Copying the example:** for すみません, the AI copied the example's senses.
  The example is now marked as showing only the structure. When the word is
  the example word itself, the first sense may still be copied; as the example
  is a correct entry, this was accepted.

Japanese samples gave the form used, e.g. 食べます and 食べました for 食べる,
so samples can be linked to words without splitting sentences into words.

### Not in step 2

- The prompts are tuned for English and Japanese; other languages may need
  more tuning once real word lists use them.
- Pronunciation (IPA, or kana for Japanese) is left for later, as decided.

## Step 3: filling in the dictionary (done)

### Languages of an activity

Two new activity settings, in the "General" section, stored in `vocab`:

| Field | Setting | Default |
|---|---|---|
| `wordlang` | Language of the words: the language that students learn. | English |
| `glosslang` | Students' language: for glosses and translations. | The site's language |

The menus list every language (Moodle's list of ISO 639 languages), not only
the language packs that are installed. The word list tool adds new words in
the activity's word language, instead of always in English. In prompts, a
language code becomes its plain English name, e.g. `ja` → "Japanese", `es` →
"Spanish" (not "Spanish; Castilian"), `el` → "Modern Greek".

### The "Edit dictionary" tool (`tool/dictionary`)

The tool's page, which was a stub, gets a form, "Fill in the dictionary":

- **Words:** the activity's words, each showing how many senses it already
  has. Words with no senses are ticked.
- **AI provider and prompt:** the text providers, and the dictionary's entry
  prompts, i.e. `dictionary-entry` and teachers' prompts that extend it. The
  prompts for one sense (definition, samples, related words) are left out, as
  they are for the review tool in step 4.
- **Students' language, level, number of senses and number of samples**, with
  the activity's settings as defaults. The level menu is the levels in
  `vocab_levels`, i.e. CEFR A1 to C2 for now.
- **Skip words that already have senses** (ticked), so that each word is
  only sent to the AI once for the whole site.

Below the form, a table shows the tasks for this activity: word, status,
what was saved (senses, definitions, glosses, samples), and any error.

### Background task

Each word is one ad hoc task, as in the question bank tool, with a record in
a new log table, `vocabtool_dictionary_log` (user, activity, word, provider,
prompt, languages, level, counts, status, tries, error, prompt text, reply,
times). The task:

1. renders the prompt and sends it through the AI bridge, as the teacher;
2. tries again later, up to 3 times, if the bridge says that the error is
   temporary, e.g. a rate limit;
3. reads the reply with `dictionary_ai::parse_entry()`;
4. saves it with `dictionary::save_entry()`, and records the counts, or the
   error.

### Saving an entry

`dictionary::save_entry()` saves everything as a **draft**, with an **AI
source** (one `vocab_sources` record for each provider and prompt):

- **Lemma:** if the word is still its own lemma, e.g. "ran", and the AI gives
  another, e.g. "run", the word is moved to that lemma.
- **Senses:** a sense with the same part of speech and meaning as an existing
  one is reused; otherwise a new sense is added, with the next sense number.
- **Definition** (word's language, at the level) and **gloss** (students'
  language) for each sense.
- **Samples** in the word's language, at the level, each with its
  translation as a second sample that points to it (`originalid`). The form
  used in each sample is added as a word form of the lemma, if it is new, and
  linked in `vocab_sample_words`.

### Privacy

The log table holds user IDs, so the tool's privacy provider describes,
exports and deletes it, as the question bank tool does.

### Status (2026-11-27)

Built and tested with PHPUnit, with the AI's replies faked: saving an entry
(lemma, senses, definitions, glosses, samples, translations and word forms),
skipping words that have senses, a reply that cannot be used, a prompt of the
wrong kind, trying again when the AI cannot be reached, and privacy. Versions:
mod_vocab 2026112703, vocabtool_dictionary 2026112700.

Run on the development site with gpt-4o (2026-11-27): 10 words filled in,
all tasks completed. A web cron run first stopped at PHP's 30-second time
limit; the dev containers now allow 300 seconds (`~/sh/win.lib.sh`).

## Step 4: review and editing (in progress)

Decided (2026-11-28):

1. **Who may change the dictionary:** two capabilities in the tool.
   `vocabtool/dictionary:edit` (editing teachers, managers) adds items and
   changes draft and rejected items. `vocabtool/dictionary:approve`
   (managers) approves items and changes approved ones, because the
   dictionary is shared by the whole site.
2. **Layout:** the "Edit dictionary" page lists the activity's words; each
   word's entry opens in place, fetched with Ajax. The same template is
   rendered by PHP, so without JavaScript the word's link opens the page with
   its entry shown (`?wordid=`).
3. **Which words:** only the activity's words. A search of the whole
   dictionary is for later.

### Step 4a: seeing entries, approving and rejecting (done)

- The page starts with "Dictionary entries": each word, with its number of
  senses and draft items, and a link that shows or hides its entry; "Show
  all" fetches every missing entry in one request.
- An entry shows the lemma, if it is another word, and each sense: part of
  speech, meaning, level, then its definitions, glosses (with their
  language), and samples (with the word form used, and their translations).
- Every item shows its status (draft, approved, rejected), an "AI" badge for
  AI items (with the source's name as its tooltip), and buttons for the
  changes the user may make: Approve, Reject, Restore as draft. Rejected
  items are struck through, not hidden, so that they can be restored.
- Web services: `vocabtool_dictionary_get_entries` and
  `vocabtool_dictionary_set_status`. A change of status and the new entry
  are fetched in one request. An item can only be changed through an
  activity whose word list has a word of the item's lemma.
- `dictionary::get_entries()` and `dictionary::count_drafts()` in mod_vocab,
  for use by games later too. Part-of-speech, status and source names are
  strings in mod_vocab (English and Japanese).
- Tests: PHPUnit (entries, permissions, other activities, web services,
  page), and Behat (with and without JavaScript; a teacher rejects and
  restores; a manager approves, after which a teacher cannot change the item).
  Versions: vocabtool_dictionary 2026112800.

### Step 4b: editing and adding (done)

- Each item has an Edit link, if the user may change it, and the entry has
  "Add a sense"; each sense has "Add a definition", "Add a gloss" and "Add a
  sample sentence"; each sample has "Add a translation". The links open a
  popup form (`vocabtool_dictionary\itemform`, a `core_form\dynamic_form`),
  or, without JavaScript, the same form on `edit.php`. When the form is saved,
  the entries of the shown words with the same lemma are fetched again.
- The form has the fields of the kind of item: part of speech, meaning and
  level (sense); text and level (definition, sample); language and text
  (gloss, translation); and the word form used (sample). Its status menu has
  only the statuses that the user may give the item.
- What a teacher writes, or changes, gets the shared "teacher" source
  (`dictionary::get_teacher_source_id()`). A change of status alone keeps
  the item's source, so an approved AI item still shows "AI".
- A sense added to a word with no entry makes the word its own lemma. A sense
  cannot have the same part of speech and meaning as another sense of its
  lemma. A sense moved to another part of speech gets the next number for it,
  and the senses of its old part of speech are numbered again.
- `dictionary::get_item()`, `save_item()` and `sense_exists()` in mod_vocab,
  for imports later too.
- Tests: PHPUnit (adding each kind, a new lemma, duplicate senses, editing,
  renumbering, sources, permissions, links), and Behat (popup: add a
  definition, edit a gloss, duplicate sense; no JavaScript: add a sense).
  Versions: vocabtool_dictionary 2026112801.

### Step 4c: "Ask AI" for one sense (next)

- "Ask AI" for one sense, with the definition, samples and related-words
  prompts, as a background task.
- When the students' language is the same as the word language, the AI's
  "glosses" are synonyms and its "translations" are paraphrases. The entry
  prompt could ask for simpler paraphrases in that case, or leave them out.

## Open questions

None at the moment.
