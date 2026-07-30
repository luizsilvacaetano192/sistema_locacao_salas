import { router, useForm } from '@inertiajs/react';
import { ImagePlus, Images, Star, Trash2, X } from 'lucide-react';
import { ChangeEvent, FormEvent, useEffect, useMemo, useRef } from 'react';
import AdminLayout from '../../../layouts/admin-layout';
import { Button, Input, Textarea } from '../../../components/ui';

type Hour = {
    weekday: number;
    opens_at: string;
    closes_at: string;
    is_closed: boolean;
};

type Photo = {
    id: string;
    url: string;
    alt_text?: string;
    is_cover: boolean;
};

type Room = {
    id: string;
    slug: string;
    name: string;
    description: string;
    capacity: number;
    price_per_hour: number;
    amenities: string[];
    is_active: boolean;
    sort_order: number;
    door_access_code: string;
    door_access_instructions: string;
    photos: Photo[];
    operating_hours: Hour[];
};

type RoomFormData = {
    name: string;
    description: string;
    capacity: number;
    price_per_hour: number;
    amenities: string;
    is_active: boolean;
    sort_order: number;
    door_access_code: string;
    door_access_instructions: string;
    operating_hours: Hour[];
    photos: File[];
    cover_photo_index: number | null;
};

const days = ['Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'];

export default function RoomForm({
    room,
    defaultOperatingHours,
}: {
    room: Room | null;
    defaultOperatingHours: Hour[];
}) {
    const fileInputRef = useRef<HTMLInputElement>(null);
    const form = useForm<RoomFormData>({
        name: room?.name ?? '',
        description: room?.description ?? '',
        capacity: room?.capacity ?? 2,
        price_per_hour: room?.price_per_hour ?? 60,
        amenities: (room?.amenities ?? []).join(', '),
        is_active: room?.is_active ?? true,
        sort_order: room?.sort_order ?? 0,
        door_access_code: room?.door_access_code ?? '',
        door_access_instructions: room?.door_access_instructions ?? '',
        operating_hours: room?.operating_hours?.length ? room.operating_hours : defaultOperatingHours,
        photos: [],
        cover_photo_index: null,
    });

    const photoPreviews = useMemo(
        () => form.data.photos.map((file) => ({ file, url: URL.createObjectURL(file) })),
        [form.data.photos],
    );

    useEffect(() => {
        return () => photoPreviews.forEach((preview) => URL.revokeObjectURL(preview.url));
    }, [photoPreviews]);

    const updateHour = (index: number, key: keyof Hour, value: string | boolean) => {
        const hours = [...form.data.operating_hours];
        hours[index] = { ...hours[index], [key]: value };
        form.setData('operating_hours', hours);
    };

    const addPhotos = (event: ChangeEvent<HTMLInputElement>) => {
        const selectedFiles = Array.from(event.target.files ?? []);

        if (!selectedFiles.length) {
            return;
        }

        const nextFiles = [...form.data.photos, ...selectedFiles];
        form.setData('photos', nextFiles);

        if (!room?.photos.some((photo) => photo.is_cover) && form.data.cover_photo_index === null) {
            form.setData('cover_photo_index', form.data.photos.length);
        }

        event.target.value = '';
    };

    const removePendingPhoto = (index: number) => {
        const nextFiles = form.data.photos.filter((_, photoIndex) => photoIndex !== index);
        let nextCoverIndex = form.data.cover_photo_index;

        if (nextCoverIndex === index) {
            nextCoverIndex = nextFiles.length > 0 && !room?.photos.some((photo) => photo.is_cover) ? 0 : null;
        } else if (nextCoverIndex !== null && nextCoverIndex > index) {
            nextCoverIndex -= 1;
        }

        form.setData((current) => ({
            ...current,
            photos: nextFiles,
            cover_photo_index: nextCoverIndex,
        }));
    };

    const selectPendingCover = (index: number) => {
        form.setData('cover_photo_index', index);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        const payload = {
            ...form.data,
            amenities: form.data.amenities
                .split(',')
                .map((item) => item.trim())
                .filter(Boolean),
            _method: room ? 'put' : 'post',
        };

        form.transform(() => payload);
        form.submit('post', room ? `/admin/salas/${room.slug}` : '/admin/salas', {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => form.transform((data) => data),
        });
    };

    return (
        <AdminLayout title={room ? 'Editar sala' : 'Cadastrar sala'}>
            <div className="page-heading">
                <span className="eyebrow">{room ? 'Editar' : 'Nova'} sala</span>
                <h1>{room?.name ?? 'Cadastrar sala'}</h1>
                <p>Cadastre uma foto de capa e adicione todas as imagens que desejar para o carrossel da sala.</p>
            </div>

            <form onSubmit={submit} className="form-stack">
                <section className="card form-grid">
                    <Input label="Nome da sala" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} error={form.errors.name} required />
                    <Input label="Capacidade" type="number" min={1} value={form.data.capacity} onChange={(event) => form.setData('capacity', Number(event.target.value))} error={form.errors.capacity} />
                    <Input label="Valor por hora" type="number" min={0} step="0.01" value={form.data.price_per_hour} onChange={(event) => form.setData('price_per_hour', Number(event.target.value))} error={form.errors.price_per_hour} />
                    <Input label="Ordem de exibição" type="number" value={form.data.sort_order} onChange={(event) => form.setData('sort_order', Number(event.target.value))} />
                    <div className="field-span door-code-admin-field">
                        <Input
                            label="Senha / código de liberação da porta"
                            value={form.data.door_access_code}
                            onChange={(event) => form.setData('door_access_code', event.target.value)}
                            error={form.errors.door_access_code}
                            placeholder="Ex.: 4829# ou 739201"
                            autoComplete="off"
                        />
                        <p className="field-help">Este código será mostrado somente ao cliente da reserva, após a confirmação do pagamento.</p>
                    </div>
                    <div className="field-span door-code-admin-field">
                        <Textarea
                            label="Instruções para liberação da porta"
                            rows={3}
                            value={form.data.door_access_instructions}
                            onChange={(event) => form.setData('door_access_instructions', event.target.value)}
                            error={form.errors.door_access_instructions}
                            placeholder="Ex.: Digite a senha, pressione # e puxe a porta após o sinal verde."
                        />
                        <p className="field-help">As instruções aparecerão junto com a senha para o cliente.</p>
                    </div>
                    <div className="field-span">
                        <Textarea label="Descrição" rows={4} value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} error={form.errors.description} />
                    </div>
                    <div className="field-span">
                        <Input label="Comodidades (separadas por vírgula)" value={form.data.amenities} onChange={(event) => form.setData('amenities', event.target.value)} error={form.errors.amenities} />
                    </div>
                    <label className="check-row field-span">
                        <input type="checkbox" checked={form.data.is_active} onChange={(event) => form.setData('is_active', event.target.checked)} />
                        Sala ativa e disponível para locação
                    </label>
                </section>

                <section className="card section-card room-photo-section">
                    <div className="room-photo-section__heading">
                        <div>
                            <span className="eyebrow">Galeria da sala</span>
                            <h2><Images size={22} />Fotos da sala</h2>
                            <p>Escolha uma capa e visualize todas as imagens antes de salvar.</p>
                        </div>
                        <button className="button button--secondary" type="button" onClick={() => fileInputRef.current?.click()}>
                            <ImagePlus size={18} />Adicionar fotos
                        </button>
                    </div>

                    <input
                        ref={fileInputRef}
                        className="room-photo-input"
                        type="file"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        onChange={addPhotos}
                    />

                    <button className="room-photo-dropzone" type="button" onClick={() => fileInputRef.current?.click()}>
                        <ImagePlus size={34} />
                        <strong>Selecionar imagens da sala</strong>
                        <span>JPG, PNG ou WEBP, com até 8 MB por imagem.</span>
                    </button>

                    {form.errors.photos ? <small className="field-error">{form.errors.photos}</small> : null}
                    {form.errors.cover_photo_index ? <small className="field-error">{form.errors.cover_photo_index}</small> : null}

                    {photoPreviews.length > 0 ? (
                        <div className="photo-group">
                            <div className="photo-group__heading">
                                <div>
                                    <h3>Novas fotos</h3>
                                    <p>{photoPreviews.length} {photoPreviews.length === 1 ? 'imagem selecionada' : 'imagens selecionadas'} aguardando salvamento.</p>
                                </div>
                            </div>
                            <div className="photo-manager photo-manager--pending">
                                {photoPreviews.map((preview, index) => {
                                    const isCover = form.data.cover_photo_index === index;

                                    return (
                                        <article className={`photo-card ${isCover ? 'photo-card--cover' : ''}`} key={`${preview.file.name}-${preview.file.lastModified}-${index}`}>
                                            <div className="photo-card__image">
                                                <img src={preview.url} alt={`Pré-visualização ${index + 1}`} />
                                                {isCover ? <span className="photo-cover-badge"><Star size={14} fill="currentColor" />Capa</span> : null}
                                                <button className="photo-card__remove" type="button" onClick={() => removePendingPhoto(index)} aria-label="Remover foto selecionada">
                                                    <X size={17} />
                                                </button>
                                            </div>
                                            <div className="photo-card__footer">
                                                <div className="photo-card__name" title={preview.file.name}>{preview.file.name}</div>
                                                <button className={`photo-cover-button ${isCover ? 'active' : ''}`} type="button" onClick={() => selectPendingCover(index)}>
                                                    <Star size={15} />{isCover ? 'Foto de capa' : 'Definir como capa'}
                                                </button>
                                            </div>
                                        </article>
                                    );
                                })}
                            </div>
                        </div>
                    ) : null}

                    {room?.photos?.length ? (
                        <div className="photo-group">
                            <div className="photo-group__heading">
                                <div>
                                    <h3>Fotos cadastradas</h3>
                                    <p>{room.photos.length} {room.photos.length === 1 ? 'foto salva' : 'fotos salvas'} na galeria.</p>
                                </div>
                            </div>
                            <div className="photo-manager">
                                {room.photos.map((photo) => (
                                    <article className={`photo-card ${photo.is_cover ? 'photo-card--cover' : ''}`} key={photo.id}>
                                        <div className="photo-card__image">
                                            <img src={photo.url} alt={photo.alt_text ?? room.name} />
                                            {photo.is_cover ? <span className="photo-cover-badge"><Star size={14} fill="currentColor" />Capa</span> : null}
                                        </div>
                                        <div className="photo-card__footer">
                                            <button
                                                className={`photo-cover-button ${photo.is_cover ? 'active' : ''}`}
                                                type="button"
                                                disabled={photo.is_cover}
                                                onClick={() => router.post(`/admin/salas/${room.slug}/fotos/${photo.id}/capa`, {}, { preserveScroll: true })}
                                            >
                                                <Star size={15} />{photo.is_cover ? 'Foto de capa' : 'Definir como capa'}
                                            </button>
                                            <button
                                                className="photo-delete-button"
                                                type="button"
                                                onClick={() => confirm('Remover esta foto da sala?') && router.delete(`/admin/salas/${room.slug}/fotos/${photo.id}`, { preserveScroll: true })}
                                            >
                                                <Trash2 size={15} />Remover
                                            </button>
                                        </div>
                                    </article>
                                ))}
                            </div>
                        </div>
                    ) : null}
                </section>

                <section className="card section-card">
                    <h2>Horários de funcionamento</h2>
                    <div className="hours-editor">
                        {form.data.operating_hours.map((hour, index) => (
                            <div key={hour.weekday}>
                                <strong>{days[hour.weekday - 1]}</strong>
                                <label className="check-row">
                                    <input type="checkbox" checked={hour.is_closed} onChange={(event) => updateHour(index, 'is_closed', event.target.checked)} />
                                    Fechado
                                </label>
                                <input type="time" value={hour.opens_at ?? ''} disabled={hour.is_closed} onChange={(event) => updateHour(index, 'opens_at', event.target.value)} />
                                <span>até</span>
                                <input type="time" value={hour.closes_at ?? ''} disabled={hour.is_closed} onChange={(event) => updateHour(index, 'closes_at', event.target.value)} />
                            </div>
                        ))}
                    </div>
                </section>

                <Button type="submit" disabled={form.processing}>{room ? 'Salvar alterações' : 'Cadastrar sala'}</Button>
            </form>
        </AdminLayout>
    );
}
