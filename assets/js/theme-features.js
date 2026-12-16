/**
 * Theme Features - JS Unificado v5.4.0 (Agenda Global 2026 v2, Busca Twitch, Painel Admin)
 */
document.addEventListener('DOMContentLoaded', () => {

    const isAdmin = typeof cdsCoreData !== 'undefined' && cdsCoreData.isDir === 'admin';

    const SVG_TRASH = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>';
    const SVG_COPY = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>';
    const SVG_CHEVRON = '<svg class="cds-ui-ico cds-tw2-past-ico" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>';
    const SVG_GAME = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="6" x2="10" y1="11" y2="11"/><line x1="8" x2="8" y1="9" y2="13"/><line x1="15" x2="15.01" y1="12" y2="12"/><line x1="18" x2="18.01" y1="10" y2="10"/><path d="M17.32 5H6.68a4 4 0 0 0-3.978 3.59c-.006.052-.01.101-.017.152C2.604 9.416 2 14.456 2 16a3 3 0 0 0 3 3c1 0 1.5-.5 2-1l1.414-1.414A2 2 0 0 1 9.828 16h4.344a2 2 0 0 1 1.414.586L17 18c.5.5 1 1 2 1a3 3 0 0 0 3-3c0-1.545-.604-6.584-.685-7.258-.007-.05-.011-.1-.017-.151A4 4 0 0 0 17.32 5z"/></svg>';

    const pad2 = (n) => String(Math.max(0, parseInt(n, 10) || 0)).padStart(2, '0');

    /** Ordena (dia ISO 1..7, hora, min) e remove duplicados exatos, preservando a capa da Twitch. */
    const normalizeAgendaList = (items) => {
        if (!Array.isArray(items)) return [];
        const seen = new Set();
        const out = [];
        for (const raw of items) {
            if (!raw || typeof raw !== 'object') continue;
            const d = Math.max(1, Math.min(7, parseInt(raw.d, 10) || 1));
            const h = Math.max(0, Math.min(23, parseInt(raw.h, 10) || 0));
            const m = Math.max(0, Math.min(59, parseInt(raw.m, 10) || 0));
            const t = String(raw.t ?? '').trim();
            const g = String(raw.g ?? '').trim();
            const img = String(raw.img ?? '').trim();
            const type = ['oficial', 'extra', 'off'].includes(raw.type) ? raw.type : 'oficial';
            const key = `${d}-${pad2(h)}:${pad2(m)}-${t.toLowerCase()}`;
            if (seen.has(key)) continue;
            seen.add(key);
            out.push({ d, type, h, m, t, g, img });
        }
        out.sort((a, b) => (a.d - b.d) || (a.h - b.h) || (a.m - b.m));
        return out;
    };

    /* ============================================================
       1. PAINEL ADMIN (ABAS, AGENDA GLOBAL 2026 v2, TWITCH & OUVIR)
       ============================================================ */
    if (isAdmin) {
        const tabs = document.querySelectorAll('.cds-tab-btn');
        const panes = document.querySelectorAll('.cds-tab-pane');

        const activateTab = (targetId) => {
            const btn = document.querySelector(`.cds-tab-btn[data-target="${targetId}"]`);
            const pane = document.getElementById(targetId);
            if (!btn || !pane) return;
            tabs.forEach((t) => {
                t.classList.remove('active');
                t.setAttribute('aria-selected', 'false');
            });
            panes.forEach((p) => p.classList.remove('active'));
            btn.classList.add('active');
            btn.setAttribute('aria-selected', 'true');
            pane.classList.add('active');
            try { sessionStorage.setItem('cds_admin_tab', targetId); } catch (e) {}
        };

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => activateTab(tab.dataset.target));
        });

        const hashTab = (window.location.hash || '').replace('#', '');
        if (hashTab && document.getElementById(hashTab)) {
            activateTab(hashTab);
        } else {
            try {
                const savedTab = sessionStorage.getItem('cds_admin_tab');
                if (savedTab && document.getElementById(savedTab)) activateTab(savedTab);
            } catch (e) {}
        }
        window.addEventListener('hashchange', () => {
            const h = (window.location.hash || '').replace('#', '');
            if (h && document.getElementById(h)) activateTab(h);
        });

        // Seletor de provedor + teste de voz (nuvem + navegador) + limpeza de chave antiga
        const ovProvSel = document.getElementById('cds_ov_provider');
        const syncOvFields = () => {
            if (!ovProvSel) return;
            const p = ovProvSel.value;
            document.querySelectorAll('.cds-ov-gfield').forEach((el) => {
                el.style.display = (p === 'google' || p === 'auto') ? '' : 'none';
            });
            document.querySelectorAll('.cds-ov-afield').forEach((el) => {
                el.style.display = (p === 'azure' || p === 'auto') ? '' : 'none';
            });
            document.querySelectorAll('.cds-ov-cfield').forEach((el) => {
                el.style.display = (p === 'custom') ? '' : 'none';
            });
        };
        if (ovProvSel) {
            ovProvSel.addEventListener('change', syncOvFields);
            syncOvFields();
        }

        const ovTestBtn = document.getElementById('cds-ov-test-btn');
        const ovBrowserBtn = document.getElementById('cds-ov-test-browser');
        const ovClearLegacyBtn = document.getElementById('cds-ov-clear-legacy');
        const ovPurgeBtn = document.getElementById('cds-ov-purge-btn');
        const ovOut = document.getElementById('cds-ov-test-out');
        const ovAudio = document.getElementById('cds-ov-test-audio');

        if (ovClearLegacyBtn && cdsCoreData && cdsCoreData.ajaxUrl) {
            ovClearLegacyBtn.addEventListener('click', async () => {
                if (ovOut) { ovOut.textContent = 'Removendo chave antiga do tema…'; ovOut.style.color = '#00ffcc'; }
                const fd = new FormData();
                fd.append('action', 'cdsov_clear_legacy');
                fd.append('nonce', cdsCoreData.ouvirNonce || '');
                try {
                    const r = await fetch(cdsCoreData.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
                    const d = await r.json();
                    if (d && d.success) {
                        const ign = document.getElementById('cds_ov_ignore_legacy');
                        if (ign) ign.value = '1';
                        const alertBox = ovClearLegacyBtn.closest('.cds-ov-alert-box');
                        if (alertBox) alertBox.remove();
                        if (ovOut) {
                            ovOut.textContent = 'Chave antiga removida! O site agora usa a voz do aparelho (ou a nova chave que você salvar) sem erro 401.';
                            ovOut.style.color = '#39ff14';
                        }
                    } else if (ovOut) {
                        ovOut.textContent = 'Não foi possível remover a chave antiga.';
                        ovOut.style.color = '#ef4444';
                    }
                } catch (e) {
                    if (ovOut) { ovOut.textContent = 'Erro de rede ao remover chave antiga.'; ovOut.style.color = '#ef4444'; }
                }
            });
        }

        if (ovBrowserBtn) {
            const runBrowserTest = () => {
                const S = window.speechSynthesis;
                if (!S || !window.SpeechSynthesisUtterance) {
                    if (ovOut) { ovOut.textContent = 'Este navegador não suporta síntese de voz local.'; ovOut.style.color = '#ef4444'; }
                    return;
                }
                const speakNow = () => {
                    const vs = (S.getVoices && S.getVoices()) || [];
                    const pt = vs.filter((v) => /^pt[-_]?BR/i.test(v.lang));
                    const u = new SpeechSynthesisUtterance('Olá! A voz gratuita do navegador está funcionando automaticamente no Cidade dos Sims.');
                    window.__cdsOvTestUtt = u;
                    u.lang = 'pt-BR';
                    if (pt.length) {
                        pt.sort((a, b) => (/Natural|Online|Neural|Google|Microsoft/i.test(b.name) ? 1 : 0) - (/Natural|Online|Neural|Google|Microsoft/i.test(a.name) ? 1 : 0));
                        u.voice = pt[0];
                    }
                    if (ovOut) {
                        ovOut.textContent = 'Reproduzindo voz local do navegador: ' + (u.voice ? u.voice.name : 'padrão pt-BR') + '.';
                        ovOut.style.color = '#39ff14';
                    }
                    try { if (S.paused) S.resume(); } catch (e) {}
                    S.speak(u);
                };
                const busy = S.speaking || S.pending;
                if (busy) {
                    try { S.cancel(); } catch (e) {}
                    setTimeout(speakNow, 100);
                } else {
                    speakNow();
                }
            };
            ovBrowserBtn.addEventListener('click', runBrowserTest);
            ovBrowserBtn._runBrowserTest = runBrowserTest;
        }

        if (ovTestBtn && cdsCoreData && cdsCoreData.ajaxUrl) {
            ovTestBtn.addEventListener('click', async () => {
                if ((document.getElementById('cds_ov_provider')?.value || 'auto') === 'device' && ovBrowserBtn && ovBrowserBtn._runBrowserTest) {
                    ovBrowserBtn._runBrowserTest();
                    return;
                }
                if (ovOut) { ovOut.textContent = 'Testando voz neural na nuvem…'; ovOut.style.color = '#00ffcc'; }
                const fd = new FormData();
                fd.append('action', 'cdsov_test');
                fd.append('nonce', cdsCoreData.ouvirNonce || '');
                fd.append('provider', document.getElementById('cds_ov_provider')?.value || 'auto');
                fd.append('ignore_legacy', document.getElementById('cds_ov_ignore_legacy')?.value || '0');
                fd.append('google_key', document.getElementById('cds_ov_gkey')?.value || '');
                fd.append('google_voice', document.getElementById('cds_ov_gvoice')?.value || 'pt-BR-Chirp3-HD-Aoede');
                fd.append('key', document.getElementById('cds_ov_key')?.value || '');
                fd.append('region', document.getElementById('cds_ov_region')?.value || 'brazilsouth');
                fd.append('voice', document.getElementById('cds_ov_voice')?.value || 'FranciscaNeural');
                fd.append('quality', document.getElementById('cds_ov_quality')?.value || '96k');
                fd.append('custom_url', document.getElementById('cds_ov_curl')?.value || '');
                fd.append('custom_key', document.getElementById('cds_ov_ckey')?.value || '');
                fd.append('custom_model', document.getElementById('cds_ov_cmodel')?.value || 'kokoro');
                fd.append('custom_voice', document.getElementById('cds_ov_cvoice')?.value || 'pf_dora');
                try {
                    const r = await fetch(cdsCoreData.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
                    const d = await r.json();
                    if (!d || !d.success) {
                        if (ovOut) { ovOut.textContent = 'Erro: ' + ((d && d.data) || 'sem resposta'); ovOut.style.color = '#ef4444'; }
                        return;
                    }
                    if (ovOut) {
                        ovOut.textContent = `Funcionando (${d.data.engine}): voz ${d.data.voice} (${d.data.quality}), ${d.data.ms} ms. Clique em Salvar opções se mudou algo.`;
                        ovOut.style.color = '#39ff14';
                    }
                    if (ovAudio) {
                        ovAudio.hidden = false;
                        ovAudio.src = 'data:audio/mpeg;base64,' + d.data.audio;
                        const p = ovAudio.play();
                        if (p && p.catch) p.catch(() => {});
                    }
                } catch (e) {
                    if (ovOut) { ovOut.textContent = 'Erro de rede ao testar voz.'; ovOut.style.color = '#ef4444'; }
                }
            });
        }
        if (ovPurgeBtn && cdsCoreData && cdsCoreData.ajaxUrl) {
            ovPurgeBtn.addEventListener('click', async () => {
                if (ovOut) { ovOut.textContent = 'Limpando áudios MP3 em cache…'; ovOut.style.color = '#00ffcc'; }
                const fd = new FormData();
                fd.append('action', 'cdsov_purge');
                fd.append('nonce', cdsCoreData.ouvirNonce || '');
                try {
                    const r = await fetch(cdsCoreData.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
                    const d = await r.json();
                    if (d && d.success) {
                        if (ovOut) { ovOut.textContent = `Cache limpo: ${d.data.removed} arquivo(s) MP3 removido(s).`; ovOut.style.color = '#39ff14'; }
                    } else if (ovOut) {
                        ovOut.textContent = 'Não foi possível limpar o cache de áudios.'; ovOut.style.color = '#ef4444';
                    }
                } catch (e) {
                    if (ovOut) { ovOut.textContent = 'Erro de rede ao limpar cache.'; ovOut.style.color = '#ef4444'; }
                }
            });
        }

        // --- CONSTRUTOR AGENDA GLOBAL 2026 v2 ---
        const rowsContainer = document.getElementById('cds-agenda-rows');
        const addBtn = document.getElementById('cds-add-row');
        const sortDedupBtn = document.getElementById('cds-sort-dedup');
        const syncTwitchBtn = document.getElementById('cds-sync-twitch');
        const loadDefaultBtn = document.getElementById('cds-load-default');
        const summaryEl = document.getElementById('cds-ag-summary');
        const dataInput = document.getElementById('cds_agenda_data');
        const vacCheck = document.getElementById('cds_agenda_off_active');
        const vacBadge = document.getElementById('cds-vac-badge');

        if (!rowsContainer || !dataInput) return;

        let agendaData = [];
        try { agendaData = normalizeAgendaList(JSON.parse(dataInput.value || '[]')); } catch (e) { agendaData = []; }

        const escAdmin = (s) => String(s ?? '').replace(/[&<>"']/g,
            (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        const flashStatus = (msg, isErr = false) => {
            const st = document.getElementById('cds-save-status');
            if (!st) return;
            st.textContent = msg;
            st.classList.toggle('is-error', !!isErr);
            clearTimeout(st._t);
            st._t = setTimeout(() => { st.textContent = ''; }, 3800);
        };

        const ISO_DAYS = [
            [1, 'Segunda'],
            [2, 'Terça'],
            [3, 'Quarta'],
            [4, 'Quinta'],
            [5, 'Sexta'],
            [6, 'Sábado'],
            [7, 'Domingo'],
        ];
        const weekDates = (cdsCoreData && cdsCoreData.weekDates) || {};

        /* --- SELETOR FLUTUANTE DE JOGOS / CATEGORIAS DA TWITCH (Helix API) --- */
        const gamesUrl = (cdsCoreData && cdsCoreData.gamesUrl) || '';
        const gamesCache = new Map();
        const dropdown = document.createElement('div');
        dropdown.id = 'cds-game-dropdown';
        dropdown.className = 'cds-game-dropdown';
        dropdown.setAttribute('role', 'listbox');
        dropdown.hidden = true;
        document.body.appendChild(dropdown);

        let activeRow = null;
        let activeInput = null;
        let activeIndex = -1;
        let currentItems = [];
        let fetchTimer = null;
        let reqSeq = 0;

        const updateRowThumb = (row, imgUrl) => {
            const wrap = row.querySelector('.cds-game-thumb-wrap');
            if (!wrap) return;
            if (imgUrl) {
                wrap.innerHTML = `<img class="cds-game-thumb" src="${escAdmin(imgUrl)}" alt="" loading="lazy">`;
                wrap.classList.add('has-img');
            } else {
                wrap.innerHTML = SVG_GAME;
                wrap.classList.remove('has-img');
            }
        };

        const positionDropdown = (input) => {
            if (!input) return;
            const rect = input.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            const dropH = 280;
            const width = Math.max(rect.width + 38, 260);
            let left = rect.left - 36;
            if (left + width > window.innerWidth - 12) left = window.innerWidth - width - 12;
            if (left < 12) left = 12;

            dropdown.style.width = `${width}px`;
            dropdown.style.left = `${left}px`;
            if (spaceBelow < dropH && rect.top > dropH) {
                dropdown.style.top = 'auto';
                dropdown.style.bottom = `${window.innerHeight - rect.top + 6}px`;
            } else {
                dropdown.style.bottom = 'auto';
                dropdown.style.top = `${rect.bottom + 6}px`;
            }
        };

        const closeDropdown = () => {
            dropdown.hidden = true;
            activeIndex = -1;
            currentItems = [];
        };

        const selectGame = (item) => {
            if (!activeRow || !activeInput || !item) return;
            activeInput.value = item.name;
            activeInput.dataset.pickedName = item.name;
            const imgInput = activeRow.querySelector('.cds-input-img');
            if (imgInput) imgInput.value = item.img || '';
            updateRowThumb(activeRow, item.thumb || item.img || '');
            serializeData();
            closeDropdown();
        };

        const highlightOption = (idx) => {
            const opts = dropdown.querySelectorAll('.cds-game-option');
            if (!opts.length) return;
            activeIndex = (idx + opts.length) % opts.length;
            opts.forEach((el, i) => el.classList.toggle('is-active', i === activeIndex));
            opts[activeIndex].scrollIntoView({ block: 'nearest' });
        };

        const renderDropdownItems = (items, query, errorReason = '') => {
            currentItems = items || [];
            activeIndex = -1;
            if (errorReason === 'missing_credentials') {
                dropdown.innerHTML = '<div class="cds-game-empty">Configure Client ID e Client Secret na aba <strong>Comunidade</strong> para buscar categorias na Twitch.</div>';
                return;
            }
            if (!currentItems.length) {
                dropdown.innerHTML = `<div class="cds-game-empty">Nenhuma categoria encontrada para "${escAdmin(query)}".</div>`;
                return;
            }
            const head = query ? `Resultados na Twitch para "${escAdmin(query)}"` : 'Categorias populares na Twitch';
            dropdown.innerHTML = `<div class="cds-game-head">${head}</div>` + currentItems.map((it, idx) => `
                <button type="button" class="cds-game-option" data-idx="${idx}" role="option">
                    <img class="cds-game-option-img" src="${escAdmin(it.thumb || it.img)}" alt="" loading="lazy">
                    <span class="cds-game-option-name">${escAdmin(it.name)}</span>
                </button>
            `).join('');

            dropdown.querySelectorAll('.cds-game-option').forEach((btn) => {
                btn.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    const idx = parseInt(btn.dataset.idx, 10);
                    selectGame(currentItems[idx]);
                });
            });
        };

        const queryTwitchGames = async (query) => {
            if (!gamesUrl) return;
            const key = query.trim().toLowerCase();
            if (gamesCache.has(key)) {
                renderDropdownItems(gamesCache.get(key), query);
                return;
            }
            const mySeq = ++reqSeq;
            dropdown.innerHTML = '<div class="cds-game-empty">Buscando categorias na Twitch…</div>';
            try {
                const url = key ? `${gamesUrl}?q=${encodeURIComponent(query.trim())}` : gamesUrl;
                const res = await fetch(url, {
                    credentials: 'same-origin',
                    headers: { 'X-WP-Nonce': cdsCoreData.nonce },
                });
                const json = await res.json();
                if (mySeq !== reqSeq) return;
                if (json && json.ok && Array.isArray(json.items)) {
                    gamesCache.set(key, json.items);
                    renderDropdownItems(json.items, query);
                } else {
                    renderDropdownItems([], query, (json && json.reason) || 'error');
                }
            } catch (e) {
                if (mySeq !== reqSeq) return;
                dropdown.innerHTML = '<div class="cds-game-empty">Não foi possível consultar a Twitch agora.</div>';
            }
        };

        const openDropdownFor = (row, input) => {
            activeRow = row;
            activeInput = input;
            positionDropdown(input);
            dropdown.hidden = false;
            clearTimeout(fetchTimer);
            const q = input.value.trim();
            fetchTimer = setTimeout(() => queryTwitchGames(q), q ? 220 : 0);
        };

        window.addEventListener('resize', () => { if (!dropdown.hidden && activeInput) positionDropdown(activeInput); });
        rowsContainer.addEventListener('scroll', () => { if (!dropdown.hidden && activeInput) positionDropdown(activeInput); });
        document.addEventListener('mousedown', (e) => {
            if (!dropdown.hidden && !dropdown.contains(e.target) && e.target !== activeInput) {
                closeDropdown();
            }
        });

        const updateSummary = (list) => {
            if (!summaryEl) return;
            const active = list.filter((i) => i.type !== 'off');
            const oficiais = active.filter((i) => i.type === 'oficial').length;
            const extras = active.filter((i) => i.type === 'extra').length;
            const isVac = !!vacCheck?.checked;
            summaryEl.innerHTML = `
                <span class="cds-ag-stat-pill"><b>${active.length}</b> lives</span>
                <span class="cds-ag-stat-pill is-oficial"><b>${oficiais}</b> oficiais</span>
                <span class="cds-ag-stat-pill is-extra"><b>${extras}</b> extras</span>
                ${isVac ? '<span class="cds-ag-stat-pill is-vac">Férias ativas</span>' : ''}
            `;
            if (vacBadge) {
                vacBadge.textContent = isVac ? 'Ativo' : 'Inativo';
                vacBadge.classList.toggle('is-on', isVac);
            }
        };

        const parseTime = (val) => {
            const parts = String(val || '19:30').split(':');
            const h = Math.max(0, Math.min(23, parseInt(parts[0], 10) || 0));
            const m = Math.max(0, Math.min(59, parseInt(parts[1], 10) || 0));
            return { h, m };
        };

        const renderRow = (item = {}) => {
            const row = document.createElement('div');
            row.className = 'cds-agenda-row cds-ag-row-v2';
            const dayVal = parseInt(item.d, 10) || 2;
            const hVal = item.h !== undefined ? parseInt(item.h, 10) : 19;
            const mVal = item.m !== undefined ? parseInt(item.m, 10) : 30;
            const timeVal = `${pad2(Number.isNaN(hVal) ? 19 : hVal)}:${pad2(Number.isNaN(mVal) ? 30 : mVal)}`;
            const typeVal = ['oficial', 'extra', 'off'].includes(item.type) ? item.type : 'oficial';
            const imgVal = String(item.img ?? '').trim();

            row.dataset.type = typeVal;
            row.innerHTML = `
                <select class="cds-input-d" aria-label="Dia da semana">
                    ${ISO_DAYS.map(([d, label]) => {
                        const dt = weekDates[d] ? ` (${weekDates[d].slice(0, 5)})` : '';
                        return `<option value="${d}" ${dayVal === d ? 'selected' : ''}>${label}${dt}</option>`;
                    }).join('')}
                </select>
                <select class="cds-input-type" aria-label="Tipo">
                    <option value="oficial" ${typeVal === 'oficial' ? 'selected' : ''}>Oficial</option>
                    <option value="extra" ${typeVal === 'extra' ? 'selected' : ''}>Extra</option>
                    <option value="off" ${typeVal === 'off' ? 'selected' : ''}>Off</option>
                </select>
                <input type="time" class="cds-input-time" value="${timeVal}" aria-label="Horário">
                <input type="text" class="cds-input-t" placeholder="Título da live" value="${escAdmin(item.t ?? '')}" aria-label="Título">
                <div class="cds-game-picker">
                    <span class="cds-game-thumb-wrap${imgVal ? ' has-img' : ''}" title="Capa oficial da Twitch">${imgVal ? `<img class="cds-game-thumb" src="${escAdmin(imgVal)}" alt="" loading="lazy">` : SVG_GAME}</span>
                    <input type="text" class="cds-input-g" placeholder="Buscar jogo/categoria na Twitch..." value="${escAdmin(item.g ?? '')}" autocomplete="off" aria-label="Jogo ou categoria">
                    <input type="hidden" class="cds-input-img" value="${escAdmin(imgVal)}">
                </div>
                <div class="cds-row-actions">
                    <button type="button" class="cds-btn-icon cds-dup-row" title="Duplicar linha" aria-label="Duplicar linha">${SVG_COPY}</button>
                    <button type="button" class="cds-btn-danger cds-btn-icon cds-remove-row" title="Excluir linha" aria-label="Excluir linha">${SVG_TRASH}</button>
                </div>
            `;

            const typeSel = row.querySelector('.cds-input-type');
            typeSel.addEventListener('change', () => {
                row.dataset.type = typeSel.value;
                serializeData();
            });

            const gameInput = row.querySelector('.cds-input-g');
            const imgInput = row.querySelector('.cds-input-img');
            gameInput.dataset.pickedName = item.g ?? '';

            gameInput.addEventListener('focus', () => openDropdownFor(row, gameInput));
            gameInput.addEventListener('input', () => {
                if (gameInput.value.trim() !== (gameInput.dataset.pickedName || '').trim()) {
                    imgInput.value = '';
                    updateRowThumb(row, '');
                }
                serializeData();
                openDropdownFor(row, gameInput);
            });
            gameInput.addEventListener('keydown', (e) => {
                if (dropdown.hidden) return;
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    highlightOption(activeIndex + 1);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    highlightOption(activeIndex <= 0 ? currentItems.length - 1 : activeIndex - 1);
                } else if (e.key === 'Enter' && activeIndex >= 0 && currentItems[activeIndex]) {
                    e.preventDefault();
                    selectGame(currentItems[activeIndex]);
                } else if (e.key === 'Escape') {
                    closeDropdown();
                }
            });

            row.querySelector('.cds-dup-row').addEventListener('click', () => {
                const tm = parseTime(row.querySelector('.cds-input-time').value);
                const nextDay = (parseInt(row.querySelector('.cds-input-d').value, 10) % 7) + 1;
                renderRow({
                    d: nextDay,
                    type: row.querySelector('.cds-input-type').value,
                    h: tm.h,
                    m: tm.m,
                    t: row.querySelector('.cds-input-t').value,
                    g: gameInput.value,
                    img: imgInput.value,
                });
                serializeData();
            });

            row.querySelector('.cds-remove-row').addEventListener('click', () => {
                if (activeRow === row) closeDropdown();
                row.remove();
                serializeData();
            });

            row.querySelectorAll('input:not(.cds-input-g):not(.cds-input-img), select:not(.cds-input-type)').forEach((input) => {
                input.addEventListener('input', () => serializeData());
            });
            rowsContainer.appendChild(row);
        };

        const readAgendaRows = () => Array.from(document.querySelectorAll('.cds-agenda-row')).map((row) => {
            const tm = parseTime(row.querySelector('.cds-input-time')?.value);
            return {
                d: parseInt(row.querySelector('.cds-input-d').value, 10) || 1,
                type: row.querySelector('.cds-input-type').value,
                h: tm.h,
                m: tm.m,
                t: row.querySelector('.cds-input-t').value,
                g: row.querySelector('.cds-input-g').value,
                img: row.querySelector('.cds-input-img')?.value || '',
            };
        });

        const serializeData = (dedup = false) => {
            const raw = readAgendaRows();
            const list = dedup ? normalizeAgendaList(raw) : raw;
            dataInput.value = JSON.stringify(list);
            updateSummary(list);

            const adRows = document.querySelectorAll('.cds-ad-row');
            const newAds = Array.from(adRows).map((row) => {
                const posCheckboxes = row.querySelectorAll('.cds-ad-pos:checked');
                return {
                    id: row.dataset.id || Math.random().toString(36).slice(2, 11),
                    name: row.querySelector('.cds-ad-name').value,
                    code: row.querySelector('.cds-ad-code').value,
                    device: row.querySelector('.cds-ad-device').value,
                    active: row.querySelector('.cds-ad-active').checked,
                    pos: Array.from(posCheckboxes).map((cb) => cb.value),
                };
            });
            const adsInputEl = document.getElementById('cds_ads_data');
            if (adsInputEl) adsInputEl.value = JSON.stringify(newAds);
            return list;
        };

        const rebuildAgendaRows = (list) => {
            closeDropdown();
            rowsContainer.innerHTML = '';
            list.forEach(renderRow);
            dataInput.value = JSON.stringify(list);
            updateSummary(list);
        };

        agendaData.forEach(renderRow);
        updateSummary(agendaData);

        if (vacCheck) {
            vacCheck.addEventListener('change', () => updateSummary(readAgendaRows()));
        }

        // Gerador ao vivo de Shortcode [cds_agenda ...] + preview da cor de destaque
        const readAgendaUi = () => ({
            layout: document.getElementById('cds_ag_layout')?.value || 'auto',
            surface: document.getElementById('cds_ag_surface')?.value || 'glass',
            density: document.getElementById('cds_ag_density')?.value || 'compact',
            radius: document.getElementById('cds_ag_radius')?.value || '16',
            limit: parseInt(document.getElementById('cds_ag_limit')?.value, 10) || 0,
            accent: document.getElementById('cds_ag_accent')?.value || '#9146FF',
            bg: (document.getElementById('cds_ag_bg')?.value || '').trim(),
            note: (document.getElementById('cds_ag_note')?.value || '').trim(),
            show_header: document.getElementById('cds_ag_show_header')?.checked ? 1 : 0,
            show_next: document.getElementById('cds_ag_show_next')?.checked ? 1 : 0,
            cta: document.getElementById('cds_ag_cta')?.checked ? 1 : 0,
            daystrip: document.getElementById('cds_ag_daystrip')?.checked ? 1 : 0,
            show_past: document.getElementById('cds_ag_show_past')?.checked ? 1 : 0,
            show_note: document.getElementById('cds_ag_show_note')?.checked ? 1 : 0,
            player: document.getElementById('cds_ag_player')?.checked ? 1 : 0,
            effects: document.getElementById('cds_ag_effects')?.checked ? 1 : 0,
            positions: Array.from(document.querySelectorAll('.cds-ag-pos:checked')).map((cb) => cb.value),
        });

        const scOutEl = document.getElementById('cds-ag-shortcode-out');
        const accentValEl = document.getElementById('cds_ag_accent_val');
        const updateShortcodePreview = () => {
            const ui = readAgendaUi();
            if (accentValEl) accentValEl.textContent = ui.accent.toUpperCase();
            if (!scOutEl) return;
            const parts = [];
            if (ui.layout !== 'auto') parts.push(`layout="${ui.layout}"`);
            if (ui.surface !== 'glass') parts.push(`surface="${ui.surface}"`);
            if (ui.density !== 'compact') parts.push(`density="${ui.density}"`);
            if (ui.radius !== '16') parts.push(`radius="${ui.radius}"`);
            if (ui.limit > 0) parts.push(`limit="${ui.limit}"`);
            if (ui.accent.toLowerCase() !== '#9146ff') parts.push(`accent="${ui.accent}"`);
            if (ui.bg) parts.push(`bg="${ui.bg}"`);
            if (!ui.show_header) parts.push('show_header="0"');
            if (!ui.show_next) parts.push('show_next="0"');
            if (!ui.cta) parts.push('cta="0"');
            if (!ui.daystrip) parts.push('daystrip="0"');
            if (!ui.show_past) parts.push('show_past="0"');
            if (ui.show_note) parts.push('show_note="1"');
            if (!ui.player) parts.push('player="0"');
            if (!ui.effects) parts.push('effects="0"');
            scOutEl.textContent = parts.length ? `[cds_agenda ${parts.join(' ')}]` : '[cds_agenda]';
        };

        document.querySelectorAll('#tab-agenda [id^="cds_ag_"], #tab-agenda .cds-ag-pos').forEach((el) => {
            el.addEventListener('input', updateShortcodePreview);
            el.addEventListener('change', updateShortcodePreview);
        });
        updateShortcodePreview();

        const copyScBtn = document.getElementById('cds-ag-copy-sc');
        if (copyScBtn && scOutEl) {
            copyScBtn.addEventListener('click', async () => {
                const txt = scOutEl.textContent || '[cds_agenda]';
                try {
                    await navigator.clipboard.writeText(txt);
                } catch (e) {
                    const ta = document.createElement('textarea');
                    ta.value = txt;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    ta.remove();
                }
                const sp = copyScBtn.querySelector('span');
                if (sp) {
                    sp.textContent = 'Copiado!';
                    setTimeout(() => { sp.textContent = 'Copiar'; }, 2000);
                }
                flashStatus('Shortcode copiado para a área de transferência.');
            });
        }

        if (addBtn) {
            addBtn.addEventListener('click', () => {
                renderRow();
                serializeData();
                rowsContainer.scrollTo({ top: rowsContainer.scrollHeight, behavior: 'smooth' });
            });
        }

        if (sortDedupBtn) {
            sortDedupBtn.addEventListener('click', () => {
                const before = readAgendaRows().length;
                const clean = serializeData(true);
                rebuildAgendaRows(clean);
                const removed = before - clean.length;
                flashStatus(removed > 0 ? `Ordenado e ${removed} duplicado(s) removido(s).` : 'Agenda ordenada por dia e horário.');
            });
        }

        if (loadDefaultBtn) {
            loadDefaultBtn.addEventListener('click', () => {
                const def = Array.isArray(cdsCoreData.defaultAgenda) ? cdsCoreData.defaultAgenda : [];
                if (!def.length) return;
                if (readAgendaRows().length > 0 && !window.confirm('Substituir a lista atual pela semana padrão?')) return;
                rebuildAgendaRows(normalizeAgendaList(def));
                flashStatus('Semana padrão carregada. Clique em Salvar opções para aplicar.');
            });
        }

        if (syncTwitchBtn && cdsCoreData && cdsCoreData.scheduleUrl) {
            syncTwitchBtn.addEventListener('click', async () => {
                const span = syncTwitchBtn.querySelector('span');
                const orig = span ? span.textContent : 'Sincronizar da Twitch';
                if (span) span.textContent = 'Sincronizando…';
                syncTwitchBtn.disabled = true;
                try {
                    const res = await fetch(cdsCoreData.scheduleUrl, {
                        credentials: 'same-origin',
                        headers: { 'X-WP-Nonce': cdsCoreData.nonce },
                    });
                    const json = await res.json();
                    if (json && json.ok && Array.isArray(json.items) && json.items.length) {
                        rebuildAgendaRows(normalizeAgendaList(json.items));
                        if (json.vacation && json.vacation.start && json.vacation.end) {
                            const vs = document.getElementById('cds_agenda_off_start');
                            const ve = document.getElementById('cds_agenda_off_end');
                            if (vs) vs.value = json.vacation.start;
                            if (ve) ve.value = json.vacation.end;
                        }
                        flashStatus(`${json.message} Clique em Salvar opções para publicar.`);
                    } else {
                        flashStatus((json && json.message) || 'Nenhuma live encontrada na Agenda da Twitch.', true);
                    }
                } catch (e) {
                    flashStatus('Não foi possível conectar na API de agenda da Twitch.', true);
                }
                if (span) span.textContent = orig;
                syncTwitchBtn.disabled = false;
            });
        }

        const adsContainer = document.getElementById('cds-ads-rows');
        const addAdBtn = document.getElementById('cds-add-ad');
        const adsDataInput = document.getElementById('cds_ads_data');

        let adsData = [];
        if (adsDataInput) {
            try { adsData = JSON.parse(adsDataInput.value || '[]'); } catch (e) { adsData = []; }
        }

        const renderAdRow = (item = {}) => {
            if (!adsContainer) return;
            const row = document.createElement('div');
            row.className = 'cds-ad-row';
            row.dataset.id = item.id || '';

            let posHtml = '';
            if (typeof cdsAdsPositions !== 'undefined') {
                for (const [key, label] of Object.entries(cdsAdsPositions)) {
                    const checked = (item.pos && item.pos.includes(key)) ? 'checked' : '';
                    posHtml += `<label><input type="checkbox" class="cds-ad-pos" value="${escAdmin(key)}" ${checked}> ${escAdmin(label)}</label>`;
                }
            }

            row.innerHTML = `
                <div class="cds-ad-row-header">
                    <input type="text" class="cds-ad-name" placeholder="Nome do bloco" value="${escAdmin(item.name || '')}">
                    <select class="cds-ad-device">
                        <option value="all" ${item.device === 'all' ? 'selected' : ''}>Todos os dispositivos</option>
                        <option value="desktop" ${item.device === 'desktop' ? 'selected' : ''}>Apenas desktop</option>
                        <option value="mobile" ${item.device === 'mobile' ? 'selected' : ''}>Apenas celular</option>
                    </select>
                    <label class="cds-check-label"><input type="checkbox" class="cds-ad-active" ${item.active !== false ? 'checked' : ''}> Ativo</label>
                    <button type="button" class="cds-btn-danger cds-btn-icon cds-remove-ad" title="Excluir bloco" aria-label="Excluir bloco">${SVG_TRASH}</button>
                </div>
                <textarea class="cds-ad-code" placeholder="Código AdSense (HTML/JS)" rows="3"></textarea>
                <div class="cds-ad-positions">${posHtml}</div>
            `;

            const codeArea = row.querySelector('.cds-ad-code');
            if (codeArea && item.code) codeArea.textContent = item.code;

            row.querySelector('.cds-remove-ad').addEventListener('click', () => {
                row.remove();
                serializeData();
            });

            row.querySelectorAll('input, select, textarea').forEach((input) => input.addEventListener('input', () => serializeData()));
            adsContainer.appendChild(row);
        };

        adsData.forEach(renderAdRow);

        if (addAdBtn) {
            addAdBtn.addEventListener('click', () => {
                renderAdRow();
                serializeData();
                adsContainer.scrollTo({ top: adsContainer.scrollHeight, behavior: 'smooth' });
            });
        }

        const saveBtn = document.getElementById('cds-save-btn');
        if (!saveBtn) return;

        saveBtn.addEventListener('click', async () => {
            const labelSpan = saveBtn.querySelector('span');
            if (labelSpan) labelSpan.textContent = 'Salvando...';
            saveBtn.disabled = true;

            const cleanAgenda = serializeData(true);
            rebuildAgendaRows(cleanAgenda);

            const payload = {
                agenda: dataInput.value,
                agenda_ui: readAgendaUi(),
                agenda_off: {
                    active: document.getElementById('cds_agenda_off_active')?.checked ? 1 : 0,
                    start: document.getElementById('cds_agenda_off_start')?.value || '',
                    end: document.getElementById('cds_agenda_off_end')?.value || '',
                    message: document.getElementById('cds_agenda_off_message')?.value || '',
                },
                social: {
                    twitch_user: document.getElementById('cds_twitch_user')?.value || '',
                    twitch_client_id: document.getElementById('cds_twitch_client_id')?.value || '',
                    twitch_client_secret: document.getElementById('cds_twitch_client_secret')?.value || '',
                    youtube_url: document.getElementById('cds_youtube_url')?.value || '',
                    discord_server_id: document.getElementById('cds_discord_server_id')?.value || '',
                    discord_invite_code: document.getElementById('cds_discord_invite_code')?.value || '',
                },
                seo: {
                    title_sep: document.getElementById('cds_seo_sep')?.value || '-',
                    twitter: document.getElementById('cds_seo_twitter')?.value || '',
                    ga_id: document.getElementById('cds_seo_ga')?.value || '',
                    google_verify: document.getElementById('cds_seo_google')?.value || '',
                    bing_verify: document.getElementById('cds_seo_bing')?.value || '',
                },
                ads: adsDataInput ? adsDataInput.value : '[]',
                ads_global: {
                    pub_id: document.getElementById('cds_ads_pub_id')?.value || '',
                    global_script: document.getElementById('cds_ads_global_script')?.checked ? 1 : 0,
                    lazy: document.getElementById('cds_ads_lazy')?.checked ? 1 : 0,
                    gdpr: document.getElementById('cds_ads_gdpr')?.checked ? 1 : 0,
                },
                ouvir: document.getElementById('cds_ov_provider') ? {
                    enabled: document.getElementById('cds_ov_enabled')?.checked ? 1 : 0,
                    provider: document.getElementById('cds_ov_provider')?.value || 'auto',
                    ignore_legacy: document.getElementById('cds_ov_ignore_legacy')?.value === '1' ? 1 : 0,
                    google_key: document.getElementById('cds_ov_gkey')?.value || '',
                    google_voice: document.getElementById('cds_ov_gvoice')?.value || 'pt-BR-Chirp3-HD-Aoede',
                    key: document.getElementById('cds_ov_key')?.value || '',
                    region: document.getElementById('cds_ov_region')?.value || 'brazilsouth',
                    voice: document.getElementById('cds_ov_voice')?.value || 'FranciscaNeural',
                    quality: document.getElementById('cds_ov_quality')?.value || '96k',
                    custom_url: document.getElementById('cds_ov_curl')?.value || '',
                    custom_key: document.getElementById('cds_ov_ckey')?.value || '',
                    custom_model: document.getElementById('cds_ov_cmodel')?.value || 'kokoro',
                    custom_voice: document.getElementById('cds_ov_cvoice')?.value || 'pf_dora',
                    label: document.getElementById('cds_ov_label')?.value || 'Ouvir notícia',
                    sub: document.getElementById('cds_ov_sub')?.value || 'Ouça esta notícia em voz alta',
                } : undefined,
            };

            try {
                const response = await fetch(cdsCoreData.restUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cdsCoreData.nonce },
                    body: JSON.stringify(payload),
                });

                if (response.ok) {
                    const resJson = await response.json().catch(() => null);
                    if (resJson && Array.isArray(resJson.agenda)) {
                        rebuildAgendaRows(normalizeAgendaList(resJson.agenda));
                    }
                    flashStatus('Salvo com sucesso.');
                } else {
                    flashStatus('Erro de permissão ao salvar.', true);
                }
            } catch (e) {
                flashStatus('Erro de conexão com o servidor.', true);
            }

            if (labelSpan) labelSpan.textContent = 'Salvar opções';
            saveBtn.disabled = false;
        });
    }

    /* ============================================================
       2. FRONT-END (AGENDA GLOBAL 2026 v2 — COMPACTA, 7 DIAS & TWITCH)
       ============================================================ */
    if (!isAdmin) {
        const roots = document.querySelectorAll('.cds-tw2[data-user]');
        if (!roots.length) return;

        const base = ((typeof cdsCoreData !== 'undefined' && cdsCoreData.restUrl) || '/wp-json/cds/v1/save-core').replace('/save-core', '');
        const esc = (s) => String(s ?? '').replace(/[&<>"']/g,
            (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const pad = (n) => String(n).padStart(2, '0');
        const dayKey = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

        const DIAS_FULL = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
        const DIAS_SHORT = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
        const DIAS_ISO_SHORT = ['', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
        const DIAS_ISO_FULL = ['', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'];
        const MESES_FULL = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
        const MESES_SHORT = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];

        const getWeekBounds = (ref) => {
            const adj = ref.getDay() === 0 ? 7 : ref.getDay();
            const mon = new Date(ref);
            mon.setDate(ref.getDate() - (adj - 1));
            mon.setHours(0, 0, 0, 0);
            const sun = new Date(mon);
            sun.setDate(mon.getDate() + 6);
            return { mon, sun, todayIso: adj };
        };

        const formatToday = (d) => `${DIAS_FULL[d.getDay()]}, ${d.getDate()} de ${MESES_FULL[d.getMonth()]} de ${d.getFullYear()}`;
        const formatWeek = (mon, sun) => {
            if (mon.getFullYear() !== sun.getFullYear()) {
                return `Semana de ${mon.getDate()} de ${MESES_SHORT[mon.getMonth()]} de ${mon.getFullYear()} a ${sun.getDate()} de ${MESES_SHORT[sun.getMonth()]} de ${sun.getFullYear()}`;
            }
            if (mon.getMonth() === sun.getMonth()) {
                return `Semana de ${mon.getDate()} a ${sun.getDate()} de ${MESES_FULL[sun.getMonth()]} de ${sun.getFullYear()}`;
            }
            return `Semana de ${mon.getDate()} de ${MESES_SHORT[mon.getMonth()]} a ${sun.getDate()} de ${MESES_SHORT[sun.getMonth()]} de ${sun.getFullYear()}`;
        };

        const agendaData = () => {
            const raw = (typeof cdsCoreData !== 'undefined' && Array.isArray(cdsCoreData.agenda)) ? cdsCoreData.agenda : [];
            return normalizeAgendaList(raw).filter((i) => i.type !== 'off');
        };

        const fetchJSON = async (url) => {
            const r = await fetch(url, { credentials: 'same-origin' });
            if (!r.ok) throw new Error(`HTTP ${r.status}`);
            return r.json();
        };

        const initWidget = (root) => {
            if (root.dataset.cdsTwInit === '1') return;
            root.dataset.cdsTwInit = '1';

            const statusEl = root.querySelector('[data-tw="status"]') || root.querySelector('.cds-twitch-status');
            const playerEl = root.querySelector('[data-tw="player"]') || root.querySelector('.cds-twitch-player');
            const listEl = root.querySelector('[data-tw="list"]') || root.querySelector('.cds-agenda-front-list');
            const daysEl = root.querySelector('[data-tw="days"]');
            const resetBtn = root.querySelector('[data-tw="reset"]');
            const weekEl = root.querySelector('[data-tw="week"]');
            const todayEl = root.querySelector('[data-tw="today"] span');
            const nextEl = root.querySelector('[data-tw="next"]');
            const BOX = root.dataset.boxart || 'https://static-cdn.jtvnw.net/ttv-boxart/The%20Sims%204-285x380.jpg';

            let selectedDay = 0; // 0 = semana inteira, 1..7 = dia ISO filtrado

            const updateDateLabels = () => {
                const now = new Date();
                const { mon, sun, todayIso } = getWeekBounds(now);
                if (todayEl) todayEl.textContent = `Hoje: ${formatToday(now)}`;
                if (weekEl) weekEl.textContent = formatWeek(mon, sun);
                return { now, mon, todayIso };
            };

            const applyDayFilter = (dayNum) => {
                selectedDay = dayNum === selectedDay ? 0 : dayNum;
                if (daysEl) {
                    daysEl.querySelectorAll('[data-tw-day]').forEach((btn) => {
                        const isSel = Number(btn.dataset.twDay) === selectedDay;
                        btn.classList.toggle('is-selected', isSel);
                        btn.setAttribute('aria-pressed', isSel ? 'true' : 'false');
                    });
                }
                if (resetBtn) resetBtn.hidden = selectedDay === 0;
                if (root._last) {
                    renderAgenda(root._last[0], root._last[1]);
                } else {
                    renderAgenda({ mode: 'normal', username: root.dataset.user || 'elvisplaylive', live: null }, null);
                }
            };

            const bindDayStrip = () => {
                if (!daysEl) return;
                daysEl.querySelectorAll('[data-tw-day]').forEach((btn) => {
                    btn.onclick = () => applyDayFilter(Number(btn.dataset.twDay));
                });
            };
            bindDayStrip();

            if (resetBtn) {
                resetBtn.addEventListener('click', () => {
                    selectedDay = 0;
                    applyDayFilter(0);
                });
            }

            const centerDayInStrip = () => {
                if (!daysEl || daysEl.scrollWidth <= daysEl.clientWidth + 4) return;
                const activeBtn = daysEl.querySelector('.cds-tw2-day.is-selected') || daysEl.querySelector('.cds-tw2-day.is-today');
                if (!activeBtn) return;
                const left = activeBtn.offsetLeft - (daysEl.clientWidth - activeBtn.offsetWidth) / 2;
                try { daysEl.scrollTo({ left: Math.max(0, left), behavior: 'smooth' }); }
                catch (e) { daysEl.scrollLeft = Math.max(0, left); }
            };

            const renderDaysStrip = (agenda, mon, todayIso, liveNow) => {
                if (!daysEl) return;
                const map = {};
                agenda.forEach((it) => {
                    const d = it.d;
                    const tStr = `${pad(it.h)}:${pad(it.m)}`;
                    if (!map[d]) map[d] = { count: 0, oficial: false, firstTime: tStr };
                    map[d].count++;
                    if (tStr < map[d].firstTime) map[d].firstTime = tStr;
                    if (it.type === 'oficial') map[d].oficial = true;
                });
                let html = '';
                for (let d = 1; d <= 7; d++) {
                    const dt = new Date(mon);
                    dt.setDate(mon.getDate() + (d - 1));
                    const isTod = d === todayIso;
                    const isPast = d < todayIso;
                    const info = map[d];
                    const isSel = selectedDay === d;
                    const cls = 'cds-tw2-day'
                        + (isTod ? ' is-today' : '')
                        + (isPast ? ' is-past' : '')
                        + (isTod && liveNow ? ' is-live' : '')
                        + (info ? (' has-live ' + (info.oficial ? 'has-oficial' : 'has-extra')) : ' is-empty')
                        + (isSel ? ' is-selected' : '');
                    const aria = `${DIAS_ISO_FULL[d]}, ${pad(dt.getDate())}/${pad(dt.getMonth() + 1)} (${info ? `${info.count} live às ${info.firstTime}` : 'sem live'})`;
                    const todayTag = isTod ? '<span class="cds-tw2-day-todaytag" aria-hidden="true">Hoje</span>' : '';
                    const metaHtml = info
                        ? `<span class="cds-tw2-day-meta"><span class="cds-tw2-day-dot" aria-hidden="true"></span><span class="cds-tw2-day-time">${esc(info.count > 1 ? `${info.count} lives` : info.firstTime)}</span></span>`
                        : '<span class="cds-tw2-day-meta is-none" aria-hidden="true">—</span>';
                    html += `<button type="button" class="${cls}" data-tw-day="${d}" aria-pressed="${isSel ? 'true' : 'false'}" aria-label="${esc(aria)}" title="${esc(aria)}">`
                        + todayTag
                        + `<span class="cds-tw2-day-wd">${DIAS_ISO_SHORT[d]}</span>`
                        + `<strong class="cds-tw2-day-num">${pad(dt.getDate())}</strong>`
                        + metaHtml
                        + `</button>`;
                }
                daysEl.innerHTML = html;
                bindDayStrip();
                requestAnimationFrame(centerDayInStrip);
            };

            const renderAgenda = (data, gql) => {
                if (!listEl) return;
                const { now, mon, todayIso } = updateDateLabels();

                if (data.mode === 'vacation' || data.mode === 'off') {
                    if (daysEl) daysEl.hidden = true;
                    listEl.innerHTML = `<div class="cds-agenda-off-badge"><h3>${data.mode === 'vacation' ? 'Modo Férias' : 'Pausa na Programação'}</h3><p>${esc(data.message)}</p></div>`;
                    return;
                }
                if (daysEl) daysEl.hidden = false;

                const user = data.username || root.dataset.user || 'elvisplaylive';
                const agenda = agendaData();
                const stream = (gql && gql.stream) || null;
                const liveNow = !!(data.live && data.live.is_live) || !!stream;

                renderDaysStrip(agenda, mon, todayIso, liveNow);

                if (!agenda.length) {
                    listEl.innerHTML = `<p class="cds-agenda-empty">Sem lives agendadas no momento. <a href="https://twitch.tv/${esc(user)}" target="_blank" rel="noopener">Siga o canal</a> para ser avisado.</p>`;
                    return;
                }

                const vMap = {};
                ((gql && gql.videos) || []).forEach((v) => {
                    if (!v || !v.publishedAt) return;
                    const k = dayKey(new Date(v.publishedAt));
                    if (!vMap[k]) vMap[k] = v;
                });

                const wasPastOpen = !!listEl.querySelector('details.cds-tw2-past[open]');
                const filtered = selectedDay ? agenda.filter((it) => it.d === selectedDay) : agenda;

                if (!filtered.length) {
                    listEl.innerHTML = `<div class="cds-tw2-empty-day"><span>Sem live programada para ${esc(DIAS_ISO_FULL[selectedDay])}.</span><button type="button" class="cds-tw2-empty-btn" data-tw="clear-day">Ver semana completa</button></div>`;
                    const clr = listEl.querySelector('[data-tw="clear-day"]');
                    if (clr) clr.addEventListener('click', () => applyDayFilter(0));
                    return;
                }

                const upcomingHtml = [];
                const pastHtml = [];

                filtered.forEach((item) => {
                    const ev = new Date(mon);
                    ev.setDate(mon.getDate() + (item.d - 1));
                    ev.setHours(item.h, item.m, 0, 0);
                    const end = new Date(ev);
                    end.setHours(end.getHours() + 4);
                    const today = now.toDateString() === ev.toDateString();
                    const isLive = liveNow && (today || (now >= ev && now <= end));
                    const isPast = !isLive && now > end;
                    const vod = vMap[dayKey(ev)];

                    let title = item.t;
                    let game = item.g || 'Twitch';
                    let link = `https://twitch.tv/${user}`;
                    let img = item.img || BOX;
                    let cls = '';
                    let pill = today ? '<span class="cds-tw2-pill is-today-pill">Hoje</span>' : '<span class="cds-tw2-pill">Agendada</span>';

                    if (isLive) {
                        title = (stream && stream.title) || (data.live && data.live.title) || title;
                        game = (stream && stream.game && stream.game.name) || (data.live && data.live.game) || game;
                        img = (data.live && data.live.game_img) || item.img || BOX;
                        pill = '<span class="cds-tw2-pill is-live">Ao vivo</span>';
                        cls = ' is-live';
                    } else if (isPast) {
                        cls = ' is-past';
                        if (vod) {
                            title = vod.title || title;
                            link = vod.url || link;
                            img = String(vod.previewThumbnailURL || img)
                                .replace('%{width}', '320').replace('%{height}', '180')
                                .replace('{width}', '320').replace('{height}', '180');
                            pill = '<span class="cds-tw2-pill is-replay">Replay</span>';
                        } else {
                            pill = '<span class="cds-tw2-pill is-done">Finalizada</span>';
                            link = `https://twitch.tv/${user}/videos`;
                        }
                    }

                    const type = item.type === 'oficial'
                        ? '<span class="cds-tw2-type is-oficial">Oficial</span>'
                        : (item.type === 'extra' ? '<span class="cds-tw2-type is-extra">Extra</span>' : '');
                    const time = `${pad(item.h)}:${pad(item.m)}`;
                    const dShort = DIAS_SHORT[ev.getDay()];
                    const dFull = DIAS_FULL[ev.getDay()];
                    const mShort = MESES_SHORT[ev.getMonth()];
                    const fullDate = `${dFull}, ${pad(ev.getDate())}/${pad(ev.getMonth() + 1)}/${ev.getFullYear()}`;
                    const clockSvg = '<svg class="cds-tw2-clock" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>';

                    const rowMarkup = `<a href="${esc(link)}" target="_blank" rel="noopener" class="cds-tw2-row${cls}${today ? ' is-today' : ''}" data-day="${item.d}" title="${esc(fullDate)}">
                        <span class="cds-tw2-datebadge" aria-hidden="true">
                            <span class="cds-tw2-db-wd">${esc(dShort)}</span>
                            <strong class="cds-tw2-db-num">${pad(ev.getDate())}</strong>
                            <span class="cds-tw2-db-mo">${esc(mShort)}</span>
                        </span>
                        <span class="cds-tw2-poster"><img src="${esc(img)}" alt="" loading="lazy" decoding="async" onerror="this.style.visibility='hidden'"></span>
                        <span class="cds-tw2-body">
                            <span class="cds-tw2-line1"><span class="cds-tw2-title" title="${esc(title)}">${esc(title)}</span><span class="cds-tw2-time">${clockSvg}<span>${time}</span></span></span>
                            <span class="cds-tw2-line2"><span class="cds-tw2-datechip">${esc(dFull)} · ${pad(ev.getDate())} ${esc(mShort)}</span><span class="cds-tw2-game">${esc(game)}</span>${type}${pill}</span>
                        </span>
                    </a>`;

                    if (isPast && !selectedDay) pastHtml.push(rowMarkup);
                    else upcomingHtml.push(rowMarkup);
                });

                const maxVisible = parseInt(root.dataset.limit, 10) || 0;
                const allowPast = root.dataset.showPast !== '0';
                const slicedUpcoming = (maxVisible > 0 && !selectedDay) ? upcomingHtml.slice(0, maxVisible) : upcomingHtml;
                let finalHtml = slicedUpcoming.join('');
                if (allowPast && pastHtml.length) {
                    const label = pastHtml.length === 1 ? 'Ver 1 live anterior' : `Ver ${pastHtml.length} lives anteriores`;
                    finalHtml += `<details class="cds-tw2-past"${wasPastOpen ? ' open' : ''}><summary class="cds-tw2-past-toggle">${SVG_CHEVRON}<span>${label}</span></summary><div class="cds-tw2-past-list">${pastHtml.join('')}</div></details>`;
                }
                listEl.innerHTML = finalHtml;
            };

            const renderStatus = (data, gql) => {
                if (!statusEl) return;
                const userLogin = data.username || root.dataset.user || 'elvisplaylive';
                const live = (data.live && data.live.is_live) || (gql && gql.stream);
                if (live) {
                    const v = data.live && data.live.viewers ? ` · ${Number(data.live.viewers).toLocaleString('pt-BR')}` : '';
                    statusEl.innerHTML = `<span class="cds-blink">AO VIVO${esc(v)}</span>`;
                    statusEl.classList.add('is-live');
                    if (playerEl && root.dataset.player !== '0' && !playerEl.querySelector('iframe')) {
                        playerEl.innerHTML = `<iframe src="https://player.twitch.tv/?channel=${encodeURIComponent(userLogin)}&parent=${window.location.hostname}" title="Live de ${esc(userLogin)} na Twitch" frameborder="0" allowfullscreen="true" scrolling="no"></iframe>`;
                    }
                } else {
                    statusEl.textContent = 'Offline';
                    statusEl.classList.remove('is-live');
                    if (playerEl) playerEl.innerHTML = '';
                }
            };

            const renderNext = (data, gql) => {
                if (!nextEl) return;
                const live = (data.live && data.live.is_live) || (gql && gql.stream);
                root.classList.toggle('is-onair', !!live);
                if (live || data.mode === 'vacation' || data.mode === 'off') {
                    nextEl.hidden = true;
                    root.classList.remove('is-soon');
                    return;
                }
                const list = agendaData();
                if (!list.length) {
                    nextEl.hidden = true;
                    return;
                }
                const t = new Date();
                const { mon } = getWeekBounds(t);
                let best = null;
                for (let w = 0; w < 2 && !best; w++) {
                    for (const it of list) {
                        const ev = new Date(mon);
                        ev.setDate(mon.getDate() + (it.d - 1) + w * 7);
                        ev.setHours(it.h, it.m, 0, 0);
                        const end = new Date(ev);
                        end.setHours(end.getHours() + 4);
                        if (end > t && (!best || ev < best.ev)) best = { ev, end, it };
                    }
                }
                if (!best) {
                    nextEl.hidden = true;
                    return;
                }
                const diff = best.ev - t;
                const inWindow = diff <= 0;
                const soon = !inWindow && diff <= 60 * 60 * 1000;
                root.classList.toggle('is-soon', soon || inWindow);
                const tomorrow = new Date(t);
                tomorrow.setDate(t.getDate() + 1);
                const when = best.ev.toDateString() === t.toDateString()
                    ? 'Hoje'
                    : (best.ev.toDateString() === tomorrow.toDateString()
                        ? 'Amanhã'
                        : `${DIAS_SHORT[best.ev.getDay()]} ${pad(best.ev.getDate())}/${pad(best.ev.getMonth() + 1)}`);
                const hh = `${pad(best.it.h)}:${pad(best.it.m)}`;
                let html;
                if (inWindow) {
                    html = `<span class="cds-tw2-next-dot is-live"></span><span class="cds-tw2-next-txt"><b>Começando agora:</b> ${esc(best.it.t)}</span>`;
                } else if (diff < 24 * 3600 * 1000) {
                    const h = Math.floor(diff / 3600000);
                    const m = Math.max(1, Math.round((diff % 3600000) / 60000));
                    html = `<span class="cds-tw2-next-dot"></span><span class="cds-tw2-next-txt"><b>${esc(when)}, ${hh}</b> &middot; ${esc(best.it.t)}</span><span class="cds-tw2-cd">em ${h ? h + 'h ' : ''}${m}min</span>`;
                } else {
                    html = `<span class="cds-tw2-next-dot"></span><span class="cds-tw2-next-txt"><b>Próxima:</b> ${esc(when)}, ${hh} &middot; ${esc(best.it.t)}</span>`;
                }
                nextEl.innerHTML = html;
                nextEl.hidden = false;
            };

            const load = async () => {
                const user = root.dataset.user || 'elvisplaylive';
                const [st, gq] = await Promise.allSettled([
                    fetchJSON(`${base}/twitch-status`),
                    fetchJSON(`${base}/twitch-gql?user=${encodeURIComponent(user)}`),
                ]);
                const gql = gq.status === 'fulfilled' ? gq.value : null;
                const data = st.status === 'fulfilled' ? st.value : { mode: 'normal', username: user, live: null };
                renderStatus(data, gql);
                renderAgenda(data, gql);
                renderNext(data, gql);
                root._last = [data, gql];
            };

            const notifyBtn = root.querySelector('[data-tw="notify"]');
            if (notifyBtn) {
                const label = notifyBtn.querySelector('span');
                const user = root.dataset.user || 'elvisplaylive';
                const granted = () => ('Notification' in window) && Notification.permission === 'granted';
                const supported = ('Notification' in window) || window.OneSignal || window.OneSignalDeferred;
                const paint = () => {
                    if (granted()) {
                        notifyBtn.classList.add('is-on');
                        label.textContent = 'Avisos ativos';
                    } else if (!supported) {
                        label.textContent = 'Seguir';
                    }
                };
                paint();
                notifyBtn.addEventListener('click', () => {
                    if (granted()) return;
                    if (!supported) {
                        window.open(`https://www.twitch.tv/${encodeURIComponent(user)}`, '_blank', 'noopener');
                        return;
                    }
                    label.textContent = 'Confirmando…';
                    const done = () => setTimeout(paint, 400);
                    try {
                        if (window.OneSignalDeferred || (window.OneSignal && !Array.isArray(window.OneSignal) && window.OneSignal.Notifications)) {
                            (window.OneSignalDeferred = window.OneSignalDeferred || []).push(async (OS) => {
                                try {
                                    if (OS.Notifications && OS.Notifications.requestPermission) await OS.Notifications.requestPermission();
                                    else if (OS.Slidedown) await OS.Slidedown.promptPush({ force: true });
                                } catch (e) {}
                                done();
                            });
                        } else if (window.OneSignal && typeof window.OneSignal.push === 'function') {
                            window.OneSignal.push(() => {
                                const p = window.OneSignal.showNativePrompt
                                    ? window.OneSignal.showNativePrompt()
                                    : (window.OneSignal.registerForPushNotifications && window.OneSignal.registerForPushNotifications());
                                Promise.resolve(p).finally(done);
                            });
                        } else {
                            Promise.resolve(Notification.requestPermission()).then(done, done);
                        }
                    } catch (e) { done(); }
                });
            }

            document.addEventListener('click', (e) => {
                root.querySelectorAll('details.cds-tw2-cal[open]').forEach((d) => {
                    if (!d.contains(e.target)) d.removeAttribute('open');
                });
            });

            // Arraste horizontal fluido no desktop para o modo Carrossel Streaming (is-layout-spotlight)
            if (listEl) {
                let spotDown = false, spotDrag = false, spotX = 0, spotLeft = 0, spotSuppress = false;
                listEl.addEventListener('mousedown', (e) => {
                    if (!root.classList.contains('is-layout-spotlight') || e.button !== 0 || listEl.scrollWidth <= listEl.clientWidth + 6) return;
                    spotDown = true; spotDrag = false; spotX = e.clientX; spotLeft = listEl.scrollLeft;
                });
                window.addEventListener('mousemove', (e) => {
                    if (!spotDown) return;
                    const dx = e.clientX - spotX;
                    if (!spotDrag && Math.abs(dx) > 6) {
                        spotDrag = true; spotSuppress = true; listEl.classList.add('is-dragging');
                    }
                    if (!spotDrag) return;
                    e.preventDefault();
                    listEl.scrollLeft = spotLeft - dx;
                });
                window.addEventListener('mouseup', () => {
                    if (!spotDown) return;
                    spotDown = false;
                    if (spotDrag) {
                        spotDrag = false; listEl.classList.remove('is-dragging');
                        setTimeout(() => { spotSuppress = false; }, 160);
                    }
                });
                listEl.addEventListener('click', (e) => {
                    if (spotSuppress) { e.preventDefault(); e.stopImmediatePropagation(); spotSuppress = false; }
                }, true);
                listEl.addEventListener('wheel', (e) => {
                    if (!root.classList.contains('is-layout-spotlight') || listEl.scrollWidth <= listEl.clientWidth + 6) return;
                    if (e.shiftKey && Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                        e.preventDefault();
                        listEl.scrollLeft += e.deltaY * 1.1;
                    }
                }, { passive: false });
            }

            load();
            setInterval(() => { if (!document.hidden) load(); }, 3 * 60 * 1000);
            setInterval(() => { if (!document.hidden && root._last) renderNext(root._last[0], root._last[1]); }, 60 * 1000);
        };

        roots.forEach(initWidget);
    }

});
