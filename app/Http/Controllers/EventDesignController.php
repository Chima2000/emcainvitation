<?php

namespace App\Http\Controllers;

use App\CardFont;
use App\CardLayout;
use App\EventStatus;
use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Requests\UpdateEventDesignRequest;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\InvitationTemplate;
use App\Support\CardTextSlots;
use App\Support\EventModules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EventDesignController extends Controller
{
    use ManagesOwnedEvent;

    public function edit(Request $request, Event $event): View
    {
        $this->ownedEvent($request, $event);

        $event->load('template');

        $design = $event->cardDesign();
        $textSlots = CardTextSlots::forEditor(
            is_array($design['text_slots'] ?? null) ? $design['text_slots'] : null
        );
        $design['text_slots'] = $textSlots;

        return view('events.design', [
            'event' => $event,
            'design' => $design,
            'textSlots' => $textSlots,
            'custom' => $event->card_design ?? [],
            'templates' => InvitationTemplate::query()
                ->visibleToHost($request->user())
                ->orderedForGallery()
                ->get()
                ->sortBy(fn (InvitationTemplate $template): int => $template->isHostCard() ? 0 : 1)
                ->values(),
            'types' => EventCategory::options(),
            'fonts' => CardFont::cases(),
            'layouts' => CardLayout::cases(),
            'defaultDesign' => InvitationTemplate::defaultDesign(),
        ]);
    }

    public function update(UpdateEventDesignRequest $request, Event $event): RedirectResponse
    {
        $template = InvitationTemplate::query()->find($request->validated('invitation_template_id'));

        $eventAttributes = [
            ...$request->safe()->only([
                'title',
                'type',
                'host_name',
                'host_name_is_organization',
                'partner_name',
                'kicker',
                'headline',
                'invite_line',
                'guest_title_line',
                'message',
                'closing_line',
                'contact_line',
                'venue',
                'event_date',
                'dress_code',
                'bride_name',
                'groom_name',
                'bride_family',
                'groom_family',
                'ceremony_place',
                'reception_venue',
                'reception_time',
                'arrive_by',
                'dress_code_colors',
            ]),
            'invitation_template_id' => $template instanceof InvitationTemplate ? $template->id : null,
            'is_public' => $request->boolean('is_public'),
            'enabled_modules' => EventModules::fromRequest($request->input('enabled_modules')),
            'status' => $event->statusForHostSave(
                $request->input('intent', 'draft') === 'submit' ? 'submit' : 'draft'
            ),
        ];

        if ($eventAttributes['status'] !== EventStatus::Published) {
            $eventAttributes['admin_verified_at'] = null;
            $eventAttributes['admin_verified_by'] = null;
        }

        if ($request->user()->isLead()) {
            $eventAttributes['is_public'] = false;
            $eventAttributes['status'] = EventStatus::Draft;
            $eventAttributes['admin_verified_at'] = null;
            $eventAttributes['admin_verified_by'] = null;
            $eventAttributes['invitation_template_id'] = $template instanceof InvitationTemplate && ! $template->host_only
                ? $template->id
                : null;

            $event->update($eventAttributes);

            return redirect()
                ->route('events.design.edit', $event)
                ->with('status', __('Invitation saved. Custom colours, fonts and your own picture open after you become a host.'));
        }

        $base = $template?->design() ?? InvitationTemplate::defaultDesign();
        $previous = $event->card_design ?? [];

        $custom = [];

        foreach (['paper', 'ink', 'accent'] as $color) {
            if (strcasecmp($request->validated($color), $base[$color]) !== 0) {
                $custom[$color] = strtolower($request->validated($color));
            }
        }

        if ($request->validated('font') !== $base['font']->value) {
            $custom['font'] = $request->validated('font');
        }

        if ($request->validated('layout') !== $base['layout']->value) {
            $custom['layout'] = $request->validated('layout');
        }

        $backgroundPath = $previous['background_path'] ?? null;

        if ($request->hasFile('background') || $request->boolean('remove_background')) {
            if ($backgroundPath) {
                Storage::disk('public')->delete($backgroundPath);
            }

            $backgroundPath = $request->hasFile('background')
                ? $request->file('background')->store('card-backgrounds/events', 'public')
                : null;
        }

        if ($backgroundPath) {
            $custom['background_path'] = $backgroundPath;
        }

        if ($request->boolean('hide_template_background')) {
            $custom['hide_background'] = true;
        }

        $portraitPath = $previous['portrait_path'] ?? null;

        if ($request->hasFile('portrait') || $request->boolean('remove_portrait')) {
            if (is_string($portraitPath) && $portraitPath !== '') {
                Storage::disk('public')->delete($portraitPath);
            }

            $portraitPath = $request->hasFile('portrait')
                ? $request->file('portrait')->store('card-portraits/events', 'public')
                : null;
        }

        if ($portraitPath) {
            $custom['portrait_path'] = $portraitPath;
        }

        if ($backgroundPath && filled($previous['canva_design_id'] ?? null)) {
            $custom['canva_design_id'] = $previous['canva_design_id'];
        }

        $textSlots = $request->validated('text_slots');

        if (is_array($textSlots) && $textSlots !== []) {
            $custom['text_slots'] = $textSlots;
        }

        $event->update([
            ...$eventAttributes,
            'card_design' => $custom === [] ? null : $custom,
        ]);

        return redirect()
            ->route('events.design.edit', $event)
            ->with('status', __('Invitation saved. Guests see the new look straight away.'));
    }

    public function useTemplate(Request $request, Event $event): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        abort_if($request->user()?->isLead(), 403);

        $validated = $request->validate([
            'invitation_template_id' => ['required', 'integer'],
        ]);

        $template = InvitationTemplate::query()
            ->visibleToHost($request->user())
            ->whereKey($validated['invitation_template_id'])
            ->firstOrFail();

        $previous = $event->card_design ?? [];

        if (filled($previous['background_path'] ?? null)) {
            Storage::disk('public')->delete($previous['background_path']);
        }

        $event->update([
            'invitation_template_id' => $template->id,
            'card_design' => [
                'text_slots' => CardTextSlots::forEditor($template->textSlots()),
            ],
        ]);

        return redirect()
            ->route('events.design.edit', $event)
            ->with('status', __('This card is on the invitation now. Drag text on the preview to finish the layout.'));
    }

    public function applyCanvaBackground(Request $request, Event $event): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        abort_if($request->user()?->isLead(), 403);

        $source = $request->user()?->canva_background_path;

        if (! is_string($source) || $source === '' || ! Storage::disk('public')->exists($source)) {
            return redirect()
                ->route('events.design.edit', $event)
                ->withErrors(['canva' => __('Design a card in Canva first, then bring it here.')]);
        }

        $custom = $event->card_design ?? [];

        if (filled($custom['background_path'] ?? null)) {
            Storage::disk('public')->delete($custom['background_path']);
        }

        $path = 'card-backgrounds/events/'.basename($source);
        Storage::disk('public')->copy($source, $path);

        $custom['background_path'] = $path;
        unset($custom['hide_background']);

        $event->update(['card_design' => $custom]);

        return redirect()
            ->route('events.design.edit', $event)
            ->with('status', __('Your Canva card is on this invitation now.'));
    }
}
