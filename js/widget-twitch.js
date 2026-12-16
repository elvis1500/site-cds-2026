/**
 * CDS Twitch Widget — runtime
 *
 * - Fuso horário fixo: America/Sao_Paulo (GMT-3 com DST automático)
 * - Status ao vivo + último VOD via GQL público (browser-only, sem OAuth)
 * - Bell (Plumbob de Alerta) + localStorage + modal Sims-themed
 *
 * Enfileirado em footer; assíncrono — não bloqueia o carregamento.
 *
 * @package CidadeDosims
 * @since   4.7.5
 */
( function () {
    'use strict';

    const TZ        = 'America/Sao_Paulo';
    const POLL_MS   = 60_000;       // verifica início de live a cada 60s
    const LS_KEY    = 'cds_tw_bell';
    const TX_FETCH  = 9000;         // timeout das chamadas externas
    const POSTER    = 'https://static-cdn.jtvnw.net/ttv-boxart/The%20Sims%204-285x380.jpg';

    /* ─── helpers ────────────────────────────────────────────── */
    const $  = ( sel, ctx ) => ( ctx || document ).querySelector( sel );
    const $$ = ( sel, ctx ) => [ ...( ctx || document ).querySelectorAll( sel ) ];
    const esc = ( s ) =>
        String( s ?? '' ).replace( /[&<>"']/g, ( c ) => ( { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' } )[ c ] );

    const fetchTimeout = ( url, opts = {}, ms = TX_FETCH ) => {
        const ctrl = new AbortController();
        const t = setTimeout( () => ctrl.abort(), ms );
        return fetch( url, { ...opts, signal: ctrl.signal } ).finally( () => clearTimeout( t ) );
    };

    /** Retorna {year,month,day,hour,minute,weekday} no fuso TZ. */
    const nowInTZ = () => {
        const f = new Intl.DateTimeFormat( 'en-CA', {
            timeZone: TZ, year: 'numeric', month: '2-digit', day: '2-digit',
            hour: '2-digit', minute: '2-digit', weekday: 'short', hour12: false,
        } );
        const parts = Object.fromEntries( f.formatToParts( new Date() ).map( ( p ) => [ p.type, p.value ] ) );
        const wkMap = { Sun: 7, Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6 };
        return {
            y: +parts.year, mo: +parts.month, d: +parts.day,
            h: +parts.hour, mi: +parts.minute, wd: wkMap[ parts.weekday ],
        };
    };

    /** Formata Date no fuso de Brasília (padrão BR). */
    const fmtBR = ( date ) =>
        new Intl.DateTimeFormat( 'pt-BR', {
            timeZone: TZ, day: '2-digit', month: 'long', year: 'numeric',
        } ).format( date );

    /** Datas da semana (segunda → domingo) no fuso TZ. */
    const weekRange = () => {
        const n = nowInTZ();
        const today = new Date( Date.UTC( n.y, n.mo - 1, n.d ) );
        const monOffset = n.wd - 1;
        const mon = new Date( today );
        mon.setUTCDate( today.getUTCDate() - monOffset );
        const sun = new Date( mon );
        sun.setUTCDate( mon.getUTCDate() + 6 );
        const fmt = ( d ) => `${ String( d.getUTCDate() ).padStart( 2, '0' ) }/${ String( d.getUTCMonth() + 1 ).padStart( 2, '0' ) }`;
        return { mon, sun, label: `${ fmt( mon ) } – ${ fmt( sun ) }` };
    };

    /* ─── Twitch via proxy server-side (FIX JS-C02) ────────────
       Usa /wp-json/cds/v1/twitch-gql?user=X em vez de corsproxy.io.
       O PHP faz a chamada GQL com wp_remote_post e cacheia 60s.
       Fallback: se o endpoint local falhar, tenta GQL direto
       (funciona em browsers que não bloqueiam CORS). ──────────── */
    const twitchGQL = async ( user, cid ) => {
        // 1. Tenta proxy server-side (elimina dependência CORS externa)
        try {
            const restBase = ( typeof cdsTwitchWidget !== 'undefined' && cdsTwitchWidget.restUrl )
                ? cdsTwitchWidget.restUrl
                : '/wp-json/cds/v1/twitch-gql';
            const url = `${ restBase }?user=${ encodeURIComponent( user ) }`;
            const r = await fetchTimeout( url );
            if ( r.ok ) {
                const data = await r.json();
                return {
                    stream: data.stream || null,
                    videos: data.videos || [],
                };
            }
        } catch ( e ) {
            console.warn( 'CDS Twitch GQL proxy:', e );
        }

        // 2. Fallback: GQL direto (sem CORS proxy externo)
        try {
            const query = `query {
                user(login: "${ user }") {
                    stream { title game { name } }
                    videos(first: 5, type: ARCHIVE) {
                        edges { node { publishedAt title url previewThumbnailURL game { name } } }
                    }
                }
            }`;
            const r = await fetchTimeout(
                'https://gql.twitch.tv/gql',
                {
                    method: 'POST',
                    headers: { 'Client-Id': cid, 'Content-Type': 'application/json' },
                    body: JSON.stringify( { query } ),
                }
            );
            const j = await r.json();
            const u = j?.data?.user;
            if ( ! u ) return { stream: null, videos: [] };
            return {
                stream: u.stream || null,
                videos: ( u.videos?.edges || [] ).map( ( e ) => e.node ),
            };
        } catch ( e ) {
            console.warn( 'CDS Twitch GQL direct:', e );
            return { stream: null, videos: [] };
        }
    };

    /* ─── renderers ──────────────────────────────────────────── */
    const renderLiveBanner = ( root, stream, user ) => {
        const el = $( '[data-el="live-now"]', root );
        if ( ! el ) return;
        if ( stream ) {
            $( '[data-el="live-title"]', root ).textContent = stream.title || 'Transmissão ao vivo';
            $( '[data-el="live-game"]', root ).textContent  = stream.game?.name || '';
            el.href = `https://twitch.tv/${ user }`;
            el.hidden = false;
            root.classList.add( 'cds-tw-is-live' );
        } else {
            el.hidden = true;
            root.classList.remove( 'cds-tw-is-live' );
        }
    };

    const renderLastLive = ( root, videos ) => {
        const box = $( '[data-el="last-live"]', root );
        if ( ! box || ! videos.length ) return;
        const v = videos[ 0 ];
        const link  = $( '[data-el="last-live-link"]',  root );
        const thumb = $( '[data-el="last-live-thumb"]', root );
        const title = $( '[data-el="last-live-title"]', root );
        const game  = $( '[data-el="last-live-game"]',  root );
        const date  = $( '[data-el="last-live-date"]',  root );
        if ( link )  link.href  = v.url || '#';
        if ( thumb && v.previewThumbnailURL ) thumb.src = v.previewThumbnailURL;
        if ( title ) title.textContent = v.title || 'Última transmissão';
        if ( game )  game.textContent  = v.game?.name ? '🎮 ' + v.game.name : '';
        if ( date && v.publishedAt ) {
            const d = new Date( v.publishedAt );
            date.textContent = isNaN( d ) ? '' : fmtBR( d );
        }
        box.hidden = false;
    };

    const renderAgenda = ( root, schedule, stream ) => {
        const list = $( '[data-el="agenda-list"]', root );
        if ( ! list ) return;
        const active = ( schedule || [] ).filter( ( i ) => i.type !== 'off' );
        const wk = weekRange();
        const range = $( '[data-el="week-range"]', root );
        if ( range ) range.textContent = wk.label;

        if ( ! active.length ) {
            list.innerHTML = '<div class="cds-tw-empty">Nenhuma live agendada esta semana.</div>';
            return;
        }
        const n = nowInTZ();
        list.innerHTML = active.map( ( item ) => {
            // Dia da semana → data efetiva
            const ev = new Date( wk.mon );
            ev.setUTCDate( wk.mon.getUTCDate() + ( item.d - 1 ) );
            const evDay = ev.getUTCDate(), evMon = ev.getUTCMonth() + 1, evYear = ev.getUTCFullYear();

            // Status: live | próxima | passada
            const isToday = ( evDay === n.d && evMon === n.mo && evYear === n.y );
            const nowMin  = n.h * 60 + n.mi;
            const evMin   = item.h * 60 + ( item.m || 0 );
            const isLiveNow = !! stream && isToday && Math.abs( nowMin - evMin ) <= 240; // ±4h
            const isPast    = ! isToday && ( evYear < n.y || ( evYear === n.y && ( evMon < n.mo || ( evMon === n.mo && evDay < n.d ) ) ) );

            let pillCls = 'cds-tw-pill', pillTxt = 'Agendada';
            if ( isLiveNow )      { pillCls += ' cds-tw-st-live';   pillTxt = 'AO VIVO'; }
            else if ( isPast )    { pillCls += ' cds-tw-st-replay'; pillTxt = 'Finalizada'; }
            else if ( isToday )   { pillCls += ' cds-tw-st-today';  pillTxt = 'Hoje'; }

            const typeBadge = item.type === 'oficial'
                ? '<span class="cds-tw-day-type cds-tw-bg-oficial">Oficial</span>'
                : item.type === 'extra'
                    ? '<span class="cds-tw-day-type cds-tw-bg-extra">Extra</span>'
                    : '';

            const dStr  = ev.toLocaleDateString( 'pt-BR', { weekday: 'short', timeZone: 'UTC' } )
                .replace( '.', '' ).toUpperCase();
            const time  = `${ String( item.h ).padStart( 2, '0' ) }:${ String( item.m || 0 ).padStart( 2, '0' ) }`;
            const title = esc( item.t || 'Live' );
            const game  = esc( item.g || '' );

            return `
                <div class="cds-tw-row" role="listitem">
                    <div class="cds-tw-col-media">
                        <img src="${ POSTER }" class="cds-tw-poster" alt="" loading="lazy">
                        <div class="cds-tw-date-overlay">
                            <span class="cds-tw-day-big">${ evDay }</span>
                            <span class="cds-tw-day-w">${ esc( dStr ) }</span>
                        </div>
                    </div>
                    <div class="cds-tw-col-info">
                        <div class="cds-tw-row-title" title="${ title }">${ title }</div>
                        <div class="cds-tw-row-game"><span class="cds-tw-game-name">${ game }</span>${ typeBadge }</div>
                    </div>
                    <div class="cds-tw-col-status">
                        <div class="cds-tw-time">${ time }</div>
                        <span class="${ pillCls }">${ pillTxt }</span>
                    </div>
                </div>`;
        } ).join( '' );
    };

    /* ─── Sininho (Sims-themed) + modal ──────────────────────── */
    const readBell = () => {
        try { return JSON.parse( localStorage.getItem( LS_KEY ) || '{}' ); }
        catch ( e ) { return {}; }
    };
    const writeBell = ( o ) => {
        try { localStorage.setItem( LS_KEY, JSON.stringify( o ) ); } catch ( e ) {}
    };

    const setBellUI = ( root, on ) => {
        const btn   = $( '[data-el="bell"]', root );
        const label = $( '[data-el="bell-label"]', root );
        if ( ! btn ) return;
        btn.classList.toggle( 'is-on', on );
        btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
        if ( label ) label.textContent = on ? 'Plumbob Ativo' : 'Tornar-se Cidadão';
    };

    /** Beep curto via WebAudio (sem assets externos). */
    const beep = () => {
        try {
            const AC = window.AudioContext || window.webkitAudioContext;
            if ( ! AC ) return;
            const ctx = new AC();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = 880;
            gain.gain.setValueAtTime( 0.0001, ctx.currentTime );
            gain.gain.exponentialRampToValueAtTime( 0.35, ctx.currentTime + 0.04 );
            gain.gain.exponentialRampToValueAtTime( 0.0001, ctx.currentTime + 0.6 );
            osc.connect( gain ).connect( ctx.destination );
            osc.start();
            osc.stop( ctx.currentTime + 0.65 );
        } catch ( e ) {}
    };

    const openModal = ( root, stream, user ) => {
        const modal = $( '[data-el="modal"]', root );
        if ( ! modal ) return;
        const text = $( '[data-el="modal-text"]', root );
        const link = $( '[data-el="modal-link"]', root );
        if ( text && stream?.title ) text.textContent = `${ stream.title } — entre agora!`;
        if ( link ) link.href = `https://twitch.tv/${ user }`;
        modal.hidden = false;
        modal.classList.add( 'is-open' );
        beep();
    };
    const closeModal = ( root ) => {
        const modal = $( '[data-el="modal"]', root );
        if ( ! modal ) return;
        modal.classList.remove( 'is-open' );
        modal.hidden = true;
    };

    /* ─── boot por instância ─────────────────────────────────── */
    const initWidget = async ( root ) => {
        const user = root.dataset.user;
        const cid  = root.dataset.cid;
        let schedule = [];
        try { schedule = JSON.parse( root.dataset.schedule || '[]' ); } catch ( e ) {}
        if ( ! user ) return;

        // Bell — estado inicial + handler
        const channelKey = user.toLowerCase();
        const state = readBell();
        setBellUI( root, !! state[ channelKey ]?.on );

        const bell = $( '[data-el="bell"]', root );
        if ( bell ) {
            bell.addEventListener( 'click', () => {
                const s = readBell();
                const on = ! s[ channelKey ]?.on;
                s[ channelKey ] = { on, at: Date.now() };
                writeBell( s );
                setBellUI( root, on );
                if ( on ) beep();
            } );
        }

        // Modal close
        const closeBtn = $( '[data-el="modal-close"]', root );
        if ( closeBtn ) closeBtn.addEventListener( 'click', () => closeModal( root ) );
        const modal = $( '[data-el="modal"]', root );
        if ( modal ) modal.addEventListener( 'click', ( e ) => { if ( e.target === modal ) closeModal( root ); } );

        /* FIX JS-A05: Escape listener escopado à instância, não ao
           document global (evita N listeners em N widgets). */
        if ( modal ) {
            root.addEventListener( 'keydown', ( e ) => {
                if ( e.key === 'Escape' && ! modal.hidden ) closeModal( root );
            } );
            /* Garante que root capture teclas (acessibilidade). */
            if ( ! root.getAttribute( 'tabindex' ) ) root.setAttribute( 'tabindex', '-1' );
        }

        // Fetch inicial + render
        const { stream, videos } = await twitchGQL( user, cid );
        renderLiveBanner( root, stream, user );
        renderLastLive( root, videos );
        renderAgenda( root, schedule, stream );

        if ( stream && readBell()[ channelKey ]?.on ) {
            const last = readBell()[ channelKey ]?.lastNotified || 0;
            if ( Date.now() - last > 30 * 60 * 1000 ) {
                openModal( root, stream, user );
                const s = readBell();
                s[ channelKey ] = { ...s[ channelKey ], lastNotified: Date.now() };
                writeBell( s );
            }
        }

        /* FIX JS-A04: Poll periódico com cleanup via IntersectionObserver.
           Quando o widget sai da viewport (ex.: troca de página em SPA ou
           aba oculta), o interval é limpo para evitar memory leak e
           requests desnecessários. Volta ao ficar visível. */
        let pollId = null;
        const startPoll = () => {
            if ( pollId ) return;
            pollId = setInterval( async () => {
                const data = await twitchGQL( user, cid );
                renderLiveBanner( root, data.stream, user );
                renderAgenda( root, schedule, data.stream );
                if ( data.stream && readBell()[ channelKey ]?.on ) {
                    const last = readBell()[ channelKey ]?.lastNotified || 0;
                    if ( Date.now() - last > 30 * 60 * 1000 ) {
                        openModal( root, data.stream, user );
                        const s = readBell();
                        s[ channelKey ] = { ...s[ channelKey ], lastNotified: Date.now() };
                        writeBell( s );
                    }
                }
            }, POLL_MS );
        };
        const stopPoll = () => {
            if ( pollId ) { clearInterval( pollId ); pollId = null; }
        };

        if ( 'IntersectionObserver' in window ) {
            const obs = new IntersectionObserver( ( entries ) => {
                entries.forEach( ( en ) => en.isIntersecting ? startPoll() : stopPoll() );
            }, { threshold: 0 } );
            obs.observe( root );
        } else {
            startPoll(); // fallback: poll sempre (browsers antigos)
        }
    };

    /* ─── entrypoint ─────────────────────────────────────────── */
    const boot = () => $$( '.cds-tw-root.cds-tw-v2' ).forEach( initWidget );
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', boot );
    } else {
        boot();
    }
} )();
