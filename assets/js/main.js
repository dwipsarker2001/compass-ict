// COMPASS ICT — main.js : shared site interactions (Phase 1, sample-data driven)

document.addEventListener('DOMContentLoaded', () => {

  /* ---- Mobile hamburger nav ---- */
  const hamburger = document.querySelector('.hamburger');
  const navLinks = document.querySelector('.nav-links');
  const navActions = document.querySelector('.nav-actions');
  if (hamburger) {
    hamburger.addEventListener('click', () => {
      const isOpen = navLinks.classList.toggle('open');
      navActions.classList.toggle('open');
      hamburger.setAttribute('aria-expanded', isOpen);
    });
    document.querySelectorAll('.nav-links a').forEach(a => {
      a.addEventListener('click', () => {
        navLinks.classList.remove('open');
        navActions.classList.remove('open');
      });
    });
  }

  /* ---- FAQ accordion ---- */
  document.querySelectorAll('.faq-item').forEach(item => {
    const q = item.querySelector('.faq-q');
    q && q.addEventListener('click', () => {
      const wasOpen = item.classList.contains('open');
      item.parentElement.querySelectorAll('.faq-item').forEach(i => i.classList.remove('open'));
      if (!wasOpen) item.classList.add('open');
    });
  });

  /* ---- Sticky navbar active link highlight on scroll (homepage sections) ---- */
  const sections = document.querySelectorAll('main [id]');
  const navAnchors = document.querySelectorAll('.nav-links a[href^="#"]');
  if (sections.length && navAnchors.length) {
    window.addEventListener('scroll', () => {
      let current = '';
      sections.forEach(sec => {
        if (window.scrollY >= sec.offsetTop - 120) current = sec.id;
      });
      navAnchors.forEach(a => {
        a.classList.toggle('active', a.getAttribute('href') === '#' + current);
      });
    });
  }

  /* ---- Course filter bar (client-side sample filtering) ---- */
  const filterBar = document.querySelector('[data-filter-bar]');
  if (filterBar) {
    const cards = document.querySelectorAll('[data-course-card]');
    const applyFilters = () => {
      const level = filterBar.querySelector('[name=level]')?.value || '';
      const subject = filterBar.querySelector('[name=subject]')?.value || '';
      const search = (filterBar.querySelector('[name=search], [name=q]')?.value || '').toLowerCase();
      cards.forEach(card => {
        const matchLevel = !level || card.dataset.level === level;
        const matchSubject = !subject || card.dataset.subject === subject;
        const matchSearch = !search || card.dataset.title.toLowerCase().includes(search);
        card.style.display = (matchLevel && matchSubject && matchSearch) ? '' : 'none';
      });
    };
    filterBar.querySelectorAll('select,input').forEach(el => el.addEventListener('input', applyFilters));
  }

  /* ---- Curriculum accordion (course details page) ---- */
  document.querySelectorAll('.curr-chapter').forEach(ch => {
    const head = ch.querySelector('.curr-head');
    head?.addEventListener('click', () => ch.classList.toggle('open'));
    head?.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); ch.classList.toggle('open'); } });
  });

  /* ---- Generic tab switcher (dashboard etc.) ---- */
  document.querySelectorAll('[data-tabs]').forEach(group => {
    const buttons = group.querySelectorAll('[data-tab]');
    buttons.forEach(btn => {
      btn.addEventListener('click', () => {
        buttons.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const target = btn.dataset.tab;
        group.parentElement.querySelectorAll('[data-tab-panel]').forEach(p => {
          p.style.display = (p.dataset.tabPanel === target) ? '' : 'none';
        });
      });
    });
  });

});
