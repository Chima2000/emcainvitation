<?php

namespace App\Http\Controllers;

use App\CardFont;
use App\CardLayout;
use App\Http\Requests\SaveHostCanvaCardRequest;
use App\Http\Requests\UpdateHostCanvaCardRequest;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\InvitationTemplate;
use App\Support\CardTextSlots;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TemplateLibraryController extends Controller
{
    public function index(Request $request): View
    {
        $category = EventCategory::findBySlug((string) $request->query('category', ''));
        $user = $request->user();
        $forEvent = $this->eventForPicker($request);
        $mineOnly = $request->boolean('mine');

        $templates = InvitationTemplate::query()
            ->visibleToHost($user)
            ->when($mineOnly, fn ($query) => $query->where('user_id', $user?->id))
            ->when($category, fn ($query) => $query->where('category', $category->slug))
            ->matchingSearch($request->string('q')->toString())
            ->orderedForGallery()
            ->get();

        return view('templates.library', [
            'templates' => $templates,
            'categories' => EventCategory::options(),
            'activeCategory' => $category,
            'search' => trim($request->string('q')->toString()),
            'pendingCanva' => filled($user?->canva_background_path) && Storage::disk('public')->exists((string) $user->canva_background_path),
            'forEvent' => $forEvent,
            'mineOnly' => $mineOnly,
        ]);
    }

    public function createCanvaCard(Request $request): View|RedirectResponse
    {
        abort_if($request->user()?->isLead(), 403);

        $path = $request->user()?->canva_background_path;

        if (! is_string($path) || $path === '' || ! Storage::disk('public')->exists($path)) {
            return redirect()
                ->route('template-library.index')
                ->withErrors(['canva' => __('Bring the artwork back from Canva first, then save it as a card.')]);
        }

        return view('templates.canva-save', [
            'backgroundUrl' => '/storage/'.ltrim(str_replace('\\', '/', $path), '/'),
            'categories' => EventCategory::options(),
            'defaultCategory' => EventCategory::options()->first()?->slug,
        ]);
    }

    public function storeCanvaCard(SaveHostCanvaCardRequest $request): RedirectResponse
    {
        $user = $request->user();
        $path = $user?->canva_background_path;

        if ($user === null || ! is_string($path) || $path === '' || ! Storage::disk('public')->exists($path)) {
            return redirect()
                ->route('template-library.index')
                ->withErrors(['canva' => __('Bring the artwork back from Canva first, then save it as a card.')]);
        }

        $storedPath = 'card-backgrounds/hosts/'.$user->id.'/'.basename($path);
        Storage::disk('public')->copy($path, $storedPath);

        $template = InvitationTemplate::query()->create([
            'user_id' => $user->id,
            'name' => $request->validated('name'),
            'category' => $request->validated('category'),
            'price' => 0,
            'host_only' => false,
            'paper' => '#faf7f7',
            'ink' => '#16171a',
            'accent' => '#940000',
            'font' => 'playfair',
            'layout' => 'classic',
            'background_path' => $storedPath,
            'canva_design_id' => $user->canva_design_id,
            'motif' => 'Canva',
            'description' => __('Designed in Canva and saved in your template library.'),
            'default_headline' => null,
            'default_message' => null,
            'text_slots' => CardTextSlots::defaults(),
        ]);

        $user->forceFill([
            'canva_background_path' => null,
        ])->save();

        return redirect()
            ->route('template-library.cards.edit', $template)
            ->with('status', __('Your Canva card is saved under :category. Edit the words and colours here, then use it on an event.', [
                'category' => $template->category?->label() ?? $request->validated('category'),
            ]));
    }

    public function discardCanvaCard(Request $request): RedirectResponse
    {
        abort_if($request->user()?->isLead(), 403);

        $user = $request->user();
        $path = $user?->canva_background_path;

        if (is_string($path) && $path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        $user?->forceFill([
            'canva_background_path' => null,
        ])->save();

        return redirect()
            ->route('template-library.index')
            ->with('status', __('Canva artwork discarded. Nothing was saved to your templates.'));
    }

    public function editCard(Request $request, InvitationTemplate $template): View|RedirectResponse
    {
        $this->ownedHostCard($request, $template);

        $event = $this->eventForPicker($request);

        // Event invitations have one editor. Applying the card opens that page.
        if ($event instanceof Event) {
            if ($event->hasCustomCardDesign()) {
                return redirect()
                    ->route('template-library.index', array_filter([
                        'event' => $event->getRouteKey(),
                        'mine' => $template->isHostCard() ? 1 : null,
                    ]))
                    ->with('status', __('This invitation already has custom design. Use “Use on this invitation” and confirm to replace it.'));
            }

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

        return view('templates.canva-edit', [
            'template' => $template,
            'categories' => EventCategory::options(),
            'fonts' => CardFont::cases(),
            'layouts' => CardLayout::cases(),
            'textSlots' => CardTextSlots::forEditor($template->textSlots()),
            'forEvent' => null,
        ]);
    }

    private function eventForPicker(Request $request): ?Event
    {
        $key = trim((string) $request->query('event', ''));

        if ($key === '' || $request->user() === null) {
            return null;
        }

        $event = Event::query()
            ->where(function ($query) use ($key): void {
                $query->where('public_id', $key);

                if (ctype_digit($key)) {
                    $query->orWhere('id', (int) $key);
                }
            })
            ->first();

        if (! $event instanceof Event || (int) $event->user_id !== (int) $request->user()->id) {
            return null;
        }

        return $event;
    }

    public function updateCard(UpdateHostCanvaCardRequest $request, InvitationTemplate $template): RedirectResponse
    {
        $template->update([
            'name' => $request->validated('name'),
            'category' => $request->validated('category'),
            'default_headline' => $request->validated('default_headline'),
            'default_message' => $request->validated('default_message'),
            'paper' => strtolower($request->validated('paper')),
            'ink' => strtolower($request->validated('ink')),
            'accent' => strtolower($request->validated('accent')),
            'font' => $request->validated('font'),
            'layout' => $request->validated('layout'),
            'text_slots' => $request->validated('text_slots'),
        ]);

        return redirect()
            ->route('template-library.cards.edit', $template)
            ->with('status', __('Card wording and colours saved. Use this card on an event when you are ready.'));
    }

    public function destroyCard(Request $request, InvitationTemplate $template): RedirectResponse
    {
        $this->ownedHostCard($request, $template);

        $category = $template->category?->slug;

        if (filled($template->background_path)) {
            Storage::disk('public')->delete($template->background_path);
        }

        $template->delete();

        return redirect()
            ->route('template-library.index', array_filter(['category' => $category]))
            ->with('status', __('Canva card deleted. Events that used it keep their details with the default design.'));
    }

    private function ownedHostCard(Request $request, InvitationTemplate $template): void
    {
        abort_if($request->user()?->isLead(), 403);

        abort_unless(
            $template->isHostCard() && (int) $template->user_id === (int) $request->user()?->id,
            404,
        );
    }
}
