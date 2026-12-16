<?php

namespace App\Actions;

use App\Models\User;
use App\Support\SmsGateway;
use App\Support\SystemSettings;
use App\UserRole;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OnboardHost
{
    public function __construct(private SmsGateway $smsGateway) {}

    /**
     * @param  array{first_name: string, last_name: string, phone: string, email: string}  $details
     * @return array{user: User, smsSent: bool, temporaryPassword: ?string}
     */
    public function handle(array $details): array
    {
        $password = $this->temporaryPassword();
        $details['email'] = mb_strtolower(trim($details['email']));

        try {
            $user = DB::transaction(function () use ($details, $password): User {
                $this->rejectIfAlreadyRegistered($details['phone'], $details['email']);

                $user = User::query()->create([
                    'first_name' => $details['first_name'],
                    'last_name' => $details['last_name'],
                    'phone' => $details['phone'],
                    'email' => $details['email'],
                    'password' => $password,
                    'name' => trim($details['first_name'].' '.$details['last_name']),
                    'role' => UserRole::Host,
                    'profile_completed_at' => null,
                ]);

                $user->forceFill(['must_change_password' => true])->save();

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'phone' => __('This host is already registered and cannot be onboarded again.'),
            ]);
        }

        $smsSent = false;

        if ($this->smsGateway->isConfigured()) {
            $smsSent = $this->smsGateway->send($user->phone, SystemSettings::fillMessage(
                SystemSettings::hostOnboardMessage(),
                [
                    'name' => $user->name,
                    'app' => (string) config('app.product_name'),
                    'password' => $password,
                    'link' => route('login'),
                ],
            ));
        }

        return [
            'user' => $user,
            'smsSent' => $smsSent,
            'temporaryPassword' => $smsSent ? null : $password,
        ];
    }

    private function rejectIfAlreadyRegistered(string $phone, string $email): void
    {
        $locked = User::query()
            ->where(function ($query) use ($phone, $email): void {
                $query->whereIn('phone', User::phoneLookupValues($phone))
                    ->orWhereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))]);
            })
            ->lockForUpdate()
            ->first();

        if (! $locked instanceof User) {
            return;
        }

        throw ValidationException::withMessages([
            User::phoneIsRegistered($phone) ? 'phone' : 'email' => __('This host is already registered and cannot be onboarded again.'),
        ]);
    }

    private function temporaryPassword(): string
    {
        do {
            $password = Str::password(12);
        } while (
            preg_match('/\p{Lu}/u', $password) !== 1
            || preg_match('/\p{Ll}/u', $password) !== 1
            || preg_match('/[0-9]/', $password) !== 1
            || preg_match('/[^A-Za-z0-9]/', $password) !== 1
        );

        return $password;
    }
}
