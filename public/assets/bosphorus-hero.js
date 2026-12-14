/* Progressive enhancement; no dependencies or modifications to app.js. */
(() => {
  'use strict';
  const hero = document.getElementById('student-hero');
  const home = document.getElementById('page-home');
  if (!hero || !home || !window.IntersectionObserver) return;
  const base = new URL('.', document.currentScript.src);
  const motion = matchMedia('(prefers-reduced-motion: reduce)');
  const connection = navigator.connection;
  const words = {
    tr: ['Videoyu duraklat','Videoyu oynat'], en: ['Pause video','Play video'],
    fa: ['توقف ویدیو','پخش ویدیو'], ar: ['إيقاف الفيديو مؤقتًا','تشغيل الفيديو'],
    ru: ['Приостановить видео','Воспроизвести видео']
  };
  const layer = document.createElement('div');
  layer.className = 'ua-hero-media'; layer.setAttribute('aria-hidden','true');
  const video = document.createElement('video');
  video.muted = true; video.defaultMuted = true; video.loop = true;
  video.playsInline = true; video.preload = 'none'; video.tabIndex = -1;
  video.setAttribute('muted',''); video.setAttribute('playsinline','');
  layer.append(video);
  const button = document.createElement('button');
  button.type = 'button'; button.className = 'ua-hero-motion'; button.hidden = true;
  let visible = false, ready = false, paused = false, failed = false, wanted = false;
  const allowed = () => !motion.matches && !connection?.saveData && !['slow-2g','2g'].includes(connection?.effectiveType);
  const onHome = () => !home.hidden && visible && !document.hidden;
  function label() {
    const pair = words[document.documentElement.lang.split('-')[0]] || words.en;
    const playing = wanted && !video.paused;
    button.textContent = playing ? 'Ⅱ' : '▶';
    button.setAttribute('aria-label',pair[playing ? 0 : 1]);
    button.title = pair[playing ? 0 : 1];
  }
  function sync() {
    wanted = ready && !failed && allowed() && onHome() && !paused;
    button.hidden = !ready || failed || !allowed();
    if (!wanted) {
      video.pause(); if(!allowed() || failed) video.classList.remove('ua-playing'); label(); return;
    }
    if (!video.getAttribute('src')) video.src = new URL('bosphorus-hero.mp4',base).href;
    video.play().catch(() => { if(wanted) { paused = true; wanted = false; label(); } });
    label();
  }
  video.addEventListener('playing',() => { if(wanted) video.classList.add('ua-playing'); else video.pause(); label(); });
  video.addEventListener('pause',label);
  video.addEventListener('error',() => { failed = true; sync(); });
  button.addEventListener('click',() => { paused = wanted || !video.paused; sync(); });
  const poster = new Image();
  poster.onload = () => {
    hero.prepend(layer); hero.append(button); hero.classList.add('ua-video-hero'); ready = true; sync();
  };
  const observer = new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    if(visible && !poster.src) poster.src = new URL('bosphorus-hero.webp',base).href;
    sync();
  },{threshold:0.15});
  observer.observe(hero);
  document.addEventListener('visibilitychange',sync);
  window.addEventListener('hashchange',sync);
  motion.addEventListener?.('change',sync);
  connection?.addEventListener?.('change',sync);
  new MutationObserver(label).observe(document.documentElement,{attributes:true,attributeFilter:['lang']});
})();
