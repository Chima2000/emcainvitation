<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\HasPublicId;
use App\Support\TanzanianPhone;
use App\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'first_name',
    'last_name',
    'email',
    'phone',
    'password',
    'role',
    'country',
    'region',
    'district',
    'ward',
    'street',
    'address_line',
    'profile_completed_at',
])]
#[Hidden(['password', 'remember_token', 'canva_access_token', 'canva_refresh_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPublicId, Notifiable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'host',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'profile_completed_at' => 'datetime',
            'must_change_password' => 'boolean',
            'wallet_balance' => 'integer',
            'phone_verified_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
            'canva_access_token' => 'encrypted',
            'canva_refresh_token' => 'encrypted',
            'canva_token_expires_at' => 'datetime',
        ];
    }

    public function hasCanvaConnection(): bool
    {
        return filled($this->canva_access_token) || filled($this->canva_refresh_token);
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function hasActiveSubscription(): bool
    {
        return $this->subscription_ends_at !== null && $this->subscription_ends_at->isFuture();
    }

    public function subscriptionDaysLeft(): int
    {
        if (! $this->hasActiveSubscription()) {
            return 0;
        }

        return (int) ceil(now()->diffInHours($this->subscription_ends_at) / 24);
    }

    public function hasVerifiedPhone(): bool
    {
        return $this->phone_verified_at !== null;
    }

    /**
     * @return HasMany<Event, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /**
     * @return HasMany<Contact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class)->orderBy('name');
    }

    /**
     * @return HasMany<WalletTransaction, $this>
     */
    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    /**
     * @return HasMany<TopUpRequest, $this>
     */
    public function topUpRequests(): HasMany
    {
        return $this->hasMany(TopUpRequest::class);
    }

    public function canAfford(int $amount): bool
    {
        return $this->wallet_balance >= $amount;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isLead(): bool
    {
        return $this->role === UserRole::Lead;
    }

    public function isAdmin(): bool
    {
        return $this->isSuperAdmin();
    }

    public function hasCompletedProfile(): bool
    {
        return $this->profile_completed_at !== null;
    }

    public function mustChangePassword(): bool
    {
        return (bool) $this->must_change_password;
    }

    public function localPhone(): string
    {
        return TanzanianPhone::toLocal($this->phone);
    }

    public static function phoneIsRegistered(string $phone): bool
    {
        return static::query()->whereIn('phone', self::phoneLookupValues($phone))->exists();
    }

    public static function emailIsRegistered(string $email): bool
    {
        return static::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])
            ->exists();
    }

    /**
     * @return list<string>
     */
    public static function phoneLookupValues(string $phone): array
    {
        $compact = preg_replace('/\s+/', '', $phone) ?? $phone;
        $digits = preg_replace('/\D+/', '', $compact) ?? '';
        $values = [$compact, $digits];

        if (str_starts_with($digits, '255') && strlen($digits) === 12) {
            $values[] = '+'.$digits;
            $values[] = '0'.substr($digits, 3);
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $values[] = '+255'.substr($digits, 1);
            $values[] = '255'.substr($digits, 1);
        }

        return array_values(array_unique(array_filter($values, fn (string $value): bool => $value !== '')));
    }
}
