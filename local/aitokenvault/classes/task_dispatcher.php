<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault;

use local_aitokenvault\task\request_payload;

/**
 * Queues background AI requests.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class task_dispatcher {
    /**
     * Queue one user-originated adhoc task.
     *
     * @param array $payload Request payload.
     * @return void
     */
    public static function queue_user_originated(array $payload): void {
        $customdata = request_payload::from_array($payload);

        $task = new \local_aitokenvault\task\run_user_originated();
        $task->set_custom_data($customdata);

        if (!empty($customdata['originatoruserid'])) {
            $task->set_userid((int) $customdata['originatoruserid']);
        }

        \core\task\manager::queue_adhoc_task($task);
    }
}
