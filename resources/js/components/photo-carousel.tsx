import { useEffect, useMemo, useState } from 'react';
import { ChevronLeft, ChevronRight, ImageOff } from 'lucide-react';
import type { RoomPhoto } from '../types';

type PhotoCarouselProps = {
    photos: RoomPhoto[];
    roomName: string;
    compact?: boolean;
};

export default function PhotoCarousel({
    photos,
    roomName,
    compact = false,
}: PhotoCarouselProps) {
    const availablePhotos = useMemo(
        () => photos.filter((photo) => Boolean(photo?.url)),
        [photos],
    );

    const photoSignature = useMemo(
        () => availablePhotos.map((photo) => `${photo.id}:${photo.url}`).join('|'),
        [availablePhotos],
    );

    const [index, setIndex] = useState(0);
    const [failedPhotoIds, setFailedPhotoIds] = useState<string[]>([]);
    const [loadedPhotoIds, setLoadedPhotoIds] = useState<string[]>([]);

    useEffect(() => {
        setIndex(0);
        setFailedPhotoIds([]);
        setLoadedPhotoIds([]);
    }, [photoSignature]);

    const visiblePhotos = useMemo(
        () =>
            availablePhotos.filter(
                (photo) => !failedPhotoIds.includes(String(photo.id)),
            ),
        [availablePhotos, failedPhotoIds],
    );

    useEffect(() => {
        if (visiblePhotos.length === 0) {
            setIndex(0);
            return;
        }

        if (index >= visiblePhotos.length) {
            setIndex(visiblePhotos.length - 1);
        }
    }, [index, visiblePhotos.length]);

    const currentPhoto = visiblePhotos[index];
    const currentPhotoId = currentPhoto ? String(currentPhoto.id) : null;

    useEffect(() => {
        if (!currentPhoto || !currentPhotoId) {
            return;
        }

        if (
            loadedPhotoIds.includes(currentPhotoId) ||
            failedPhotoIds.includes(currentPhotoId)
        ) {
            return;
        }

        let active = true;
        const image = new Image();

        image.onload = () => {
            if (!active) {
                return;
            }

            setLoadedPhotoIds((current) =>
                current.includes(currentPhotoId)
                    ? current
                    : [...current, currentPhotoId],
            );
        };

        image.onerror = () => {
            if (!active) {
                return;
            }

            setFailedPhotoIds((current) =>
                current.includes(currentPhotoId)
                    ? current
                    : [...current, currentPhotoId],
            );
        };

        image.src = currentPhoto.url;

        return () => {
            active = false;
            image.onload = null;
            image.onerror = null;
        };
    }, [currentPhoto, currentPhotoId, failedPhotoIds, loadedPhotoIds]);

    if (!currentPhoto || !currentPhotoId) {
        return (
            <div
                className={`room-photo-carousel room-photo-carousel--empty ${
                    compact
                        ? 'room-photo-carousel--compact'
                        : 'room-photo-carousel--detail'
                }`}
                role="img"
                aria-label={`Fotos indisponíveis de ${roomName}`}
            >
                <ImageOff size={42} aria-hidden="true" />
                <strong>{roomName}</strong>
                <span>Fotos em breve</span>
            </div>
        );
    }

    const isLoaded = loadedPhotoIds.includes(currentPhotoId);
    const photoNumber = index + 1;
    const totalPhotos = visiblePhotos.length;

    const previous = () => {
        setIndex((current) => (current - 1 + totalPhotos) % totalPhotos);
    };

    const next = () => {
        setIndex((current) => (current + 1) % totalPhotos);
    };

    return (
        <div
            className={`room-photo-carousel ${
                compact
                    ? 'room-photo-carousel--compact'
                    : 'room-photo-carousel--detail'
            }`}
            role="region"
            aria-roledescription="carrossel de fotos"
            aria-label={`${roomName}, foto ${photoNumber} de ${totalPhotos}`}
        >
            <div className="room-photo-carousel__viewport">
                <div
                    className="room-photo-carousel__photo-badge"
                    aria-live="polite"
                >
                    Foto {photoNumber} de {totalPhotos}
                </div>
                <div
                    className={`room-photo-carousel__photo${
                        isLoaded ? ' is-loaded' : ''
                    }`}
                    style={
                        isLoaded
                            ? {
                                  backgroundImage: `url(${JSON.stringify(
                                      currentPhoto.url,
                                  )})`,
                              }
                            : undefined
                    }
                    aria-hidden="true"
                />

                {!isLoaded ? (
                    <div
                        className="room-photo-carousel__loading"
                        aria-hidden="true"
                    >
                        <span />
                    </div>
                ) : null}

                {totalPhotos > 1 ? (
                    <>
                        <button
                            type="button"
                            className="room-photo-carousel__arrow room-photo-carousel__arrow--left"
                            onClick={previous}
                            aria-label="Mostrar foto anterior"
                        >
                            <ChevronLeft aria-hidden="true" />
                        </button>

                        <button
                            type="button"
                            className="room-photo-carousel__arrow room-photo-carousel__arrow--right"
                            onClick={next}
                            aria-label="Mostrar próxima foto"
                        >
                            <ChevronRight aria-hidden="true" />
                        </button>

                        <div
                            className="room-photo-carousel__dots"
                            aria-label="Selecionar foto"
                        >
                            {visiblePhotos.map((photo, photoIndex) => (
                                <button
                                    key={photo.id}
                                    type="button"
                                    className={
                                        photoIndex === index ? 'active' : ''
                                    }
                                    onClick={() => setIndex(photoIndex)}
                                    aria-label={`Mostrar foto ${photoIndex + 1}`}
                                    aria-current={
                                        photoIndex === index
                                            ? 'true'
                                            : undefined
                                    }
                                />
                            ))}
                        </div>
                    </>
                ) : null}
            </div>
        </div>
    );
}
