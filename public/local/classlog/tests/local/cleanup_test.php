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

namespace local_classlog\local;

/**
 * Tests for class log deletion.
 *
 * @package    local_classlog
 * @category   test
 * @copyright  2026 ReadMaster
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(cleanup::class)]
final class cleanup_test extends \advanced_testcase {

    /**
     * Open one session per start time in a new course with one student.
     *
     * @param int[] $times
     * @return \stdClass[] sessions
     */
    private function open_sessions(array $times): array {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $generator->create_and_enrol($course, 'student');
        $this->setAdminUser();
        $sessions = [];
        foreach ($times as $time) {
            $session = session_manager::open((int) $course->id, $time);
            session_manager::save((int) $session->id, $time, [], ['progress' => 'p', 'homework' => '', 'memo' => '']);
            $sessions[] = $session;
        }
        return $sessions;
    }

    public function test_delete_sessions_with_no_ids_does_nothing(): void {
        global $DB;
        $this->resetAfterTest();
        $this->open_sessions([1700000400]);

        cleanup::delete_sessions([]);

        $this->assertSame(1, $DB->count_records('local_classlog_session'));
        $this->assertSame(1, $DB->count_records('local_classlog_entry'));
        $this->assertSame(1, $DB->count_records('local_classlog_note'));
    }

    public function test_delete_sessions_removes_only_the_given_sessions(): void {
        global $DB;
        $this->resetAfterTest();
        [$first, $second, $kept] = $this->open_sessions([1700000400, 1700086800, 1700173200]);

        cleanup::delete_sessions([(int) $first->id, (int) $second->id]);

        $this->assertSame([(int) $kept->id], array_map('intval', $DB->get_fieldset_select('local_classlog_session', 'id', '1 = 1')));
        $this->assertSame(1, $DB->count_records('local_classlog_entry', ['sessionid' => $kept->id]));
        $this->assertSame(1, $DB->count_records('local_classlog_entry'));
        $this->assertSame(1, $DB->count_records('local_classlog_note'));
    }
}
