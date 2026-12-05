// COMPASS ICT — exam.js : one question at a time, Next/Previous, mark for review, autosave, timer.
// The server stays in charge: every answer is autosaved to student/exam-save.php, the real deadline
// is enforced in PHP, and grading only ever happens in includes/exams.php::evaluate_and_submit_attempt().
// Without JavaScript all questions simply stay visible and the form still submits normally.
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('examForm');
  if (!form) return;

  const cards = [...form.querySelectorAll('.q-card')];
  const gridBtns = [...document.querySelectorAll('#qGrid button')];
  const statusEl = document.getElementById('saveStatus');
  const prevBtn = document.getElementById('prevQ');
  const nextBtn = document.getElementById('nextQ');
  const csrf = form.querySelector('input[name="csrf_token"]')?.value || '';
  const saveUrl = form.dataset.saveUrl;
  const examId = form.dataset.exam;
  let current = 0;
  let submitted = false;
  let chain = Promise.resolve();      // saves run one after another, so an older save can't overwrite a newer one
  const dirty = new Set();            // question ids whose last save failed

  // ---------- timer ----------
  const timerEl = document.getElementById('examTimer');
  let remaining = parseInt(timerEl?.dataset.remaining || '0', 10);
  const renderTimer = () => {
    if (!timerEl) return;
    timerEl.textContent = String(Math.floor(remaining / 60)).padStart(2, '0') + ':' + String(remaining % 60).padStart(2, '0');
    timerEl.classList.toggle('low', remaining <= 60);
  };
  const finish = () => { if (!submitted) { submitted = true; form.submit(); } };   // real POST; the server re-checks the deadline
  renderTimer();
  const tick = setInterval(() => {
    remaining = Math.max(0, remaining - 1);
    renderTimer();
    if (remaining <= 0) { clearInterval(tick); finish(); }
  }, 1000);

  // ---------- helpers ----------
  const answerOf = (card) => {
    if (card.dataset.type === 'mcq') return card.querySelector('input[type="radio"]:checked')?.value || '';
    return card.querySelector('textarea')?.value.trim() || '';
  };
  const isMarked = (card) => card.querySelector('.marked-input').value === '1';

  const syncGrid = () => {
    cards.forEach((card, i) => {
      const b = gridBtns[i];
      if (!b) return;
      b.classList.toggle('answered', !!answerOf(card));
      b.classList.toggle('review', isMarked(card));
      b.classList.toggle('current', i === current);
      card.classList.toggle('marked', isMarked(card));
    });
  };

  const show = (i) => {
    current = Math.min(Math.max(i, 0), cards.length - 1);
    cards.forEach((c, idx) => c.classList.toggle('is-hidden', idx !== current));
    if (prevBtn) prevBtn.disabled = current === 0;
    if (nextBtn) {
      nextBtn.disabled = current === cards.length - 1;
      nextBtn.textContent = current === cards.length - 1 ? 'শেষ প্রশ্ন' : 'পরের প্রশ্ন →';
    }
    syncGrid();
    cards[current].scrollIntoView({ behavior: 'smooth', block: 'start' });
  };

  const setStatus = (text, isError) => {
    if (!statusEl) return;
    statusEl.textContent = text;
    statusEl.classList.toggle('err', !!isError);
  };

  // ---------- autosave ----------
  const save = (card) => {
    const qid = card.dataset.qid;
    const body = new FormData();
    body.append('csrf_token', csrf);
    body.append('exam', examId);
    body.append('question_id', qid);
    body.append('marked', isMarked(card) ? '1' : '0');
    body.append(card.dataset.type === 'mcq' ? 'option_id' : 'text', card.dataset.type === 'mcq' ? answerOf(card) : (card.querySelector('textarea')?.value || ''));

    chain = chain.then(() => {
      setStatus('সংরক্ষণ হচ্ছে…');
      return fetch(saveUrl, { method: 'POST', body, credentials: 'same-origin', keepalive: true })
        .then((r) => r.json().then((j) => ({ status: r.status, json: j })))
        .then(({ status, json }) => {
          if (json.ok) { dirty.delete(qid); setStatus('✓ সংরক্ষিত'); return; }
          if (json.error === 'time_up' || json.error === 'closed' || json.error === 'no_attempt') { setStatus('সময় শেষ — জমা হচ্ছে…', true); finish(); return; }
          if (status === 401 || status === 403) { dirty.add(qid); setStatus('সেশন শেষ — পেজ রিফ্রেশ করুন', true); return; }
          dirty.add(qid);
          setStatus('সংরক্ষণ ব্যর্থ — আবার চেষ্টা করা হবে', true);
        })
        .catch(() => { dirty.add(qid); setStatus('ইন্টারনেট সমস্যা — আবার চেষ্টা করা হবে', true); });
    });
  };
  // retry any answer whose save failed (e.g. a brief network drop)
  setInterval(() => dirty.forEach((qid) => { const c = cards.find((x) => x.dataset.qid === qid); if (c) save(c); }), 15000);

  // ---------- events ----------
  cards.forEach((card) => {
    card.querySelectorAll('input[type="radio"]').forEach((input) => {
      input.addEventListener('change', () => {
        card.querySelectorAll('.q-opt').forEach((o) => o.classList.remove('selected'));
        input.closest('.q-opt')?.classList.add('selected');
        syncGrid();
        save(card);
      });
    });

    const ta = card.querySelector('textarea');
    if (ta) {
      let t;
      ta.addEventListener('input', () => { syncGrid(); clearTimeout(t); t = setTimeout(() => save(card), 800); });
      ta.addEventListener('change', () => { clearTimeout(t); save(card); });
    }

    card.querySelector('.js-mark')?.addEventListener('click', (e) => {
      const input = card.querySelector('.marked-input');
      input.value = input.value === '1' ? '0' : '1';
      e.currentTarget.textContent = input.value === '1' ? '🚩 চিহ্ন সরান' : '🚩 রিভিউয়ের জন্য চিহ্নিত করুন';
      syncGrid();
      save(card);
    });

    card.querySelector('.js-clear')?.addEventListener('click', () => {
      card.querySelectorAll('input[type="radio"]').forEach((r) => { r.checked = false; });
      card.querySelectorAll('.q-opt').forEach((o) => o.classList.remove('selected'));
      if (ta) ta.value = '';
      syncGrid();
      save(card);
    });
  });

  prevBtn?.addEventListener('click', () => show(current - 1));
  nextBtn?.addEventListener('click', () => show(current + 1));
  gridBtns.forEach((b, i) => b.addEventListener('click', () => show(i)));

  document.addEventListener('keydown', (e) => {
    if (e.target.matches('textarea, input[type="text"]')) return;
    if (e.key === 'ArrowRight') show(current + 1);
    if (e.key === 'ArrowLeft') show(current - 1);
  });

  window.addEventListener('beforeunload', (e) => { if (!submitted) { e.preventDefault(); e.returnValue = ''; } });
  form.addEventListener('submit', () => { submitted = true; });

  show(0);
});
