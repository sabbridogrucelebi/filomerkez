/* Işık denizi: giriş sayfalarının arka planı. Dalgalanan ışık noktaları, renkleri yavaşça değişir.
   WebGL yoksa yalnız CSS renk geçişi görünür; "hareketi azalt" açıksa durağan çizilir. */
(function () {
    const canvas = document.getElementById('light-sea');
    const gl = canvas && canvas.getContext('webgl', { alpha: true, antialias: false, powerPreference: 'low-power' });
    if (!gl) return;

    const COLS = 220;
    const ROWS = 64;
    const VERT = `
attribute vec2 g;
uniform float t, light, dpr, horizon, wide;
varying vec4 v;
vec3 band(float x, vec3 a, vec3 b, vec3 c, vec3 d){
  x = fract(x)*4.;
  vec3 k = mix(a,b,smoothstep(0.,1.,x));
  k = mix(k,c,smoothstep(1.,2.,x));
  k = mix(k,d,smoothstep(2.,3.,x));
  return mix(k,a,smoothstep(3.,4.,x));
}
void main(){
  float s = t*1.1;
  float z = 1. + (g.y - fract(s))*.16;
  float k = 1./z;
  float X = (g.x-.5)*7.;
  float Z = z + s*.16;
  float y = sin(X*1.7+t*.5)*.16 + sin(Z*1.9+X*.8)*.17 + sin(X*3.3-Z*1.2-t*.4)*.07;
  float h = clamp((y+.4)/.8,0.,1.);
  vec2 p = vec2(.5+X*k*.62*wide, horizon+(.62-y)*k*.95);
  gl_Position = vec4(p.x*2.-1., 1.-p.y*2., 0., 1.);
  gl_PointSize = (1.5+h*3.2)*(.5+k*1.45)*dpr;
  float ph = X*.13 + z*.035 + h*.10 - t*.045;
  vec3 dk = band(ph, vec3(.24,.58,1.), vec3(.35,.90,1.), vec3(.66,.55,1.), vec3(1.,.36,.46));
  dk = mix(dk, vec3(1.), smoothstep(.72,1.,h)*.6);
  vec3 lt = band(ph, vec3(.05,.34,.72), vec3(.0,.58,.74), vec3(.42,.32,.86), vec3(.88,.14,.20));
  float a = min(1.,k*2.6)*smoothstep(64.,56.,g.y);
  a *= mix(.30+h*h*1.15, .34+h*.8, light);
  v = vec4(mix(dk,lt,light), min(a,1.));
}`;
    const FRAG = `
precision mediump float;
varying vec4 v;
void main(){
  float d = length(gl_PointCoord-.5)*2.;
  float a = v.a*smoothstep(1.,.55,d);
  gl_FragColor = vec4(v.rgb*a,a);
}`;

    const prog = gl.createProgram();
    [[gl.VERTEX_SHADER, VERT], [gl.FRAGMENT_SHADER, FRAG]].forEach(([type, code]) => {
        const shader = gl.createShader(type);
        gl.shaderSource(shader, code);
        gl.compileShader(shader);
        gl.attachShader(prog, shader);
    });
    gl.linkProgram(prog);
    if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) return;
    gl.useProgram(prog);

    const points = new Float32Array(COLS * ROWS * 2);
    for (let j = 0, n = 0; j < ROWS; j++) {
        for (let i = 0; i < COLS; i++) {
            points[n++] = i / (COLS - 1);
            points[n++] = j + 1;
        }
    }
    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ARRAY_BUFFER, points, gl.STATIC_DRAW);
    const grid = gl.getAttribLocation(prog, 'g');
    gl.enableVertexAttribArray(grid);
    gl.vertexAttribPointer(grid, 2, gl.FLOAT, false, 0, 0);

    const uniform = (name) => gl.getUniformLocation(prog, name);
    const uTime = uniform('t');
    const uDpr = uniform('dpr');
    const uWide = uniform('wide');
    const uLight = uniform('light');
    gl.uniform1f(uniform('horizon'), 0.66);
    gl.enable(gl.BLEND);

    // Koyu temada ışıklar üst üste parlar, açık temada boya gibi örter
    function theme() {
        const light = document.documentElement.dataset.theme === 'light';
        gl.uniform1f(uLight, light ? 1 : 0);
        gl.blendFunc(gl.ONE, light ? gl.ONE_MINUS_SRC_ALPHA : gl.ONE);
    }
    theme();

    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function draw(now) {
        gl.clear(gl.COLOR_BUFFER_BIT);
        gl.uniform1f(uTime, 8 + now / 1000);
        gl.drawArrays(gl.POINTS, 0, COLS * ROWS);
    }

    function resize() {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const w = canvas.clientWidth;
        const h = canvas.clientHeight;
        canvas.width = Math.max(1, Math.round(w * dpr));
        canvas.height = Math.max(1, Math.round(h * dpr));
        gl.viewport(0, 0, canvas.width, canvas.height);
        gl.uniform1f(uDpr, dpr);
        gl.uniform1f(uWide, Math.max(1, (h / Math.max(w, 1)) * 1.25));
        draw(still ? 0 : performance.now());
    }

    resize();
    window.addEventListener('resize', resize);
    document.addEventListener('themechange', () => {
        theme();
        draw(still ? 0 : performance.now());
    });

    if (!still) {
        requestAnimationFrame(function loop(now) {
            draw(now);
            requestAnimationFrame(loop);
        });
    }
})();
