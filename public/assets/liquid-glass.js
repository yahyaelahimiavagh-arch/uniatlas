/*!
 * liquid-glass.js — real liquid glass for the 2D web. No dependencies, about 150 lines.
 *
 * It bends the picture behind a rounded card (refraction), splits colours at the rim (dispersion),
 * adds a light frost, a bright rim line and a soft shadow. CSS backdrop-filter cannot do this: it
 * only blurs. The lesson that explains every line is at https://elahimiavagh.com/liquid-glass/
 *
 * Usage
 *   const lg = LiquidGlass.create(glCanvas);        // null when WebGL is not available
 *   lg.render(sourceCanvas, {                       // source = any canvas, image or video
 *     x: 200, y: 160, width: 280, height: 180,      // card centre and size, in CSS pixels
 *     radius: 54,                                   // corner radius, CSS px (default 30% of the shorter side)
 *     refraction: 30,                               // how far the rim bends the picture, CSS px
 *     bevel: 42,                                    // width of the curved rim, CSS px
 *     dispersion: 0.3,                              // 0 to 1, colour split at the rim
 *     frost: 1.5,                                   // blur inside the glass, CSS px
 *     scale: devicePixelRatio                       // device pixels per CSS pixel
 *   });
 *
 * glCanvas must already be sized: glCanvas.width = cssWidth * scale, glCanvas.height = cssHeight * scale.
 * The source picture is stretched over the whole canvas, so give it the same aspect ratio.
 */
(function (global) {
  'use strict';

  var VERT = 'attribute vec2 a;void main(){gl_Position=vec4(a,0.0,1.0);}';

  var FRAG = `
precision highp float;
uniform sampler2D u_tex;
uniform vec2 u_res, u_center, u_half;
uniform float u_radius, u_bevel, u_refr, u_aber, u_blur, u_dpr;

// Signed distance to a rounded rectangle: negative inside, zero on the edge, positive outside.
float sdBox(vec2 p, vec2 b, float r){
  vec2 q = abs(p) - b + r;
  return length(max(q, 0.0)) + min(max(q.x, q.y), 0.0) - r;
}
float sdf(vec2 p){ return sdBox(p - u_center, u_half, u_radius); }

// Twelve taps on a spiral: a cheap blur. Red, green and blue are read from slightly different places.
vec3 taps(vec2 pr, vec2 pg, vec2 pb, float rad){
  vec3 acc = vec3(0.0);
  for(int i = 0; i < 12; i++){
    float fi = float(i);
    float a = fi * 2.39996;
    float r = sqrt((fi + 0.5) / 12.0) * rad;
    vec2 o = vec2(cos(a), sin(a)) * r;
    acc.r += texture2D(u_tex, (pr + o) / u_res).r;
    acc.g += texture2D(u_tex, (pg + o) / u_res).g;
    acc.b += texture2D(u_tex, (pb + o) / u_res).b;
  }
  return acc / 12.0;
}

void main(){
  vec2 p = vec2(gl_FragCoord.x, u_res.y - gl_FragCoord.y);   // pixel position, origin top-left
  float d = sdf(p);
  vec3 bg = texture2D(u_tex, p / u_res).rgb;

  // Soft shadow under the card.
  float dsh = sdBox(p - u_center - vec2(0.0, 10.0 * u_dpr), u_half, u_radius);
  float sh = exp(-max(dsh, 0.0) / (u_bevel * 0.9)) * 0.38;
  vec3 base = bg * (1.0 - sh);

  float aa = u_dpr;
  float inside = 1.0 - smoothstep(-aa, aa, d);
  if(inside <= 0.0){ gl_FragColor = vec4(base, 1.0); return; }

  // Outward direction at this pixel = gradient of the distance field.
  vec2 g = vec2(sdf(p + vec2(1.0, 0.0)) - sdf(p - vec2(1.0, 0.0)),
                sdf(p + vec2(0.0, 1.0)) - sdf(p - vec2(0.0, 1.0)));
  vec2 n = g / max(length(g), 1e-4);

  // edge = 1 on the rim, 0 once we are one bevel-width inside.
  float t = clamp(-d / u_bevel, 0.0, 1.0);
  float edge = 1.0 - t;
  float disp = u_refr * u_dpr * edge * edge;

  // Bend: read the picture from a point pushed outward. Red, green and blue bend by slightly different amounts.
  vec2 q = u_center + (p - u_center) * 0.94;
  float ab = u_aber * 0.25;
  vec3 col = taps(q + n * disp * (1.0 - ab), q + n * disp, q + n * disp * (1.0 + ab), u_blur * u_dpr);

  // Slightly richer colour, lifted a touch.
  float luma = dot(col, vec3(0.299, 0.587, 0.114));
  col = mix(vec3(luma), col, 1.18);
  col = col * 1.04 + 0.05;

  // Light from the top left: a thin bright line on the rim facing it, a weaker one on the far side, and a soft inner glow.
  vec2 L = normalize(vec2(-0.55, -0.85));
  float k = dot(n, L);
  float line = 1.0 - smoothstep(0.0, 2.2 * u_dpr, abs(d + 1.2 * u_dpr));
  float spec = line * (0.85 * pow(max(k, 0.0), 1.5) + 0.35 * pow(max(-k, 0.0), 1.5) + 0.12);
  float glow = pow(edge, 3.0) * (0.16 + 0.22 * max(k, 0.0));
  col += vec3(spec + glow);
  col += 0.05 * (1.0 - clamp((p.y - (u_center.y - u_half.y)) / (u_half.y * 2.0), 0.0, 1.0));

  gl_FragColor = vec4(mix(base, col, inside), 1.0);
}`;

  function create(canvas) {
    var gl;
    try {
      gl = canvas.getContext('webgl', { antialias: false, alpha: false, premultipliedAlpha: false });
    } catch (e) { gl = null; }
    if (!gl) return null;

    function shader(type, src) {
      var s = gl.createShader(type);
      gl.shaderSource(s, src);
      gl.compileShader(s);
      if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(s));
      return s;
    }

    var prog, buf, tex, U = {};
    try {
      prog = gl.createProgram();
      gl.attachShader(prog, shader(gl.VERTEX_SHADER, VERT));
      gl.attachShader(prog, shader(gl.FRAGMENT_SHADER, FRAG));
      gl.linkProgram(prog);
      if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(prog));
    } catch (e) {
      if (global.console) console.warn('[LiquidGlass]', e.message);
      return null;
    }
    gl.useProgram(prog);

    // One big triangle that covers the whole canvas.
    buf = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, buf);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    var loc = gl.getAttribLocation(prog, 'a');
    gl.enableVertexAttribArray(loc);
    gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);

    ['u_tex', 'u_res', 'u_center', 'u_half', 'u_radius', 'u_bevel', 'u_refr', 'u_aber', 'u_blur', 'u_dpr']
      .forEach(function (n) { U[n] = gl.getUniformLocation(prog, n); });

    tex = gl.createTexture();
    gl.bindTexture(gl.TEXTURE_2D, tex);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
    gl.uniform1i(U.u_tex, 0);

    function num(v, fallback) { return typeof v === 'number' && isFinite(v) ? v : fallback; }

    return {
      render: function (source, g) {
        var s = num(g.scale, 1);
        var radius = num(g.radius, Math.min(g.width, g.height) * 0.3);
        gl.viewport(0, 0, canvas.width, canvas.height);
        gl.bindTexture(gl.TEXTURE_2D, tex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, source);
        gl.uniform2f(U.u_res, canvas.width, canvas.height);
        gl.uniform2f(U.u_center, g.x * s, g.y * s);
        gl.uniform2f(U.u_half, g.width * s / 2, g.height * s / 2);
        gl.uniform1f(U.u_radius, radius * s);
        gl.uniform1f(U.u_bevel, num(g.bevel, 42) * s);
        gl.uniform1f(U.u_refr, num(g.refraction, 30));
        gl.uniform1f(U.u_aber, num(g.dispersion, 0.3));
        gl.uniform1f(U.u_blur, num(g.frost, 1.5));
        gl.uniform1f(U.u_dpr, s);
        gl.drawArrays(gl.TRIANGLES, 0, 3);
      },
      destroy: function () {
        gl.deleteTexture(tex); gl.deleteBuffer(buf); gl.deleteProgram(prog);
      }
    };
  }

  global.LiquidGlass = { create: create };
})(typeof window !== 'undefined' ? window : this);
