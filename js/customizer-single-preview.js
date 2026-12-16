/**
 * Single Post Customizer — Live Preview
 *
 * Atualiza visualmente o post único + ToC em tempo real, sem refresh.
 * Estratégia: escuta wp.customize() e grava CSS variables no <html>.
 * O CSS dos componentes já consome essas vars, então mudanças propagam
 * instantaneamente.
 *
 * ES6+ — sem dependência de jQuery.
 *
 * @package CidadeDosims
 * @since 4.7.4
 */
(() => {
    'use strict';

    if (typeof wp === 'undefined' || !wp.customize) return; // Guard: só executa dentro do Customizer

    // ────────────────────────────────────────────────────────────
    // Helpers
    // ────────────────────────────────────────────────────────────
    const root = document.documentElement;

    /** Grava/limpa uma CSS var no <html>. Valor vazio remove a var. */
    const setVar = (name, value) => {
        if (value === '' || value == null) {
            root.style.removeProperty(name);
        } else {
            root.style.setProperty(name, value);
        }
    };

    /** Valida dimensão CSS no client antes de aplicar (espelha o PHP). */
    const isValidDimension = (v) =>
        /^-?\d*\.?\d+(px|rem|em|vh|vw|%|ch)$/i.test(String(v).trim());

    /** Atualiza atributo no DOM (texto, classe). */
    const updateText = (selector, text) => {
        const el = document.querySelector(selector);
        if (el) el.textContent = text;
    };

    /** Liga/desliga uma classe em um seletor. */
    const toggleClass = (selector, cls, on) => {
        document.querySelectorAll(selector).forEach((el) =>
            el.classList.toggle(cls, !!on)
        );
    };

    /** Atalho para registrar um binding de live preview. */
    const bind = (id, cb) => wp.customize(id, (value) => value.bind(cb));

    // ════════════════════════════════════════════════════════════
    // 1 — LAYOUT DO POST
    // ════════════════════════════════════════════════════════════

    bind('cds_single_max_width', (to) => {
        if (isValidDimension(to)) setVar('--cds-single-max-width', to);
    });

    bind('cds_single_font_size', (to) => {
        if (isValidDimension(to)) setVar('--cds-single-font-size', to);
    });

    bind('cds_single_line_height', (to) => {
        const num = parseFloat(to);
        if (num >= 1.4 && num <= 2.0) setVar('--cds-single-line-height', num);
    });

    bind('cds_single_text_color', (to) => setVar('--cds-single-text', to || ''));

    // ════════════════════════════════════════════════════════════
    // 2 — TOC
    // ════════════════════════════════════════════════════════════

    bind('cds_toc_title', (to) => updateText('.cds-toc-title-label', to));

    bind('cds_toc_numbered', (to) => toggleClass('.cds-toc-wrap', 'cds-toc-numbered', to));

    bind('cds_toc_sticky_offset', (to) => {
        const n = parseInt(to, 10);
        if (!isNaN(n) && n >= 0 && n <= 240) setVar('--cds-toc-sticky-offset', n + 'px');
    });

    bind('cds_toc_max_height', (to) => {
        if (isValidDimension(to)) setVar('--cds-toc-max-height', to);
    });

    bind('cds_toc_accent', (to) => setVar('--cds-toc-accent', to || ''));

    bind('cds_toc_bg', (to) => setVar('--cds-toc-bg', to || ''));

})();
