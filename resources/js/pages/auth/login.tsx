import { Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';
import { Button, Input } from '../../components/ui';
import AppLayout from '../../layouts/app-layout';

export default function Login() {
    const form = useForm({ cpf: '', password: '', remember: false });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/entrar');
    };

    return (
        <AppLayout title="Entrar">
            <div className="auth-card">
                <div>
                    <span className="eyebrow">Acesso seguro</span>
                    <h1>Entre na sua conta</h1>
                    <p>Use o CPF e a senha definidos no seu cadastro.</p>
                </div>

                <form onSubmit={submit} className="form-stack">
                    <Input
                        label="CPF"
                        type="text"
                        inputMode="numeric"
                        autoComplete="username"
                        value={form.data.cpf}
                        onChange={(event) => form.setData('cpf', event.target.value)}
                        error={form.errors.cpf}
                        placeholder="000.000.000-00"
                        required
                        autoFocus
                    />
                    <Input
                        label="Senha"
                        type="password"
                        autoComplete="current-password"
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        error={form.errors.password}
                        required
                    />
                    <label className="check-row">
                        <input
                            type="checkbox"
                            checked={form.data.remember}
                            onChange={(event) => form.setData('remember', event.target.checked)}
                        />
                        Manter conectado
                    </label>
                    <Button type="submit" disabled={form.processing}>
                        Entrar
                    </Button>
                </form>

                <p className="auth-link">
                    Ainda não possui conta? <Link href="/cadastro">Cadastre-se</Link>
                </p>
            </div>
        </AppLayout>
    );
}
