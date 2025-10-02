<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\User;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        // \App\Models\Agenda::class => \App\Policies\AgendaPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        Gate::define('edit-agenda', function (User $user): bool {
            // Works whether roles is a relation or an eager-loaded array
            $roles = method_exists($user, 'roles')
                ? $user->roles()->get(['role_id','title'])->toArray()
                : (array) ($user->roles ?? []);

            foreach ($roles as $r) {
                $id    = (int) ($r['role_id'] ?? 0);
                $title = strtolower((string) ($r['title'] ?? ''));
                if (in_array($id, [1,2], true) || in_array($title, ['administrator','proponent'], true)) {
                    return true;
                }
            }

            // Optional: support boolean/column flags too
            if (($user->is_admin ?? false) || strtolower((string) ($user->role ?? '')) === 'admin') {
                return true;
            }

            return false;
        });
    }
}
