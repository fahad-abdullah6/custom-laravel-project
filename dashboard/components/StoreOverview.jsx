import React from 'react';
import {Wallet, ShoppingBag, Receipt, Users, ArrowUpRight, Package, CalendarDays} from 'lucide-react';

const format = n => Number(n).toLocaleString('en-BD', {maximumFractionDigits: 2});
const measures = [[Wallet,'Order value'],[ShoppingBag,'Orders'],[Receipt,'Avg. order value'],[Users,'Customers']];
const date = (day, options) => new Date(day+'T12:00:00').toLocaleDateString('en-GB', options);

export function WeekRange({days}) {
  if (!days.length) return null;
  const short = {day:'numeric',month:'short'};
  return <span className="week-range"><CalendarDays size={16}/>{date(days[0].day, short)} – {date(days.at(-1).day, {...short,year:'numeric'})}</span>;
}

function Trend({days}) {
  const peak = Math.max(1, ...days.map(d=>d.value));
  const points = days.map((d,i)=>[i*100, 164 - d.value/peak*150]);
  const line = points.map(([x,y],i)=>i ? 'C '+(x-50)+' '+points[i-1][1]+' '+(x-50)+' '+y+' '+x+' '+y : 'M 0 '+y).join(' ');
  return <section><h2>Sales trend <small>Last 7 days</small></h2>
    <svg className="week-plot" viewBox="-8 0 616 178" preserveAspectRatio="none" role="img" aria-label={days.map(d=>d.day+' ৳'+format(d.value)).join(', ')}>
      <defs><linearGradient id="sales-fill" x2="0" y2="1"><stop stopColor="#67b992" stopOpacity=".34"/><stop offset="1" stopColor="#67b992" stopOpacity="0"/></linearGradient></defs>
      {[14,51,89,126,164].map(y=><path key={y} d={'M0 '+y+'H600'} stroke="#dfe8e2" strokeDasharray="4 4"/>)}
      {line && <><path d={line+' V164 H0Z'} fill="url(#sales-fill)"/><path d={line} fill="none" stroke="#176348" strokeWidth="3" vectorEffect="non-scaling-stroke"/></>}
      {points.map(([x,y],i)=><circle key={x} cx={x} cy={y} r={i===6?5:3.5} fill={i===6?'#ff7618':'#176348'} stroke="white" strokeWidth="1.5"><title>{days[i].day} · ৳{format(days[i].value)}</title></circle>)}
    </svg>
    <div className="week-days">{days.map(d=><span key={d.day}>{date(d.day,{weekday:'short'})}</span>)}</div>
  </section>;
}

export default function StoreOverview({stats}) {
  const {week=[],previous=[],popular=[],recent=[],days=[]}=stats;
  return <>
    <div className="week-metrics">{measures.map(([Icon,label],i)=>{
      const change=previous[i] ? (week[i]/previous[i]-1)*100 : null;
      return <section key={label}><div><Icon size={17}/>{label}</div>
        <strong>{i%2===0?'৳':''}{format(week[i]??0)}</strong>
        {change!==null && <small title="Compared with the previous 7 days" className={change<0?'down':''}>{change<0?'↘ ':change>0?'↗ ':''}{Math.abs(change).toFixed(1)}%</small>}
      </section>;
    })}</div>
    <div className="week-panels"><Trend days={days}/><section><h2>Top products <small>Units sold</small></h2>
      {popular.map(p=><div className="week-product" key={p.id}>
        {p.image_url?<img src={p.image_url} alt=""/>:<Package size={24}/>}
        <div>{p.name}<small>{p.category}</small></div><b>{format(p.units)}</b>
      </div>)}
      {!popular.length && <p>No sales in the last 7 days.</p>}
    </section></div>
    <section className="week-orders"><h2>Recent orders <a href="/admin?tab=orders">View all <ArrowUpRight size={15}/></a></h2>
      <div><table><thead><tr>{['Order','Customer','Product','Amount','Status'].map(label=><th key={label}>{label}</th>)}</tr></thead>
      <tbody>{recent.map(o=><tr key={o.id}><td>#{o.id}</td><td>{o.customer}</td><td>{o.product_name}</td>
        <td>৳{format((o.subtotal_paisa??o.quantity*o.unit_price_paisa)/100)}</td><td><b className={o.status}>{o.status}</b></td></tr>)}</tbody></table></div>
      {!recent.length && <p>No orders yet.</p>}
    </section>
  </>;
}
