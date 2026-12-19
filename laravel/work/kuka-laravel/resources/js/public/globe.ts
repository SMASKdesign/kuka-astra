import { VERTEX_SHADER, FRAGMENT_SHADER } from './globe-shaders.ts';
import scene from './globe-scene.json' with { type: 'json' };

const IMAGE_W = scene.width;
const IMAGE_H = scene.height;
const [CIRCLE_X, CIRCLE_Y, CIRCLE_R] = scene.circle;
const START_LON = scene.longitude;
const DEFAULT_DURATION = scene.duration;
const CLOUD_SPEED = scene.cloudSpeed;
const TWO_PI = Math.PI * 2;
const MOBILE_QUERY = '(max-width: 767px)';
const MOBILE_DURATION_SCALE = 1.5;

function compile(gl: WebGLRenderingContext, type: number, source: string) {
    const shader = gl.createShader(type);
    if (!shader) return null;
    gl.shaderSource(shader, source);
    gl.compileShader(shader);
    if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
        gl.deleteShader(shader);
        return null;
    }
    return shader;
}

function createProgram(gl: WebGLRenderingContext) {
    const vertex = compile(gl, gl.VERTEX_SHADER, VERTEX_SHADER);
    const fragment = compile(gl, gl.FRAGMENT_SHADER, FRAGMENT_SHADER);
    if (!vertex || !fragment) return null;
    const program = gl.createProgram();
    if (!program) return null;
    gl.attachShader(program, vertex);
    gl.attachShader(program, fragment);
    gl.linkProgram(program);
    return gl.getProgramParameter(program, gl.LINK_STATUS) ? program : null;
}

function loadImage(source: string) {
    return new Promise<HTMLImageElement>((resolve, reject) => {
        const image = new Image();
        image.decoding = 'async';
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error(`failed to load ${source}`));
        image.src = source;
    });
}

function createTexture(gl: WebGLRenderingContext, image: HTMLImageElement, repeat: boolean, monochrome = false) {
    const format = monochrome ? gl.LUMINANCE : gl.RGB;
    const texture = gl.createTexture();
    gl.bindTexture(gl.TEXTURE_2D, texture);
    gl.texImage2D(gl.TEXTURE_2D, 0, format, format, gl.UNSIGNED_BYTE, image);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, repeat ? gl.REPEAT : gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
    if (repeat) {
        gl.generateMipmap(gl.TEXTURE_2D);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
    } else {
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
    }
    return texture;
}

export async function initialiseHeroGlobe(): Promise<() => void> {
    const noop = () => undefined;
    const canvas = document.querySelector<HTMLCanvasElement>('[data-hero-globe]');
    const stage = canvas?.closest<HTMLElement>('[data-hero-stage]');
    if (!canvas || !stage) return noop;

    // The matching pre-rendered globe remains visible until WebGL is ready.
    const giveUp = () => {
        stage.dataset.heroGlobe = 'off';

        return noop;
    };

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return giveUp();

    const isMobile = window.matchMedia(MOBILE_QUERY).matches;
    const gl = canvas.getContext('webgl', {
        alpha: true,
        premultipliedAlpha: true,
        antialias: false,
        depth: false,
        stencil: false,
        powerPreference: isMobile ? 'low-power' : 'default',
    });
    if (!gl) return giveUp();

    const program = createProgram(gl);
    if (!program) return giveUp();

    let map: HTMLImageElement;
    let clouds: HTMLImageElement;
    try {
        const mapSource = canvas.dataset.globeMap ?? '';
        const cloudSource = canvas.dataset.globeCloudMap ?? '';
        const mapImage = loadImage(mapSource);
        [map, clouds] = await Promise.all([
            mapImage,
            cloudSource === mapSource ? mapImage : loadImage(cloudSource),
        ]);
    } catch {
        return giveUp();
    }
    if (gl.getParameter(gl.MAX_TEXTURE_SIZE) < Math.max(map.width, clouds.width)) return giveUp();

    const buffer = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([0, 0, 1, 0, 0, 1, 1, 1]), gl.STATIC_DRAW);

    gl.useProgram(program);
    const corner = gl.getAttribLocation(program, 'aCorner');
    gl.enableVertexAttribArray(corner);
    gl.vertexAttribPointer(corner, 2, gl.FLOAT, false, 0, 0);

    gl.activeTexture(gl.TEXTURE0);
    const mapTexture = createTexture(gl, map, true);
    gl.uniform1i(gl.getUniformLocation(program, 'uMap'), 0);
    gl.activeTexture(gl.TEXTURE1);
    if (clouds === map) gl.bindTexture(gl.TEXTURE_2D, mapTexture);
    else createTexture(gl, clouds, true);
    gl.uniform1i(gl.getUniformLocation(program, 'uCloudMap'), 1);

    gl.uniform3f(gl.getUniformLocation(program, 'uCircle'), CIRCLE_X, CIRCLE_Y, CIRCLE_R);
    gl.uniform4f(
        gl.getUniformLocation(program, 'uBox'),
        Math.max(0, CIRCLE_X - CIRCLE_R),
        Math.max(0, CIRCLE_Y - CIRCLE_R),
        Math.min(IMAGE_W, CIRCLE_X + CIRCLE_R),
        Math.min(IMAGE_H, CIRCLE_Y + CIRCLE_R),
    );
    const lonUniform = gl.getUniformLocation(program, 'uLon');
    const cloudLonUniform = gl.getUniformLocation(program, 'uCloudLon');

    gl.enable(gl.BLEND);
    gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
    gl.clearColor(0, 0, 0, 0);

    const duration = Math.max(10, Number(canvas.dataset.globeDuration) || DEFAULT_DURATION)
        * (isMobile ? MOBILE_DURATION_SCALE : 1)
        * 1000;
    let backing = 0;

    const resize = () => {
        const rect = canvas.getBoundingClientRect();
        if (rect.width === 0 || rect.height === 0) return;
        const cover = Math.max(rect.width / IMAGE_W, rect.height / IMAGE_H);
        const pixelRatio = isMobile ? 1 : Math.min(window.devicePixelRatio || 1, 2);
        const scale = Math.min(2, Math.max(1 / IMAGE_W, cover * pixelRatio));
        const width = Math.round(IMAGE_W * scale);
        if (width === backing) return;
        backing = width;
        canvas.width = width;
        canvas.height = Math.round(IMAGE_H * scale);
        gl.viewport(0, 0, canvas.width, canvas.height);
    };

    const setLongitude = (time: number) => {
        const turns = time / duration;
        gl.uniform1f(lonUniform, ((START_LON / 360 + turns) % 1) * TWO_PI);
        gl.uniform1f(cloudLonUniform, ((START_LON / 360 + turns * CLOUD_SPEED) % 1) * TWO_PI);
    };

    let elapsed = 0;
    let last = 0;
    let frame = 0;
    let onScreen = true;
    let contextLost = false;

    const render = (now: number) => {
        frame = requestAnimationFrame(render);
        elapsed += Math.min(now - last, 100);
        last = now;
        gl.clear(gl.COLOR_BUFFER_BIT);
        setLongitude(elapsed);
        gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
    };

    const start = () => {
        if (frame || !onScreen || document.hidden || contextLost) return;
        last = performance.now();
        frame = requestAnimationFrame(render);
    };

    const stop = () => {
        if (!frame) return;
        cancelAnimationFrame(frame);
        frame = 0;
    };

    const sizeObserver = new ResizeObserver(resize);
    sizeObserver.observe(canvas);

    const onContextLost = (event: Event) => {
        event.preventDefault();
        contextLost = true;
        stop();
        stage.dataset.heroStage = '';
        stage.dataset.heroGlobe = 'off';
    };
    canvas.addEventListener('webglcontextlost', onContextLost);

    const observer = new IntersectionObserver(([entry]) => {
        onScreen = entry.isIntersecting;
        onScreen ? start() : stop();
    });
    observer.observe(canvas);

    const onVisibility = () => (document.hidden ? stop() : start());
    document.addEventListener('visibilitychange', onVisibility);

    resize();
    gl.clear(gl.COLOR_BUFFER_BIT);
    setLongitude(0);
    gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
    stage.dataset.heroStage = 'ready';
    start();

    return () => {
        stop();
        observer.disconnect();
        sizeObserver.disconnect();
        canvas.removeEventListener('webglcontextlost', onContextLost);
        document.removeEventListener('visibilitychange', onVisibility);
        stage.dataset.heroStage = '';
    };
}
