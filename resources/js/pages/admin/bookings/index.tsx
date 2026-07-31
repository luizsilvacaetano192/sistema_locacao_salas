import { router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import AdminLayout from '../../../layouts/admin-layout';
import { DateTime, Money, StatusBadge } from '../../../components/ui';
import type { Pagination } from '../../../types';

type Booking = {
    id: string;
    booking_number: string;
    type: string;
    status: string;
    total: number;
    created_at: string;
    customer: {
        name: string;
        email: string;
        phone: string;
        clinic_name: string;
    };
    room: {
        name: string;
    };
    occurrences: Array<{
        starts_at: string;
    }>;
};

type AdminBookingsProps = {
    bookings: Pagination<Booking>;
    filters: {
        search?: string;
        status?: string;
    };
};

export default function AdminBookings({ bookings, filters }: AdminBookingsProps) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            '/admin/locacoes',
            { search, status },
            {
                preserveState: true,
                replace: true,
            },
        );
    };

    return (
        <AdminLayout title="Locações">
            <div className="admin-bookings-page">
                <div className="page-heading admin-bookings-page__heading">
                    <span className="eyebrow">Gestão</span>
                    <h1>Locações</h1>
                </div>

                <form onSubmit={submit} className="filter-bar admin-bookings-filter">
                    <input
                        aria-label="Pesquisar locações"
                        placeholder="Reserva, cliente, CPF ou e-mail"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                    />

                    <select
                        aria-label="Filtrar por status"
                        value={status}
                        onChange={(event) => setStatus(event.target.value)}
                    >
                        <option value="">Todos os status</option>
                        <option value="pending_payment">Aguardando pagamento</option>
                        <option value="pending_contract">Aguardando contrato</option>
                        <option value="confirmed">Confirmada</option>
                        <option value="completed">Concluída</option>
                        <option value="cancelled">Cancelada</option>
                    </select>

                    <button className="button button--primary" type="submit">
                        Filtrar
                    </button>
                </form>

                {bookings.data.length === 0 ? (
                    <section className="card admin-bookings-empty">
                        <strong>Nenhuma locação encontrada</strong>
                        <span>Altere os filtros para consultar outros registros.</span>
                    </section>
                ) : (
                    <>
                        <section className="card table-wrap admin-bookings-desktop-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Reserva</th>
                                        <th>Cliente</th>
                                        <th>Sala</th>
                                        <th>Primeiro horário</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {bookings.data.map((item) => (
                                        <tr key={item.id}>
                                            <td>
                                                <a href={`/admin/locacoes/${item.id}`}>
                                                    {item.booking_number}
                                                </a>
                                            </td>
                                            <td>
                                                {item.customer.name}
                                                {item.customer.clinic_name ? (
                                                    <small>{item.customer.clinic_name}</small>
                                                ) : null}
                                            </td>
                                            <td>{item.room.name}</td>
                                            <td>
                                                {item.occurrences[0] ? (
                                                    <DateTime value={item.occurrences[0].starts_at} />
                                                ) : (
                                                    '—'
                                                )}
                                            </td>
                                            <td>
                                                <Money value={item.total} />
                                            </td>
                                            <td>
                                                <StatusBadge value={item.status} />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </section>

                        <section className="admin-bookings-mobile-list" aria-label="Locações">
                            {bookings.data.map((item) => (
                                <article className="admin-bookings-mobile-card" key={item.id}>
                                    <header className="admin-bookings-mobile-card__header">
                                        <div>
                                            <span className="admin-bookings-mobile-card__label">
                                                Reserva
                                            </span>
                                            <a
                                                className="admin-bookings-mobile-card__number"
                                                href={`/admin/locacoes/${item.id}`}
                                            >
                                                {item.booking_number}
                                            </a>
                                        </div>
                                        <StatusBadge value={item.status} />
                                    </header>

                                    <div className="admin-bookings-mobile-card__body">
                                        <div className="admin-bookings-mobile-card__field admin-bookings-mobile-card__field--wide">
                                            <span>Cliente</span>
                                            <strong>{item.customer.name}</strong>
                                            {item.customer.clinic_name ? (
                                                <small>{item.customer.clinic_name}</small>
                                            ) : null}
                                        </div>

                                        <div className="admin-bookings-mobile-card__field admin-bookings-mobile-card__field--wide">
                                            <span>Sala</span>
                                            <strong>{item.room.name}</strong>
                                        </div>

                                        <div className="admin-bookings-mobile-card__field">
                                            <span>Primeiro horário</span>
                                            <strong>
                                                {item.occurrences[0] ? (
                                                    <DateTime value={item.occurrences[0].starts_at} />
                                                ) : (
                                                    '—'
                                                )}
                                            </strong>
                                        </div>

                                        <div className="admin-bookings-mobile-card__field">
                                            <span>Total</span>
                                            <strong>
                                                <Money value={item.total} />
                                            </strong>
                                        </div>
                                    </div>

                                    <a
                                        className="button button--secondary admin-bookings-mobile-card__action"
                                        href={`/admin/locacoes/${item.id}`}
                                    >
                                        Ver detalhes
                                    </a>
                                </article>
                            ))}
                        </section>
                    </>
                )}
            </div>
        </AdminLayout>
    );
}
