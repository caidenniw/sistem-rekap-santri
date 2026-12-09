<?php

namespace App\Http\Controllers;

use App\Enums\ActivityCategory;
use App\Enums\ActivityGroup;
use App\Http\Requests\MasterRequest;
use App\Models\Activity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class ActivityController extends MasterController
{
    protected string $model = Activity::class;
    protected string $resource = 'kegiatan';
    protected string $title = 'Kegiatan';
    protected array $columns = ['name' => 'Nama kegiatan', 'group' => 'Jenis', 'category' => 'Petugas'];
    protected array $uniqueKeys = ['activities_category_name_unique' => 'name'];

    public function rulesFor(MasterRequest $request, ?Model $record): array
    {
        $category = $record?->category->value ?? $request->input('category');
        $name = ['bail', 'required', 'string', 'max:100'];
        if (is_string($category)) {
            $name[] = $this->unique('activities', 'name', $record)->where('category', $category);
        }

        return [
            'name' => $name,
            'category' => $record ? ['missing'] : ['required', Rule::enum(ActivityCategory::class)],
            'group' => $record ? ['missing'] : ['required', Rule::enum(ActivityGroup::class)],
        ];
    }
}
