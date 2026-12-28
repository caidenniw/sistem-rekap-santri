<?php

namespace App\Http\Requests;

use App\Enums\ActivityCategory;
use App\Enums\ActivityGroup;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ReportFilters
{
    public static function validate(Request $request): ValidatorContract
    {
        $today = today();
        $values = $request->only(['from', 'to', 'category', 'group', 'activity_id', 'student_id']);
        if (! array_key_exists('from', $values) && ! array_key_exists('to', $values)) {
            $values += ['from' => $today->copy()->startOfMonth()->toDateString(), 'to' => $today->toDateString()];
        }

        return Validator::make($values, [
            'from' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'to' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'after_or_equal:from', 'before_or_equal:'.$today->toDateString()],
            'category' => ['nullable', Rule::enum(ActivityCategory::class)],
            'group' => ['nullable', Rule::enum(ActivityGroup::class)],
            'activity_id' => ['nullable', 'integer', 'min:1'],
            'student_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
            'to.before_or_equal' => 'Tanggal akhir tidak boleh setelah hari ini.',
        ]);
    }
}
