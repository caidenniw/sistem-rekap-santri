<?php

namespace App\Http\Controllers;

use App\Http\Requests\MasterRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

abstract class MasterController extends Controller
{
    protected string $model;
    protected string $resource;
    protected string $title;
    protected array $columns;
    protected array $uniqueKeys = [];
    /** Kolom yang boleh dicari; kosong = semua kolom tampilan. */
    protected array $searchColumns = [];

    abstract public function rulesFor(MasterRequest $request, ?Model $record): array;

    protected function query(): Builder
    {
        return $this->model::query();
    }

    public function findRecord(string $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    protected function formOptions(?Model $record): array
    {
        return [];
    }

    public function index(Request $request): View
    {
        $state = $request->query('state', 'aktif');
        $state = in_array($state, ['aktif', 'arsip', 'semua'], true) ? $state : 'aktif';
        $search = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 120) : '';
        $query = $this->query();
        if ($state !== 'semua') {
            $query->where('is_active', $state === 'aktif');
        }
        if ($search !== '') {
            $query->where(function (Builder $group) use ($search): void {
                foreach (($this->searchColumns ?: array_keys($this->columns)) as $column) {
                    $group->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }
        $order = array_key_exists('name', $this->columns) ? 'name' : 'label';
        $records = $query->orderBy($order)->orderBy('id')->paginate(25)->appends(['q' => $search, 'state' => $state]);

        return view('master.index', ['resource' => $this->resource, 'title' => $this->title, 'columns' => $this->columns] + compact('records', 'state', 'search'));
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function edit(string $record): View
    {
        return $this->form($this->findRecord($record));
    }

    private function form(?Model $record): View
    {
        return view('master.form', ['resource' => $this->resource, 'title' => $this->title, 'record' => $record] + $this->formOptions($record));
    }

    public function store(MasterRequest $request): RedirectResponse
    {
        $entry = new $this->model;
        $this->persist($entry, $request->validated());

        return redirect()->route($this->resource.'.index')->with('status', $this->savedMessage($entry, true));
    }

    public function update(MasterRequest $request, string $record): RedirectResponse
    {
        $entry = $this->findRecord($record);
        $this->persist($entry, $request->validated());

        return redirect()->route($this->resource.'.index')
            ->with('status', $entry->wasChanged() ? $this->savedMessage($entry, false) : 'Tidak ada perubahan.');
    }

    protected function savedMessage(Model $entry, bool $created): string
    {
        return $created ? 'Data tersimpan.' : 'Perubahan tersimpan.';
    }

    protected function unique(string $table, string $field, ?Model $record = null): \Illuminate\Validation\Rules\Unique
    {
        $rule = Rule::unique($table, $field);

        return $record ? $rule->ignoreModel($record) : $rule;
    }

    /**
     * Explain a duplicate value, pointing to the archive when the conflicting record is inactive.
     *
     * @param  class-string<Model>  $modelClass
     * @param  array<string, mixed>  $where
     */
    protected function duplicateMessage(string $modelClass, string $field, mixed $value, ?Model $record, array $where, string $activeMessage, string $archivedMessage): ?string
    {
        $query = $modelClass::query()->where($field, $value);
        foreach ($where as $column => $expected) {
            $query->where($column, $expected);
        }
        if ($record?->exists) {
            $query->whereKeyNot($record->getKey());
        }
        $duplicate = $query->first();

        if (! $duplicate) {
            return null;
        }

        return $duplicate->is_active ? $activeMessage : $archivedMessage;
    }

    protected function persist(Model $record, array $data): void
    {
        try {
            $record->fill($data)->save();
        } catch (UniqueConstraintViolationException $error) {
            foreach ($this->uniqueKeys as $index => $attribute) {
                if (str_contains((string) $error->errorInfo[2], $index)) {
                    throw ValidationException::withMessages([$attribute => __('validation.unique', ['attribute' => __('validation.attributes.'.$attribute)])]);
                }
            }
            throw $error;
        }
    }

    public function active(Request $request, string $record): RedirectResponse
    {
        $entry = $this->findRecord($record);
        $request->validate(['is_active' => ['required', 'boolean']]);
        $this->setActive($entry, $request->boolean('is_active'));

        return back()->with('status', $this->activeMessage($entry));
    }

    protected function activeMessage(Model $entry): string
    {
        return $entry->is_active ? 'Data diaktifkan.' : 'Data diarsipkan.';
    }

    protected function setActive(Model $entry, bool $active): void
    {
        $entry->update(['is_active' => $active]);
    }
}
