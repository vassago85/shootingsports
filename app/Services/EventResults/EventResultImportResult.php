<?php

namespace App\Services\EventResults;

/**
 * Outcome of a results CSV import — three counters, a list of row-level
 * errors, and a count of shooter-log entries we stamped on matched
 * accounts. Returned by {@see ImportEventResults::handle()} and
 * rendered in the Desk notification.
 */
class EventResultImportResult
{
    public int $created = 0;

    public int $updated = 0;

    public int $skipped = 0;

    public int $logged = 0;

    /** @var list<array{row: int, error: string}> */
    public array $errors = [];

    public function skip(int $row, string $error): void
    {
        $this->skipped++;
        $this->errors[] = ['row' => $row, 'error' => $error];
    }

    public function summary(): string
    {
        $base = sprintf(
            '%d created, %d updated, %d skipped.',
            $this->created,
            $this->updated,
            $this->skipped,
        );

        if ($this->logged > 0) {
            $base .= ' '.$this->logged.' shooter '.($this->logged === 1 ? 'log' : 'logs').' stamped.';
        }

        return $base;
    }
}
