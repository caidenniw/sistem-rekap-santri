<?php

namespace App\Http\Controllers;

use App\Enums\ActivityCategory;
use App\Enums\UserRole;
use App\Http\Requests\MasterRequest;
use App\Models\Activity;
use App\Models\User;
use App\Rules\PasswordBytes;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends MasterController
{
    protected string $model = User::class;
    protected string $resource = 'pengguna';
    protected string $title = 'Pengguna';
    protected array $columns = ['name' => 'Nama', 'email' => 'Email', 'role' => 'Peran'];
    protected array $uniqueKeys = ['users_email_unique' => 'email'];

    protected function query(): Builder
    {
        return parent::query()->where('role', '!=', UserRole::Admin->value);
    }

    public function rulesFor(MasterRequest $request, ?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['bail', 'required', 'string', 'email', 'max:254', function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                $message = $this->duplicateMessage(
                    User::class, 'email', $value, $record, [],
                    'Email sudah dipakai akun lain.',
                    'Email ini dipakai akun nonaktif. Buka filter "Nonaktif" di Data Pengguna lalu aktifkan kembali akun itu, atau gunakan email lain.',
                );
                if ($message) {
                    $fail($message);
                }
            }],
            'role' => ['required', Rule::enum(UserRole::class)->except(UserRole::Admin)],
            'password' => $record ? ['missing'] : PasswordBytes::rules(),
        ];
    }

    protected function formOptions(?Model $record): array
    {
        $covered = Activity::where('is_active', true)->get(['category'])
            ->map(fn (Activity $activity) => $activity->category->value)->unique()->all();
        $missing = [];
        foreach (UserRole::cases() as $role) {
            $category = ActivityCategory::forRole($role);
            if ($category && ! in_array($category->value, $covered, true)) {
                $missing[] = $role->value;
            }
        }

        return ['rolesWithoutActivity' => $missing];
    }

    protected function persist(Model $record, array $data): void
    {
        DB::transaction(function () use ($record, $data): void {
            parent::persist($record, $data);
            // A new role changes the menus and gates; force a fresh login.
            if (! $record->wasRecentlyCreated && $record->wasChanged('role')) {
                $record->revokeSessions();
            }
        });
    }

    protected function savedMessage(Model $entry, bool $created): string
    {
        if ($created) {
            return "Akun \"{$entry->name}\" dibuat sebagai {$entry->role->label()}. Berikan email dan kata sandi sementara secara pribadi; pengguna wajib membuat kata sandi baru saat pertama masuk.";
        }

        return $entry->wasChanged('role')
            ? "Akun \"{$entry->name}\" kini berperan sebagai {$entry->role->label()}. Pengguna perlu masuk ulang."
            : "Data akun \"{$entry->name}\" diperbarui.";
    }

    protected function activeMessage(Model $entry): string
    {
        return $entry->is_active
            ? "Akun \"{$entry->name}\" diaktifkan kembali dan dapat masuk lagi."
            : "Akun \"{$entry->name}\" dinonaktifkan dan langsung keluar dari semua perangkat. Akun dapat diaktifkan kembali kapan saja.";
    }

    protected function setActive(Model $entry, bool $active): void
    {
        DB::transaction(function () use ($entry, $active): void {
            parent::setActive($entry, $active);
            if (! $active) {
                $entry->revokeSessions();
            }
        });
    }

    public function resetPassword(Request $request, string $record): RedirectResponse
    {
        $user = $this->findRecord($record);
        $data = $request->validate(['password' => PasswordBytes::rules()]);
        $user->changePassword($data['password'], true);

        return redirect()->route('pengguna.edit', $user)->with('status', 'Kata sandi sementara tersimpan. Pengguna akan diminta masuk ulang dan membuat kata sandi baru.');
    }
}
