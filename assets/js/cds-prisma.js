/*!
 * Cidade dos Sims — Prisma 3D Apple-Style Frosted Glass (v5.5.1)
 * Bipirâmide hexagonal alongada (6 lados) em vidro fosco translúcido,
 * brilho interno verde neon suave e gradientes lisos estilo ilustração 3D Apple.
 * 100% código nativo em <canvas> HiDPI, zero dependências externas.
 *
 * Uso: <div class="cds-prisma" data-size="232" data-color="#22d47a"></div>
 *      ou shortcode [cds_prisma size="232" cor="#22d47a" velocidade="1"]
 */
(function () {
  'use strict';

  var TAU = Math.PI * 2;
  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var frostPatternCache = null;

  /* ── Malha: bipirâmide hexagonal alongada (6 lados simétricos, 12 facetas) ── */
  function buildHexBipyramid(radius, height) {
    var v = [], f = [], n = 6, E = [];
    for (var k = 0; k < n; k++) {
      var a = (k / n) * TAU;
      E.push(v.push([Math.cos(a) * radius, 0, Math.sin(a) * radius]) - 1);
    }
    var top = v.push([0, height, 0]) - 1;
    var bot = v.push([0, -height, 0]) - 1;
    for (k = 0; k < n; k++) {
      var k1 = (k + 1) % n;
      // Normais estritamente para fora em sistema destro (+x dir, +y cima, +z observador)
      f.push({ i: [E[k], top, E[k1]], half: 'upper', idx: k });
      f.push({ i: [E[k1], bot, E[k]], half: 'lower', idx: k });
    }
    return { v: v, f: f, E: E, top: top, bot: bot };
  }

  function hexToRgb(h) {
    h = (h || '').replace('#', '');
    if (h.length === 3) h = h.replace(/(.)/g, '$1$1');
    var n = parseInt(h, 16);
    if (isNaN(n) || h.length !== 6) return [34, 212, 122];
    return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
  }

  function clamp(v, lo, hi) { return v < lo ? lo : (v > hi ? hi : v); }
  function mix(a, b, t) { return a + (b - a) * t; }
  function mixRgb(c1, c2, t) {
    return [
      Math.round(clamp(mix(c1[0], c2[0], t), 0, 255)),
      Math.round(clamp(mix(c1[1], c2[1], t), 0, 255)),
      Math.round(clamp(mix(c1[2], c2[2], t), 0, 255))
    ];
  }
  function rgba(c, a) {
    return 'rgba(' + (c[0] | 0) + ',' + (c[1] | 0) + ',' + (c[2] | 0) + ',' + clamp(a, 0, 1).toFixed(3) + ')';
  }
  function norm3(v) {
    var l = Math.sqrt(v[0] * v[0] + v[1] * v[1] + v[2] * v[2]) || 1;
    return [v[0] / l, v[1] / l, v[2] / l];
  }

  function isLightTheme() {
    var de = document.documentElement;
    var bd = document.body;
    return (de && de.getAttribute('data-theme') === 'light') || (bd && bd.classList.contains('cds-skin-light'));
  }

  /* Micro-textura sutil de vidro fosco (gerada uma vez em memória) */
  function getFrostPattern(ctx) {
    if (frostPatternCache) return frostPatternCache;
    var tile = document.createElement('canvas');
    tile.width = 96;
    tile.height = 96;
    var g = tile.getContext('2d');
    var seed = 4219;
    var rand = function () {
      seed = (seed * 16807) % 2147483647;
      return (seed - 1) / 2147483646;
    };
    for (var i = 0; i < 620; i++) {
      var x = rand() * 96;
      var y = rand() * 96;
      var r = 0.45 + rand() * 0.9;
      var a = 0.025 + rand() * 0.055;
      g.fillStyle = rand() > 0.35
        ? 'rgba(255,255,255,' + a.toFixed(3) + ')'
        : 'rgba(180,255,220,' + (a * 0.85).toFixed(3) + ')';
      g.beginPath();
      g.arc(x, y, r, 0, TAU);
      g.fill();
    }
    frostPatternCache = ctx.createPattern(tile, 'repeat');
    return frostPatternCache;
  }

  function projectVerts(verts, cx, cy, scale, ay, ax, az) {
    var sz = Math.sin(az), cz = Math.cos(az);
    var sy = Math.sin(ay), cyA = Math.cos(ay);
    var sx = Math.sin(ax), cxA = Math.cos(ax);
    var out = [];
    for (var i = 0; i < verts.length; i++) {
      var p0 = verts[i];
      var x0 = p0[0] * cz - p0[1] * sz;
      var y0 = p0[0] * sz + p0[1] * cz;
      var z0 = p0[2];
      var x1 = x0 * cyA + z0 * sy;
      var z1 = -x0 * sy + z0 * cyA;
      var y2 = y0 * cxA - z1 * sx;
      var z2 = y0 * sx + z1 * cxA;
      var persp = 4.2 / (4.2 - z2);
      out.push([x1, y2, z2, cx + x1 * scale * persp, cy - y2 * scale * persp]);
    }
    return out;
  }

  function convexHull2D(pts) {
    var list = [];
    for (var i = 0; i < pts.length; i++) list.push([pts[i][3], pts[i][4]]);
    list.sort(function (a, b) { return a[0] === b[0] ? a[1] - b[1] : a[0] - b[0]; });
    var cross = function (o, a, b) {
      return (a[0] - o[0]) * (b[1] - o[1]) - (a[1] - o[1]) * (b[0] - o[0]);
    };
    var lower = [], upper = [];
    for (i = 0; i < list.length; i++) {
      while (lower.length >= 2 && cross(lower[lower.length - 2], lower[lower.length - 1], list[i]) <= 0) lower.pop();
      lower.push(list[i]);
    }
    for (i = list.length - 1; i >= 0; i--) {
      while (upper.length >= 2 && cross(upper[upper.length - 2], upper[upper.length - 1], list[i]) <= 0) upper.pop();
      upper.push(list[i]);
    }
    lower.pop();
    upper.pop();
    return lower.concat(upper);
  }

  function Prisma(el) {
    this.el = el;
    this.size = Math.max(64, parseInt(el.getAttribute('data-size'), 10) || 232);
    this.speed = parseFloat(el.getAttribute('data-speed') || '1') || 1;
    this.rgb = hexToRgb(el.getAttribute('data-color') || '#22d47a');
    this.outerMesh = buildHexBipyramid(0.56, 1.48);
    this.coreMesh = buildHexBipyramid(0.32, 0.96);
    // Ângulo herói estilo Apple 3D (3/4 limpo mostrando 3 facetas frontais)
    this.t = reduced ? 0.52 : 0.48;
    this.tiltX = 0; this.tiltY = 0; this.tx = 0; this.ty = 0;
    this.running = false; this.visible = true;

    var c = document.createElement('canvas');
    c.setAttribute('aria-hidden', 'true');
    c.style.width = this.size + 'px';
    c.style.height = this.size + 'px';
    c.style.display = 'block';
    el.appendChild(c);
    this.canvas = c;
    this.ctx = c.getContext('2d');
    this.resize();

    var self = this;
    window.addEventListener('resize', function () { self.resize(); self.draw(); }, { passive: true });
    if ('MutationObserver' in window && document.documentElement) {
      new MutationObserver(function () { self.draw(); }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    }
    if (!reduced) {
      var onMove = function (e) {
        var p = e.touches ? e.touches[0] : e;
        var r = c.getBoundingClientRect();
        self.ty = clamp(((p.clientX - (r.left + r.width / 2)) / window.innerWidth) * 0.75, -0.45, 0.45);
        self.tx = clamp(((p.clientY - (r.top + r.height / 2)) / window.innerHeight) * 0.42, -0.25, 0.25);
      };
      window.addEventListener('mousemove', onMove, { passive: true });
      window.addEventListener('touchmove', onMove, { passive: true });
      if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (en) {
          self.visible = en[0].isIntersecting;
          self.visible ? self.start() : self.stop();
        }).observe(el);
      }
      document.addEventListener('visibilitychange', function () {
        document.hidden ? self.stop() : (self.visible && self.start());
      });
      this.start();
    }
    this.draw();
  }

  Prisma.prototype.resize = function () {
    var dpr = Math.min(window.devicePixelRatio || 1, 2.5);
    this.canvas.width = Math.round(this.size * dpr);
    this.canvas.height = Math.round(this.size * dpr);
    this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  };

  Prisma.prototype.start = function () {
    if (this.running) return;
    this.running = true;
    var self = this, last = performance.now();
    var loop = function (now) {
      if (!self.running) return;
      var dt = Math.min(0.05, (now - last) / 1000);
      last = now;
      self.t += dt * 0.46 * self.speed;
      self.tiltX += (self.tx - self.tiltX) * 0.065;
      self.tiltY += (self.ty - self.tiltY) * 0.065;
      self.draw();
      requestAnimationFrame(loop);
    };
    requestAnimationFrame(loop);
  };

  Prisma.prototype.stop = function () { this.running = false; };

  Prisma.prototype.draw = function () {
    var ctx = this.ctx, S = this.size;
    var lightMode = isLightTheme();
    var baseRgb = this.rgb;

    // Paleta derivada da cor base: núcleo neon suave + vidro fosco translúcido + profundidade esmeralda
    var neonCore = mixRgb(baseRgb, [115, 255, 165], 0.42);
    var neonHot  = mixRgb(baseRgb, [225, 255, 236], 0.72);
    var frostWhite = [242, 255, 248];
    var frostMint  = mixRgb(baseRgb, [214, 255, 232], 0.64);
    var jadeDeep   = mixRgb(baseRgb, lightMode ? [10, 92, 54] : [8, 66, 48], 0.62);
    var aquaRim    = [150, 255, 230];

    ctx.clearRect(0, 0, S, S);

    // Levitação suave + inclinação Apple-style limpa
    var floatPhase = Math.sin(this.t * 1.35);
    var cx = S * 0.5;
    var cy = S * 0.475 + floatPhase * S * 0.022;
    var scale = S * 0.272;
    var ay = this.t + this.tiltY;
    var ax = 0.145 + Math.sin(this.t * 0.75) * 0.055 + this.tiltX;
    var az = 0.06 + Math.cos(this.t * 0.6) * 0.018;

    var P = projectVerts(this.outerMesh.v, cx, cy, scale, ay, ax, az);
    var C = projectVerts(this.coreMesh.v, cx, cy, scale, ay, ax, az);

    // Iluminação de estúdio 3 pontos (softbox superior-esquerdo, recorte direito e rebatedor inferior)
    var Lkey = norm3([-0.52, 0.74, 0.44]);
    var Lrim = norm3([0.78, 0.20, -0.32]);
    var Lbot = norm3([0.12, -0.82, 0.36]);

    var backFaces = [];
    var frontFaces = [];
    var allFaces = this.outerMesh.f;
    for (var fi = 0; fi < allFaces.length; fi++) {
      var face = allFaces[fi];
      var a = P[face.i[0]], b = P[face.i[1]], c = P[face.i[2]];
      var ux = b[0] - a[0], uy = b[1] - a[1], uz = b[2] - a[2];
      var vx = c[0] - a[0], vy = c[1] - a[1], vz = c[2] - a[2];
      var nx = uy * vz - uz * vy;
      var ny = uz * vx - ux * vz;
      var nz = ux * vy - uy * vx;
      var nl = Math.sqrt(nx * nx + ny * ny + nz * nz) || 1;
      nx /= nl; ny /= nl; nz /= nl;
      var depth = (a[2] + b[2] + c[2]) / 3;
      var entry = { face: face, n: [nx, ny, nz], d: depth, pts: [a, b, c] };
      if (nz > 0) frontFaces.push(entry);
      else backFaces.push(entry);
    }
    backFaces.sort(function (p, q) { return p.d - q.d; });
    frontFaces.sort(function (p, q) { return p.d - q.d; });

    var pulse = 0.5 + 0.5 * Math.sin(this.t * 1.9);

    /* ── PASSO 1: Halo neon ambiental suave + sombra flutuante de estúdio ── */
    var aura = ctx.createRadialGradient(cx, cy, S * 0.04, cx, cy, S * 0.48);
    aura.addColorStop(0, rgba(neonCore, (lightMode ? 0.20 : 0.28) + pulse * 0.06));
    aura.addColorStop(0.45, rgba(baseRgb, (lightMode ? 0.09 : 0.13) + pulse * 0.03));
    aura.addColorStop(1, rgba(baseRgb, 0));
    ctx.fillStyle = aura;
    ctx.fillRect(0, 0, S, S);

    // Sombra/cáustica suave no chão (respira com a flutuação)
    var shadowScale = 1 - floatPhase * 0.09;
    var syPos = S * 0.915;
    ctx.save();
    ctx.translate(cx, syPos);
    ctx.scale(1, 0.26);
    var shR = S * 0.24 * shadowScale;
    var sh = ctx.createRadialGradient(0, 0, shR * 0.06, 0, 0, shR);
    if (lightMode) {
      sh.addColorStop(0, rgba(baseRgb, 0.24));
      sh.addColorStop(0.55, 'rgba(15, 23, 42, 0.12)');
      sh.addColorStop(1, 'rgba(15, 23, 42, 0)');
    } else {
      sh.addColorStop(0, rgba(neonCore, 0.30));
      sh.addColorStop(0.55, rgba(baseRgb, 0.10));
      sh.addColorStop(1, rgba(baseRgb, 0));
    }
    ctx.fillStyle = sh;
    ctx.beginPath();
    ctx.arc(0, 0, shR, 0, TAU);
    ctx.fill();
    ctx.restore();

    /* ── PASSO 2: Faces traseiras translúcidas (profundidade real do vidro) ── */
    for (var bi = 0; bi < backFaces.length; bi++) {
      var bf = backFaces[bi];
      var bp = bf.pts;
      var bMinY = Math.min(bp[0][4], bp[1][4], bp[2][4]);
      var bMaxY = Math.max(bp[0][4], bp[1][4], bp[2][4]);
      var bGrad = ctx.createLinearGradient(bp[0][3], bMinY, bp[2][3], bMaxY);
      var bAlpha = lightMode ? 0.34 : 0.26;
      if (bf.face.half === 'upper') {
        bGrad.addColorStop(0, rgba(frostMint, bAlpha * 0.85));
        bGrad.addColorStop(0.6, rgba(baseRgb, bAlpha));
        bGrad.addColorStop(1, rgba(jadeDeep, bAlpha * 1.15));
      } else {
        bGrad.addColorStop(0, rgba(baseRgb, bAlpha));
        bGrad.addColorStop(1, rgba(jadeDeep, bAlpha * 1.25));
      }
      ctx.beginPath();
      ctx.moveTo(bp[0][3], bp[0][4]);
      ctx.lineTo(bp[1][3], bp[1][4]);
      ctx.lineTo(bp[2][3], bp[2][4]);
      ctx.closePath();
      ctx.fillStyle = bGrad;
      ctx.fill();

      // Aresta interna sutil visível através do vidro fosco
      ctx.lineWidth = Math.max(0.55, S / 380);
      ctx.strokeStyle = rgba(frostMint, lightMode ? 0.24 : 0.14);
      ctx.lineJoin = 'round';
      ctx.stroke();
    }

    /* ── PASSO 3: Brilho interno verde neon suave (núcleo volumétrico 3D) ── */
    ctx.save();
    var hull = convexHull2D(P);
    ctx.beginPath();
    for (var hi = 0; hi < hull.length; hi++) {
      if (hi === 0) ctx.moveTo(hull[hi][0], hull[hi][1]);
      else ctx.lineTo(hull[hi][0], hull[hi][1]);
    }
    ctx.closePath();
    ctx.clip();

    // 3a) Núcleo interno geométrico (bipirâmide concêntrica luminosa)
    var coreFaces = this.coreMesh.f;
    for (var ci = 0; ci < coreFaces.length; ci++) {
      var cf = coreFaces[ci];
      var ca = C[cf.i[0]], cb = C[cf.i[1]], cc = C[cf.i[2]];
      var cMinY = Math.min(ca[4], cb[4], cc[4]);
      var cMaxY = Math.max(ca[4], cb[4], cc[4]);
      var cg = ctx.createLinearGradient(cx, cMinY, cx, cMaxY);
      cg.addColorStop(0, rgba(neonHot, 0.34 + pulse * 0.08));
      cg.addColorStop(0.5, rgba(neonCore, 0.42 + pulse * 0.10));
      cg.addColorStop(1, rgba(baseRgb, 0.22));
      ctx.beginPath();
      ctx.moveTo(ca[3], ca[4]);
      ctx.lineTo(cb[3], cb[4]);
      ctx.lineTo(cc[3], cc[4]);
      ctx.closePath();
      ctx.fillStyle = cg;
      ctx.fill();
    }

    // 3b) Difusão volumétrica neon verde suave (efeito subsurface Apple Glass)
    ctx.globalCompositeOperation = lightMode ? 'source-over' : 'screen';
    var topP = P[this.outerMesh.top];
    var botP = P[this.outerMesh.bot];

    var coreGlow = ctx.createRadialGradient(cx, cy - S * 0.015, S * 0.01, cx, cy, S * 0.27);
    coreGlow.addColorStop(0, rgba(neonHot, (lightMode ? 0.65 : 0.82) + pulse * 0.10));
    coreGlow.addColorStop(0.32, rgba(neonCore, (lightMode ? 0.48 : 0.62) + pulse * 0.08));
    coreGlow.addColorStop(0.72, rgba(baseRgb, lightMode ? 0.22 : 0.24));
    coreGlow.addColorStop(1, rgba(baseRgb, 0));
    ctx.fillStyle = coreGlow;
    ctx.fillRect(0, 0, S, S);

    // Filamento luminoso suave ao longo do eixo central entre as pontas
    var axisGrad = ctx.createLinearGradient(topP[3], topP[4], botP[3], botP[4]);
    axisGrad.addColorStop(0, rgba(neonHot, 0));
    axisGrad.addColorStop(0.28, rgba(neonHot, 0.35 + pulse * 0.08));
    axisGrad.addColorStop(0.5, rgba(frostWhite, 0.48 + pulse * 0.10));
    axisGrad.addColorStop(0.72, rgba(neonCore, 0.32 + pulse * 0.06));
    axisGrad.addColorStop(1, rgba(neonCore, 0));
    ctx.strokeStyle = axisGrad;
    ctx.lineWidth = S * 0.065;
    ctx.lineCap = 'round';
    ctx.beginPath();
    ctx.moveTo(mix(cx, topP[3], 0.72), mix(cy, topP[4], 0.72));
    ctx.lineTo(mix(cx, botP[3], 0.72), mix(cy, botP[4], 0.72));
    ctx.stroke();
    ctx.restore();

    /* ── PASSO 4: Faces frontais em vidro fosco translúcido + gradientes lisos ── */
    var frostPat = getFrostPattern(ctx);
    for (var i = 0; i < frontFaces.length; i++) {
      var it = frontFaces[i];
      var n = it.n;
      var pts = it.pts;
      var isUpper = it.face.half === 'upper';

      var diff = Math.max(0, n[0] * Lkey[0] + n[1] * Lkey[1] + n[2] * Lkey[2]);
      var rim  = Math.max(0, n[0] * Lrim[0] + n[1] * Lrim[1] + n[2] * Lrim[2]);
      var bnc  = Math.max(0, n[0] * Lbot[0] + n[1] * Lbot[1] + n[2] * Lbot[2]);
      var fresnel = Math.pow(clamp(1 - n[2], 0, 1), 1.85);
      // Half-vector aproximado para especular suave de softbox Apple
      var hv = norm3([Lkey[0], Lkey[1], Lkey[2] + 1]);
      var spec = Math.pow(Math.max(0, n[0] * hv[0] + n[1] * hv[1] + n[2] * hv[2]), 18);

      var minX = Math.min(pts[0][3], pts[1][3], pts[2][3]);
      var maxX = Math.max(pts[0][3], pts[1][3], pts[2][3]);
      var minY = Math.min(pts[0][4], pts[1][4], pts[2][4]);
      var maxY = Math.max(pts[0][4], pts[1][4], pts[2][4]);

      ctx.save();
      ctx.beginPath();
      ctx.moveTo(pts[0][3], pts[0][4]);
      ctx.lineTo(pts[1][3], pts[1][4]);
      ctx.lineTo(pts[2][3], pts[2][4]);
      ctx.closePath();

      // 4a) Gradiente principal de vidro fosco translúcido (translúcido no centro, leitoso nas bordas Fresnel)
      var topCol = mixRgb(baseRgb, frostWhite, clamp(0.32 + diff * 0.48 + fresnel * 0.22, 0, 0.90));
      var midCol = mixRgb(jadeDeep, neonCore, clamp(0.42 + diff * 0.44 + bnc * 0.18, 0, 0.96));
      var endCol = mixRgb(jadeDeep, isUpper ? frostMint : aquaRim, clamp(0.24 + rim * 0.45 + bnc * 0.26, 0, 0.85));

      var glassAlpha = (lightMode ? 0.48 : 0.34) + fresnel * 0.34 + diff * 0.12;
      var grad = ctx.createLinearGradient(minX, minY, maxX, maxY);
      if (isUpper) {
        grad.addColorStop(0, rgba(topCol, clamp(glassAlpha + 0.14, 0, 0.84)));
        grad.addColorStop(0.52, rgba(midCol, clamp(glassAlpha - 0.04, 0.24, 0.72)));
        grad.addColorStop(1, rgba(endCol, clamp(glassAlpha + 0.04, 0.28, 0.78)));
      } else {
        grad.addColorStop(0, rgba(midCol, clamp(glassAlpha + 0.02, 0.28, 0.76)));
        grad.addColorStop(0.55, rgba(endCol, clamp(glassAlpha + 0.08, 0.32, 0.80)));
        grad.addColorStop(1, rgba(mixRgb(jadeDeep, neonCore, 0.35 + bnc * 0.4), clamp(glassAlpha + 0.16, 0.38, 0.86)));
      }
      ctx.fillStyle = grad;
      ctx.fill();

      // 4b) Clip para textura fosca + reflexo suave de estúdio + Fresnel rim
      ctx.clip();

      // Micro-textura fosca (tactilidade de vidro jateado)
      if (frostPat) {
        ctx.globalAlpha = lightMode ? 0.34 : 0.26;
        ctx.fillStyle = frostPat;
        ctx.fillRect(minX, minY, maxX - minX, maxY - minY);
        ctx.globalAlpha = 1;
      }

      // Softbox specular sheen liso (gradiente suave em diagonal)
      if (diff > 0.28 || spec > 0.03) {
        var sheen = ctx.createLinearGradient(minX, minY, maxX, maxY);
        var peak = clamp(0.08 + diff * 0.22 + spec * 0.52, 0, 0.68);
        sheen.addColorStop(0, rgba(frostWhite, peak * 0.85));
        sheen.addColorStop(0.45, rgba(frostWhite, peak * 0.26));
        sheen.addColorStop(1, 'rgba(255,255,255,0)');
        ctx.fillStyle = sheen;
        ctx.fillRect(minX, minY, maxX - minX, maxY - minY);
      }

      // Contraluz suave aqua/menta na borda direita
      if (rim > 0.12) {
        var rimG = ctx.createLinearGradient(maxX, minY, minX, maxY);
        rimG.addColorStop(0, rgba(aquaRim, rim * (lightMode ? 0.24 : 0.32)));
        rimG.addColorStop(0.55, 'rgba(150,255,230,0)');
        ctx.fillStyle = rimG;
        ctx.fillRect(minX, minY, maxX - minX, maxY - minY);
      }
      ctx.restore();

      /* ── PASSO 5: Chanfros perolados de vidro usinado ── */
      ctx.beginPath();
      ctx.moveTo(pts[0][3], pts[0][4]);
      ctx.lineTo(pts[1][3], pts[1][4]);
      ctx.lineTo(pts[2][3], pts[2][4]);
      ctx.closePath();
      ctx.lineWidth = Math.max(0.75, S / 260);
      ctx.lineJoin = 'round';
      var edgeCol = mixRgb(frostMint, frostWhite, clamp(0.45 + diff * 0.5, 0, 1));
      var edgeAlpha = clamp((lightMode ? 0.36 : 0.24) + diff * 0.38 + spec * 0.34, 0.22, 0.88);
      ctx.strokeStyle = rgba(edgeCol, edgeAlpha);
      ctx.stroke();
    }

    // Cintura equatorial luminosa sutil (realça a silhueta hexagonal de 6 lados)
    ctx.save();
    ctx.lineCap = 'round';
    ctx.lineWidth = Math.max(1.0, S / 190);
    for (var ei = 0; ei < 6; ei++) {
      var p1 = P[this.outerMesh.E[ei]];
      var p2 = P[this.outerMesh.E[(ei + 1) % 6]];
      if ((p1[2] + p2[2]) * 0.5 < -0.06) continue;
      var eqG = ctx.createLinearGradient(p1[3], p1[4], p2[3], p2[4]);
      eqG.addColorStop(0, rgba(frostWhite, 0.28));
      eqG.addColorStop(0.5, rgba(frostWhite, 0.78));
      eqG.addColorStop(1, rgba(frostMint, 0.28));
      ctx.strokeStyle = eqG;
      ctx.beginPath();
      ctx.moveTo(p1[3], p1[4]);
      ctx.lineTo(p2[3], p2[4]);
      ctx.stroke();
    }
    ctx.restore();

    // Brilho especular suave no vértice superior (acabamento Apple 3D)
    var apexGlow = ctx.createRadialGradient(topP[3], topP[4] + S * 0.02, 0, topP[3], topP[4] + S * 0.02, S * 0.085);
    apexGlow.addColorStop(0, rgba(frostWhite, 0.62 + pulse * 0.2));
    apexGlow.addColorStop(0.4, rgba(neonHot, 0.24 + pulse * 0.08));
    apexGlow.addColorStop(1, 'rgba(255,255,255,0)');
    ctx.fillStyle = apexGlow;
    ctx.fillRect(topP[3] - S * 0.1, topP[4] - S * 0.08, S * 0.2, S * 0.2);
  };

  function init() {
    var els = document.querySelectorAll('.cds-prisma:not([data-ready])');
    for (var i = 0; i < els.length; i++) {
      els[i].setAttribute('data-ready', '1');
      new Prisma(els[i]);
    }
  }
  window.CDSPrisma = { init: init };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
