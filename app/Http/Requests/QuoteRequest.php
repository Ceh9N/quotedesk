<?php

namespace App\Http\Requests;

use App\Rules\PlainLine;
use Illuminate\Foundation\Http\FormRequest;

class QuoteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'client_name' => ['bail', 'required', 'string', new PlainLine, 'max:120'],
            'title' => ['bail', 'required', 'string', new PlainLine, 'max:160'],
        ];
    }

    public function attributes(): array
    {
        return ['client_name' => 'client'];
    }
}
