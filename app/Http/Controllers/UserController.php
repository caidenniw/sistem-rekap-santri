<?php

namespace App\Http\Controllers;

use App\Enums\ActivityCategory;
use App\Enums\UserRole;
use App\Http\Requests\MasterRequest;
use App\Models\Activity;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\User;
use App\Rules\PasswordBytes;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
            'class_ids' => ['sometimes', 'array'],
            'class_ids.*' => ['integer', 'min:1'],
            'teacher_id' => ['nullable', 'required_if:role,'.UserRole::Guru->value, 'integer', Rule::exists('teachers', 'id')],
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

        $classes = SchoolClass::with('officer:id,name')->where('is_active', true)->orderBy('name')->get();

        $teachers = Teacher::with('user:id,name')->where('is_active', true)
            ->when($record, fn ($q) => $q->orWhere('user_id', $record->id))->orderBy('name')->get();

        return ['rolesWithoutActivity' => $missing, 'classes' => $classes, 'teachers' => $teachers];
    }

    protected function persist(Model $record, array $data): void
    {
        $classIds = array_map('intval', $data['class_ids'] ?? []);
        $teacherId = (int) ($data['teacher_id'] ?? 0);
        unset($data['class_ids'], $data['teacher_id']);
        DB::transaction(function () use ($record, $data, $classIds, $teacherId): void {
            parent::persist($record, $data);
            $this->syncClasses($record, $classIds);
            $this->syncTeacher($record, $teacherId);
            // A new role changes the menus and gates; force a fresh login.
            if (! $record->wasRecentlyCreated && $record->wasChanged('role')) {
                $record->revokeSessions();
            }
        });
    }

    /**
     * Admin menugaskan kelas ke petugas akademik. Satu kelas hanya satu petugas:
     * kelas yang sudah dipegang petugas lain tidak boleh diambil dari form ini,
     * admin harus melepasnya dulu dari petugas sebelumnya.
     */
    private function syncClasses(Model $record, array $classIds): void
    {
        if ($record->role !== UserRole::Akademik) {
            SchoolClass::where('officer_id', $record->id)->update(['officer_id' => null]);

            return;
        }
        $classes = SchoolClass::whereIntegerInRaw('id', $classIds)->lockForUpdate()->get()->keyBy('id');
        foreach ($classIds as $classId) {
            $class = $classes->get($classId);
            if (! $class || ! $class->is_active) {
                throw ValidationException::withMessages(['class_ids' => 'Ada kelas yang tidak ditemukan atau sudah diarsipkan. Muat ulang halaman.']);
            }
            if ($class->officer_id !== null && (int) $class->officer_id !== (int) $record->id) {
                $holder = User::whereKey($class->officer_id)->value('name');
                throw ValidationException::withMessages(['class_ids' => "Kelas {$class->name} sudah ditugaskan ke {$holder}. Lepas dulu dari petugas itu sebelum memindahkannya."]);
            }
        }
        SchoolClass::where('officer_id', $record->id)
            ->when($classIds !== [], fn ($q) => $q->whereNotIn('id', $classIds))
            ->update(['officer_id' => null]);
        if ($classIds !== []) {
            SchoolClass::whereIntegerInRaw('id', $classIds)->update(['officer_id' => $record->id]);
        }
    }

    /** Akun berperan Guru ditautkan ke satu data guru; jadwal guru itulah yang menentukan presensi yang boleh diisi. */
    private function syncTeacher(Model $record, int $teacherId): void
    {
        $teacherId = $record->role === UserRole::Guru ? $teacherId : 0;
        if ($teacherId) {
            $teacher = Teacher::whereKey($teacherId)->lockForUpdate()->firstOrFail();
            if ($teacher->user_id !== null && (int) $teacher->user_id !== (int) $record->id) {
                $holder = User::whereKey($teacher->user_id)->value('email');
                throw ValidationException::withMessages(['teacher_id' => "{$teacher->name} sudah memakai akun {$holder}. Pilih guru lain atau ubah akun tersebut."]);
            }
        }
        Teacher::where('user_id', $record->id)->whereKeyNot($teacherId)->update(['user_id' => null]);
        if ($teacherId) {
            $teacher->update(['user_id' => $record->id]);
        }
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
