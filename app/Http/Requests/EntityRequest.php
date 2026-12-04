<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

abstract class EntityRequest extends FormRequest
{
    protected string $model;

    public function record(): ?Model
    {
        foreach ($this->route()->parameters() as $value) {
            if ($value instanceof Model) {
                return $value;
            }
        }

        return null;
    }

    public function authorize(): bool
    {
        // Authorize before validation as well as at the controller boundary.
        // This preserves 403 responses for forbidden writes with invalid payloads.
        return Gate::allows($this->record() ? 'update' : 'create', $this->record() ?? $this->model);
    }

    protected function presence(): string
    {
        return $this->record() ? 'sometimes' : 'required';
    }
}
