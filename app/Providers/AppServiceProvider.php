<?php

namespace App\Providers;

use App\Enums\ActivityCategory;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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
        Gate::define('manage-master', fn (User $user) => $user->role === UserRole::Admin);
        Gate::define('record-attendance', fn (User $user) => in_array($user->role, [UserRole::Akademik, UserRole::Pengasuhan], true));
        Gate::define('record-academic', fn (User $user) => in_array($user->role, [UserRole::Akademik, UserRole::Guru], true));
        Gate::define('view-own-schedule', fn (User $user) => $user->role === UserRole::Guru);
        Gate::define('view-academic-reports', fn (User $user) => in_array($user->role, [UserRole::Admin, UserRole::Akademik, UserRole::Guru, UserRole::Wakur], true));
        Gate::define('view-class-sheets', fn (User $user) => in_array($user->role, [UserRole::Admin, UserRole::Akademik, UserRole::Wakur], true));
        Gate::define('view-reports', fn (User $user) => in_array($user->role, [UserRole::Admin, UserRole::Akademik, UserRole::Pengasuhan, UserRole::Wakur], true));
        Paginator::defaultView('components.pagination');

        View::composer('layouts.menu', function ($view): void {
            $user = auth()->user();
            $category = $user ? ActivityCategory::forRole($user->role) : null;
            $activities = $category
                ? Activity::where('category', $category->value)->where('is_active', true)->where('group', '!=', 'pbm')->get()
                    ->sortBy(fn (Activity $activity) => [$activity->group->order(), $activity->id])->values()
                : collect();
            $view->with('menuActivities', $activities);
        });
    }
}
