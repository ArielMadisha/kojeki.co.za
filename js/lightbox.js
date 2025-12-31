// Lightweight lightbox for gallery figures
(function(){
  function build(){
    const overlay = document.createElement('div');
    overlay.id = 'lb-overlay';
    overlay.innerHTML = '<div id="lb-wrap">\n      <button id="lb-close">×</button>\n      <button id="lb-prev" aria-label="Previous">◀</button>\n      <button id="lb-play" aria-label="Play">▶</button>\n      <button id="lb-next" aria-label="Next">▶</button>\n      <img id="lb-img" class="loading" alt="">\n      <div id="lb-cap"></div>\n      <div id="lb-thumbs"></div>\n    </div>';
    document.body.appendChild(overlay);
    overlay.addEventListener('click', (e)=>{ if(e.target.id==='lb-overlay' || e.target.id==='lb-close') hide(); });
    document.addEventListener('keydown', (e)=>{ if(e.key==='Escape') hide(); if(e.key==='ArrowRight') next(); if(e.key==='ArrowLeft') prev(); });
    return overlay;
  }
  let overlay = null;
  let items = [];
  let current = -1;

  function showIndex(i){ if(i < 0 || i >= items.length) return; current = i; const it = items[i]; show(it.full, it.caption, it.placeholder); }

  let autoplay = false;
  let autoplayTimer = null;

  function show(src, caption, placeholder){ if(!overlay) overlay = build();
    const imgEl = document.getElementById('lb-img');
    imgEl.classList.add('loading');
    // show tiny placeholder first for blur-up
    if (placeholder) imgEl.src = placeholder; else imgEl.src = '';
    document.getElementById('lb-cap').textContent = caption||'';
    renderThumbs();
    overlay.style.display = 'flex';
    // preload full image then swap
    const pre = new Image();
    pre.onload = function(){ imgEl.src = src; imgEl.classList.remove('loading'); };
    pre.src = src;
  }
  function hide(){ if(overlay) overlay.style.display='none'; }

  function prev(){ if(items.length===0) return; const i = (current - 1 + items.length) % items.length; showIndex(i); }
  function next(){ if(items.length===0) return; const i = (current + 1) % items.length; showIndex(i); }

  function renderThumbs(){
    if(!overlay) return;
    const thumbs = document.getElementById('lb-thumbs');
    thumbs.innerHTML = '';
    items.forEach((it, i)=>{
      const t = document.createElement('img');
      t.src = it.thumb || it.full;
      t.alt = it.caption || '';
      t.className = (i===current)?'active':'';
      t.addEventListener('click', ()=> showIndex(i));
      thumbs.appendChild(t);
    });
  }

  function toggleAutoplay(){
    autoplay = !autoplay;
    const btn = document.getElementById('lb-play');
    if(autoplay){ btn.textContent = '▐▐'; autoplayTimer = setInterval(next, 3500); } else { btn.textContent = '▶'; clearInterval(autoplayTimer); }
  }

  function init(){
    const figures = Array.from(document.querySelectorAll('.gallery-grid figure, .thumbs figure'));
    items = figures.map(f=>{
      const img = f.querySelector('img');
      const cap = f.querySelector('figcaption');
      return {el:f, full: img.getAttribute('data-full') || img.src, thumb: img.getAttribute('data-thumb') || img.src, placeholder: img.getAttribute('data-placeholder') || '', caption: cap ? cap.textContent : ''};
    });
    items.forEach((it, idx)=>{ it.el.style.cursor='zoom-in'; it.el.addEventListener('click', ()=> showIndex(idx)); });
  }
  // styles (include prev/next)
  const s = document.createElement('style'); s.innerText = '\n#lb-overlay{position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(2,6,23,0.85);z-index:9999}#lb-wrap{position:relative;max-width:95%;max-height:95%;text-align:center}#lb-wrap img{max-width:100%;max-height:80vh;border-radius:8px;display:block;margin:0 auto}#lb-cap{color:#fff;margin-top:8px;text-align:center;font-size:14px}#lb-close,#lb-prev,#lb-next{position:absolute;background:#fff;border-radius:18px;border:0;width:40px;height:40px;font-size:18px;cursor:pointer}#lb-close{right:-10px;top:-10px}#lb-prev{left:8px;top:50%;transform:translateY(-50%)}#lb-next{right:8px;top:50%;transform:translateY(-50%)}@media (max-width:760px){#lb-prev,#lb-next{display:none}}';
  document.head.appendChild(s);

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
  // attach prev/next after DOM ready
  document.addEventListener('click', function(e){ if(e.target && e.target.id==='lb-prev') prev(); if(e.target && e.target.id==='lb-next') next(); if(e.target && e.target.id==='lb-play') toggleAutoplay(); });
})();
