<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Term;
use App\Models\User;
use App\Support\BrazilianDocument;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class RegisteredUserController extends Controller
{
    public function create(): Response
    {
        $term = Term::active();
        return Inertia::render('auth/register', [
            'term' => $term ? [
                'id' => $term->id,
                'title' => $term->title,
                'version' => $term->version,
                'view_url' => route('terms.view', $term),
            ] : null,
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $term = Term::active();
        if (! $term || $term->id !== $validated['term_id']) {
            throw ValidationException::withMessages(['terms_accepted' => 'O Termo de Uso foi atualizado. Leia e aceite a versão vigente.']);
        }
        $cpf = BrazilianDocument::normalizeCpf($validated['cpf']);
        $phone = BrazilianDocument::normalizePhone($validated['phone']);
        $user = DB::transaction(function () use ($validated, $cpf, $phone, $request, $term): User {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => ($validated['email'] ?? '') !== '' ? mb_strtolower($validated['email']) : null,
                'password' => $validated['password'],
                'role' => UserRole::Customer,
                'cpf' => $cpf,
                'cpf_hash' => hash('sha256', $cpf),
                'phone' => $phone,
                'address' => $validated['address'],
                'clinic_name' => $validated['clinic_name'],
            ]);
            $user->termAcceptances()->create([
                'term_id' => $term->id,
                'accepted_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            return $user;
        });
        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('rooms.index')->with('success', 'Cadastro realizado com sucesso.');
    }
}
