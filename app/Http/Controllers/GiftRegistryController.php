<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Controllers\Concerns\ReturnsToGuestsModal;
use App\Http\Requests\StoreGiftRegistryItemRequest;
use App\Http\Requests\UpdateGiftRegistryItemRequest;
use App\Models\Event;
use App\Models\GiftRegistryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GiftRegistryController extends Controller
{
    use ManagesOwnedEvent;
    use ReturnsToGuestsModal;

    public function index(Request $request, Event $event): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'gift_registry');

        return $this->redirectGuestsModal($event, 'gift-registry');
    }

    public function store(StoreGiftRegistryItemRequest $request, Event $event): RedirectResponse
    {
        $this->requireEventModule($event, 'gift_registry');

        $data = $request->validated();
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $event->giftRegistryItems()->create($data);

        return $this->backToGuestsModal(
            $event,
            'gift-registry',
            'gift_registry_notice',
            __('Gift added to the registry.'),
        );
    }

    public function update(UpdateGiftRegistryItemRequest $request, Event $event, GiftRegistryItem $item): RedirectResponse
    {
        $this->requireEventModule($event, 'gift_registry');
        $this->ownedChild($event, $item);

        $data = $request->validated();
        $data['sort_order'] = (int) ($data['sort_order'] ?? $item->sort_order);

        $claims = $item->claims()->count();
        if ((int) $data['quantity'] < $claims) {
            return back()
                ->withInput()
                ->withErrors(['quantity' => __('Quantity cannot be below the number already reserved (:count).', ['count' => $claims])]);
        }

        $item->update($data);

        return $this->backToGuestsModal(
            $event,
            'gift-registry',
            'gift_registry_notice',
            __('Gift updated.'),
        );
    }

    public function destroy(Request $request, Event $event, GiftRegistryItem $item): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'gift_registry');
        $this->ownedChild($event, $item);

        $item->delete();

        return $this->backToGuestsModal(
            $event,
            'gift-registry',
            'gift_registry_notice',
            __('Gift removed from the registry.'),
        );
    }
}
