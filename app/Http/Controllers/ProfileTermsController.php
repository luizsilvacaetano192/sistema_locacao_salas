<?php

namespace App\Http\Controllers;

use App\Models\TermAcceptance;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileTermsController extends Controller
{
    public function index(Request $request): Response
    {
        $acceptances = TermAcceptance::query()
            ->where('user_id', $request->user()->getKey())
            ->with('term')
            ->latest('accepted_at')
            ->get()
            ->map(fn (TermAcceptance $acceptance): array => [
                'id' => $acceptance->id,
                'accepted_at' => $acceptance->accepted_at->toIso8601String(),
                'file_hash' => $acceptance->file_hash,
                'term' => [
                    'id' => $acceptance->term->id,
                    'title' => $acceptance->term->title,
                    'version' => $acceptance->term->version,
                    'view_url' => route('terms.view', $acceptance->term),
                    'download_url' => route('terms.download', $acceptance->term),
                ],
            ]);

        return Inertia::render('profile/terms', [
            'acceptances' => $acceptances,
        ]);
    }
}
