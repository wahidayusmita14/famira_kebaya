(() => {
  // [alamat foto, kata besar, nama]
  const D = window.DATA_galeri_1_1;
  const src = d => d[0];
  // warna latar diambil otomatis dari warna dominan foto
  const tones = {};
  function tone(img) {
    const c = document.createElement('canvas'); c.width = c.height = 40;
    const x = c.getContext('2d'); x.drawImage(img, 0, 0, 40, 40);
    const p = x.getImageData(0, 0, 40, 40).data;
    let r = 0, g = 0, b = 0, n = 0;
    for (let k = 0; k < p.length; k += 4) {
      const max = Math.max(p[k], p[k+1], p[k+2]), min = Math.min(p[k], p[k+1], p[k+2]);
      if (p[k+3] < 200 || min > 215) continue;
      const w = max - min + 4;
      r += p[k] * w; g += p[k+1] * w; b += p[k+2] * w; n += w;
    }
    if (!n) return '#8f4f6f';
    const avg = [r / n, g / n, b / n], k = Math.min(1.6, 130 / Math.max(...avg, 1));
    return `rgb(${avg.map(v => Math.round(v * k))})`;
  }
  // foto yang masih berlatar (bukan transparan) diberi sudut membulat
  function solid(img) {
    const c = document.createElement('canvas'); c.width = c.height = 1;
    const x = c.getContext('2d'); x.drawImage(img, 0, 0, 1, 1, 0, 0, 1, 1);
    return x.getImageData(0, 0, 1, 1).data[3] > 250;
  }
  const root = document.getElementById('gk'), q = s => root.querySelector(s);
  const stage = q('.gk__stage'), word = q('.gk__word'), thumb = q('.gk__thumb'), strip = q('.gk__strip'), dots = q('.gk__dots');
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  let fig = q('.gk__fig'), i = 0, timer, seen = false, hold = false;
  const ease = 'cubic-bezier(.76,0,.24,1)';
  const anim = (el, frames, ms) => el.animate(frames, {duration: calm ? 1 : ms, easing: ease, fill: 'backwards'});

  D.forEach((d, n) => {
    const im = new Image(); im.alt = '';
    im.onload = () => {
      tones[n] = [tone(im), solid(im)];
      if (n === i) dress();
    };
    im.src = src(d); strip.append(im);
    const b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', d[2]);
    b.onclick = () => go(n); dots.append(b);
  });

  function dress() {
    const [warna, berlatar] = tones[i] || ['#8f4f6f', false];
    root.style.setProperty('--bg', warna);
    fig.classList.toggle('is-solid', berlatar);
  }

  function paint() {
    const d = D[i];
    dress();
    word.textContent = d[1];
    word.style.fontSize = d[1].length > 7 ? `${Math.min(160 / d[1].length, 23)}vw` : '';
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
