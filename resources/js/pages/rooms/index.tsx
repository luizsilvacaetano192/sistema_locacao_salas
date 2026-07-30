import { Link } from '@inertiajs/react';
import { Check, UsersRound } from 'lucide-react';
import AppLayout from '../../layouts/app-layout';
import PhotoCarousel from '../../components/photo-carousel';
import { Money } from '../../components/ui';
import type { Room } from '../../types';

export default function RoomsIndex({ rooms }: { rooms: Room[] }) {
    return (
        <AppLayout title="Salas">
            <section className="hero rooms-hero">
                <div>
                    <span className="eyebrow">Locação simples e segura</span>
                    <h1>Escolha o ambiente ideal para seus atendimentos</h1>
                    <p>
                        Consulte fotos, recursos, disponibilidade e reserve pelo
                        período que precisar.
                    </p>
                </div>

                <Link href="/locacoes/nova" className="button button--primary">
                    Fazer uma locação
                </Link>
            </section>

            {rooms.length ? (
                <div className="room-grid">
                    {rooms.map((room) => (
                        <article className="room-card" key={room.id}>
                            <header className="room-card__header">
                                <h2 title={room.name}>{room.name}</h2>
                                <span className="room-card__capacity">
                                    <UsersRound size={15} aria-hidden="true" />
                                    Até {room.capacity}{' '}
                                    {room.capacity === 1 ? 'pessoa' : 'pessoas'}
                                </span>
                            </header>

                            <div className="room-card__media">
                                <PhotoCarousel
                                    photos={room.photos}
                                    roomName={room.name}
                                    compact
                                />
                            </div>

                            <div className="room-card__content">
                                <p>{room.description}</p>

                                <ul className="amenities room-card__amenities">
                                    {room.amenities.slice(0, 5).map((item) => (
                                        <li key={item}>
                                            <Check size={16} aria-hidden="true" />
                                            {item}
                                        </li>
                                    ))}
                                </ul>
                            </div>

                            <footer className="room-card__footer">
                                <div className="room-card__price">
                                    <strong>
                                        <Money value={room.price_per_hour} />
                                    </strong>
                                    <span>por hora</span>
                                </div>

                                <Link
                                    className="button room-card__details-button"
                                    href={`/salas/${room.slug}`}
                                >
                                    Ver detalhes
                                </Link>
                            </footer>
                        </article>
                    ))}
                </div>
            ) : (
                <section className="card empty-state">
                    <h2>Nenhuma sala disponível no momento</h2>
                    <p>
                        Assim que novos ambientes forem liberados, eles aparecerão
                        nesta página.
                    </p>
                </section>
            )}
        </AppLayout>
    );
}
