<?php

declare(strict_types=1);

namespace App\Financial\Presentation\Http\Requests;

use App\BuildPanel\Domain\Enum\ForceEnum;
use App\Http\Helper\ResponseJsend;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ForceFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array{force?: array} */
    public function validationData(): array
    {
        $query = $this->query();
        if (! array_key_exists('force', $query)) {
            return [];
        }

        $forces = is_array($query['force']) ? $query['force'] : [$query['force']];

        $normalized = array_map(
            static fn (mixed $force): mixed => is_string($force) ? ForceEnum::normalize($force) : $force,
            $forces,
        );

        if (array_is_list($normalized) && array_all($normalized, static fn (mixed $value): bool => is_string($value))) {
            $normalized = array_values(array_unique($normalized));
        }

        return ['force' => $normalized];
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'force' => ['sometimes', 'required', 'array', 'list'],
            'force.*' => ['bail', 'required', 'string', Rule::enum(ForceEnum::class)],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json(ResponseJsend::fail($validator->errors()->toArray()), 422));
    }
}
