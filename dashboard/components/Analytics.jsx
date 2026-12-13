import React, {useState} from 'react';
import {ShoppingBag, Wallet, Receipt, Users, Package, TriangleAlert} from 'lucide-react';
import {WeekRange} from './StoreOverview';

const format = n => Number(n).toLocaleString('en-BD', {maximumFractionDigits:2});
const date = day => new Date(day+'T12:00:00').toLocaleDateString('en-GB',{weekday:'short'});
const measures = [
  {label:'Order value',Icon:Wallet,key:'value',currency:true},
  {label:'Orders',Icon:ShoppingBag,key:'count'},
  {label:'Avg. order value',Icon:Receipt,key:'average',currency:true},
  {label:'Customers',Icon:Users,key:'customers'}
];
function DailyChart({days,measure}) {
  const values=days.map(day=>measure.key==='average' ? day.count ? day.value/day.count : 0 : day[measure.key]||0);
  const max=Math.max(1,...values);
  const points=values.map((value,index)=>[40+100*index,215-value/max*155]);
  const path=points.map(([x,y],index)=>index?'L'+x+' '+y:'M'+x+' '+y).join(' ');
  return <div className="analytics-chart">
    <div className="card-head">Daily {measure.label.toLowerCase()} <small>Last 7 days</small></div>
    <svg viewBox="0 0 700 260" className="chart" role="img" aria-label={days.map((day,index)=>day.day+' '+(measure.currency?'৳':'')+format(values[index])).join(', ')}>
      <defs><linearGradient id="analytics-fill" x2="0" y2="1"><stop stopColor="#4F46E5" stopOpacity=".18"/><stop offset="1" stopColor="#4F46E5" stopOpacity="0"/></linearGradient></defs>
      {[40,100,160,220].map(y=><path key={y} d={'M30 '+y+'H690'} stroke="#E7E9EE"/>)}
      {points.length>0&&<><path d={path+'V220H40Z'} fill="url(#analytics-fill)"/><path d={path} fill="none" stroke="#4F46E5" strokeWidth="3"/></>}
      {points.map(([x,y],index)=><g key={days[index].day}><circle cx={x} cy={y} r="5" fill="#fff" stroke="#4F46E5" strokeWidth="2.5"><title>{(measure.currency?'৳':'')+format(values[index])}</title></circle><text x={x} y="250" textAnchor="middle" fontSize="12" fill="#5B6472">{date(days[index].day)}</text></g>)}
    </svg>
  </div>;
}
export default function Analytics({stats}) {
  const [selected,setSelected]=useState('value');
  const current=measures.find(item=>item.key===selected);
  const week=stats.week||[0,0,0,0], previous=stats.previous||[0,0,0,0];
  const statuses=[['Pending',stats.pending,'pending'],['Confirmed',stats.confirmed,'confirmed'],['Cancelled',stats.cancelled,'cancelled']];
  const total=Math.max(1,stats.total);
  return <div className="analytics">
    <div className="analytics-heading"><p>Sales and order performance</p><WeekRange days={stats.days||[]}/></div>
    <div className="analytics-kpis">{measures.map((item,index)=>{
      const diff=previous[index] ? (week[index]/previous[index]-1)*100 : null;
      return <button key={item.key} className={selected===item.key?'selected':''} onClick={()=>setSelected(item.key)} aria-pressed={selected===item.key}>
        <span><item.Icon size={18}/>{item.label}</span><strong>{item.currency?'৳':''}{format(week[index]||0)}</strong><small>{diff===null?'No prior sales':(diff>=0?'↗ ':'↘ ')+Math.abs(diff).toFixed(1)+'% vs previous week'}</small>
      </button>;
    })}</div>
    <div className="analytics-panels"><section className="card"><DailyChart days={stats.days||[]} measure={current}/></section>
      <section className="card"><div className="card-head">Order status <small>All orders</small></div>
        <div className="analytics-status-track">{statuses.map(([label,count,style])=><div key={label} className={style} style={{width:100*count/total+'%'}} title={label+' '+format(count)}/>)}</div>
        {statuses.map(([label,count,style])=><div className="analytics-status" key={label}><span><i className={style}/>{label}</span><strong>{format(count)}</strong></div>)}
        <div className="analytics-total">Total orders <strong>{format(stats.total)}</strong></div>
      </section></div>
    <div className="analytics-bottom"><section className="card"><div className="card-head">Top products <small>Units sold this week</small></div>
      {stats.popular?.map(product=><div className="analytics-product" key={product.id}><span>{product.name}<small>{product.category}</small></span><div><i style={{width:100*product.units/stats.popular[0].units+'%'}}/></div><strong>{format(product.units)}</strong></div>)}
      {!stats.popular?.length&&<p className="muted">No product sales this week.</p>}
    </section><section className="card"><div className="card-head">Inventory health <small>Current catalog</small></div>
      <div className="analytics-inventory"><div><Package size={21}/><strong>{format(stats.products)}</strong><span>Catalog products</span></div><div><TriangleAlert size={21}/><strong>{format(stats.low)}</strong><span>Low stock or sold out</span></div></div>
      <a className="link" href="/admin?tab=inventory">Manage products →</a>
    </section></div>
  </div>;
}
