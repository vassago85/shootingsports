<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title')</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=IBM+Plex+Sans:wght@400;600&family=Saira+Condensed:wght@600;700&display=swap" rel="stylesheet">
<style>
  :root {
    --forest: #0E3328;
    --lime: #C5E07A;
    --ink: #10251F;
    --page: #F7F8F5;
    --card: #FFFFFF;
    --rule: #DCE3DE;
    --muted: #52655E;
    --control: #C6CCC9;
    --link: #245D3F;
    --display: "Saira Condensed", "Arial Narrow", sans-serif;
    --body: "IBM Plex Sans", system-ui, sans-serif;
    --mono: "IBM Plex Mono", ui-monospace, Menlo, monospace;
  }
  * { box-sizing: border-box; }
  html, body { margin: 0; height: 100%; background: #071610; color: var(--ink); font-family: var(--body); }
  button { font: inherit; }
  .deck { height: 100%; }
  .slide {
    display: none;
    height: 100%;
    padding: 56px 72px 88px;
    background: var(--page);
    color: var(--ink);
    flex-direction: column;
  }
  .slide.is-active { display: flex; }
  .slide--forest { background: var(--forest); color: #fff; }
  .eyebrow {
    margin: 0 0 14px;
    font-family: var(--mono);
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--link);
  }
  .slide--forest .eyebrow { color: var(--lime); }
  h1 {
    margin: 0;
    font-family: var(--display);
    font-weight: 700;
    font-size: clamp(52px, 7vw, 84px);
    line-height: 0.92;
    letter-spacing: 0.01em;
    text-transform: uppercase;
  }
  h2 {
    margin: 0;
    font-family: var(--display);
    font-weight: 700;
    font-size: clamp(36px, 4.4vw, 52px);
    line-height: 0.95;
    text-transform: uppercase;
  }
  .lede {
    max-width: 40rem;
    margin: 22px 0 0;
    font-size: 22px;
    line-height: 1.45;
    color: var(--muted);
  }
  .slide--forest .lede { color: var(--control); }
  .logo { height: 36px; width: auto; align-self: flex-start; flex-shrink: 0; }
  .top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 28px;
  }
  .grow { flex: 1; display: flex; flex-direction: column; justify-content: center; }
  .title-block { max-width: none; }
  .title-block h1 { max-width: 14em; text-wrap: balance; }
  .grid { display: grid; gap: 16px; margin-top: 32px; }
  .grid-3 { grid-template-columns: repeat(3, 1fr); }
  .grid-2 { grid-template-columns: 1.1fr 0.9fr; align-items: start; }
  .cards-4 { grid-template-columns: 1fr 1fr; }
  .cards-6 { grid-template-columns: repeat(3, 1fr); }
  .card {
    background: var(--card);
    border: 1px solid var(--rule);
    border-radius: 12px;
    padding: 22px 22px 20px;
  }
  .card h3 {
    margin: 0 0 8px;
    font-family: var(--display);
    font-size: 26px;
    font-weight: 700;
    letter-spacing: 0.02em;
    text-transform: uppercase;
  }
  .card p, .step p, li { margin: 0; font-size: 17px; line-height: 1.45; color: var(--muted); }
  .num {
    display: block;
    margin-bottom: 10px;
    font-family: var(--mono);
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.12em;
    color: var(--link);
  }
  .facts { display: flex; flex-direction: column; gap: 14px; margin-top: 8px; }
  .fact {
    display: grid;
    grid-template-columns: 112px 1fr;
    gap: 16px;
    align-items: baseline;
    padding-bottom: 14px;
    border-bottom: 1px solid var(--rule);
  }
  .fact:last-child { border-bottom: 0; }
  .fact span {
    font-family: var(--mono);
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--link);
  }
  .fact p { margin: 0; font-size: 20px; line-height: 1.35; color: var(--ink); }
  ol.steps {
    list-style: none;
    margin: 28px 0 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
  }
  .step {
    background: var(--card);
    border-radius: 12px;
    padding: 24px;
    border-top: 4px solid var(--lime);
  }
  .step h3 {
    margin: 8px 0 10px;
    font-family: var(--display);
    font-size: 32px;
    text-transform: uppercase;
  }
  .price {
    margin-top: 28px;
    display: flex;
    align-items: flex-end;
    gap: 18px;
  }
  .price b {
    font-family: var(--display);
    font-size: 92px;
    font-weight: 700;
    line-height: 0.85;
    letter-spacing: -0.02em;
  }
  .price span { font-size: 22px; color: var(--control); padding-bottom: 8px; }
  .includes {
    margin: 28px 0 0;
    padding: 0;
    list-style: none;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px 28px;
    max-width: 720px;
  }
  .includes li {
    color: #fff;
    font-size: 18px;
    padding-left: 18px;
    position: relative;
  }
  .includes li::before {
    content: "";
    position: absolute;
    left: 0;
    top: 0.55em;
    width: 8px;
    height: 8px;
    border-radius: 99px;
    background: var(--lime);
  }
  .fine {
    margin: 28px 0 0;
    font-size: 18px;
    line-height: 1.45;
    color: var(--control);
    max-width: 44rem;
  }
  .fine a { color: var(--lime); }
  .url { margin-top: auto; font-family: var(--mono); font-size: 16px; letter-spacing: 0.04em; }
  .url a, .pair a {
    font-family: var(--mono);
    font-size: 16px;
    color: var(--lime);
    text-decoration: none;
  }
  .pair { display: flex; flex-wrap: wrap; gap: 12px 28px; margin-top: auto; }
  .chrome {
    position: fixed;
    left: 0; right: 0; bottom: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 24px 18px;
    color: var(--control);
    font-family: var(--mono);
    font-size: 13px;
    pointer-events: none;
  }
  .chrome button, .dots { pointer-events: auto; }
  .nav-btn {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    border: 1px solid rgba(255,255,255,0.2);
    background: rgba(14, 51, 40, 0.72);
    color: #fff;
    cursor: pointer;
  }
  .nav-btn:focus-visible { outline: 2px solid var(--lime); outline-offset: 2px; }
  .dots { display: flex; gap: 8px; align-items: center; }
  .dots button {
    width: 8px;
    height: 8px;
    padding: 0;
    border: 0;
    border-radius: 99px;
    background: rgba(255,255,255,0.35);
    cursor: pointer;
  }
  .dots button[aria-current="true"] { background: var(--lime); width: 22px; }
  @media print {
    html, body, .deck { height: auto; background: #fff; }
    .slide { display: flex !important; height: 100vh; break-after: page; page-break-after: always; }
    .slide--scroll { height: auto !important; min-height: 100vh; }
    .legal { overflow: visible !important; }
    .chrome, .notes { display: none !important; }
  }
  .shots {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-top: 16px;
    min-height: 0;
    min-width: 0;
    flex: 1;
  }
  .shots figure { margin: 0; min-height: 0; min-width: 0; display: flex; flex-direction: column; }
  .shots img {
    width: 100%;
    height: 100%;
    max-height: 420px;
    object-fit: cover;
    object-position: top center;
    border-radius: 12px;
    border: 1px solid var(--rule);
    background: var(--card);
  }
  .shots figcaption {
    margin-top: 8px;
    font-family: var(--mono);
    font-size: 12px;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--muted);
  }
  .slide--scroll { min-height: 0; }
  .legal {
    margin-top: 8px;
    overflow: auto;
    flex: 1;
    min-height: 0;
    padding-right: 12px;
  }
  .legal h2 {
    margin: 16px 0 6px;
    font-family: var(--display);
    font-size: 22px;
    line-height: 1.15;
    text-transform: none;
    letter-spacing: 0;
  }
  .legal p, .legal li { color: var(--ink); font-size: 15px; line-height: 1.45; }
  .legal ul { margin: 0 0 8px; padding-left: 1.2rem; }
  .legal a { color: var(--link); }
  .notes {
    display: none;
    position: fixed;
    left: 24px;
    right: 24px;
    bottom: 76px;
    max-width: 720px;
    padding: 16px 18px;
    background: var(--ink);
    color: #fff;
    border-radius: 12px;
    font-size: 15px;
    line-height: 1.45;
  }
  .notes.is-open { display: block; }
  .notes b {
    display: block;
    margin-bottom: 6px;
    font-family: var(--mono);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--lime);
  }
  /*
   * Mobile overrides. MUST stay at the end of this <style> tag:
   * CSS cascade honours source order when specificity is equal, so
   * any base rule defined after this block would otherwise win at
   * every viewport. That's the trap that was shipping .shots as a
   * 3-column strip of unreadable thumbnails on phones.
   */
  @media (max-width: 900px) {
    /* Let the body scroll on mobile so slides with four cards or
       three screenshots are not clipped by a locked 100vh frame. */
    html, body, .deck { height: auto; }
    .slide {
      padding: 32px 24px 128px;
      height: auto;
      min-height: 100vh;
    }
    .grid-3, .cards-6, ol.steps, .grid-2, .cards-4, .includes, .shots {
      grid-template-columns: 1fr;
    }
    /* Desk screenshots full-width at native proportions, not cropped
       to the top-left of a tiny thumb. */
    .shots img {
      object-fit: contain;
      max-height: none;
      height: auto;
    }
    h1 { font-size: 48px; }
    .price b { font-size: 72px; }
    /* 18 dots never fit on a 390px bar — prev / counter / next is
       enough wayfinding on a phone. */
    .dots { display: none; }
    /* Dark gradient under the fixed chrome so a long slide's bottom
       card does not bleed through the nav row. */
    .chrome {
      padding: 56px 20px 18px;
      color: #fff;
      background: linear-gradient(to top,
        rgba(7, 22, 16, 0.94) 0%,
        rgba(7, 22, 16, 0.82) 55%,
        rgba(7, 22, 16, 0) 100%);
    }
  }
</style>
</head>
<body>
<div class="deck" id="deck">
@yield('slides')
</div>
<div class="notes" id="notes" hidden><b>Notes</b><span id="notes-body"></span></div>
<div class="chrome">
  <button class="nav-btn" type="button" id="prev" aria-label="Previous slide">←</button>
  <div class="dots" id="dots" role="tablist" aria-label="Slides"></div>
  <span id="counter">1</span>
  <button class="nav-btn" type="button" id="next" aria-label="Next slide">→</button>
</div>
<script>
  const slides = Array.from(document.querySelectorAll('.slide'));
  const notes = document.getElementById('notes');
  const notesBody = document.getElementById('notes-body');
  const counter = document.getElementById('counter');
  const dots = document.getElementById('dots');
  let index = 0;
  slides.forEach((_, i) => {
    const dot = document.createElement('button');
    dot.type = 'button';
    dot.setAttribute('aria-label', 'Slide ' + (i + 1));
    dot.addEventListener('click', () => show(i));
    dots.appendChild(dot);
  });
  function show(next) {
    index = (next + slides.length) % slides.length;
    slides.forEach((slide, i) => slide.classList.toggle('is-active', i === index));
    counter.textContent = (index + 1) + ' / ' + slides.length;
    notesBody.textContent = slides[index].dataset.notes || '';
    Array.from(dots.children).forEach((dot, i) => {
      dot.setAttribute('aria-current', i === index ? 'true' : 'false');
    });
  }
  document.getElementById('prev').addEventListener('click', () => show(index - 1));
  document.getElementById('next').addEventListener('click', () => show(index + 1));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowRight' || event.key === 'PageDown' || event.key === ' ') {
      event.preventDefault();
      show(index + 1);
    } else if (event.key === 'ArrowLeft' || event.key === 'PageUp') {
      event.preventDefault();
      show(index - 1);
    } else if (event.key === 'Home') {
      show(0);
    } else if (event.key === 'End') {
      show(slides.length - 1);
    } else if (event.key === 's' || event.key === 'S') {
      const open = notes.classList.toggle('is-open');
      notes.hidden = !open;
    }
  });
  show(0);
</script>
</body>
</html>
