import { Link, router, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    LoaderCircle,
    Trash2,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import PhotoCarousel from '../../../components/photo-carousel';
import { EmptyState, Money, StatusBadge } from '../../../components/ui';
import AdminLayout from '../../../layouts/admin-layout';
import type { Pagination, Room } from '../../../types';

type AdminRoom = Room & {
    bookings_count: number;
    sort_order: number;
};


type Flash = {
    room_saved?: {
        name: string;
        action: 'created' | 'updated';
    } | null;
    room_deleted?: {
        name: string;
    } | null;
};

export default function AdminRooms({
    rooms,
}: {
    rooms: Pagination<AdminRoom>;
}) {
    const flash = (usePage().props.flash ?? {}) as Flash;
    const [showSuccess, setShowSuccess] = useState(
        Boolean(flash.room_saved || flash.room_deleted),
    );
    const [roomToDelete, setRoomToDelete] =
        useState<AdminRoom | null>(null);
    const [deleting, setDeleting] = useState(false);

    useEffect(() => {
        if (!flash.room_saved && !flash.room_deleted) {
            return;
        }

        setShowSuccess(true);
        const timeout = window.setTimeout(
            () => setShowSuccess(false),
            4500,
        );

        return () => window.clearTimeout(timeout);
    }, [flash.room_saved, flash.room_deleted]);

    const closeDeleteModal = () => {
        if (deleting) {
            return;
        }

        setRoomToDelete(null);
    };

    const removeRoom = () => {
        if (!roomToDelete || deleting) {
            return;
        }

        setDeleting(true);

        router.delete(`/admin/salas/${roomToDelete.slug}`, {
            preserveScroll: true,
            onSuccess: () => {
                setRoomToDelete(null);
            },
            onFinish: () => {
                setDeleting(false);
            },
        });
    };

    const successTitle = flash.room_deleted
        ? 'Sala removida!'
        : flash.room_saved?.action === 'created'
          ? 'Sala cadastrada!'
          : 'Sala atualizada!';

    const successName =
        flash.room_deleted?.name ?? flash.room_saved?.name;

    return (
        <AdminLayout title="Salas">
            {showSuccess && successName ? (
                <div className="success-modal-backdrop">
                    <section
                        className="success-modal"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="room-success-title"
                    >
                        <button
                            className="success-modal__close"
                            type="button"
                            onClick={() => setShowSuccess(false)}
                            aria-label="Fechar mensagem"
                        >
                            <X size={20} />
                        </button>

                        <div className="success-modal__icon">
                            <CheckCircle2 size={52} />
                        </div>

                        <span className="eyebrow">
                            Operação concluída
                        </span>

                        <h2 id="room-success-title">
                            {successTitle}
                        </h2>

                        <p>
                            <strong>{successName}</strong>{' '}
                            {flash.room_deleted
                                ? 'foi removida da lista de salas.'
                                : 'foi salva com sucesso.'}
                        </p>

                        <button
                            className="button button--primary"
                            type="button"
                            onClick={() => setShowSuccess(false)}
                        >
                            Ver lista de salas
                        </button>
                    </section>
                </div>
            ) : null}

            {roomToDelete ? (
                <div
                    className="delete-modal-backdrop"
                    onMouseDown={(event) => {
                        if (event.currentTarget === event.target) {
                            closeDeleteModal();
                        }
                    }}
                >
                    <section
                        className="delete-modal"
                        role="alertdialog"
                        aria-modal="true"
                        aria-labelledby="delete-room-title"
                        aria-describedby="delete-room-description"
                    >
                        <button
                            className="delete-modal__close"
                            type="button"
                            onClick={closeDeleteModal}
                            disabled={deleting}
                            aria-label="Fechar confirmação"
                        >
                            <X size={20} />
                        </button>

                        <div className="delete-modal__icon">
                            <AlertTriangle size={42} />
                        </div>

                        <span className="eyebrow">Atenção</span>

                        <h2 id="delete-room-title">
                            Remover esta sala?
                        </h2>

                        <p id="delete-room-description">
                            A sala <strong>{roomToDelete.name}</strong>{' '}
                            deixará de aparecer para novas locações.
                            As locações já registradas serão preservadas
                            no histórico.
                        </p>

                        {roomToDelete.bookings_count > 0 ? (
                            <div className="delete-modal__warning">
                                Esta sala possui{' '}
                                <strong>
                                    {roomToDelete.bookings_count}{' '}
                                    {roomToDelete.bookings_count === 1
                                        ? 'locação registrada'
                                        : 'locações registradas'}
                                </strong>
                                .
                            </div>
                        ) : null}

                        <div className="delete-modal__actions">
                            <button
                                className="button button--secondary"
                                type="button"
                                onClick={closeDeleteModal}
                                disabled={deleting}
                            >
                                Cancelar
                            </button>

                            <button
                                className="button button--danger"
                                type="button"
                                onClick={removeRoom}
                                disabled={deleting}
                            >
                                {deleting ? (
                                    <LoaderCircle
                                        className="spin"
                                        size={18}
                                    />
                                ) : (
                                    <Trash2 size={18} />
                                )}
                                {deleting
                                    ? 'Removendo...'
                                    : 'Remover sala'}
                            </button>
                        </div>
                    </section>
                </div>
            ) : null}

            <div className="page-heading page-heading--action">
                <div>
                    <span className="eyebrow">Catálogo</span>
                    <h1>Salas</h1>
                </div>

                <Link
                    className="button button--primary"
                    href="/admin/salas/create"
                >
                    Cadastrar sala
                </Link>
            </div>

            {rooms.data.length ? (
                <div className="admin-room-grid">
                    {rooms.data.map((room) => (
                        <article
                            className="card admin-room-card"
                            key={room.id}
                        >
                            <div className="admin-room-card__media">
                                <PhotoCarousel
                                    photos={room.photos}
                                    roomName={room.name}
                                    compact
                                />
                            </div>

                            <div className="admin-room-card__content">
                                <div className="room-card__title">
                                    <h2>{room.name}</h2>
                                    <StatusBadge
                                        value={
                                            room.is_active
                                                ? 'confirmed'
                                                : 'cancelled'
                                        }
                                    />
                                </div>

                                <p>
                                    <Money
                                        value={room.price_per_hour}
                                    />{' '}
                                    por hora · {room.bookings_count}{' '}
                                    {room.bookings_count === 1
                                        ? 'locação'
                                        : 'locações'}
                                </p>

                                <div className="admin-room-card__actions">
                                    <Link
                                        className="button button--secondary"
                                        href={`/admin/salas/${room.slug}/edit`}
                                    >
                                        Editar sala
                                    </Link>

                                    <button
                                        className="button button--danger"
                                        type="button"
                                        onClick={() =>
                                            setRoomToDelete(room)
                                        }
                                    >
                                        <Trash2 size={17} />
                                        Remover
                                    </button>
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
            ) : (
                <EmptyState
                    title="Nenhuma sala cadastrada"
                    description="Cadastre a primeira sala e envie suas fotos."
                    actionHref="/admin/salas/create"
                    actionLabel="Cadastrar sala"
                />
            )}
        </AdminLayout>
    );
}
