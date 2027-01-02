# Plan: games for the produce stage

Status: 2027-01-03. "How do you say that?" (step 2) and "Chat" (step 3) can be played. How they work
now is in [games.md](games.md). The speech test page (step 1) is made, but its results are still to
come: they may change the part of the sentence that must match. The chat can also be spoken, and
Word Builder (step 4) can be played, with jumbled sentences at this stage.

## Goal

At the produce stage, students use each word to communicate. Only the quiz can be used there
now. This plan adds three games:

1. **"How do you say that?"** Students say a whole sentence in the language that they are learning,
   straight after they see or hear it in their own language.
2. **"Chat"**. Students use the words in a short conversation with an AI.
3. **"Talk"**. Students talk with an AI, live, as on the phone.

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
then has a natural voice. A live voice AI, which can be interrupted, needs another kind of connection (see
"Talk" below).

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

## 3. Talk (`game/talk`): made

A live conversation, in which the AI answers at once and can be interrupted. This is not made yet, and the
points marked "?" are to be decided or checked.

### The connection

- The chat sends one request for each message, through the AI bridge. Talk needs a connection between the
  student's browser and the AI provider that stays open, and carries sound both ways (WebRTC).
- The Moodle server only opens the conversation: it checks that the student may play, sends the
  instructions (role, level, target words) with the secret API key, and passes the provider's answer to the
  browser. The key never reaches the browser, and no extra server software is needed.
- This is a new kind of provider in the AI bridge (`tool_aibridge`), "Live conversation", with the preset "GPT-Live".

| Provider | Connection | Price in January 2027, according to its website |
|---|---|---|
| OpenAI GPT-Live (`gpt-live-1.2`) | WebRTC, opened by the server | $0.05 for each active minute, $0.02 on standby |
| OpenAI Realtime (`gpt-realtime-2.1`, `-mini`) | WebRTC | By tokens: about $0.10 a minute or more, by our estimate. The mini model costs about a third |
| Gemini Live (`gemini-live-1`) | WebRTC or WebSocket, with a temporary token | $0.005 a minute heard, $0.018 a minute spoken. Has a free tier, but Google may use its data |

The first version uses GPT-Live. Gemini, ElevenLabs, or a server of our own can follow, so what is special to a
service is in one class on the server (open and close a conversation) and one in the browser (connect, and report the
sound, the text and the end). The rest of the game does not know which service it uses.

### How it is played

1. As in the chat: a situation, a role for the AI, and 1 to 5 target words, which light up when they are said.
2. The student presses "Start", and talks. Text of what was said can be shown, or hidden until the end.
3. A horizontal bar shows the time left. It gets shorter, and turns orange and then red near the end.
4. The conversation ends after a time that the teacher chooses (usually 3 minutes), or when the student ends it. When
   25 seconds are left, the AI is told to say goodbye, and the student can finish the last sentence.
5. The text is then assessed through the AI bridge with an ordinary request, as in the chat.
6. The student sees the scores and the feedback, and can try again.

### Scores

| Score | What it says | How |
|---|---|---|
| Vocabulary | Was each target word used, with the right meaning and form? | AI, from the text |
| Grammar | Mistakes for the amount said, compared with the level that the teacher chose | AI, from the text |
| Conversation | Do the answers fit what the AI said? Does the student add something, ask back, or ask for help when lost? | AI, from the text |
| Flow | How much the student said, in how long sentences, and how long they waited before they spoke | Measured by the browser |

- **Only the target words decide whether a word is learned**, as in the other games. The other scores are for feedback,
  so a grammar mistake does not stop a student who used "river" well.
- "Flow" is measured, so it is the same for everyone. It should be kind to thinking: waiting a few seconds costs nothing.
- "Um", repeated words and sentences that the student corrects are not mistakes. Neither is what the microphone misheard,
  so the AI should only mark what is clear.
- **Pronunciation is not scored at first.** The AI that assesses gets text, not sound. That a word was understood is a
  simple sign of its pronunciation. The browser could record the student and send the sound to a speech
  assessment, as SpeakUp does, but that means more cost and more private data.

### Feedback, and trying again

- One thing that went well. Then up to three of the student's own sentences, each with a better one. Then the
  target words that were not used, each with a question from this conversation where it would have fitted.
- "Try again" has the same situation and words, with the feedback at hand, and then shows both scores, e.g.
  "Grammar 60 → 75". The best result counts.
- It uses the student's minutes for the day, so the button says how much time is left, or when the student can try again.

### To decide or check

- **Cost.** A conversation lasts 3 minutes, unless the teacher chooses another time. Each student has 10 minutes a day,
  which administrators can change, and they can set a limit for the whole site. This is in the AI bridge. The browser ends the conversation, and the server must be able to end it too, in case the
  browser does not. Otherwise it can last 2 hours. This works for GPT-Live (tested in January 2027), with
  the request `/v1/live/sessions/{id}/hangup`, or else through a short second connection. Cron can do it.
- **Trust.** The text of the conversation comes from the browser, so a student could change it (?). The browser can
  only end the conversation: it cannot change the AI's instructions (`allowed_client_events`).
- **Privacy.** The student's voice goes to the provider. This needs the bridge's policy. OpenAI does not use it for
  training, but keeps logs for up to 30 days, in the US or Europe. Its rules about age are to be checked (?). The
  terms of Gemini do not allow apps that people under 18 are likely to use. Our students are all 18 or over.
- **Our own server** keeps everything private: speech to text, a small language model and text to speech
  (e.g. Pipecat, with Whisper, Qwen and Kokoro), which answer in about a second. It needs a computer with a GPU of
  about 24 GB, and how many students can talk at once is to be tested (?).
- **Where it works.** Browsers on computers and phones, and the Moodle app, where the microphone is still to
  be tested (?). School networks may block WebRTC (?).
- **Without a microphone**, students play the chat instead.

### First results (January 2027)

With recorded speech as the microphone, GPT-Live connected in about 2 seconds, spoke first, and answered 1.5 to 1.8
seconds after the student, with its most patient setting. It said "Mm-hm" while it listened. It did not
correct "I go to the river yesterday" openly, as it was told.

In the first conversation with a person, the AI led them to all three target words in less than a minute, without saying
the words. It also showed what the game needs:

- **A gentle end.** The time limit cut the student off in the middle of a sentence. The server now tells the AI to finish
  a little before the end, and the student can complete the sentence. In a test, the AI said "It sounds like a lovely day. Bye!"
- **Words are lit up when they are heard, but meaning decides.** "I say doctor, I mean vet" lit up "doctor". The assessment
  at the end must say whether the word was used correctly, and ignore "um" and false starts.

### Steps

1. A test page that opens one live conversation, to hear how fast and natural it is, and where it works:
   `tests/fixtures/talk.html`, for administrators (made, for GPT-Live; to be tried by people, on phones and in the
   Moodle app).
2. Live providers, and limits of minutes, in the AI bridge (made). The test page uses them, and has the time bar.
3. The game: the conversation, the scores and feedback, and trying again (made). When it has been tried on phones and in the
   Moodle app, the test page can be deleted.

## Steps

1. **Speech test page**, `tests/fixtures/speech.html`: where does speech recognition work, and how well? (Made;
   to be tried in browsers, on phones and in the Moodle app.)
2. "How do you say that?", with typing for those who cannot speak.
3. Chat, with typing.
4. Speaking in the chat, and Word Builder (both made). Its tiles could also become another way to answer in "How do
   you say that?".
5. Talk (see its own steps above). This is made.

## Results of the speech test

| Device | Browser or app | Speech to text | On the device | Notes |
|---|---|---|---|---|
| | | | | |
