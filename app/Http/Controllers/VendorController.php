<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Requests\StoreVendorRequest;
use App\Http\Requests\UpdateVendorRequest;
use App\Models\Event;
use App\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    use ManagesOwnedEvent;

    public function index(Request $request, Event $event): View
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'vendors');

        $event->load(['vendors' => fn ($query) => $query->latest()]);

        return view('events.vendors', [
            'event' => $event,
        ]);
    }

    public function store(StoreVendorRequest $request, Event $event): RedirectResponse
    {
        $this->requireEventModule($event, 'vendors');
        $event->vendors()->create($request->validated());

        return $this->vendorBack($event, __('Vendor saved.'));
    }

    public function update(UpdateVendorRequest $request, Event $event, Vendor $vendor): RedirectResponse
    {
        $this->requireEventModule($event, 'vendors');
        $this->ownedChild($event, $vendor);

        $vendor->update($request->validated());

        return $this->vendorBack($event, __('Vendor updated.'));
    }

    public function destroy(Request $request, Event $event, Vendor $vendor): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->ownedChild($event, $vendor);

        $vendor->delete();

        return $this->vendorBack($event, __('Vendor removed.'));
    }

    private function vendorBack(Event $event, string $message): RedirectResponse
    {
        return to_route('events.vendors.index', $event)
            ->with('vendor_notice', $message);
    }
}
