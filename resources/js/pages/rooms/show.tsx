import { Link } from '@inertiajs/react';
import { CheckCircle2, Clock3, UsersRound } from 'lucide-react';
import AppLayout from '../../layouts/app-layout';
import PhotoCarousel from '../../components/photo-carousel';
import { Money } from '../../components/ui';
import type { Room } from '../../types';

const weekdays = [
    'Segunda',
    'Terça',
    'Quarta',
    'Quinta',
    'Sexta',
    'Sábado',
    'Domingo',
];

export default function RoomShow({ room }: { room: Room }) {
    return (
        <AppLayout title={room.name}>
            <div className="detail-grid room-show-grid room-show-grid--stable">
                <section
                    className="room-gallery room-gallery--stable"
                    aria-label={`Galeria de fotos de ${room.name}`}
                >
                    <PhotoCarousel
                        photos={room.photos}
                        roomName={room.name}
                    />
                </section>

                <section className="card room-detail room-detail--stable">
                    <span className="eyebrow">Sala disponível</span>
                    <h1>{room.name}</h1>
                    <p>{room.description}</p>

                    <div className="detail-price">
                        <Money value={room.price_per_hour} />
                        <small>por hora</small>
                    </div>

                    <div className="meta room-detail__capacity">
                        <UsersRound size={19} aria-hidden="true" />
                        Capacidade para {room.capacity}{' '}
                        {room.capacity === 1 ? 'pessoa' : 'pessoas'}
                    </div>

                    <div className="room-detail__amenities">
                        <h2>Comodidades</h2>
                        <ul className="amenities amenities--large">
                            {room.amenities.map((item) => (
                                <li key={item}>
                                    <CheckCircle2
                                        size={17}
                                        aria-hidden="true"
                                    />
                                    {item}
                                </li>
                            ))}
                        </ul>
                    </div>

                    <Link
                        className="button button--primary button--full"
                        href={`/locacoes/nova?room=${room.id}`}
                    >
                        Selecionar esta sala
                    </Link>
                </section>
            </div>

            <section className="card section-card room-hours">
                <div className="section-heading-inline">
                    <div>
                        <span className="eyebrow">Planeje seu atendimento</span>
                        <h2>
                            <Clock3 aria-hidden="true" /> Horários de funcionamento
                        </h2>
                    </div>
                </div>

                <div className="hours-grid">
                    {room.operating_hours?.map((hour) => (
                        <div
                            key={hour.weekday}
                            className={hour.is_closed ? 'is-closed' : ''}
                        >
                            <strong>{weekdays[hour.weekday - 1]}</strong>
                            <span>
                                {hour.is_closed
                                    ? 'Fechado'
                                    : `${hour.opens_at.slice(0, 5)} às ${hour.closes_at.slice(0, 5)}`}
                            </span>
                        </div>
                    ))}
                </div>
            </section>
        </AppLayout>
    );
}
