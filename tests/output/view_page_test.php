<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_speechpractice\output;

use mod_speechpractice\local\consent;

/**
 * Tests for the learner's page.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(view_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(attempt_result::class)]
final class view_page_test extends \advanced_testcase {
    /** @var \stdClass The activity. */
    private \stdClass $instance;

    /** @var \stdClass The learner. */
    private \stdClass $student;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice');
        $generator->enable_scoring();
        $course = $this->getDataGenerator()->create_course();
        $this->instance = $generator->create_instance(['course' => $course->id]);
        $this->student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($this->student);
    }

    /**
     * Creates an item.
     *
     * @param string $type Item type.
     * @param array $more More fields.
     * @return \stdClass
     */
    private function item(string $type, array $more = []): \stdClass {
        return $this->getDataGenerator()->get_plugin_generator('mod_speechpractice')
            ->create_item($more + ['speechpracticeid' => $this->instance->id, 'type' => $type, 'content' => 'Window seat.']);
    }

    /**
     * Renders the page.
     *
     * @param int $number Item number.
     * @return string
     */
    private function render(int $number = 1): string {
        global $PAGE;
        $PAGE->set_url('/mod/speechpractice/view.php');
        $cm = get_fast_modinfo($this->instance->course)->get_cm($this->instance->cmid);
        $page = new view_page($this->instance, $cm, \context_module::instance($cm->id), $this->student->id, $number);
        $output = $PAGE->get_renderer('core');
        return $output->render_from_template('mod_speechpractice/view', $page->export_for_template($output));
    }

    public function test_dictation_does_not_give_away_the_answer(): void {
        $this->item('dictation');
        $html = $this->render();
        $this->assertStringNotContainsString('Window seat', $html);
        $this->assertStringContainsString('<textarea', $html);
    }

    public function test_answer_is_shown_after_dictation(): void {
        $item = $this->item('dictation');
        $this->getDataGenerator()->get_plugin_generator('mod_speechpractice')->create_attempt([
            'itemid' => $item->id, 'userid' => $this->student->id, 'score' => 50, 'response' => 'Win',
            'result' => json_encode(['diff' => [['op' => 'equal', 'text' => 'win'], ['op' => 'missing', 'text' => 'dow seat']]]),
        ]);
        $html = $this->render();
        $this->assertStringContainsString('Window seat.', $html);
        $this->assertStringContainsString('dow seat', $html);
        $this->assertMatchesRegularExpression('~<textarea[^>]*>Win</textarea>~', $html);
    }

    public function test_consent_is_asked_before_recording(): void {
        $this->item('pronunciation');
        $html = $this->render();
        $this->assertStringContainsString('data-action="consent"', $html);
        $this->assertStringNotContainsString('data-action="record"', $html);
        $this->assertStringContainsString('180', $html);

        consent::set($this->instance->id, $this->student->id, true);
        $html = $this->render();
        $this->assertStringContainsString('data-action="record"', $html);
    }

    public function test_declining_still_allows_listening(): void {
        $this->item('pronunciation');
        consent::set($this->instance->id, $this->student->id, false);
        $html = $this->render();
        $this->assertStringNotContainsString('data-action="record"', $html);
        $this->assertStringContainsString('data-action="play-speech"', $html);
    }

    public function test_recording_is_off_until_the_site_is_ready(): void {
        set_config('adultsonly', 0, 'mod_speechpractice');
        $this->item('pronunciation');
        $html = $this->render();
        $this->assertStringNotContainsString('data-action="consent"', $html);
        $this->assertStringContainsString(get_string('assessnotconfigured', 'mod_speechpractice'), $html);
    }

    public function test_waiting_recording_can_be_scored_after_reload(): void {
        $item = $this->item('pronunciation');
        consent::set($this->instance->id, $this->student->id, true);
        $attempt = $this->getDataGenerator()->get_plugin_generator('mod_speechpractice')
            ->create_attempt(['itemid' => $item->id, 'userid' => $this->student->id, 'state' => 'pending']);
        get_file_storage()->create_file_from_string([
            'contextid' => \context_module::instance($this->instance->cmid)->id, 'component' => 'mod_speechpractice',
            'filearea' => 'recording', 'itemid' => $attempt->id, 'filepath' => '/', 'filename' => 'recording.webm',
        ], 'VOICE');
        $html = $this->render();
        $this->assertStringContainsString('data-action="assess"', $html);
        $this->assertStringContainsString('data-attempt="' . $attempt->id . '"', $html);
    }

    public function test_result_marks_weak_words_without_relying_on_colour(): void {
        $item = $this->item('pronunciation');
        consent::set($this->instance->id, $this->student->id, true);
        $this->getDataGenerator()->get_plugin_generator('mod_speechpractice')->create_attempt([
            'itemid' => $item->id, 'userid' => $this->student->id, 'score' => 78, 'result' => json_encode([
                'status' => 'ok', 'comment' => 'Good <b>job</b>', 'words' => [
                    ['text' => 'Window', 'index' => 0, 'score' => 62, 'state' => 'wrong', 'sounds' => [
                        ['expected' => 'w', 'heard' => 'v', 'score' => 40, 'tip' => 'Round your lips.'],
                    ]],
                    ['text' => 'seat', 'index' => 1, 'score' => 95, 'state' => 'correct', 'sounds' => []],
                ],
            ]),
        ]);
        $html = $this->render();
        $this->assertStringContainsString(get_string('aiestimate', 'mod_speechpractice'), $html);
        $this->assertStringContainsString('▲ 62', $html);
        $this->assertStringNotContainsString('▲ 95', $html);
        $this->assertStringContainsString('Round your lips.', $html);
        // The model text keeps its punctuation around the marked word.
        $this->assertMatchesRegularExpression('~Window</span><span[^>]*>▲ 62</span></span> seat\.</p>~', $html);
        $this->assertStringContainsString('data-word="0"', $html);
        $this->assertStringNotContainsString('<b>job</b>', $html);
    }

    public function test_navigation(): void {
        $this->item('listen');
        $this->item('listen', ['content' => 'Second']);
        $this->assertStringContainsString('Second', $this->render(2));
        $this->assertStringContainsString('2 / 2', $this->render(2));
        $this->assertStringContainsString('2 / 2', $this->render(99));
    }

    public function test_notation_is_hidden_from_learners(): void {
        $this->item('listen', ['content' => 'は [[en_us/Tom|Hello.]]']);
        $html = $this->render();
        $this->assertStringContainsString('は Hello.', $html);
        $this->assertStringContainsString('data-count="2"', $html);
    }

    public function test_no_recording_when_attempts_are_used_up(): void {
        global $DB;
        $DB->set_field('speechpractice', 'maxattempts', 1, ['id' => $this->instance->id]);
        $this->instance->maxattempts = 1;
        $item = $this->item('pronunciation');
        consent::set($this->instance->id, $this->student->id, true);
        $this->getDataGenerator()->get_plugin_generator('mod_speechpractice')
            ->create_attempt(['itemid' => $item->id, 'userid' => $this->student->id, 'score' => 50]);
        $this->assertStringNotContainsString('data-action="record"', $this->render());
    }
}
