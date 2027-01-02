# Plan: games for the produce stage

Status: 2027-01-03. "How do you say that?" (step 2) and "Chat" (step 3) can be played. How they work
now is in [games.md](games.md). The speech test page (step 1) is made, but its results are still to
come: they may change the part of the sentence that must match. The chat can also be spoken, and
Word Builder (step 4) can be played, with jumbled sentences at this stage.

## Goal

At the produce stage, students use each word to communicate. Only the quiz can be used there
now. This plan adds two games:

1. **"How do you say that?"** Students say a whole sentence in the language that they are learning,
   straight after they see or hear it in their own language.
2. **"Chat"**. Students use the words in a short conversation with an AI.

Word Builder, in [plan-knowledge-forest.md](plan-knowledge-forest.md), is also for this stage, with
jumbled sentences.

## 1. How do you say that? (`game/say`)

### How it is played

1. The prompt is a sample sentence of a word, in one of these forms, which the teacher chooses:
   - its translation, as text;
   - its translation, spoken by the browser;
   - the sentence itself, with gaps.
2. The student presses the microphone and says the sentence. A bar encourages a quick start. It is only for
   fun: there is no time limit.
3. The browser turns the speech into text. The words that were heard turn green. The others
   are gaps after the first try, and are shown at the end, when the browser reads the sentence aloud.
4. Students have two tries.

### Scoring

- A word passes if the **target word** was heard, in the form that the sentence has, and most of the
  sentence matches. The part that must match is a setting. It starts at 70%, and is to be checked
  with the results of step 1.
- Capitals, punctuation, and short forms ("I'm", "I am") do not matter.
- There is often more than one right translation, and browsers mishear words. So a sentence that does
  not match is "not quite what we expected", and never "wrong". Students can say that they were
  misheard, and try again without losing a try, a limited number of times.
- The browser sends the text, and the server compares it with the sentence. Students could send a
  false text, as with the other games that are played in the browser.

### Turning speech into text

- This is *speech recognition* (`SpeechRecognition`). It is free, and needs no AI provider. SpeakUp uses
  it already (`qtype_speakup/speechrecognition`).
- **Privacy.** Some browsers send the audio to their maker's service, e.g. Chrome to Google. Newer
  versions of some browsers can work on the device instead (`processLocally`). Where this is
  possible, it is used. Otherwise, students are told before the first recording, and can answer in
  another way.
- **Support**, according to MDN in January 2027: Chrome and Edge; Safari 14.1 or later; Firefox 160 or
  later, but not on Android. It is not clear whether it works in the Moodle app, so this is tested first.
- **Without speech recognition**, or without a microphone, e.g. in a quiet classroom, students type the
  sentence, or put its words in order, as in Word Builder.

### Materials

Words need a sample sentence of 3 to 12 words, at the chosen levels, with a translation. The
dictionary has these already, and can have missing ones made by AI, for a teacher to approve.

## 2. Chat (`game/chat`)

### How it is played

1. The teacher chooses a situation, e.g. "at a cafe", or lets the AI choose one that suits the words.
2. The AI plays a character, and writes at the student's level. Its replies are short.
3. The student sees 1 to 5 target words, and tries to use them in about 6 turns. Each word lights up
   when it is used. This is checked without AI, and the AI adds forms that the dictionary does not have.
4. At the end, the AI says for each word whether it was used correctly, and gives one or two tips.

Students type, which works everywhere, or speak, with what was made for "How do you say that?". The AI
then has a natural voice. A live voice AI, which can be interrupted, would need another kind of
connection than the AI bridge has.

### Scoring

The AI returns a verdict for each target word, in a fixed format that the server checks. The verdict gives
the score. A word that was not
used has no score, so it comes back later. Teachers can change scores, as in the other games.

### Safety, privacy and cost

- It uses the AI bridge (`tool_aibridge`), with its providers, limits for each hour, and logs.
- The AI is told to keep to the situation, and to answer politely if a student goes off the topic.
  What the student writes is always sent as the student's part, never as instructions.
- Teachers can read the chats, and students are told so. The number of turns, and the length of each
  one, are limited.
- The student's name is not sent. The chats are included in Moodle's privacy exports and deletions.
- If the AI does not answer, the student keeps the chat, and can go on later.

## Steps

1. **Speech test page**, `tests/fixtures/speech.html`: where does speech recognition work, and how well? (Made;
   to be tried in browsers, on phones and in the Moodle app.)
2. "How do you say that?", with typing for those who cannot speak.
3. Chat, with typing.
4. Speaking in the chat, and Word Builder (both made). Its tiles could also become another way to answer in "How do
   you say that?".

## Results of the speech test

| Device | Browser or app | Speech to text | On the device | Notes |
|---|---|---|---|---|
| | | | | |
