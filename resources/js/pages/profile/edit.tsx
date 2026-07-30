import { Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';
import AppLayout from '../../layouts/app-layout';
import { Button, Input } from '../../components/ui';

type Profile = { name: string; email: string | null; phone: string; clinic_name: string; address: Record<string, string> };
export default function ProfileEdit({ profile }: { profile: Profile }) {
    const form = useForm({ ...profile });
    const submit = (event: FormEvent) => { event.preventDefault(); form.put('/meus-dados'); };
    const setAddress = (key: string, value: string) => form.setData('address', { ...form.data.address, [key]: value });
    return <AppLayout title="Meus dados"><div className="page-heading"><span className="eyebrow">Perfil</span><h1>Meus dados</h1><p>Mantenha seus dados atualizados para o preenchimento correto dos contratos.</p></div>
        <div className="profile-actions"><Link className="button button--secondary" href="/termos-e-condicoes">Consultar Termos de Uso</Link></div><form onSubmit={submit} className="card form-grid"><Input label="Nome completo" value={form.data.name} onChange={(e)=>form.setData('name',e.target.value)} error={form.errors.name}/><Input label="E-mail (opcional)" type="email" value={form.data.email ?? ''} onChange={(e)=>form.setData('email',e.target.value)} error={form.errors.email}/><Input label="Telefone" value={form.data.phone} onChange={(e)=>form.setData('phone',e.target.value)} error={form.errors.phone}/><Input label="Nome da clínica" value={form.data.clinic_name} onChange={(e)=>form.setData('clinic_name',e.target.value)} error={form.errors.clinic_name}/>{[['street','Rua'],['number','Número'],['complement','Complemento'],['district','Bairro'],['city','Cidade'],['state','Estado'],['postal_code','CEP']].map(([key,label])=><Input key={key} label={label} value={form.data.address[key]??''} onChange={(e)=>setAddress(key,e.target.value)} error={form.errors[`address.${key}`]}/>) }<div className="field-span"><Button type="submit" disabled={form.processing}>Salvar alterações</Button></div></form>
    </AppLayout>;
}
