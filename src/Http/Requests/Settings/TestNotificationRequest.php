<?php

namespace Ade\BugBell\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class TestNotificationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'receiver' => 'required|in:slack,mail,discord,teams,telegram',
        ];
    }
}
