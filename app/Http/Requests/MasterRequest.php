<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MasterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        $controller = $this->route()->getController();
        $id = $this->route('record');

        return $controller->rulesFor($this, $id === null ? null : $controller->findRecord($id));
    }
}
