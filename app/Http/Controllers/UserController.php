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
            'role' => $record ? ['missing'] : ['required', Rule::enum(UserRole::class)->except(UserRole::Admin)],
            'password' => $record ? ['missing'] : PasswordBytes::rules(),
        ];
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
