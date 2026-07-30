import { useForm } from '@inertiajs/react';
import { Download, ExternalLink, FileSignature, Upload } from 'lucide-react';
import { FormEvent } from 'react';
import AppLayout from '../../layouts/app-layout';
import { Button, StatusBadge } from '../../components/ui';

type Contract = { id: string; number: string; status: string; booking_id: string; room_name: string; has_pdf: boolean; has_signed_pdf: boolean };
export default function ContractPage({ contract, signatureInstructions }: { contract: Contract; signatureInstructions: { portal_url: string; message: string } }) {
    const form = useForm<{ signed_contract: File | null }>({ signed_contract: null });
    const submit = (event: FormEvent) => { event.preventDefault(); form.post(`/contratos/${contract.id}/assinado`, { forceFormData: true }); };
    return <AppLayout title={`Contrato ${contract.number}`}><div className="page-heading"><span className="eyebrow">Contrato digital</span><h1>{contract.number}</h1><p>{contract.room_name}</p><StatusBadge value={contract.status}/></div>
        <div className="steps-grid"><section className="card step-card"><span>1</span><Download/><h2>Baixe o contrato</h2><p>O documento já está preenchido automaticamente com seus dados, sala, período, horários e valores.</p>{contract.has_pdf?<a className="button button--primary" href={`/contratos/${contract.id}/baixar`}>Baixar contrato</a>:<p>O contrato está sendo preparado.</p>}</section>
            <section className="card step-card"><span>2</span><FileSignature/><h2>Assine no Gov.br</h2><p>{signatureInstructions.message}</p><a className="button button--secondary" href={signatureInstructions.portal_url} target="_blank" rel="noreferrer">Abrir assinador Gov.br <ExternalLink size={16}/></a></section>
            <section className="card step-card"><span>3</span><Upload/><h2>Envie o PDF assinado</h2>{contract.has_signed_pdf?<><p>Documento assinado recebido com sucesso.</p><a className="button button--secondary" href={`/contratos/${contract.id}/baixar-assinado`}>Baixar assinado</a></>:<form onSubmit={submit} className="form-stack"><input type="file" accept="application/pdf" onChange={(e)=>form.setData('signed_contract',e.target.files?.[0]??null)} required/><Button type="submit" disabled={form.processing}>Enviar contrato assinado</Button>{form.errors.signed_contract?<small className="field-error">{form.errors.signed_contract}</small>:null}</form>}</section>
        </div></AppLayout>;
}
