<?php

namespace App\Services;

use App\Models\TermAcceptance;
use App\Models\TermsOfUse;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TermsOfUseAcceptanceService
{
    public function activeTermOrFail(): TermsOfUse
    {
        $term = TermsOfUse::active();

        if ($term === null) {
            throw ValidationException::withMessages([
                'terms_accepted' => 'O cadastro está temporariamente indisponível porque não há um termo de uso vigente.',
            ]);
        }

        return $term;
    }

    public function record(User $user, TermsOfUse $term, Request $request): TermAcceptance
    {
        return TermAcceptance::query()->firstOrCreate(
            [
                'term_id' => $term->id,
                'user_id' => $user->id,
            ],
            [
                'accepted_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 4000),
                'file_hash' => $term->file_hash,
            ],
        );
    }

    public function userAcceptedActiveTerm(User $user): bool
    {
        $term = TermsOfUse::active();

        if ($term === null) {
            return false;
        }

        return TermAcceptance::query()
            ->where('user_id', $user->id)
            ->where('term_id', $term->id)
            ->exists();
    }
}
