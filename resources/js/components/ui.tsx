import { Link } from '@inertiajs/react';
import { ReactNode } from 'react';
import { AlertCircle, CheckCircle2, LoaderCircle } from 'lucide-react';

export function Button({ children, type = 'button', variant = 'primary', disabled = false, className = '', onClick }: {
    children: ReactNode; type?: 'button' | 'submit'; variant?: 'primary' | 'secondary' | 'danger' | 'ghost'; disabled?: boolean; className?: string; onClick?: () => void;
}) {
    return <button type={type} disabled={disabled} onClick={onClick} className={`button button--${variant} ${className}`}>{disabled ? <LoaderCircle size={17} className="spin" /> : null}{children}</button>;
}

export function Input({ label, error, ...props }: React.InputHTMLAttributes<HTMLInputElement> & { label: string; error?: string }) {
    return <label className="field"><span>{label}</span><input {...props} /><ErrorText error={error} /></label>;
}

export function Select({ label, error, children, ...props }: React.SelectHTMLAttributes<HTMLSelectElement> & { label: string; error?: string; children: ReactNode }) {
    return <label className="field"><span>{label}</span><select {...props}>{children}</select><ErrorText error={error} /></label>;
}

export function Textarea({ label, error, ...props }: React.TextareaHTMLAttributes<HTMLTextAreaElement> & { label: string; error?: string }) {
    return <label className="field"><span>{label}</span><textarea {...props} /><ErrorText error={error} /></label>;
}

export function ErrorText({ error }: { error?: string }) {
    return error ? <small className="field-error"><AlertCircle size={14} />{error}</small> : null;
}

export function Flash({ success, error }: { success?: string; error?: string }) {
    if (!success && !error) return null;
    return <div className={`flash ${error ? 'flash--error' : 'flash--success'}`}>{error ? <AlertCircle size={19} /> : <CheckCircle2 size={19} />}{error ?? success}</div>;
}

export function EmptyState({ title, description, actionHref, actionLabel }: { title: string; description: string; actionHref?: string; actionLabel?: string }) {
    return <div className="empty-state"><h3>{title}</h3><p>{description}</p>{actionHref && actionLabel ? <Link className="button button--primary" href={actionHref}>{actionLabel}</Link> : null}</div>;
}

export function StatusBadge({ value }: { value: string }) {
    const labels: Record<string, string> = {
        pending_payment: 'Aguardando pagamento', pending_contract: 'Aguardando contrato', confirmed: 'Confirmada', in_progress: 'Em andamento',
        completed: 'Concluída', cancelled: 'Cancelada', expired: 'Expirada', paid: 'Pago', failed: 'Falhou', uploaded: 'Enviado', generated: 'Gerado', signed: 'Assinado', awaiting_signature: 'Aguardando assinatura', approved: 'Aprovado', rejected: 'Rejeitado',
    };
    return <span className={`status status--${value}`}>{labels[value] ?? value}</span>;
}

export function Money({ value }: { value: number }) { return <>{new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)}</>; }
export function DateTime({ value }: { value: string }) { return <>{new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(value))}</>; }
