import React, {useState} from 'react';

export default function CollectionHero({slides, onBrowse}) {
  const [index, setIndex] = useState(0);
  const slide = slides[index];
  return <section className={'mk-hero campaign interactive collection-' + index} aria-label="কালেকশন">
    <img key={slide.image} src={slide.image} alt={slide.alt} fetchPriority="high"/>
    <div className="campaign-copy" aria-live="polite">
      <small>{slide.caption}</small>
      <h1>{slide.title}</h1>
      <a href={slide.href} onClick={onBrowse ? event => {
        event.preventDefault();
        onBrowse(slide.category);
      } : undefined}>কালেকশন দেখুন ↗</a>
    </div>
    <nav className="campaign-selector" aria-label="ব্যানার নির্বাচন">
      {slides.map((item,i)=><button key={item.caption} type="button" aria-pressed={index===i}
        onClick={()=>setIndex(i)}>{item.label}</button>)}
    </nav>
  </section>;
}
