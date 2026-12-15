<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventCategoryController as AdminEventCategoryController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\MessageController as AdminMessageController;
use App\Http\Controllers\Admin\PackageController as AdminPackageController;
use App\Http\Controllers\Admin\PricingController as AdminPricingController;
use App\Http\Controllers\Admin\SearchController as AdminSearchController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\Admin\TemplateController as AdminTemplateController;
use App\Http\Controllers\Admin\TopUpController as AdminTopUpController;
use App\Http\Controllers\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\WalletAdjustmentController as AdminWalletAdjustmentController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\PhoneVerificationController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Auth\SignupProfileController;
use App\Http\Controllers\Auth\SignupSubscriptionController;
use App\Http\Controllers\BecomeHostController;
use App\Http\Controllers\BudgetItemController;
use App\Http\Controllers\CanvaController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoRequestController;
use App\Http\Controllers\DoorController;
use App\Http\Controllers\EventCommitteeController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventDesignController;
use App\Http\Controllers\EventPackageController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\EventSettingsController;
use App\Http\Controllers\EventTaskController;
use App\Http\Controllers\GiftRegistryController;
use App\Http\Controllers\GuestbookController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\GuestGalaController;
use App\Http\Controllers\GuestGroupController;
use App\Http\Controllers\GuestPledgeClaimController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\InvitationGalaPhotoController;
use App\Http\Controllers\InvitationGiftRegistryController;
use App\Http\Controllers\InvitationGuestbookController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\LocationLookupController;
use App\Http\Controllers\MessageReportController;
use App\Http\Controllers\OutboundMessageController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentIntentController;
use App\Http\Controllers\PledgeController;
use App\Http\Controllers\PledgeTierController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SeatingController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\TemplateLibraryController;
use App\Http\Controllers\TrialController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::post('/locale/{locale}', [LocaleController::class, 'update'])->name('locale.update');
Route::redirect('/assets/{path}', '/admin/assets/{path}', 301)->where('path', '.*');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/features', [PageController::class, 'features'])->name('features');
Route::get('/pricing', [PageController::class, 'pricing'])->name('pricing');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
Route::get('/upcoming', [EventController::class, 'upcoming'])->name('events.upcoming');
Route::post('/demos', [DemoRequestController::class, 'store'])->middleware('throttle:6,1')->name('demos.store');

Route::prefix('locations')->name('locations.')->group(function (): void {
    Route::get('countries', [LocationLookupController::class, 'countries'])->name('countries');
    Route::get('regions', [LocationLookupController::class, 'regions'])->name('regions');
    Route::get('districts', [LocationLookupController::class, 'districts'])->name('districts');
    Route::get('wards', [LocationLookupController::class, 'wards'])->name('wards');
    Route::get('streets', [LocationLookupController::class, 'streets'])->name('streets');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/register/verify', [PhoneVerificationController::class, 'show'])->name('register.verify');
    Route::post('/register/verify', [PhoneVerificationController::class, 'store'])->middleware('throttle:10,1');
    Route::post('/register/verify/resend', [PhoneVerificationController::class, 'resend'])->middleware('throttle:6,1')->name('register.verify.resend');
    Route::get('/register/profile', [SignupProfileController::class, 'edit'])->name('register.profile');
    Route::put('/register/profile', [SignupProfileController::class, 'update'])->name('register.profile.update');
    Route::get('/register/subscription', [SignupSubscriptionController::class, 'show'])->name('register.subscription');
    Route::post('/register/subscription/payment', [SignupSubscriptionController::class, 'payment'])->middleware('throttle:10,1')->name('register.subscription.payment');
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store']);
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:6,1')->name('password.sms');
    Route::get('/reset-password', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});

Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/become-a-host', [BecomeHostController::class, 'create'])->name('become-host.create');
    Route::post('/become-a-host', [BecomeHostController::class, 'store'])->middleware('throttle:6,1')->name('become-host.store');
    Route::get('/become-a-host/verify', [BecomeHostController::class, 'verify'])->name('become-host.verify');
    Route::post('/become-a-host/verify', [BecomeHostController::class, 'confirm'])->middleware('throttle:10,1')->name('become-host.verify.store');
    Route::post('/become-a-host/verify/resend', [BecomeHostController::class, 'resend'])->middleware('throttle:6,1')->name('become-host.verify.resend');
});

Route::get('/trial/{demoRequest}', [TrialController::class, 'show'])->middleware('signed')->name('trials.show');
Route::post('/trial/{demoRequest}', [TrialController::class, 'store'])->middleware('signed')->name('trials.store');

Route::get('/i/{token}', [InvitationController::class, 'show'])->name('invitations.show');
Route::get('/door/{token}', [DoorController::class, 'show'])->name('doors.show');
Route::post('/door/{token}/otp', [DoorController::class, 'sendCode'])->middleware('throttle:5,1')->name('doors.otp.send');
Route::post('/door/{token}/otp/verify', [DoorController::class, 'verifyCode'])->middleware('throttle:10,1')->name('doors.otp.verify');
Route::post('/door/{token}', [DoorController::class, 'store'])->middleware('throttle:30,1')->name('doors.store');
Route::post('/i/{token}', [InvitationController::class, 'rsvp'])->middleware('throttle:invitations-rsvp')->name('invitations.rsvp');
Route::post('/i/{token}/gala-photos', [InvitationGalaPhotoController::class, 'store'])
    ->middleware('throttle:invitations-gala')
    ->name('invitations.gala.store');
Route::post('/i/{token}/guestbook', [InvitationGuestbookController::class, 'store'])
    ->middleware('throttle:invitations-guestbook')
    ->name('invitations.guestbook.store');
Route::post('/i/{token}/gift-registry/{item}/claim', [InvitationGiftRegistryController::class, 'claim'])
    ->middleware('throttle:invitations-guestbook')
    ->name('invitations.gift-registry.claim');
Route::post('/payments/webhook', [PaymentIntentController::class, 'webhook'])->middleware('throttle:60,1')->name('payments.webhook');
Route::get('/join/{token}', [EventRegistrationController::class, 'show'])->name('events.register.show');
Route::post('/join/{token}', [EventRegistrationController::class, 'store'])->middleware('throttle:20,1')->name('events.register.store');
Route::get('/claim/{claimToken}', [GuestPledgeClaimController::class, 'show'])->name('events.pledge-claim.show');
Route::post('/claim/{claimToken}/paid', [GuestPledgeClaimController::class, 'reportPaid'])
    ->middleware('throttle:20,1')
    ->name('events.pledge-claim.paid');

Route::get('/auth/canva/callback', [CanvaController::class, 'callback'])->name('canva.callback');

Route::middleware('auth')->group(function (): void {
    Route::get('/canva/connect', [CanvaController::class, 'connect'])->name('canva.connect');
    Route::get('/canva/returned', [CanvaController::class, 'returned'])->name('canva.returned');

    Route::middleware('super-admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('search', AdminSearchController::class)->name('search');

        Route::get('leads', [AdminUserController::class, 'index'])->name('leads.index');
        Route::get('users/create', static fn () => abort(404));
        Route::resource('users', AdminUserController::class)->except(['create']);
        Route::post('users/{user}/wallet', [AdminWalletAdjustmentController::class, 'store'])->name('users.wallet.store');

        Route::get('events', [AdminEventController::class, 'index'])->name('events.index');
        Route::get('events/{event}', [AdminEventController::class, 'show'])->name('events.show');
        Route::get('messages', [AdminMessageController::class, 'index'])->name('messages.index');

        Route::get('top-ups', [AdminTopUpController::class, 'index'])->name('top-ups.index');
        Route::post('top-ups/{topUp}/approve', [AdminTopUpController::class, 'approve'])->name('top-ups.approve');
        Route::post('top-ups/{topUp}/reject', [AdminTopUpController::class, 'reject'])->name('top-ups.reject');
        Route::get('transactions', [AdminTransactionController::class, 'index'])->name('transactions.index');

        Route::resource('packages', AdminPackageController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('pricing', [AdminPricingController::class, 'edit'])->name('pricing.edit');
        Route::put('pricing', [AdminPricingController::class, 'update'])->name('pricing.update');
        Route::resource('templates', AdminTemplateController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('templates/canva/save', [AdminTemplateController::class, 'createFromCanva'])->name('templates.canva.create');
        Route::post('templates/canva/save', [AdminTemplateController::class, 'storeFromCanva'])->name('templates.canva.store');
        Route::get('canva', [CanvaController::class, 'admin'])->name('canva');
        Route::post('canva/import', [CanvaController::class, 'importAdmin'])->name('canva.import');
        Route::resource('event-categories', AdminEventCategoryController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('subscriptions', [AdminSubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::put('subscriptions', [AdminSubscriptionController::class, 'update'])->name('subscriptions.update');

        Route::get('settings', [AdminSettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [AdminSettingController::class, 'update'])->name('settings.update');
        Route::post('settings/test-sms', [AdminSettingController::class, 'testSms'])->middleware('throttle:6,1')->name('settings.test-sms');
        Route::delete('settings/queue/failed', [AdminSettingController::class, 'flushFailedJobs'])->name('settings.queue-flush');
    });

    Route::get('/demos', [DemoRequestController::class, 'index'])->name('demos.index');
    Route::post('/demos/{demoRequest}/trial', [DemoRequestController::class, 'grant'])->name('demos.trial');
    Route::post('/demos/{demoRequest}/trial/cancel', [DemoRequestController::class, 'cancel'])->name('demos.trial.cancel');
    Route::post('/demos/{demoRequest}/trial/whatsapp', [DemoRequestController::class, 'whatsapp'])->name('demos.trial.whatsapp');
    Route::delete('/demos/{demoRequest}', [DemoRequestController::class, 'destroy'])->name('demos.destroy');

    Route::middleware(['host', 'full-host'])->group(function (): void {
        Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
        Route::post('/subscription', [SubscriptionController::class, 'store'])->name('subscription.store');
        Route::post('/subscription/payment', [SubscriptionController::class, 'payment'])->name('subscription.payment');
    });

    Route::middleware(['host', 'subscribed'])->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/templates', [TemplateLibraryController::class, 'index'])->name('template-library.index');
        Route::get('/dashboard/templates/canva', [CanvaController::class, 'library'])->name('canva.library');
        Route::post('/dashboard/templates/canva/import', [CanvaController::class, 'importLibrary'])->name('canva.library.import');
        Route::get('/dashboard/templates/canva/save', [TemplateLibraryController::class, 'createCanvaCard'])->name('template-library.canva.create');
        Route::post('/dashboard/templates/canva/save', [TemplateLibraryController::class, 'storeCanvaCard'])->name('template-library.canva.store');
        Route::delete('/dashboard/templates/canva/save', [TemplateLibraryController::class, 'discardCanvaCard'])->name('template-library.canva.discard');
        Route::get('/dashboard/templates/cards/{template}/edit', [TemplateLibraryController::class, 'editCard'])->name('template-library.cards.edit');
        Route::put('/dashboard/templates/cards/{template}', [TemplateLibraryController::class, 'updateCard'])->name('template-library.cards.update');
        Route::delete('/dashboard/templates/cards/{template}', [TemplateLibraryController::class, 'destroyCard'])->name('template-library.cards.destroy');
        Route::resource('events', EventController::class);
        Route::get('events/{event}/design', [EventDesignController::class, 'edit'])->name('events.design.edit');
        Route::put('events/{event}/design', [EventDesignController::class, 'update'])->name('events.design.update');
        Route::post('events/{event}/design/use-template', [EventDesignController::class, 'useTemplate'])->name('events.design.use-template');
        Route::post('events/{event}/design/canva-background', [EventDesignController::class, 'applyCanvaBackground'])->name('events.design.canva-background');
        Route::get('events/{event}/canva', [CanvaController::class, 'event'])->middleware('full-host')->name('canva.event');
        Route::post('events/{event}/canva/import', [CanvaController::class, 'importEvent'])->middleware('full-host')->name('canva.event.import');

        Route::get('events/{event}/guests', [GuestController::class, 'index'])->name('events.guests.index');
        Route::post('events/{event}/guests/import', [GuestController::class, 'import'])->name('events.guests.import');
        Route::get('events/{event}/guests/import-template', [GuestController::class, 'template'])->name('events.guests.template');
        Route::get('events/{event}/guests/{guest}/edit', [GuestController::class, 'edit'])->name('events.guests.edit');
        Route::get('events/{event}/door', [CheckInController::class, 'index'])->name('events.door');
        Route::get('events/{event}/messages', [OutboundMessageController::class, 'index'])->name('events.messages.index');
        Route::get('events/{event}/settings', [EventSettingsController::class, 'show'])->name('events.settings');
        Route::put('events/{event}/settings', [EventSettingsController::class, 'update'])->name('events.settings.update');
        Route::get('events/{event}/analytics', [EventController::class, 'analytics'])->name('events.analytics');
        Route::get('events/{event}/billing', [EventController::class, 'billing'])->name('events.billing');
        Route::get('events/{event}/committees', [EventCommitteeController::class, 'index'])->name('events.committees.index');
        Route::get('events/{event}/pledges', [PledgeController::class, 'index'])->name('events.pledges.index');
        Route::get('events/{event}/budget', [BudgetItemController::class, 'index'])->name('events.budget.index');
        Route::get('events/{event}/seating', [SeatingController::class, 'index'])->name('events.seating.index');
        Route::get('events/{event}/seating/print', [SeatingController::class, 'print'])->name('events.seating.print');
        Route::put('events/{event}/seating/guests/{guest}', [SeatingController::class, 'assign'])->name('events.seating.assign');
        Route::post('events/{event}/seating/rename', [SeatingController::class, 'rename'])->name('events.seating.rename');
        Route::get('events/{event}/guest-gala', [GuestGalaController::class, 'index'])->name('events.guest-gala.index');
        Route::delete('events/{event}/guest-gala/{photo}', [GuestGalaController::class, 'destroy'])->name('events.guest-gala.destroy');
        Route::get('events/{event}/guestbook', [GuestbookController::class, 'index'])->name('events.guestbook.index');
        Route::delete('events/{event}/guestbook/{wish}', [GuestbookController::class, 'destroy'])->name('events.guestbook.destroy');
        Route::get('events/{event}/gift-registry', [GiftRegistryController::class, 'index'])->name('events.gift-registry.index');
        Route::post('events/{event}/gift-registry', [GiftRegistryController::class, 'store'])->name('events.gift-registry.store');
        Route::patch('events/{event}/gift-registry/{item}', [GiftRegistryController::class, 'update'])->name('events.gift-registry.update');
        Route::delete('events/{event}/gift-registry/{item}', [GiftRegistryController::class, 'destroy'])->name('events.gift-registry.destroy');
        Route::get('events/{event}/tasks', [EventTaskController::class, 'index'])->name('events.tasks.index');
        Route::get('events/{event}/vendors', [VendorController::class, 'index'])->name('events.vendors.index');
        Route::post('events/{event}/registration/rotate', [EventController::class, 'rotateRegistration'])->name('events.registration.rotate');
        Route::get('events/{event}/rsvp/export', [EventController::class, 'exportRsvp'])->name('events.rsvp.export');
        Route::post('events/{event}/status', [EventSettingsController::class, 'updateStatus'])->name('events.status.update');
        Route::post('events/{event}/schedule-notice/dismiss', [EventSettingsController::class, 'dismissScheduleNotice'])->name('events.schedule-notice.dismiss');
        Route::get('contacts', [ContactController::class, 'index'])->name('contacts.index');
        Route::post('contacts', [ContactController::class, 'store'])->name('contacts.store');
        Route::post('contacts/import', [ContactController::class, 'import'])->name('contacts.import');
        Route::get('contacts/import-template', [ContactController::class, 'template'])->name('contacts.template');
        Route::delete('contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');

        Route::post('events/{event}/groups', [GuestGroupController::class, 'store'])->name('events.groups.store');
        Route::delete('events/{event}/groups/{group}', [GuestGroupController::class, 'destroy'])->name('events.groups.destroy');

        Route::post('events/{event}/guests', [GuestController::class, 'store'])->name('events.guests.store');
        Route::put('events/{event}/guests/{guest}', [GuestController::class, 'update'])->name('events.guests.update');
        Route::post('events/{event}/guests/{guest}/regenerate-token', [GuestController::class, 'regenerateToken'])->name('events.guests.regenerate-token');
        Route::delete('events/{event}/guests/{guest}', [GuestController::class, 'destroy'])->name('events.guests.destroy');

        Route::post('events/{event}/committees', [EventCommitteeController::class, 'store'])->name('events.committees.store');
        Route::post('events/{event}/committees/{committee}/guests', [EventCommitteeController::class, 'addGuests'])->name('events.committees.guests.store');
        Route::put('events/{event}/committees/{committee}', [EventCommitteeController::class, 'update'])->name('events.committees.update');
        Route::delete('events/{event}/committees/{committee}', [EventCommitteeController::class, 'destroy'])->name('events.committees.destroy');
        Route::post('events/{event}/committee-meetings', [EventCommitteeController::class, 'storeMeeting'])->name('events.committee-meetings.store');
        Route::put('events/{event}/committee-meetings/{meeting}', [EventCommitteeController::class, 'updateMeeting'])->name('events.committee-meetings.update');
        Route::delete('events/{event}/committee-meetings/{meeting}', [EventCommitteeController::class, 'destroyMeeting'])->name('events.committee-meetings.destroy');

        Route::post('events/{event}/pledges', [PledgeController::class, 'store'])->name('events.pledges.store');
        Route::patch('events/{event}/pledges/{pledge}', [PledgeController::class, 'update'])->name('events.pledges.update');
        Route::delete('events/{event}/pledges/{pledge}', [PledgeController::class, 'destroy'])->name('events.pledges.destroy');
        Route::put('events/{event}/contribution-accounts', [PledgeController::class, 'updateAccounts'])->name('events.contribution-accounts.update');
        Route::post('events/{event}/pledge-tiers', [PledgeTierController::class, 'store'])->name('events.pledge-tiers.store');
        Route::delete('events/{event}/pledge-tiers/{pledgeTier}', [PledgeTierController::class, 'destroy'])->name('events.pledge-tiers.destroy');

        Route::post('events/{event}/budget-items', [BudgetItemController::class, 'store'])->name('events.budget-items.store');
        Route::put('events/{event}/budget-items/{budgetItem}', [BudgetItemController::class, 'update'])->name('events.budget-items.update');
        Route::delete('events/{event}/budget-items/{budgetItem}', [BudgetItemController::class, 'destroy'])->name('events.budget-items.destroy');

        Route::post('events/{event}/tasks', [EventTaskController::class, 'store'])->name('events.tasks.store');
        Route::patch('events/{event}/tasks/{task}', [EventTaskController::class, 'update'])->name('events.tasks.update');
        Route::delete('events/{event}/tasks/{task}', [EventTaskController::class, 'destroy'])->name('events.tasks.destroy');

        Route::post('events/{event}/vendors', [VendorController::class, 'store'])->name('events.vendors.store');
        Route::patch('events/{event}/vendors/{vendor}', [VendorController::class, 'update'])->name('events.vendors.update');
        Route::delete('events/{event}/vendors/{vendor}', [VendorController::class, 'destroy'])->name('events.vendors.destroy');

        Route::middleware('full-host')->group(function (): void {
            Route::get('/check-in/{token}', [CheckInController::class, 'scan'])->name('check-ins.scan');

            Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
            Route::post('/wallet/top-ups', [WalletController::class, 'store'])->name('wallet.top-ups.store');
            Route::get('/payments/intents/{reference}/simulate', [PaymentIntentController::class, 'simulate'])->name('payments.intents.simulate');
            Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
            Route::get('/messages', [MessageReportController::class, 'index'])->name('messages.index');

            Route::post('events/{event}/package', [EventPackageController::class, 'store'])->name('events.package.store');
            Route::get('events/{event}/messages/preview', [OutboundMessageController::class, 'preview'])->name('events.messages.preview');
            Route::post('events/{event}/invitations', [OutboundMessageController::class, 'invitations'])->name('events.invitations.send');
            Route::post('events/{event}/pledge-notes', [OutboundMessageController::class, 'pledges'])->name('events.pledges.notify');
            Route::post('events/{event}/reminders', [OutboundMessageController::class, 'reminders'])->name('events.reminders.send');
            Route::post('events/{event}/thanks', [OutboundMessageController::class, 'thanks'])->name('events.thanks.send');
            Route::post('events/{event}/check-ins', [CheckInController::class, 'store'])->name('events.check-ins.store');
            Route::put('events/{event}/reminder', [EventController::class, 'reminder'])->name('events.reminder.update');
            Route::post('events/{event}/committees/{committee}/door', [EventCommitteeController::class, 'assignDoor'])->name('events.committees.door');
            Route::post('events/{event}/committees/{committee}/door/rotate', [EventCommitteeController::class, 'rotateDoor'])->name('events.committees.door.rotate');
            Route::delete('events/{event}/committees/{committee}/door', [EventCommitteeController::class, 'closeDoor'])->name('events.committees.door.close');
            Route::delete('events/{event}/committees/{committee}/door-role', [EventCommitteeController::class, 'releaseDoor'])->name('events.committees.door.release');
        });
    });
});
