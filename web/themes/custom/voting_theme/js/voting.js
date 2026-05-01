(function () {
  'use strict';

  const BASE = (window.votingSettings?.baseUrl ?? '') ;

  // Utilities

  async function api(path, options = {}) {
    const res = await fetch(BASE + path, {
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      credentials: 'same-origin',
      ...options,
    });
    const json = await res.json();
    if (!res.ok) throw new Error(json.message ?? json.error ?? 'Erro desconhecido');
    return json.data ?? json;
  }

  function el(tag, attrs = {}, ...children) {
    const e = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => {
      if (k === 'style' && typeof v === 'object') Object.assign(e.style, v);
      else if (k.startsWith('on')) e.addEventListener(k.slice(2), v);
      else e.setAttribute(k, v);
    });
    children.flat().forEach(c => e.append(typeof c === 'string' ? document.createTextNode(c) : c));
    return e;
  }

  // List Page

  async function initList() {
    const grid  = document.getElementById('questions-grid');
    const count = document.getElementById('questions-count');
    const error = document.getElementById('questions-error');
    if (!grid) return;

    try {
      const questions = await api('/api/voting/questions');

      count.textContent = `${questions.length} pergunta${questions.length !== 1 ? 's' : ''} cadastrada${questions.length !== 1 ? 's' : ''}`;
      grid.innerHTML = '';

      if (questions.length === 0) {
        grid.innerHTML = '<p style="color:var(--color-muted)">Nenhuma pergunta disponível no momento.</p>';
        return;
      }

      questions.forEach(q => grid.appendChild(buildQuestionCard(q)));
    } catch (e) {
      grid.innerHTML = '';
      error.style.display = 'block';
      error.textContent = e.message;
    }
  }

  function buildQuestionCard(q) {
    console.log(parseInt(q.show_results));
    const showResultsBadge = parseInt(q.show_results)
      ? `<span style="display:inline-flex;align-items:center;gap:.25rem;font-size:.75rem;color:var(--color-muted)">
           <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
           Resultados visíveis
         </span>`
      : `<span style="display:inline-flex;align-items:center;gap:.25rem;font-size:.75rem;color:var(--color-muted)">
           <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
           Resultados ocultos
         </span>`;

    const card = document.createElement('a');
    card.href = `/vote/${q.id}`;
    card.style.cssText = 'display:flex;flex-direction:column;overflow:hidden;border-radius:1rem;border:1px solid var(--color-border);background:var(--color-card);padding:1.5rem;text-decoration:none;color:inherit;transition:transform .15s,border-color .15s;box-shadow:var(--shadow-card)';
    card.onmouseover = () => { card.style.transform = 'translateY(-2px)'; card.style.borderColor = 'rgba(99,102,241,.4)'; };
    card.onmouseout  = () => { card.style.transform = '';                  card.style.borderColor = 'var(--color-border)'; };

    card.innerHTML = `
      <div style="margin-bottom:1rem;display:flex;align-items:center;gap:.5rem;flex-wrap:wrap">
        <span style="display:inline-flex;border-radius:999px;background:var(--color-accent-bg);padding:.125rem .625rem;font-size:.75rem;font-weight:500;color:var(--color-accent-fg)">Aberta para votação</span>
        ${showResultsBadge}
      </div>
      <h3 style="font-size:1.125rem;font-weight:600;line-height:1.4;letter-spacing:-.01em">${q.title}</h3>
      <div style="margin-top:1.25rem;display:flex;align-items:center;justify-content:space-between;border-top:1px solid var(--color-border);padding-top:1rem">
        <span style="font-size:.75rem;color:var(--color-muted)">${q.options_count ?? '—'} opções</span>
        <span style="display:inline-flex;align-items:center;gap:.25rem;font-size:.875rem;font-weight:500;color:var(--color-primary)">
          Votar →
        </span>
      </div>
    `;
    return card;
  }

  // Question Page

  let selectedOptionId = null;
  let currentQuestion = null;

  async function initQuestion() {
    const header  = document.getElementById('question-header');
    const optList = document.getElementById('options-list');
    const footer  = document.getElementById('vote-footer');
    const error   = document.getElementById('question-error');
    if (!header || !window.votingSettings?.questionId) return;

    try {
      const q = await api(`/api/voting/questions/${window.votingSettings.questionId}`);
      currentQuestion = q;

      // Header
      header.innerHTML = `
        <h1 style="font-size:clamp(1.5rem,4vw,2.25rem);font-weight:700;letter-spacing:-.02em;line-height:1.25">${q.title}</h1>
      `;

      if (q.has_voted) {
        if (q.show_results) {
          await loadAndShowResults(q);
        } else {
          optList.innerHTML = '<p style="color:var(--color-muted);text-align:center;padding:2rem">Você já votou nesta pergunta. Os resultados estão ocultos no momento.</p>';
        }
      } else {
        // Options to Vote  
        optList.innerHTML = '';
        q.options.forEach(opt => optList.appendChild(buildOptionButton(opt)));
        footer.style.display = 'flex';
      }
    } catch (e) {
      header.innerHTML = '';
      error.style.display = 'block';
      error.textContent = e.message;
    }
  }

  function buildOptionButton(opt) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.dataset.optionId = opt.id;
    btn.style.cssText = 'width:100%;overflow:hidden;border-radius:1rem;border:1px solid var(--color-border);background:var(--color-card);padding:1rem;text-align:left;cursor:pointer;transition:border-color .15s,box-shadow .15s;box-shadow:none';

    const img = opt.image_url
      ? `<img src="${opt.image_url}" alt="${opt.title}" style="height:4rem;width:4rem;flex-shrink:0;border-radius:.75rem;object-fit:cover;ring:1px solid var(--color-border)" loading="lazy">`
      : '';

    btn.innerHTML = `
      <div style="display:flex;align-items:center;gap:1rem">
        ${img}
        <div style="min-width:0;flex:1">
          <h3 style="font-weight:600;font-size:.95rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${opt.title}</h3>
          ${opt.description ? `<p style="margin-top:.25rem;font-size:.875rem;color:var(--color-muted);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">${opt.description}</p>` : ''}
        </div>
      </div>
    `;

    btn.addEventListener('click', () => selectOption(btn, opt.id));
    return btn;
  }

  function selectOption(btn, optionId) {
    // Reset all
    document.querySelectorAll('#options-list button').forEach(b => {
      b.style.borderColor = 'var(--color-border)';
      b.style.boxShadow   = 'none';
      b.style.background  = 'var(--color-card)';
    });

    // Highlight selected
    btn.style.borderColor = 'var(--color-primary)';
    btn.style.boxShadow   = '0 0 0 3px rgba(99,102,241,.15)';

    selectedOptionId = optionId;

    const confirmBtn = document.getElementById('confirm-vote');
    const hint       = document.getElementById('vote-hint');
    confirmBtn.disabled = false;
    confirmBtn.style.opacity = '1';
    confirmBtn.style.cursor  = 'pointer';
    hint.textContent = 'Opção selecionada. Clique em confirmar para votar.';
  }

  window.votingApp = {
    async confirmVote() {
      if (!selectedOptionId) return;

      const btn = document.getElementById('confirm-vote');
      btn.disabled = true;
      btn.textContent = 'Enviando…';

      try {
        const result = await api(`/api/voting/vote`, {
          method: 'POST',
          body: JSON.stringify({ question_id: window.votingSettings.questionId, option_id: selectedOptionId }),
        });

        document.getElementById('vote-footer').style.display = 'none';
        document.getElementById('options-list').style.display = 'none';

        if (currentQuestion && currentQuestion.show_results) {
          await loadAndShowResults(currentQuestion);
        } else {
          document.getElementById('results-area').style.display = 'block';
          document.getElementById('results-area').innerHTML = '<p style="color:var(--color-muted);text-align:center;padding:2rem">Voto registrado com sucesso! Os resultados serão exibidos pelo administrador posteriormente.</p>';
        }
      } catch (e) {
        btn.disabled = false;
        btn.textContent = 'Confirmar voto →';
        btn.style.opacity = '1';

        const errorEl = document.getElementById('question-error');
        errorEl.style.display = 'block';

        if (e.message.includes('403') || e.message.toLowerCase().includes('access denied')) {
          errorEl.innerHTML = 'Você precisa estar <a href="/user/login?destination=/vote/' + window.votingSettings.questionId + '">autenticado</a> para votar.';
        } else {
          errorEl.textContent = e.message;
        }
      }
    }
  };

  async function loadAndShowResults(q) {
    const area  = document.getElementById('results-area');
    area.style.display = 'block';
    area.innerHTML = '<p style="color:var(--color-muted);text-align:center;">Carregando resultados...</p>';

    try {
      const resultsData = await api(`/api/voting/results/${q.id}`);
      const totalVotes = resultsData.reduce((acc, curr) => acc + curr.total, 0);

      const optionsWithResults = q.options.map(opt => {
        const res = resultsData.find(r => String(r.option_id) === String(opt.id));
        const votes = res ? res.total : 0;
        const percentage = totalVotes > 0 ? ((votes / totalVotes) * 100).toFixed(1) : 0;
        return { ...opt, votes, percentage: parseFloat(percentage) };
      }).sort((a, b) => b.votes - a.votes);

      renderResultsUI(optionsWithResults, totalVotes);
    } catch (e) {
      area.innerHTML = `<p style="color:#dc2626;text-align:center;">${e.message}</p>`;
    }
  }

  function renderResultsUI(options, totalVotes) {
    const area  = document.getElementById('results-area');
    
    const rows = options.map((opt, index) => {
      const isWinner = index === 0 && opt.votes > 0;
      
      const trophyIcon = isWinner ? `
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trophy h-4 w-4 shrink-0 text-primary" aria-hidden="true"><path d="M10 14.66v1.626a2 2 0 0 1-.976 1.696A5 5 0 0 0 7 21.978"></path><path d="M14 14.66v1.626a2 2 0 0 0 .976 1.696A5 5 0 0 1 17 21.978"></path><path d="M18 9h1.5a1 1 0 0 0 0-5H18"></path><path d="M4 22h16"></path><path d="M6 9a6 6 0 0 0 12 0V3a1 1 0 0 0-1-1H7a1 1 0 0 0-1 1z"></path><path d="M6 9H4.5a1 1 0 0 1 0-5H6"></path></svg>
      ` : '';

      const imgHtml = opt.image_url 
        ? `<img alt="${opt.title}" class="h-16 w-16 shrink-0 rounded-xl object-cover ring-1 ring-border" loading="lazy" src="${opt.image_url}">`
        : '';

      const descriptionHtml = opt.description 
        ? `<p class="mt-0.5 line-clamp-2 text-sm text-muted-foreground">${opt.description}</p>`
        : '';

      return `
        <button type="button" disabled class="group relative w-full overflow-hidden rounded-2xl border bg-card p-4 text-left transition-all border-border/60">
          <div class="absolute inset-y-0 left-0 -z-0 transition-all duration-700" style="width: 0%; background: var(--gradient-primary); opacity: 0.18;" data-width="${opt.percentage}%"></div>
          <div class="relative flex items-center gap-4">
            ${imgHtml}
            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-2">
                <h3 class="truncate font-semibold">${opt.title}</h3>
                ${trophyIcon}
              </div>
              ${descriptionHtml}
            </div>
            <div class="shrink-0 text-right">
              <div class="text-base font-bold tabular-nums">${Math.round(opt.percentage)}%</div>
              <div class="text-xs text-muted-foreground tabular-nums">${opt.votes} votos</div>
            </div>
          </div>
        </button>
      `;
    }).join('');

    area.innerHTML = `
      <div class="space-y-3">
        ${rows}
      </div>
      <p style="font-size:.875rem;color:var(--color-muted);margin-top:1.5rem;text-align:center">${totalVotes} voto${totalVotes !== 1 ? 's' : ''} no total</p>
    `;

    // Animate bars after render
    requestAnimationFrame(() => {
      setTimeout(() => {
        area.querySelectorAll('[data-width]').forEach(bar => {
          bar.style.width = bar.dataset.width;
        });
      }, 50);
    });
  }

  // ── Boot ──────────────────────────────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', () => {
    initList();
    initQuestion();
  });

})();

if (window.tailwind) {
  window.tailwind.config = {
    darkMode: 'class',
    theme: {
      extend: {
        colors: {
          primary:     'oklch(0.52 0.22 285)',
          'primary-foreground':'oklch(0.99 0.005 270)',
          background:  'oklch(0.985 0.005 270)',
          foreground:  'oklch(0.18 0.04 270)',
          card:        'oklch(1 0 0)',
          muted:       'oklch(0.96 0.012 270)',
          'muted-foreground':  'oklch(0.50 0.03 270)',
          accent:      'oklch(0.92 0.06 295)',
          'accent-foreground': 'oklch(0.28 0.10 290)',
          border:      'oklch(0.91 0.015 270)',
        },
        borderRadius: {
          DEFAULT: '0.875rem',
          sm: '0.625rem',
          lg: '0.875rem',
          xl: '1.125rem',
          '2xl': '1.25rem',
          '3xl': '1.375rem',
        },
        boxShadow: {
          card:    '0 1px 3px oklch(0.18 0.04 270 / 0.04), 0 8px 24px -8px oklch(0.18 0.04 270 / 0.08)',
          elegant: '0 10px 40px -12px oklch(0.52 0.22 285 / 0.25)',
          glow:    '0 0 0 1px oklch(0.52 0.22 285 / 0.1), 0 8px 30px -6px oklch(0.52 0.22 285 / 0.35)',
        },
      },
    },
  };
}