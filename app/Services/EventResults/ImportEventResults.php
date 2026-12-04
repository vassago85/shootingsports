<?php

namespace App\Services\EventResults;

use App\Models\Event;
use App\Models\EventResult;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Synchronous CSV importer for a single match's results. One row per
 * shooter, one transaction per file. Rows are matched against existing
 * EventResult rows by (event_id, user_id) when the email resolves to
 * an account, otherwise by (event_id, display_name) — so re-uploading
 * the same file updates rather than duplicates, and secretaries can
 * correct a typo by editing the CSV and re-running the import.
 */
class ImportEventResults
{
    /** @var list<string> */
    public const array COLUMNS = [
        'name',
        'email',
        'division',
        'placing',
        'field_size',
        'score',
    ];

    public function handle(Event $event, string $path, ?int $disciplineId = null): EventResultImportResult
    {
        $result = new EventResultImportResult;

        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            throw ValidationException::withMessages([
                'file' => 'Could not open the uploaded file.',
            ]);
        }

        // Event has at least one discipline (enforced on create). Use
        // the first one as the default when the secretary has not
        // nominated a specific discipline for this import — matches
        // what the "Add entered shooters" action does.
        $disciplineId ??= (int) $event->disciplines()->orderBy('disciplines.id')->value('disciplines.id');

        try {
            $header = $this->readHeader($handle);
            $rowNumber = 1;

            DB::transaction(function () use ($event, $disciplineId, $handle, $header, &$rowNumber, $result): void {
                while (($row = fgetcsv($handle, escape: '')) !== false) {
                    $rowNumber++;

                    if ($this->isBlank($row)) {
                        continue;
                    }

                    $data = $this->mapRow($header, $row);

                    try {
                        $this->importRow($event, $disciplineId, $data, $result);
                    } catch (ValidationException $e) {
                        $result->skip($rowNumber, implode(' ', array_merge(...array_values($e->errors()))));
                    }
                }
            });
        } finally {
            fclose($handle);
        }

        return $result;
    }

    /** @return resource */
    public function template()
    {
        $handle = fopen('php://temp', 'w+');
        fputcsv($handle, self::COLUMNS);
        rewind($handle);

        return $handle;
    }

    /**
     * @param  resource  $handle
     * @return array<int, string>
     */
    private function readHeader($handle): array
    {
        $header = fgetcsv($handle, escape: '');

        if ($header === false) {
            throw ValidationException::withMessages([
                'file' => 'The file is empty.',
            ]);
        }

        return array_map(
            fn (string $column): string => strtolower(trim($column)),
            $header,
        );
    }

    /**
     * @param  array<int, string>  $header
     * @param  array<int, string|null>  $row
     * @return array<string, string|null>
     */
    private function mapRow(array $header, array $row): array
    {
        $data = [];

        foreach ($header as $index => $column) {
            $value = $row[$index] ?? null;
            $value = $value === null ? null : trim($value);
            $data[$column] = $value === '' ? null : $value;
        }

        return $data;
    }

    /**
     * @param  array<int, string|null>  $row
     */
    private function isBlank(array $row): bool
    {
        foreach ($row as $value) {
            if ($value !== null && trim($value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, string|null>  $data
     */
    private function importRow(Event $event, int $disciplineId, array $data, EventResultImportResult $result): void
    {
        $name = $data['name'] ?? null;

        if (! filled($name)) {
            throw ValidationException::withMessages(['row' => ['name is required.']]);
        }

        $email = $data['email'] !== null ? strtolower((string) $data['email']) : null;
        $user = filled($email) ? User::query()->where('email', $email)->first() : null;

        $payload = [
            'display_name' => $name,
            'discipline_id' => $disciplineId,
            'division' => $data['division'],
            'placing' => $this->parseInt($data['placing']),
            'field_size' => $this->parseInt($data['field_size']),
            'score' => $data['score'],
        ];

        // Match on user_id when we resolved the email, otherwise fall
        // back to display_name within this event. Two people named
        // "John Smith" with no email collapse to one row — the fix for
        // that is "put an email in the CSV", which the helper text on
        // the modal tells the secretary.
        $lookup = $user !== null
            ? ['event_id' => $event->id, 'user_id' => $user->id]
            : ['event_id' => $event->id, 'user_id' => null, 'display_name' => $name];

        $existing = EventResult::query()->where($lookup)->first();

        if ($existing !== null) {
            $existing->fill(array_merge($payload, ['user_id' => $user?->id]))->save();
            $result->updated++;

            return;
        }

        $created = EventResult::query()->create(array_merge($payload, [
            'event_id' => $event->id,
            'user_id' => $user?->id,
        ]));

        $result->created++;

        if ($created->user_id !== null) {
            $result->logged++;
        }
    }

    private function parseInt(?string $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! ctype_digit($value)) {
            throw ValidationException::withMessages(['row' => ['placing and field_size must be whole numbers.']]);
        }

        return (int) $value;
    }
}
