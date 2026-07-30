import { Link, useForm, usePage } from '@inertiajs/react';
import { Check, Copy, ExternalLink, FileSignature, KeyRound, LockKeyhole, X } from 'lucide-react';
import { FormEvent, useEffect, useState } from 'react';
import PhotoCarousel from '../../components/photo-carousel';
import { Button, DateTime, Input, Money, StatusBadge, Textarea } from '../../components/ui';
import AppLayout from '../../layouts/app-layout';
import type { SharedProps } from '../../types';

type Occurrence = {
    id: string;
    starts_at: string;
    ends_at: string;
    status: string;
    price: number;
    can_complete: boolean;
    checklist?: { items: Record<string, boolean>; notes?: string };
    feedback?: { rating: number; comment?: string };
};

type Booking = {
    id: string;
    booking_number: string;
    type: string;
    status: string;
    total: number;
    notes?: string;
    room: {
        name: string;
        door_access_code?: string | null;
        door_access_code_available?: boolean;
        door_access_instructions?: string | null;
        photos: Array<{ id: string; url: string; alt_text: string }>;
    };
    occurrences: Occurrence[];
    payment?: { status: string; checkout_url?: string; receipt_url?: string };
    contract?: { id: string; number: string; status: string; has_generated_pdf: boolean; has_signed_pdf: boolean };
};

export default function BookingShow({ booking, cancellationHours }: { booking: Booking; cancellationHours: number }) {
    const { flash } = usePage<SharedProps>().props;
    const [showAccessModal, setShowAccessModal] = useState(Boolean(flash.show_booking_access));
    const [copied, setCopied] = useState(false);
    const cancelForm = useForm({ reason: '' });
    const completeForm = useForm({
        checklist: {
            windows_closed: false,
            blinds_closed: false,
            lights_off: false,
            air_conditioning_off: false,
            trash_collected: false,
            personal_items_checked: false,
            door_locked: false,
        },
        checklist_notes: '',
        rating: 5,
        comment: '',
    });

    useEffect(() => {
        if (flash.show_booking_access) setShowAccessModal(true);
    }, [flash.show_booking_access]);

    const copyCode = async () => {
        if (!booking.room.door_access_code) return;
        await navigator.clipboard.writeText(booking.room.door_access_code);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 1800);
    };

    const cancel = (event: FormEvent) => {
        event.preventDefault();
        if (confirm('Confirma o cancelamento desta locação?')) {
            cancelForm.post(`/locacoes/${booking.id}/cancelar`);
        }
    };

    const complete = (event: FormEvent, occurrenceId: string) => {
        event.preventDefault();
        completeForm.post(`/locacoes/${booking.id}/ocorrencias/${occurrenceId}/finalizar`, { preserveScroll: true });
    };

    const labels: Record<string, string> = {
        windows_closed: 'Janelas fechadas',
        blinds_closed: 'Persianas fechadas',
        lights_off: 'Luzes apagadas',
        air_conditioning_off: 'Ar-condicionado desligado',
        trash_collected: 'Lixo recolhido',
        personal_items_checked: 'Objetos pessoais conferidos',
        door_locked: 'Porta fechada',
    };

    const accessAvailable = Boolean(booking.room.door_access_code_available && booking.room.door_access_code);

    return (
        <AppLayout title={`Locação ${booking.booking_number}`}>
            <div className="page-heading page-heading--action booking-page-heading">
                <div>
                    <span className="eyebrow">{booking.booking_number}</span>
                    <h1>{booking.room.name}</h1>
                    <StatusBadge value={booking.status} />
                </div>
                <strong className="big-price"><Money value={booking.total} /></strong>
            </div>

            <section className={`door-access-card ${accessAvailable ? 'door-access-card--available' : ''}`}>
                <div className="door-access-card__icon"><KeyRound /></div>
                <div className="door-access-card__content">
                    <span className="eyebrow">Entrada na clínica</span>
                    <h2>Senha de liberação da porta</h2>
                    {accessAvailable ? (
                        <>
                            <div className="door-access-code" aria-label="Senha de liberação da porta">{booking.room.door_access_code}</div>
                            {booking.room.door_access_instructions ? (
                                <div className="door-access-instructions">
                                    <strong>Como liberar a porta</strong>
                                    <p>{booking.room.door_access_instructions}</p>
                                </div>
                            ) : (
                                <p>Digite esta senha no teclado da porta no horário da sua reserva. Não compartilhe com terceiros.</p>
                            )}
                        </>
                    ) : (
                        <>
                            <div className="door-access-waiting"><LockKeyhole /> Aguardando confirmação</div>
                            <p>A senha será liberada aqui automaticamente assim que o pagamento e a reserva forem confirmados.</p>
                        </>
                    )}
                </div>
                {accessAvailable ? (
                    <button type="button" className="button button--gold door-access-card__copy" onClick={copyCode}>
                        {copied ? <Check size={18} /> : <Copy size={18} />}{copied ? 'Copiado' : 'Copiar senha'}
                    </button>
                ) : null}
            </section>

            <div className="detail-grid booking-detail-grid">
                <PhotoCarousel photos={booking.room.photos} roomName={booking.room.name} />
                <section className="card form-stack booking-data-card">
                    <h2>Dados da locação</h2>
                    <p><strong>Modalidade:</strong> {booking.type === 'recurring' ? 'Recorrente' : 'Única'}</p>
                    <p><strong>Pagamento:</strong> {booking.payment ? <StatusBadge value={booking.payment.status} /> : 'Não informado'}</p>
                    {booking.payment?.checkout_url && booking.payment.status === 'pending' ? (
                        <a className="button button--primary" href={booking.payment.checkout_url}>Continuar pagamento <ExternalLink size={17} /></a>
                    ) : null}
                    {booking.payment?.receipt_url ? <a className="button button--secondary" href={booking.payment.receipt_url} target="_blank" rel="noreferrer">Ver comprovante</a> : null}
                    {booking.contract ? (
                        <div className="contract-callout">
                            <FileSignature />
                            <div><strong>Contrato {booking.contract.number}</strong><p>Status: <StatusBadge value={booking.contract.status} /></p></div>
                            <Link className="button button--secondary" href={`/contratos/${booking.contract.id}`}>Abrir contrato</Link>
                        </div>
                    ) : null}
                </section>
            </div>

            <section className="card section-card">
                <h2>Horários reservados</h2>
                <div className="occurrence-list">
                    {booking.occurrences.map((occurrence, index) => (
                        <article key={occurrence.id}>
                            <div><span>#{index + 1}</span><strong><DateTime value={occurrence.starts_at} /></strong><small>até {new Date(occurrence.ends_at).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })}</small></div>
                            <StatusBadge value={occurrence.status} />
                            <Money value={occurrence.price} />
                            {occurrence.can_complete ? (
                                <details>
                                    <summary>Finalizar sala</summary>
                                    <form onSubmit={(event) => complete(event, occurrence.id)} className="checklist-form">
                                        <p>Confirme o estado da sala:</p>
                                        {Object.entries(labels).map(([key, label]) => (
                                            <label className="check-row" key={key}>
                                                <input type="checkbox" checked={completeForm.data.checklist[key as keyof typeof completeForm.data.checklist]} onChange={(event) => completeForm.setData('checklist', { ...completeForm.data.checklist, [key]: event.target.checked })} required />
                                                {label}
                                            </label>
                                        ))}
                                        <Textarea label="Observações" value={completeForm.data.checklist_notes} onChange={(event) => completeForm.setData('checklist_notes', event.target.value)} />
                                        <Input label="Avaliação (1 a 5)" type="number" min={1} max={5} value={completeForm.data.rating} onChange={(event) => completeForm.setData('rating', Number(event.target.value))} />
                                        <Textarea label="Comentário" value={completeForm.data.comment} onChange={(event) => completeForm.setData('comment', event.target.value)} />
                                        <Button type="submit" disabled={completeForm.processing}>Concluir checklist</Button>
                                    </form>
                                </details>
                            ) : null}
                        </article>
                    ))}
                </div>
            </section>

            {['pending_payment', 'pending_contract', 'confirmed'].includes(booking.status) ? (
                <section className="card danger-zone">
                    <h2>Cancelar locação</h2>
                    <p>O cancelamento deve ser realizado com pelo menos {cancellationHours} horas de antecedência.</p>
                    <form onSubmit={cancel} className="form-row">
                        <Input label="Motivo (opcional)" value={cancelForm.data.reason} onChange={(event) => cancelForm.setData('reason', event.target.value)} />
                        <Button type="submit" variant="danger" disabled={cancelForm.processing}>Cancelar locação</Button>
                    </form>
                </section>
            ) : null}

            {showAccessModal ? (
                <div className="success-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="access-modal-title">
                    <div className="success-modal access-success-modal">
                        <button type="button" className="success-modal__close" onClick={() => setShowAccessModal(false)} aria-label="Fechar"><X /></button>
                        <div className="success-modal__icon"><KeyRound size={44} /></div>
                        <span className="eyebrow">Reserva concluída</span>
                        <h2 id="access-modal-title">Sua reserva foi registrada</h2>
                        {accessAvailable ? (
                            <>
                                <p>Guarde a senha abaixo. Ela será utilizada para liberar a porta da clínica no horário reservado.</p>
                                <div className="door-access-code door-access-code--modal">{booking.room.door_access_code}</div>
                                {booking.room.door_access_instructions ? (
                                    <div className="door-access-instructions door-access-instructions--modal">
                                        <strong>Instruções de acesso</strong>
                                        <p>{booking.room.door_access_instructions}</p>
                                    </div>
                                ) : null}
                                <button type="button" className="button button--gold button--full" onClick={copyCode}>{copied ? <Check /> : <Copy />}{copied ? 'Senha copiada' : 'Copiar senha da porta'}</button>
                            </>
                        ) : (
                            <>
                                <div className="door-access-waiting"><LockKeyhole /> Aguardando confirmação</div>
                                <p>A senha da porta aparecerá nesta reserva assim que o pagamento for confirmado.</p>
                            </>
                        )}
                        <button type="button" className="button button--secondary button--full" onClick={() => setShowAccessModal(false)}>Ver detalhes da reserva</button>
                    </div>
                </div>
            ) : null}
        </AppLayout>
    );
}
