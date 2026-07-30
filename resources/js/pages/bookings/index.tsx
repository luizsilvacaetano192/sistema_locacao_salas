import { Link } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import { DateTime, EmptyState, Money, StatusBadge } from '../../components/ui';
import AppLayout from '../../layouts/app-layout';
import type { Pagination } from '../../types';

type Booking = {
    id: string;
    booking_number: string;
    type: string;
    status: string;
    total: number;
    room: {
        name: string;
        door_access_code?: string | null;
        door_access_code_available?: boolean;
        door_access_instructions?: string | null;
        photos: Array<{ url: string }>;
    };
    occurrences: Array<{ starts_at: string }>;
    created_at: string;
};

export default function BookingIndex({ bookings }: { bookings: Pagination<Booking> }) {
    return (
        <AppLayout title="Minhas locações">
            <div className="page-heading page-heading--action">
                <div><span className="eyebrow">Sua agenda</span><h1>Minhas locações</h1></div>
                <Link className="button button--primary" href="/locacoes/nova">Nova locação</Link>
            </div>
            {bookings.data.length ? (
                <div className="list-cards">
                    {bookings.data.map((booking) => (
                        <Link href={`/locacoes/${booking.id}`} className="booking-card" key={booking.id}>
                            {booking.room.photos[0] ? <img src={booking.room.photos[0].url} alt={booking.room.name} /> : <div className="booking-card__placeholder" />}
                            <div className="booking-card__main">
                                <small>{booking.booking_number}</small>
                                <h2>{booking.room.name}</h2>
                                <p>{booking.occurrences[0] ? <DateTime value={booking.occurrences[0].starts_at} /> : 'Sem ocorrência'}</p>
                                <StatusBadge value={booking.status} />
                                {booking.room.door_access_code_available && booking.room.door_access_code ? (
                                    <div className="booking-card__access">
                                        <KeyRound size={17} />
                                        <span>Senha da porta</span>
                                        <strong>{booking.room.door_access_code}</strong>
                                        {booking.room.door_access_instructions ? <small>{booking.room.door_access_instructions}</small> : null}
                                    </div>
                                ) : null}
                            </div>
                            <strong className="booking-card__price"><Money value={booking.total} /></strong>
                        </Link>
                    ))}
                </div>
            ) : <EmptyState title="Nenhuma locação" description="Faça sua primeira reserva de sala." actionHref="/locacoes/nova" actionLabel="Reservar uma sala" />}
        </AppLayout>
    );
}
