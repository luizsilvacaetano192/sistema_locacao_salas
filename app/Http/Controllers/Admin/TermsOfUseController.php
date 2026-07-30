<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTermsOfUseRequest;
use App\Models\TermsOfUse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class TermsOfUseController extends Controller
{
    public function index(): Response
    {
        $terms = TermsOfUse::query()
            ->withCount('acceptances')
            ->latest('created_at')
            ->get()
            ->map(fn (TermsOfUse $term): array => [
                'id' => $term->id,
                'title' => $term->title,
                'version' => $term->version,
                'original_file_name' => $term->original_file_name,
                'file_hash' => $term->file_hash,
                'is_active' => $term->is_active,
                'published_at' => $term->published_at?->toIso8601String(),
                'created_at' => $term->created_at?->toIso8601String(),
                'acceptances_count' => $term->acceptances_count,
                'view_url' => route('terms.view', $term),
                'download_url' => route('terms.download', $term),
            ]);

        return Inertia::render('admin/terms/index', [
            'terms' => $terms,
        ]);
    }

    public function store(StoreTermsOfUseRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $document = $request->file('document');
        $storedPath = $document->store('terms-of-use', 'local');

        try {
            DB::transaction(function () use ($validated, $document, $storedPath, $request): void {
                $activateNow = (bool) ($validated['activate_now'] ?? false);

                if ($activateNow) {
                    TermsOfUse::query()->where('is_active', true)->update([
                        'is_active' => false,
                    ]);
                }

                TermsOfUse::query()->create([
                    'title' => $validated['title'],
                    'version' => $validated['version'],
                    'file_path' => $storedPath,
                    'original_file_name' => $document->getClientOriginalName(),
                    'file_hash' => hash_file('sha256', $document->getRealPath()),
                    'is_active' => $activateNow,
                    'published_at' => $activateNow ? now() : null,
                    'created_by' => $request->user()?->getKey(),
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPath);
            throw $exception;
        }

        return back()->with('success', 'Termo de uso cadastrado com sucesso.');
    }

    public function activate(TermsOfUse $term): RedirectResponse
    {
        DB::transaction(function () use ($term): void {
            TermsOfUse::query()->whereKeyNot($term->getKey())->update([
                'is_active' => false,
            ]);

            $term->forceFill([
                'is_active' => true,
                'published_at' => now(),
            ])->save();
        });

        return back()->with('success', 'O termo foi definido como vigente.');
    }

    public function destroy(TermsOfUse $term): RedirectResponse
    {
        if ($term->is_active) {
            return back()->withErrors([
                'term' => 'O termo vigente não pode ser removido. Ative outro termo primeiro.',
            ]);
        }

        if ($term->acceptances()->exists()) {
            return back()->withErrors([
                'term' => 'O termo possui aceites registrados e deve ser preservado no histórico.',
            ]);
        }

        $filePath = $term->file_path;
        $term->delete();
        Storage::disk('local')->delete($filePath);

        return back()->with('success', 'Termo removido com sucesso.');
    }
}
