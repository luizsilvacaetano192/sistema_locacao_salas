import { FileText } from 'lucide-react';
import { useState } from 'react';
import TermsModal from './terms-modal';

export type ActiveTerm = {
    id: string;
    title: string;
    version: string;
    view_url: string;
};

type Props = {
    term: ActiveTerm | null;
    checked: boolean;
    onChange: (checked: boolean) => void;
    error?: string;
};

export default function TermsAcceptance({
    term,
    checked,
    onChange,
    error,
}: Props) {
    const [open, setOpen] = useState(false);

    if (!term) {
        return (
            <div className="terms-unavailable" role="alert">
                Nenhum Termo de Uso vigente está disponível. O cadastro está
                temporariamente indisponível.
            </div>
        );
    }

    return (
        <>
            <div className="terms-acceptance">
                <label className="terms-acceptance__label">
                    <input
                        type="checkbox"
                        checked={checked}
                        onChange={(event) => onChange(event.target.checked)}
                        required
                    />

                    <span>
                        Li e concordo com o{' '}
                        <button
                            type="button"
                            className="terms-link-button"
                            onClick={() => setOpen(true)}
                        >
                            <FileText size={16} />
                            {term.title}
                        </button>{' '}
                        (versão {term.version}).
                    </span>
                </label>

                {error ? (
                    <small className="field-error">{error}</small>
                ) : null}
            </div>

            <TermsModal
                open={open}
                title={term.title}
                version={term.version}
                url={term.view_url}
                onClose={() => setOpen(false)}
            />
        </>
    );
}
