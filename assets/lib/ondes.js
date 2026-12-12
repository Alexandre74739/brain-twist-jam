const VERTEX = `#version 300 es
const vec2 pos[3] = vec2[3](vec2(-1.0, -1.0), vec2(3.0, -1.0), vec2(-1.0, 3.0));
out vec2 vUv;

void main() {
  vUv = (pos[gl_VertexID] + 1.0) * 0.5;
  gl_Position = vec4(pos[gl_VertexID], 0.0, 1.0);
}
`;

const FRAGMENT = `#version 300 es
precision highp float;

in vec2 vUv;
out vec4 outColor;

uniform float uTime;
uniform vec2 uMouse;
uniform float uMouseActive;
uniform vec2 uResolution;
uniform vec3 uBackground;
uniform vec3 uLineNear;
uniform vec3 uLineFar;

vec3 mod289_3(vec3 x) { return x - floor(x * (1.0 / 289.0)) * 289.0; }
vec4 mod289_4(vec4 x) { return x - floor(x * (1.0 / 289.0)) * 289.0; }
vec4 permute(vec4 x) { return mod289_4(((x * 34.0) + 1.0) * x); }
vec4 taylorInvSqrt(vec4 r) { return 1.79284291400159 - 0.85373472095314 * r; }

float snoise(vec3 v) {
  const vec2 C = vec2(1.0 / 6.0, 1.0 / 3.0);
  const vec4 D = vec4(0.0, 0.5, 1.0, 2.0);

  vec3 i = floor(v + dot(v, C.yyy));
  vec3 x0 = v - i + dot(i, C.xxx);

  vec3 g = step(x0.yzx, x0.xyz);
  vec3 l = 1.0 - g;
  vec3 i1 = min(g.xyz, l.zxy);
  vec3 i2 = max(g.xyz, l.zxy);

  vec3 x1 = x0 - i1 + C.xxx;
  vec3 x2 = x0 - i2 + C.yyy;
  vec3 x3 = x0 - D.yyy;

  i = mod289_3(i);
  vec4 p = permute(permute(permute(
             i.z + vec4(0.0, i1.z, i2.z, 1.0))
           + i.y + vec4(0.0, i1.y, i2.y, 1.0))
           + i.x + vec4(0.0, i1.x, i2.x, 1.0));

  float n_ = 0.142857142857;
  vec3 ns = n_ * D.wyz - D.xzx;

  vec4 j = p - 49.0 * floor(p * ns.z * ns.z);

  vec4 x_ = floor(j * ns.z);
  vec4 y_ = floor(j - 7.0 * x_);

  vec4 x = x_ * ns.x + ns.yyyy;
  vec4 y = y_ * ns.x + ns.yyyy;
  vec4 h = 1.0 - abs(x) - abs(y);

  vec4 b0 = vec4(x.xy, y.xy);
  vec4 b1 = vec4(x.zw, y.zw);

  vec4 s0 = floor(b0) * 2.0 + 1.0;
  vec4 s1 = floor(b1) * 2.0 + 1.0;
  vec4 sh = -step(h, vec4(0.0));

  vec4 a0 = b0.xzyw + s0.xzyw * sh.xxyy;
  vec4 a1 = b1.xzyw + s1.xzyw * sh.zzww;

  vec3 p0 = vec3(a0.xy, h.x);
  vec3 p1 = vec3(a0.zw, h.y);
  vec3 p2 = vec3(a1.xy, h.z);
  vec3 p3 = vec3(a1.zw, h.w);

  vec4 norm = taylorInvSqrt(vec4(dot(p0, p0), dot(p1, p1), dot(p2, p2), dot(p3, p3)));
  p0 *= norm.x;
  p1 *= norm.y;
  p2 *= norm.z;
  p3 *= norm.w;

  vec4 m = max(0.6 - vec4(dot(x0, x0), dot(x1, x1), dot(x2, x2), dot(x3, x3)), 0.0);
  m = m * m;
  return 42.0 * dot(m * m, vec4(dot(p0, x0), dot(p1, x1), dot(p2, x2), dot(p3, x3)));
}

float contourLayer(vec2 p, float t, float scale, float k, float seed) {
  float n = snoise(vec3(p * scale + seed, t));
  float v = n * k;
  float d = abs(fract(v) - 0.5);
  float aa = max(fwidth(v), 0.0008);
  float halfWidth = 0.55 * aa;
  return 1.0 - smoothstep(halfWidth, halfWidth + aa, d);
}

void main() {
  float aspect = uResolution.x / uResolution.y;
  vec2 uv = vUv;

  vec2 toMouse = (uv - uMouse) * vec2(aspect, 1.0);
  float falloff = smoothstep(0.42, 0.0, length(toMouse)) * uMouseActive;
  float swirl = falloff * falloff * 1.6;
  float sw = sin(swirl);
  float cw = cos(swirl);
  vec2 swirled = vec2(toMouse.x * cw - toMouse.y * sw, toMouse.x * sw + toMouse.y * cw);
  uv += (swirled - toMouse) * vec2(1.0 / aspect, 1.0);

  vec2 p = vec2(uv.x * aspect, uv.y);

  float far = contourLayer(p, uTime * 0.04, 1.3, 2.0, 12.0);
  float near = contourLayer(p, uTime * 0.03, 0.85, 2.6, 0.0);

  vec3 color = uBackground;
  color = mix(color, uLineFar, far * 0.18);
  color = mix(color, uLineNear, near * 0.45);

  vec2 centerDelta = (vUv - vec2(0.5)) * vec2(aspect, 1.0);
  float clearing = smoothstep(0.2, 0.6, length(centerDelta));
  color = mix(uBackground, color, clearing);

  color = mix(color, color + 0.04, falloff * 0.5);

  outColor = vec4(color, 1.0);
}
`;

const INTERVALLE = 1000 / 30;

function compiler(gl, type, source) {
    const shader = gl.createShader(type);
    gl.shaderSource(shader, source);
    gl.compileShader(shader);
    if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
        gl.deleteShader(shader);
        return null;
    }
    return shader;
}

function creerProgramme(gl) {
    const vertex = compiler(gl, gl.VERTEX_SHADER, VERTEX);
    const fragment = compiler(gl, gl.FRAGMENT_SHADER, FRAGMENT);
    if (!vertex || !fragment) {
        return null;
    }
    const programme = gl.createProgram();
    gl.attachShader(programme, vertex);
    gl.attachShader(programme, fragment);
    gl.linkProgram(programme);
    if (!gl.getProgramParameter(programme, gl.LINK_STATUS)) {
        gl.deleteProgram(programme);
        return null;
    }
    return programme;
}

export function couleurCharte(variable) {
    const valeur = getComputedStyle(document.documentElement)
        .getPropertyValue(variable)
        .trim()
        .replace("#", "");
    const hex =
        valeur.length === 3
            ? valeur
                  .split("")
                  .map((c) => c + c)
                  .join("")
            : valeur;
    return [0, 2, 4].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255);
}

export function lancerOndes(canvas, { fond, proche, lointaine }) {
    const gl = canvas.getContext("webgl2", { antialias: true });
    if (!gl) {
        return null;
    }
    const programme = creerProgramme(gl);
    if (!programme) {
        return null;
    }
    gl.useProgram(programme);

    const loc = (nom) => gl.getUniformLocation(programme, nom);
    const resolution = loc("uResolution");
    const temps = loc("uTime");
    const souris = loc("uMouse");
    const sourisActive = loc("uMouseActive");

    gl.uniform3f(loc("uBackground"), ...fond);
    gl.uniform3f(loc("uLineNear"), ...proche);
    gl.uniform3f(loc("uLineFar"), ...lointaine);

    const reduit = window.matchMedia(
        "(prefers-reduced-motion: reduce)",
    ).matches;
    const curseur = {
        x: 0.5,
        y: 0.5,
        cibleX: 0.5,
        cibleY: 0.5,
        actif: 0,
        cibleActif: 0,
    };
    const debut = performance.now();
    let visible = true;
    let actif = true;
    let enCours = false;
    let image = 0;
    let dernierDessin = 0;

    const dessiner = (maintenant) => {
        gl.uniform2f(resolution, canvas.width, canvas.height);
        gl.uniform1f(temps, reduit ? 0 : (maintenant - debut) / 1000);
        gl.uniform2f(souris, curseur.x, curseur.y);
        gl.uniform1f(sourisActive, curseur.actif);
        gl.drawArrays(gl.TRIANGLES, 0, 3);
    };

    const redimensionner = () => {
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        const largeur = Math.round(canvas.clientWidth * ratio);
        const hauteur = Math.round(canvas.clientHeight * ratio);
        if (canvas.width !== largeur || canvas.height !== hauteur) {
            canvas.width = largeur;
            canvas.height = hauteur;
            gl.viewport(0, 0, largeur, hauteur);
        }
        if (reduit) {
            dessiner(performance.now());
        }
    };

    const boucle = (maintenant) => {
        curseur.x += (curseur.cibleX - curseur.x) * 0.08;
        curseur.y += (curseur.cibleY - curseur.y) * 0.08;
        curseur.actif += (curseur.cibleActif - curseur.actif) * 0.08;

        if (actif && maintenant - dernierDessin >= INTERVALLE) {
            dernierDessin = maintenant;
            dessiner(maintenant);
        }

        if (actif && visible && !document.hidden) {
            image = requestAnimationFrame(boucle);
        } else {
            enCours = false;
        }
    };

    const demarrer = () => {
        if (reduit || enCours || !actif || !visible || document.hidden) {
            return;
        }
        enCours = true;
        image = requestAnimationFrame(boucle);
    };

    const suivreCurseur = (event) => {
        const rect = canvas.getBoundingClientRect();
        const dedans =
            event.clientX >= rect.left &&
            event.clientX <= rect.right &&
            event.clientY >= rect.top &&
            event.clientY <= rect.bottom;
        curseur.cibleActif = dedans ? 1 : 0;
        curseur.cibleX = (event.clientX - rect.left) / rect.width;
        curseur.cibleY = 1 - (event.clientY - rect.top) / rect.height;
    };
    const quitterCurseur = () => {
        curseur.cibleActif = 0;
    };

    const observateur = new IntersectionObserver(([entree]) => {
        visible = entree.isIntersecting;
        demarrer();
    });
    observateur.observe(canvas);

    window.addEventListener("resize", redimensionner);
    document.addEventListener("visibilitychange", demarrer);
    if (!reduit) {
        window.addEventListener("pointermove", suivreCurseur, {
            passive: true,
        });
        window.addEventListener("pointerout", quitterCurseur);
    }
    redimensionner();
    demarrer();

    return {
        activer(valeur) {
            actif = valeur;
            demarrer();
        },
        arreter() {
            cancelAnimationFrame(image);
            observateur.disconnect();
            window.removeEventListener("resize", redimensionner);
            document.removeEventListener("visibilitychange", demarrer);
            window.removeEventListener("pointermove", suivreCurseur);
            window.removeEventListener("pointerout", quitterCurseur);
            gl.deleteProgram(programme);
        },
    };
}
