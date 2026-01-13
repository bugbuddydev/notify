<?php

namespace Ade\BugBell\Http\Requests\ErrorLog;

use Illuminate\Foundation\Http\FormRequest;

class LogErrorRequest extends FormRequest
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
            'message' => 'required|string',
            'code' => 'nullable|integer',
            'file' => 'nullable|string',
            'line' => 'nullable|integer',
            'trace' => 'nullable|string',
            'request_method' => 'nullable|string',
            'request_uri' => 'nullable|string',
            'request_data' => 'nullable|string',
            'user_agent' => 'nullable|string',
            'ip_address' => 'nullable|string',
            'user_id' => 'nullable|string',
        ];
    }
}
