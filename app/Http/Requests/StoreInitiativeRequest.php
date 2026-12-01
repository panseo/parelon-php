<?php

namespace App\Http\Requests;

use App\Models\Initiative;
use App\Models\Issue;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreInitiativeRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var Issue $issue */
            $issue = $this->route('issue');

            if (! in_array($issue->phase, [Issue::PHASE_ADMISSION, Issue::PHASE_DISCUSSION], true)) {
                $validator->errors()->add('title', 'Non si possono proporre initiative in questa fase.');

                return;
            }

            $limit = config('parelon.rate_limits.initiatives_per_issue_per_week');

            $recentCount = Initiative::where('issue_id', $issue->id)
                ->where('author_id', $this->user()->id)
                ->where('created_at', '>=', now()->subWeek())
                ->count();

            if ($recentCount >= $limit) {
                $validator->errors()->add('title', "Puoi proporre al massimo {$limit} initiative a settimana per issue.");
            }
        });
    }
}
