<?php

namespace App\Http\Controllers;

use App\Actions\ImportContacts;
use App\GuestGender;
use App\Http\Requests\ImportContactsRequest;
use App\Models\Contact;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
        return view('contacts.index', [
            'contacts' => $request->user()->contacts()->orderBy('id')->simplePaginate(6),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', Rule::enum(GuestGender::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        Contact::remember(
            $request->user(),
            $validated['name'],
            $validated['phone'] ?? null,
            $validated['email'] ?? null,
            $validated['gender'] ?? null,
        );

        if (filled($validated['notes'] ?? null)) {
            $request->user()->contacts()
                ->where('name', $validated['name'])
                ->when(filled($validated['phone'] ?? null), fn ($query) => $query->where('phone', $validated['phone']))
                ->first()
                ?->update(['notes' => $validated['notes']]);
        }

        return redirect()
            ->route('contacts.index')
            ->with('status', __('Contact saved.'));
    }

    public function import(ImportContactsRequest $request, ImportContacts $importContacts): RedirectResponse
    {
        $result = $importContacts->handle($request->user(), $request->file('file'));

        return redirect()
            ->route('contacts.index')
            ->with('status', $this->importStatus($result['imported'], $result['skipped']));
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, ImportContacts::Columns);
            fputcsv($handle, ['Asha Mushi', '0712345678', 'asha@example.com', 'female', 'Family']);
            fclose($handle);
        }, 'contacts-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function destroy(Request $request, Contact $contact): RedirectResponse
    {
        abort_unless($contact->user_id === $request->user()->id, 404);

        $contact->delete();

        return redirect()
            ->route('contacts.index')
            ->with('status', __('Contact removed.'));
    }

    private function importStatus(int $imported, int $skipped): string
    {
        if ($imported === 0) {
            return __('Those contacts were already in your book.');
        }

        $message = trans_choice('Imported :count contact.|Imported :count contacts.', $imported, ['count' => $imported]);

        if ($skipped === 0) {
            return $message;
        }

        return $message.' '.__(':count repeated rows were left out.', ['count' => $skipped]);
    }
}
