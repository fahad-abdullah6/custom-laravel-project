import {Clock, Truck, TriangleAlert, Boxes} from 'lucide-react';
import MetricCard from './MetricCard';

const format = n => Number(n).toLocaleString('en-BD', {maximumFractionDigits: 2});
const queues = [
  [Clock, 'Pending orders', 'pending', 'Review orders →', 'orders'],
  [Truck, 'Courier bookings', 'booked', 'Open orders →', 'orders'],
  [TriangleAlert, 'Low stock', 'low', '3 units or fewer · View products →', 'inventory'],
  [Boxes, 'Catalog products', 'products', 'Manage products →', 'inventory']
];

export default function StoreOverview({stats, inventory, navigate}) {
  const recent = stats.recent || [];
  const lowStock = inventory.filter(product => product.stock <= 3).slice(0,5);
  return <div className="analytics">
    <div className="analytics-kpis">{queues.map(([Icon,label,key,detail,tab], index) =>
      <MetricCard key={key} icon={Icon} label={label} value={format(stats[key])} detail={detail}
        selected={index === 0} onClick={() => navigate(tab)}/>
    )}</div>
    <div className="analytics-panels">
    <section className="card"><div className="card-head">Recent orders <a className="link" href="/admin?tab=orders">View all →</a></div>
      {recent.map(o=><div className="orders-row" key={o.id}>
        <span className="customer"><span className="initials">{o.customer.trim().split(/\s+/).slice(0,2).map(word=>word[0]).join('').toUpperCase()}</span>{o.customer}</span>
        <span className="muted hide-sm">#{o.id}</span><span className="hide-sm">{o.product_name}</span>
        <span className="amount">৳{format((o.subtotal_paisa??o.quantity*o.unit_price_paisa)/100)}</span>
        <span className={'pill '+o.status}>{o.status}</span>
      </div>)}
      {!recent.length && <p className="muted">No orders yet.</p>}
    </section>
    <section className="card"><div className="card-head">Restock list <a className="link" href="/admin?tab=inventory">Inventory →</a></div>
      {lowStock.map(product => <div className="analytics-total" key={product.id}><span>{product.name}</span><strong>{product.stock} left</strong></div>)}
      {!lowStock.length && <p className="muted">No products need restocking.</p>}
    </section></div>
  </div>;
}
