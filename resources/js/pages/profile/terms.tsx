import { Link } from '@inertiajs/react';
import {
    ArrowLeft,
    Download,
    Eye,
    FileCheck2,
    FileText,
} from 'lucide-react';

type Acceptance = {
    id: string;
    accepted_at: string;
    file_hash: string;
    term: {
        id: string;
        title: string;
        version: string;
        view_url: string;
        download_url: string;
    };
};

type Props = {
    acceptances: Acceptance[];
};

const formatDate = (value: string): string => {
    if (!value) {
        return 'Data não informada';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat('pt-BR', {
        dateStyle: 'long',
        timeStyle: 'short',
    }).format(date);
};

export default function ProfileTerms({
    acceptances = [],
}: Props) {
    return (
        <main className="profile-terms-page">
            <div className="profile-terms-page__container">
                <div className="profile-terms-page__back">
                    <Link
                        href="/meus-dados"
                        className="button button--secondary"
                    >
                        <ArrowLeft size={17} />
                        Voltar aos meus dados
                    </Link>
                </div>

                <header className="page-heading">
                    <span className="eyebrow">
                        Meus dados
                    </span>

                    <h1>Termos e documentos</h1>

                    <p>
                        Consulte os Termos de Uso aceitos durante
                        seu cadastro e nas atualizações posteriores.
                    </p>
                </header>

                <section className="card section-card">
                    <div className="section-heading">
                        <div>
                            <span className="eyebrow">
                                Documentos aceitos
                            </span>

                            <h2>
                                <FileText size={22} />
                                Histórico de Termos de Uso
                            </h2>

                            <p>
                                Cada versão aceita é mantida para
                                consulta e download.
                            </p>
                        </div>
                    </div>

                    {acceptances.length === 0 ? (
                        <div className="empty-state">
                            <FileText size={36} />

                            <strong>
                                Nenhum aceite encontrado
                            </strong>

                            <p>
                                Não encontramos Termos de Uso
                                associados à sua conta.
                            </p>
                        </div>
                    ) : (
                        <div className="profile-terms-list">
                            {acceptances.map((acceptance) => (
                                <article
                                    key={acceptance.id}
                                    className="profile-terms-card"
                                >
                                    <div className="profile-terms-card__icon">
                                        <FileCheck2 size={28} />
                                    </div>

                                    <div className="profile-terms-card__content">
                                        <h2>
                                            {acceptance.term.title}
                                        </h2>

                                        <p>
                                            Versão aceita:{' '}
                                            <strong>
                                                {
                                                    acceptance.term
                                                        .version
                                                }
                                            </strong>
                                        </p>

                                        <p>
                                            Aceito em:{' '}
                                            <strong>
                                                {formatDate(
                                                    acceptance.accepted_at,
                                                )}
                                            </strong>
                                        </p>

                                        <small
                                            title={
                                                acceptance.file_hash
                                            }
                                        >
                                            Integridade do
                                            documento: SHA-256{' '}
                                            {
                                                acceptance.file_hash
                                            }
                                        </small>
                                    </div>

                                    <div className="profile-terms-card__actions">
                                        <a
                                            className="button button--secondary"
                                            href={
                                                acceptance.term
                                                    .view_url
                                            }
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <Eye size={17} />
                                            Visualizar termo
                                        </a>

                                        <a
                                            className="button button--secondary"
                                            href={
                                                acceptance.term
                                                    .download_url
                                            }
                                        >
                                            <Download size={17} />
                                            Baixar PDF
                                        </a>
                                    </div>
                                </article>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </main>
    );
}