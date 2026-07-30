<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreContractTemplateRequest;
use App\Models\ContractTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

final class ContractTemplateController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/contract-templates/index', [
            'templates' => ContractTemplate::query()->latest()->get()->map(fn (ContractTemplate $template): array => [
                'id' => $template->id,
                'name' => $template->name,
                'version' => $template->version,
                'is_active' => $template->is_active,
                'created_at' => $template->created_at->toIso8601String(),
            ]),
            'placeholders' => config('contracts.placeholders'),
        ]);
    }

    public function store(StoreContractTemplateRequest $request): RedirectResponse
    {
        $path = $request->file('file')->store('contract-templates', (string) config('contracts.template_disk'));

        DB::transaction(function () use ($request, $path): void {
            if ($request->boolean('is_active')) {
                ContractTemplate::query()->update(['is_active' => false]);
            }

            ContractTemplate::query()->create([
                'name' => $request->validated('name'),
                'version' => $request->validated('version'),
                'path' => $path,
                'is_active' => $request->boolean('is_active'),
                'uploaded_by' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Modelo de contrato enviado com sucesso.');
    }

    public function activate(ContractTemplate $contractTemplate): RedirectResponse
    {
        DB::transaction(function () use ($contractTemplate): void {
            ContractTemplate::query()->update(['is_active' => false]);
            $contractTemplate->update(['is_active' => true]);
        });

        return back()->with('success', 'Modelo ativado com sucesso.');
    }

    public function destroy(ContractTemplate $contractTemplate): RedirectResponse
    {
        abort_if($contractTemplate->is_active, 422, 'Não é possível remover o modelo ativo.');
        Storage::disk((string) config('contracts.template_disk'))->delete($contractTemplate->path);
        $contractTemplate->delete();

        return back()->with('success', 'Modelo removido com sucesso.');
    }
}
