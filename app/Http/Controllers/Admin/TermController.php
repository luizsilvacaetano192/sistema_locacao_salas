<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTermRequest;
use App\Models\Term;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

final class TermController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/terms/index', [
            'terms' => Term::query()->withCount('acceptances')->latest('created_at')->get()->map(fn (Term $term): array => [
                'id' => $term->id,
                'title' => $term->title,
                'version' => $term->version,
                'original_file_name' => $term->original_file_name,
                'file_hash' => $term->file_hash,
                'is_active' => $term->is_active,
                'published_at' => $term->published_at?->toIso8601String(),
                'acceptances_count' => $term->acceptances_count,
                'view_url' => route('terms.view', $term),
                'download_url' => route('terms.download', $term),
            ]),
        ]);
    }

    public function store(StoreTermRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $file = $request->file('document');
        $path = $file->store('terms-of-use', 'local');

        try {
            DB::transaction(function () use ($request, $data, $file, $path): void {
                $activate = (bool) ($data['activate_now'] ?? false);
                if ($activate) {
                    Term::query()->where('is_active', true)->update(['is_active' => false]);
                }
                Term::query()->create([
                    'title' => $data['title'],
                    'version' => $data['version'],
                    'content' => '',
                    'file_path' => $path,
                    'original_file_name' => $file->getClientOriginalName(),
                    'file_hash' => hash_file('sha256', $file->getRealPath()),
                    'is_active' => $activate,
                    'published_at' => $activate ? now() : null,
                    'created_by' => $request->user()?->id,
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return back()->with('success', 'Termo de Uso publicado com sucesso.');
    }

    public function activate(Term $term): RedirectResponse
    {
        DB::transaction(function () use ($term): void {
            Term::query()->whereKeyNot($term->id)->update(['is_active' => false]);
            $term->update(['is_active' => true, 'published_at' => now()]);
        });
        return back()->with('success', 'Termo vigente atualizado.');
    }

    public function destroy(Term $term): RedirectResponse
    {
        if ($term->is_active || $term->acceptances()->exists()) {
            return back()->with('error', 'O termo vigente ou já aceito por usuários não pode ser removido.');
        }
        $path = $term->file_path;
        $term->delete();
        if ($path) Storage::disk('local')->delete($path);
        return back()->with('success', 'Termo removido.');
    }
}
