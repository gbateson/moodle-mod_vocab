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
 * The services for live conversations with an AI. The rest of the game does not know which one it uses.
 *
 * Each service is a class. Its constructor takes an object with these callbacks:
 * - onStarted(): the AI is connected;
 * - onText(who, text): more of what the "student" or the "ai" says;
 * - onSound(stream): the AI's voice, as a MediaStream;
 * - onEnded(error): the conversation is over, because of an error or not.
 *
 * It has these methods:
 * - open(microphone, getAnswer): connect. The server opens the conversation: getAnswer(offer) returns its answer;
 * - close(): ask the AI to end the conversation, which then calls onEnded();
 * - disconnect(): cut the connection.
 *
 * The name of a service is that of its class in the AI bridge (see \tool_aibridge\live\service::get_name()), and must be
 * in \vocabgame_talk\game::SERVICES too.
 *
 * @module     vocabgame_talk/services
 * @copyright  2027 Gordon Bateson
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import OpenAI from 'vocabgame_talk/openai';

const services = {openai: OpenAI};

/**
 * Get the class of a service.
 *
 * @param {String} name
 * @returns {Function|undefined}
 */
export const getService = (name) => services[name];

/**
 * Add a service, or replace one, e.g. in a test.
 *
 * @param {String} name
 * @param {Function} service
 */
export const register = (name, service) => {
    services[name] = service;
};
