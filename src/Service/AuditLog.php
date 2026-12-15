<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Table\WorkshopLogsTable;

/**
 * Writes what happened in the workshop to the `workshop_logs` table.
 */
class AuditLog
{
    /**
     * @param \App\Model\Table\WorkshopLogsTable $logs The table that stores the entries.
     */
    public function __construct(private WorkshopLogsTable $logs)
    {
    }

    /**
     * @param string $event The name of the event.
     * @param string $message What happened, for a human reader.
     * @return void
     */
    public function record(string $event, string $message): void
    {
        $this->logs->saveOrFail($this->logs->newEntity(['event' => $event, 'message' => $message]));
    }
}
