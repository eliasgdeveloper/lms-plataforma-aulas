(function () {
    const D = window.COREL_ARENA_DATA;
    if (!D) return;

    let moduloId = Number(D.moduloId || 1);
    let stepIndex = 0;
    let selectedOption = null;
    let progress = D.progress || { xp: 0, completed_steps: [], completed_modules: [], stars: [], avatar: '🐣', badges: [] };

    const els = {
        avatar: document.getElementById('avatar-el'),
        headerTitle: document.getElementById('arena-header-title'),
        xpPill: document.getElementById('xp-pill'),
        starsPill: document.getElementById('stars-pill'),
        savePill: document.getElementById('save-pill'),
        modSelect: document.getElementById('module-select'),
        stepList: document.getElementById('step-list'),
        badgeGrid: document.getElementById('badge-grid'),
        eyebrow: document.getElementById('step-eyebrow'),
        title: document.getElementById('step-title'),
        coach: document.getElementById('step-coach'),
        lab: document.getElementById('lab-stage'),
        prompt: document.getElementById('step-prompt'),
        interaction: document.getElementById('interaction-area'),
        btnCheck: document.getElementById('btn-check'),
        btnHint: document.getElementById('btn-hint'),
        btnNext: document.getElementById('btn-next'),
        btnReset: document.getElementById('btn-reset'),
        feedback: document.getElementById('feedback'),
        overlay: document.getElementById('overlay'),
        modalIcon: document.getElementById('modal-icon'),
        modalTitle: document.getElementById('modal-title'),
        modalText: document.getElementById('modal-text'),
        btnCloseModal: document.getElementById('btn-close-modal'),
        confetti: document.getElementById('confetti')
    };

    function playTone(type) {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx = new Ctx();
            const now = ctx.currentTime;
            const freqs = type === 'win' ? [523.25, 659.25, 783.99, 1046.5] : (type === 'ok' ? [523.25, 659.25] : [220, 180]);
            freqs.forEach((f, idx) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = type === 'bad' ? 'sawtooth' : 'triangle';
                osc.frequency.setValueAtTime(f, now + idx * 0.08);
                gain.gain.setValueAtTime(0.08, now + idx * 0.08);
                gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.08 + 0.22);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now + idx * 0.08);
                osc.stop(now + idx * 0.08 + 0.24);
            });
        } catch (e) {}
    }

    function launchConfetti() {
        const canvas = els.confetti;
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
        const parts = Array.from({ length: 70 }, () => ({
            x: Math.random() * canvas.width,
            y: -20 - Math.random() * 100,
            r: 4 + Math.random() * 6,
            dy: 3 + Math.random() * 4,
            dx: (Math.random() - 0.5) * 3,
            c: ['#65b32e', '#38bdf8', '#fbbf24', '#f472b6', '#a7f3d0'][Math.floor(Math.random() * 5)]
        }));
        let frames = 0;
        function tick() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            parts.forEach(p => {
                p.x += p.dx;
                p.y += p.dy;
                ctx.fillStyle = p.c;
                ctx.fillRect(p.x, p.y, p.r, p.r);
            });
            if (++frames < 90) requestAnimationFrame(tick);
            else ctx.clearRect(0, 0, canvas.width, canvas.height);
        }
        tick();
    }

    function normalize(str) {
        return String(str || '').trim().toLowerCase().replace(/\s+/g, '');
    }

    function renderLab(labType) {
        if (!els.lab) return;
        if (labType === 'booleans') {
            els.lab.innerHTML = `
                <div class="lab-toolbar">
                    <span style="font-size:12px;font-weight:800;color:#8cd147;align-self:center">SIMULADOR BOOLEANO:</span>
                    <button type="button" class="lab-tool-btn active" data-bool="orig">Original</button>
                    <button type="button" class="lab-tool-btn" data-bool="weld">Soldar (Weld)</button>
                    <button type="button" class="lab-tool-btn" data-bool="trim">Aparar (Trim)</button>
                    <button type="button" class="lab-tool-btn" data-bool="intersect">Intersecção</button>
                </div>
                <div class="lab-svg-wrap" id="bool-svg-wrap"></div>`;
            const drawBool = (mode) => {
                const wrap = document.getElementById('bool-svg-wrap');
                if (!wrap) return;
                if (mode === 'orig') {
                    wrap.innerHTML = `<svg width="240" height="130" viewBox="0 0 240 130"><circle cx="95" cy="65" r="44" fill="rgba(56,189,248,0.75)" stroke="#fff" stroke-width="2"/><circle cx="145" cy="65" r="44" fill="rgba(101,179,46,0.75)" stroke="#fff" stroke-width="2"/></svg>`;
                } else if (mode === 'weld') {
                    wrap.innerHTML = `<svg width="240" height="130" viewBox="0 0 240 130"><path d="M95,21 A44,44 0 1,0 95,109 A44,44 0 0,0 120,101 A44,44 0 1,0 120,29 A44,44 0 0,0 95,21 Z" fill="#65b32e" stroke="#fff" stroke-width="2.5"/></svg>`;
                } else if (mode === 'trim') {
                    wrap.innerHTML = `<svg width="240" height="130" viewBox="0 0 240 130"><defs><mask id="mTrim"><rect width="240" height="130" fill="#fff"/><circle cx="145" cy="65" r="44" fill="#000"/></mask></defs><circle cx="95" cy="65" r="44" fill="#38bdf8" stroke="#fff" stroke-width="2" mask="url(#mTrim)"/><circle cx="145" cy="65" r="44" fill="none" stroke="rgba(255,255,255,0.35)" stroke-dasharray="4 4"/></svg>`;
                } else {
                    wrap.innerHTML = `<svg width="240" height="130" viewBox="0 0 240 130"><defs><clipPath id="cInt"><circle cx="95" cy="65" r="44"/></clipPath></defs><circle cx="145" cy="65" r="44" fill="#fbbf24" stroke="#fff" stroke-width="2" clip-path="url(#cInt)"/><circle cx="95" cy="65" r="44" fill="none" stroke="rgba(255,255,255,0.3)" stroke-dasharray="4 4"/><circle cx="145" cy="65" r="44" fill="none" stroke="rgba(255,255,255,0.3)" stroke-dasharray="4 4"/></svg>`;
                }
            };
            drawBool('orig');
            els.lab.querySelectorAll('[data-bool]').forEach(b => {
                b.addEventListener('click', () => {
                    els.lab.querySelectorAll('[data-bool]').forEach(x => x.classList.remove('active'));
                    b.classList.add('active');
                    drawBool(b.dataset.bool);
                });
            });
            return;
        }

        if (labType === 'bg_remove') {
            els.lab.innerHTML = `
                <div class="lab-toolbar">
                    <span style="font-size:12px;font-weight:800;color:#8cd147;align-self:center">SIMULADOR REMOÇÃO DE FUNDO:</span>
                    <button type="button" class="lab-tool-btn active" data-bg="raw">Foto com Fundo</button>
                    <button type="button" class="lab-tool-btn" data-bg="powerclip">PowerClip / Bézier</button>
                    <button type="button" class="lab-tool-btn" data-bg="removebg">remove.bg (PNG Transparente)</button>
                </div>
                <div class="lab-svg-wrap" id="bg-svg-wrap"></div>`;
            const drawBg = (mode) => {
                const wrap = document.getElementById('bg-svg-wrap');
                if (!wrap) return;
                if (mode === 'raw') {
                    wrap.innerHTML = `<div style="width:220px;height:120px;background:linear-gradient(135deg,#cbd5e1,#94a3b8);border-radius:10px;display:grid;place-items:center;color:#0f172a;font-weight:800;font-size:28px">🧍 <span style="font-size:12px">Fundo sólido bloqueando o layout</span></div>`;
                } else if (mode === 'powerclip') {
                    wrap.innerHTML = `<div style="width:120px;height:120px;border-radius:50%;border:3px solid #65b32e;background:rgba(56,189,248,0.2);display:grid;place-items:center;font-size:40px">🧍</div>`;
                } else {
                    wrap.innerHTML = `<div style="display:flex;flex-direction:column;align-items:center;gap:6px"><span style="font-size:46px">🧍</span><span style="font-size:11px;color:#a7f3d0;font-weight:700">PNG Transparente pronto para importar (Ctrl+I)</span></div>`;
                }
            };
            drawBg('raw');
            els.lab.querySelectorAll('[data-bg]').forEach(b => {
                b.addEventListener('click', () => {
                    els.lab.querySelectorAll('[data-bg]').forEach(x => x.classList.remove('active'));
                    b.classList.add('active');
                    drawBg(b.dataset.bg);
                });
            });
            return;
        }

        if (labType === 'colors') {
            els.lab.innerHTML = `
                <div class="lab-toolbar">
                    <span style="font-size:12px;font-weight:800;color:#8cd147;align-self:center">LABORATÓRIO CROMÁTICO:</span>
                    <button type="button" class="lab-tool-btn active" data-col="rgb">RGB (Telas / Web)</button>
                    <button type="button" class="lab-tool-btn" data-col="cmyk">CMYK (Gráfica / Tinta)</button>
                </div>
                <div class="lab-svg-wrap" id="col-svg-wrap"></div>`;
            const drawCol = (mode) => {
                const wrap = document.getElementById('col-svg-wrap');
                if (!wrap) return;
                if (mode === 'rgb') {
                    wrap.innerHTML = `<svg width="240" height="120" viewBox="0 0 240 120"><circle cx="95" cy="60" r="34" fill="rgba(255,0,0,0.75)"/><circle cx="145" cy="60" r="34" fill="rgba(0,255,0,0.75)"/><circle cx="120" cy="40" r="34" fill="rgba(0,120,255,0.75)"/><text x="120" y="112" text-anchor="middle" fill="#e2e8f0" font-size="11" font-weight="700">Síntese Aditiva (Luz): R + G + B = Branco</text></svg>`;
                } else {
                    wrap.innerHTML = `<svg width="240" height="120" viewBox="0 0 240 120"><circle cx="90" cy="55" r="30" fill="rgba(0,174,239,0.85)"/><circle cx="150" cy="55" r="30" fill="rgba(236,0,140,0.85)"/><circle cx="120" cy="36" r="30" fill="rgba(255,242,0,0.85)"/><text x="120" y="112" text-anchor="middle" fill="#e2e8f0" font-size="11" font-weight="700">Síntese Subtrativa (Tinta): C + M + Y + K</text></svg>`;
                }
            };
            drawCol('rgb');
            els.lab.querySelectorAll('[data-col]').forEach(b => {
                b.addEventListener('click', () => {
                    els.lab.querySelectorAll('[data-col]').forEach(x => x.classList.remove('active'));
                    b.classList.add('active');
                    drawCol(b.dataset.col);
                });
            });
            return;
        }

        if (labType === 'prepress') {
            els.lab.innerHTML = `
                <div class="lab-toolbar">
                    <span style="font-size:12px;font-weight:800;color:#8cd147;align-self:center">SIMULADOR DE SANGRIA (BLEED 3mm):</span>
                    <button type="button" class="lab-tool-btn active" data-pp="ok">Com Sangria (Correto)</button>
                    <button type="button" class="lab-tool-btn" data-pp="bad">Sem Sangria (Filete Branco)</button>
                </div>
                <div class="lab-svg-wrap" id="pp-svg-wrap"></div>`;
            const drawPp = (mode) => {
                const wrap = document.getElementById('pp-svg-wrap');
                if (!wrap) return;
                if (mode === 'ok') {
                    wrap.innerHTML = `<div style="position:relative;width:210px;height:115px;background:#0150f9;border-radius:6px;display:grid;place-items:center;border:2px dashed #fbbf24"><span style="font-size:12px;font-weight:800;color:#fff">Corte limpo sem filetes brancos ✅</span></div>`;
                } else {
                    wrap.innerHTML = `<div style="position:relative;width:210px;height:115px;background:#fff;padding:6px;border-radius:6px"><div style="width:100%;height:100%;background:#0150f9;display:grid;place-items:center"><span style="font-size:12px;font-weight:800;color:#fff">Borda branca indesejada ❌</span></div></div>`;
                }
            };
            drawPp('ok');
            els.lab.querySelectorAll('[data-pp]').forEach(b => {
                b.addEventListener('click', () => {
                    els.lab.querySelectorAll('[data-pp]').forEach(x => x.classList.remove('active'));
                    b.classList.add('active');
                    drawPp(b.dataset.pp);
                });
            });
            return;
        }

        // Default visual lab: Vector vs Bitmap / Bezier
        els.lab.innerHTML = `
            <div class="lab-toolbar">
                <span style="font-size:12px;font-weight:800;color:#8cd147;align-self:center">INSPETOR VETORIAL INTERATIVO:</span>
                <button type="button" class="lab-tool-btn active" data-vec="vector">Zoom 800% Vetor</button>
                <button type="button" class="lab-tool-btn" data-vec="raster">Zoom 800% Bitmap</button>
            </div>
            <div class="lab-svg-wrap" id="vec-svg-wrap"></div>`;
        const drawVec = (mode) => {
            const wrap = document.getElementById('vec-svg-wrap');
            if (!wrap) return;
            if (mode === 'vector') {
                wrap.innerHTML = `<svg width="220" height="120" viewBox="0 0 220 120"><path d="M25,95 C60,15 160,15 195,95" fill="none" stroke="#65b32e" stroke-width="6" stroke-linecap="round"/><circle cx="25" cy="95" r="5" fill="#fbbf24"/><circle cx="195" cy="95" r="5" fill="#fbbf24"/><line x1="25" y1="95" x2="60" y2="15" stroke="#38bdf8" stroke-dasharray="3 3"/><circle cx="60" cy="15" r="4" fill="#38bdf8"/><text x="110" y="112" text-anchor="middle" fill="#a7f3d0" font-size="11" font-weight="700">Curva matemática perfeita em qualquer zoom</text></svg>`;
            } else {
                wrap.innerHTML = `<svg width="220" height="120" viewBox="0 0 220 120"><g fill="#38bdf8" opacity="0.85"><rect x="40" y="70" width="20" height="20"/><rect x="60" y="50" width="20" height="20"/><rect x="80" y="30" width="20" height="20"/><rect x="100" y="30" width="20" height="20"/><rect x="120" y="50" width="20" height="20"/><rect x="140" y="70" width="20" height="20"/></g><text x="110" y="112" text-anchor="middle" fill="#fecaca" font-size="11" font-weight="700">Bitmap estoura os pixels ao ampliar</text></svg>`;
            }
        };
        drawVec('vector');
        els.lab.querySelectorAll('[data-vec]').forEach(b => {
            b.addEventListener('click', () => {
                els.lab.querySelectorAll('[data-vec]').forEach(x => x.classList.remove('active'));
                b.classList.add('active');
                drawVec(b.dataset.vec);
            });
        });
    }

    function updateHeaderAndBadges() {
        const xp = (progress.completed_steps.length * 25) + (progress.stars.length * 50);
        els.xpPill.textContent = xp + ' XP';
        els.starsPill.textContent = progress.stars.length + '/32 ⭐';
        els.avatar.textContent = progress.avatar || '🐣';

        els.badgeGrid.innerHTML = '';
        Object.keys(D.modules).forEach(idStr => {
            const id = Number(idStr);
            const m = D.modules[id];
            const unlocked = progress.stars.includes(id);
            const div = document.createElement('div');
            div.className = 'badge-item' + (unlocked ? ' unlocked' : '');
            div.title = m.badge_name + (unlocked ? ' (Desbloqueada!)' : ' (Bloqueada)');
            div.textContent = m.avatar;
            els.badgeGrid.appendChild(div);
        });
    }

    function renderStepList() {
        const m = D.modules[moduloId];
        els.headerTitle.textContent = m.titulo;
        els.stepList.innerHTML = '';
        m.steps.forEach((s, idx) => {
            const done = progress.completed_steps.includes(s.id);
            const li = document.createElement('li');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'step-btn' + (idx === stepIndex ? ' active' : '') + (done ? ' done' : '');
            btn.innerHTML = `<span>${idx + 1}. ${s.titulo}</span><span>${done ? '✅' : '○'}</span>`;
            btn.addEventListener('click', () => {
                stepIndex = idx;
                renderCurrentStep();
            });
            li.appendChild(btn);
            els.stepList.appendChild(li);
        });
    }

    function renderCurrentStep() {
        const m = D.modules[moduloId];
        const s = m.steps[stepIndex];
        selectedOption = null;
        els.feedback.className = 'feedback';
        els.feedback.textContent = '';
        els.btnNext.style.display = 'none';

        els.eyebrow.textContent = `Módulo ${moduloId} · Missão ${stepIndex + 1} de ${m.steps.length}`;
        els.title.textContent = s.titulo;
        els.coach.textContent = s.coach;
        els.prompt.textContent = s.enunciado;
        renderLab(m.lab);

        if (s.type === 'mcq') {
            const grid = document.createElement('div');
            grid.className = 'options-grid';
            s.options.forEach((opt, i) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'opt-btn';
                b.textContent = opt;
                b.addEventListener('click', () => {
                    grid.querySelectorAll('.opt-btn').forEach(x => x.classList.remove('selected'));
                    b.classList.add('selected');
                    selectedOption = i;
                });
                grid.appendChild(b);
            });
            els.interaction.innerHTML = '';
            els.interaction.appendChild(grid);
        } else {
            els.interaction.innerHTML = `<input type="text" class="shortcut-input" id="arena-text-input" placeholder="Digite a tecla, atalho ou sigla..." autocomplete="off">`;
            const inp = document.getElementById('arena-text-input');
            inp.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') els.btnCheck.click();
            });
        }

        renderStepList();
        updateHeaderAndBadges();
    }

    async function saveProgress() {
        els.savePill.textContent = 'salvando...';
        try {
            const res = await fetch(D.progressUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    csrf: D.csrf,
                    completed_steps: progress.completed_steps,
                    completed_modules: progress.completed_modules,
                    stars: progress.stars,
                    badges: progress.badges,
                    avatar: progress.avatar
                })
            });
            const data = await res.json();
            if (data && data.ok) {
                progress = data.progress;
                els.savePill.textContent = 'salvo';
                updateHeaderAndBadges();
            }
        } catch (e) {
            els.savePill.textContent = 'offline';
        }
    }

    els.btnHint.addEventListener('click', () => {
        const s = D.modules[moduloId].steps[stepIndex];
        els.feedback.className = 'feedback hint';
        els.feedback.textContent = '💡 Dica do Professor: ' + s.dica;
    });

    els.btnCheck.addEventListener('click', async () => {
        const m = D.modules[moduloId];
        const s = m.steps[stepIndex];
        let ok = false;

        if (s.type === 'mcq') {
            if (selectedOption === null) {
                els.feedback.className = 'feedback hint';
                els.feedback.textContent = 'Escolha uma alternativa antes de validar!';
                return;
            }
            ok = selectedOption === s.answer;
        } else {
            const inp = document.getElementById('arena-text-input');
            const val = inp ? inp.value : '';
            if (!val.trim()) {
                els.feedback.className = 'feedback hint';
                els.feedback.textContent = 'Digite sua resposta antes de validar!';
                return;
            }
            ok = normalize(val) === normalize(s.answer_text);
        }

        if (!ok) {
            playTone('bad');
            els.feedback.className = 'feedback bad';
            els.feedback.textContent = 'Quase lá! Confira a dica e tente novamente.';
            return;
        }

        if (!progress.completed_steps.includes(s.id)) {
            progress.completed_steps.push(s.id);
        }

        const allDoneInMod = m.steps.every(st => progress.completed_steps.includes(st.id));
        let justCompletedModule = false;
        if (allDoneInMod && !progress.stars.includes(moduloId)) {
            progress.stars.push(moduloId);
            if (!progress.completed_modules.includes(moduloId)) progress.completed_modules.push(moduloId);
            if (!progress.badges.includes(m.badge_name)) progress.badges.push(m.badge_name);
            progress.avatar = m.avatar;
            justCompletedModule = true;
        }

        await saveProgress();
        renderStepList();

        if (allDoneInMod) {
            try {
                if (window.parent && window.parent !== window) {
                    window.parent.postMessage({
                        type: 'arena-corel-complete',
                        modulo: moduloId,
                        completed_modules: progress.completed_modules || []
                    }, window.location.origin);
                }
            } catch (e) {}
        }
        if (justCompletedModule) {
            playTone('win');
            launchConfetti();
            els.avatar.classList.add('pop');
            setTimeout(() => els.avatar.classList.remove('pop'), 600);
            els.modalIcon.textContent = m.avatar + ' ⭐';
            els.modalTitle.textContent = `Estrela do Módulo ${moduloId} Desbloqueada!`;
            els.modalText.textContent = `Parabéns, ${D.firstName}! Você conquistou a carinha "${m.badge_name}", +50 XP bônus na Arena e +10 XP no LMS!`;
            els.overlay.classList.add('open');
        } else {
            playTone('ok');
            els.feedback.className = 'feedback ok';
            els.feedback.textContent = '✅ Missão validada! +25 XP conquistados!';
        }

        if (stepIndex < m.steps.length - 1) {
            els.btnNext.style.display = 'inline-block';
        }
    });

    els.btnNext.addEventListener('click', () => {
        const m = D.modules[moduloId];
        if (stepIndex < m.steps.length - 1) {
            stepIndex++;
            renderCurrentStep();
        }
    });

    els.btnCloseModal.addEventListener('click', () => {
        els.overlay.classList.remove('open');
    });

    els.modSelect.addEventListener('change', () => {
        moduloId = Number(els.modSelect.value);
        stepIndex = 0;
        renderCurrentStep();
    });

    els.btnReset.addEventListener('click', async () => {
        if (!confirm('Deseja zerar o progresso da Arena CorelDRAW?')) return;
        const res = await fetch(D.progressUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ csrf: D.csrf, reset: true })
        });
        const data = await res.json();
        if (data && data.ok) {
            progress = data.progress;
            stepIndex = 0;
            renderCurrentStep();
        }
    });

    renderCurrentStep();
    try {
        if (window.parent && window.parent !== window && Array.isArray(progress.completed_modules) && progress.completed_modules.length > 0) {
            window.parent.postMessage({
                type: 'arena-corel-sync',
                completed_modules: progress.completed_modules
            }, window.location.origin);
        }
    } catch (e) {}
})();
