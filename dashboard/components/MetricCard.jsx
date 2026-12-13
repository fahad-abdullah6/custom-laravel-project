export default function MetricCard({icon: Icon, label, value, detail, selected, onClick, pressed}) {
  return <button type="button" className={selected ? 'selected' : ''} onClick={onClick} aria-pressed={pressed}>
    <span><Icon size={18}/>{label}</span><strong>{value}</strong><small>{detail}</small>
  </button>;
}
