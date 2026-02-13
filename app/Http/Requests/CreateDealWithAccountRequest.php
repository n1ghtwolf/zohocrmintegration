<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateDealWithAccountRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $stages = implode(',', array_keys(__('crm.deal_stages')));

        return [
            'deal_name' => ['required', 'string', 'max:255'],
            'deal_stage' => ['required', "in:{$stages}"],
            'account_name' => ['required', 'string', 'max:255'],
            'account_website' => ['nullable', 'url'],
            'account_phone' => ['nullable', 'string', 'max:30'],
        ];
    }

}
