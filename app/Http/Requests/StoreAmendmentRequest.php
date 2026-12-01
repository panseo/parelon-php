<?php

namespace App\Http\Requests;

use App\Models\Amendment;
use App\Models\Initiative;
use App\Models\Issue;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAmendmentRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var Initiative $initiative */
            $initiative = $this->route('initiative');

            if (! in_array($initiative->issue->phase, [Issue::PHASE_ADMISSION, Issue::PHASE_DISCUSSION], true)) {
                $validator->errors()->add('body', 'Non si possono proporre emendamenti in questa fase.');

                return;
            }

            $limit = config('parelon.rate_limits.amendments_per_initiative_per_week');

            $recentCount = Amendment::where('initiative_id', $initiative->id)
                ->where('author_id', $this->user()->id)
                ->where('created_at', '>=', now()->subWeek())
                ->count();

            if ($recentCount >= $limit) {
                $validator->errors()->add('body', "Puoi proporre al massimo {$limit} emendamenti a settimana per initiative.");
            }
        });
    }
}
