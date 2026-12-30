<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRequest extends FormRequest
{
    /** @return array{customer_name: string, customer_email: string, subject: string, body: string} */
    public function ticket(): array
    {
        return [
            'customer_name' => $this->string('customer_name')->toString(),
            'customer_email' => $this->string('customer_email')->toString(),
            'subject' => $this->string('subject')->toString(),
            'body' => $this->string('body')->toString(),
        ];
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
        ];
    }
}
