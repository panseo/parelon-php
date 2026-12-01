<?php

namespace App\Http\Requests;

use App\Models\Issue;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreIssueRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $area = $this->route('area');
            $limit = config('parelon.rate_limits.issues_per_area_per_week');

            $recentCount = Issue::where('area_id', $area->id)
                ->where('author_id', $this->user()->id)
                ->where('created_at', '>=', now()->subWeek())
                ->count();

            if ($recentCount >= $limit) {
                $validator->errors()->add('title', "Puoi aprire al massimo {$limit} issue a settimana per area.");
            }
        });
    }
}
