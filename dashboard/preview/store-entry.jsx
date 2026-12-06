import React from 'react';
import {createRoot} from 'react-dom/client';
import CollectionHero from '../components/CollectionHero';

const root = document.querySelector('[data-collection-slides]');
if (root) {
  const slides = JSON.parse(root.dataset.collectionSlides);
  createRoot(root).render(<CollectionHero slides={slides}/>);
}
