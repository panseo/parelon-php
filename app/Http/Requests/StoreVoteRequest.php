<?php

namespace App\Http\Requests;

use App\Models\Issue;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreVoteRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // null/assente = astensione
            'initiative_id' => ['nullable', 'integer'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var Issue $issue */
            $issue = $this->route('issue');

            if (! $issue->isOpenForVoting()) {
                $validator->errors()->add('initiative_id', 'Questa issue non è aperta al voto.');

                return;
            }

            $initiativeId = $this->input('initiative_id');

            if ($initiativeId === null) {
                return;
            }

            $eligibleIds = $issue->phase === Issue::PHASE_BALLOTTAGGIO
                ? $issue->ballottaggioCandidateIds()
                : $issue->initiatives()->pluck('id')->all();

            if (! in_array((int) $initiativeId, $eligibleIds, true)) {
                $validator->errors()->add('initiative_id', 'Questa initiative non è tra le opzioni di voto per questo turno.');
            }
        });
    }
}
