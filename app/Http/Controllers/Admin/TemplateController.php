<?php

namespace App\Http\Controllers\Admin;

use App\CardFont;
use App\CardLayout;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TemplateRequest;
use App\Models\EventCategory;
use App\Models\InvitationTemplate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class TemplateController extends Controller
{
    public function index(Request $request): View
    {
        $category = EventCategory::findBySlug((string) $request->query('category', ''));

        $templateCounts = InvitationTemplate::query()
            ->selectRaw('category, count(*) as aggregate')
            ->groupBy('category')
            ->pluck('aggregate', 'category');

        return view('admin.templates.index', [
            'templates' => InvitationTemplate::query()
                ->withCount('events')
                ->when($category, fn ($query) => $query->where('category', $category->slug))
                ->orderByRaw('case when user_id is null then 1 else 0 end')
                ->orderedForGallery()
                ->paginate(24)
                ->withQueryString(),
            'filterCategories' => EventCategory::catalog()
                ->filter(fn (EventCategory $option) => $option->is_active || $templateCounts->has($option->slug))
                ->values(),
            'categories' => EventCategory::catalog(),
            'defaultCategory' => EventCategory::options()->first()?->slug,
            'templateCounts' => $templateCounts,
            'totalTemplates' => $templateCounts->sum(),
            'category' => $category,
            'fonts' => CardFont::cases(),
            'layouts' => CardLayout::cases(),
        ]);
    }

    public function createFromCanva(Request $request): View|RedirectResponse
    {
        $pending = $this->pendingCanvaArtwork($request);

        if ($pending === null) {
            return redirect()
                ->route('admin.templates.index')
                ->withErrors(['canva' => __('Bring the artwork back from Canva first, then save it as a card template.')]);
        }

        return view('admin.templates.canva-save', [
            'backgroundUrl' => '/storage/'.ltrim(str_replace('\\', '/', $pending['background_path']), '/'),
            'categories' => EventCategory::catalog(),
            'defaultCategory' => EventCategory::options()->first()?->slug,
            'fonts' => CardFont::cases(),
            'layouts' => CardLayout::cases(),
        ]);
    }

    public function storeFromCanva(TemplateRequest $request): RedirectResponse
    {
        $pending = $this->pendingCanvaArtwork($request);

        if ($pending === null) {
            return redirect()
                ->route('admin.templates.index')
                ->withErrors(['canva' => __('Bring the artwork back from Canva first, then save it as a card template.')]);
        }

        Cache::forget('canva.pending_template.'.$request->user()?->id);

        InvitationTemplate::query()->create([
            ...$request->templateAttributes(),
            'background_path' => $pending['background_path'],
            'canva_design_id' => $pending['design_id'],
        ]);

        return redirect()
            ->route('admin.templates.index')
            ->with('status', __('Card template saved.'));
    }

    public function store(TemplateRequest $request): RedirectResponse
    {
        $canvaDesignId = null;
        $background = $request->file('background')?->store('card-backgrounds/templates', 'public');

        if ($background === null) {
            [$background, $canvaDesignId] = $this->takeCanvaBackground($request);
        }

        InvitationTemplate::query()->create([
            ...$request->templateAttributes(),
            'background_path' => $background,
            'canva_design_id' => is_string($canvaDesignId) ? $canvaDesignId : null,
        ]);

        return redirect()
            ->route('admin.templates.index')
            ->with('status', __('Card template saved.'));
    }

    public function update(TemplateRequest $request, InvitationTemplate $template): RedirectResponse
    {
        $attributes = $request->templateAttributes();

        if ($request->hasFile('background') || $request->boolean('remove_background')) {
            if ($template->background_path) {
                Storage::disk('public')->delete($template->background_path);
            }

            $attributes['background_path'] = $request->file('background')?->store('card-backgrounds/templates', 'public');
        } else {
            [$canvaBackground, $canvaDesignId] = $this->takeCanvaBackground($request);

            if ($canvaBackground !== null) {
                if ($template->background_path) {
                    Storage::disk('public')->delete($template->background_path);
                }

                $attributes['background_path'] = $canvaBackground;
                $attributes['canva_design_id'] = $canvaDesignId;
            }
        }

        $wasHostCard = $template->isHostCard();

        if ($wasHostCard) {
            $attributes['user_id'] = null;
        }

        $template->update($attributes);

        return redirect()
            ->route('admin.templates.index')
            ->with('status', $wasHostCard
                ? __('Host Canva card published to the shared catalog.')
                : __('Card template updated.'));
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function takeCanvaBackground(Request $request): array
    {
        if (! $request->boolean('use_canva_background')) {
            return [null, null];
        }

        $pending = $this->pendingCanvaArtwork($request);

        if ($pending === null) {
            return [null, null];
        }

        Cache::forget('canva.pending_template.'.$request->user()?->id);

        return [$pending['background_path'], $pending['design_id']];
    }

    /**
     * @return array{background_path: string, design_id: ?string}|null
     */
    private function pendingCanvaArtwork(Request $request): ?array
    {
        $pending = Cache::get('canva.pending_template.'.$request->user()?->id);
        $path = is_array($pending) ? ($pending['background_path'] ?? null) : null;
        $designId = is_array($pending) ? ($pending['design_id'] ?? null) : null;

        if (! is_string($path) || $path === '' || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return [
            'background_path' => $path,
            'design_id' => is_string($designId) ? $designId : null,
        ];
    }

    public function destroy(InvitationTemplate $template): RedirectResponse
    {
        if ($template->background_path) {
            Storage::disk('public')->delete($template->background_path);
        }

        $template->delete();

        return redirect()
            ->route('admin.templates.index')
            ->with('status', __('Card template deleted. Events that used it keep their details with the default design.'));
    }
}
