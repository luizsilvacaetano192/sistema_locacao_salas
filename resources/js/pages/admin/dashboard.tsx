import { CalendarCheck2, CircleDollarSign, DoorOpen, UsersRound } from 'lucide-react';
import AdminLayout from '../../layouts/admin-layout';
import { DateTime, Money, StatusBadge } from '../../components/ui';

type Props = {
    metrics: { bookings_today: number; rooms_occupied_now: number; active_rooms: number; customers: number; monthly_revenue: number };
    todayOccurrences: Array<{ id: string; booking_id: string; booking_number: string; customer_name: string; room_name: string; starts_at: string; ends_at: string; status: string }>;
};
export default function Dashboard({ metrics, todayOccurrences }: Props) {
    return <AdminLayout title="Visão geral"><div className="page-heading"><span className="eyebrow">Painel da empresa</span><h1>Visão geral</h1></div>
        <div className="metric-grid"><div className="metric"><CalendarCheck2/><span>Locações hoje</span><strong>{metrics.bookings_today}</strong></div><div className="metric"><DoorOpen/><span>Salas ocupadas agora</span><strong>{metrics.rooms_occupied_now}</strong></div><div className="metric"><UsersRound/><span>Clientes cadastrados</span><strong>{metrics.customers}</strong></div><div className="metric"><CircleDollarSign/><span>Receita do mês</span><strong><Money value={metrics.monthly_revenue}/></strong></div></div>
        <section className="card section-card"><h2>Agenda de hoje</h2><div className="table-wrap"><table><thead><tr><th>Reserva</th><th>Cliente</th><th>Sala</th><th>Horário</th><th>Status</th></tr></thead><tbody>{todayOccurrences.map((item)=><tr key={item.id}><td><a href={`/admin/locacoes/${item.booking_id}`}>{item.booking_number}</a></td><td>{item.customer_name}</td><td>{item.room_name}</td><td><DateTime value={item.starts_at}/></td><td><StatusBadge value={item.status}/></td></tr>)}</tbody></table></div></section>
    </AdminLayout>;
}
