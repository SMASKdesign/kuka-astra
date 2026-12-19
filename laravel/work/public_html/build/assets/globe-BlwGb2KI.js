var e={width:1672,height:941,circle:[1373,727.7,697.8],longitude:146,duration:120,cloudSpeed:1.15,cloudOpacity:1,axisTiltDegrees:23,edgeFeatherPixels:12,limbShadeStart:.7,limbShadeStrength:.12,foreground:[[0,866],[160,886],[320,856],[480,817],[640,776],[700,735],[740,702],[780,679],[820,656],[860,636],[900,619],[940,605],[950,599],[960,594],[970,579],[980,576],[990,565],[1e3,561],[1010,557],[1020,554],[1030,550],[1040,552],[1050,544],[1060,534],[1070,508],[1080,480],[1090,479],[1100,476],[1110,474],[1120,472],[1130,469],[1140,467],[1150,465],[1160,463],[1170,461],[1180,458],[1190,456],[1200,454],[1210,452],[1220,450],[1230,449],[1240,451],[1250,459],[1260,474],[1264,480],[1280,482],[1300,477],[1340,467],[1380,457],[1420,454],[1460,457],[1500,457],[1540,459],[1580,462],[1620,466],[1672,470]]},t=`
attribute vec2 aCorner;
uniform vec4 uBox;
varying vec2 vImage;
void main() {
    vImage = mix(uBox.xy, uBox.zw, aCorner);
    vec2 ndc = vImage / vec2(${e.width}.0, ${e.height}.0) * 2.0 - 1.0;
    gl_Position = vec4(ndc.x, -ndc.y, 0.0, 1.0);
}`,n=`
precision highp float;
varying vec2 vImage;
uniform sampler2D uMap;
uniform sampler2D uCloudMap;
uniform vec3 uCircle;
uniform float uLon;
uniform float uCloudLon;
const float PI = 3.141592653589793;

float hash(vec3 p) {
    p = fract(p * vec3(0.1031, 0.103, 0.0973));
    p += dot(p, p.yxz + 33.33);
    return fract((p.x + p.y) * p.z);
}

float noise(vec3 p) {
    vec3 i = floor(p);
    vec3 f = fract(p);
    f = f * f * (3.0 - 2.0 * f);
    return mix(
        mix(mix(hash(i), hash(i + vec3(1, 0, 0)), f.x), mix(hash(i + vec3(0, 1, 0)), hash(i + vec3(1, 1, 0)), f.x), f.y),
        mix(mix(hash(i + vec3(0, 0, 1)), hash(i + vec3(1, 0, 1)), f.x), mix(hash(i + vec3(0, 1, 1)), hash(i + vec3(1, 1, 1)), f.x), f.y),
        f.z);
}

void main() {
    vec2 p = (vImage - uCircle.xy) / uCircle.z;
    p.y = -p.y;
    float radius = length(p);
    if (radius >= 1.0) discard;
    float z = sqrt(max(1.0 - dot(p, p), 0.0));
    // Inverse screen roll: north = (sin(tilt), cos(tilt), 0).
    // Only geographic coordinates tilt; the photograph and lighting stay fixed.
    float tilt = ${e.axisTiltDegrees.toFixed(2)} * PI / 180.0;
    vec2 earth = vec2(cos(tilt) * p.x - sin(tilt) * p.y,
                      sin(tilt) * p.x + cos(tilt) * p.y);
    float lat = asin(clamp(earth.y, -1.0, 1.0));
    float view = atan(earth.x, z);
    float lon = uLon + view;
    float texV = 0.5 - lat / PI;
    float sdf = texture2D(uMap, vec2(lon / (2.0 * PI) + 0.5, texV)).r * 2.0 - 1.0;
    float fill = smoothstep(-0.02, 0.20, sdf);
    float coast = exp(-pow(max(sdf, -0.45) / 0.085, 2.0));
    float halo = smoothstep(-0.55, -0.05, sdf) * (1.0 - fill);
    vec3 surface = vec3(cos(lat) * cos(lon), sin(lat), cos(lat) * sin(lon));
    float grain = noise(surface * 73.0) * 0.55 + noise(surface * 181.0) * 0.45;
    float sparkle = smoothstep(0.81, 0.99, noise(surface * 263.0));
    float light = clamp(dot(vec3(p, z), normalize(vec3(-0.5, 0.5, 0.68))), 0.0, 1.0);
    float lit = 0.58 + 0.52 * light;
    float goldAlpha = clamp((fill * (0.42 + 0.3 * grain) + coast * 0.62 + halo * 0.12
        + sparkle * (fill * 0.85 + coast * 1.1)) * lit, 0.0, 1.0);
    vec3 gold = mix(vec3(0.694, 0.518, 0.196), vec3(1.0, 0.945, 0.749), clamp(coast * 0.5 + sparkle * 1.1, 0.0, 1.0));
    // A continuous ivory sphere replaces the old plate's clipped/glowing edges.
    vec3 sea = vec3(0.933, 0.914, 0.875) * (0.96 + 0.04 * light);
    vec3 color = mix(sea, gold, goldAlpha);
    float cloud = texture2D(uCloudMap, vec2((uCloudLon + view) / (2.0 * PI) + 0.5, texV)).g;
    float cloudAlpha = pow(cloud, 1.4) * clamp(0.55 + 0.5 * lit, 0.0, 1.0) * ${e.cloudOpacity.toFixed(2)};
    color = mix(color, vec3(1.0, 0.996, 0.982), cloudAlpha);
    // Broad spherical shading, rather than a narrow outline; center stays intact.
    color *= 1.0 - ${e.limbShadeStrength.toFixed(2)} * smoothstep(${e.limbShadeStart.toFixed(2)}, 1.0, radius);
    // Fade inward in source pixels; keep terrain, clouds and foreground sharp.
    float alpha = 1.0 - smoothstep(1.0 - ${e.edgeFeatherPixels.toFixed(2)} / uCircle.z, 1.0, radius);
    gl_FragColor = vec4(color * alpha, alpha);
}`,r=e.width,i=e.height,[a,o,s]=e.circle,c=e.longitude,l=e.duration,u=e.cloudSpeed,d=Math.PI*2,f=`(max-width: 767px)`,p=1.5;function m(e,t,n){let r=e.createShader(t);return r?(e.shaderSource(r,n),e.compileShader(r),e.getShaderParameter(r,e.COMPILE_STATUS)?r:(e.deleteShader(r),null)):null}function h(e){let r=m(e,e.VERTEX_SHADER,t),i=m(e,e.FRAGMENT_SHADER,n);if(!r||!i)return null;let a=e.createProgram();return a?(e.attachShader(a,r),e.attachShader(a,i),e.linkProgram(a),e.getProgramParameter(a,e.LINK_STATUS)?a:null):null}function g(e){return new Promise((t,n)=>{let r=new Image;r.decoding=`async`,r.onload=()=>t(r),r.onerror=()=>n(Error(`failed to load ${e}`)),r.src=e})}function _(e,t,n,r=!1){let i=r?e.LUMINANCE:e.RGB,a=e.createTexture();return e.bindTexture(e.TEXTURE_2D,a),e.texImage2D(e.TEXTURE_2D,0,i,i,e.UNSIGNED_BYTE,t),e.texParameteri(e.TEXTURE_2D,e.TEXTURE_WRAP_S,n?e.REPEAT:e.CLAMP_TO_EDGE),e.texParameteri(e.TEXTURE_2D,e.TEXTURE_WRAP_T,e.CLAMP_TO_EDGE),e.texParameteri(e.TEXTURE_2D,e.TEXTURE_MAG_FILTER,e.LINEAR),n?(e.generateMipmap(e.TEXTURE_2D),e.texParameteri(e.TEXTURE_2D,e.TEXTURE_MIN_FILTER,e.LINEAR_MIPMAP_LINEAR)):e.texParameteri(e.TEXTURE_2D,e.TEXTURE_MIN_FILTER,e.LINEAR),a}async function v(){let e=()=>void 0,t=document.querySelector(`[data-hero-globe]`),n=t?.closest(`[data-hero-stage]`);if(!t||!n)return e;let m=()=>(n.dataset.heroGlobe=`off`,e);if(window.matchMedia(`(prefers-reduced-motion: reduce)`).matches)return m();let v=window.matchMedia(f).matches,y=t.getContext(`webgl`,{alpha:!0,premultipliedAlpha:!0,antialias:!1,depth:!1,stencil:!1,powerPreference:v?`low-power`:`default`});if(!y)return m();let b=h(y);if(!b)return m();let x,S;try{let e=t.dataset.globeMap??``,n=t.dataset.globeCloudMap??``,r=g(e);[x,S]=await Promise.all([r,n===e?r:g(n)])}catch{return m()}if(y.getParameter(y.MAX_TEXTURE_SIZE)<Math.max(x.width,S.width))return m();let C=y.createBuffer();y.bindBuffer(y.ARRAY_BUFFER,C),y.bufferData(y.ARRAY_BUFFER,new Float32Array([0,0,1,0,0,1,1,1]),y.STATIC_DRAW),y.useProgram(b);let w=y.getAttribLocation(b,`aCorner`);y.enableVertexAttribArray(w),y.vertexAttribPointer(w,2,y.FLOAT,!1,0,0),y.activeTexture(y.TEXTURE0);let T=_(y,x,!0);y.uniform1i(y.getUniformLocation(b,`uMap`),0),y.activeTexture(y.TEXTURE1),S===x?y.bindTexture(y.TEXTURE_2D,T):_(y,S,!0),y.uniform1i(y.getUniformLocation(b,`uCloudMap`),1),y.uniform3f(y.getUniformLocation(b,`uCircle`),a,o,s),y.uniform4f(y.getUniformLocation(b,`uBox`),Math.max(0,a-s),Math.max(0,o-s),Math.min(r,a+s),Math.min(i,o+s));let E=y.getUniformLocation(b,`uLon`),D=y.getUniformLocation(b,`uCloudLon`);y.enable(y.BLEND),y.blendFunc(y.ONE,y.ONE_MINUS_SRC_ALPHA),y.clearColor(0,0,0,0);let O=Math.max(10,Number(t.dataset.globeDuration)||l)*(v?p:1)*1e3,k=0,A=()=>{let e=t.getBoundingClientRect();if(e.width===0||e.height===0)return;let n=Math.max(e.width/r,e.height/i),a=v?1:Math.min(window.devicePixelRatio||1,2),o=Math.min(2,Math.max(1/r,n*a)),s=Math.round(r*o);s!==k&&(k=s,t.width=s,t.height=Math.round(i*o),y.viewport(0,0,t.width,t.height))},j=e=>{let t=e/O;y.uniform1f(E,(c/360+t)%1*d),y.uniform1f(D,(c/360+t*u)%1*d)},M=0,N=0,P=0,F=!0,I=!1,L=e=>{P=requestAnimationFrame(L),M+=Math.min(e-N,100),N=e,y.clear(y.COLOR_BUFFER_BIT),j(M),y.drawArrays(y.TRIANGLE_STRIP,0,4)},R=()=>{P||!F||document.hidden||I||(N=performance.now(),P=requestAnimationFrame(L))},z=()=>{P&&=(cancelAnimationFrame(P),0)},B=new ResizeObserver(A);B.observe(t);let V=e=>{e.preventDefault(),I=!0,z(),n.dataset.heroStage=``,n.dataset.heroGlobe=`off`};t.addEventListener(`webglcontextlost`,V);let H=new IntersectionObserver(([e])=>{F=e.isIntersecting,F?R():z()});H.observe(t);let U=()=>document.hidden?z():R();return document.addEventListener(`visibilitychange`,U),A(),y.clear(y.COLOR_BUFFER_BIT),j(0),y.drawArrays(y.TRIANGLE_STRIP,0,4),n.dataset.heroStage=`ready`,R(),()=>{z(),H.disconnect(),B.disconnect(),t.removeEventListener(`webglcontextlost`,V),document.removeEventListener(`visibilitychange`,U),n.dataset.heroStage=``}}export{v as initialiseHeroGlobe};