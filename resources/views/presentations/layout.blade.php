@php
    use App\Support\PresentationPricing;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title')</title>
<meta name="description" content="@yield('description', 'ShootingSports sales deck.')">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=IBM+Plex+Sans:wght@400;500;600&family=Saira+Condensed:wght@600;700&display=swap" rel="stylesheet">
<link rel="icon" href="/ShootingSports-media-pack/logos/mark/ShootingSports-mark-mono-green.svg">
<style>
  :root {
    --forest: #0E3328;
    --forest-ink: #0A2419;
    --lime: #C5E07A;
    --ink: #10251F;
    --page: #F7F8F5;
    --card: #FFFFFF;
    --rule: #DCE3DE;
    --muted: #52655E;
    --control: #C6CCC9;
    --link: #245D3F;
    --warn: #B55E2A;
    --display: "Saira Condensed", "Arial Narrow", sans-serif;
    --body: "IBM Plex Sans", system-ui, sans-serif;
    --mono: "IBM Plex Mono", ui-monospace, Menlo, monospace;
  }
  * { box-sizing: border-box; }
  html, body { margin: 0; height: 100%; background: #071610; color: var(--ink); font-family: var(--body); }
  button { font: inherit; }

  /*
   * Slide frame. A deck is a stack of full-viewport sections; only
   * .is-active is displayed at a time. On narrow screens the frame
   * unlocks and content scrolls instead of being clipped.
   */
  .deck { height: 100%; }
  .slide {
    display: none;
    height: 100%;
    padding: 56px 72px 100px;
    background: var(--page);
    color: var(--ink);
    flex-direction: column;
  }
  .slide.is-active { display: flex; }
  .slide--forest { background: var(--forest); color: #fff; }
  .slide--split {
    background: linear-gradient(90deg, var(--forest) 0 46%, var(--page) 46% 100%);
    color: #fff;
  }
  .slide--split .split-right { color: var(--ink); }

  /*
   * Typography. Display runs Saira Condensed for impact; body and
   * eyebrow run the Plex family so a long slide still reads as text,
   * not graphics.
   */
  .eyebrow {
    margin: 0 0 14px;
    font-family: var(--mono);
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--link);
  }
  .slide--forest .eyebrow,
  .slide--split .eyebrow { color: var(--lime); }
  h1 {
    margin: 0;
    font-family: var(--display);
    font-weight: 700;
    font-size: clamp(56px, 8vw, 104px);
    line-height: 0.9;
    letter-spacing: 0.005em;
    text-transform: uppercase;
  }
  h2 {
    margin: 0;
    font-family: var(--display);
    font-weight: 700;
    font-size: clamp(36px, 4.6vw, 56px);
    line-height: 0.95;
    text-transform: uppercase;
  }
  .lede {
    max-width: 44rem;
    margin: 22px 0 0;
    font-size: 22px;
    line-height: 1.45;
    color: var(--muted);
  }
  .slide--forest .lede,
  .slide--split .lede { color: var(--control); }
  .fine {
    margin: 28px 0 0;
    font-size: 16px;
    line-height: 1.5;
    color: var(--muted);
    max-width: 48rem;
  }
  .slide--forest .fine { color: var(--control); }
  .fine a { color: var(--link); }
  .slide--forest .fine a { color: var(--lime); }

  /*
   * Layout helpers. .grow consumes remaining vertical space so the
   * hero and closing slides sit with the headline mid-page.
   */
  .grow { flex: 1; display: flex; flex-direction: column; justify-content: center; }
  .top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 28px;
  }
  .logo { height: 32px; width: auto; align-self: flex-start; flex-shrink: 0; }
  .title-block { max-width: none; }
  .title-block h1 { max-width: 14em; text-wrap: balance; }
  .url { margin-top: auto; font-family: var(--mono); font-size: 16px; letter-spacing: 0.04em; }
  .url a, .pair a {
    font-family: var(--mono);
    font-size: 16px;
    color: var(--lime);
    text-decoration: none;
    border-bottom: 1px solid rgba(197, 224, 122, 0.4);
    padding-bottom: 2px;
  }
  .pair { display: flex; flex-wrap: wrap; gap: 14px 28px; margin-top: auto; }
  .pair a + a { border-bottom-color: rgba(197, 224, 122, 0.25); }

  /* Headline-price blocks used on pricing slides. */
  .price { margin-top: 28px; display: flex; align-items: flex-end; gap: 18px; }
  .price b {
    font-family: var(--display);
    font-size: clamp(72px, 10vw, 112px);
    font-weight: 700;
    line-height: 0.85;
    letter-spacing: -0.02em;
  }
  .price span { font-size: 22px; color: var(--control); padding-bottom: 10px; }
  .slide:not(.slide--forest) .price span { color: var(--muted); }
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
  .slide:not(.slide--forest) .includes li { color: var(--ink); }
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

  /* Card grids. Used for feature lists, steps, before/after. */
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
  .slide--forest .card,
  .slide--split .card {
    background: rgba(255, 255, 255, 0.04);
    border-color: rgba(197, 224, 122, 0.22);
    color: #fff;
  }
  .slide--forest .card p,
  .slide--split .card p { color: var(--control); }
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
  .slide--forest .num,
  .slide--split .num { color: var(--lime); }

  /* "Facts" rails used on explainer slides. */
  .facts { display: flex; flex-direction: column; gap: 14px; margin-top: 8px; }
  .fact {
    display: grid;
    grid-template-columns: 112px 1fr;
    gap: 16px;
    align-items: baseline;
    padding-bottom: 14px;
    border-bottom: 1px solid var(--rule);
  }
  .slide--forest .fact,
  .slide--split .fact { border-bottom-color: rgba(255,255,255,0.12); }
  .fact:last-child { border-bottom: 0; }
  .fact span {
    font-family: var(--mono);
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--link);
  }
  .slide--forest .fact span,
  .slide--split .fact span { color: var(--lime); }
  .fact p { margin: 0; font-size: 20px; line-height: 1.35; color: var(--ink); }
  .slide--forest .fact p,
  .slide--split .fact p { color: #fff; }

  /*
   * Icon sizing. One SVG set with three sizes so cards feel the same
   * on every slide: a 32px lead icon on a feature card, a 28px node
   * icon on a flow diagram, a 1em glyph for inline body text.
   */
  .ss-icon { color: currentColor; stroke-width: 1.6; }
  .ss-icon--card {
    display: block;
    width: 34px;
    height: 34px;
    margin-bottom: 14px;
    color: var(--link);
  }
  .ss-icon--flow {
    width: 32px;
    height: 32px;
    color: var(--link);
  }
  .ss-icon--inline {
    width: 1.1em;
    height: 1.1em;
    display: inline-block;
    vertical-align: -0.2em;
  }
  .slide--forest .ss-icon--card,
  .slide--forest .ss-icon--flow,
  .slide--split .ss-icon--card,
  .slide--split .ss-icon--flow { color: var(--lime); }

  /*
   * Vertical payment-flow diagram. Three cards connected by down
   * arrows. Collapses the cards' internal grid on mobile for a
   * natural scroll.
   */
  .flow {
    margin-top: 28px;
    max-width: 560px;
    display: grid;
    gap: 10px;
    grid-auto-rows: auto;
  }
  .flow-step {
    background: var(--card);
    border: 1px solid var(--rule);
    border-radius: 12px;
    padding: 20px 22px;
    text-align: center;
  }
  .flow-step h3 {
    margin: 10px 0 6px;
    font-family: var(--display);
    font-size: 22px;
    letter-spacing: 0.02em;
    text-transform: uppercase;
  }
  .flow-step p { color: var(--muted); font-size: 15px; }
  .slide--forest .flow-step,
  .slide--split .flow-step {
    background: rgba(255,255,255,0.04);
    border-color: rgba(197,224,122,0.22);
    color: #fff;
  }
  .slide--forest .flow-step p,
  .slide--split .flow-step p { color: var(--control); }
  .flow-arrow {
    display: flex;
    justify-content: center;
    align-items: center;
    color: var(--muted);
    opacity: 0.7;
  }
  .slide--forest .flow-arrow,
  .slide--split .flow-arrow { color: var(--control); }
  .flow-footer {
    margin-top: 16px;
    max-width: 560px;
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    padding-top: 14px;
    border-top: 1px solid var(--rule);
    font-family: var(--mono);
    font-size: 13px;
    color: var(--muted);
  }
  .flow-footer b {
    font-family: var(--display);
    font-size: 28px;
    color: var(--link);
  }
  .slide--forest .flow-footer { border-top-color: rgba(255,255,255,0.14); color: var(--control); }
  .slide--forest .flow-footer b { color: var(--lime); }

  /*
   * Slider paired with a numeric input. The range keeps the input's
   * focus ring and value in lockstep so a presenter can drag live.
   */
  .slider-row {
    display: grid;
    grid-template-columns: 1fr 96px;
    gap: 12px;
    align-items: center;
  }
  .slider-row input[type="range"] {
    width: 100%;
    appearance: none;
    height: 4px;
    border-radius: 999px;
    background: var(--rule);
    outline: none;
    cursor: pointer;
  }
  .slider-row input[type="range"]::-webkit-slider-thumb {
    appearance: none;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: var(--link);
    border: 3px solid var(--card);
    box-shadow: 0 0 0 1px var(--link);
    cursor: grab;
  }
  .slider-row input[type="range"]::-webkit-slider-thumb:active { cursor: grabbing; }
  .slider-row input[type="range"]::-moz-range-thumb {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: var(--link);
    border: 3px solid var(--card);
    box-shadow: 0 0 0 1px var(--link);
    cursor: grab;
  }
  .slider-row input[type="number"] { text-align: right; font-variant-numeric: tabular-nums; }

  /* Numbered steps. Used on process diagrams. */
  ol.steps {
    list-style: none;
    margin: 28px 0 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
  }
  ol.steps.steps-4 { grid-template-columns: repeat(4, 1fr); }
  ol.steps.steps-5 { grid-template-columns: repeat(5, 1fr); }
  .step {
    background: var(--card);
    border-radius: 12px;
    padding: 22px;
    border-top: 4px solid var(--lime);
  }
  .step h3 {
    margin: 8px 0 10px;
    font-family: var(--display);
    font-size: 30px;
    text-transform: uppercase;
  }

  /* Horizontal before/after. */
  .duo {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    margin-top: 28px;
  }
  .duo-col {
    background: var(--card);
    border-radius: 12px;
    padding: 24px 24px 22px;
    border: 1px solid var(--rule);
  }
  .duo-col--before { opacity: 0.86; }
  .duo-col h3 {
    margin: 0 0 14px;
    font-family: var(--display);
    font-size: 24px;
    text-transform: uppercase;
    letter-spacing: 0.02em;
  }
  .duo-col ul { margin: 0; padding-left: 1.1rem; display: grid; gap: 6px; }
  .duo-col--before h3 { color: var(--muted); }
  .duo-col--after { border-color: var(--lime); }
  .duo-col--after h3 { color: var(--link); }

  /* Comparison matrix for free / event unlock / club subscription. */
  .compare {
    margin-top: 24px;
    border-collapse: collapse;
    width: 100%;
    font-size: 15px;
  }
  .compare th, .compare td {
    text-align: left;
    padding: 12px 14px;
    border-bottom: 1px solid var(--rule);
    vertical-align: top;
  }
  .compare thead th {
    background: var(--forest);
    color: #fff;
    font-family: var(--mono);
    text-transform: uppercase;
    font-size: 11px;
    letter-spacing: 0.14em;
    font-weight: 600;
  }
  .compare tbody th {
    font-family: var(--body);
    font-weight: 500;
    color: var(--ink);
    font-size: 15px;
  }
  .compare tbody tr:nth-child(odd) { background: #fff; }
  .compare .yes { color: var(--link); font-weight: 600; }
  .compare .no { color: var(--muted); }
  .compare .partial { color: var(--warn); font-weight: 500; }
  .compare .price-row td { font-family: var(--display); font-size: 22px; letter-spacing: 0.02em; }

  /* Per-member / per-participant cost tables. */
  .cost-table {
    margin-top: 16px;
    width: 100%;
    border-collapse: collapse;
    font-size: 16px;
  }
  .cost-table th, .cost-table td {
    padding: 10px 14px;
    border-bottom: 1px solid var(--rule);
  }
  .cost-table thead th {
    text-align: left;
    font-family: var(--mono);
    font-size: 11px;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--muted);
    font-weight: 600;
  }
  .cost-table td:last-child { text-align: right; font-variant-numeric: tabular-nums; font-family: var(--mono); }
  .cost-table thead th:last-child { text-align: right; }

  /* Interactive pricing calculator. */
  .calc {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 28px;
    margin-top: 28px;
    padding: 24px;
    border: 1px solid var(--rule);
    border-radius: 14px;
    background: #fff;
  }
  .calc-inputs { display: grid; gap: 16px; align-content: start; }
  .calc-inputs label { display: grid; gap: 6px; font-size: 14px; color: var(--muted); }
  .calc-inputs label span { font-family: var(--mono); font-size: 11px; letter-spacing: 0.12em; text-transform: uppercase; }
  .calc-inputs input {
    width: 100%;
    padding: 10px 12px;
    font: 16px var(--body);
    border: 1px solid var(--rule);
    border-radius: 8px;
    background: var(--page);
    font-variant-numeric: tabular-nums;
  }
  .calc-inputs input:focus-visible { outline: 2px solid var(--link); outline-offset: 2px; border-color: var(--link); }
  .calc-inputs .calc-reset {
    margin-top: 4px;
    justify-self: start;
    padding: 6px 10px;
    font: 500 12px/1 var(--mono);
    letter-spacing: 0.1em;
    text-transform: uppercase;
    background: transparent;
    border: 1px solid var(--rule);
    border-radius: 6px;
    color: var(--muted);
    cursor: pointer;
  }
  .calc-inputs .calc-reset:hover { color: var(--link); border-color: var(--link); }
  .calc-results { display: grid; gap: 10px; align-content: start; }
  .calc-row {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 16px;
    align-items: baseline;
    padding: 8px 0;
    border-bottom: 1px dashed var(--rule);
  }
  .calc-row:last-child { border-bottom: 0; }
  .calc-row b { font-family: var(--mono); font-size: 15px; font-variant-numeric: tabular-nums; }
  .calc-row.calc-row--headline { padding-top: 14px; }
  .calc-row.calc-row--headline span, .calc-row.calc-row--headline b { color: var(--link); font-weight: 600; }
  .calc-row.calc-row--headline b { font-size: 22px; }
  .calc-note { margin-top: 10px; font-size: 13px; color: var(--muted); line-height: 1.4; grid-column: 1 / -1; }

  /* Real-screenshot strip used on the "On the site today" + Desk slides. */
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
    max-height: 440px;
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

  /* One-big-screenshot variant for the Members / Reports slides. */
  .big-shot {
    margin-top: 20px;
    flex: 1;
    min-height: 0;
    display: grid;
    grid-template-columns: 2.4fr 1fr;
    gap: 20px;
  }
  .big-shot img {
    width: 100%;
    height: 100%;
    max-height: 520px;
    object-fit: cover;
    object-position: top left;
    border-radius: 12px;
    border: 1px solid var(--rule);
    background: var(--card);
  }
  .big-shot .annotations { display: grid; gap: 14px; align-content: start; }
  .big-shot .annotations span {
    display: block;
    font-family: var(--mono);
    font-size: 11px;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--link);
    margin-bottom: 4px;
  }
  .big-shot .annotations p { font-size: 16px; }

  .slide--scroll { min-height: 0; }

  /*
   * Deck chrome. Top bar carries the brand mark and controls that
   * stay out of the way while reading. Bottom bar is prev / dots /
   * counter / next for live presenting.
   */
  .chrome-top {
    position: fixed;
    top: 0; left: 0; right: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 16px;
    pointer-events: none;
    z-index: 10;
  }
  .chrome-top > * { pointer-events: auto; }
  .chrome-brand {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 10px;
    background: rgba(7, 22, 16, 0.65);
    border: 1px solid rgba(255,255,255,0.14);
    border-radius: 999px;
    color: var(--lime);
    font-family: var(--mono);
    font-size: 11px;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    text-decoration: none;
  }
  .chrome-brand img { height: 18px; width: auto; }
  .chrome-controls { display: inline-flex; gap: 6px; }
  .chrome-controls button {
    width: 36px;
    height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(255,255,255,0.14);
    background: rgba(7, 22, 16, 0.65);
    color: #fff;
    border-radius: 10px;
    cursor: pointer;
    padding: 0;
  }
  .chrome-controls button[aria-pressed="true"] { background: var(--lime); color: var(--forest-ink); border-color: var(--lime); }
  .chrome-controls button:focus-visible { outline: 2px solid var(--lime); outline-offset: 2px; }
  .chrome-controls button svg { width: 16px; height: 16px; stroke-width: 1.8; }

  .chrome-bottom {
    position: fixed;
    left: 0; right: 0; bottom: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 20px 16px;
    color: var(--control);
    font-family: var(--mono);
    font-size: 13px;
    pointer-events: none;
    z-index: 10;
  }
  .chrome-bottom > * { pointer-events: auto; }
  .nav-btn {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    border: 1px solid rgba(255,255,255,0.18);
    background: rgba(14, 51, 40, 0.72);
    color: #fff;
    cursor: pointer;
  }
  .nav-btn:focus-visible { outline: 2px solid var(--lime); outline-offset: 2px; }
  .dots { display: flex; gap: 8px; align-items: center; justify-content: center; max-width: 60vw; flex-wrap: wrap; }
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

  .progress {
    position: fixed;
    top: 0; left: 0;
    height: 3px;
    background: var(--lime);
    width: 0;
    transition: width 220ms ease;
    z-index: 20;
  }

  /* Speaker notes. Hidden by default; press 's' or click the control. */
  .notes {
    display: none;
    position: fixed;
    left: 24px;
    right: 24px;
    bottom: 76px;
    max-width: 760px;
    padding: 16px 18px;
    background: var(--ink);
    color: #fff;
    border-radius: 12px;
    font-size: 15px;
    line-height: 1.45;
    z-index: 15;
    box-shadow: 0 16px 40px rgba(0,0,0,0.4);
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
   * Overview grid. Press 'o' or click the grid icon to see every
   * slide at once; click one to jump straight there.
   */
  .overview {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(7, 22, 16, 0.94);
    padding: 72px 28px 28px;
    z-index: 30;
    overflow-y: auto;
  }
  .overview.is-open { display: block; }
  .overview-header {
    max-width: 1200px;
    margin: 0 auto 20px;
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    color: #fff;
    font-family: var(--mono);
    font-size: 12px;
    letter-spacing: 0.14em;
    text-transform: uppercase;
  }
  .overview-grid {
    max-width: 1200px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 14px;
  }
  .overview-card {
    position: relative;
    aspect-ratio: 16 / 10;
    padding: 18px;
    background: var(--page);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 10px;
    font: inherit;
    color: var(--ink);
    text-align: left;
    cursor: pointer;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
  }
  .overview-card.is-forest { background: var(--forest); color: #fff; }
  .overview-card .ov-num {
    font-family: var(--mono);
    font-size: 10px;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: var(--link);
  }
  .overview-card.is-forest .ov-num { color: var(--lime); }
  .overview-card h3 {
    margin: 10px 0 0;
    font-family: var(--display);
    font-size: 20px;
    line-height: 1.02;
    text-transform: uppercase;
  }
  .overview-card .ov-eyebrow {
    font-family: var(--mono);
    font-size: 10px;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 4px;
  }
  .overview-card.is-forest .ov-eyebrow { color: var(--lime); }

  /*
   * Print. Each slide becomes a full page; chrome, notes and overview
   * disappear so a browser "Save as PDF" produces a clean deck.
   */
  @media print {
    html, body, .deck { height: auto; background: #fff; }
    .slide { display: flex !important; height: 100vh; break-after: page; page-break-after: always; }
    .slide--scroll { height: auto !important; min-height: 100vh; }
    .chrome-top, .chrome-bottom, .notes, .overview, .progress { display: none !important; }
    .calc { break-inside: avoid; }
  }

  /*
   * Mobile overrides. MUST stay at the end of this <style> tag so
   * cascade order keeps the phone layout. On mobile the deck unlocks
   * vertical scrolling and cards/calculators stack.
   */
  @media (max-width: 900px) {
    html, body, .deck { height: auto; }
    .slide {
      padding: 68px 22px 128px;
      height: auto;
      min-height: 100vh;
    }
    .slide--split { background: var(--forest); color: #fff; }
    .slide--split .split-right { color: #fff; }
    .grid-3, .cards-6, ol.steps, ol.steps.steps-4, ol.steps.steps-5,
    .grid-2, .cards-4, .includes, .shots, .duo, .calc, .big-shot {
      grid-template-columns: 1fr;
    }
    .shots img { object-fit: contain; max-height: none; height: auto; }
    .big-shot img { max-height: none; height: auto; object-fit: contain; }
    h1 { font-size: 48px; }
    .price b { font-size: 72px; }
    .dots { display: none; }
    .chrome-controls button[data-ctrl="fullscreen"] { display: none; }
    .chrome-bottom {
      padding: 64px 18px 18px;
      color: #fff;
      background: linear-gradient(to top,
        rgba(7, 22, 16, 0.94) 0%,
        rgba(7, 22, 16, 0.82) 55%,
        rgba(7, 22, 16, 0) 100%);
    }
    .compare { font-size: 13px; }
    .compare th, .compare td { padding: 8px 10px; }
  }
</style>
</head>
<body>
<div class="progress" id="progress" aria-hidden="true"></div>

<div class="chrome-top">
  <a class="chrome-brand" href="{{ route('home') }}" title="Back to shootingsports.co.za">
    <img src="/ShootingSports-media-pack/logos/mark/ShootingSports-mark-mono-white.svg" alt="">
    shootingsports.co.za
  </a>
  <div class="chrome-controls" role="group" aria-label="Deck controls">
    <button type="button" data-ctrl="overview" aria-label="Slide overview" title="Overview (O)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
    </button>
    <button type="button" data-ctrl="notes" aria-label="Speaker notes" title="Speaker notes (S)" aria-pressed="false">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 5h16M4 10h12M4 15h16M4 20h8"/></svg>
    </button>
    <button type="button" data-ctrl="fullscreen" aria-label="Full screen" title="Full screen (F)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
    </button>
  </div>
</div>

<div class="deck" id="deck">
@yield('slides')
</div>

<div class="notes" id="notes" hidden><b>Speaker notes</b><span id="notes-body"></span></div>

<div class="overview" id="overview" hidden aria-hidden="true">
  <div class="overview-header">
    <span>Overview</span>
    <span id="overview-count"></span>
  </div>
  <div class="overview-grid" id="overview-grid" role="list"></div>
</div>

<div class="chrome-bottom">
  <button class="nav-btn" type="button" id="prev" aria-label="Previous slide">←</button>
  <div class="dots" id="dots" role="tablist" aria-label="Slides"></div>
  <span id="counter" aria-live="polite">1</span>
  <button class="nav-btn" type="button" id="next" aria-label="Next slide">→</button>
</div>

<script>
  /*
   * Presentation runtime. Vanilla JS — no frameworks — so the deck
   * can be opened as a standalone page, printed, or exported to PDF
   * without any build step. See app/Support/PresentationPricing.php
   * for the one source of truth the calculators read from.
   */
  (function () {
    const slides = Array.from(document.querySelectorAll('.slide'));
    const total = slides.length;
    if (!total) return;

    const notes = document.getElementById('notes');
    const notesBody = document.getElementById('notes-body');
    const counter = document.getElementById('counter');
    const dots = document.getElementById('dots');
    const progress = document.getElementById('progress');
    const overview = document.getElementById('overview');
    const overviewGrid = document.getElementById('overview-grid');
    const overviewCount = document.getElementById('overview-count');

    // Populate bottom dots.
    slides.forEach((_, i) => {
      const dot = document.createElement('button');
      dot.type = 'button';
      dot.setAttribute('aria-label', 'Slide ' + (i + 1));
      dot.addEventListener('click', () => show(i, true));
      dots.appendChild(dot);
    });

    // Populate overview grid with a title scraped from each slide.
    slides.forEach((slide, i) => {
      const heading = slide.querySelector('h1, h2');
      const eyebrow = slide.querySelector('.eyebrow');
      const card = document.createElement('button');
      card.className = 'overview-card' + (slide.classList.contains('slide--forest') ? ' is-forest' : '');
      card.type = 'button';
      card.setAttribute('role', 'listitem');
      card.addEventListener('click', () => { closeOverview(); show(i, true); });
      card.innerHTML =
        (eyebrow ? '<span class="ov-eyebrow">' + eyebrow.textContent + '</span>' : '')
        + '<span class="ov-num">' + String(i + 1).padStart(2, '0') + ' / ' + String(total).padStart(2, '0') + '</span>'
        + (heading ? '<h3>' + heading.textContent + '</h3>' : '');
      overviewGrid.appendChild(card);
    });
    overviewCount.textContent = total + ' slides';

    let index = 0;

    function show(next, push) {
      index = (next + total) % total;
      slides.forEach((slide, i) => slide.classList.toggle('is-active', i === index));
      counter.textContent = (index + 1) + ' / ' + total;
      notesBody.textContent = slides[index].dataset.notes || '';
      Array.from(dots.children).forEach((dot, i) => dot.setAttribute('aria-current', i === index ? 'true' : 'false'));
      if (progress) progress.style.width = ((index + 1) / total * 100) + '%';
      if (push) {
        const hash = '#s' + (index + 1);
        if (location.hash !== hash) history.pushState(null, '', hash);
      }
      window.scrollTo(0, 0);
    }

    function openOverview() {
      overview.hidden = false;
      overview.classList.add('is-open');
      overview.setAttribute('aria-hidden', 'false');
    }
    function closeOverview() {
      overview.classList.remove('is-open');
      overview.setAttribute('aria-hidden', 'true');
      overview.hidden = true;
    }
    function toggleOverview() { overview.classList.contains('is-open') ? closeOverview() : openOverview(); }
    function toggleNotes() {
      const open = notes.classList.toggle('is-open');
      notes.hidden = !open;
      document.querySelector('[data-ctrl="notes"]').setAttribute('aria-pressed', open ? 'true' : 'false');
    }
    function toggleFullscreen() {
      if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen?.();
      } else {
        document.exitFullscreen?.();
      }
    }

    // Wire chrome.
    document.getElementById('prev').addEventListener('click', () => show(index - 1, true));
    document.getElementById('next').addEventListener('click', () => show(index + 1, true));
    document.querySelector('[data-ctrl="overview"]').addEventListener('click', toggleOverview);
    document.querySelector('[data-ctrl="notes"]').addEventListener('click', toggleNotes);
    document.querySelector('[data-ctrl="fullscreen"]').addEventListener('click', toggleFullscreen);

    // Keyboard. Avoid hijacking keys while a text/number input is
    // focused — the calculator inputs need Space, arrow keys, etc.
    document.addEventListener('keydown', (event) => {
      const tag = event.target.tagName;
      if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;

      if (event.key === 'Escape') {
        if (overview.classList.contains('is-open')) { event.preventDefault(); closeOverview(); return; }
        if (document.fullscreenElement) { event.preventDefault(); document.exitFullscreen?.(); return; }
        if (notes.classList.contains('is-open')) { event.preventDefault(); toggleNotes(); return; }
      }
      if (event.key === 'ArrowRight' || event.key === 'PageDown' || event.key === ' ') {
        event.preventDefault(); show(index + 1, true);
      } else if (event.key === 'ArrowLeft' || event.key === 'PageUp') {
        event.preventDefault(); show(index - 1, true);
      } else if (event.key === 'Home') {
        event.preventDefault(); show(0, true);
      } else if (event.key === 'End') {
        event.preventDefault(); show(total - 1, true);
      } else if (event.key === 's' || event.key === 'S') {
        event.preventDefault(); toggleNotes();
      } else if (event.key === 'o' || event.key === 'O') {
        event.preventDefault(); toggleOverview();
      } else if (event.key === 'f' || event.key === 'F') {
        event.preventDefault(); toggleFullscreen();
      }
    });

    // Hash → slide (direct links / back button).
    function fromHash() {
      const match = (location.hash || '').match(/^#s(\d+)$/);
      if (match) {
        const n = parseInt(match[1], 10) - 1;
        if (n >= 0 && n < total) { show(n, false); return; }
      }
      show(0, false);
    }
    window.addEventListener('popstate', fromHash);
    fromHash();

    // Expose pricing so the calculator partials can read one
    // source of truth injected from the server.
    window.SSPricing = @json(PresentationPricing::jsConfig());
  })();

  /*
   * Interactive calculators. Each root is a .calc element with
   * data-calc="club" or data-calc="event" and data-field="..."
   * inputs/outputs inside. Math uses window.SSPricing so a config
   * change in PHP is reflected without touching this file.
   */
  (function () {
    const fmtRand = (n) => 'R' + (Math.round(n * 100) / 100).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, '\u00A0');
    const fmtPct = (n) => (Math.round(n * 100) / 100).toFixed(2) + '%';
    const num = (el) => {
      const v = parseFloat(el.value);
      return isFinite(v) && v >= 0 ? v : 0;
    };

    function paystackFeeOn(rand) {
      if (rand <= 0) return 0;
      return rand * (window.SSPricing.paystackPercent / 100) + window.SSPricing.paystackFlatRand;
    }

    function recalcClub(root) {
      const members = num(root.querySelector('[data-field="members"]'));
      const memberFee = num(root.querySelector('[data-field="memberFee"]'));
      const matches = num(root.querySelector('[data-field="matches"]'));
      const entries = num(root.querySelector('[data-field="entries"]'));
      const entryFee = num(root.querySelector('[data-field="entryFee"]'));

      const annualSubscription = window.SSPricing.clubMonthlyRand * 12;
      const membershipRevenue = members * memberFee;
      const matchRevenue = matches * entries * entryFee;
      const totalRevenue = membershipRevenue + matchRevenue;

      const paymentCount = members + (matches * entries);
      const avgPayment = paymentCount > 0 ? totalRevenue / paymentCount : 0;
      const paystackPerPayment = avgPayment > 0 ? paystackFeeOn(avgPayment) : 0;
      const paystackTotal = paymentCount > 0 ? paystackPerPayment * paymentCount : 0;

      const platformCommission = totalRevenue * (window.SSPricing.platformCommissionPercent / 100);
      const totalCosts = annualSubscription + paystackTotal + platformCommission;
      const remaining = totalRevenue - totalCosts;
      const perMember = members > 0 ? window.SSPricing.clubMonthlyRand / members : 0;

      const out = (field, value) => {
        const el = root.querySelector('[data-out="' + field + '"]');
        if (el) el.textContent = value;
      };
      out('membershipRevenue', fmtRand(membershipRevenue));
      out('matchRevenue', fmtRand(matchRevenue));
      out('totalRevenue', fmtRand(totalRevenue));
      out('subscription', fmtRand(annualSubscription));
      out('commission', fmtRand(platformCommission));
      out('paystack', fmtRand(paystackTotal));
      out('totalCosts', fmtRand(totalCosts));
      out('remaining', fmtRand(remaining));
      out('perMember', fmtRand(perMember));
    }

    function recalcEvent(root) {
      const participants = num(root.querySelector('[data-field="participants"]'));
      const entryFee = num(root.querySelector('[data-field="entryFee"]'));

      const unlock = window.SSPricing.eventUnlockRand;
      const totalRevenue = participants * entryFee;
      const perPayment = entryFee > 0 ? paystackFeeOn(entryFee) : 0;
      const paystackTotal = participants > 0 ? perPayment * participants : 0;
      const commission = totalRevenue * (window.SSPricing.platformCommissionPercent / 100);
      const totalCosts = unlock + paystackTotal + commission;
      const remaining = totalRevenue - totalCosts;
      const perParticipant = participants > 0 ? unlock / participants : 0;
      const effectivePct = totalRevenue > 0 ? (totalCosts / totalRevenue) * 100 : 0;
      const unlockPct = totalRevenue > 0 ? (unlock / totalRevenue) * 100 : 0;

      const out = (field, value) => {
        const el = root.querySelector('[data-out="' + field + '"]');
        if (el) el.textContent = value;
      };
      out('totalRevenue', fmtRand(totalRevenue));
      out('unlock', fmtRand(unlock));
      out('commission', fmtRand(commission));
      out('paystack', fmtRand(paystackTotal));
      out('totalCosts', fmtRand(totalCosts));
      out('remaining', fmtRand(remaining));
      out('perParticipant', fmtRand(perParticipant));
      out('effectivePct', fmtPct(effectivePct));
      out('unlockPct', fmtPct(unlockPct));
    }

    document.querySelectorAll('.calc').forEach((root) => {
      const kind = root.getAttribute('data-calc');
      const recalc = kind === 'event' ? recalcEvent : recalcClub;
      const defaults = {};

      root.querySelectorAll('[data-field]').forEach((input) => {
        defaults[input.getAttribute('data-field')] = input.value;
        input.addEventListener('input', () => {
          // If a numeric input has a paired slider, drag the slider
          // to match so the two stay in lockstep.
          const field = input.getAttribute('data-field');
          const slider = root.querySelector('[data-slider-for="' + field + '"]');
          if (slider) slider.value = input.value;
          recalc(root);
        });
      });

      root.querySelectorAll('[data-slider-for]').forEach((slider) => {
        const field = slider.getAttribute('data-slider-for');
        const input = root.querySelector('[data-field="' + field + '"]');
        slider.addEventListener('input', () => {
          if (input) input.value = slider.value;
          recalc(root);
        });
      });

      const reset = root.querySelector('.calc-reset');
      if (reset) {
        reset.addEventListener('click', () => {
          root.querySelectorAll('[data-field]').forEach((input) => {
            const field = input.getAttribute('data-field');
            input.value = defaults[field];
            const slider = root.querySelector('[data-slider-for="' + field + '"]');
            if (slider) slider.value = defaults[field];
          });
          recalc(root);
        });
      }
      recalc(root);
    });
  })();
</script>
</body>
</html>
