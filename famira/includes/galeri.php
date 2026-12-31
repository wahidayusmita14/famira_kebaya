<link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet">
<style>
.gk{--bg:#8e1b30;padding:32px 16px 40px;background:color-mix(in srgb,var(--bg) 30%,#fff);transition:background .9s}
.gk h2{margin:0 0 20px;text-align:center;font:400 clamp(30px,5vw,48px)/1.2 'Gabriela',serif;color:var(--primary,#8f4f6f)}
.gk__stage{position:relative;max-width:1200px;height:clamp(440px,56vw,660px);margin:auto;overflow:hidden;border-radius:22px;background:var(--bg);box-shadow:0 30px 60px -20px #0006;transition:background .9s;touch-action:pan-y;isolation:isolate}
.gk__stage::after{content:"";position:absolute;inset:0;z-index:-1;background:radial-gradient(circle at 50% 45%,#fff5,transparent 65%)}
.gk__word{position:absolute;inset:8% 0 auto;text-align:center;font:clamp(84px,23vw,300px)/1.1 Anton,Impact,sans-serif;background:linear-gradient(#fff 35%,#fff1);-webkit-background-clip:text;background-clip:text;color:transparent;white-space:nowrap}
.gk__fig{position:absolute;left:50%;bottom:-3%;height:94%;max-width:92%;object-fit:contain;object-position:bottom;translate:-50% 0;transform-origin:50% 40%;filter:drop-shadow(0 18px 22px #0005);z-index:1}
.gk__info{position:absolute;left:28px;bottom:26px;z-index:2;width:min(250px,42%);color:#fff;text-shadow:0 1px 8px #0009}
.gk__info b{display:block;font:400 24px/1.3 'Gabriela',serif}
.gk__info p{margin:6px 0 12px;font-size:14px;line-height:1.5}
.gk__info a{display:inline-block;padding:8px 18px;border-radius:30px;background:#fff;color:#3a2230;font-size:14px;text-shadow:none}
.gk__thumb{position:absolute;right:28px;bottom:26px;z-index:2;width:112px;height:130px;padding:0;border:2px solid #fff;border-radius:12px;overflow:hidden;background:#fff3;cursor:pointer}
.gk__strip{display:block;height:100%;transition:transform .8s cubic-bezier(.76,0,.24,1)}
.gk__strip img{display:block;width:100%;height:100%;padding:6px;object-fit:contain}
.gk__dots{position:absolute;top:16px;right:20px;z-index:2;display:flex;gap:8px}
.gk__dots button{width:10px;height:10px;padding:0;border:0;border-radius:9px;background:#fff7;cursor:pointer;transition:width .4s}
.gk__dots [aria-current="true"]{width:30px;background:#fff}
.gk :focus-visible{outline:3px solid #fff;outline-offset:3px}
@media(max-width:600px){.gk__fig{bottom:24%;height:70%}.gk__info{left:16px;bottom:16px;width:60%}.gk__info p{display:none}.gk__thumb{right:16px;bottom:16px;width:80px;height:96px}}
</style>
<section class="gk" id="gk" aria-labelledby="galTitle" aria-roledescription="carousel">
  <h2 id="galTitle">Galeri Kebaya</h2>
  <div class="gk__stage">
    <div class="gk__word" aria-hidden="true"></div>
    <img class="gk__fig" alt="">
    <div class="gk__info"><b></b><p></p><a href="koleksi.php">Jelajahi Koleksi</a></div>
    <button type="button" class="gk__thumb" aria-label="Kebaya berikutnya"><span class="gk__strip"></span></button>
    <div class="gk__dots"></div>
  </div>
</section>
<script>
(() => {
  // [file, kata besar, nama, deskripsi, warna latar]
  const D = [
    ['red','MARUN','Kebaya Brokat Marun','Brokat dengan selendang, bros, dan taburan mutiara.','#8e1b30'],
    ['pink','MAWAR','Kebaya Bordir Pink','Bordir bunga, bros mawar, dan lengan bertingkat.','#b96f87'],
    ['navy','DONGKER','Kebaya Payet Dongker','Payet dan rumbai manik dengan potongan asimetris.','#3d4a7a'],
    ['black','HITAM','Kebaya Modern Hitam','Kerah tegak dengan untaian kristal keemasan.','#5c4a3d']
  ];
  const src = d => `../assets/img/galeri/${d[0]}.webp`;
  const root = document.getElementById('gk'), q = s => root.querySelector(s);
  const stage = q('.gk__stage'), word = q('.gk__word'), thumb = q('.gk__thumb'), strip = q('.gk__strip'), dots = q('.gk__dots');
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  let fig = q('.gk__fig'), i = 0, timer, seen = false, hold = false;
  const ease = 'cubic-bezier(.76,0,.24,1)';
  const anim = (el, frames, ms) => el.animate(frames, {duration: calm ? 1 : ms, easing: ease, fill: 'backwards'});

  D.forEach((d, n) => {
    new Image().src = src(d);
    const im = new Image(); im.src = src(d); im.alt = ''; strip.append(im);
    const b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', d[2]);
    b.onclick = () => go(n); dots.append(b);
  });

  function paint() {
    const d = D[i];
    root.style.setProperty('--bg', d[4]);
    word.textContent = d[1];
    fig.src = src(d); fig.alt = d[2];
    q('b').textContent = d[2]; q('p').textContent = d[3];
    strip.style.transform = `translateY(${-100 * ((i + 1) % D.length)}%)`;
    [...dots.children].forEach((b, n) => b.setAttribute('aria-current', n === i));
  }

  function go(n, dir = 1) {
    n = (n + D.length) % D.length;
    if (n === i) return;
    const old = fig, oldWord = word.cloneNode(true), from = thumb.getBoundingClientRect();
    stage.querySelectorAll('.is-out').forEach(e => e.remove());
    old.classList.add('is-out'); oldWord.classList.add('is-out');
    fig = old.cloneNode(); fig.classList.remove('is-out');
    old.after(fig); word.after(oldWord);
    i = n; paint();

    // lama: membesar lalu keluar ke samping
    anim(old, [{transform:'none', opacity:1}, {transform:`translateX(${-90 * dir}%) scale(2.1)`, opacity:0}], 950).onfinish = () => old.remove();
    old.style.opacity = 0;
    // baru: tumbuh dari posisi thumbnail ke tengah
    const to = fig.getBoundingClientRect(), box = stage.getBoundingClientRect();
    const x = dir > 0 ? from.left + from.width / 2 - box.left - box.width / 2 : -box.width / 2;
    anim(fig, [{transform:`translate(${x}px,${box.height * .25}px) scale(${from.height / (to.height || 1)})`, opacity:0}, {opacity:1, offset:.35}, {transform:'none', opacity:1}], 950);
    // judul bergulir vertikal
    anim(oldWord, [{transform:'none'}, {transform:`translateY(${-130 * dir}%)`}], 850).onfinish = () => oldWord.remove();
    oldWord.style.transform = `translateY(${-130 * dir}%)`;
    anim(word, [{transform:`translateY(${130 * dir}%)`}, {transform:'none'}], 850);
    anim(q('.gk__info'), [{opacity:0, transform:'translateY(16px)'}, {opacity:1, transform:'none'}], 700);
    play();
  }

  function play() {
    clearTimeout(timer);
    if (seen && !hold && !calm && !document.hidden) timer = setTimeout(() => go(i + 1), 3000);
  }

  thumb.onclick = () => go(i + 1);
  const info = q('.gk__info');
  [info, thumb, dots].forEach(e => {
    e.addEventListener('pointerenter', () => { hold = true; play(); });
    e.addEventListener('pointerleave', () => { hold = false; play(); });
  });
  root.addEventListener('focusin', e => { if (e.target.matches(':focus-visible')) { hold = true; play(); } });
  root.addEventListener('focusout', () => { hold = false; play(); });
  root.addEventListener('keydown', e => {
    if (e.key === 'ArrowRight') go(i + 1);
    if (e.key === 'ArrowLeft') go(i - 1, -1);
  });
  let sx = null;
  stage.addEventListener('pointerdown', e => sx = e.clientX);
  stage.addEventListener('pointerup', e => {
    const dx = e.clientX - sx;
    if (sx !== null && Math.abs(dx) > 50) go(i + (dx < 0 ? 1 : -1), dx < 0 ? 1 : -1);
    sx = null;
  });
  fig.draggable = false;
  // paralaks halus mengikuti kursor
  stage.addEventListener('pointermove', e => {
    if (calm || e.pointerType !== 'mouse') return;
    const r = stage.getBoundingClientRect(), p = (e.clientX - r.left) / r.width - .5;
    fig.style.marginLeft = `${p * 24}px`; word.style.marginLeft = `${p * -36}px`;
  });
  document.addEventListener('visibilitychange', play);
  new IntersectionObserver(([e]) => { seen = e.isIntersecting; play(); }, {threshold: .4}).observe(stage);
  paint();
})();
</script>
