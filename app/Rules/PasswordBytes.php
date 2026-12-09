<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PasswordBytes implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && strlen($value) > 72) {
            $fail('Kata sandi tidak boleh melebihi 72 byte.');
        } elseif (is_string($value) && str_contains($value, "\0")) {
            $fail('Kata sandi memuat karakter yang tidak didukung.');
        }
    }

    public static function rules(): array
    {
        return ['bail', 'required', 'string', 'min:12', new self, 'confirmed'];
    }
}
