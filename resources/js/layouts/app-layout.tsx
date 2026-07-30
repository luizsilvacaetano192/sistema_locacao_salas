import { Head, Link, router, usePage } from '@inertiajs/react';
import { CalendarDays, LayoutDashboard, LogIn, LogOut, Menu, UserRound, X } from 'lucide-react';
import { ReactNode, useState } from 'react';
import { Flash } from '../components/ui';
import type { SharedProps } from '../types';

export default function AppLayout({ title, children }: { title: string; children: ReactNode }) {
    const { auth, flash } = usePage<SharedProps>().props;
    const [open, setOpen] = useState(false);
    const logout = () => router.post('/sair');

    return <>
        <Head title={title} />
        <header className="site-header">
            <div className="container nav">
                <Link href="/salas" className="brand" aria-label="Clínica Elementar - Início">
                    <img src="/images/brand/clinica-elementar-logo.png" alt="Clínica Elementar" className="brand__logo" />
                </Link>
                <button type="button" className="nav__toggle" onClick={() => setOpen(!open)} aria-label="Abrir menu">
                    {open ? <X /> : <Menu />}
                </button>
                <nav className={open ? 'nav__links nav__links--open' : 'nav__links'}>
                    <Link href="/salas">Início</Link>
                    <Link href="/salas">Salas</Link>
                    {auth.user ? <Link href="/minhas-locacoes"><CalendarDays size={18} />Minhas locações</Link> : null}
                    {auth.user?.is_admin ? <Link href="/admin"><LayoutDashboard size={18} />Administração</Link> : null}
                    {auth.user ? <Link href="/meus-dados"><UserRound size={18} />Meus dados</Link> : <Link className="nav__login" href="/entrar"><LogIn size={18} />Entrar / Cadastrar</Link>}
                    {auth.user ? <button type="button" onClick={logout}><LogOut size={18} />Sair</button> : null}
                </nav>
            </div>
        </header>
        <main><div className="container"><Flash success={flash.success} error={flash.error} />{children}</div></main>
        <footer>
            <div className="container footer-content">
                <img src="/images/brand/clinica-elementar-logo.png" alt="Clínica Elementar" />
                <div><strong>Clínica Elementar</strong><span>Psicologia, saúde e bem-estar</span></div>
            </div>
        </footer>
    </>;
}
