@php
    $draftGuestsRaw = $previous('draft_guests', '[]');
    if (is_array($draftGuestsRaw)) {
        $draftGuestsRaw = json_encode($draftGuestsRaw);
    }
@endphp

<h3 class="h6 mb-3">{{ __('Guests') }}</h3>
<p class="small text-body mb-3">{{ __('Add a few guests now (mark VIP when needed), or continue and finish the list after the event is saved. Full CSV import and VIP filters stay on the event page.') }}</p>

<input type="hidden" name="draft_guests" value="{{ $draftGuestsRaw }}" data-draft-guests data-draft-field>

<div class="border rounded p-3 mb-3" data-draft-guest-form>
    <div class="row g-2">
        <div class="col-md-5">
            <label class="form-label" for="{{ $inputId('draft_guest_name') }}">{{ __('Name') }}</label>
            <input type="text" class="form-control" id="{{ $inputId('draft_guest_name') }}" data-draft-guest-name maxlength="120" autocomplete="off">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="{{ $inputId('draft_guest_phone') }}">{{ __('Phone') }}</label>
            <input type="text" class="form-control" id="{{ $inputId('draft_guest_phone') }}" data-draft-guest-phone maxlength="30" autocomplete="off">
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="{{ $inputId('draft_guest_vip') }}" data-draft-guest-vip>
                <label class="form-check-label" for="{{ $inputId('draft_guest_vip') }}">{{ __('VIP') }}</label>
            </div>
        </div>
    </div>
    <button type="button" class="btn btn-sm btn-secondary mt-2" data-draft-guest-add><i class="fi fi-rr-user-add me-1" aria-hidden="true"></i>{{ __('Add to list') }}</button>
</div>

<ul class="list-group mb-2" data-draft-guest-list></ul>
<p class="small text-body-secondary mb-0" data-draft-guest-empty>{{ __('No guests added yet.') }}</p>

@once
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-draft-guests]').forEach((input) => {
                const root = input.closest('form') || input.parentElement;
                const list = root.querySelector('[data-draft-guest-list]');
                const empty = root.querySelector('[data-draft-guest-empty]');
                const nameInput = root.querySelector('[data-draft-guest-name]');
                const phoneInput = root.querySelector('[data-draft-guest-phone]');
                const vipInput = root.querySelector('[data-draft-guest-vip]');
                const addButton = root.querySelector('[data-draft-guest-add]');

                const readGuests = () => {
                    try {
                        const parsed = JSON.parse(input.value || '[]');
                        return Array.isArray(parsed) ? parsed : [];
                    } catch (error) {
                        return [];
                    }
                };

                const writeGuests = (guests) => {
                    input.value = JSON.stringify(guests);
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    render();
                };

                const render = () => {
                    const guests = readGuests();

                    if (!list) {
                        return;
                    }

                    list.innerHTML = '';
                    guests.forEach((guest, index) => {
                        const item = document.createElement('li');
                        item.className = 'list-group-item d-flex justify-content-between align-items-center gap-2';
                        item.innerHTML = `<span>${guest.name || ''}${guest.phone ? ` · ${guest.phone}` : ''}${guest.is_vip ? ' · VIP' : ''}</span>`;
                        const remove = document.createElement('button');
                        remove.type = 'button';
                        remove.className = 'btn btn-sm btn-light';
                        remove.textContent = '{{ __('Remove') }}';
                        remove.addEventListener('click', () => {
                            const next = readGuests().filter((_, guestIndex) => guestIndex !== index);
                            writeGuests(next);
                        });
                        item.appendChild(remove);
                        list.appendChild(item);
                    });

                    if (empty) {
                        empty.hidden = guests.length > 0;
                    }
                };

                addButton?.addEventListener('click', () => {
                    const name = (nameInput?.value || '').trim();

                    if (!name) {
                        nameInput?.focus();
                        return;
                    }

                    const guests = readGuests();
                    guests.push({
                        name,
                        phone: (phoneInput?.value || '').trim() || null,
                        is_vip: Boolean(vipInput?.checked),
                    });
                    writeGuests(guests);

                    if (nameInput) {
                        nameInput.value = '';
                    }
                    if (phoneInput) {
                        phoneInput.value = '';
                    }
                    if (vipInput) {
                        vipInput.checked = false;
                    }
                    nameInput?.focus();
                });

                render();
            });
        });
    </script>
@endonce
