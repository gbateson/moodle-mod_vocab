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
 * A live conversation with OpenAI's GPT-Live, through WebRTC (see vocabgame_talk/services).
 *
 * @module     vocabgame_talk/openai
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** How long to look for the addresses of this browser, in milliseconds. Then it goes on with those that were found. */
const GATHERING_TIMEOUT = 3000;

export default class OpenAI {
    /**
     * Constructor.
     *
     * @param {Object} callbacks see vocabgame_talk/services.
     */
    constructor(callbacks) {
        this.callbacks = callbacks;
        this.peer = new RTCPeerConnection();
    }

    /**
     * Connect the microphone to the AI.
     *
     * @param {MediaStream} microphone
     * @param {Function} getAnswer gets the offer, and returns a promise of the answer.
     */
    async open(microphone, getAnswer) {
        const peer = this.peer;
        peer.addEventListener('track', ({track}) => this.callbacks.onSound(new MediaStream([track])));
        peer.addEventListener('connectionstatechange', () => {
            if (peer.connectionState === 'failed') { // E.g. because the network blocks it.
                this.callbacks.onEnded(new Error('The connection failed'));
            }
        });
        microphone.getAudioTracks().forEach((track) => peer.addTrack(track, microphone));
        this.events = peer.createDataChannel('oai-events');
        this.events.addEventListener('message', ({data}) => this.receive(JSON.parse(data)));
        this.events.addEventListener('close', () => this.callbacks.onEnded());
        await peer.setLocalDescription(await peer.createOffer());
        if (peer.iceGatheringState !== 'complete') {
            await new Promise((resolve) => {
                setTimeout(resolve, GATHERING_TIMEOUT);
                peer.addEventListener('icegatheringstatechange', () => {
                    if (peer.iceGatheringState === 'complete') {
                        resolve();
                    }
                });
            });
        }
        const sdp = await getAnswer(peer.localDescription.sdp);
        await peer.setRemoteDescription({type: 'answer', sdp});
    }

    /**
     * Receive an event.
     *
     * @param {Object} event
     */
    receive(event) {
        switch (event.type) {
            case 'session.started':
                this.callbacks.onStarted();
                break;
            case 'session.input_transcript.delta':
                this.callbacks.onText('student', event.delta);
                break;
            case 'session.output_transcript.delta':
                this.callbacks.onText('ai', event.delta);
                break;
            case 'session.closed':
                this.callbacks.onEnded();
                break;
        }
    }

    /**
     * Ask the AI to end the conversation. It sends its last events first.
     */
    close() {
        if (this.events && this.events.readyState === 'open') {
            this.events.send(JSON.stringify({type: 'session.close'}));
        } else {
            this.callbacks.onEnded();
        }
    }

    /**
     * Cut the connection.
     */
    disconnect() {
        this.peer.close();
    }
}
