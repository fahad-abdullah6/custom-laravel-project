import React from 'react';

const format = n => Number(n).toLocaleString('en-BD', {maximumFractionDigits: 2});
const date = (day, options) => new Date(day+'T12:00:00').toLocaleDateString('en-GB', options);

export function WeekRange({days}) {
  if (!days.length) return null;
  const short = {day:'numeric',month:'short'};
  return <span className="btn btn-outline">{date(days[0].day, short)} – {date(days.at(-1).day, {...short,year:'numeric'})}</span>;
}

function Trend({days}) {
  const peak = Math.max(1, ...days.map(d=>d.value));
  const points = days.map((d,i)=>[40+i*100, 220 - d.value/peak*160]);
  if(!points.length) return null;
  const line = points.map(([x,y],i)=>i ? 'C '+(x-50)+' '+points[i-1][1]+' '+(x-50)+' '+y+' '+x+' '+y : 'M 40 '+y).join(' ');
  const last=points.at(-1)[1];
  return <article className="card"><div className="card-head">Sales trend <small>Last 7 days</small></div>
    <svg className="chart" viewBox="0 0 700 260" role="img" aria-label={days.map(d=>d.day+' ৳'+format(d.value)).join(', ')}>
      <defs><linearGradient id="sales-fill" x2="0" y2="1"><stop stopColor="#4F46E5" stopOpacity=".22"/><stop offset="1" stopColor="#4F46E5" stopOpacity="0"/></linearGradient></defs>
      {[40,100,160,220].map(y=><path key={y} d={'M30 '+y+'H690'} stroke="#E7E9EE"/>)}
      <path d={line+' V220 H40Z'} fill="url(#sales-fill)"/><path d={line} fill="none" stroke="#4F46E5" strokeWidth="3"/>
      {points.map(([x,y],i)=><g key={x}><circle cx={x} cy={y} r={i===6?6:3.5} fill="white" stroke="#4F46E5" strokeWidth="2.5"><title>{days[i].day} · ৳{format(days[i].value)}</title></circle>
        <text x={x} y="250" fontSize="12" textAnchor="middle" fill="#5B6472">{date(days[i].day,{weekday:'short'})}</text></g>)}
      <rect x="550" y={last-46} width="132" height="30" rx="8" fill="#0E1116"/>
      <text x="616" y={last-26} textAnchor="middle" fontSize="13" fill="white">৳{format(days.at(-1).value)}</text>
    </svg>
  </article>;
}

export default function StoreOverview({stats}) {
  const {week=[],previous=[],popular=[],recent=[],days=[]}=stats;
  const series = [days.map(d=>d.value), days.map(d=>d.count), days.map(d=>d.count?d.value/d.count:0), days.map(d=>d.customers||0)];
  return <>
    <section className="kpis">{['Order value','Orders','Avg. order value','Customers'].map((label,i)=>{
      const change=previous[i] ? (week[i]/previous[i]-1)*100 : null;
      const peak=Math.max(1,...series[i]);
      return <article className={i===0?'kpi hero':'kpi'} key={label}>
        <div className="kpi-top">{label}<svg viewBox="0 0 84 32" aria-hidden="true"><polyline points={series[i].map((n,j)=>(2+j*13)+','+(28-n/peak*24)).join(' ')}/></svg></div>
        <div className="kpi-value">{i%2===0?'৳':''}{format(week[i]??0)}</div>
        <div className="kpi-delta">{change===null?<span>Last week: 0</span>:<>{change<0?'▼ ':change>0?'▲ ':''}{Math.abs(change).toFixed(1)}% <span>vs last week</span></>}</div>
      </article>;
    })}</section>
    <section className="grid-2"><Trend days={days}/><article className="card"><div className="card-head">Top products <small>Units sold</small></div>
      <div className="products">{popular.map(p=><div key={p.id}>
        <div className="product-row"><span>{p.name}</span><b>{format(p.units)}</b></div>
        <div className="bar"><i style={{width:(100*p.units/popular[0].units)+'%'}}/></div>
      </div>)}</div>
      {!popular.length && <p className="muted">No sales in the last 7 days.</p>}
    </article></section>
    <section className="card"><div className="card-head">Recent orders <a className="link" href="/admin?tab=orders">View all →</a></div>
      {recent.map(o=><div className="orders-row" key={o.id}>
        <span className="customer"><span className="initials">{o.customer.trim().split(/\s+/).slice(0,2).map(word=>word[0]).join('').toUpperCase()}</span>{o.customer}</span>
        <span className="muted hide-sm">#{o.id}</span><span className="hide-sm">{o.product_name}</span>
        <span className="amount">৳{format((o.subtotal_paisa??o.quantity*o.unit_price_paisa)/100)}</span>
        <span className={'pill '+o.status}>{o.status}</span>
      </div>)}
      {!recent.length && <p className="muted">No orders yet.</p>}
    </section>
  </>;
}
