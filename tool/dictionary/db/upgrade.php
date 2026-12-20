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
 * db/upgrade.php: Upgrade code for mod_vocab
 *
 * @package    vocabtool_dictionary
 * @copyright  2023 Gordon BATESON
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Gordon BATESON https://github.com/gbateson
 * @since      Moodle 3.11
 */

/**
 * Upgrade the "dictionary" tool of the Vocabulary activity from an older version: e.g. its capabilities.
 *
 * @param int $oldversion the version that is currently installed
 * @return bool true if the upgrade succeeded
 */
function xmldb_vocabtool_dictionary_upgrade($oldversion) {
    global $CFG, $DB;
    $result = true;

    $newversion = 2023080104;
    if ($oldversion < $newversion) {
        update_capabilities('vocabtool/dictionary');
        upgrade_plugin_savepoint($result, $newversion, 'vocabtool', 'dictionary');
    }

    $newversion = 2026112700;
    if ($oldversion < $newversion) {
        // The log of the tasks that fill in the dictionary with AI.
        $dbman = $DB->get_manager();
        if (!$dbman->table_exists('vocabtool_dictionary_log')) {
            $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', 'vocabtool_dictionary_log');
        }
        upgrade_plugin_savepoint($result, $newversion, 'vocabtool', 'dictionary');
    }

    $newversion = 2026121900;
    if ($oldversion < $newversion) {
        // Glossary entries have sample sentences at several levels.
        $dbman = $DB->get_manager();
        $table = new xmldb_table('vocabtool_dictionary_log');
        $field = new xmldb_field('samplelevels', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null, 'samplecount');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint($result, $newversion, 'vocabtool', 'dictionary');
    }

    return $result;
}
