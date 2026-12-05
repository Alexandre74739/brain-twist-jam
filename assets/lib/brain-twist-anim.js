/* Brain Twist : animation de la spirale (tourbillon déformé du centre vers les bords) */
export const btJouer = (function () {
    const DUREE = 1600;
    const lire = (d) =>
        d.match(/M[^M]+/g).map((s) => {
            const n = s.match(/-?[\d.]+/g).map(Number),
                p = [];
            for (let i = 0; i < n.length; i += 2) p.push([n[i], n[i + 1]]);
            return p;
        });
    const ecrire = (rs) =>
        rs
            .map(
                (r) =>
                    "M" +
                    r
                        .map((p) => p[0].toFixed(1) + " " + p[1].toFixed(1))
                        .join("L") +
                    "Z",
            )
            .join("");
    const easeOut = (x) => 1 - Math.pow(1 - x, 4),
        clamp = (x) => Math.max(0, Math.min(1, x));
    function init(svg) {
        if (svg._bt) return svg._bt;
        const corps = svg.querySelector(".bt-corps"),
            gouttes = [...svg.querySelectorAll(".bt-gouttes path")],
            parts = svg.querySelector(".bt-particules");
        const anneaux = lire(corps.getAttribute("d")),
            C = [+svg.dataset.cx, +svg.dataset.cy];
        let R = 0;
        anneaux.forEach((r) =>
            r.forEach(([x, y]) => {
                R = Math.max(R, Math.hypot(x - C[0], y - C[1]));
            }),
        );
        const gs = gouttes.map((g) => {
            const r = lire(g.getAttribute("d"));
            let cx = 0,
                cy = 0,
                n = 0;
            r[0].forEach(([x, y]) => {
                cx += x;
                cy += y;
                n++;
            });
            return { el: g, r, cx: cx / n, cy: cy / n };
        });
        const bord = [];
        anneaux[0].forEach((p, i) => {
            if (i % 6 === 0) bord.push(p);
        });
        const pool = [];
        for (let i = 0; i < 40; i++) {
            const c = document.createElementNS(
                "http://www.w3.org/2000/svg",
                "circle",
            );
            c.setAttribute("r", "0");
            parts.appendChild(c);
            pool.push({ el: c, vie: 0 });
        }
        return (svg._bt = {
            corps,
            anneaux,
            R,
            gs,
            bord,
            pool,
            C,
            k: R / 190,
            raf: 0,
        });
    }
    // déformation d'un point : chaque effet a sa propre durée et part du centre vers les bords
    function deforme([x, y], p, R, ech, C) {
        const dx = x - C[0],
            dy = y - C[1],
            r = Math.hypot(dx, dy),
            u = Math.min(r / R, 1);
        let a = Math.atan2(dy, dx),
            rr = r;
        const loc = (d) => easeOut(clamp((p - u * 0.28) / d)); // le centre démarre, les bords suivent
        const e1 = loc(0.7),
            e2 = loc(0.85),
            e3 = loc(0.6);
        const a0 = a,
            w = Math.pow(u, 1.6); // poids : presque rien au centre, maximum au bord
        a += -4.4 * Math.PI * (1 - easeOut(p)); // tour global, rapide puis lent
        a += 2.6 * (1 - e1) * w; // les bords traînent derrière la rotation
        rr *=
            1 +
            0.09 *
                (1 - e2) *
                w *
                (Math.sin(2 * a0 - p * 13) +
                    0.7 * Math.sin(3 * a0 + 1.3 - p * 19) +
                    0.4 * Math.sin(5 * a0 + 2.1 - p * 25)); // bords qui ondulent
        rr *= 1 + 0.06 * (1 - e3) * w * Math.sin(u * 6 - p * 20); // pulsation qui part vers l'extérieur
        return [C[0] + Math.cos(a) * rr * ech, C[1] + Math.sin(a) * rr * ech];
    }
    return function (svg, facteur) {
        const S = init(svg),
            T = DUREE * (facteur || 1);
        cancelAnimationFrame(S.raf);
        svg.classList.remove("joue");
        void svg.getBoundingClientRect();
        svg.classList.add("joue");
        if (matchMedia("(prefers-reduced-motion: reduce)").matches) {
            S.corps.setAttribute("d", ecrire(S.anneaux));
            return;
        }
        const t0 = performance.now();
        let avant = t0;
        const pas = (now) => {
            const p = clamp((now - t0) / T),
                e = easeOut(p),
                dt = (now - avant) / 1000,
                C = S.C;
            avant = now;
            const ech = 0.04 + 0.96 * easeOut(Math.min(1, p * 1.25));
            const op = Math.min(1, 0.05 + p * 2.2);
            S.corps.setAttribute(
                "d",
                ecrire(
                    S.anneaux.map((r) =>
                        r.map((q) => deforme(q, p, S.R, ech, C)),
                    ),
                ),
            );
            S.corps.style.opacity = op;
            // gouttes : partent du centre et suivent le tourbillon jusqu'à leur place
            S.gs.forEach((g, i) => {
                const q = clamp((p - 0.12 - i * 0.04) / 0.75),
                    eq = easeOut(q);
                const dx = g.cx - C[0],
                    dy = g.cy - C[1],
                    r = Math.hypot(dx, dy),
                    a = Math.atan2(dy, dx) - 2.6 * (1 - eq);
                const nx = C[0] + Math.cos(a) * r * eq,
                    ny = C[1] + Math.sin(a) * r * eq,
                    s = 0.2 + 0.8 * eq;
                g.el.setAttribute(
                    "transform",
                    `translate(${nx.toFixed(1)} ${ny.toFixed(1)}) scale(${s.toFixed(3)}) translate(${-g.cx} ${-g.cy})`,
                );
                g.el.style.opacity = q > 0 ? Math.min(1, q * 3) : 0;
            });
            // particules : éclaboussures arrachées au bord pendant la phase rapide
            if (p > 0.08 && p < 0.62) {
                for (let k = 0; k < 2; k++) {
                    const f = S.pool.find((o) => o.vie <= 0);
                    if (!f) break;
                    const b = deforme(
                            S.bord[Math.floor(Math.random() * S.bord.length)],
                            p,
                            S.R,
                            ech,
                            C,
                        ),
                        dx = b[0] - C[0],
                        dy = b[1] - C[1],
                        r = Math.hypot(dx, dy) || 1;
                    const v = (260 * (1 - e) + 60) * S.k;
                    f.x = b[0];
                    f.y = b[1];
                    f.vx = (-dy / r) * -v + (dx / r) * 70 * S.k;
                    f.vy = (dx / r) * -v + (dy / r) * 70 * S.k;
                    f.vie = f.max = 0.28 + Math.random() * 0.25;
                    f.t = (2 + Math.random() * 4) * S.k;
                }
            }
            S.pool.forEach((o) => {
                if (o.vie > 0) {
                    o.vie -= dt;
                    o.x += o.vx * dt;
                    o.y += o.vy * dt;
                    o.vx *= 0.93;
                    o.vy *= 0.93;
                    const l = Math.max(0, o.vie / o.max);
                    o.el.setAttribute("cx", o.x.toFixed(1));
                    o.el.setAttribute("cy", o.y.toFixed(1));
                    o.el.setAttribute("r", (o.t * l).toFixed(2));
                    o.el.style.opacity = l;
                } else o.el.setAttribute("r", "0");
            });
            if (p < 1 || S.pool.some((o) => o.vie > 0))
                S.raf = requestAnimationFrame(pas);
            else {
                S.corps.setAttribute("d", ecrire(S.anneaux));
                S.gs.forEach((g) => g.el.removeAttribute("transform"));
            }
        };
        S.raf = requestAnimationFrame(pas);
    };
})();
