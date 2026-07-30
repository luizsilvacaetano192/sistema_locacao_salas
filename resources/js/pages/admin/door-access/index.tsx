import { useForm } from '@inertiajs/react';
import { Eye, EyeOff, KeyRound, Save } from 'lucide-react';
import { FormEvent, useState } from 'react';
import AdminLayout from '../../../layouts/admin-layout';

type Room = {
    id: string;
    slug: string;
    name: string;
    is_active: boolean;
    door_access_code: string;
    door_access_instructions: string;
};

function DoorCodeForm({ room }: { room: Room }) {
    const [visible, setVisible] = useState(false);
    const form = useForm({
        door_access_code: room.door_access_code ?? '',
        door_access_instructions: room.door_access_instructions ?? '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.put(`/admin/senhas-das-portas/${room.slug}`, {
            preserveScroll: true,
        });
    };

    return (
        <form className="door-access-form" onSubmit={submit}>
            <header className="door-access-form__header">
                <span className="door-access-form__icon" aria-hidden="true">
                    <KeyRound size={22} />
                </span>

                <div className="door-access-form__identity">
                    <strong>{room.name}</strong>
                    <span
                        className={`door-access-form__status ${
                            room.is_active
                                ? 'door-access-form__status--active'
                                : 'door-access-form__status--inactive'
                        }`}
                    >
                        {room.is_active ? 'Sala ativa' : 'Sala inativa'}
                    </span>
                </div>
            </header>

            <div className="door-access-form__fields">
                <div className="door-access-field">
                    <label htmlFor={`door-code-${room.id}`}>
                        Senha / código da porta
                    </label>

                    <div className="door-access-password">
                        <input
                            id={`door-code-${room.id}`}
                            type={visible ? 'text' : 'password'}
                            value={form.data.door_access_code}
                            onChange={(event) =>
                                form.setData(
                                    'door_access_code',
                                    event.target.value,
                                )
                            }
                            placeholder="Ex.: 4829#"
                            autoComplete="off"
                        />

                        <button
                            type="button"
                            className="door-access-password__toggle"
                            onClick={() =>
                                setVisible((current) => !current)
                            }
                            aria-label={
                                visible ? 'Ocultar senha' : 'Mostrar senha'
                            }
                        >
                            {visible ? (
                                <EyeOff size={19} />
                            ) : (
                                <Eye size={19} />
                            )}
                        </button>
                    </div>

                    <small className="door-access-field__help">
                        Informe exatamente a sequência usada para liberar a porta.
                    </small>

                    {form.errors.door_access_code ? (
                        <small className="field-error">
                            {form.errors.door_access_code}
                        </small>
                    ) : null}
                </div>

                <div className="door-access-field door-access-field--instructions">
                    <label htmlFor={`door-instructions-${room.id}`}>
                        Instruções para liberação da porta
                    </label>

                    <textarea
                        id={`door-instructions-${room.id}`}
                        value={form.data.door_access_instructions}
                        onChange={(event) =>
                            form.setData(
                                'door_access_instructions',
                                event.target.value,
                            )
                        }
                        placeholder="Ex.: Digite a senha, pressione # e puxe a porta após o sinal verde."
                        rows={4}
                    />

                    <small className="door-access-field__help">
                        Essas instruções serão exibidas ao cliente junto com a senha.
                    </small>

                    {form.errors.door_access_instructions ? (
                        <small className="field-error">
                            {form.errors.door_access_instructions}
                        </small>
                    ) : null}
                </div>
            </div>

            <div className="door-access-form__actions">
                <button
                    className="button button--primary door-access-form__save"
                    type="submit"
                    disabled={form.processing}
                >
                    <Save size={18} />
                    {form.processing ? 'Salvando...' : 'Salvar acesso'}
                </button>
            </div>
        </form>
    );
}

export default function DoorAccessIndex({ rooms }: { rooms: Room[] }) {
    return (
        <AdminLayout title="Senhas das portas">
            <div className="page-heading door-access-page__heading">
                <span className="eyebrow">Controle de acesso</span>
                <h1>Senhas das portas</h1>
                <p>
                    Cadastre a senha e as instruções de liberação de cada sala.
                    O cliente verá as duas informações juntas após a confirmação
                    da reserva.
                </p>
            </div>

            {rooms.length > 0 ? (
                <section className="door-access-list" aria-label="Acessos das salas">
                    {rooms.map((room) => (
                        <DoorCodeForm key={room.id} room={room} />
                    ))}
                </section>
            ) : (
                <section className="card empty-state">
                    <KeyRound size={34} />
                    <h2>Nenhuma sala cadastrada</h2>
                    <p>
                        Cadastre uma sala antes de definir a senha da porta.
                    </p>
                </section>
            )}
        </AdminLayout>
    );
}
