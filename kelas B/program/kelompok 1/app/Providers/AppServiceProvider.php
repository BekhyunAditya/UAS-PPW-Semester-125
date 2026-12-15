<?php

namespace App\Providers;

use App\Models\AcademicSchedule;
use App\Models\BookingRequest;
use App\Models\Lecturer;
use App\Models\Pj;
use App\Models\Room;
use App\Models\ScheduleOccurrence;
use App\Models\Subject;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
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
        ResetPassword::createUrlUsing(fn ($user, $token) => rtrim(config('app.url'), '/').'/resetPassword.html#'.http_build_query(['token' => $token, 'email' => $user->email]));
        foreach ([Room::class, Subject::class, Lecturer::class,
            User::class, Pj::class, AcademicSchedule::class,
            ScheduleOccurrence::class, BookingRequest::class] as $model) {
            Audit::observe($model);
        }
    }
}
