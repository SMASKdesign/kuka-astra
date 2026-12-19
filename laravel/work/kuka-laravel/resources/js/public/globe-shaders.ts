import scene from './globe-scene.json' with { type: 'json' };

// Shared by the animated hero and the local static-frame exporter.
export const VERTEX_SHADER = `
attribute vec2 aCorner;
uniform vec4 uBox;
varying vec2 vImage;
void main() {
    vImage = mix(uBox.xy, uBox.zw, aCorner);
    vec2 ndc = vImage / vec2(${scene.width}.0, ${scene.height}.0) * 2.0 - 1.0;
    gl_Position = vec4(ndc.x, -ndc.y, 0.0, 1.0);
}`;

export const FRAGMENT_SHADER = `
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
    float tilt = ${scene.axisTiltDegrees.toFixed(2)} * PI / 180.0;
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
    float cloudAlpha = pow(cloud, 1.4) * clamp(0.55 + 0.5 * lit, 0.0, 1.0) * ${scene.cloudOpacity.toFixed(2)};
    color = mix(color, vec3(1.0, 0.996, 0.982), cloudAlpha);
    // Broad spherical shading, rather than a narrow outline; center stays intact.
    color *= 1.0 - ${scene.limbShadeStrength.toFixed(2)} * smoothstep(${scene.limbShadeStart.toFixed(2)}, 1.0, radius);
    // Fade inward in source pixels; keep terrain, clouds and foreground sharp.
    float alpha = 1.0 - smoothstep(1.0 - ${scene.edgeFeatherPixels.toFixed(2)} / uCircle.z, 1.0, radius);
    gl_FragColor = vec4(color * alpha, alpha);
}`;
