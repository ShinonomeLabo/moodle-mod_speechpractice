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

namespace mod_speechpractice\form;

/**
 * Tests for the item form.
 *
 * @package    mod_speechpractice
 * @copyright  2026 Shinonome Laboratory
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(item_form::class)]
final class item_form_test extends \advanced_testcase {
    public function test_unknown_voice_is_escaped_in_the_error(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $voices = [['lang' => 'en_us', 'name' => 'Testvoice', 'gender' => 'f']];
        $form = new item_form(null, [
            'options' => ['English' => ['en_us/Testvoice' => 'Testvoice']],
            'voices' => $voices,
            'answered' => false,
            'type' => null,
            'lang' => null,
        ]);
        $errors = $form->validation([
            'type' => 'listen',
            'voicevalue' => 'en_us/Testvoice',
            'content' => 'A [[en_us/<img src=x onerror=alert(1)>|Hello]]',
            'hint' => '',
        ], []);
        $this->assertArrayHasKey('content', $errors);
        $this->assertStringContainsString('&lt;img', $errors['content']);
        $this->assertStringNotContainsString('<img', $errors['content']);
    }

    public function test_an_answered_item_keeps_its_language(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $form = new item_form(null, [
            'options' => ['English' => ['en_us/Testvoice' => 'Testvoice', 'en_us/Other' => 'Other'],
                'Japanese' => ['ja_jp/Hanako' => 'Hanako']],
            'voices' => [],
            'answered' => true,
            'type' => 'dictation',
            'lang' => 'en_us',
        ]);
        $data = ['content' => 'Hello', 'hint' => ''];
        $this->assertArrayHasKey('voicevalue', $form->validation($data + ['voicevalue' => 'ja_jp/Hanako'], []));
        $this->assertSame([], $form->validation($data + ['voicevalue' => 'en_us/Other'], []));
    }
}
