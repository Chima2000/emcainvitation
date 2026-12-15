<?php

namespace App\Actions;

use App\GuestGender;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class ImportContacts
{
    /**
     * @var list<string>
     */
    public const array Columns = ['name', 'phone', 'email', 'gender', 'notes'];

    /**
     * @return array{imported: int, skipped: int}
     */
    public function handle(User $user, UploadedFile $file): array
    {
        $contents = file($file->getRealPath(), FILE_IGNORE_NEW_LINES);

        if ($contents === false) {
            throw ValidationException::withMessages([
                'file' => 'That file could not be read.',
            ]);
        }

        $rows = array_map(str_getcsv(...), $contents);
        $rows = array_values(array_filter($rows, fn (array $row): bool => $this->rowHasContent($row)));

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'No contacts were found in that file.',
            ]);
        }

        $first = array_map(fn (mixed $value): string => strtolower(trim((string) $value)), $rows[0]);
        $hasHeader = in_array('name', $first, true);
        $headers = $hasHeader
            ? $first
            : (count($rows[0]) >= 4
                ? ['name', 'phone', 'email', 'gender']
                : ['name', 'phone', 'email']);
        $dataRows = $hasHeader ? array_slice($rows, 1) : $rows;

        if (count($dataRows) > 2000) {
            throw ValidationException::withMessages([
                'file' => 'Import 2,000 contacts or fewer at a time.',
            ]);
        }

        $genderIndex = array_search('gender', $headers, true);

        if ($genderIndex !== false) {
            foreach ($dataRows as $rowIndex => $row) {
                $genderValue = trim((string) ($row[$genderIndex] ?? ''));

                if ($genderValue !== '' && GuestGender::tryFrom($genderValue) === null) {
                    throw ValidationException::withMessages([
                        'file' => __('The gender on row :row must be female, male, other, or prefer_not_to_say.', ['row' => $rowIndex + ($hasHeader ? 2 : 1)]),
                    ]);
                }
            }
        }

        $seenPhones = [];
        $seenNameless = [];
        $imported = 0;
        $skipped = 0;

        foreach ($dataRows as $row) {
            $values = [];

            foreach ($headers as $index => $header) {
                $values[$header] = trim((string) ($row[$index] ?? ''));
            }

            $name = $values['name'] ?? '';

            if ($name === '') {
                continue;
            }

            $email = $values['email'] ?? '';
            $phone = $values['phone'] ?? '';
            $genderValue = $values['gender'] ?? '';
            $notes = $values['notes'] ?? '';
            $phone = $phone !== '' ? $phone : null;
            $email = str_contains($email, '@') ? $email : null;
            $gender = $genderValue === '' ? null : GuestGender::tryFrom($genderValue)?->value;

            if ($phone !== null) {
                if (isset($seenPhones[$phone])) {
                    $skipped++;

                    continue;
                }

                $seenPhones[$phone] = true;
            } else {
                $key = mb_strtolower($name);

                if (isset($seenNameless[$key])) {
                    $skipped++;

                    continue;
                }

                $seenNameless[$key] = true;
            }

            Contact::remember($user, $name, $phone, $email, $gender);

            if ($notes !== '') {
                $contact = $phone !== null
                    ? $user->contacts()->where('phone', $phone)->first()
                    : $user->contacts()->where('name', $name)->whereNull('phone')->first();

                $contact?->update(['notes' => mb_substr($notes, 0, 1000)]);
            }

            $imported++;
        }

        if ($imported === 0 && $skipped === 0) {
            throw ValidationException::withMessages([
                'file' => 'No contacts were found in that file.',
            ]);
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
        ];
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function rowHasContent(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return true;
            }
        }

        return false;
    }
}
