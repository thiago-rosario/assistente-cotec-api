<?php

declare(strict_types=1);

namespace App\BuildPanel\Presentation\Http\Requests;

use App\BuildPanel\Domain\Enum\ForceEnum;
use App\Http\Helper\ResponseJsend;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class GetClaimsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string,mixed> */
    public function validationData(): array
    {
        $query = $this->query();
        if (is_string($query['force'] ?? null)) {
            $query['force'] = ForceEnum::normalize($query['force']);
        }
        if (isset($query['include_filter_options'])) {
            $query['include_filter_options'] = match ($query['include_filter_options']) {
                'true' => true,
                'false' => false,
                default => $query['include_filter_options'],
            };
        }

        return $query;
    }

    /** @return array<string,list<mixed>> */
    public function rules(): array
    {
        $text = ['bail', 'sometimes', 'required', 'string', 'not_regex:/^todos$/iu'];

        return [
            'search' => ['sometimes', 'required', 'string'],
            'municipality' => $text,
            'typology' => $text,
            'inspection' => $text,
            'land_status' => $text,
            'land_regularization' => $text,
            'environmental' => $text,
            'force' => ['bail', 'sometimes', 'required', 'string', Rule::enum(ForceEnum::class)],
            'page' => ['sometimes', 'required', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'required', 'integer', 'between:1,100'],
            'sort_by' => ['sometimes', 'required', 'string', Rule::in(['municipality', 'force', 'typology', 'inspection', 'estimated_amount'])],
            'sort_direction' => ['sometimes', 'required', 'string', Rule::in(['asc', 'desc'])],
            'include_filter_options' => ['sometimes', 'required', 'boolean'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json(ResponseJsend::fail($validator->errors()->toArray()), 422));
    }
}
