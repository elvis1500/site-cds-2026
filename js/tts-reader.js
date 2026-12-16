/* CDS TTS Reader v3.0 — Text-to-Speech para notícias
   Engines: Web Speech API (browser) | Microsoft Azure Speech (grátis F0)
   Mobile-first: touch seek, volume, wake lock, autoplay fix
   global cdsTTS */

(function () {
  'use strict';

  if (typeof cdsTTS === 'undefined') return;

  const cfg = cdsTTS;
  const SELF_SRC = document.currentScript && document.currentScript.src;

  /* 5.1.15: plugin de TTS (AtlasVoice) ativo = tema em espera. Se em 2,5s o
     player do plugin não estiver VISÍVEL (comum no celular), o tema assume:
     a notícia nunca fica sem player. */
  if (cfg.standby && !window.__cdsTTSForce) {
    setTimeout(() => {
      const plugin = [...document.querySelectorAll('[class*="tta_"],[class*="tta-"],[id*="tta_"],[class*="atlasvoice"],[id*="atlasvoice"],[class*="text-to-audio"]')]
        .some((e) => { const r = e.getBoundingClientRect(), s = getComputedStyle(e); return r.width > 20 && r.height > 15 && s.display !== 'none' && s.visibility !== 'hidden' && +s.opacity > 0; });
      if (plugin || !SELF_SRC) return;
      window.__cdsTTSForce = true;
      const s = document.createElement('script');
      s.src = SELF_SRC;
      document.body.appendChild(s);
    }, 2500);
    return;
  }
  if (window.__cdsTTSBooted) return;   // nunca dois players
  window.__cdsTTSBooted = true;
  const qs = (s, c) => (c || document).querySelector(s);
  const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent) || window.innerWidth < 768;

  /* ═══════════════════════════════════════════
     SVG Icons
  ═══════════════════════════════════════════ */
  const svg = (d, vb) =>
    `<svg class="cds-tts-icon" width="1em" height="1em" viewBox="0 0 ${vb || '24 24'}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`;

  const ICONS = {
    headphones: svg('<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>'),
    play: svg('<polygon points="6 3 20 12 6 21 6 3" fill="currentColor" stroke="none"/>'),
    pause: svg('<rect x="6" y="4" width="4" height="16" fill="currentColor" stroke="none"/><rect x="14" y="4" width="4" height="16" fill="currentColor" stroke="none"/>'),
    stop: svg('<rect x="6" y="6" width="12" height="12" rx="1" fill="currentColor" stroke="none"/>'),
    close: svg('<path d="M18 6 6 18"/><path d="m6 6 12 12"/>'),
    volume: svg('<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5" fill="currentColor" stroke="none"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>'),
    volumeMute: svg('<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5" fill="currentColor" stroke="none"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/>'),
    backward: svg('<polygon points="11 19 2 12 11 5 11 19" fill="currentColor" stroke="none"/><polygon points="22 19 13 12 22 5 22 19" fill="currentColor" stroke="none"/>'),
    forward: svg('<polygon points="13 19 22 12 13 5 13 19" fill="currentColor" stroke="none"/><polygon points="2 19 11 12 2 5 2 19" fill="currentColor" stroke="none"/>'),
    waveform: svg('<line x1="4" y1="8" x2="4" y2="16" stroke="currentColor" stroke-width="2"/><line x1="8" y1="5" x2="8" y2="19" stroke="currentColor" stroke-width="2"/><line x1="12" y1="2" x2="12" y2="22" stroke="currentColor" stroke-width="2"/><line x1="16" y1="5" x2="16" y2="19" stroke="currentColor" stroke-width="2"/><line x1="20" y1="8" x2="20" y2="16" stroke="currentColor" stroke-width="2"/>'),
  };

  /* ═══════════════════════════════════════════
     Extrai texto limpo do artigo
  ═══════════════════════════════════════════ */
  function getArticleText() {
    const content = qs('.cds-single-content') || qs('.entry-content') || qs('main article') || qs('article');
    if (!content) return '';
    const clone = content.cloneNode(true);
    clone.querySelectorAll('script,style,iframe,figcaption,.wp-block-embed,pre,code,.cds-ad-slot,.cds-ink-shop,.cds-ouvir').forEach(el => el.remove());
    let text = clone.textContent || '';
    text = text.replace(/\s+/g, ' ').trim();
    // 5.1.21: a leitura começa no começo de verdade: título + linha fina, depois o texto
    const srvBtn = qs('.cds-ouvir-btn');
    const intro = ((srvBtn && srvBtn.getAttribute('data-intro')) || getArticleTitle()).replace(/\s+/g, ' ').trim();
    if (intro && text.indexOf(intro.slice(0, 60)) !== 0) {
      text = intro + (/[.!?…]$/.test(intro) ? ' ' : '. ') + text;
    }
    return text;
  }

  function getArticleTitle() {
    const h1 = qs('.cds-single-title');
    return h1 ? h1.textContent.trim() : '';
  }

  /* ═══════════════════════════════════════════
     Estado global do player
  ═══════════════════════════════════════════ */
  let state = {
    playing: false,
    paused: false,
    engine: cfg.engine || 'browser',
    speed: cfg.speed || 1,
    volume: 1,
    muted: false,
    utterance: null,
    audio: null,
    elapsed: 0,
    total: 0,
    progressInterval: null,
    wakeLock: null,
  };

  const SPEEDS = [0.75, 1, 1.25, 1.5, 2];

  /* ═══════════════════════════════════════════
     Cria o botão trigger (posição configurável)
     Mobile: posições 'meta' e 'below-title' ficam
     muito discretas no hero. Se mobile, cria DOIS
     botões — o original no hero (escondido via CSS)
     + um banner above-content bem visível.
  ═══════════════════════════════════════════ */
  const cfgPosition = cfg.btnPosition || 'meta';
  const btnPosition = cfgPosition;
  let triggerBtn;
  let triggerBtnMobile;

  function insertBanner(btn) {
    btn.innerHTML = `
      <span class="cds-tts-trigger-icon">${ICONS.waveform}</span>
      <span class="cds-tts-trigger-text">
        <strong>${cfg.label}</strong>
        <small>${cfg.btnSubtitle || 'Ouça esta notícia lida por inteligência artificial'}</small>
      </span>
    `;
    btn.classList.add('cds-tts-trigger--banner', 'cds-tts-trigger--above-content');
    const content = qs('.cds-single-content') || qs('.entry-content') || qs('article .cds-single-body') || qs('main article');
    if (content && content.parentNode) {
      content.parentNode.insertBefore(btn, content);
      return true;
    }
    return false;
  }

  /* Último recurso: botão flutuante. Nenhum layout fica sem player. */
  function floatIt(btn) {
    btn.className = 'cds-tts-trigger cds-tts-trigger--floating';
    btn.innerHTML = `${ICONS.headphones}`;
    btn.title = cfg.label;
    document.body.appendChild(btn);
    return true;
  }

  function createTriggerButton() {
    /* 5.1.17: botão do servidor existe → adota (um botão só, em qualquer tela). */
    const srv = qs('.cds-ouvir-btn');
    if (srv) {
      srv.removeAttribute('onclick');
      srv.onclick = null;
      if (srv.getAttribute('data-on') && window.speechSynthesis) { speechSynthesis.cancel(); srv.removeAttribute('data-on'); }
      const t = qs('.cds-ouvir-txt', srv);
      if (t) t.textContent = cfg.label;
      triggerBtn = srv;
      return true;
    }
    triggerBtn = document.createElement('button');
    triggerBtn.className = 'cds-tts-trigger cds-tts-trigger--' + btnPosition;
    triggerBtn.type = 'button';
    triggerBtn.setAttribute('aria-label', cfg.label);

    if (btnPosition === 'floating') {
      triggerBtn.innerHTML = `${ICONS.headphones}`;
      triggerBtn.title = cfg.label;
      document.body.appendChild(triggerBtn);
    } else if (btnPosition === 'below-title') {
      triggerBtn.innerHTML = `${ICONS.headphones} <span>${cfg.label}</span>`;
      const title = qs('.cds-single-title');
      if (title && title.parentNode) {
        title.parentNode.insertBefore(triggerBtn, title.nextSibling);
      } else if (!insertBanner(triggerBtn)) {
        floatIt(triggerBtn);
      }
    } else if (btnPosition === 'above-content') {
      if (!insertBanner(triggerBtn)) floatIt(triggerBtn);
    } else {
      /* meta (default) */
      triggerBtn.innerHTML = `${ICONS.headphones} <span>${cfg.label}</span>`;
      const meta = qs('.cds-single-meta') || qs('.cds-article-meta') || qs('.entry-meta');
      if (!meta) {
        // Sem linha de meta neste layout: banner acima do texto ou flutuante.
        if (!insertBanner(triggerBtn)) floatIt(triggerBtn);
        return true;
      }
      const sep = document.createElement('span');
      sep.className = 'cds-meta-sep';
      sep.textContent = '·';
      meta.appendChild(sep);
      meta.appendChild(triggerBtn);
    }

    /* Mobile: duplica como banner above-content quando a posição
       original fica dentro do hero (meta, below-title) */
    if (isMobile && (btnPosition === 'meta' || btnPosition === 'below-title')) {
      triggerBtnMobile = document.createElement('button');
      triggerBtnMobile.className = 'cds-tts-trigger cds-tts-mobile-banner';
      triggerBtnMobile.type = 'button';
      triggerBtnMobile.setAttribute('aria-label', cfg.label);
      if (insertBanner(triggerBtnMobile)) {
        /* Esconde o botão original no mobile */
        triggerBtn.classList.add('cds-tts-desktop-only');
        /* Mobile banner dispara o mesmo handler */
        triggerBtnMobile.addEventListener('click', () => triggerBtn.click());
      }
    }

    return true;
  }

  if (!createTriggerButton()) return;

  /* ═══════════════════════════════════════════
     Cria o player (redesenhado para mobile)
  ═══════════════════════════════════════════ */
  const player = document.createElement('div');
  player.className = 'cds-tts-player';
  player.setAttribute('role', 'region');
  player.setAttribute('aria-label', 'Player de leitura por IA');
  player.innerHTML = `
    <div class="cds-tts-player-inner">
      <div class="cds-tts-row-top">
        <div class="cds-tts-info">
          <span class="cds-tts-icon-wrap">${ICONS.volume}</span>
          <div class="cds-tts-meta">
            <span class="cds-tts-status">Leitura por IA</span>
            <span class="cds-tts-title"></span>
          </div>
        </div>
        <button type="button" class="cds-tts-btn cds-tts-close-btn" data-action="stop" aria-label="${cfg.stopLabel}">${ICONS.close}</button>
      </div>
      <div class="cds-tts-progress-wrap">
        <span class="cds-tts-time cds-tts-time-current">0:00</span>
        <div class="cds-tts-progress"><div class="cds-tts-progress-bar"></div><div class="cds-tts-progress-thumb"></div></div>
        <span class="cds-tts-time cds-tts-time-total">0:00</span>
      </div>
      <div class="cds-tts-row-controls">
        <button type="button" class="cds-tts-btn cds-tts-vol-btn" data-action="volume" aria-label="Mudo">${ICONS.volume}</button>
        <button type="button" class="cds-tts-btn" data-action="backward" aria-label="Voltar 10s">${ICONS.backward}</button>
        <button type="button" class="cds-tts-btn cds-tts-play-main" data-action="play" aria-label="Play/Pause">${ICONS.play}</button>
        <button type="button" class="cds-tts-btn" data-action="forward" aria-label="Avançar 10s">${ICONS.forward}</button>
        <button type="button" class="cds-tts-btn cds-tts-speed-btn" data-action="speed" aria-label="Velocidade">${state.speed}x</button>
      </div>
    </div>
  `;
  /* 5.1.18: player DENTRO da notícia, no lugar do botão Ouvir (logo após o
     título), em todas as telas. Sem o bloco do servidor: flutuante como antes. */
  const ouvirBox = qs('.cds-ouvir');
  if (ouvirBox) {
    player.classList.add('cds-tts-player--inline');
    ouvirBox.appendChild(player);
  } else {
    document.body.appendChild(player);
  }

  const playBtn = qs('[data-action="play"]', player);
  const speedBtn = qs('[data-action="speed"]', player);
  const stopBtn = qs('[data-action="stop"]', player);
  const volBtn = qs('[data-action="volume"]', player);
  const fwdBtn = qs('[data-action="forward"]', player);
  const bwdBtn = qs('[data-action="backward"]', player);
  const progressBar = qs('.cds-tts-progress-bar', player);
  const progressThumb = qs('.cds-tts-progress-thumb', player);
  const timeCurrent = qs('.cds-tts-time-current', player);
  const timeTotal = qs('.cds-tts-time-total', player);
  const statusEl = qs('.cds-tts-status', player);
  const titleEl = qs('.cds-tts-title', player);
  const iconWrap = qs('.cds-tts-icon-wrap', player);

  /* ═══════════════════════════════════════════
     Wake Lock (mantém tela ligada no mobile)
  ═══════════════════════════════════════════ */
  async function requestWakeLock() {
    if (!('wakeLock' in navigator)) return;
    try {
      state.wakeLock = await navigator.wakeLock.request('screen');
    } catch (_) { /* silencioso */ }
  }
  function releaseWakeLock() {
    if (state.wakeLock) {
      state.wakeLock.release().catch(() => {});
      state.wakeLock = null;
    }
  }

  /* ═══════════════════════════════════════════
     Helpers de UI
  ═══════════════════════════════════════════ */
  function showPlayer() {
    player.classList.add('active');
    if (ouvirBox) ouvirBox.classList.add('is-playing');
    triggerBtn.classList.add('active');
    if (triggerBtnMobile) triggerBtnMobile.classList.add('active');
    requestWakeLock();
  }

  function hidePlayer() {
    player.classList.remove('active');
    if (ouvirBox) ouvirBox.classList.remove('is-playing');
    triggerBtn.classList.remove('active');
    if (triggerBtnMobile) triggerBtnMobile.classList.remove('active');
    releaseWakeLock();
  }

  function setPlaying() {
    state.playing = true;
    state.paused = false;
    playBtn.innerHTML = ICONS.pause;
    playBtn.setAttribute('aria-label', cfg.pauseLabel);
    statusEl.textContent = 'Reproduzindo';
    iconWrap.classList.add('cds-tts-animating');
  }

  function setPaused() {
    state.paused = true;
    playBtn.innerHTML = ICONS.play;
    playBtn.setAttribute('aria-label', cfg.resumeLabel);
    statusEl.textContent = 'Pausado';
    iconWrap.classList.remove('cds-tts-animating');
  }

  function setStopped() {
    state.playing = false;
    state.paused = false;
    playBtn.innerHTML = ICONS.play;
    progressBar.style.width = '0%';
    progressThumb.style.left = '0%';
    timeCurrent.textContent = '0:00';
    timeTotal.textContent = '0:00';
    statusEl.textContent = 'Leitura por IA';
    iconWrap.classList.remove('cds-tts-animating');
    clearInterval(state.progressInterval);
  }

  function updateProgress(elapsed, total) {
    const pct = total > 0 ? Math.min(100, (elapsed / total) * 100) : 0;
    progressBar.style.width = pct + '%';
    progressThumb.style.left = pct + '%';
    timeCurrent.textContent = formatTime(elapsed);
    timeTotal.textContent = formatTime(total);
  }

  function formatTime(s) {
    if (!s || !isFinite(s)) return '0:00';
    const m = Math.floor(s / 60);
    const sec = Math.floor(s % 60);
    return `${m}:${sec.toString().padStart(2, '0')}`;
  }

  /* ═══════════════════════════════════════════
     ENGINE: voz do navegador (v5.1.12) — fila de frases.
     Uma fala gigante quebra: Chrome corta em ~15s, Android trata pause()
     como stop, iOS/Chrome falham em textos longos. Aqui cada frase (≤180
     caracteres) é uma fala; pausar = parar e lembrar a posição; retomar,
     velocidade, mudo e seek reiniciam a frase atual na hora.
  ═══════════════════════════════════════════ */
  function pickBestVoice() {
    /* Natural da Microsoft (Edge) > Google pt-BR > qualquer pt-BR > qualquer pt */
    const vs = speechSynthesis.getVoices().filter(v => /^pt/i.test(v.lang));
    const score = (v) => {
      let s = 0;
      if (/pt[-_]BR/i.test(v.lang)) s += 10;
      if (/Natural|Online|Neural/i.test(v.name)) s += 100;
      if (/Francisca/i.test(v.name)) s += 5;
      if (/Google/i.test(v.name)) s += 40;
      if (!v.localService) s += 2;
      return s;
    };
    return vs.sort((a, b) => score(b) - score(a))[0] || null;
  }

  function splitSpeech(text) {
    const MAX = 180, raw = [];
    (text.match(/[^.!?…;:]+[.!?…;:]*\s*/g) || [text]).forEach((s) => {
      s = s.trim();
      while (s.length > MAX) {
        let cut = s.lastIndexOf(',', MAX);
        if (cut < 60) cut = s.lastIndexOf(' ', MAX);
        if (cut < 1) cut = MAX;
        raw.push(s.slice(0, cut + 1).trim());
        s = s.slice(cut + 1).trim();
      }
      if (s) raw.push(s);
    });
    // junta frases curtinhas para a fala não ficar picotada
    return raw.reduce((acc, s) => {
      const last = acc.length - 1;
      if (last >= 0 && acc[last].length + s.length < 140) acc[last] += ' ' + s; else acc.push(s);
      return acc;
    }, []);
  }

  function browserSpeak(text) {
    if (!window.speechSynthesis) {
      statusEl.textContent = 'Este navegador não tem voz. Abra a notícia no Chrome ou Safari';
      return;
    }
    // 5.1.21: cancel() seguido de speak() faz o Chrome/Samsung descartar a 1ª frase
    // (o título): só cancela se havia algo falando, e aí começa com folga.
    const busy = speechSynthesis.speaking || speechSynthesis.pending;
    if (busy) speechSynthesis.cancel();
    clearInterval(state._chromeFix);
    clearInterval(state.progressInterval);

    const run = state.run = (state.run || 0) + 1;
    const alive = () => run === state.run;
    const chunks = splitSpeech(text);
    const lens = chunks.map(c => c.length);
    const before = (n) => lens.slice(0, n).reduce((a, b) => a + b, 0);
    const total = before(lens.length);
    const CPS = 14.5;                        // caracteres/segundo em pt-BR a 1x
    let idx = 0, seq = 0, voice = null, chunkStart = 0;
    const retries = {};

    const secs = (chars) => chars / CPS / state.speed;
    titleEl.textContent = getArticleTitle();
    state.total = secs(total);
    state.elapsed = 0;
    updateProgress(0, state.total);
    showPlayer();
    setPlaying();

    state.progressInterval = setInterval(() => {
      if (!alive() || !state.playing || state.paused) return;
      state.total = secs(total);
      const inChunk = Math.min((Date.now() - chunkStart) / 1000, secs(lens[idx] || 0));
      state.elapsed = secs(before(idx)) + (chunkStart ? inChunk : 0);
      updateProgress(state.elapsed, state.total);
    }, 400);

    const speakNext = () => {
      if (!alive() || state.paused) return;
      if (idx >= chunks.length) { setStopped(); hidePlayer(); return; }
      const tok = ++seq;
      const u = new SpeechSynthesisUtterance(chunks[idx]);
      u.lang = cfg.lang || 'pt-BR';
      u.rate = state.speed;
      u.volume = state.muted ? 0 : state.volume;
      if (voice) u.voice = voice;
      chunkStart = 0;
      const t0 = Date.now();
      u.onstart = () => { if (tok === seq) chunkStart = Date.now(); };
      u.onend = () => {
        if (tok !== seq || !alive() || state.paused) return;
        // Terminou rápido demais = o aparelho engoliu o trecho: fala de novo (até 2x)
        if (Date.now() - t0 < 250 && chunks[idx].length > 15 && (retries[idx] || 0) < 2) {
          retries[idx] = (retries[idx] || 0) + 1;
          setTimeout(() => { if (tok === seq && alive() && !state.paused) speakNext(); }, 150);
          return;
        }
        idx++;
        speakNext();
      };
      u.onerror = (e) => {
        if (tok !== seq || !alive() || e.error === 'canceled' || e.error === 'interrupted') return;
        idx++;                               // pula o trecho problemático em vez de travar
        speakNext();
      };
      state.utterance = u;
      speechSynthesis.speak(u);
    };

    // Chrome descarta speak() logo após cancel(): pequena folga.
    const restart = () => {
      seq++;
      speechSynthesis.cancel();
      setTimeout(() => { if (alive() && !state.paused) speakNext(); }, 80);
    };

    state.browser = {
      pause()   { seq++; setPaused(); speechSynthesis.cancel(); },
      resume()  { setPlaying(); restart(); },
      restart,                               // velocidade/mudo valem na hora
      current() { return secs(before(idx)); },
      seek(sec) {
        const target = Math.max(0, sec) * CPS * state.speed;
        let n = 0;
        while (n < chunks.length - 1 && before(n + 1) <= target) n++;
        idx = n;
        state.elapsed = secs(before(idx));
        updateProgress(state.elapsed, state.total);
        if (!state.paused) restart();
      },
    };

    // Vozes já carregadas: fala ainda dentro do clique (exigência do iOS).
    if (speechSynthesis.getVoices().length) {
      voice = pickBestVoice();
      if (busy) setTimeout(() => { if (alive() && !state.paused) speakNext(); }, 120);
      else speakNext();
    } else {
      let started = false;
      const go = () => { if (started || !alive()) return; started = true; voice = pickBestVoice(); speakNext(); };
      speechSynthesis.addEventListener('voiceschanged', go, { once: true });
      setTimeout(go, 1200);
    }
  }

  /* ═══════════════════════════════════════════
     ENGINE: Microsoft Azure Speech (via AJAX proxy)
  ═══════════════════════════════════════════ */
  /* ═══════════════════════════════════════════
     Engine Microsoft (v5.1.9) — vozes neurais oficiais do Azure em qualquer
     navegador. O servidor gera MP3 por partes (1ª curta) e guarda em cache;
     aqui tocamos em sequência num único <audio>, pré-carregando a próxima.
     Falhou (sem chave, cota, rede)? Cai na voz do navegador, nunca fica mudo.
  ═══════════════════════════════════════════ */
  // 0,1s de silêncio REAL (WAV vazio é recusado pelo Safari e não destrava o áudio)
  const SILENT = 'data:audio/wav;base64,UklGRkQDAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YSADAACAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgA==';

  function msSpeak(text) {
    const run = state.run = (state.run || 0) + 1;
    titleEl.textContent = getArticleTitle();
    statusEl.textContent = 'Preparando voz neural…';
    showPlayer();

    // Criado e "tocado" ainda dentro do clique: libera autoplay no Safari/iOS.
    const audio = new Audio();
    audio.src = SILENT;
    audio.play().catch(() => {});
    state.audio = audio;

    let meta = null, cur = 0, spc = 0, live = false, prefetch = null, pendingSeek = 0;
    const alive = () => run === state.run && state.audio === audio;
    const sum = (n) => meta.chars.slice(0, n).reduce((a, b) => a + b, 0);

    const fetchPart = async (n) => {
      const u = new URL(cfg.msUrl, location.href);
      u.searchParams.set('post', cfg.postId);
      u.searchParams.set('part', n);
      for (let i = 0; i < 40; i++) {
        const r = await fetch(u, { credentials: 'same-origin' });
        const d = await r.json();
        if (!r.ok) throw new Error(d.message || 'HTTP ' + r.status);
        if (!d.pending && d.url) return d;
        await new Promise((ok) => setTimeout(ok, 1500));
      }
      throw new Error('tempo esgotado');
    };

    const fail = (err) => {
      if (!alive()) return;
      console.warn('CDS TTS Microsoft, usando voz do navegador:', err);
      audio.pause();
      state.audio = null;
      state.msSeek = null;
      state.engine = 'browser';
      browserSpeak(text);
    };

    const play = async (d, at) => {
      cur = d.part;
      live = true;
      pendingSeek = at || 0;
      audio.src = d.url;
      audio.playbackRate = state.speed;
      audio.volume = state.muted ? 0 : state.volume;
      try { await audio.play(); } catch (e) {
        if (e && e.name === 'NotAllowedError' && alive()) {
          // Celular bloqueou o som fora do toque: deixa pronto, 1 toque no ▶ toca.
          setPlaying(); setPaused();
          statusEl.textContent = 'Toque ▶ para ouvir';
          return;
        }
        return fail(e);
      }
      if (!alive()) return;
      setPlaying();
      setupMediaSession();
      prefetch = cur + 1 < meta.total ? fetchPart(cur + 1).catch(() => null) : null;
    };

    audio.addEventListener('loadedmetadata', () => {
      if (!live || !meta || !isFinite(audio.duration)) return;
      spc = audio.duration / meta.chars[cur];
      state.total = sum(meta.chars.length) * spc;
      if (pendingSeek) { audio.currentTime = Math.min(pendingSeek, audio.duration - 0.2); pendingSeek = 0; }
    });
    audio.addEventListener('timeupdate', () => {
      if (!live || !spc) return;
      state.elapsed = sum(cur) * spc + audio.currentTime;
      updateProgress(state.elapsed, state.total);
    });
    audio.addEventListener('ended', async () => {
      if (!live || !alive()) return;
      if (cur + 1 >= meta.total) { setStopped(); hidePlayer(); return; }
      const nd = await (prefetch || fetchPart(cur + 1).catch(() => null));
      prefetch = null;
      if (!alive()) return;
      nd ? play(nd) : fail(new Error('parte ' + (cur + 1)));
    });
    audio.addEventListener('error', () => { if (live) fail(audio.error); });

    // Seek na barra: pula para a parte certa do artigo inteiro.
    state.msSeek = async (sec) => {
      if (!meta || !spc) return;
      let n = 0;
      while (n < meta.total - 1 && sum(n + 1) * spc <= sec) n++;
      const off = sec - sum(n) * spc;
      if (n === cur) { audio.currentTime = off; return; }
      try { const d = await fetchPart(n); if (alive()) play(d, off); } catch (e) { fail(e); }
    };

    fetchPart(0).then((d) => {
      if (!alive()) return;
      meta = d;
      play(d);
    }).catch(fail);
  }

  /* ═══════════════════════════════════════════
     Controles
  ═══════════════════════════════════════════ */
  /* Celular (iOS/Android) só libera som que começa DENTRO do toque. Esta fala
     vazia e muda destrava a voz do aparelho já no clique, para que a reserva
     (voz do navegador) funcione mesmo depois de uma espera de rede. */
  function unlockSpeech() {
    if (state._primed || !window.speechSynthesis) return;
    try {
      const u = new SpeechSynthesisUtterance(' ');
      u.volume = 0;
      speechSynthesis.speak(u);
      state._primed = true;
    } catch (e) {}
  }

  function startReading() {
    const text = getArticleText();
    if (!text) {
      statusEl.textContent = 'Sem conteúdo para ler';
      return;
    }
    // Sem chave do Azure: vai direto para a voz do aparelho, ainda dentro do toque.
    if (state.engine === 'gemini') state.engine = 'microsoft';   // Gemini aposentado (cortava a notícia)
    if (state.engine === 'microsoft' && !cfg.msReady) state.engine = 'browser';
    if (state.engine === 'microsoft' && cfg.msUrl && cfg.postId) {
      unlockSpeech();                        // reserva pronta caso a rede falhe
      msSpeak(text);
    } else {
      browserSpeak(text);
    }
  }

  function isAudioEngine() {
    return state.engine === 'microsoft';
  }

  function togglePlayPause() {
    if (!state.playing) {
      startReading();
      return;
    }
    if (state.engine === 'browser' && state.browser) {
      if (state.paused) {
        state.browser.resume();
      } else {
        state.browser.pause();
      }
    } else if (isAudioEngine() && state.audio) {
      if (state.paused) {
        state.audio.play();
        setPlaying();
      } else {
        state.audio.pause();
        setPaused();
      }
    }
  }

  function stopReading() {
    clearInterval(state._chromeFix);
    state.run = (state.run || 0) + 1;   // cancela partes Microsoft em andamento
    state.msSeek = null;
    state.browser = null;
    if (state.engine === 'browser') {
      speechSynthesis.cancel();
    } else if (isAudioEngine() && state.audio) {
      state.audio.pause();
      state.audio.currentTime = 0;
      state.audio = null;
    }
    setStopped();
    hidePlayer();
  }

  function cycleSpeed() {
    const idx = SPEEDS.indexOf(state.speed);
    state.speed = SPEEDS[(idx + 1) % SPEEDS.length];
    speedBtn.textContent = state.speed + 'x';

    if (state.audio) {
      state.audio.playbackRate = state.speed;
    }
    if (state.engine === 'browser' && state.browser && state.playing) state.browser.restart();
  }

  function toggleMute() {
    state.muted = !state.muted;
    volBtn.innerHTML = state.muted ? ICONS.volumeMute : ICONS.volume;
    if (state.audio) {
      state.audio.volume = state.muted ? 0 : state.volume;
    }
    if (state.engine === 'browser' && state.browser && state.playing) state.browser.restart();
  }

  function seekRelative(seconds) {
    if (isAudioEngine() && state.audio) {
      state.audio.currentTime = Math.max(0, Math.min(state.audio.duration, state.audio.currentTime + seconds));
    } else if (state.engine === 'browser' && state.browser) {
      state.browser.seek(Math.min(state.total, state.browser.current() + seconds));
    }
  }

  /* ═══════════════════════════════════════════
     Event listeners
  ═══════════════════════════════════════════ */
  triggerBtn.addEventListener('click', () => {
    if (state.playing) {
      player.classList.toggle('active');
      return;
    }
    startReading();
  });

  playBtn.addEventListener('click', togglePlayPause);
  stopBtn.addEventListener('click', stopReading);
  speedBtn.addEventListener('click', cycleSpeed);
  volBtn.addEventListener('click', toggleMute);
  fwdBtn.addEventListener('click', () => seekRelative(10));
  bwdBtn.addEventListener('click', () => seekRelative(-10));

  /* Seek na barra de progresso (click + touch drag) */
  const progressWrap = qs('.cds-tts-progress', player);

  function seekFromEvent(e) {
    const rect = progressWrap.getBoundingClientRect();
    const clientX = e.touches ? e.touches[0].clientX : e.clientX;
    const pct = Math.max(0, Math.min(1, (clientX - rect.left) / rect.width));

    if (state.msSeek) {
      state.msSeek(pct * state.total);
    } else if (isAudioEngine() && state.audio && state.total) {
      state.audio.currentTime = pct * state.total;
    } else if (state.engine === 'browser' && state.browser && state.total) {
      state.browser.seek(pct * state.total);
    }
    updateProgress(pct * state.total, state.total);
  }

  progressWrap.addEventListener('click', seekFromEvent);

  /* Touch drag para seek mobile */
  let dragging = false;
  progressWrap.addEventListener('touchstart', (e) => {
    dragging = true;
    seekFromEvent(e);
    e.preventDefault();
  }, { passive: false });
  document.addEventListener('touchmove', (e) => {
    if (dragging) seekFromEvent(e);
  }, { passive: true });
  document.addEventListener('touchend', () => { dragging = false; });

  /* Vozes assincronas (Chrome) */
  if (window.speechSynthesis) {
    speechSynthesis.getVoices();
    speechSynthesis.addEventListener('voiceschanged', () => {});
  }

  /* Limpa se sair da pagina */
  window.addEventListener('beforeunload', () => {
    releaseWakeLock();
    if (state.engine === 'browser') speechSynthesis.cancel();
    if (isAudioEngine() && state.audio) { state.audio.pause(); state.audio = null; }
  });

  /* Media Session API (controles na lockscreen / notification) */
  function setupMediaSession() {
    if (!('mediaSession' in navigator)) return;
    navigator.mediaSession.metadata = new MediaMetadata({
      title: getArticleTitle(),
      artist: 'Cidade dos Sims',
      album: 'Leitura por IA',
    });
    navigator.mediaSession.setActionHandler('play', togglePlayPause);
    navigator.mediaSession.setActionHandler('pause', togglePlayPause);
    navigator.mediaSession.setActionHandler('stop', stopReading);
    navigator.mediaSession.setActionHandler('seekbackward', () => seekRelative(-10));
    navigator.mediaSession.setActionHandler('seekforward', () => seekRelative(10));
  }

})();
