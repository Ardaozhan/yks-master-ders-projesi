import {
  AmbientLight, BackSide, BoxGeometry, CanvasTexture, DirectionalLight,
  Group, Mesh, MeshBasicMaterial, MeshStandardMaterial, OrthographicCamera,
  PlaneGeometry, Scene, SRGBColorSpace, TorusGeometry, WebGLRenderer
} from 'three';

const width = 2.08;
const height = 2.98;
const segments = 44;

function pageTexture() {
  const paper = document.createElement('canvas');
  paper.width = 672;
  paper.height = 960;
  const map = new CanvasTexture(paper);
  map.colorSpace = SRGBColorSpace;
  map.anisotropy = 4;
  return map;
}

function printPage(map, page, done) {
  const ctx = map.image.getContext('2d');
  const ink = '#071c43';
  const blue = '#093b9b';
  const orange = '#fb7319';
  const left = page === 'today' || page === 'saved';
  const inset = left ? 44 : 83;
  const edge = left ? 590 : 628;
  function label(text, x, y, size, color = ink, align = 'left', weight = 700) {
    ctx.font = weight + ' ' + size + 'px "Segoe UI", Arial, sans-serif';
    ctx.fillStyle = color;
    ctx.textAlign = align;
    ctx.fillText(text, x, y, edge - inset);
  }
  function line(x, y, w, h, color) {
    ctx.fillStyle = color;
    ctx.fillRect(x, y, w, h);
  }
  ctx.fillStyle = '#fff';
  ctx.fillRect(0, 0, 672, 960);
  const weekly = page === 'saved' || page === 'later';
  label(left ? (weekly ? 'Bu hafta' : 'Bugün') : 'Problemler', inset, 135, 85, blue, 'left', 850);
  line(inset, 181, edge - inset, 6, ink);
  if (left) {
    const rows = [['Soru', weekly ? 110 : 30], ['Video', weekly ? 5 : 1], ['Konu çalışması', weekly ? 7 : 2]];
    rows.forEach(([name, count], i) => {
      const y = 272 + i * 123;
      label(name, inset, y, 46);
      label(String(count), edge, y, 45, blue, 'right');
      line(inset, y + 42, edge - inset, 2, '#c2cada');
    });
    label('TYT Matematik', inset, 702, 44);
    label(weekly ? '80 + 30 soru' : '30 soru', inset, 841, 73, blue);
  } else {
    label('Bugünkü test', inset, 265, 47);
    label(done + ' doğru', inset, 380, 64, blue);
    label((27 - done) + ' yanlış · 3 boş', inset, 458, 46);
    line(inset, 526, edge - inset, 18, '#d6dfea');
    line(inset, 526, (edge - inset) * done / 27, 18, orange);
    label('İşaretlenenlerde', inset, 640, 44);
    label('%' + Math.round(done * 100 / 27), inset, 785, 120, blue, 'left', 850);
    label('YKS MASTER', inset, 888, 34);
  }
  map.needsUpdate = true;
}

// Integrate the tangent of a bending sheet instead of scaling a flat plane.
export function fold(geometry, progress) {
  const coords = geometry.attributes.position;
  const step = width / segments;
  let x = 0;
  let z = 0;
  for (let i = 0; i <= segments; i++) {
    if (i > 0) {
      const u = (i - 0.5) / segments;
      const theta = Math.PI * progress + 0.62 * Math.sin(Math.PI * progress) * (1 - 2 * u);
      x += step * Math.cos(theta);
      z += step * Math.sin(theta);
    }
    for (const j of [i, i + segments + 1]) {
      coords.setX(j, x);
      coords.setZ(j, z + 0.022);
    }
  }
  coords.needsUpdate = true;
  geometry.computeVertexNormals();
  geometry.computeBoundingSphere();
}

export function createAgenda(stage) {
  const renderer = new WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
  const canvas = renderer.domElement;
  canvas.setAttribute('aria-hidden', 'true');
  const scene = new Scene();
  const camera = new OrthographicCamera(-2.52, 2.52, 1.97, -1.97, 0.1, 30);
  camera.position.set(0, 0, 9);
  const book = new Group();
  book.rotation.set(-0.16, -0.055, -0.06);
  scene.add(book, new AmbientLight(0xffffff, 2.2));
  const light = new DirectionalLight(0xfffaff, 1.8);
  light.position.set(-3, 4, 6);
  scene.add(light);

  function mesh(geo, mat, x, y, z) {
    const part = new Mesh(geo, mat);
    part.position.set(x, y, z);
    book.add(part);
    return part;
  }
  function solid(w, h, depth, color, x, y, z) {
    return mesh(new BoxGeometry(w, h, depth), new MeshStandardMaterial({ color }), x, y, z);
  }
  solid(4.34, 3.15, .065, '#08368d', 0, -.025, -.16);
  solid(.21,.54,.02,'#ff7518',1.53,-1.46,-.135);
  for (const side of [-1,1]) {
    for (let k = 0; k < 5; k++) {
      solid(width+.015, height+.01, .023, k % 2 ? '#bcc8df' : '#e6ecf8', side * width / 2, -.005*k, -.019-k*.024);
    }
  }
  const pages = Object.fromEntries(['today','saved','later','pending'].map(name => [name, pageTexture()]));
  const ink = map => new MeshBasicMaterial({map});
  mesh(new PlaneGeometry(width, height), ink(pages.today), -width/2, 0, 0);
  mesh(new PlaneGeometry(width, height), ink(pages.later), width/2, 0, 0);
  const front = new PlaneGeometry(width, height, segments, 1);
  const back = front.clone();
  const uv = back.attributes.uv;
  for (let i = 0; i < uv.count; i++) uv.setX(i, 1 - uv.getX(i));
  const frontMat = ink(pages.pending);
  const backMat = new MeshBasicMaterial({map:pages.saved, side:BackSide});
  mesh(front, frontMat, 0, 0, 0);
  mesh(back, backMat, 0, 0, 0);
  for (let i = 0; i < 12; i++) {
    const ring = mesh(new TorusGeometry(.112,.018,8,36), new MeshStandardMaterial({
      color:0x344668, roughness:.3, metalness:.32
    }),0,1.32-i*.24, .015);
    ring.rotation.x = Math.PI/2;
  }

  let frame = 0;
  let value = 0;
  let previous;
  let disposed = false;
  function draw() {
    fold(front, value);
    fold(back, value);
    const amount = 1 - .22 * Math.sin(Math.PI * value);
    frontMat.color.setScalar(amount);
    backMat.color.setScalar(amount);
    try {
      renderer.render(scene, camera);
    } catch {
      dispose();
    }
  }
  function resize() {
    if (disposed) return;
    const w = Math.min(1440, Math.max(1, Math.round(stage.clientWidth * Math.min(window.devicePixelRatio || 1, 2))));
    renderer.setSize(w, Math.round(w/1.28), false);
    draw();
  }
  const observer = new ResizeObserver(resize);
  function dispose() {
    if (disposed) return;
    disposed = true;
    cancelAnimationFrame(frame);
    observer.disconnect();
    stage.classList.remove('has-book');
    canvas.remove();
    book.children.forEach(part => {
      part.geometry.dispose();
      part.material.dispose();
    });
    Object.values(pages).forEach(map => map.dispose());
    renderer.dispose();
  }
  canvas.addEventListener('webglcontextlost', dispose, {once:true});
  try {
    stage.prepend(canvas);
    observer.observe(stage);
    resize();
    if (!disposed) stage.classList.add('has-book');
  } catch (error) {
    dispose();
    throw error;
  }
  return {
    dispose,
    show(done, weekly) {
      if (disposed) return;
      if (previous !== done) {
        for (const [name, map] of Object.entries(pages)) printPage(map, name, done);
        previous = done;
      }
      cancelAnimationFrame(frame);
      const from = value;
      const target = weekly ? 1 : 0;
      if (from === target) { draw(); return; }
      const start = performance.now();
      function tick(now) {
        const t = Math.min(1, (now-start)/730);
        value = from + (target-from) * (.5-.5*Math.cos(t*Math.PI));
        draw();
        if (!disposed && t < 1) frame = requestAnimationFrame(tick);
      }
      frame = requestAnimationFrame(tick);
    }
  };
}
