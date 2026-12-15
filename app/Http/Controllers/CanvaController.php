<?php

namespace App\Http\Controllers;

use App\Actions\ImportCanvaDesign;
use App\Actions\OpenCanvaEditor;
use App\Actions\StoreCanvaTokens;
use App\Exceptions\CanvaException;
use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Models\Event;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Support\CanvaClient;
use App\Support\CanvaJwt;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class CanvaController extends Controller
{
    use ManagesOwnedEvent;

    public const string OAuthCachePrefix = 'canva.oauth.';

    public function returned(Request $request): View|RedirectResponse
    {
        $next = $this->safeReturnTo($request->query('next'));

        if ($next === null) {
            return redirect()->to($this->appUrl('/'));
        }

        return view('canva.returned', [
            'nextUrl' => $this->appUrl($next),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function connect(Request $request, CanvaClient $canva): RedirectResponse
    {
        if (! $canva->isConfigured()) {
            return $this->failed(__('Canva is not set up yet. Add the Canva app credentials first.'));
        }

        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        $pkce = $canva->pkcePair();
        $state = Str::random(40);

        Cache::put(self::OAuthCachePrefix.$state, [
            'verifier' => $pkce['verifier'],
            'user_id' => $user->id,
            'return_to' => $this->safeReturnTo($request->query('return_to')),
        ], now()->addMinutes(15));

        return redirect()->away($canva->authorizationUrl($pkce['challenge'], $state));
    }

    public function callback(
        Request $request,
        CanvaClient $canva,
        CanvaJwt $jwt,
        StoreCanvaTokens $storeTokens,
        OpenCanvaEditor $openCanva,
        ImportCanvaDesign $import,
    ): RedirectResponse {
        URL::forceRootUrl(rtrim((string) config('app.url'), '/'));

        if ($request->filled('correlation_jwt')) {
            return $this->handleReturn($request, $jwt, $openCanva, $import);
        }

        if ($request->filled('error')) {
            return $this->failed(__('Canva access was cancelled.'));
        }

        $state = (string) $request->query('state', '');
        $oauth = $state !== '' ? Cache::pull(self::OAuthCachePrefix.$state) : null;

        if (! is_array($oauth)
            || ! filled($oauth['verifier'] ?? null)
            || ! filled($oauth['user_id'] ?? null)
            || ! $request->filled('code')
        ) {
            return $this->failed(__('The Canva sign-in could not be completed.'));
        }

        $user = User::query()->find($oauth['user_id']);

        if ($user === null) {
            return $this->failed(__('The Canva sign-in could not be completed.'));
        }

        try {
            $tokens = $canva->exchangeAuthorizationCode(
                (string) $request->query('code'),
                (string) $oauth['verifier'],
            );
            $storeTokens->handle($user, $tokens);
        } catch (CanvaException $exception) {
            Log::warning('Canva OAuth failed.', ['reason' => $exception->getMessage()]);

            return $this->failed($exception->getMessage());
        }

        $returnTo = is_string($oauth['return_to'] ?? null) ? $oauth['return_to'] : null;

        if ($returnTo) {
            return redirect()->to($this->appUrl($returnTo))
                ->with('status', __('Canva is connected. Opening the editor…'));
        }

        return redirect()->to($this->appUrl(route('template-library.index', absolute: false)))
            ->with('status', __('Canva is connected. You can open the editor now.'));
    }

    public function event(Request $request, Event $event, OpenCanvaEditor $openCanva, CanvaClient $canva): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        abort_if($request->user()?->isLead(), 403);

        return $this->openOrConnect(
            $request,
            $canva,
            route('canva.event', $event, absolute: false),
            fn () => $openCanva->forEvent($request->user(), $event),
        );
    }

    public function library(Request $request, OpenCanvaEditor $openCanva, CanvaClient $canva): RedirectResponse
    {
        abort_if($request->user()?->isLead(), 403);

        return $this->openOrConnect(
            $request,
            $canva,
            route('canva.library', absolute: false),
            fn () => $openCanva->forLibrary($request->user()),
        );
    }

    public function admin(Request $request, OpenCanvaEditor $openCanva, CanvaClient $canva): RedirectResponse
    {
        $template = null;

        if ($request->filled('template')) {
            $template = InvitationTemplate::query()->findOrFail($request->query('template'));
        }

        return $this->openOrConnect(
            $request,
            $canva,
            route('admin.canva', array_filter(['template' => $template?->id]), absolute: false),
            fn () => $openCanva->forAdmin($request->user(), $template),
        );
    }

    public function importEvent(Request $request, Event $event, ImportCanvaDesign $import): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        abort_if($request->user()?->isLead(), 403);

        $designId = $event->card_design['canva_design_id'] ?? null;

        if (! is_string($designId) || $designId === '') {
            $event->loadMissing('template');
            $fromTemplate = $event->template?->canva_design_id;
            $designId = is_string($fromTemplate) && $fromTemplate !== '' ? $fromTemplate : null;
        }

        if (! is_string($designId) || $designId === '') {
            return redirect()
                ->route('events.design.edit', $event)
                ->withErrors(['canva' => __('Open Canva and design the card first, then bring it back.')]);
        }

        try {
            $import->intoEvent($request->user(), $event, $designId);
        } catch (CanvaException $exception) {
            return redirect()
                ->route('events.design.edit', $event)
                ->withErrors(['canva' => $exception->getMessage()]);
        }

        return redirect()
            ->route('events.design.edit', $event)
            ->with('status', __('Your Canva card is on this invitation now.'));
    }

    public function importLibrary(Request $request, ImportCanvaDesign $import): RedirectResponse
    {
        abort_if($request->user()?->isLead(), 403);

        $designId = $request->user()?->canva_design_id;

        if (! is_string($designId) || $designId === '') {
            return redirect()
                ->route('template-library.index')
                ->withErrors(['canva' => __('Open Canva and design the card first, then bring it back.')]);
        }

        try {
            $import->intoLibrary($request->user(), $designId);
        } catch (CanvaException $exception) {
            return redirect()
                ->route('template-library.index')
                ->withErrors(['canva' => $exception->getMessage()]);
        }

        return redirect()
            ->route('template-library.canva.create')
            ->with('status', __('Artwork is ready. Give the card a name and category to keep it in your templates.'));
    }

    public function importAdmin(Request $request, ImportCanvaDesign $import): RedirectResponse
    {
        $template = null;

        if ($request->filled('template')) {
            $template = InvitationTemplate::query()->findOrFail($request->query('template'));
        }

        $designId = $template?->canva_design_id ?? Cache::get('canva.pending_admin_design.'.$request->user()?->id);

        if (! is_string($designId) || $designId === '') {
            return redirect()
                ->route('admin.templates.index')
                ->withErrors(['canva' => __('Open Canva and design the card first, then bring it back.')]);
        }

        try {
            $path = $import->intoTemplate($request->user(), $template, $designId);
        } catch (CanvaException $exception) {
            return redirect()
                ->route('admin.templates.index')
                ->withErrors(['canva' => $exception->getMessage()]);
        }

        if ($template instanceof InvitationTemplate) {
            return redirect()
                ->route('admin.templates.index')
                ->with('status', __('The Canva artwork was saved on :name.', ['name' => $template->name]));
        }

        Cache::put('canva.pending_template.'.$request->user()->id, [
            'background_path' => $path,
            'design_id' => $designId,
        ], now()->addHour());

        return redirect()
            ->route('admin.templates.canva.create')
            ->with('status', __('Artwork is ready. Review it, then save it as a card template.'));
    }

    private function handleReturn(
        Request $request,
        CanvaJwt $jwt,
        OpenCanvaEditor $openCanva,
        ImportCanvaDesign $import,
    ): RedirectResponse {
        try {
            $claims = $jwt->verifyReturnToken((string) $request->query('correlation_jwt'));
            $context = $openCanva->pullContext($claims['correlation_state']);

            if ($context === null) {
                throw CanvaException::requestFailed(__('That Canva editing session has expired.'));
            }

            $user = User::query()->find($context['user_id'] ?? 0);

            if ($user === null) {
                throw CanvaException::requestFailed(__('Sign in again to finish bringing the Canva card back.'));
            }

            $import->ensureOwned($user, $context);
            $designId = (string) ($context['design_id'] ?? $claims['design_id']);

            return match ($context['context'] ?? '') {
                'event' => $this->finishEvent($import, $user, $context, $designId),
                'library' => $this->finishLibrary($import, $user, $designId),
                'admin_template' => $this->finishAdmin($import, $user, $context, $designId),
                default => throw CanvaException::requestFailed(),
            };
        } catch (CanvaException $exception) {
            Log::warning('Canva return failed.', ['reason' => $exception->getMessage()]);

            return $this->failed($exception->getMessage());
        }
    }

    /**
     * @param  array{event_id?: int}  $context
     */
    private function finishEvent(ImportCanvaDesign $import, User $user, array $context, string $designId): RedirectResponse
    {
        $event = Event::query()->findOrFail($context['event_id'] ?? 0);

        abort_unless((int) $event->user_id === (int) $user->id, 404);

        $import->intoEvent($user, $event, $designId);

        return $this->returnFromPopup(
            route('events.design.edit', $event, absolute: false),
            __('Your Canva card is on this invitation now.'),
        );
    }

    private function finishLibrary(ImportCanvaDesign $import, User $user, string $designId): RedirectResponse
    {
        $import->intoLibrary($user, $designId);

        return $this->returnFromPopup(
            route('template-library.index', absolute: false),
            __('Your Canva card is ready. Open an event design page and it can use this artwork, or start a new event.'),
        );
    }

    /**
     * @param  array{template_id?: int}  $context
     */
    private function finishAdmin(ImportCanvaDesign $import, User $user, array $context, string $designId): RedirectResponse
    {
        $template = filled($context['template_id'] ?? null)
            ? InvitationTemplate::query()->find($context['template_id'])
            : null;

        $path = $import->intoTemplate($user, $template, $designId);

        if ($template instanceof InvitationTemplate) {
            return $this->returnFromPopup(
                route('admin.templates.index', absolute: false),
                __('The Canva artwork was saved on :name.', ['name' => $template->name]),
            );
        }

        Cache::put('canva.pending_template.'.$user->id, [
            'background_path' => $path,
            'design_id' => $designId,
        ], now()->addHour());

        return $this->returnFromPopup(
            route('admin.templates.canva.create', absolute: false),
            __('Artwork is ready. Review it, then save it as a card template.'),
        );
    }

    private function returnFromPopup(string $nextPath, string $status): RedirectResponse
    {
        return redirect()
            ->to($this->appUrl(route('canva.returned', ['next' => $nextPath], absolute: false)))
            ->with('status', $status);
    }

    /**
     * @param  callable(): string  $open
     */
    private function openOrConnect(Request $request, CanvaClient $canva, string $returnTo, callable $open): RedirectResponse
    {
        if (! $canva->isConfigured()) {
            return $this->failed(__('Canva is not set up yet. Add the Canva app credentials first.'));
        }

        if (! filled($request->user()?->canva_refresh_token) && ! filled($request->user()?->canva_access_token)) {
            return redirect()->route('canva.connect', ['return_to' => $returnTo]);
        }

        try {
            return redirect()->away($open());
        } catch (CanvaException $exception) {
            if (str_contains(mb_strtolower($exception->getMessage()), 'connect')) {
                return redirect()->route('canva.connect', ['return_to' => $returnTo]);
            }

            Log::warning('Canva open failed.', ['reason' => $exception->getMessage()]);

            return $this->failed($exception->getMessage());
        }
    }

    private function safeReturnTo(mixed $returnTo): ?string
    {
        if (! is_string($returnTo) || $returnTo === '' || ! str_starts_with($returnTo, '/')) {
            return null;
        }

        if (str_starts_with($returnTo, '//') || str_contains($returnTo, '://')) {
            return null;
        }

        return $returnTo;
    }

    private function appUrl(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()
            ->to($this->appUrl('/'))
            ->withErrors(['canva' => $message]);
    }
}
