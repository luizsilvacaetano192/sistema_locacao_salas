import { Link, usePage } from '@inertiajs/react';
import {
    CalendarRange,
    DoorOpen,
    FileCheck2,
    FileText,
    Gauge,
    KeyRound,
} from 'lucide-react';
import { ReactNode } from 'react';
import AppLayout from './app-layout';

export default function AdminLayout({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    const { url } = usePage();
    const active = (path: string) =>
        url === path || url.startsWith(`${path}/`);

    return (
        <AppLayout title={title}>
            <div className="admin-shell">
                <aside className="admin-sidebar">
                    <h3>Administração</h3>

                    <Link
                        className={url === '/admin' ? 'is-active' : ''}
                        href="/admin"
                    >
                        <Gauge size={18} />
                        Visão geral
                    </Link>

                    <Link
                        className={
                            active('/admin/salas') ? 'is-active' : ''
                        }
                        href="/admin/salas"
                    >
                        <DoorOpen size={18} />
                        Salas
                    </Link>

                    <Link
                        className={
                            active('/admin/senhas-das-portas')
                                ? 'is-active'
                                : ''
                        }
                        href="/admin/senhas-das-portas"
                    >
                        <KeyRound size={18} />
                        Senhas das portas
                    </Link>

                    <Link
                        className={
                            active('/admin/locacoes') ? 'is-active' : ''
                        }
                        href="/admin/locacoes"
                    >
                        <CalendarRange size={18} />
                        Locações
                    </Link>

                    <Link
                        className={
                            active('/admin/modelos-de-contrato')
                                ? 'is-active'
                                : ''
                        }
                        href="/admin/modelos-de-contrato"
                    >
                        <FileText size={18} />
                        Contratos
                    </Link>

                    <Link
                        className={
                            active('/admin/termos-de-uso')
                                ? 'is-active'
                                : ''
                        }
                        href="/admin/termos-de-uso"
                    >
                        <FileCheck2 size={18} />
                        Termos de Uso
                    </Link>
                </aside>

                <section className="admin-content">{children}</section>
            </div>
        </AppLayout>
    );
}
