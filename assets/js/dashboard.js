// COMPASS ICT — dashboard.js : Chart.js analytics, rendered from real data
// the page injects as window.COMPASS_ANALYTICS (see student/analytics.php).

document.addEventListener('DOMContentLoaded', () => {
  if (typeof Chart === 'undefined') return;

  Chart.defaults.font.family = "'Manrope','Noto Sans Bengali',sans-serif";
  Chart.defaults.color = '#5C6B80';

  const data = window.COMPASS_ANALYTICS || { trend: { labels: [], data: [] }, subject: { labels: [], data: [] }, chapter: { labels: [], data: [] }, split: {} };

  const trendCtx = document.getElementById('scoreTrendChart');
  if (trendCtx && data.trend.labels.length) {
    new Chart(trendCtx, {
      type: 'line',
      data: {
        labels: data.trend.labels,
        datasets: [{
          label: 'স্কোর (%)',
          data: data.trend.data,
          borderColor: '#FF6500',
          backgroundColor: 'rgba(255,101,0,.12)',
          fill: true, tension: .35, pointBackgroundColor: '#004E9B', pointRadius: 4,
        }]
      },
      options: { plugins: { legend: { display: false } }, scales: { y: { min: 0, max: 100 } } }
    });
  }

  const subjectCtx = document.getElementById('subjectPerfChart');
  if (subjectCtx && data.subject.labels.length) {
    new Chart(subjectCtx, {
      type: 'bar',
      data: {
        labels: data.subject.labels,
        datasets: [{
          label: 'গড় স্কোর',
          data: data.subject.data,
          backgroundColor: ['#004E9B', '#0091B9', '#FFD500', '#FF6500'],
          borderRadius: 8,
        }]
      },
      options: { plugins: { legend: { display: false } }, scales: { y: { min: 0, max: 100 } } }
    });
  }

  const answerCtx = document.getElementById('answerSplitChart');
  const splitVals = Object.values(data.split || {});
  if (answerCtx && splitVals.some((v) => v > 0)) {
    new Chart(answerCtx, {
      type: 'doughnut',
      data: {
        labels: Object.keys(data.split),
        datasets: [{ data: splitVals, backgroundColor: ['#0091B9', '#FF6500', '#BAE4F0'] }]
      },
      options: { plugins: { legend: { position: 'bottom' } }, cutout: '65%' }
    });
  }

  const diffCtx = document.getElementById('difficultyChart');
  if (diffCtx && data.difficulty && data.difficulty.labels.length) {
    new Chart(diffCtx, {
      type: 'bar',
      data: {
        labels: data.difficulty.labels,
        datasets: [{ label: 'নির্ভুলতা (%)', data: data.difficulty.data, backgroundColor: ['#0091B9', '#FFD500', '#FF6500'], borderRadius: 8 }]
      },
      options: { plugins: { legend: { display: false } }, scales: { y: { min: 0, max: 100 } } }
    });
  }

  const chapterCtx = document.getElementById('chapterPerfChart');
  if (chapterCtx && data.chapter.labels.length) {
    new Chart(chapterCtx, {
      type: 'bar',
      data: {
        labels: data.chapter.labels,
        datasets: [{ label: 'নির্ভুলতা (%)', data: data.chapter.data, backgroundColor: '#004E9B', borderRadius: 8 }]
      },
      options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { min: 0, max: 100 } } }
    });
  }
});
