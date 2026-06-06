/**
 * NEURA — main.js
 * Script untuk landing page (index.php)
 * Animasi ringan + update tahun footer
 */

'use strict';

// Update tahun footer
const yearEl = document.getElementById('year');
if (yearEl) yearEl.textContent = new Date().getFullYear();

// Intersection Observer untuk reveal animation
const reveals = document.querySelectorAll('.reveal');

if (reveals.length && 'IntersectionObserver' in window) {
  const obs = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.animationPlayState = 'running';
        obs.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });

  reveals.forEach(el => {
    el.style.animationPlayState = 'paused';
    obs.observe(el);
  });
}
