<?php

namespace App\Http\Requests\Concerns;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;

trait NormalizesTaskEnums
{
    /**
     * Map "status"/"priority" input through their Russian-or-English label
     * resolver before validation, so both the assignment's Russian example
     * values and the canonical English enum values are accepted. Unrecognized
     * values are left untouched so the enum validation rule still rejects
     * them with a normal 422.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        if ($this->has('status')) {
            $normalized['status'] = TaskStatus::fromLabel((string) $this->input('status'))?->value
                ?? $this->input('status');
        }

        if ($this->has('priority')) {
            $normalized['priority'] = TaskPriority::fromLabel((string) $this->input('priority'))?->value
                ?? $this->input('priority');
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }
}
