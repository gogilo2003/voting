<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Propaganistas\LaravelPhone\PhoneNumber;
use Throwable;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::authenticateUsing(function (Request $request) {
            $identifier = trim((string) $request->input(Fortify::username()));
            $password = (string) $request->input('password');

            if ($identifier === '' || $password === '') {
                return null;
            }

            $user = null;

            if (str_contains($identifier, '@')) {
                $user = User::whereRaw('LOWER(email) = ?', [Str::lower($identifier)])->first();
            } else {
                $candidates = array_unique(array_filter([
                    $this->normalizePhone($identifier),
                    $identifier,
                ]));

                $user = User::whereIn('phone', $candidates)->first();
            }

            if ($user && Hash::check($password, $user->password)) {
                return $user;
            }

            return null;
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower((string) $request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
    }

    private function normalizePhone(string $phone): ?string
    {
        foreach (['KE', 'AUTO'] as $country) {
            try {
                $number = new PhoneNumber($phone, $country);

                return $number->formatE164();
            } catch (Throwable) {
                // Try the next format.
            }
        }

        return null;
    }
}
