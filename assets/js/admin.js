// COMPASS ICT — admin.js : admin dashboard charts (sample data, Phase 1)

document.addEventListener('DOMContentLoaded', () => {
  if (typeof Chart === 'undefined') return;
  Chart.defaults.font.family = "'Manrope','Noto Sans Bengali',sans-serif";
  Chart.defaults.color = '#5C6B80';

  const revCtx = document.getElementById('revenueChart');
  if (revCtx) {
    new Chart(revCtx, {
      type: 'bar',
      data: {
        labels: ['জান', 'ফেব', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট'],
        datasets: [{
          label: 'রেভিনিউ (৳)',
          data: [42000, 51000, 47000, 63000, 71000, 68000, 82000, 91000],
          backgroundColor: '#004E9B', borderRadius: 8,
        }]
      },
      options: { plugins: { legend: { display: false } } }
    });
  }

  const enrollCtx = document.getElementById('enrollChart');
  if (enrollCtx) {
    new Chart(enrollCtx, {
      type: 'doughnut',
      data: {
        labels: ['HSC', 'Degree', 'Honours'],
        datasets: [{ data: [540, 210, 180], backgroundColor: ['#004E9B', '#0091B9', '#FFD500'] }]
      },
      options: { plugins: { legend: { position: 'bottom' } }, cutout: '60%' }
    });
  }

  document.querySelectorAll('[data-toggle-publish]').forEach(btn => {
    btn.addEventListener('click', () => {
      btn.textContent = btn.textContent.trim() === 'Published' ? 'Draft' : 'Published';
      btn.classList.toggle('badge-green');
      btn.classList.toggle('badge-yellow');
    });
  });
});
