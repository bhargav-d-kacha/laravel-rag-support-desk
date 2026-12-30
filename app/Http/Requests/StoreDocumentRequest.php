<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

class StoreDocumentRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf,txt,md', 'max:'.self::maxKilobytes()],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $limit = round(self::maxKilobytes() / 1024, 1).' MB';

        return [
            'file.uploaded' => "The file could not be uploaded. The limit is {$limit}.",
            'file.max' => "The file is larger than {$limit}.",
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->user()->team->documents()->count() >= config('rag.max_documents')) {
                $validator->errors()->add('file', 'You have reached the limit of '.config('rag.max_documents').' documents. Delete one first.');
            }
        }];
    }

    /**
     * The configured limit, or PHP's own limit when that is lower.
     */
    public static function maxKilobytes(): int
    {
        return (int) min(config('rag.max_upload_kb'), UploadedFile::getMaxFilesize() / 1024);
    }
}
