<?php

namespace App\Concerns;

use App\Enums\Department;
use App\Models\User;
use Illuminate\Validation\Rule;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name_surname' => ['required', 'string', 'max:255'],
            'student_no' => [
                'required',
                'string',
                'regex:/^\d{5,15}$/',
                $userId ? Rule::unique(User::class)->ignore($userId) : Rule::unique(User::class),
            ],
            'department' => ['required', Rule::enum(Department::class)],
        ];
    }
}
