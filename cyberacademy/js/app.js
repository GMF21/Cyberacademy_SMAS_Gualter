/* ============================================================
   SMAS CyberAcademy — JavaScript Principal
   ============================================================ */

// ── Confirmação genérica ──────────────────────────────────────
function confirmar(msg, form) {
  if (confirm(msg)) { document.getElementById(form).submit(); }
}

// ── Flash messages auto-hide ──────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  const flash = document.querySelectorAll('.alert');
  flash.forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .5s';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 500);
    }, 4000);
  });
});

// ── Quiz interactivo ─────────────────────────────────────────
let quizRespostas = {};

function escolherOpcao(pergId, opcId, correcta, explicacao) {
  if (quizRespostas[pergId] !== undefined) return; // já respondeu
  quizRespostas[pergId] = opcId;

  document.querySelectorAll('.quiz-option[data-perg="' + pergId + '"]').forEach(el => {
    const isCorrecta = el.dataset.correta === '1';
    const isEscolhida = parseInt(el.dataset.opc) === opcId;
    el.style.pointerEvents = 'none';
    if (isCorrecta) {
      el.classList.add('correct');
      el.querySelector('.quiz-radio').className = 'quiz-radio ok';
      el.querySelector('.quiz-radio').textContent = '✓';
    } else if (isEscolhida) {
      el.classList.add('wrong');
      el.querySelector('.quiz-radio').className = 'quiz-radio err';
      el.querySelector('.quiz-radio').textContent = '✗';
    }
  });

  // Mostrar explicação
  const expl = document.getElementById('expl-' + pergId);
  if (expl) {
    expl.style.display = 'block';
    expl.className = 'quiz-expl ' + (correcta ? 'correct' : 'wrong');
    expl.innerHTML = (correcta ? '✅ <strong>Correto!</strong> ' : '❌ <strong>Incorreto.</strong> ') + expl.dataset.texto;
  }

  // Atualizar input hidden para submeter
  let inp = document.getElementById('r_' + pergId);
  if (!inp) {
    inp = document.createElement('input');
    inp.type = 'hidden';
    inp.name = 'respostas[' + pergId + ']';
    inp.id = 'r_' + pergId;
    document.getElementById('quiz-form').appendChild(inp);
  }
  inp.value = opcId;

  // Verificar se respondeu a tudo
  const total = document.querySelectorAll('[data-perg-unique]').length;
  const respondidas = Object.keys(quizRespostas).length;
  if (respondidas >= total) {
    document.getElementById('btn-submeter').style.display = 'inline-flex';
  }
}

// ── Progress bar animada ──────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.progress-fill[data-width]').forEach(el => {
    const w = el.dataset.width;
    setTimeout(() => { el.style.width = w + '%'; }, 100);
  });
});

// ── Upload preview ────────────────────────────────────────────
function previewFile(inputId, previewId) {
  const inp = document.getElementById(inputId);
  const prev = document.getElementById(previewId);
  if (!inp || !prev) return;
  inp.addEventListener('change', () => {
    const f = inp.files[0];
    if (f) prev.textContent = '📎 ' + f.name + ' (' + (f.size / 1024 / 1024).toFixed(2) + ' MB)';
  });
}

// ── Admin: confirmar eliminar ─────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-confirm]').forEach(btn => {
    btn.addEventListener('click', e => {
      if (!confirm(btn.dataset.confirm)) e.preventDefault();
    });
  });
});

// ── Marcar notificações como lidas ───────────────────────────
function marcarLida(id) {
  fetch('php/notificacao_lida.php?id=' + id, { method: 'POST' })
    .then(() => {
      const el = document.getElementById('notif-' + id);
      if (el) el.style.opacity = '.5';
      const dot = document.querySelector('.notif-dot');
      const badge = document.querySelector('.nav-badge');
      // actualiza visualmente (reload para count correcto)
    });
}
