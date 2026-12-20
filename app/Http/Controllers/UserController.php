<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\MasterRequest;
use App\Models\User;
use App\Rules\PasswordBytes;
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
            'email' => ['bail', 'required', 'string', 'email', 'max:254', $this->unique('users', 'email', $record)],
            'role' => ['required', Rule::enum(UserRole::class)->except(UserRole::Admin)],
            'password' => $record ? ['missing'] : PasswordBytes::rules(),
        ];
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
            return "Akun {$entry->name} dibuat sebagai {$entry->role->label()}. Berikan email dan kata sandi sementara secara pribadi; ia wajib menggantinya saat pertama masuk.";
        }

        return $entry->wasChanged('role')
            ? "Akun {$entry->name} sekarang berperan sebagai {$entry->role->label()}. Ia perlu masuk ulang."
            : "Data akun {$entry->name} diperbarui.";
    }

    protected function activeMessage(Model $entry): string
    {
        return $entry->is_active
            ? "Akun {$entry->name} diaktifkan kembali dan bisa masuk lagi."
            : "Akun {$entry->name} dinonaktifkan. Ia tidak bisa masuk sampai diaktifkan kembali.";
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

        return redirect()->route('pengguna.edit', $user)->with('status', 'Kata sandi sementara disimpan. Sesi lama sudah dicabut.');
    }
}
