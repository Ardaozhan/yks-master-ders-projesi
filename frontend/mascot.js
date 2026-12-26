import * as T from 'three';
import {RoundedBoxGeometry} from 'three/addons/geometries/RoundedBoxGeometry.js';

import {gazeTarget, eyelid} from './gaze.js';

import { advancePose, guarded, wingPath } from './privacy.js';
export { createAgenda } from './agenda.js';

export function createMascot(canvas) {
  const control = canvas.closest('.login-layout')?.querySelector('.password-control');
  const portrait = Boolean(control);
  const renderer=new T.WebGLRenderer({canvas,alpha:true,antialias:true,powerPreference:'low-power'});

  const scene=new T.Scene();
  const camera=new T.OrthographicCamera(-5.55,5.55,2.775,-2.775,0.1,40);
  camera.position.set(0,0,14);
  if (portrait) {
    camera.left = -2.755;
    camera.right = 2.755;
    camera.updateProjectionMatrix();
  }
  const desk=new T.Group();
  scene.add(desk);
  desk.rotation.x=.195;
  desk.rotation.z=0;
  desk.position.y=-.23;
  const key=new T.DirectionalLight(0xfff9f3,2.05);
  key.position.set(-4,6,10);
  scene.add(key,new T.HemisphereLight(0xf7fbff,0xb5c8ff,1.44));
  const navy=0x0a2148,blue=0x0b46ce,paper=0xfcfdff;
  const material=(color,extra={})=>new T.MeshStandardMaterial({color,roughness:.54,...extra});
  function part(parent,geo,color,x,y,z) {
    const mesh=new T.Mesh(geo,color.isMaterial?color:material(color));
    mesh.position.set(x,y,z);

    parent.add(mesh);
    return mesh;
  }
  function box(parent,w,h,d,c,x,y,z,r=.035) {
    return part(parent,new RoundedBoxGeometry(w,h,d,2,r),c,x,y,z);
  }
  function group(parent,x,y,z,r) {
    const g=new T.Group();
    g.position.set(x,y,z);
    g.rotation.z=r;
    parent.add(g);
    return g;
  }
  function texture(w,h,paint) {
    const c=document.createElement('canvas');
    c.width=w;c.height=h;
    paint(c.getContext('2d'));
    const map=new T.CanvasTexture(c);
    map.anisotropy=4;
    map.colorSpace=T.SRGBColorSpace;
    return new T.MeshBasicMaterial({map});
  }

  const orange=0xff6908,ink=0x06152f,eyes=[];
  const rim=new T.DirectionalLight(0xa2cbff,3.7);
  rim.position.set(5,5,-6);
  scene.add(rim);
  const sphere = new T.SphereGeometry(1,36,24);
  function oval(g,x,y,z,a,b,d,c,r=0) {
    const m=part(g,sphere,c,x,y,z);
    m.scale.set(a,b,d);m.rotation.z=r;
    return m;
  }
  function line(g,points,c,r) {
    const path=new T.CatmullRomCurve3(points.map(v=>new T.Vector3(...v)));
    return part(g,new T.TubeGeometry(path,48,r,12,false),c,0,0,0);
  }
  function pad(g,x,y,z,w,d,strength) {
   const mat=texture(256,256,ctx=>{
     const fade=ctx.createRadialGradient(128,128,0,128,128,128);
     fade.addColorStop(0,'rgba(10,24,73,'+strength+')');fade.addColorStop(1,'rgba(12,30,74,0)');
     ctx.fillStyle=fade;ctx.fillRect(0,0,256,256);
   });
   mat.transparent=true;mat.depthWrite=false;
   const p=part(g,new T.PlaneGeometry(w,d),mat,x,y,z);p.rotation.x=-Math.PI/2;
  }

  // Use one continuous surface for the forehead, eye mask and cheeks.
  // The front meridian of SphereGeometry is at u = 1/4.
  function sculpt(width, height, depth, shape) {
    const geo = new T.SphereGeometry(1, 96, 64);
    const p = geo.attributes.position;
    for (let n = 0; n < p.count; n++) {
      const x = p.getX(n), y = p.getY(n), z = p.getZ(n);
      const scale = shape(x, y, z);
      p.setXYZ(n, x * width * scale, y * height, z * depth * scale);
    }
    geo.computeVertexNormals();
    return geo;
  }

  // A tapered sweep gives each wing a continuous bend from shoulder to tip.
  function wing(points, width, depth) {
    const curve = new T.CatmullRomCurve3(points.map(v => new T.Vector3(...v)));
    const geo = new T.TubeGeometry(curve, 48, 1, 32, false);
    const p = geo.attributes.position;
    for (let i = 0; i <= 48; i++) {
      const t = i / 48;
      const center = curve.getPointAt(t);
      const radius = Math.sin(Math.PI * t) ** .44 * (1.17 - .45 * t);
      for (let j = 0; j <= 32; j++) {
        const point = center.clone();
        const angle = j / 32 * Math.PI * 2;
        point.addScaledVector(geo.normals[i], -Math.cos(angle) * width * radius);
        point.addScaledVector(geo.binormals[i], Math.sin(angle) * depth * radius);
        p.setXYZ(i * 33 + j, point.x, point.y, point.z);
      }
    }
    geo.computeVertexNormals();
    part(bird, geo, coat, 0, 0, 0);
  }

  const stage = group(desk, portrait ? -.04 : -.76, -2.06, 0, 0);
  pad(stage, 0, 0, 0, portrait ? 5.3 : 9, 4.3, .21);
  const bird = group(stage, .04, 0, 0, .015);
  bird.rotation.y = portrait ? .09 : -.26;
  pad(bird, 0, .03, .1, 3.95, 2.75, .68);
  const coat = material(0x082e76, { roughness: .54 });
  const plumage = texture(1024, 512, ctx => {
    ctx.fillStyle = '#082e76';
    ctx.fillRect(0, 0, 1024, 512);
    ctx.fillStyle = '#fffaf2';
    ctx.beginPath();
    ctx.ellipse(256, 351, 154, 211, 0, 0, Math.PI * 2);
    ctx.fill();
  });
  part(bird, sculpt(1.33, 1.35, 1.21, (_, y) => 1 - .21 * y),
    material(0xffffff, { map: plumage.map }), 0, 1.34, 0);
  for (const side of [-1, 1]) {
    const foot = group(bird, side * .734, .24, .777, side * .03);
    foot.rotation.y = side * .18;
    oval(foot, 0, 0, 0, .548, .25, .747, orange);
    for (const toe of [-1, 0, 1]) {
      oval(foot, toe * .256, -.015, .435 - .07 * Math.abs(toe), .245, .172, .368, orange);
    }
    pad(bird, side * .75, .01, .92, 1.73, 2.17, .59);
  }
  // Keep the shoulder fixed and sweep the wing forward before lifting the tip.
  // Only the two vertex buffers change during the gesture.
  function movingWing(side) {
    const rings = 44, edges = 28;
    const geometry = new T.PlaneGeometry(1, 1, edges, rings);
    const p = geometry.attributes.position;
    const normal = geometry.attributes.normal;
    const radial = new T.Vector3();
    const curve = new T.CatmullRomCurve3(wingPath(side, 0).map(v => new T.Vector3(...v)));
    curve.arcLengthDivisions = 60;
    part(bird, geometry, coat, 0, 0, 0).frustumCulled = false;
    return progress => {
      wingPath(side, progress).forEach((point, i) => curve.points[i].fromArray(point));
      curve.updateArcLengths();
      const frame = curve.computeFrenetFrames(rings, false);
      for (let i = 0; i <= rings; i++) {
        const t = i / rings;
        const center = curve.getPointAt(t);
        const radius = Math.sin(Math.PI * t) ** .42 * (.416 + .051 * progress);
        for (let j = 0; j <= edges; j++) {
          const angle = j * Math.PI * 2 / edges;
          const index = i * (edges + 1) + j;
          radial.copy(frame.normals[i]).multiplyScalar(-Math.cos(angle))
            .addScaledVector(frame.binormals[i], Math.sin(angle));
          p.setXYZ(index, center.x + radius * radial.x, center.y + radius * radial.y, center.z + radius * radial.z);
          const slope = .36 * Math.cos(Math.PI * t) / Math.max(.04, Math.sin(Math.PI * t) ** .58);
          radial.addScaledVector(frame.tangents[i], -slope).normalize();
          normal.setXYZ(index, radial.x, radial.y, radial.z);
        }
      }
      p.needsUpdate = normal.needsUpdate = true;
    };
  }
  const arms = portrait ? [movingWing(-1), movingWing(1)] : [];
  if (!portrait) {
    wing([[-.92,1.65,-.09], [-1.41,1.67,.27], [-1.71,1.84,.605],
      [-1.957,1.915,.827], [-2.36,1.989,.74]], .336, .339);
    wing([[.91,1.98,.08], [1.29,1.61,.35], [1.47,1.123,.535],
      [1.497,.826,.746], [1.4,.695,.974]], .442, .331);
  }

  // Ribbed scarf with a rolled edge and a two-stripe knitted end.
  const wool = material(0xff5907, { roughness: .9 });
  const collar = group(bird, 0, 1.682, .112, -.077);
  const knit = new T.TorusGeometry(1.19, .235, 24, 384);
  const stitches = knit.attributes.position;
  for (let j = 0; j < stitches.count; j++) {
    const x = stitches.getX(j), y = stitches.getY(j), z = stitches.getZ(j);
    const relief = .008 * Math.cos(96 * Math.atan2(y, x));
    stitches.setXYZ(j, x * (1 + relief), y * (1 + relief), z * (1.04 + 3 * relief));
  }
  knit.computeVertexNormals();
  const loop = part(collar, knit, wool, 0, 0, 0);
  loop.rotation.x = Math.PI / 2;
  loop.scale.y = .937;
  const tail = group(bird, .578, 1.185, 1.139, .29);
  tail.rotation.x = -.08;
  box(tail, .41, .867, .148, wool, 0, 0, 0, .065);
  for (const offset of [-.245, -.322]) box(tail, .408, .047, .159, paper, 0, offset, 0, .016);
  for (let i = -2; i <= 2; i++) oval(tail, i * .074, -.436, 0, .034, .101, .046, wool);

  const head = group(bird, 0, 2.86, .04, -.082);
  head.rotation.x = -.13;
  const face = texture(2048, 1024, ctx => {
    ctx.fillStyle = '#082e76';
    ctx.fillRect(0, 0, 2048, 1024);
    ctx.translate(512, 512);
    ctx.fillStyle = '#fffcf4';
    ctx.beginPath();
    ctx.moveTo(0, -62);
    ctx.bezierCurveTo(51, -196, 182, -229, 271, -130);
    ctx.bezierCurveTo(342, -53, 359, 28, 367, 102);
    ctx.bezierCurveTo(388, 267, 223, 394, 0, 421);
    ctx.bezierCurveTo(-223, 394, -388, 267, -367, 102);
    ctx.bezierCurveTo(-359, 28, -342, -53, -271, -130);
    ctx.bezierCurveTo(-182, -229, -51, -196, 0, -62);
    ctx.fill();
    for (const side of [-1, 1]) {
      ctx.save();
      ctx.scale(side, 1);
      ctx.translate(218, 84);
      ctx.scale(1, .68);
      const tint = ctx.createRadialGradient(0, 0, 0, 0, 0, 68);
      tint.addColorStop(0, '#ff8e73');
      tint.addColorStop(.55, '#ffa78eb0');
      tint.addColorStop(1, '#ffba9800');
      ctx.fillStyle = tint;
      ctx.fillRect(-69,-69,138,138);
      ctx.fillStyle = '#ed785a';
      for (const [x,y] of [[-23,0],[0,-11],[22,4]]) {
        ctx.beginPath(); ctx.arc(x,y,4,0,Math.PI*2); ctx.fill();
      }
      ctx.restore();
    }
  });
  part(head, sculpt(1.712, 1.467, 1.535, (_,y) => 1 - .087*y + .075*y*y),
    material(0xffffff, { map: face.map, roughness: .67 }), 0, 0, 0);
  const pupil = material(0x030d28, { roughness: .29 });
  const glint = new T.MeshBasicMaterial({color:0xffffff});
  for (const i of [-1,1]) {
    const eye = group(head, i*.635, -.038, 1.455, -.055*i);
    eye.rotation.y = i * .318;
    eyes.push(eye);
    oval(eye, 0, 0, 0, .225, .296, .125, pupil);
    oval(eye, -.058, .098, .112, .062, .069, .026, glint);
    oval(eye, .057, -.072, .12, .026, .027, .012, 0xb7e3ff);
    const brow = oval(head, i*.598, .413, 1.33, .174, .045, .055, ink, -.18*i);
    brow.rotation.y = .32*i;
  }
  function bill(upper) {
    const geometry = new T.SphereGeometry(1,48,28);
    const p = geometry.attributes.position;
    for (let n = 0; n < p.count; n++) {
      const x = p.getX(n), y = p.getY(n), z = p.getZ(n);
      const height = y * ((upper ? y > 0 : y < 0) ? .154 : .026);
      p.setXYZ(n, x * (upper ? .318 : .253) * (1 - .18*z), height + .055*x*x - .057*z, z * .294);
    }
    geometry.computeVertexNormals();
    part(head, geometry, upper ? 0xff8611 : 0xe75207, 0, upper ? -.355 : -.422, upper ? 1.592 : 1.558);
  }
  oval(head, 0, -.398, 1.57, .244, .049, .249, 0x6f2719);
  bill(false);
  bill(true);
  // A pair of cushioned ear cups with a molded hinge and the brand slash.
  const cups = group(head, 0, .07, -.049, 0);
  cups.rotation.x = -.115;
  const arch = Array.from({length:25}, (_,i) => {
    const t = Math.PI * i / 24;
    return [1.836*Math.cos(t), 1.706*Math.sin(t), 0];
  });
  line(cups, arch, orange, .172);
  line(cups, arch.map(([x,y,z]) => [.976*x,.934*y,z+.044]), ink, .111);
  for (const side of [-1,1]) {
    const cup = group(cups, side*1.839, -.142, 0, side*.045);
    cup.rotation.y = -side*.199;
    const shell = (offset,radius,width,color) => {
      const disk = part(cup, new T.CylinderGeometry(radius,radius,width,56),color,side*offset,0,0);
      disk.rotation.z = Math.PI/2;
      disk.scale.z = .923;
    };
    const edge = (offset,radius,thickness,color) => {
      const ring = part(cup,new T.TorusGeometry(radius,thickness,16,56),color,side*offset,0,0);
      ring.rotation.y = Math.PI/2;
      ring.scale.x = .923;
    };
    edge(-.156,.589,.183,ink);
    shell(-.056,.717,.175,ink);
    shell(.085,.699,.18,orange);
    edge(.173,.612,.092,orange);
    shell(.225,.575,.085,0xff8016);
    edge(.262,.47,.019,0xc14308);
    oval(cup,side*.243,0,0,.103,.46,.422,orange);
    box(cup,.047,.402,.088,paper,side*.346,0,0).rotation.x = -.39;
    box(cup,.247,.502,.378,orange,0,.731,0,.09);
    box(cup,.25,.088,.38,ink,0,.852,0,.034);
  }

  if (!portrait) {
    // Pencil, exam books and graduation cap
    const pen=group(bird,-2.095,1.956,.528,.39);
    pen.rotation.x=-.115;
    function shaft(a,b,l,c,y,n=48){return part(pen,new T.CylinderGeometry(a,b,l,n),c,0,y,0)}
    shaft(.215,.215,2.92,0xff8715,0,6);
    shaft(.149,.214,.26,0xffcf8a,1.59,6);
    shaft(.062,.149,.31,0xffcf8a,1.873,6);
    shaft(.012,.064,.195,ink,2.125,6);
    shaft(.213,.213,.384,0x91a2c3,-1.591);
    shaft(.195,.195,.28,0xe84e27,-1.9);
    oval(pen,0,-2.03,0,.195,.052,.195,0xe84e27);
    for(let i=0;i<3;i++)shaft(.226,.226,.032,0xe3e8fa,-1.51-i*.079);
    box(pen,.045,2.76,.012,0xffc245,0,0,.214,.006);

    const books=group(stage,3.36,.02,.08,-.012);
    pad(books,0,0,0,3.97,3.62,.45);
    for(let i=0;i<2;i++){
     const b=group(books,-.1*i,.29+i*.566,0,0);
     b.rotation.y=i?-.23:.19;
     const c=i?0x0a46c7:0xff6410;
     box(b,2.68,.394,1.86,paper,0,0,0,.065);
     for(let k=-1;k<=1;k+=2)box(b,2.83,.089,2.05,c,0,k*.237,0,.045);
     box(b,2.83,.558,.215,c,0,0,.956,.105);
     const label=texture(768,116,ctx=>{
      ctx.fillStyle=i?'#1047c9':'#ff6410';ctx.fillRect(0,0,768,116);
      ctx.fillStyle=i?'#fff':'#0a1a3e';ctx.font='900 91px Segoe UI';ctx.fillText(i?'TYT':'AYT',98,90);
      ctx.fillRect(576,0,12,116);ctx.fillRect(613,0,12,116);
     });
     part(b,new T.PlaneGeometry(2.54,.391),label,0,0,1.064);
     box(b,.256,.042,.51,i?orange:blue,1.39,.023,.245);
    }
    const cap=group(books,.005,1.29,.1,-.065);
    pad(books,0,1.145,0,2.52,2.48,.65);
    cap.rotation.y=.16;
    part(cap,new T.CylinderGeometry(.679,.666,.365,64),navy,0,.04,0);
    const top=box(cap,1.99,.132,1.99,navy,0,.262,0,.052);
    top.rotation.y=.55;
    oval(cap,0,.35,0,.112,.05,.112,orange);
    line(cap,[[0,.352,0],[.535,.364,.22],[1.175,.334,.328],[1.22,.09,.347],[1.22,-.148,.347]],orange,.029);
    oval(cap,1.22,-.16,.347,.067,.071,.067,orange);
    part(cap,new T.CylinderGeometry(.04,.115,.344,24),orange,1.22,-.38,.347);
  }

  const motion = matchMedia('(prefers-reduced-motion: no-preference)');
  const listeners = new AbortController();
  const options = { signal: listeners.signal };
  let inView = true;
  let frame = 0;
  let timer = 0;
  let blinkStart = null;
  let previous = 0;
  let covered = false;
  let pose = 0;
  let lastPose = -1;
  let target = { x: 0, y: 0 };
  let x = 0, y = 0;
  const active = () => inView && !document.hidden && !renderer.getContext().isContextLost();
  function draw(open = 1) {
    if (portrait && lastPose !== pose) {
      for (const move of arms) move(pose);
      lastPose = pose;
      head.rotation.z = -.082 * (1 - pose);
      bird.rotation.y = .09 * (1 - pose);
    }
    const gaze = 1 - pose;
    head.rotation.y = x * .25 * gaze;
    head.rotation.x = -.13 + y * .105 * gaze + .125 * pose;
    for (const eye of eyes) {
      eye.position.x = Math.sign(eye.position.x) * .635 + x * .06;
      eye.position.y = -.032 - y * .056;
      eye.position.z = 1.455 - (Math.abs(eye.position.x) - .635) * .333;
      eye.scale.y = Math.min(open, 1 - .94 * Math.min(1, pose * 2));
    }
    renderer.render(scene, camera);
  }
  function resize() {
    if (!active()) return;
    const width = Math.min(1440, Math.ceil(canvas.clientWidth * Math.min(Math.max(devicePixelRatio, 1.5), 2)));
    if (width) {
      renderer.setSize(width, portrait ? width : Math.ceil(width / 2), false);
      draw();
    }
  }
  function wake() {
    if (!frame && active() && motion.matches) frame = requestAnimationFrame(update);
  }
  function scheduleBlink() {
    clearTimeout(timer);
    if (covered || !motion.matches || !active()) return;
    timer = setTimeout(() => {
      blinkStart = performance.now();
      wake();
    }, 3200 + Math.random() * 2600);
  }
  function update(now) {
    frame = 0;
    if (!motion.matches || !active()) return;
    const delta = Math.min(60, Math.max(0, now - previous));
    const factor = 1 - Math.exp(-delta / 76);
    if (portrait) pose = advancePose(pose, covered, delta);
    previous = now;
    x += (target.x - x) * factor;
    y += (target.y - y) * factor;
    const elapsed = blinkStart === null ? 0 : now - blinkStart;
    draw(eyelid(elapsed));
    if (elapsed >= 200) {
      blinkStart = null;
      scheduleBlink();
    }
    if (pose !== Number(covered) || blinkStart !== null || Math.abs(x - target.x) + Math.abs(y - target.y) > .004) wake();
  }
  function reset() {
    cancelAnimationFrame(frame);
    frame = 0;
    blinkStart = null;
    target = { x: 0, y: 0 };
    x = y = 0;
    covered = portrait && guarded(control, document.activeElement);
    pose = Number(covered);
    resize();
    scheduleBlink();
  }
  if (portrait) {
    const syncGuard = () => {
      const next = guarded(control, document.activeElement);
      if (next === covered) return;
      covered = next;
      blinkStart = null;
      previous = performance.now();
      target = { x: 0, y: 0 };
      if (!motion.matches || !active()) return reset();
      scheduleBlink();
      wake();
    };
    control.addEventListener('focusin', syncGuard, options);
    control.addEventListener('focusout', () => queueMicrotask(syncGuard), options);
    control.addEventListener('click', syncGuard, options);
    window.addEventListener('pageshow', reset, options);
  }
  window.addEventListener('pointermove', event => {
    if (covered || !motion.matches || !active() || event.pointerType === 'touch') return;
    const bounds = canvas.getBoundingClientRect();
    target = gazeTarget(event.clientX - (portrait ? .1 * bounds.width : 0), event.clientY, bounds);
    wake();
  }, options);
  document.documentElement.addEventListener('pointerleave', () => {
    target = { x: 0, y: 0 };
    wake();
  }, options);
  motion.addEventListener('change', reset, options);
  document.addEventListener('visibilitychange', reset, options);
  canvas.addEventListener('webglcontextlost', reset, options);
  canvas.addEventListener('webglcontextrestored', reset, options);
  const visibility = new IntersectionObserver(([entry]) => {
    if (inView === entry.isIntersecting) return;
    inView = entry.isIntersecting;
    reset();
  });
  visibility.observe(canvas);
  const size = new ResizeObserver(resize);
  size.observe(canvas);
  reset();
  window.addEventListener('pagehide', event => {
    if (event.persisted) return;
    listeners.abort();
    visibility.disconnect();
    size.disconnect();
    cancelAnimationFrame(frame);
    clearTimeout(timer);
    scene.traverse(item => {
      item.geometry?.dispose();
      item.material?.map?.dispose();
      item.material?.dispose();
    });
    renderer.dispose();
  }, options);
}
