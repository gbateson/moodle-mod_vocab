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
 * renderer.php The renderer for the vocab acitivity module.
 *
 * @package mod_vocab
 * @copyright 2023 Gordon BATESON
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author Gordon BATESON https://github.com/gbateson
 * @since Moodle 3.11
 */

/**
 * mod_vocab_renderer
 *
 * @package mod_vocab
 * @copyright 2023 Gordon Bateson
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author Gordon Bateson gordonbateson@gmail.com
 * @since Moodle 3.11
 */
class mod_vocab_renderer extends plugin_renderer_base {
    /**
     * @var \mod_vocab\activity object to represent current vocab activity
     */
    public $vocab = null;

    /** @var \mod_vocab\progress|null students' progress with the words of the activity */
    protected $progress = null;

    /**
     * Attach a vocab activity to this renderer
     *
     * @param \mod_vocab\activity $vocab object to represent a vocab activity.
     * @return null, but will update the "vocab" property of this renderer.
     */
    public function attach_activity($vocab) {
        $this->vocab = $vocab;
    }

    /**
     * Output the page header, with the activity's name as the page heading, and, for teachers,
     * an icon that links to the activity's settings.
     *
     * @return string HTML
     */
    public function header() {
        $header = parent::header();

        $heading = $this->vocab->name;
        if ($this->vocab->can_manage() && $this->vocab->id) {
            $heading .= $this->modedit_icon();
        }

        // Locate the position of the end of the <body...> tag.
        // Could add '<html', '>', '<head', '>', '</head>'.
        $pos = 0;
        $tags = ['<body', '>'];
        while (count($tags) && is_numeric($pos)) {
            $pos = strpos($header, array_shift($tags), $pos);
        }

        // Locate the first <h2...> or <h1...> tag.
        if (is_numeric($pos)) {
            if ($start = strpos($header, '<h2', $pos)) {
                // E.g. base, embedded, popup, secure.
                $start = strpos($header, '>', $start) + 1;
                $end = strpos($header, '</h2>', $start);
            } else if ($start = strpos($header, '<h1>', $pos)) {
                // E.g. includes maintenance, secure.
                $start = strpos($header, '>', $start) + 1;
                $end = strpos($header, '</h1', $start);
            } else {
                // E.g. the "login" page which has neither <h1> nor <h2>.
                $start = $end = 0;
            }
            if ($start === false || $end === false || $start >= $end) {
                $header .= html_writer::tag('h2', $heading);
            } else {
                $header = substr_replace($header, $heading, $start, $end - $start);
            }
        }
        return $header;
    }

    /**
     * Get an icon that links to the activity's settings page.
     *
     * @return string HTML
     */
    public function modedit_icon() {
        $params = [
            'update' => $this->vocab->cm->id,
            'sesskey' => sesskey(),
            'return' => 1,
        ];
        $url = new moodle_url('/course/modedit.php', $params);
        $img = $this->pix_icon('t/edit', get_string('edit'));
        // Add container to restrict width, height and font-size to 16px.
        $img = \html_writer::tag('span', $img, ['class' => 'icon-size-3']);
        return ' ' . html_writer::link($url, $img);
    }

    /**
     * Get the content of the activity's main page: information, the student's results,
     * the word list, the games, and, for teachers, the state of the study materials.
     *
     * @return string HTML
     */
    public function view_page() {
        $output = '';
        $output .= $this->view_information();
        $output .= $this->view_results_and_wordlist();
        $output .= $this->view_report_link();
        $output .= $this->view_games();
        $output .= $this->view_materials();
        return $output;
    }

    /**
     * For teachers, show whether each game has the materials it needs for the
     * words, with a button to make the missing materials in the background.
     *
     * @return string HTML
     */
    public function view_materials() {
        if ($this->vocab->is_demo() || !$this->vocab->can_manage()) {
            return '';
        }
        $progress = $this->get_progress();
        $rows = '';
        foreach ($progress->get_game_instances() as $instance) {
            $game = \mod_vocab\gamebase::create($progress->get_vocab(), $this->vocab->cm, $instance);
            if (!$game) {
                continue;
            }
            $summary = $game->get_materials_summary();
            $text = $this->vocab->get_string('materialsready', (object) $summary);
            if ($summary['pending']) {
                $text .= ', ' . $this->vocab->get_string('materialspending', $summary['pending']);
            }
            if ($summary['missing']) {
                $text .= ', ' . $this->vocab->get_string('materialsmissing', count($summary['missing']));
            }
            $button = '';
            if ($summary['missing'] && $game->can_make_materials()) {
                $url = new moodle_url('/mod/vocab/materials.php', [
                    'id' => $this->vocab->cm->id,
                    'instanceid' => $instance->id,
                    'sesskey' => sesskey(),
                ]);
                $button = $this->single_button(
                    $url,
                    $this->vocab->get_string('makematerials'),
                    'post',
                    ['class' => 'd-inline-block ms-2 ml-2']
                );
            }
            foreach ($game->get_problems() as $problem) {
                $button .= html_writer::div(
                    $this->pix_icon('i/warning', '', 'moodle', ['class' => 'text-warning']) . $problem,
                    'small mt-1 vocab-game-problem'
                );
            }
            $rows .= html_writer::tag(
                'li',
                html_writer::tag('b', s($game->get_label())) . ': ' . $text . $button,
                ['class' => 'mb-1 vocab-materials-game']
            );
        }
        if ($rows === '') {
            return '';
        }
        $title = $this->vocab->get_string('materials') . $this->help_icon('materials', 'mod_vocab');
        $output = html_writer::tag('h4', $title) . html_writer::tag('ul', $rows, ['class' => 'list-unstyled mb-0']);
        return html_writer::tag('div', $output, ['class' => 'clearfix bg-light border rounded mt-2 p-2 vocab-materials']);
    }

    /**
     * Get the content of the activity's page for guests, who are asked to log in.
     *
     * @return string HTML
     */
    public function view_page_guest() {
        $output = '';
        $message = html_writer::tag('p', get_string('guestsnotallowed', 'vocab')) . "\n" .
                   html_writer::tag('p', get_string('liketologin')) . "\n";
        $output .= $this->confirm($message, get_login_url(), get_local_referer(false));
        return $output;
    }

    /**
     * Get the content of the activity's page for users who are not enrolled in the course.
     *
     * @return string HTML
     */
    public function view_page_notenrolled() {
        $output = '';
        $message = html_writer::tag('p', get_string('youneedtoenrol', 'vocab')) . "\n" .
                   html_writer::tag('p', $this->continue_button($this->vocab->course_url())) . "\n";
        $output .= $this->box($message, 'generalbox', 'notice');
        return $output;
    }

    /**
     * Get the activity's description, if it has one.
     *
     * @return string HTML, or '' if there is no description
     */
    public function view_intro() {
        if (html_is_blank($this->vocab->intro)) {
            return '';
        } else {
            $intro = format_module_intro('vocab', $this->vocab, $this->vocab->cm->id);
            return $this->box($intro, 'generalbox', 'intro');
        }
    }

    /**
     * Say when the games open, or when they close or closed. Teachers can always play them.
     *
     * @return string HTML, or '' if the games have no such dates.
     */
    public function view_information() {
        if ($this->vocab->is_demo() || !$message = \mod_vocab\opening::get_notice($this->vocab)) {
            return '';
        }
        if ($this->vocab->can_manage() && \mod_vocab\opening::get_reason($this->vocab, \mod_vocab\opening::PLAY)) {
            $message .= ' ' . $this->vocab->get_string('gamesopenforteachers');
        }
        return $this->notification($message, \core\output\notification::NOTIFY_INFO);
    }

    /**
     * Get the content of the activity's page for students while it is closed.
     *
     * @return string HTML
     */
    public function view_page_closed() {
        $message = \mod_vocab\opening::get_message($this->vocab, \mod_vocab\opening::VIEW);
        return $this->notification($message, \core\output\notification::NOTIFY_INFO)
            . $this->continue_button($this->vocab->course_url());
    }

    /**
     * Get the student's results chart and the word list, side by side.
     *
     * @return string HTML
     */
    public function view_results_and_wordlist() {
        $output = '';
        $words = $this->vocab->get_wordlist_words();
        $output .= $this->view_results($words);
        $output .= $this->view_wordlist($words);
        $params = ['class' => 'clearfix vocab-results-and-wordlist'];
        return html_writer::tag('div', $output, $params);
    }

    /**
     * Get a pie chart of a user's results: how many words are completed, in progress and not started.
     * Teachers see the results of the class instead: each student's state of each word is one result.
     *
     * @param array $words the words in the word list
     * @param stdClass|null $user the user, or null for the current user
     * @return string HTML
     */
    public function view_results($words, $user = null) {
        global $USER;

        $output = '';
        $class = null;
        if ($user === null && $students = $this->get_class_sql()) {
            $class = $this->get_progress()->get_class_counts(...$students);
            $title = ($class->students == 1)
                ? $this->vocab->get_string('resultsforstudent')
                : $this->vocab->get_string('resultsforclass', $class->students);
        } else {
            $title = $this->vocab->get_string('resultstitle', fullname($user ?? $USER));
        }
        $output .= html_writer::tag('h4', $title);

        if ($class) {
            $output .= groups_print_activity_menu($this->vocab->cm, $this->vocab->view_url(), true);
            [$total, $completed, $inprogress, $notstarted] = [
                $class->total, $class->completed, $class->inprogress, $class->notstarted,
            ];
            if ($class->students) {
                $output .= html_writer::tag('p', $this->vocab->get_string('resultsstarted', $class->started), ['class' => 'mb-2']);
            }
        } else {
            [$total, $completed, $inprogress, $notstarted] = $this->get_wordcounts($words);
        }
        $resultdesc = $class ? 'resultdescpercent' : 'resultdesc';
        if ($class && $words && !$class->students) {
            $output .= $this->notification($this->vocab->get_string('reportnostudents'), 'info');
        } else if ($total == 0) {
            if ($this->vocab->can_manage()) {
                $msg = $this->vocab->get_string('nowordsfound');
                $output .= $this->notification($msg, 'warning');
            } else {
                $msg = $this->vocab->get_string('nowordsforyou');
                $output .= $this->notification($msg, 'info');
            }
        } else {
            $completedpercent = round(100 * $completed / $total, 1);
            $inprogresspercent = round(100 * $inprogress / $total, 1);
            $notstartedpercent = round(100 * $notstarted / $total, 1);

            // Use view-box to make svg responsive. This prevents overflow on narrow screens
            // view-box: https://www.digitalocean.com/community/tutorials/svg-svg-viewbox .
            $width = '360';
            $height = '200';
            $params = [
                'xmlns' => 'http://www.w3.org/2000/svg',
                'role' => 'img', // For accessibility.
                'viewBox' => "0 0 $width $height",
                'class' => 'results-pie-chart',
            ];
            $output .= html_writer::start_tag('svg', $params);

            $output .= html_writer::tag('title', $title);

            $delimiter = get_string('labelsep', 'langconfig');
            $a = (object)[
                'completed' => $this->vocab->get_string($resultdesc, (object)[
                    'label' => $this->vocab->get_string('completed'),
                    'delimiter' => $delimiter,
                    'number' => $completed,
                    'total' => $total,
                    'percent' => $completedpercent,
                ]),
                'inprogress' => $this->vocab->get_string($resultdesc, (object)[
                    'label' => $this->vocab->get_string('inprogress'),
                    'delimiter' => $delimiter,
                    'number' => $inprogress,
                    'total' => $total,
                    'percent' => $inprogresspercent,
                ]),
                'notstarted' => $this->vocab->get_string($resultdesc, (object)[
                    'label' => $this->vocab->get_string('notstarted'),
                    'delimiter' => $delimiter,
                    'number' => $notstarted,
                    'total' => $total,
                    'percent' => $notstartedpercent,
                ]),
            ];
            $desc = $this->vocab->get_string('resultsdesc', $a);
            $output .= html_writer::tag('description', $desc);

            $values = [$completed, $inprogress, $notstarted];
            $colors = ['url(#fillcompleted)', 'url(#fillinprogress)', 'url(#fillnotstarted)'];

            // Define the fill patterns.
            $output .= $this->svg_fill_patterns();

            // Define the pie graph.
            $params = ['stroke' => '#333', 'stroke-width' => '2'];
            $output .= $this->pie_graph(98, 1, 1, $values, $colors, $params);

            // Define the pie graph key.
            $output .= $this->pie_graph_key(
                220,
                10,
                30,
                20,
                30,
                $colors,
                $delimiter,
                array_values((array)$a), // The delimiter and texts.
                ['font-size' => 14, 'fill' => '#333'], // The textparams.
                ['stroke' => '#333', 'stroke-width' => '1'] // The rectparams.
            );
            $output .= html_writer::end_tag('svg');
        }

        $params = ['class' => 'bg-light border rounded mt-1 mr-2 p-2 float-md-left vocab-results'];
        return html_writer::tag('div', $output, $params);
    }

    /**
     * Count a user's words that are completed, in progress and not started.
     * In demonstration mode, the counts are random.
     *
     * @param array $words the words in the word list
     * @return int[] [total, completed, inprogress, notstarted]
     */
    public function get_wordcounts($words) {
        $total = count($words);
        if ($this->vocab->is_demo()) {
            // Note, casting to integer is required for PHP >= 8.2.
            $completed = rand(0, (int)(0.9 * $total));
            $inprogress = rand(0, (int)(0.9 * ($total - $completed)));
        } else {
            [$total, $completed, $inprogress] = $this->get_progress()->get_counts($this->get_userid());
        }
        $notstarted = ($total - $completed - $inprogress);
        return [$total, $completed, $inprogress, $notstarted];
    }

    /**
     * Get the SVG fill patterns for the parts of the results chart.
     *
     * @return string SVG <defs> element
     */
    public function svg_fill_patterns() {
        $output = '';
        $output .= html_writer::start_tag('defs');
        $output .= $this->svg_fill_pattern('fillcompleted', 10, 10, '#3366ff', 'M1,5 H8 M5,1 V8', 'white', 1);
        $output .= $this->svg_fill_pattern('fillinprogress', 10, 10, '#ff9933', 'M2,2 L7,7', 'white', 1);
        $output .= $this->svg_fill_pattern('fillnotstarted', 10, 10, '#cccccc', 'M4,5 H7', 'white', 1);
        $output .= html_writer::end_tag('defs');
        return $output;
    }

    /**
     * Get an SVG fill pattern: a coloured square with a line drawn on it.
     *
     * @param string $id the pattern's id, used in "url(#id)"
     * @param int $width the width of the pattern, in pixels
     * @param int $height the height of the pattern, in pixels
     * @param string $fillcolor the background color, e.g. "#3366ff", or '' for none
     * @param string $d the SVG path of the line, e.g. "M2,2 L7,7"
     * @param string $strokecolor the color of the line, or '' for no line
     * @param int $strokewidth the width of the line, in pixels
     * @return string SVG <pattern> element, or '' if there is nothing to draw
     */
    public function svg_fill_pattern($id, $width, $height, $fillcolor, $d, $strokecolor, $strokewidth) {
        $output = '';
        if ($fillcolor) {
            $output .= html_writer::tag('rect', '', [
                'width' => $width,
                'height' => $height,
                'fill' => $fillcolor,
            ]);
        }
        if ($strokecolor) {
            $output .= html_writer::tag('path', '', [
                'd' => $d,
                'stroke' => $strokecolor,
                'stroke-width' => $strokewidth,
            ]);
        }
        if ($output) {
            $output = html_writer::tag('pattern', $output, [
                'id' => $id,
                'width' => $width,
                'height' => $height,
                'patternUnits' => 'userSpaceOnUse',
            ]);
        }
        return $output;
    }

    /**
     * Build HTML to display the pie-chart as an SVG image.
     *
     * @param integer $radius radius of the pie-chart (in pixels)
     * @param integer $offsetx the "x" offset (in pixels) to the left hand edge of the pie chart
     * @param integer $offsety the "y" offset (in pixels) to the top edge of the pie chart
     * @param array $values numbers to be displayed as a pie-chart
     * @param array $colors strings colors expressed as RGB colors
     * @param array $params settings to be used in the <path> tag e.g. "stroke", "stroke-width"
     * @return string HTML code for the pie-chart as an SVG image
     */
    public function pie_graph($radius, $offsetx, $offsety, $values, $colors, $params) {
        $output = '';

        // Pie chart is drawn as a series of SVG arcs
        // each created using the following specifications:
        // M: coordinates of the starting point of the path (always the center of the pie)
        // L: coordinate of the end point of a straight line (a point on the edge of the pie)
        // A: the radii length, flags and end point of an arc
        // Z: return to start point (M) .

        // Cache the number of radians in a fullcircle.
        // We can use "deg2rad(360)" or "2 * pi() radians".
        $fullcircleradians = deg2rad(360);

        // Define the center of the circle.
        $center = ($offsetx + $radius) . ',' . ($offsety + $radius);

        // Calculate the total value.
        $total = array_sum($values);

        // Set the coordinates of the starting point of the 1st arc to be
        // the top of the circle, i.e. where the number 12 is on a clock.
        $x = ($offsetx + $radius);
        $y = $offsety;

        $subtotal = 0;
        foreach ($values as $i => $value) {
            if ($value = intval($value)) {
                // Define the end point point of the line
                // (start point is the center of the circle).
                $l = "$x,$y";

                // Calculate the angle (in radians) of this arc
                // as a proportion of the full circle.
                $subtotal += $value;
                $radians = ($fullcircleradians * ($subtotal / $total));

                // Calculate coordinates ($x, $y) of the end of the arc.
                // Remember that in an SVG image, 0,0 is the top left corner,
                // "x" goes from left to right, and "y" goes from top to bottom.
                // That's why we need a "+" for "x", and a "-" for "y".
                $x = round($offsetx + ($radius * (1 + sin($radians))), 1);
                $y = round($offsety + ($radius * (1 - cos($radians))), 1);

                // Define the arc parameters.
                if ($value == $total) {
                    // If there's only one value, then
                    // draw a (nearly) complete circle.
                    $a = "$radius,$radius 0 1 1 " . ($x - 1) . ",$y";
                } else {
                    // The "rotation" always 0, and "sweep" is always 1.
                    // The "largearc" is set to 1 if arc covers more than half the pie.
                    $largearc = ($value < ($total / 2) ? 0 : 1);
                    $a = "$radius,$radius 0 $largearc 1 $x,$y";
                }

                // Build the path d(efinition) and add it to the tag parameters.
                $d = "M$center L$l A$a L$center Z";
                $p = ['d' => $d, 'fill' => $colors[$i]];

                $output .= html_writer::tag('path', '', array_merge($p, $params));
            }
        }

        return $output;
    }

    /**
     * Generate SVG code for the pie-graph's key.
     *
     * @param integer $xoffset
     * @param integer $xspace
     * @param integer $yoffset
     * @param integer $yspace
     * @param integer $size
     * @param array $colors strings colors expressed as RGB colors
     * @param string $delimiter
     * @param array $texts
     * @param array $textparams
     * @param array $rectparams
     * @return string SVG code to represent the pie graph key
     */
    public function pie_graph_key(
        $xoffset,
        $xspace,
        $yoffset,
        $yspace,
        $size,
        $colors,
        $delimiter,
        $texts,
        $textparams,
        $rectparams
    ) {

        $p = [
            'x' => $xoffset,
            'y' => 0,
            'width' => $size,
            'height' => $size,
        ];
        $rectparams = array_merge($p, $rectparams);

        $p = [
            'x' => $xoffset + $size + $xspace,
            'y' => 0,
        ];
        $textparams = array_merge($p, $textparams);

        $output = '';

        // Split each text into two lines, splitting at the delimiter.
        if ($delimiter) {
            foreach ($texts as $t => $text) {
                $lines = array_map('trim', explode($delimiter, $text, 2));
                foreach ($lines as $l => $line) {
                    $p = [
                        'x' => $textparams['x'],
                        'dy' => ($l * 1.2) . 'em',
                    ];
                    $lines[$l] = html_writer::tag('tspan', $line, $p);
                }
                $texts[$t] = implode('', $lines);
            }
        }

        foreach ($texts as $i => $text) {
            $y = $yoffset + ($i * ($size + $yspace));

            $rectparams['y'] = $y;
            $rectparams['fill'] = $colors[$i];
            $output .= html_writer::tag('rect', '', $rectparams);

            $textparams['y'] = ($y + ($size * 0.4));
            $output .= html_writer::tag('text', $text, $textparams);
        }
        return $output;
    }

    /**
     * Get a query for the students whose results are shown together, to teachers.
     *
     * @return array|null [SQL, parameters], or null if users see only their own results.
     */
    protected function get_class_sql(): ?array {
        if ($this->vocab->is_demo() || !$this->vocab->can_viewreports()) {
            return null;
        }
        return $this->vocab->get_students_sql() ?? ['SELECT id FROM {user} WHERE 1 = 0', []];
    }

    /**
     * display a list of words, with the student's progress with each word or, for teachers, the progress of the class.
     *
     * @param array $words array of words to be displayed.
     * @return string an HTML string.
     */
    public function view_wordlist($words) {
        $output = '';

        // For each word, a mark for each stage: empty (not started), half (passed) or full (completed).
        // For teachers, each mark is a small pie chart of the students.
        $marks = [];
        $key = '';
        if (!$this->vocab->is_demo()) {
            $progress = $this->get_progress();
            $stages = array_keys($progress->get_stages());
            if ($class = $this->get_class_sql()) {
                $students = $progress->count_students(...$class);
                $summaries = $students ? $progress->get_stage_summaries(...$class) : [];
                foreach ($students ? $progress->get_words() : [] as $id => $word) {
                    $marks[$word->wordid] = $this->stage_class_marks($stages, $summaries[$id] ?? [], $students);
                }
            } else {
                $records = $progress->get_progress($this->get_userid());
                foreach ($progress->get_words() as $id => $word) {
                    $marks[$word->wordid] = $this->stage_marks($stages, $records[$id] ?? []);
                }
            }
            if ($marks && $stages) {
                $key = $this->stage_marks_key($stages, (bool) $class);
            }
        }

        $wordlist = [];
        foreach ($words as $wordid => $word) {
            $text = s($word) . ($marks[$wordid] ?? '');
            $wordlist[] = html_writer::tag('li', $text, ['class' => 'my-0 py-0 d-flex vocab-wordlist-word']);
        }

        $title = $this->vocab->get_string('wordlistcontainingnwords', count($wordlist));
        $output .= html_writer::tag('h4', $title);

        $output .= $key;

        if ($wordlist = implode('', $wordlist)) {
            $params = ['class' => 'bg-white border rounded py-1 px-2 my-0 list-unstyled vocab-wordlist-words'];
            $output .= html_writer::tag('ul', $wordlist, $params);
        }

        $params = ['class' => 'bg-light border rounded mt-1 mr-2 p-2 float-md-left vocab-wordlist'];
        return html_writer::tag('div', $output, $params);
    }

    /**
     * Get the progress object for this activity.
     *
     * @return \mod_vocab\progress
     */
    protected function get_progress(): \mod_vocab\progress {
        global $DB;
        if ($this->progress === null) {
            $this->progress = new \mod_vocab\progress($DB->get_record('vocab', ['id' => $this->vocab->id], '*', MUST_EXIST));
        }
        return $this->progress;
    }

    /**
     * Get the id of the user whose results are shown.
     *
     * @return int
     */
    protected function get_userid(): int {
        global $USER;
        return (int) $USER->id;
    }

    /**
     * Format the marks that show a word's progress at each stage.
     *
     * @param string[] $stages the activity's stages.
     * @param \stdClass[] $records stage => record from vocab_word_stages.
     * @return string HTML
     */
    protected function stage_marks(array $stages, array $records): string {
        $marks = '';
        foreach ($stages as $stage) {
            $marks .= $this->stage_mark($stage, $records[$stage] ?? null);
        }
        return $this->wrap_stage_marks($marks);
    }

    /**
     * Format the marks that show the progress of a class with one word, at each stage.
     *
     * @param string[] $stages the activity's stages.
     * @param \stdClass[] $summaries stage => summary from progress::get_stage_summaries().
     * @param int $students how many students there are.
     * @return string HTML
     */
    protected function stage_class_marks(array $stages, array $summaries, int $students): string {
        $marks = '';
        foreach ($stages as $stage) {
            $marks .= $this->stage_class_mark($stage, $summaries[$stage] ?? null, $students);
        }
        return $this->wrap_stage_marks($marks);
    }

    /**
     * Put the marks of a word at the end of its line.
     *
     * @param string $marks HTML
     * @return string HTML
     */
    protected function wrap_stage_marks(string $marks): string {
        return $marks ? html_writer::span($marks, 'ml-auto ms-auto text-nowrap pl-2 ps-2 vocab-stage-marks') : '';
    }

    /**
     * Format the key to the marks in the word list: the color and name of each stage, and what the marks mean.
     *
     * @param string[] $stages the activity's stages.
     * @param bool $class are the marks about a class?
     * @return string HTML
     */
    protected function stage_marks_key(array $stages, bool $class): string {
        $items = '';
        foreach ($stages as $stage) {
            $mark = html_writer::span('', "vocab-stage-mark vocab-mark-$stage stagecompleted", ['aria-hidden' => 'true']);
            $name = \mod_vocab\progress::get_stage_name($stage);
            $items .= html_writer::tag('li', $mark . ' ' . $name, ['class' => 'text-nowrap mr-3 me-3']);
        }
        $output = html_writer::tag('ul', $items, ['class' => 'list-unstyled d-flex flex-wrap m-0']);
        $output .= html_writer::div($this->vocab->get_string($class ? 'stagekeyclass' : 'stagekey'));
        return html_writer::div($output, 'small mb-2 vocab-stage-key');
    }

    /**
     * Format the mark that shows a word's progress at one stage.
     *
     * @param string $stage
     * @param \stdClass|null $record from vocab_word_stages, if there is one.
     * @return string HTML
     */
    public function stage_mark(string $stage, ?\stdClass $record): string {
        if ($record && $record->timecompleted) {
            $state = 'stagecompleted';
        } else if ($record && $record->timepassed) {
            $state = 'stagepassed';
        } else {
            $state = 'stagenotstarted';
        }
        $title = $this->vocab->get_string('stageprogress', (object) [
            'stage' => \mod_vocab\progress::get_stage_name($stage),
            'state' => $this->vocab->get_string($state),
        ]);
        // An empty ring (not started), half filled (passed) or filled (completed): see styles.css.
        return html_writer::span('', "vocab-stage-mark vocab-mark-$stage $state", [
            'title' => $title,
            'aria-label' => $title,
            'role' => 'img',
        ]);
    }

    /**
     * Format the mark that shows the progress of a class with one word at one stage: a small pie chart,
     * with a dark part (completed), a paler part (passed) and a white part (the other students).
     *
     * @param string $stage
     * @param \stdClass|null $summary from progress::get_stage_summaries(), if any student has started the word.
     * @param int $students how many students there are: at least one.
     * @return string HTML
     */
    public function stage_class_mark(string $stage, ?\stdClass $summary, int $students): string {
        $completed = $summary->completed ?? 0;
        $passed = $summary->passed ?? 0;
        $title = $this->vocab->get_string('stageprogressclass', (object) [
            'stage' => \mod_vocab\progress::get_stage_name($stage),
            'completed' => $completed,
            'passed' => $passed,
            'students' => $students,
        ]);
        // Where each part ends. See styles.css.
        $style = '--vocab-completed: ' . round(100 * $completed / $students, 1) . '%; ' .
            '--vocab-passed: ' . round(100 * ($completed + $passed) / $students, 1) . '%;';
        return html_writer::span('', "vocab-stage-mark vocab-mark-$stage stageclass", [
            'title' => $title,
            'aria-label' => $title,
            'role' => 'img',
            'style' => $style,
        ]);
    }

    /**
     * Get a link to the reports, for teachers, or to the student's own report.
     *
     * @return string HTML
     */
    public function view_report_link(): string {
        if ($this->vocab->is_demo()) {
            return '';
        }
        if ($this->vocab->can_viewreports()) {
            $label = 'reports';
        } else if ($this->vocab->can_reviewmyattempts()) {
            $label = 'reportmine';
        } else {
            return '';
        }
        $link = html_writer::link($this->vocab->report_url(), $this->vocab->get_string($label), [
            'class' => 'btn btn-secondary',
        ]);
        return html_writer::div($link, 'clearfix my-2 vocab-report-link');
    }

    /**
     * Show the games: for teachers, tiles that they can manage (see view_games_manage());
     * for students, a tile for each game, which they can click to play it.
     * The tiles are grouped by stage of learning, in the order of the stages.
     *
     * @return string an HTML string.
     */
    public function view_games() {
        if ($this->vocab->can_manage() && !$this->vocab->is_demo()) {
            return $this->view_games_manage();
        }

        $games = $this->get_games();
        $tiles = []; // The tiles at each stage.
        foreach ($games as $game) {
            $tiles[$game->stage][] = [
                'title' => $game->label,
                'url' => ($game->url instanceof moodle_url ? $game->url->out(false) : $game->url),
                'disabled' => !empty($game->disabled),
                'reason' => $game->reason ?? '',
                'hasimage' => !empty($game->tileurl),
                'style' => $this->tile_style($game->tileurl ?? null),
            ];
        }
        // Students do not see a stage that has no games.
        $sections = [];
        foreach ($this->get_stage_sections() as $stage => $section) {
            if (isset($tiles[$stage])) {
                $sections[] = $section + ['tiles' => $tiles[$stage]];
            }
        }
        return $this->render_from_template('mod_vocab/game_tiles', ['sections' => $sections]);
    }

    /**
     * Get the headings of the sections in which games are shown: one for each stage
     * that the activity uses, in the order of the stages.
     *
     * @return array stage => [stage, number, name, description, count], where count says
     *      how many words the student has passed. It is '' for teachers, and if there are no words.
     */
    public function get_stage_sections(): array {
        $plugin = 'mod_vocab';
        $passed = [];
        $total = 0;
        if ($this->vocab->is_demo()) {
            $stages = \mod_vocab\progress::STAGES;
        } else {
            $progress = $this->get_progress();
            $stages = array_keys($progress->get_stages());
            if (!$this->vocab->can_manage()) {
                $passed = $progress->get_passed_counts($this->get_userid());
                $total = count($progress->get_words());
            }
        }
        $sections = [];
        foreach ($stages as $i => $stage) {
            $sections[$stage] = [
                'stage' => $stage,
                'number' => $i + 1,
                'name' => \mod_vocab\progress::get_stage_name($stage),
                'description' => get_string('stage' . $stage . '_desc', $plugin),
                'count' => $total ? get_string('stagewordspassed', $plugin, [
                    'passed' => $passed[$stage],
                    'total' => $total,
                ]) : '',
            ];
        }
        return $sections;
    }

    /**
     * Get the style of a game tile: its picture, if it has one. The picture's background is transparent,
     * to show the light color of the stage (see styles.css and docs/games.md).
     *
     * @param moodle_url|null $image the game's picture (see gamebase::get_tile_url()).
     * @return string CSS
     */
    public function tile_style(?moodle_url $image): string {
        return $image ? "background-image: url('" . $image->out(false) . "');" : '';
    }

    /**
     * For teachers, show all the games in the activity as tiles that can be
     * edited, hidden, shown, reordered and deleted, and a tile to add a game.
     * Without JavaScript, the tiles and menus are links to the pages in game/.
     * With JavaScript (amd/src/managegames.js), the settings open in a popup,
     * tiles can be dragged to new positions or to the trash, and the other
     * actions are done without leaving the page.
     * The tiles are grouped by stage, as for students. A game at a stage that the
     * activity does not use is in a section at the end.
     *
     * @return string HTML
     */
    public function view_games_manage(): string {
        global $DB;
        $plugin = 'mod_vocab';
        $progress = $this->get_progress();
        $vocab = $progress->get_vocab();
        $cm = $this->vocab->cm;
        $stages = $progress->get_stages();
        $instances = $progress->get_game_instances(false);

        $attempts = [];
        if ($instances) {
            [$select, $params] = $DB->get_in_or_equal(array_keys($instances));
            $sql = "SELECT gameinstanceid, COUNT(1)
                      FROM {vocab_game_attempts}
                     WHERE gameinstanceid $select
                  GROUP BY gameinstanceid";
            $attempts = $DB->get_records_sql_menu($sql, $params);
        }

        $tiles = []; // The tiles in each section: a stage, or "" for games at stages that are not used.
        foreach ($instances as $instance) {
            if (!$game = \mod_vocab\gamebase::create($vocab, $cm, $instance)) {
                continue;
            }
            $title = $game->get_label();
            $used = isset($stages[$instance->stage]);
            $status = (empty($instance->enabled) ? get_string('hiddenfromstudents') : '');
            $problems = array_map('strip_tags', $game->get_problems());
            $tiles[$used ? $instance->stage : ''][] = [
                'id' => $instance->id,
                'title' => $title,
                // The heading of the section shows the stage, unless the stage is not used.
                'label' => $used ? $game->get_short_label() : $title,
                'gametitle' => $game::get_title(),
                'enabled' => (int) $instance->enabled,
                'attempts' => (int) ($attempts[$instance->id] ?? 0),
                'status' => $status,
                'dimmed' => ($status !== '' || !$used),
                'problems' => implode(' ', $problems),
                'warningicon' => $problems ? $this->pix_icon('i/warning', implode(' ', $problems)) : '',
                'editurl' => (new moodle_url('/mod/vocab/game/edit.php', ['id' => $instance->id]))->out(false),
                'hasimage' => !empty($game::get_tile_url()),
                'style' => $this->tile_style($game::get_tile_url()),
                'draghandle' => $this->render_from_template('core/drag_handle', [
                    'movetitle' => get_string('movecontent', 'moodle', $title),
                ]),
                'menu' => $this->render($this->game_menu($game, $instance)),
            ];
        }

        // These are too long to be arguments of js_call_amd().
        $choices = $this->game_choices($cm->id);

        $sections = [];
        foreach ($this->get_stage_sections() as $stage => $section) {
            $addurl = '';
            if (array_filter($choices, fn($choice) => in_array($stage, $choice['stages']))) {
                $addurl = (new moodle_url('/mod/vocab/game/add.php', ['cmid' => $cm->id, 'stage' => $stage]))->out(false);
            }
            $sections[] = $section + [
                'tiles' => $tiles[$stage] ?? [],
                'hastiles' => !empty($tiles[$stage]),
                'addurl' => $addurl,
                'addtitle' => get_string('addgameatstage', $plugin, $section['name']),
            ];
        }
        if (!empty($tiles[''])) {
            $sections[] = [
                'stage' => 'unused',
                'number' => '',
                'name' => get_string('stagenotenabled', $plugin),
                'description' => get_string('stagenotenabled_desc', $plugin),
                'count' => '',
                'tiles' => $tiles[''],
                'hastiles' => true,
                'addurl' => '',
                'addtitle' => '',
            ];
        }

        $regionid = html_writer::random_id('vocab-games-');
        $this->page->requires->js_call_amd('mod_vocab/managegames', 'init', [$regionid]);
        return $this->render_from_template('mod_vocab/game_manager', [
            'regionid' => $regionid,
            'vocabid' => $vocab->id,
            'cmid' => $cm->id,
            'sections' => $sections,
            'message' => $tiles ? '' : get_string($stages ? 'nogamesyet' : 'nostagesyet', $plugin),
            'hasgames' => !empty($tiles),
            'choices' => json_encode($choices),
            'addicon' => $this->pix_icon('t/add', ''),
            'trashicon' => $this->pix_icon('t/delete', ''),
        ]);
    }

    /**
     * Get the games that a teacher can add to the activity, for the chooser
     * (templates/game_chooser.mustache).
     *
     * @param int $cmid the course module id.
     * @param string $stage only the games that can be used at this stage, or '' for all games.
     * @return array of games: name, title, description (HTML), stages, url, hasimage and style.
     */
    public function game_choices(int $cmid, string $stage = ''): array {
        $choices = [];
        foreach (\mod_vocab\gamebase::get_games() as $name => $class) {
            if ($stage !== '' && !in_array($stage, $class::get_supported_stages())) {
                continue;
            }
            $params = ['cmid' => $cmid, 'game' => $name] + ($stage === '' ? [] : ['stage' => $stage]);
            $component = $class::get_component();
            $description = '';
            if (get_string_manager()->string_exists('pluginname_help', $component)) {
                $description = format_text(get_string('pluginname_help', $component), FORMAT_MARKDOWN);
            }
            $choices[] = [
                'name' => $name,
                'title' => $class::get_title(),
                'description' => $description,
                'stages' => $class::get_supported_stages(),
                'url' => (new moodle_url('/mod/vocab/game/edit.php', $params))->out(false),
                'hasimage' => !empty($class::get_tile_url()),
                'style' => $this->tile_style($class::get_tile_url()),
            ];
        }
        return $choices;
    }

    /**
     * Get the action menu of a game tile: edit, play, hide or show, and delete.
     * Each item is a link that works without JavaScript; with JavaScript, the
     * "data-action" attribute lets amd/src/managegames.js handle it on the page.
     *
     * @param \mod_vocab\gamebase $game
     * @param \stdClass $instance
     * @return action_menu
     */
    protected function game_menu(\mod_vocab\gamebase $game, \stdClass $instance): action_menu {
        $plugin = 'mod_vocab';
        $id = $instance->id;
        $menu = new action_menu();
        if (method_exists($menu, 'set_kebab_trigger')) {
            $menu->set_kebab_trigger(get_string('actions'));
        } else {
            $menu->set_menu_trigger(get_string('actions'));
        }
        $menu->set_additional_classes('vocab-game-menu');

        $items = [
            ['edit', new moodle_url('/mod/vocab/game/edit.php', ['id' => $id]), 't/edit', get_string('editgame', $plugin)],
            ['play', $game->get_url(), 't/preview', get_string('preview')],
        ];
        if ($link = $game->get_prepare_link()) {
            array_splice($items, 1, 0, [['prepare', $link[0], 'i/settings', $link[1]]]);
        }
        if ($instance->enabled) {
            $url = new moodle_url('/mod/vocab/game/hide.php', ['id' => $id, 'enabled' => 0, 'sesskey' => sesskey()]);
            $items[] = ['hide', $url, 't/hide', get_string('hidegame', $plugin)];
        } else {
            $url = new moodle_url('/mod/vocab/game/hide.php', ['id' => $id, 'enabled' => 1, 'sesskey' => sesskey()]);
            $items[] = ['show', $url, 't/show', get_string('showgame', $plugin)];
        }
        $url = new moodle_url('/mod/vocab/game/delete.php', ['id' => $id]);
        $items[] = ['delete', $url, 't/delete', get_string('deletegame', $plugin)];

        foreach ($items as [$action, $url, $icon, $text]) {
            $attributes = ['data-action' => $action];
            if ($action == 'delete') {
                $attributes['class'] = 'text-danger';
            }
            $menu->add(new action_menu_link_secondary($url, new pix_icon($icon, ''), $text, $attributes));
        }
        return $menu;
    }

    /**
     * Get the games that a student can see, in the order that the teacher gave them.
     *
     * @return \stdClass[] with name, stage, label (without the stage, unless the teacher typed it), url and,
     *      except in a demo, title (with the stage), tileurl, disabled, reason, instanceid and game.
     */
    public function get_games() {
        $games = [];
        if ($this->vocab->is_demo()) {
            for ($i = 0; $i < rand(1, 20); $i++) {
                $games[] = (object)[
                    'name' => "vocabgame_$i",
                    'stage' => \mod_vocab\progress::STAGES[$i % count(\mod_vocab\progress::STAGES)],
                    'label' => 'Vocabulary game ' . ($i + 1),
                    'url' => '#',
                ];
            }
        } else {
            // The games that the activity offers, with whether each can be played now, and if not, why not.
            global $DB;
            $progress = $this->get_progress();
            $userid = $this->get_userid();
            $vocab = $progress->get_vocab();
            $stages = $progress->get_stages();
            $closed = '';
            if (!$this->vocab->playable) {
                $open = \mod_vocab\opening::get_times($this->vocab, \mod_vocab\opening::PLAY)[0];
                $closed = ($open > time() ? 'notopen' : 'closed');
            }
            foreach ($progress->get_game_instances() as $instance) {
                if (!isset($stages[$instance->stage])) {
                    continue; // Games at stages that the activity does not use are not offered.
                }
                if (!$game = \mod_vocab\gamebase::create($vocab, $this->vocab->cm, $instance)) {
                    continue;
                }
                [$playable, $reason] = $closed ? [false, $closed] : $progress->get_game_state($game, $userid);
                $label = $game->get_short_label();
                if (\mod_vocab\progress::get_unfinished_attempt($instance->id, $userid)) {
                    $label .= ' - ' . $this->vocab->get_string('gameresume');
                }
                $games[] = (object) [
                    'name' => $game->get_component(),
                    'stage' => $instance->stage,
                    'label' => $label,
                    'title' => $game->get_label(),
                    'url' => $game->get_url(),
                    'tileurl' => $game::get_tile_url(),
                    'disabled' => !$playable,
                    'reason' => $reason ? $this->vocab->get_string('game' . $reason) : '',
                    'instanceid' => (int) $instance->id,
                    'game' => $game,
                ];
            }
        }
        return $games;
    }

    /**
     * Show a page with the questions in a course whose files are missing from the file store.
     *
     * @param string $plugin name
     * @param int $courseid the course whose questions are checked.
     * @return string HTML code to display results
     */
    public function find_missing_files($plugin, $courseid = 0) {
        // Set up the heading i.e. Find missing files.
        $heading = get_string('pluginname', $plugin) . " ($plugin)";
        $heading = $this->vocab->get_string('findmissingfiles', $heading);

        $output = '';
        $output .= $this->header();
        $output .= $this->heading($heading);
        $output .= $this->box_start();
        if ($courseid) {
            $output .= $this->missing_files_report((int) $courseid);
        } else {
            $output .= \html_writer::tag('p', $this->vocab->get_string('missingfilescourseid'));
        }
        $output .= $this->box_end();
        $output .= $this->footer();
        return $output;
    }

    /**
     * Report the questions in a question category, and its subcategories, whose
     * files are recorded in Moodle, but are missing from the file store.
     *
     * @param int $courseid the course of the questions.
     * @param int $categoryid the category, or 0 for every category in the course.
     * @return string HTML code to display results
     */
    public function missing_files_report($courseid, $categoryid = 0) {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/lib/questionlib.php');

        $output = '';
        $coursecontext = context_course::instance($courseid);

        // The category to check: the given one, or the top category of the course.
        if ($categoryid) {
            $params = ['id' => $categoryid, 'contextid' => $coursecontext->id];
        } else {
            $params = ['contextid' => $coursecontext->id, 'parent' => 0];
        }
        if (! $coursecategory = $DB->get_record('question_categories', $params)) {
            return \html_writer::tag('p', $this->vocab->get_string('nomissingfiles'));
        }

        $categoryids = question_categorylist($coursecategory->id);
        if (! is_array($categoryids)) {
            // Moodle 3.x returns a list separated by commas.
            $categoryids = explode(',', $categoryids);
        }

        // Map category ids to category records.
        $categories = [];

        // Map question ids to question records.
        $questions = [];

        // Map parent categories onto their subcategories.
        $subcategories = [];

        // Map category ids onto ids of questions with faulty files.
        $missingfiles = [];

        [$where, $params] = $DB->get_in_or_equal($categoryids);
        $select = implode(',', [
            'qv.id',
            'qv.questionid',
            'qc.id AS catid',
            'qc.name AS catname',
            'q.name AS questionname',
        ]);
        ;
        if ($DB->get_manager()->table_exists('question_versions')) {
            // Moodle 4.0 and later: questions have versions, and their categories are in question_bank_entries.
            $from = implode(',', [
                '{question_bank_entries} qbe',
                '{question_versions} qv',
                '{question_categories} qc',
                '{question} q',
            ]);
            $where = implode(' AND ', [
                "qbe.questioncategoryid $where",
                'qbe.id = qv.questionbankentryid',
                'qbe.questioncategoryid = qc.id',
                'qv.questionid = q.id',
            ]);
        } else {
            $select = 'q.id, q.id AS questionid, qc.id AS catid, qc.name AS catname, q.name AS questionname';
            $from = '{question} q, {question_categories} qc';
            $where = "q.category $where AND q.category = qc.id";
        }
        $sql = "SELECT $select FROM $from WHERE $where";
        if ($entries = $DB->get_records_sql($sql, $params)) {
            $filerecord = [
                'contextid' => $coursecontext->id,
                'component' => 'question',
                'filearea' => 'questiontext',
                'itemid' => 0, // Set later.
                'filepath' => '/', // Always this value.
                'filename' => '', // Set later.
            ];
            foreach ($entries as $versionid => $entry) {
                $select = 'contextid = ? AND ' .
                          'component = ? AND ' .
                          'filearea = ? AND ' .
                          'itemid = ? AND ' .
                          'filepath = ? AND ' .
                          'filename <> ?';
                $params = [
                    $coursecontext->id,
                    'question',
                    'questiontext',
                    $entry->questionid,
                    '/',
                    '.',
                ];
                if ($files = $DB->get_records_select('files', $select, $params)) {
                    foreach ($files as $file) {
                        $hash = $file->contenthash;
                        $dir1 = substr($hash, 0, 2);
                        $dir2 = substr($hash, 2, 2);
                        if (! file_exists($CFG->dataroot . "/filedir/$dir1/$dir2/$hash")) {
                            $questions[$entry->questionid] = $entry->questionname;

                            // Initialize the subcategory id.
                            $catid = $entry->catid;
                            $subcatid = 0;

                            // Get the next/first parent category.
                            while ($catid && ($category = $DB->get_record('question_categories', ['id' => $catid]))) {
                                // Cache the category id for convenience.
                                $catid = $category->id;

                                // Cache the category record - we may need it later.
                                if (empty($categories[$catid])) {
                                    $category->questionids = [];
                                    $categories[$catid] = $category;
                                }
                                $categories[$catid]->questionids[$entry->questionid] = 1;

                                if ($subcatid) {
                                    // Update the subcategories for the parent category.
                                    if (empty($subcategories[$catid])) {
                                        $subcategories[$catid] = [];
                                    }
                                    if (empty($subcategories[$catid][$subcatid])) {
                                        $subcategories[$catid][$subcatid] = 0;
                                    }
                                    $subcategories[$catid][$subcatid]++;
                                }

                                $subcatid = $catid;
                                $catid = $category->parent;
                            }

                            if (empty($missingfiles[$entry->catid])) {
                                $missingfiles[$entry->catid] = [];
                            }
                            if (empty($missingfiles[$entry->catid][$entry->questionid])) {
                                $missingfiles[$entry->catid][$entry->questionid] = [];
                            }
                            $missingfiles[$entry->catid][$entry->questionid][] = $file->filepath . $file->filename;
                        }
                    }
                }
            }
        }

        if (empty($categories)) {
            $output .= \html_writer::tag('p', $this->vocab->get_string('nomissingfiles'));
        } else {
            // Fix the name of the "top" question category for this course.
            $catid = $coursecategory->id;
            if (array_key_exists($catid, $categories)) {
                $name = $coursecontext->get_context_name(false, false, true);
                $name = get_string('topfor', 'question', $name);
                $categories[$catid]->name = $name;
            }

            // Print the category tree, starting at the top course question category.
            $output .= \html_writer::start_tag('div', ['class' => 'container ml-0']);
            $output .= $this->format_question_category(
                $courseid,
                $coursecategory->id,
                $categories,
                $questions,
                $missingfiles,
                $subcategories
            );
            $output .= \html_writer::end_tag('div');
        }

        return $output;
    }

    /**
     * Formats the output for a single question category, including its subcategories and incomplete questions.
     *
     * This method recursively builds an HTML structure that displays a category's name,
     * associated subcategories, and any questions with missing media files. It also
     * includes action links for editing or deleting faulty questions.
     *
     * @param int $courseid The ID of the course the category belongs to.
     * @param int $catid The ID of the question category to render.
     * @param array $categories Reference to the full list of categories, keyed by category ID.
     * @param array $questions Reference to the list of formatted question summaries.
     * @param array $missingfiles Reference to questions missing one or more required files, keyed by category/question ID.
     * @param array $subcategories Reference to a tree of subcategory relationships, keyed by parent category ID.
     *
     * @return string HTML output representing the category block.
     */
    public function format_question_category($courseid, $catid, &$categories, &$questions, &$missingfiles, &$subcategories) {
        $output = '';

        $category = $categories[$catid];

        $form = '\\vocabtool_questionbank\\form';

        // Note, $category->questionids could be used to delete ALL faulty questions in this category.
        $count = [];
        if (array_key_exists($catid, $subcategories)) {
            $count[] = '[' . count($subcategories[$catid]) . ' categories]';
        }
        if (property_exists($category, 'questionids')) {
            $params = ['onclick' => "this.target = 'vocabtool_questionbank';"];

            $delete = \html_writer::link(
                $form::delete_questions_url($courseid, array_keys($category->questionids)),
                $form::action_icon('delete', 'delete', 't/delete'),
                $params
            );

            $edit = \html_writer::link(
                new \moodle_url('/question/edit.php', [
                    'courseid' => $courseid,
                    'cat' => join(',', [$category->id, $category->contextid]),
                ]),
                $form::action_icon('edit', 'editcategorythis', 't/edit'),
                $params
            );

            $count[] = '[' . count($category->questionids) . ' questions ' . $edit . $delete . ']';
        }
        if ($count = join(' ', $count)) {
            $count = ' ' . \html_writer::tag('small', $count, ['class' => 'dimmed']);
        }

        $output = '';
        $output .= \html_writer::start_tag('dl', ['class' => 'my-1 ml-4 mr-0']);
        $output .= \html_writer::tag('dt', 'Category: ' . $category->name . $count, ['class' => 'my-0']);
        $output .= \html_writer::start_tag('dd', ['class' => 'my-0']);

        if (array_key_exists($catid, $subcategories)) {
            foreach ($subcategories[$catid] as $subcatid => $missingfilecount) {
                $output .= $this->format_question_category(
                    $courseid,
                    $subcatid,
                    $categories,
                    $questions,
                    $missingfiles,
                    $subcategories
                );
            }
        }

        if (array_key_exists($catid, $missingfiles)) {
            foreach ($missingfiles[$catid] as $questionid => $files) {
                sort($files);
                // Get standard icons for edit, view and delete.
                $summary = $form::format_questionids($courseid, $questionid);
                // Remove leading numeric question id.
                $summary = preg_replace('/(?<=>)\d+ (?=<)/', '', $summary, 1);
                $summary = implode(' ', [
                    '[' . count($files) . ' files]',
                    $summary,
                    $questions[$questionid],
                ]);
                $output .= $this->format_question_details($summary, $files);
            }
        }

        $output .= \html_writer::end_tag('dd');
        $output .= \html_writer::end_tag('dl');
        return $output;
    }

    /**
     * Formats a collapsible HTML details block for a single question and its missing files.
     *
     * @param string $summary A short summary describing the question and file count.
     * @param array $details An array of missing file names or paths.
     *
     * @return string HTML markup containing the summary and an ordered list of file names.
     */
    public function format_question_details($summary, $details) {
        $output = '';
        $output .= \html_writer::start_tag('details', ['name' => 'questiondetails']);
        $output .= \html_writer::tag('summary', $summary);
        $output .= \html_writer::alist($details, ['class' => 'mt-0 mb-2'], 'ol');
        $output .= \html_writer::end_tag('details');
        return $output;
    }
}
