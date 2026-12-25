<?php
require_once __DIR__ . '/auth.php';
requireAuthPage($pdo);
$loggedUsername = htmlspecialchars($_SESSION['username'] ?? 'admin', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Buku Kas Toko Buah</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@600;700&family=Alata&family=Red+Hat+Mono:wght@500&display=swap" rel="stylesheet">
<style>
  :root {
    /* ===== DESIGN TOKENS (dari DESIGN.md — Buku Kas Toko Buah / Opsi B) ===== */
    --primary: #006037;
    --on-primary: #FFFFFF;
    --primary-container: #1F7A4C;
    --on-primary-container: #AEFFC9;
    --primary-95: #C1FFD4;
    --primary-90: #9EF5BC;

    --secondary: #9E4300;
    --on-secondary: #FFFFFF;
    --secondary-container: #FF8843;
    --on-secondary-container: #692B00;
    --secondary-95: #FFEDE6;
    --secondary-90: #FFDBCB;

    --tertiary: #73492E;
    --tertiary-95: #FFEDE4;

    --error: #BA1A1A;
    --on-error: #FFFFFF;
    --error-container: #FFDAD5;
    --on-error-container: #930009;
    --error-95: #FFEDEA;

    --surface: #F7FBEF;
    --surface-lowest: #FFFFFF;
    --surface-low: #F1F5E9;
    --surface-container: #EBF0E3;
    --surface-high: #E5EADE;
    --on-surface: #181D16;
    --on-surface-variant: #3F4941;
    --outline: #6F7A70;
    --outline-variant: #BEC9BF;

    /* Typography */
    --font-display: "Instrument Sans", "Segoe UI", -apple-system, BlinkMacSystemFont, sans-serif;
    --font-body: "Alata", "Segoe UI", -apple-system, BlinkMacSystemFont, sans-serif;
    --font-mono: "Red Hat Mono", ui-monospace, Consolas, monospace;

    /* Shape */
    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 16px;
    --radius-xl: 22px;
    --radius-full: 9999px;

    /* Motion */
    --dur-fast: 120ms;
    --dur-enter: 240ms;
    --ease-out: cubic-bezier(0.2, 0, 0, 1);

    /* Subtle natural tonal elevation */
    --shadow-card: 0 1px 2px rgba(24, 29, 22, 0.04), 0 6px 20px rgba(0, 96, 55, 0.04);
    --shadow-lift: 0 8px 24px rgba(0, 96, 55, 0.10), 0 2px 6px rgba(24, 29, 22, 0.05);
    --shadow-modal: 0 24px 60px rgba(24, 29, 22, 0.22);
  }

  * { box-sizing: border-box; }

  html, body {
    margin: 0;
    padding: 0;
    background: var(--surface);
    color: var(--on-surface);
    font-family: var(--font-body);
    font-size: 15px;
    line-height: 1.5;
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
  }

  h1, h2, h3, h4, button, label, th, .font-display {
    font-family: var(--font-display);
  }

  .num { font-variant-numeric: tabular-nums; }
  .mono { font-family: var(--font-mono); }

  /* ===== KEYFRAME ANIMATIONS ===== */
  @keyframes surfaceEnter {
    from { opacity: 0; transform: translateY(10px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  @keyframes cardReveal {
    from { opacity: 0; transform: translateY(14px) scale(0.99); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
  }

  @keyframes modalPop {
    from { opacity: 0; transform: translateY(16px) scale(0.96); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
  }

  @keyframes toastIn {
    from { opacity: 0; transform: translateY(-12px) scale(0.96); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
  }

  @keyframes floatLeaf {
    0%, 100% { transform: translateY(0) rotate(0deg); }
    50%      { transform: translateY(-6px) rotate(2deg); }
  }

  @keyframes raysSpin {
    from { transform: translate(-50%, -50%) rotate(0deg); }
    to   { transform: translate(-50%, -50%) rotate(360deg); }
  }

  @keyframes fruitBobA {
    0%, 100% { transform: translate3d(0, 0, 0) rotate(-4deg); }
    50%      { transform: translate3d(0, -11px, 0) rotate(5deg); }
  }

  @keyframes fruitBobB {
    0%, 100% { transform: translate3d(0, 0, 0) rotate(6deg); }
    50%      { transform: translate3d(6px, -9px, 0) rotate(-5deg); }
  }

  @keyframes fruitSpinSlow {
    0%   { transform: translate3d(0, 0, 0) rotate(0deg); }
    50%  { transform: translate3d(0, -8px, 0) rotate(180deg); }
    100% { transform: translate3d(0, 0, 0) rotate(360deg); }
  }

  @keyframes heroBluePhase {
    0%, 42%   { opacity: 0; }
    52%, 88%  { opacity: 1; }
    98%, 100% { opacity: 0; }
  }

  @keyframes fruitTintShift {
    0%, 42%   { color: #DCFFA6; }
    52%, 88%  { color: #BEEBFF; }
    98%, 100% { color: #DCFFA6; }
  }

  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
      animation-duration: 0.01ms !important;
      animation-iteration-count: 1 !important;
      transition-duration: 0.01ms !important;
    }
  }

  /* ===== APP SHELL: TOP-NAV ETALASE ALA SAYURBOX ===== */
  .shell {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
  }

  header.top-nav {
    position: sticky;
    top: 0;
    z-index: 30;
    background: rgba(247, 251, 239, 0.72);
    backdrop-filter: blur(20px) saturate(175%);
    -webkit-backdrop-filter: blur(20px) saturate(175%);
    border-bottom: 1px solid rgba(190, 201, 191, 0.55);
    padding: 14px 32px;
  }

  .top-nav-inner {
    max-width: 1376px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
  }

  /* Brand Mark */
  .brand {
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
    flex-shrink: 0;
    user-select: none;
  }

  .brand-mark {
    width: 48px;
    height: 48px;
    border-radius: var(--radius-md);
    background: var(--surface-lowest);
    border: 1px solid rgba(190, 201, 191, 0.55);
    padding: 3px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 3px 10px rgba(0, 96, 55, 0.10);
    transition: transform 220ms var(--ease-out), box-shadow 220ms var(--ease-out);
    overflow: hidden;
  }

  .brand-mark img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
  }

  .brand:hover .brand-mark {
    transform: scale(1.07) rotate(-3deg);
    box-shadow: 0 6px 16px rgba(0, 96, 55, 0.16);
  }

  .brand-title {
    font-family: var(--font-display);
    font-size: 19px;
    font-weight: 700;
    color: var(--on-surface);
    letter-spacing: -0.2px;
    line-height: 1.15;
  }

  .brand-sub {
    display: block;
    font-size: 12px;
    color: var(--on-surface-variant);
    font-family: var(--font-body);
  }

  /* Center Pill Navigation — Liquid Glass Capsule */
  nav.pill-nav {
    position: relative;
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 5px;
    border-radius: var(--radius-full);
    background: linear-gradient(
      180deg,
      rgba(255, 255, 255, 0.76) 0%,
      rgba(239, 247, 236, 0.46) 55%,
      rgba(255, 255, 255, 0.58) 100%
    );
    backdrop-filter: blur(24px) saturate(200%);
    -webkit-backdrop-filter: blur(24px) saturate(200%);
    border: 1px solid rgba(255, 255, 255, 0.88);
    box-shadow:
      0 0 0 1px rgba(0, 96, 55, 0.11),
      0 10px 28px rgba(0, 96, 55, 0.10),
      0 2px 6px rgba(24, 29, 22, 0.06),
      inset 0 1.5px 1.5px rgba(255, 255, 255, 0.96),
      inset 0 -2px 4px rgba(0, 96, 55, 0.08);
    isolation: isolate;
  }

  /* Specular top glass sheen across the capsule */
  nav.pill-nav::before {
    content: "";
    position: absolute;
    inset: 1px 10px auto 10px;
    height: 44%;
    border-radius: var(--radius-full);
    background: linear-gradient(
      180deg,
      rgba(255, 255, 255, 0.72) 0%,
      rgba(255, 255, 255, 0) 100%
    );
    pointer-events: none;
    z-index: 0;
  }

  /* Sliding Liquid Glass Active Droplet */
  .pill-glider {
    position: absolute;
    top: 5px;
    bottom: 5px;
    left: 5px;
    width: 0;
    border-radius: var(--radius-full);
    background: linear-gradient(
      180deg,
      rgba(28, 142, 86, 0.90) 0%,
      rgba(0, 96, 55, 0.94) 100%
    );
    backdrop-filter: blur(12px) saturate(190%);
    -webkit-backdrop-filter: blur(12px) saturate(190%);
    border: 1px solid rgba(174, 255, 201, 0.45);
    box-shadow:
      0 6px 18px rgba(0, 96, 55, 0.32),
      0 1px 3px rgba(0, 48, 26, 0.22),
      inset 0 1.5px 1.5px rgba(255, 255, 255, 0.55),
      inset 0 -2px 5px rgba(0, 42, 22, 0.36);
    pointer-events: none;
    z-index: 1;
    opacity: 0;
    transition:
      transform 440ms cubic-bezier(0.34, 1.32, 0.64, 1),
      width 440ms cubic-bezier(0.34, 1.32, 0.64, 1),
      opacity 180ms ease-out;
    will-change: transform, width;
    overflow: hidden;
  }

  /* Glossy liquid meniscus reflection on top of the active droplet */
  .pill-glider::before {
    content: "";
    position: absolute;
    inset: 1px 6px auto 6px;
    height: 48%;
    border-radius: var(--radius-full);
    background: linear-gradient(
      180deg,
      rgba(255, 255, 255, 0.48) 0%,
      rgba(255, 255, 255, 0.08) 65%,
      rgba(255, 255, 255, 0) 100%
    );
    pointer-events: none;
  }

  /* Subtle fluid squash-and-stretch impulse while gliding */
  .pill-glider.is-gliding {
    filter: brightness(1.06);
  }

  nav.pill-nav button {
    position: relative;
    z-index: 2;
    border: none;
    background: transparent;
    color: var(--on-surface-variant);
    font-size: 14px;
    font-weight: 600;
    padding: 9px 20px;
    border-radius: var(--radius-full);
    cursor: pointer;
    transition: color 220ms ease-out, background 180ms ease-out, transform 140ms ease-out;
    white-space: nowrap;
  }

  nav.pill-nav button:not(.active):hover {
    color: var(--on-surface);
    background: rgba(255, 255, 255, 0.55);
    box-shadow: inset 0 1px 1px rgba(255, 255, 255, 0.85);
  }

  nav.pill-nav button.active {
    color: var(--on-primary);
    text-shadow: 0 1px 2px rgba(0, 40, 20, 0.25);
  }

  nav.pill-nav button:active {
    transform: scale(0.96);
  }

  /* Main Container */
  main.main-content {
    flex: 1;
    max-width: 1376px;
    width: 100%;
    margin: 0 auto;
    padding: 26px 32px 56px;
  }

  .page {
    display: none;
  }

  .page.active {
    display: block;
    animation: surfaceEnter var(--dur-enter) var(--ease-out) both;
  }

  /* Staggered reveal inside active page */
  .page.active .reveal-1 { animation: cardReveal 360ms var(--ease-out) 0ms both; }
  .page.active .reveal-2 { animation: cardReveal 360ms var(--ease-out) 70ms both; }
  .page.active .reveal-3 { animation: cardReveal 360ms var(--ease-out) 130ms both; }
  .page.active .reveal-4 { animation: cardReveal 360ms var(--ease-out) 190ms both; }

  /* ===== BUTTONS ===== */
  .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 44px;
    padding: 10px 20px;
    border-radius: var(--radius-md);
    border: 1px solid transparent;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: transform var(--dur-fast) ease-out, background var(--dur-fast) ease-out, box-shadow var(--dur-fast) ease-out, border-color var(--dur-fast) ease-out;
    white-space: nowrap;
  }

  .btn:hover { transform: translateY(-1px); }
  .btn:active { transform: scale(0.97); }

  .btn-pill { border-radius: var(--radius-full); }

  .btn-outlined {
    background: var(--surface-lowest);
    color: var(--on-surface);
    border-color: var(--outline-variant);
  }
  .btn-outlined:hover {
    background: var(--surface-low);
    border-color: var(--primary);
  }

  .btn-primary {
    background: var(--primary);
    color: var(--on-primary);
  }
  .btn-primary:hover {
    background: var(--primary-container);
    box-shadow: 0 6px 16px rgba(0, 96, 55, 0.22);
  }

  .btn-hero-masuk {
    background: var(--surface-lowest);
    color: var(--primary);
    font-size: 15px;
    padding: 11px 24px;
    border-radius: var(--radius-full);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.10);
  }
  .btn-hero-masuk:hover {
    background: var(--primary-95);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.14);
  }

  .btn-hero-keluar {
    background: var(--secondary-container);
    color: var(--on-secondary-container);
    font-size: 15px;
    padding: 11px 24px;
    border-radius: var(--radius-full);
    box-shadow: 0 4px 12px rgba(105, 43, 0, 0.18);
  }
  .btn-hero-keluar:hover {
    background: #ff985b;
    box-shadow: 0 8px 20px rgba(105, 43, 0, 0.24);
  }

  .btn-secondary {
    background: var(--secondary);
    color: var(--on-secondary);
  }
  .btn-secondary:hover { background: #843700; }

  .btn-soft {
    background: var(--surface-low);
    color: var(--on-surface);
    border-color: var(--outline-variant);
  }
  .btn-soft:hover { background: var(--surface-container); }

  .btn-wa {
    background: #1FA855;
    color: #fff;
  }
  .btn-wa:hover { background: #189147; }

  .btn-sm {
    min-height: 36px;
    padding: 7px 16px;
    font-size: 13px;
  }

  .btn-hapus {
    background: var(--error-95);
    color: var(--error);
    border-color: rgba(186, 26, 26, 0.16);
  }
  .btn-hapus:hover { background: var(--error-container); }

  .btn-full { width: 100%; min-height: 50px; font-size: 16px; }

  /* ===== HERO PRODUCE BANNER (OPSI B + SAYURBOX ANIMATED BACKDROP) ===== */
  .hero-banner {
    position: relative;
    overflow: hidden;
    background: linear-gradient(135deg, #0A5E2B 0%, #167A39 55%, #238E43 100%);
    color: var(--on-primary);
    border-radius: var(--radius-xl);
    padding: 32px;
    display: grid;
    grid-template-columns: 1.05fr 1fr;
    gap: 28px;
    align-items: center;
    box-shadow: 0 14px 36px rgba(0, 96, 55, 0.20);
    margin-bottom: 24px;
    transition: background 400ms var(--ease-out), box-shadow 400ms var(--ease-out);
  }

  /* Smooth blue crossfade layer (matching Sayurbox color transition) */
  .hero-color-phase {
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, #0A4E78 0%, #126C9E 55%, #1E84B5 100%);
    opacity: 0;
    pointer-events: none;
    z-index: 0;
    animation: heroBluePhase 20s ease-in-out infinite;
  }

  .hero-banner.is-rugi {
    background: linear-gradient(135deg, #9E4300 0%, #B4380A 55%, #BA1A1A 100%);
    box-shadow: 0 14px 36px rgba(158, 67, 0, 0.22);
  }

  .hero-banner.is-rugi .hero-color-phase {
    display: none;
  }

  /* Rotating Sunburst Rays */
  .hero-rays {
    position: absolute;
    left: 44%;
    top: 82%;
    width: 1500px;
    height: 1500px;
    pointer-events: none;
    z-index: 1;
    background: repeating-conic-gradient(
      from 0deg,
      rgba(255, 255, 255, 0.13) 0deg 8deg,
      rgba(255, 255, 255, 0) 8deg 20deg
    );
    -webkit-mask-image: radial-gradient(circle, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0.45) 45%, transparent 72%);
    mask-image: radial-gradient(circle, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0.45) 45%, transparent 72%);
    animation: raysSpin 54s linear infinite;
    will-change: transform;
  }

  /* Soft readability veil behind left headline */
  .hero-readability {
    position: absolute;
    inset: 0;
    pointer-events: none;
    z-index: 1;
    background: radial-gradient(ellipse 58% 95% at 22% 50%, rgba(0, 48, 24, 0.34) 0%, rgba(0, 48, 24, 0.10) 55%, transparent 80%);
  }

  /* Floating Fresh Fruit Silhouettes Layer */
  .hero-fruits-layer {
    position: absolute;
    inset: 0;
    pointer-events: none;
    z-index: 1;
    color: #DCFFA6;
    animation: fruitTintShift 20s ease-in-out infinite;
  }

  .hero-banner.is-rugi .hero-fruits-layer {
    animation: none;
    color: #FFD7BA;
  }

  .fruit-slot {
    position: absolute;
    will-change: transform;
  }

  .fruit-svg {
    display: block;
    width: 100%;
    height: 100%;
    filter: drop-shadow(0 6px 12px rgba(0, 0, 0, 0.10));
  }

  .fruit-soft { opacity: 0.26; filter: blur(1px); }
  .fruit-mid  { opacity: 0.42; }
  .fruit-top  { opacity: 0.56; }

  .anim-bob-a  { animation: fruitBobA 6.4s ease-in-out infinite; }
  .anim-bob-b  { animation: fruitBobB 7.8s ease-in-out infinite; }
  .anim-spin   { animation: fruitSpinSlow 24s linear infinite; }

  .hero-left {
    position: relative;
    z-index: 2;
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  .hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    align-self: flex-start;
    padding: 6px 14px;
    border-radius: var(--radius-full);
    background: rgba(31, 122, 76, 0.85);
    border: 1px solid rgba(174, 255, 201, 0.25);
    color: var(--on-primary-container);
    font-family: var(--font-display);
    font-size: 12px;
    font-weight: 600;
  }

  .hero-banner.is-rugi .hero-badge {
    background: rgba(105, 43, 0, 0.55);
    color: var(--secondary-95);
    border-color: rgba(255, 219, 203, 0.3);
  }

  .hero-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #AEFFC9;
    display: inline-block;
  }

  .hero-label {
    margin: 6px 0 0;
    font-family: var(--font-display);
    font-size: 15px;
    font-weight: 600;
    color: var(--on-primary-container);
  }

  .hero-banner.is-rugi .hero-label,
  .hero-banner.is-rugi .hero-sub {
    color: var(--secondary-95);
  }

  .hero-amount {
    margin: 0;
    font-size: 40px;
    font-weight: 700;
    line-height: 1.12;
    letter-spacing: -0.6px;
    color: #FFFFFF;
  }

  .hero-sub {
    margin: 0 0 10px;
    font-size: 14px;
    color: var(--on-primary-container);
    opacity: 0.94;
  }

  .hero-ctas {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    padding-top: 4px;
  }

  /* Inset Masuk & Keluar Bento Cards */
  .hero-right {
    position: relative;
    z-index: 2;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
  }

  .inset-kpi {
    background: var(--surface-lowest);
    color: var(--on-surface);
    border-radius: var(--radius-lg);
    padding: 22px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 14px;
    box-shadow: 0 8px 22px rgba(24, 29, 22, 0.10);
    transition: transform 200ms var(--ease-out), box-shadow 200ms var(--ease-out);
  }

  .inset-kpi:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 28px rgba(24, 29, 22, 0.15);
  }

  .inset-kpi-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
  }

  .inset-kpi-label {
    font-family: var(--font-display);
    font-size: 13px;
    font-weight: 600;
    color: var(--on-surface-variant);
  }

  .ico-circle {
    width: 38px;
    height: 38px;
    border-radius: var(--radius-full);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }

  .ico-green  { background: var(--primary-95); color: var(--primary); }
  .ico-orange { background: var(--secondary-95); color: var(--secondary); }
  .ico-brown  { background: var(--tertiary-95); color: var(--tertiary); }
  .ico-red    { background: var(--error-container); color: var(--error); }

  .inset-kpi-val {
    margin: 0;
    font-family: var(--font-display);
    font-size: 26px;
    font-weight: 700;
    letter-spacing: -0.4px;
    line-height: 1.2;
  }

  .inset-kpi-sub {
    font-size: 12px;
    color: var(--on-surface-variant);
  }

  /* ===== SURFACE CARDS & GRIDS ===== */
  .card {
    background: var(--surface-lowest);
    border: 1px solid rgba(190, 201, 191, 0.85);
    border-radius: var(--radius-lg);
    padding: 24px;
    box-shadow: var(--shadow-card);
  }

  .section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 16px;
  }

  .section-title {
    margin: 0;
    font-size: 20px;
    font-weight: 700;
    color: var(--on-surface);
    letter-spacing: -0.2px;
  }

  .section-sub {
    margin: 2px 0 0;
    font-size: 13px;
    color: var(--on-surface-variant);
  }

  .link-primary {
    font-family: var(--font-display);
    font-size: 13px;
    font-weight: 600;
    color: var(--primary);
    background: none;
    border: none;
    cursor: pointer;
    padding: 4px 8px;
    border-radius: var(--radius-sm);
    transition: background var(--dur-fast) ease-out;
  }
  .link-primary:hover { background: var(--primary-95); }

  .bento-mid {
    display: grid;
    grid-template-columns: 5fr 7fr;
    gap: 24px;
    align-items: stretch;
    margin-bottom: 28px;
  }

  .grid-catat {
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 24px;
    align-items: start;
  }

  .grid-laporan {
    display: grid;
    grid-template-columns: 390px 1fr;
    gap: 24px;
    align-items: start;
  }

  .grid-hutang {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
  }

  .grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
  }

  /* ===== DONUT CHART CARD ("KE MANA UANG MENGALIR?") ===== */
  .donut-wrap {
    display: flex;
    align-items: center;
    gap: 24px;
    margin-top: 8px;
  }

  .donut-svg-box {
    position: relative;
    width: 136px;
    height: 136px;
    flex-shrink: 0;
  }

  .donut-arc {
    transition: stroke-dasharray 750ms var(--ease-out), stroke-dashoffset 750ms var(--ease-out), stroke-width 180ms ease-out;
    cursor: pointer;
  }

  .donut-arc:hover {
    stroke-width: 21;
  }

  .donut-center {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    pointer-events: none;
    text-align: center;
  }

  .donut-center strong {
    font-family: var(--font-display);
    font-size: 18px;
    font-weight: 700;
    color: var(--primary);
    line-height: 1.1;
  }

  .donut-center span {
    font-size: 11px;
    color: var(--on-surface-variant);
  }

  .donut-legend {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  .legend-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    font-size: 14px;
  }

  .legend-left {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--on-surface);
  }

  .dot {
    width: 11px;
    height: 11px;
    border-radius: 50%;
    flex-shrink: 0;
  }

  .legend-divider {
    border-top: 1px solid var(--outline-variant);
    padding-top: 10px;
    margin-top: 2px;
  }

  /* ===== JATUH TEMPO LIST ITEMS ===== */
  .due-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .due-item {
    background: var(--surface-low);
    border: 1px solid transparent;
    border-radius: var(--radius-md);
    padding: 13px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    transition: background var(--dur-fast) ease-out, border-color var(--dur-fast) ease-out, transform var(--dur-fast) ease-out;
  }

  .due-item:hover {
    background: var(--surface-container);
    border-color: var(--outline-variant);
    transform: translateX(2px);
  }

  .due-name {
    font-family: var(--font-display);
    font-size: 15px;
    font-weight: 700;
    color: var(--on-surface);
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }

  .due-meta {
    font-size: 13px;
    color: var(--on-surface-variant);
    margin-top: 2px;
  }

  .due-right {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-shrink: 0;
  }

  .due-amount {
    font-family: var(--font-display);
    font-size: 15px;
    font-weight: 700;
    color: var(--on-surface);
  }

  /* ===== BOTTOM BENTO STRIP: AKSI CEPAT (4 CARDS) ===== */
  .aksi-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
  }

  .aksi-card {
    background: var(--surface-lowest);
    border: 1px solid rgba(190, 201, 191, 0.85);
    border-radius: var(--radius-lg);
    padding: 18px 20px;
    display: flex;
    align-items: center;
    gap: 14px;
    cursor: pointer;
    text-align: left;
    box-shadow: var(--shadow-card);
    transition: transform 180ms var(--ease-out), background 180ms var(--ease-out), border-color 180ms var(--ease-out), box-shadow 180ms var(--ease-out);
  }

  .aksi-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow-lift);
  }

  .aksi-card:active { transform: scale(0.98); }

  .aksi-card.tint-green:hover  { background: var(--primary-95); border-color: var(--primary-90); }
  .aksi-card.tint-orange:hover { background: var(--secondary-95); border-color: var(--secondary-90); }
  .aksi-card.tint-brown:hover  { background: var(--tertiary-95); border-color: #e6cbbd; }

  .aksi-card strong {
    display: block;
    font-family: var(--font-display);
    font-size: 15px;
    font-weight: 700;
    color: var(--on-surface);
    line-height: 1.25;
  }

  .aksi-card small {
    display: block;
    font-size: 12px;
    color: var(--on-surface-variant);
    margin-top: 2px;
  }

  /* ===== PAGE HEADER (FOR SUBPAGES) ===== */
  .page-intro {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 20px;
  }

  .page-intro h2 {
    margin: 0;
    font-size: 26px;
    font-weight: 700;
    letter-spacing: -0.3px;
  }

  .page-intro p {
    margin: 3px 0 0;
    font-size: 14px;
    color: var(--on-surface-variant);
  }

  /* ===== FORMS (CATAT & MODALS) ===== */
  .mode-switch {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    background: var(--surface-low);
    padding: 5px;
    border-radius: var(--radius-full);
    border: 1px solid var(--outline-variant);
    margin-bottom: 22px;
  }

  .mode-btn {
    border: none;
    background: transparent;
    color: var(--on-surface-variant);
    font-size: 15px;
    font-weight: 700;
    padding: 12px 16px;
    border-radius: var(--radius-full);
    cursor: pointer;
    transition: all 180ms var(--ease-out);
  }

  .mode-btn.aktif-masuk {
    background: var(--primary);
    color: var(--on-primary);
    box-shadow: 0 4px 12px rgba(0, 96, 55, 0.22);
  }

  .mode-btn.aktif-keluar {
    background: var(--secondary);
    color: var(--on-secondary);
    box-shadow: 0 4px 12px rgba(158, 67, 0, 0.22);
  }

  .form-group { margin-bottom: 18px; }

  .form-label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: var(--on-surface);
    margin-bottom: 8px;
  }

  .input-nominal {
    width: 100%;
    font-family: var(--font-display);
    font-size: 32px;
    font-weight: 700;
    padding: 14px 18px;
    border: 2px solid var(--outline-variant);
    border-radius: var(--radius-lg);
    background: var(--surface-lowest);
    color: var(--on-surface);
    font-variant-numeric: tabular-nums;
    outline: none;
    transition: border-color var(--dur-fast) ease-out, box-shadow var(--dur-fast) ease-out;
  }

  .input-nominal:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(0, 96, 55, 0.10);
  }

  .nominal-preview {
    margin-top: 6px;
    font-size: 13px;
    color: var(--on-surface-variant);
    min-height: 20px;
  }

  .quick-nominal {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 10px;
  }

  .quick-nom-btn {
    padding: 6px 12px;
    border-radius: var(--radius-full);
    border: 1px solid var(--outline-variant);
    background: var(--surface-low);
    color: var(--on-surface-variant);
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all var(--dur-fast) ease-out;
  }
  .quick-nom-btn:hover {
    background: var(--primary-95);
    border-color: var(--primary);
    color: var(--primary);
  }

  input[type="text"],
  input[type="date"],
  input[type="number"]:not(.input-nominal),
  input[type="tel"] {
    width: 100%;
    padding: 12px 14px;
    border: 1.5px solid var(--outline-variant);
    border-radius: var(--radius-md);
    background: var(--surface-lowest);
    color: var(--on-surface);
    font-family: var(--font-body);
    font-size: 15px;
    outline: none;
    transition: border-color var(--dur-fast) ease-out, box-shadow var(--dur-fast) ease-out;
  }

  input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(0, 96, 55, 0.10);
  }

  .chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  .chip {
    padding: 9px 16px;
    border-radius: var(--radius-full);
    border: 1.5px solid var(--outline-variant);
    background: var(--surface-lowest);
    color: var(--on-surface-variant);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all var(--dur-fast) ease-out;
  }

  .chip:hover {
    border-color: var(--primary);
    color: var(--on-surface);
  }

  .chip.selected {
    background: var(--primary);
    color: var(--on-primary);
    border-color: var(--primary);
    box-shadow: 0 3px 10px rgba(0, 96, 55, 0.18);
  }

  /* ===== TABS & TOOLBAR ===== */
  .toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    margin-bottom: 20px;
  }

  .pill-tabs {
    display: inline-flex;
    background: linear-gradient(180deg, rgba(255, 255, 255, 0.72) 0%, rgba(241, 245, 233, 0.52) 100%);
    backdrop-filter: blur(18px) saturate(180%);
    -webkit-backdrop-filter: blur(18px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.85);
    box-shadow:
      0 0 0 1px rgba(0, 96, 55, 0.10),
      0 4px 14px rgba(0, 96, 55, 0.06),
      inset 0 1px 1px rgba(255, 255, 255, 0.9);
    border-radius: var(--radius-full);
    padding: 4px;
    gap: 4px;
    flex-wrap: wrap;
  }

  .tab-btn {
    border: none;
    background: transparent;
    color: var(--on-surface-variant);
    font-size: 13px;
    font-weight: 600;
    padding: 8px 18px;
    border-radius: var(--radius-full);
    cursor: pointer;
    transition: all var(--dur-fast) ease-out;
  }

  .tab-btn:hover { color: var(--on-surface); }
  .tab-btn.active {
    background: var(--primary);
    color: var(--on-primary);
    box-shadow: 0 2px 8px rgba(0, 96, 55, 0.18);
  }

  /* ===== BADGES & PROGRESS ===== */
  .badge {
    display: inline-flex;
    align-items: center;
    padding: 4px 11px;
    border-radius: var(--radius-full);
    font-family: var(--font-display);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.2px;
    white-space: nowrap;
  }

  .badge-belum  { background: var(--secondary-95); color: var(--secondary); }
  .badge-lunas  { background: var(--primary-95); color: var(--primary); }
  .badge-telat  { background: var(--error-container); color: var(--on-error-container); }
  .badge-metode { background: var(--surface-low); color: var(--on-surface-variant); text-transform: uppercase; border: 1px solid var(--outline-variant); }

  .summary-strip {
    background: var(--surface-lowest);
    border: 1px solid rgba(190, 201, 191, 0.85);
    border-radius: var(--radius-lg);
    padding: 18px 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 18px;
    box-shadow: var(--shadow-card);
  }

  .progress-track {
    width: 100%;
    height: 8px;
    background: var(--surface-container);
    border-radius: var(--radius-full);
    overflow: hidden;
    margin: 12px 0 16px;
  }

  .progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--primary), #1F7A4C);
    border-radius: var(--radius-full);
    transition: width 700ms var(--ease-out);
  }

  /* ===== LAPORAN BARS & TABLE ===== */
  .lap-hero {
    text-align: center;
    padding: 22px 18px;
    border-radius: var(--radius-lg);
    margin-bottom: 18px;
  }
  .lap-hero.laba { background: var(--primary); color: #fff; }
  .lap-hero.rugi { background: var(--secondary); color: #fff; }

  .row-between {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }

  .garis {
    border: 0;
    border-top: 1px solid var(--surface-high);
    margin: 14px 0;
  }

  .mini-bar-track {
    height: 6px;
    background: var(--surface-low);
    border-radius: var(--radius-full);
    overflow: hidden;
    margin-top: 5px;
  }

  .mini-bar-fill {
    height: 100%;
    border-radius: var(--radius-full);
    transition: width 650ms var(--ease-out);
  }

  .table-wrap { overflow-x: auto; }

  table.trx-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
  }

  table.trx-table th {
    text-align: left;
    padding: 12px 16px;
    font-size: 12px;
    font-weight: 700;
    color: var(--on-surface-variant);
    background: var(--surface-low);
    border-bottom: 1px solid var(--outline-variant);
  }

  table.trx-table td {
    padding: 14px 16px;
    border-bottom: 1px solid var(--surface-container);
    vertical-align: middle;
  }

  table.trx-table tbody tr {
    transition: background var(--dur-fast) ease-out;
  }

  table.trx-table tbody tr:hover {
    background: var(--surface);
  }

  table.trx-table tr:last-child td { border-bottom: none; }

  .empty-state {
    text-align: center;
    padding: 36px 20px;
    color: var(--on-surface-variant);
  }

  /* Text colors */
  .text-primary   { color: var(--primary); }
  .text-secondary { color: var(--secondary); }
  .text-tertiary  { color: var(--tertiary); }
  .text-error     { color: var(--error); }
  .text-muted     { color: var(--on-surface-variant); }

  /* ===== MODALS ===== */
  .modal-bg {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(24, 29, 22, 0.45);
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);
    z-index: 50;
    align-items: center;
    justify-content: center;
    padding: 20px;
  }

  .modal-bg.open { display: flex; }

  .modal-box {
    background: var(--surface-lowest);
    width: 100%;
    max-width: 480px;
    border-radius: var(--radius-xl);
    padding: 26px;
    box-shadow: var(--shadow-modal);
    border: 1px solid var(--outline-variant);
    max-height: 90vh;
    overflow-y: auto;
    animation: modalPop 220ms var(--ease-out) both;
  }

  .modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 18px;
  }

  .modal-header h3 {
    margin: 0;
    font-size: 20px;
    font-weight: 700;
  }

  .modal-close {
    width: 36px;
    height: 36px;
    border-radius: var(--radius-full);
    border: none;
    background: var(--surface-low);
    color: var(--on-surface-variant);
    font-size: 20px;
    cursor: pointer;
    transition: background var(--dur-fast) ease-out;
  }
  .modal-close:hover { background: var(--surface-high); color: var(--on-surface); }

  /* ===== TOAST ===== */
  .toast {
    position: fixed;
    top: 84px;
    right: 32px;
    background: #181D16;
    color: #EEF2E6;
    padding: 13px 20px;
    border-radius: var(--radius-full);
    display: none;
    align-items: center;
    gap: 10px;
    z-index: 60;
    font-family: var(--font-display);
    font-weight: 600;
    font-size: 14px;
    box-shadow: 0 12px 30px rgba(24, 29, 22, 0.25);
    animation: toastIn 220ms var(--ease-out) both;
  }
  .toast.show { display: inline-flex; }
  .toast-dot { width: 8px; height: 8px; border-radius: 50%; background: #82D8A2; }

  /* ===== ACCOUNT MENU (TOP RIGHT) ===== */
  .header-right {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
  }

  .account-wrap {
    position: relative;
  }

  .account-btn {
    min-height: 44px;
    padding: 6px 12px 6px 8px;
    border-radius: var(--radius-full);
    border: 1px solid var(--outline-variant);
    background: var(--surface-lowest);
    color: var(--on-surface);
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background var(--dur-fast) ease-out, border-color var(--dur-fast) ease-out;
  }

  .account-btn:hover {
    background: var(--surface-low);
    border-color: var(--primary);
  }

  .account-avatar {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--primary-95);
    color: var(--primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 13px;
    text-transform: uppercase;
  }

  .account-menu {
    display: none;
    position: absolute;
    right: 0;
    top: calc(100% + 8px);
    min-width: 220px;
    border-radius: var(--radius-lg);
    padding: 8px;
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid var(--outline-variant);
    box-shadow: 0 16px 40px rgba(24, 29, 22, 0.16);
    z-index: 45;
    animation: modalPop 160ms var(--ease-out) both;
  }

  .account-menu.open { display: block; }

  .account-menu-head {
    padding: 8px 12px 10px;
    border-bottom: 1px solid var(--surface-high);
    margin-bottom: 6px;
  }

  .account-menu-head strong {
    display: block;
    font-family: var(--font-display);
    font-size: 14px;
    color: var(--on-surface);
  }

  .account-menu-head small {
    font-size: 12px;
    color: var(--on-surface-variant);
  }

  .account-menu-item {
    width: 100%;
    border: none;
    background: transparent;
    color: var(--on-surface);
    padding: 10px 12px;
    border-radius: var(--radius-md);
    font-family: var(--font-display);
    font-size: 13px;
    font-weight: 600;
    text-align: left;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    transition: background var(--dur-fast) ease-out;
  }

  .account-menu-item:hover { background: var(--surface-low); }
  .account-menu-item.danger { color: var(--error); }
  .account-menu-item.danger:hover { background: var(--error-95); }

  @media (max-width: 860px) {
    .account-name-text { display: none; }
    .account-btn { padding: 6px; }
  }

  /* ===== MOBILE BOTTOM NAV ===== */
  nav.mobile-nav { display: none; }

  /* ===== RESPONSIVE ===== */
  @media (max-width: 1120px) {
    .hero-banner { grid-template-columns: 1fr; padding: 26px; }
    .bento-mid { grid-template-columns: 1fr; }
    .aksi-grid { grid-template-columns: repeat(2, 1fr); }
    .grid-laporan { grid-template-columns: 1fr; }
    .grid-catat { grid-template-columns: 1fr; }
  }

  @media (max-width: 860px) {
    header.top-nav { padding: 12px 16px; }
    nav.pill-nav { display: none; }
    .header-export-text { display: none; }
    main.main-content { padding: 18px 16px 96px; }
    .hero-amount { font-size: 30px; }
    .hero-right { grid-template-columns: 1fr; }
    .grid-hutang { grid-template-columns: 1fr; }
    .aksi-grid { grid-template-columns: 1fr; }
    .donut-wrap { flex-direction: column; align-items: flex-start; }
    .toast { right: 50%; transform: translateX(50%); top: 72px; }

    nav.mobile-nav {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(10px);
      border-top: 1px solid var(--outline-variant);
      padding: 8px 4px;
      z-index: 35;
    }

    nav.mobile-nav button {
      background: none;
      border: none;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 4px;
      color: var(--on-surface-variant);
      font-size: 11px;
      font-weight: 600;
      cursor: pointer;
    }
    nav.mobile-nav button.active { color: var(--primary); }
  }
</style>
</head>
<body>

<div class="toast" id="toast"><span class="toast-dot"></span><span id="toast-text"></span></div>

<div class="shell">
  <!-- ===== TOP-NAV ETALASE ALA SAYURBOX ===== -->
  <header class="top-nav">
    <div class="top-nav-inner">
      <div class="brand" onclick="bukaHalaman('beranda')">
        <div class="brand-mark">
          <img src="assets/logo.png" alt="Logo Santi Surya Abadi">
        </div>
        <div>
          <span class="brand-title">Buku Kas Toko Buah</span>
          <span class="brand-sub" id="header-tanggal">Catatan Harian Toko</span>
        </div>
      </div>

      <nav class="pill-nav" id="pill-nav" aria-label="Navigasi Utama">
        <span class="pill-glider" id="pill-glider" aria-hidden="true"></span>
        <button class="active" data-page="beranda" onclick="bukaHalaman('beranda')">Beranda</button>
        <button data-page="catat" onclick="bukaHalaman('catat')">Catat Transaksi</button>
        <button data-page="hutang" onclick="bukaHalaman('hutang')">Hutang &amp; Piutang</button>
        <button data-page="laporan" onclick="bukaHalaman('laporan')">Laporan &amp; Riwayat</button>
      </nav>

      <div class="header-right">
        <button type="button" class="btn btn-outlined" onclick="exportExcel()">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#006037" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          <span class="header-export-text">Export Excel (.xlsx)</span>
        </button>

        <div class="account-wrap" id="account-wrap">
          <button type="button" class="account-btn" onclick="toggleAccountMenu(event)" title="Pengaturan Akun &amp; Keluar">
            <span class="account-avatar" id="account-avatar"><?php echo strtoupper(substr($loggedUsername, 0, 1)); ?></span>
            <span class="account-name-text" id="account-name-label"><?php echo $loggedUsername; ?></span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
          </button>

          <div class="account-menu" id="account-menu">
            <div class="account-menu-head">
              <strong id="account-menu-user"><?php echo $loggedUsername; ?></strong>
              <small>Pemilik Toko Buah</small>
            </div>
            <button type="button" class="account-menu-item" onclick="bukaModalGantiPassword()">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              Ganti Akun / Password
            </button>
            <a href="logout.php" class="account-menu-item danger" onclick="return confirm('Yakin ingin keluar dari Buku Kas?')">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
              Keluar
            </a>
          </div>
        </div>
      </div>
    </div>
  </header>

  <main class="main-content">

    <!-- ============================================================ -->
    <!-- 1. HALAMAN BERANDA (OPSI B — TOP-NAV ETALASE ALA SAYURBOX)   -->
    <!-- ============================================================ -->
    <section id="page-beranda" class="page active">

      <!-- Fresh Produce Hero Summary Banner -->
      <div id="hero-banner" class="hero-banner reveal-1">
        <!-- Smooth Blue/Green Color Crossfade Layer -->
        <div class="hero-color-phase" aria-hidden="true"></div>
        <!-- Rotating Radial Sunburst Rays -->
        <div class="hero-rays" aria-hidden="true"></div>

        <!-- Floating Fresh Fruit Illustrations (Clean Flat Multi-Tone Vector, No Mouse Shift) -->
        <div class="hero-fruits-layer" id="hero-fruits-layer" aria-hidden="true">
          <!-- 1. Irisan Jeruk 8 Segmen (Top Center-Left) -->
          <div class="fruit-slot fruit-top" style="left:33%; top:-14px; width:82px; height:82px;">
            <svg class="fruit-svg anim-spin" viewBox="0 0 100 100" fill="none">
              <circle cx="50" cy="50" r="45" fill="currentColor"/>
              <circle cx="50" cy="50" r="39" fill="#FFFFFF" opacity="0.65"/>
              <g fill="currentColor">
                <path d="M52 15 A35 35 0 0 1 73 24 L53 46 Z"/>
                <path d="M76 27 A35 35 0 0 1 85 48 L55 48 Z"/>
                <path d="M85 52 A35 35 0 0 1 76 73 L55 52 Z"/>
                <path d="M73 76 A35 35 0 0 1 52 85 L52 55 Z"/>
                <path d="M48 85 A35 35 0 0 1 27 76 L48 55 Z"/>
                <path d="M24 73 A35 35 0 0 1 15 52 L45 52 Z"/>
                <path d="M15 48 A35 35 0 0 1 24 27 L45 48 Z"/>
                <path d="M27 24 A35 35 0 0 1 48 15 L48 46 Z"/>
              </g>
              <circle cx="50" cy="50" r="5" fill="#FFFFFF" opacity="0.85"/>
            </svg>
          </div>

          <!-- 2. Apel Segar + Daun Berurat (Top Center) -->
          <div class="fruit-slot fruit-top" style="left:45%; top:14px; width:88px; height:88px;">
            <svg class="fruit-svg anim-bob-a" style="animation-delay:-1.2s;" viewBox="0 0 100 100" fill="none">
              <!-- Tangkai -->
              <path d="M49 28 C48 20 44 14 39 11" stroke="rgba(0,35,20,0.38)" stroke-width="5" stroke-linecap="round"/>
              <!-- Daun dua warna -->
              <path d="M51 26 C52 14 63 8 76 11 C73 23 62 28 51 26 Z" fill="#FFFFFF" opacity="0.72"/>
              <path d="M53 24 C60 19 66 15 73 12" stroke="rgba(0,45,25,0.28)" stroke-width="2.2" stroke-linecap="round"/>
              <!-- Badan apel penuh -->
              <path d="M50 31 C40 24 22 28 19 46 C16 66 28 87 40 87 C45 87 47 83 50 83 C53 83 55 87 60 87 C72 87 84 66 81 46 C78 28 60 24 50 31 Z" fill="currentColor"/>
              <!-- Bayangan lekukan atas -->
              <path d="M42 32 C46 35 54 35 58 32" stroke="rgba(0,35,20,0.22)" stroke-width="3" stroke-linecap="round"/>
              <!-- Kilau buah -->
              <path d="M29 45 C27 52 28 59 31 64" stroke="#FFFFFF" stroke-width="4.5" stroke-linecap="round" opacity="0.62"/>
              <circle cx="34" cy="39" r="2.6" fill="#FFFFFF" opacity="0.62"/>
            </svg>
          </div>

          <!-- 3. Potongan Semangka 3 Lapis + Biji (Bottom Center) -->
          <div class="fruit-slot fruit-top" style="left:41%; bottom:-20px; width:104px; height:104px;">
            <svg class="fruit-svg anim-bob-b" style="animation-delay:-0.8s;" viewBox="0 0 100 100" fill="none">
              <!-- Kulit luar -->
              <path d="M8 34 A42 42 0 0 0 92 34 Z" fill="rgba(0,40,22,0.30)"/>
              <!-- Lapisan putih kulit dalam -->
              <path d="M14 34 A36 36 0 0 0 86 34 Z" fill="#FFFFFF" opacity="0.72"/>
              <!-- Daging buah -->
              <path d="M19 34 A31 31 0 0 0 81 34 Z" fill="currentColor"/>
              <!-- Biji tetes rapi -->
              <g fill="rgba(0,35,20,0.42)">
                <path d="M35 42 C33 46 34 49 36 49 C38 49 38 46 35 42 Z"/>
                <path d="M50 45 C48 49 49 52 51 52 C53 52 53 49 50 45 Z"/>
                <path d="M65 42 C63 46 64 49 66 49 C68 49 68 46 65 42 Z"/>
                <path d="M42 54 C40 57 41 60 43 60 C45 60 45 57 42 54 Z"/>
                <path d="M58 54 C56 57 57 60 59 60 C61 60 61 57 58 54 Z"/>
              </g>
            </svg>
          </div>

          <!-- 4. Nanas Segar bermahkota Daun (Right Top) -->
          <div class="fruit-slot fruit-mid" style="right:23%; top:-16px; width:80px; height:80px;">
            <svg class="fruit-svg anim-bob-a" style="animation-delay:-2.6s;" viewBox="0 0 100 100" fill="none">
              <!-- Mahkota daun nanas -->
              <path d="M50 34 C48 20 49 10 50 6 C53 13 55 23 53 34 Z" fill="#FFFFFF" opacity="0.72"/>
              <path d="M47 35 C39 22 33 16 29 14 C35 23 39 30 43 36 Z" fill="#FFFFFF" opacity="0.60"/>
              <path d="M53 35 C61 22 67 16 71 14 C65 23 61 30 57 36 Z" fill="#FFFFFF" opacity="0.60"/>
              <path d="M43 37 C34 29 26 26 22 26 C29 33 35 37 40 40 Z" fill="currentColor" opacity="0.85"/>
              <path d="M57 37 C66 29 74 26 78 26 C71 33 65 37 60 40 Z" fill="currentColor" opacity="0.85"/>
              <!-- Badan nanas -->
              <ellipse cx="50" cy="63" rx="25" ry="29" fill="currentColor"/>
              <!-- Pola silang halus -->
              <g stroke="rgba(0,38,22,0.22)" stroke-width="2.2" stroke-linecap="round">
                <path d="M31 50 L62 81"/>
                <path d="M38 40 L71 73"/>
                <path d="M27 62 L52 87"/>
                <path d="M69 50 L38 81"/>
                <path d="M62 40 L29 73"/>
                <path d="M73 62 L48 87"/>
              </g>
            </svg>
          </div>

          <!-- 5. Pisang Ramping Melengkung (Top Right Corner) -->
          <div class="fruit-slot fruit-top" style="right:2.5%; top:-6px; width:86px; height:86px;">
            <svg class="fruit-svg anim-bob-b" style="animation-delay:-3.4s;" viewBox="0 0 100 100" fill="none">
              <!-- Tangkai atas -->
              <path d="M72 15 L77 11 L80 16 L75 21 Z" fill="rgba(0,35,20,0.35)"/>
              <!-- Badan pisang -->
              <path d="M75 18 C79 38 69 65 44 79 C31 86 19 85 15 81 C13 78 16 74 21 72 C41 65 59 47 65 21 C66 16 74 14 75 18 Z" fill="currentColor"/>
              <!-- Garis lekuk terang -->
              <path d="M69 24 C67 45 54 64 31 75" stroke="#FFFFFF" stroke-width="3.5" stroke-linecap="round" opacity="0.58"/>
              <!-- Ujung bawah -->
              <circle cx="16" cy="80" r="2.6" fill="rgba(0,35,20,0.38)"/>
            </svg>
          </div>

          <!-- 6. Alpukat Belah Dua (Bottom Left-Center) -->
          <div class="fruit-slot fruit-mid" style="left:28%; bottom:-12px; width:74px; height:74px;">
            <svg class="fruit-svg anim-bob-a" style="animation-delay:-4.1s;" viewBox="0 0 100 100" fill="none">
              <!-- Kulit luar -->
              <path d="M50 10 C38 10 32 25 27 40 C20 57 20 82 37 89 C45 92 55 92 63 89 C80 82 80 57 73 40 C68 25 62 10 50 10 Z" fill="rgba(0,38,22,0.30)"/>
              <!-- Daging buah terang -->
              <path d="M50 16 C41 16 36 28 32 42 C26 57 26 78 40 84 C46 86 54 86 60 84 C74 78 74 57 68 42 C64 28 59 16 50 16 Z" fill="currentColor"/>
              <!-- Bagian dalam lebih lembut -->
              <path d="M50 23 C43 23 39 33 36 45 C31 58 32 74 43 79 C47 81 53 81 57 79 C68 74 69 58 64 45 C61 33 57 23 50 23 Z" fill="#FFFFFF" opacity="0.45"/>
              <!-- Biji alpukat -->
              <ellipse cx="50" cy="61" rx="13" ry="15" fill="rgba(0,35,20,0.35)"/>
              <ellipse cx="46" cy="56" rx="3.2" ry="5" transform="rotate(-20 46 56)" fill="#FFFFFF" opacity="0.45"/>
            </svg>
          </div>

          <!-- 7. Stroberi Manis (Top Left Background Depth) -->
          <div class="fruit-slot fruit-soft" style="left:16%; top:-14px; width:72px; height:72px;">
            <svg class="fruit-svg anim-bob-b" style="animation-delay:-1.9s;" viewBox="0 0 100 100" fill="none">
              <!-- Badan stroberi -->
              <path d="M23 36 C19 56 32 85 50 88 C68 85 81 56 77 36 C74 26 26 26 23 36 Z" fill="currentColor"/>
              <!-- Kelopak daun atas -->
              <path d="M50 16 L50 28 M31 32 C37 22 45 24 50 29 C55 24 63 22 69 32 C61 33 55 37 50 32 C45 37 39 33 31 32 Z" fill="#FFFFFF" opacity="0.72" stroke="#FFFFFF" stroke-width="2" stroke-linejoin="round"/>
              <!-- Biji-biji kecil -->
              <g fill="#FFFFFF" opacity="0.65">
                <ellipse cx="38" cy="46" rx="2" ry="3"/>
                <ellipse cx="50" cy="44" rx="2" ry="3"/>
                <ellipse cx="62" cy="46" rx="2" ry="3"/>
                <ellipse cx="43" cy="60" rx="2" ry="3"/>
                <ellipse cx="57" cy="60" rx="2" ry="3"/>
                <ellipse cx="50" cy="73" rx="2" ry="3"/>
              </g>
            </svg>
          </div>

          <!-- 8. Gugusan Anggur + Sulur (Bottom Left Edge) -->
          <div class="fruit-slot fruit-soft" style="left:1.5%; bottom:-20px; width:88px; height:88px;">
            <svg class="fruit-svg anim-bob-a" style="animation-delay:-4.8s;" viewBox="0 0 100 100" fill="none">
              <path d="M50 24 V11 C50 11 58 8 65 13" stroke="rgba(0,35,20,0.35)" stroke-width="4" stroke-linecap="round"/>
              <path d="M52 22 C58 14 68 14 74 20 C67 26 58 26 52 22 Z" fill="#FFFFFF" opacity="0.65"/>
              <!-- Butir anggur berlapis -->
              <g fill="currentColor">
                <circle cx="36" cy="36" r="10.5"/><circle cx="50" cy="34" r="10.5"/><circle cx="64" cy="36" r="10.5"/>
                <circle cx="30" cy="50" r="10.5"/><circle cx="44" cy="50" r="10.5"/><circle cx="58" cy="50" r="10.5"/><circle cx="70" cy="50" r="10"/>
                <circle cx="38" cy="64" r="10.5"/><circle cx="52" cy="64" r="10.5"/><circle cx="64" cy="64" r="10"/>
                <circle cx="45" cy="77" r="10"/><circle cx="57" cy="77" r="9.5"/>
                <circle cx="51" cy="87" r="8.5"/>
              </g>
              <!-- Kilau butir -->
              <g fill="#FFFFFF" opacity="0.48">
                <circle cx="33" cy="33" r="3"/><circle cx="47" cy="31" r="3"/><circle cx="61" cy="33" r="3"/>
                <circle cx="41" cy="47" r="3"/><circle cx="55" cy="47" r="3"/><circle cx="49" cy="61" r="3"/>
              </g>
            </svg>
          </div>

          <!-- 9. Mangga Tropis + Daun Runcing (Right Bottom Edge) -->
          <div class="fruit-slot fruit-soft" style="right:11%; bottom:-20px; width:82px; height:82px;">
            <svg class="fruit-svg anim-bob-b" style="animation-delay:-5.2s;" viewBox="0 0 100 100" fill="none">
              <path d="M56 18 C58 12 62 9 67 9" stroke="rgba(0,35,20,0.34)" stroke-width="4" stroke-linecap="round"/>
              <path d="M54 22 C43 13 30 14 22 22 C31 28 44 28 54 22 Z" fill="#FFFFFF" opacity="0.65"/>
              <path d="M56 22 C73 24 81 42 75 61 C69 78 52 90 36 86 C23 83 18 71 25 57 C32 43 38 20 56 22 Z" fill="currentColor"/>
              <path d="M40 42 C34 51 32 61 34 69" stroke="#FFFFFF" stroke-width="4.5" stroke-linecap="round" opacity="0.52"/>
            </svg>
          </div>
        </div>

        <!-- Subtle readability veil behind headline -->
        <div class="hero-readability" aria-hidden="true"></div>

        <div class="hero-left">
          <div class="hero-badge">
            <span class="hero-dot"></span>
            <span id="hero-bulan-badge">Kas Toko Segar</span>
          </div>
          <p class="hero-label" id="label-laba">Estimasi Laba Bulan Ini</p>
          <h1 class="hero-amount num" id="val-laba">Rp 0</h1>
          <p class="hero-sub">Penjualan dikurangi kulakan, operasional &amp; buah busuk</p>
          <div class="hero-ctas">
            <button type="button" class="btn btn-hero-masuk" onclick="bukaCatatCepat('pemasukan')">+ Uang Masuk</button>
            <button type="button" class="btn btn-hero-keluar" onclick="bukaCatatCepat('pengeluaran')">- Uang Keluar</button>
          </div>
        </div>

        <div class="hero-right">
          <article class="inset-kpi">
            <div class="inset-kpi-top">
              <span class="inset-kpi-label">Total Uang Masuk</span>
              <span class="ico-circle ico-green" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="17" y1="7" x2="7" y2="17"/><polyline points="17 17 7 17 7 7"/></svg>
              </span>
            </div>
            <p class="inset-kpi-val num text-primary" id="val-masuk">Rp 0</p>
            <span class="inset-kpi-sub">Penjualan tunai, QRIS &amp; transfer</span>
          </article>

          <article class="inset-kpi">
            <div class="inset-kpi-top">
              <span class="inset-kpi-label">Total Uang Keluar</span>
              <span class="ico-circle ico-orange" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
              </span>
            </div>
            <p class="inset-kpi-val num text-secondary" id="val-keluar">Rp 0</p>
            <span class="inset-kpi-sub">Kulakan buah &amp; biaya toko</span>
          </article>
        </div>
      </div>

      <!-- Middle Bento Row: Donut Cashflow + Perlu Perhatian -->
      <div class="bento-mid">
        <section class="card reveal-2" style="display:flex; flex-direction:column; justify-content:space-between;">
          <div>
            <h2 class="section-title">Ke Mana Uang Mengalir?</h2>
            <p class="section-sub" id="donut-sub">Ringkasan pemasukan &amp; pengeluaran bulan ini</p>
          </div>

          <div class="donut-wrap">
            <div class="donut-svg-box">
              <svg width="136" height="136" viewBox="0 0 136 136" aria-hidden="true">
                <circle cx="68" cy="68" r="50" fill="none" stroke="#EBF0E3" stroke-width="18"/>
                <circle id="arc-masuk" class="donut-arc" cx="68" cy="68" r="50" fill="none" stroke="#006037" stroke-width="18" stroke-linecap="butt" stroke-dasharray="0 314.16" stroke-dashoffset="0" transform="rotate(-90 68 68)"/>
                <circle id="arc-keluar" class="donut-arc" cx="68" cy="68" r="50" fill="none" stroke="#9E4300" stroke-width="18" stroke-linecap="butt" stroke-dasharray="0 314.16" stroke-dashoffset="0" transform="rotate(-90 68 68)"/>
              </svg>
              <div class="donut-center">
                <strong id="donut-center-pct" class="num">0%</strong>
                <span>Pemasukan</span>
              </div>
            </div>

            <div class="donut-legend">
              <div class="legend-row">
                <div class="legend-left">
                  <span class="dot" style="background:var(--primary);"></span>
                  <span>Pemasukan</span>
                </div>
                <strong id="pct-masuk" class="num text-primary">0%</strong>
              </div>
              <div class="legend-row">
                <div class="legend-left">
                  <span class="dot" style="background:var(--secondary);"></span>
                  <span>Kulakan &amp; Ops</span>
                </div>
                <strong id="pct-keluar" class="num text-secondary">0%</strong>
              </div>
              <div class="legend-row legend-divider">
                <span class="text-muted">Buah Busuk / Susut</span>
                <strong id="val-busuk-beranda" class="num text-tertiary">Rp 0</strong>
              </div>
            </div>
          </div>
        </section>

        <section class="card reveal-3">
          <div class="section-head">
            <div>
              <h2 class="section-title">Perlu Perhatian (Jatuh Tempo Terdekat)</h2>
            </div>
            <button type="button" class="link-primary" onclick="bukaHalaman('hutang')">Lihat Semua</button>
          </div>
          <div class="due-list" id="list-pengingat"></div>
        </section>
      </div>

      <!-- Bottom Bento Strip: Aksi Cepat -->
      <section class="reveal-4">
        <div class="section-head" style="margin-bottom:14px;">
          <h2 class="section-title">Aksi Cepat</h2>
        </div>
        <div class="aksi-grid">
          <button type="button" class="aksi-card tint-green" onclick="bukaCatatCepat('pemasukan')">
            <span class="ico-circle ico-green" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            </span>
            <div>
              <strong>Catat Uang Masuk</strong>
              <small>Penjualan tunai, QRIS, transfer</small>
            </div>
          </button>

          <button type="button" class="aksi-card tint-orange" onclick="bukaCatatCepat('pengeluaran')">
            <span class="ico-circle ico-orange" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            </span>
            <div>
              <strong>Catat Uang Keluar</strong>
              <small>Kulakan buah &amp; biaya toko</small>
            </div>
          </button>

          <button type="button" class="aksi-card tint-brown" onclick="bukaHalaman('hutang'); bukaModalTambahHutang();">
            <span class="ico-circle ico-brown" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </span>
            <div>
              <strong>Catat Hutang / Piutang Baru</strong>
              <small>Tagihan agen, pembeli, kasbon</small>
            </div>
          </button>

          <button type="button" class="aksi-card tint-green" onclick="bukaHalaman('laporan')">
            <span class="ico-circle ico-green" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            </span>
            <div>
              <strong>Cek Laporan &amp; Kirim WA</strong>
              <small>Ringkasan laba rugi &amp; Excel</small>
            </div>
          </button>
        </div>
      </section>
    </section>

    <!-- ============================================================ -->
    <!-- 2. HALAMAN CATAT TRANSAKSI                                   -->
    <!-- ============================================================ -->
    <section id="page-catat" class="page">
      <div class="page-intro reveal-1">
        <div>
          <h2>Catat Transaksi</h2>
          <p>Catat uang masuk penjualan atau pengeluaran toko harian dengan cepat</p>
        </div>
      </div>

      <div class="grid-catat">
        <div class="card reveal-2">
          <div class="mode-switch">
            <button type="button" class="mode-btn aktif-masuk" id="btn-mode-masuk" onclick="setModeCatat('pemasukan')">+ Uang Masuk</button>
            <button type="button" class="mode-btn" id="btn-mode-keluar" onclick="setModeCatat('pengeluaran')">- Uang Keluar</button>
          </div>

          <div class="form-group">
            <label class="form-label" for="input-nominal">Nominal (Rp)</label>
            <input type="number" inputmode="numeric" id="input-nominal" class="input-nominal" placeholder="0" oninput="updateNominalPreview('input-nominal', 'preview-nominal')">
            <div class="nominal-preview" id="preview-nominal">Masukkan angka tanpa titik, contoh: 150000</div>
            <div class="quick-nominal">
              <button type="button" class="quick-nom-btn" onclick="tambahNominalCepat(10000)">+10 rb</button>
              <button type="button" class="quick-nom-btn" onclick="tambahNominalCepat(50000)">+50 rb</button>
              <button type="button" class="quick-nom-btn" onclick="tambahNominalCepat(100000)">+100 rb</button>
              <button type="button" class="quick-nom-btn" onclick="tambahNominalCepat(500000)">+500 rb</button>
              <button type="button" class="quick-nom-btn" onclick="resetNominalCepat()">Reset</button>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Untuk Apa?</label>
            <div class="chips" id="chips-kategori"></div>
          </div>

          <div class="form-group">
            <label class="form-label">Cara Bayar</label>
            <div class="chips" id="chips-metode">
              <button type="button" class="chip selected" onclick="pilihMetode('tunai', this)">Tunai</button>
              <button type="button" class="chip" onclick="pilihMetode('transfer', this)">Transfer</button>
              <button type="button" class="chip" onclick="pilihMetode('qris', this)">QRIS</button>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="input-ket">Catatan Singkat (Opsional)</label>
            <input type="text" id="input-ket" placeholder="Contoh: Kulakan jeruk 2 peti">
          </div>

          <button type="button" class="btn btn-primary btn-pill btn-full" id="btn-simpan-trx" onclick="simpanTransaksi()">Simpan Catatan</button>
        </div>

        <div class="card reveal-3">
          <div class="section-head">
            <div>
              <h3 class="section-title" style="font-size:18px;">Catatan Hari Ini</h3>
              <p class="section-sub" id="sub-catat-hari-ini">Transaksi terbaru hari ini</p>
            </div>
            <button type="button" class="link-primary" onclick="bukaHalaman('laporan')">Semua Riwayat</button>
          </div>
          <div class="due-list" id="list-catat-hari-ini"></div>
        </div>
      </div>
    </section>

    <!-- ============================================================ -->
    <!-- 3. HALAMAN HUTANG & PIUTANG                                  -->
    <!-- ============================================================ -->
    <section id="page-hutang" class="page">
      <div class="page-intro reveal-1">
        <div>
          <h2>Hutang &amp; Piutang</h2>
          <p>Pantau tagihan agen buah, piutang pembeli, dan kasbon pegawai</p>
        </div>
      </div>

      <div class="toolbar reveal-1">
        <div class="pill-tabs">
          <button type="button" class="tab-btn active" onclick="muatHutang('hutang_dagang', this)">Hutang Agen</button>
          <button type="button" class="tab-btn" onclick="muatHutang('piutang_dagang', this)">Piutang Pembeli</button>
          <button type="button" class="tab-btn" onclick="muatHutang('piutang_lainnya', this)">Kasbon</button>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <button type="button" class="btn btn-outlined btn-pill" onclick="exportExcel('semua')">Export Excel</button>
          <button type="button" class="btn btn-primary btn-pill" onclick="bukaModalTambahHutang()">+ Catat Baru</button>
        </div>
      </div>

      <div class="summary-strip reveal-2">
        <div>
          <span class="text-muted" style="font-size:13px; display:block;">Total Sisa Belum Lunas</span>
          <strong id="hutang-total-sisa" class="num" style="font-family:var(--font-display); font-size:24px;">Rp 0</strong>
        </div>
        <span id="hutang-count-badge" class="badge badge-belum">0 tagihan aktif</span>
      </div>

      <div class="grid-hutang reveal-3" id="list-hutang"></div>
    </section>

    <!-- ============================================================ -->
    <!-- 4. HALAMAN LAPORAN & RIWAYAT                                 -->
    <!-- ============================================================ -->
    <section id="page-laporan" class="page">
      <div class="page-intro reveal-1">
        <div>
          <h2>Laporan &amp; Riwayat</h2>
          <p>Rekap laba rugi usaha, rincian biaya, dan daftar catatan transaksi</p>
        </div>
      </div>

      <div class="toolbar reveal-1">
        <div class="pill-tabs" id="tabs-laporan">
          <button type="button" class="tab-btn" data-periode="hari" onclick="muatLaporan('hari')">Hari Ini</button>
          <button type="button" class="tab-btn" data-periode="minggu" onclick="muatLaporan('minggu')">Minggu Ini</button>
          <button type="button" class="tab-btn active" data-periode="bulan" onclick="muatLaporan('bulan')">Bulan Ini</button>
          <button type="button" class="tab-btn" data-periode="semua" onclick="muatLaporan('semua')">Semua</button>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <button type="button" class="btn btn-outlined btn-pill" onclick="exportExcel()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#006037" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Export Excel (.xlsx)
          </button>
          <button type="button" class="btn btn-wa btn-pill" onclick="bagikanLaporanWA()">Bagikan ke WhatsApp</button>
        </div>
      </div>

      <div class="grid-laporan">
        <div id="box-laporan" class="card reveal-2"></div>

        <div class="card reveal-3" style="padding: 20px 0 8px;">
          <div class="section-head" style="padding: 0 22px 12px; margin-bottom: 0;">
            <h3 class="section-title" style="font-size:18px;">Riwayat Catatan Terakhir</h3>
            <span id="riwayat-count" class="badge badge-metode">0 catatan</span>
          </div>
          <div class="table-wrap" id="list-riwayat"></div>
        </div>
      </div>
    </section>

  </main>
</div>

<!-- NAVIGASI BAWAH (RESPONSIF LAYAR KECIL) -->
<nav class="mobile-nav" aria-label="Navigasi Mobile">
  <button class="active" data-page="beranda" onclick="bukaHalaman('beranda')">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/></svg>
    Beranda
  </button>
  <button data-page="catat" onclick="bukaHalaman('catat')">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
    Catat
  </button>
  <button data-page="hutang" onclick="bukaHalaman('hutang')">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
    Hutang
  </button>
  <button data-page="laporan" onclick="bukaHalaman('laporan')">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M18 17V9M13 17V5M8 17v-3"/></svg>
    Laporan
  </button>
</nav>

<!-- MODAL TAMBAH HUTANG / PIUTANG -->
<div class="modal-bg" id="modal-tambah-hp" onclick="if(event.target===this) tutupModal('modal-tambah-hp')">
  <div class="modal-box">
    <div class="modal-header">
      <h3 id="judul-modal-hp">Catat Baru</h3>
      <button type="button" class="modal-close" onclick="tutupModal('modal-tambah-hp')" aria-label="Tutup">&times;</button>
    </div>
    <div class="form-group">
      <label class="form-label" for="hp-nama">Nama Orang / Agen</label>
      <input type="text" id="hp-nama" placeholder="Contoh: Agen Mangga Pak Joko">
    </div>
    <div class="form-group">
      <label class="form-label" for="hp-wa">Nomor WhatsApp (Opsional, awali 62)</label>
      <input type="tel" id="hp-wa" placeholder="628123456789">
    </div>
    <div class="form-group">
      <label class="form-label" for="hp-nominal">Total Nominal (Rp)</label>
      <input type="number" inputmode="numeric" id="hp-nominal" placeholder="500000" oninput="updateNominalPreview('hp-nominal', 'preview-hp-nominal')">
      <div class="nominal-preview" id="preview-hp-nominal"></div>
    </div>
    <div class="form-group">
      <label class="form-label" for="hp-tempo">Tanggal Jatuh Tempo</label>
      <input type="date" id="hp-tempo">
    </div>
    <div class="form-group">
      <label class="form-label" for="hp-ket">Keterangan Barang / Keperluan</label>
      <input type="text" id="hp-ket" placeholder="Contoh: Mangga harum manis 2 peti">
    </div>
    <div class="grid-2" style="margin-top:20px;">
      <button type="button" class="btn btn-soft btn-pill" onclick="tutupModal('modal-tambah-hp')">Batal</button>
      <button type="button" class="btn btn-primary btn-pill" onclick="simpanHutangBaru()">Simpan</button>
    </div>
  </div>
</div>

<!-- MODAL BAYAR CICILAN -->
<div class="modal-bg" id="modal-bayar" onclick="if(event.target===this) tutupModal('modal-bayar')">
  <div class="modal-box">
    <div class="modal-header">
      <h3>Catat Bayar / Cicil</h3>
      <button type="button" class="modal-close" onclick="tutupModal('modal-bayar')" aria-label="Tutup">&times;</button>
    </div>
    <p id="bayar-info" style="margin:0 0 16px; background:var(--surface-low); border:1px solid var(--outline-variant); padding:12px 14px; border-radius:var(--radius-md); font-weight:600; color:var(--on-surface);"></p>
    <input type="hidden" id="bayar-id-hp">
    <div class="form-group">
      <label class="form-label" for="bayar-nominal">Nominal yang Dibayarkan (Rp)</label>
      <input type="number" inputmode="numeric" id="bayar-nominal" class="input-nominal" oninput="updateNominalPreview('bayar-nominal', 'preview-bayar-nominal')">
      <div class="nominal-preview" id="preview-bayar-nominal"></div>
    </div>
    <div class="grid-2" style="margin-top:20px;">
      <button type="button" class="btn btn-soft btn-pill" onclick="tutupModal('modal-bayar')">Batal</button>
      <button type="button" class="btn btn-primary btn-pill" onclick="prosesBayarHutang()">Simpan Bayar</button>
    </div>
  </div>
</div>

<!-- MODAL GANTI AKUN / PASSWORD -->
<div class="modal-bg" id="modal-ganti-pass" onclick="if(event.target===this) tutupModal('modal-ganti-pass')">
  <div class="modal-box">
    <div class="modal-header">
      <h3>Ganti Akun / Password</h3>
      <button type="button" class="modal-close" onclick="tutupModal('modal-ganti-pass')" aria-label="Tutup">&times;</button>
    </div>
    <div class="form-group">
      <label class="form-label" for="gp-username">Username</label>
      <input type="text" id="gp-username" value="<?php echo $loggedUsername; ?>" placeholder="Contoh: mama">
    </div>
    <div class="form-group">
      <label class="form-label" for="gp-lama">Password Saat Ini (Wajib)</label>
      <input type="password" id="gp-lama" style="width:100%; padding:12px 14px; border:1.5px solid var(--outline-variant); border-radius:var(--radius-md); font-size:15px;" placeholder="Masukkan password sekarang">
    </div>
    <div class="form-group">
      <label class="form-label" for="gp-baru">Password / PIN Baru (Kosongkan jika tidak diubah)</label>
      <input type="password" id="gp-baru" style="width:100%; padding:12px 14px; border:1.5px solid var(--outline-variant); border-radius:var(--radius-md); font-size:15px;" placeholder="Minimal 4 karakter">
    </div>
    <div class="grid-2" style="margin-top:20px;">
      <button type="button" class="btn btn-soft btn-pill" onclick="tutupModal('modal-ganti-pass')">Batal</button>
      <button type="button" class="btn btn-primary btn-pill" onclick="simpanGantiPassword()">Simpan Perubahan</button>
    </div>
  </div>
</div>

<script>
async function apiJson(url, options) {
  const resp = await fetch(url, options);
  if (resp.status === 401) {
    window.location.href = 'login.php';
    return { error: 'Sesi berakhir' };
  }
  return resp.json();
}

function toggleAccountMenu(e) {
  e.stopPropagation();
  document.getElementById('account-menu').classList.toggle('open');
}

function bukaModalGantiPassword() {
  document.getElementById('account-menu').classList.remove('open');
  document.getElementById('gp-lama').value = '';
  document.getElementById('gp-baru').value = '';
  document.getElementById('modal-ganti-pass').classList.add('open');
  setTimeout(() => document.getElementById('gp-lama').focus(), 60);
}

async function simpanGantiPassword() {
  const username_baru = document.getElementById('gp-username').value.trim();
  const password_lama = document.getElementById('gp-lama').value;
  const password_baru = document.getElementById('gp-baru').value;

  if (!password_lama) return showToast('Masukkan password saat ini dulu');

  const res = await apiJson('api.php?action=ganti_password', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ username_baru, password_lama, password_baru })
  });

  if (res.error) return showToast(res.error);
  if (res.username) {
    document.getElementById('account-name-label').textContent = res.username;
    document.getElementById('account-menu-user').textContent = res.username;
    document.getElementById('account-avatar').textContent = res.username.charAt(0).toUpperCase();
  }
  tutupModal('modal-ganti-pass');
  showToast(res.pesan || 'Berhasil diperbarui');
}

document.addEventListener('click', (e) => {
  const wrap = document.getElementById('account-wrap');
  if (wrap && !wrap.contains(e.target)) {
    document.getElementById('account-menu').classList.remove('open');
  }
});
const rp = (n) => 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');
const esc = (str) => String(str ?? '').replace(/[&<>"']/g, (m) => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
}[m]));

const formatTanggalPendek = (tglStr) => {
  if (!tglStr) return '-';
  const d = new Date(tglStr.replace(' ', 'T'));
  if (isNaN(d)) return tglStr;
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

const formatJam = (tglStr) => {
  if (!tglStr) return '';
  const d = new Date(tglStr.replace(' ', 'T'));
  if (isNaN(d)) return '';
  return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
};

const isLewatTempo = (tglStr) => {
  if (!tglStr) return false;
  const today = new Date();
  today.setHours(0, 0, 0, 0);
  const due = new Date(tglStr + 'T00:00:00');
  return due < today;
};

/* Animasi count-up angka Rupiah yang halus */
function animateRupiah(el, targetVal, duration = 520) {
  if (!el) return;
  const to = Math.round(Number(targetVal || 0));
  const from = Number(el.dataset.val || 0);
  el.dataset.val = to;

  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || from === to) {
    el.textContent = rp(to);
    return;
  }

  const start = performance.now();
  function tick(now) {
    const t = Math.min(1, (now - start) / duration);
    const eased = 1 - Math.pow(1 - t, 3);
    const current = Math.round(from + (to - from) * eased);
    el.textContent = rp(current);
    if (t < 1) requestAnimationFrame(tick);
    else el.textContent = rp(to);
  }
  requestAnimationFrame(tick);
}

let semuaKategori = [];
let modeCatat = 'pemasukan';
let idKategoriTerpilih = null;
let metodeBayar = 'tunai';
let tabHutangAktif = 'hutang_dagang';
let periodeLaporanAktif = 'bulan';
let dataLaporanTerakhir = null;
let cacheHutangMap = {};

function initTanggalHeader() {
  const now = new Date();
  const bulanTahun = now.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
  const tanggalLengkap = now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' });
  document.getElementById('header-tanggal').textContent = tanggalLengkap;
  document.getElementById('hero-bulan-badge').textContent = bulanTahun + ' • Kas Toko Segar';
  document.getElementById('donut-sub').textContent = 'Ringkasan pemasukan & pengeluaran ' + bulanTahun;
}

function showToast(msg) {
  const t = document.getElementById('toast');
  document.getElementById('toast-text').textContent = msg;
  t.classList.remove('show');
  void t.offsetWidth;
  t.classList.add('show');
  clearTimeout(t._timer);
  t._timer = setTimeout(() => t.classList.remove('show'), 2800);
}

function updateNominalPreview(inputId, previewId) {
  const val = Number(document.getElementById(inputId).value);
  const el = document.getElementById(previewId);
  if (!el) return;
  if (val > 0) {
    el.innerHTML = 'Terbaca: <strong style="color:var(--primary);">' + rp(val) + '</strong>';
  } else {
    el.textContent = inputId === 'input-nominal' ? 'Masukkan angka tanpa titik, contoh: 150000' : '';
  }
}

function tambahNominalCepat(tambah) {
  const inp = document.getElementById('input-nominal');
  const curr = Number(inp.value || 0);
  inp.value = curr + tambah;
  updateNominalPreview('input-nominal', 'preview-nominal');
}

function resetNominalCepat() {
  const inp = document.getElementById('input-nominal');
  inp.value = '';
  updateNominalPreview('input-nominal', 'preview-nominal');
  inp.focus();
}

/* Posisikan indikator Liquid Glass meluncur halus ke tab aktif */
function updatePillGlider(animate = true) {
  const nav = document.getElementById('pill-nav');
  const glider = document.getElementById('pill-glider');
  if (!nav || !glider) return;
  const activeBtn = nav.querySelector('button.active');
  if (!activeBtn || activeBtn.offsetWidth === 0) return;

  if (!animate) {
    glider.style.transition = 'none';
  }
  const x = activeBtn.offsetLeft - 5;
  glider.style.width = activeBtn.offsetWidth + 'px';
  glider.style.transform = `translate3d(${x}px, 0, 0)`;
  glider.style.opacity = '1';

  if (!animate) {
    void glider.offsetWidth;
    glider.style.transition = '';
  } else {
    glider.classList.add('is-gliding');
    clearTimeout(glider._t);
    glider._t = setTimeout(() => glider.classList.remove('is-gliding'), 420);
  }
}

function bukaHalaman(nama) {
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  const target = document.getElementById('page-' + nama);
  if (target) {
    void target.offsetWidth;
    target.classList.add('active');
  }

  document.querySelectorAll('[data-page]').forEach(b => {
    b.classList.toggle('active', b.getAttribute('data-page') === nama);
  });
  updatePillGlider(true);

  window.scrollTo({ top: 0, behavior: 'smooth' });

  if (nama === 'beranda') muatBeranda();
  if (nama === 'catat') {
    renderKategori();
    muatCatatHariIni();
  }
  if (nama === 'hutang') muatHutang(tabHutangAktif);
  if (nama === 'laporan') muatLaporan(periodeLaporanAktif);
}

function bukaCatatCepat(mode) {
  bukaHalaman('catat');
  setModeCatat(mode);
  setTimeout(() => document.getElementById('input-nominal').focus(), 100);
}

function updateDonut(masuk, keluar, buahBusuk) {
  const circumference = 2 * Math.PI * 50; // ~314.16
  const total = masuk + keluar;
  const pctMasuk = total > 0 ? Math.round((masuk / total) * 100) : 0;
  const pctKeluar = total > 0 ? (100 - pctMasuk) : 0;

  const lenMasuk = total > 0 ? (masuk / total) * circumference : 0;
  const lenKeluar = total > 0 ? (keluar / total) * circumference : 0;

  const arcMasuk = document.getElementById('arc-masuk');
  const arcKeluar = document.getElementById('arc-keluar');

  requestAnimationFrame(() => {
    arcMasuk.setAttribute('stroke-dasharray', `${lenMasuk.toFixed(2)} ${circumference.toFixed(2)}`);
    arcMasuk.setAttribute('stroke-dashoffset', '0');

    arcKeluar.setAttribute('stroke-dasharray', `${lenKeluar.toFixed(2)} ${circumference.toFixed(2)}`);
    arcKeluar.setAttribute('stroke-dashoffset', (-lenMasuk).toFixed(2));
  });

  document.getElementById('donut-center-pct').textContent = pctMasuk + '%';
  document.getElementById('pct-masuk').textContent = pctMasuk + '%';
  document.getElementById('pct-keluar').textContent = pctKeluar + '%';
  document.getElementById('val-busuk-beranda').textContent = rp(buahBusuk);
}

async function muatBeranda() {
  const res = await apiJson('api.php?action=dashboard');
  if (res.error) {
    showToast(res.error);
    return;
  }

  const r = res.ringkasan;
  const laba = Number(r.estimasi_laba || 0);
  const masuk = Number(r.total_masuk || 0);
  const keluar = Number(r.total_keluar || 0);
  const busuk = Number(r.total_buah_busuk || 0);
  const isLaba = laba >= 0;

  const banner = document.getElementById('hero-banner');
  banner.classList.toggle('is-rugi', !isLaba);
  document.getElementById('label-laba').textContent = isLaba ? 'Estimasi Laba Bulan Ini' : 'Estimasi Rugi Bulan Ini';

  animateRupiah(document.getElementById('val-laba'), Math.abs(laba), 560);
  animateRupiah(document.getElementById('val-masuk'), masuk, 520);
  animateRupiah(document.getElementById('val-keluar'), keluar, 520);
  updateDonut(masuk, keluar, busuk);

  const list = document.getElementById('list-pengingat');
  if (!res.pengingat || !res.pengingat.length) {
    list.innerHTML = '<div class="empty-state">Semua hutang &amp; piutang sudah lunas!</div>';
    return;
  }

  res.pengingat.forEach(p => { cacheHutangMap[p.id_hp] = p; });

  list.innerHTML = res.pengingat.map(p => {
    const telat = isLewatTempo(p.tanggal_jatuh_tempo);
    const labelJenis = p.jenis === 'hutang_dagang' ? 'Bayar ke Agen' : (p.jenis === 'piutang_dagang' ? 'Tagih Pembeli' : 'Kasbon Pegawai');
    return `
      <article class="due-item">
        <div>
          <div class="due-name">
            <span>${esc(p.nama)}</span>
            ${telat ? '<span class="badge badge-telat">Lewat Tempo</span>' : ''}
          </div>
          <div class="due-meta">${labelJenis} &bull; Tempo: ${formatTanggalPendek(p.tanggal_jatuh_tempo)}</div>
        </div>
        <div class="due-right">
          <span class="due-amount num">${rp(p.sisa_nominal)}</span>
          <button type="button" class="btn btn-primary btn-pill btn-sm" onclick="bukaModalBayarById(${p.id_hp})">Bayar</button>
        </div>
      </article>
    `;
  }).join('');
}

async function initKategori() {
  const data = await apiJson('api.php?action=kategori');
  if (Array.isArray(data)) {
    semuaKategori = data;
    renderKategori();
  }
}

function setModeCatat(mode) {
  modeCatat = mode;
  document.getElementById('btn-mode-masuk').className = 'mode-btn ' + (mode === 'pemasukan' ? 'aktif-masuk' : '');
  document.getElementById('btn-mode-keluar').className = 'mode-btn ' + (mode === 'pengeluaran' ? 'aktif-keluar' : '');
  const btnSimpan = document.getElementById('btn-simpan-trx');
  btnSimpan.className = 'btn btn-pill btn-full ' + (mode === 'pemasukan' ? 'btn-primary' : 'btn-secondary');
  btnSimpan.textContent = mode === 'pemasukan' ? 'Simpan Uang Masuk' : 'Simpan Uang Keluar';
  renderKategori();
}

function renderKategori() {
  const filtered = semuaKategori.filter(k => k.tipe === modeCatat);
  idKategoriTerpilih = filtered[0]?.id_kategori || null;
  document.getElementById('chips-kategori').innerHTML = filtered.map((k, idx) => `
    <button type="button" class="chip ${idx === 0 ? 'selected' : ''}" onclick="pilihKategori(${k.id_kategori}, this)">${esc(k.nama_kategori)}</button>
  `).join('');
}

function pilihKategori(id, el) {
  idKategoriTerpilih = id;
  document.querySelectorAll('#chips-kategori .chip').forEach(c => c.classList.remove('selected'));
  el.classList.add('selected');
}

function pilihMetode(m, el) {
  metodeBayar = m;
  document.querySelectorAll('#chips-metode .chip').forEach(c => c.classList.remove('selected'));
  el.classList.add('selected');
}

async function muatCatatHariIni() {
  const res = await apiJson('api.php?action=laporan&periode=hari');
  const box = document.getElementById('list-catat-hari-ini');
  const riw = res.riwayat || [];
  document.getElementById('sub-catat-hari-ini').textContent = riw.length + ' catatan hari ini';

  if (!riw.length) {
    box.innerHTML = '<div class="empty-state">Belum ada transaksi tercatat hari ini.</div>';
    return;
  }

  box.innerHTML = riw.slice(0, 8).map(t => `
    <div class="due-item">
      <div>
        <div class="due-name">${esc(t.nama_kategori)}</div>
        <div class="due-meta">${esc(t.keterangan || '-')} &bull; ${formatJam(t.tanggal)} &bull; <span style="text-transform:uppercase;">${esc(t.metode_bayar)}</span></div>
      </div>
      <div class="due-amount num ${t.tipe === 'pemasukan' ? 'text-primary' : 'text-secondary'}">
        ${t.tipe === 'pemasukan' ? '+' : '-'} ${rp(t.nominal)}
      </div>
    </div>
  `).join('');
}

async function simpanTransaksi() {
  const nominal = Number(document.getElementById('input-nominal').value);
  if (!nominal || nominal <= 0) return showToast('Masukkan nominal uang terlebih dahulu');

  const res = await apiJson('api.php?action=tambah_transaksi', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      id_kategori: idKategoriTerpilih,
      tipe: modeCatat,
      nominal,
      metode_bayar: metodeBayar,
      keterangan: document.getElementById('input-ket').value.trim()
    })
  });

  if (res.status === 'ok') {
    document.getElementById('input-nominal').value = '';
    document.getElementById('input-ket').value = '';
    updateNominalPreview('input-nominal', 'preview-nominal');
    showToast(res.pesan);
    muatCatatHariIni();
    muatBeranda();
  }
}

async function muatHutang(jenis, btn) {
  tabHutangAktif = jenis;
  if (btn) {
    document.querySelectorAll('#page-hutang .tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
  }
  const data = await apiJson('api.php?action=hutang_piutang&jenis=' + jenis);
  if (!Array.isArray(data)) return;
  const box = document.getElementById('list-hutang');

  const aktif = data.filter(d => d.status !== 'lunas');
  const totalSisa = aktif.reduce((acc, d) => acc + Number(d.sisa_nominal || 0), 0);
  const elTotal = document.getElementById('hutang-total-sisa');
  elTotal.className = 'num ' + (jenis === 'hutang_dagang' ? 'text-secondary' : 'text-primary');
  animateRupiah(elTotal, totalSisa, 420);
  document.getElementById('hutang-count-badge').textContent = aktif.length + ' tagihan aktif';

  if (!data.length) {
    box.innerHTML = '<div class="card empty-state" style="grid-column:1 / -1;">Belum ada catatan di bagian ini.</div>';
    return;
  }

  data.forEach(d => { cacheHutangMap[d.id_hp] = d; });

  box.innerHTML = data.map(d => {
    const total = Number(d.total_nominal) || 1;
    const sisa = Number(d.sisa_nominal) || 0;
    const terbayar = Math.max(0, total - sisa);
    const persen = Math.min(100, Math.round((terbayar / total) * 100));
    const telat = d.status !== 'lunas' && isLewatTempo(d.tanggal_jatuh_tempo);
    const waText = 'Halo ' + d.nama + ', izin mengingatkan sisa tagihan buah sebesar ' + rp(d.sisa_nominal) + '. Terima kasih.';

    return `
      <div class="card" style="display:flex; flex-direction:column; justify-content:space-between;">
        <div>
          <div class="row-between" style="margin-bottom:6px;">
            <strong style="font-family:var(--font-display); font-size:17px;">${esc(d.nama)}</strong>
            <span class="badge ${d.status === 'lunas' ? 'badge-lunas' : (telat ? 'badge-telat' : 'badge-belum')}">
              ${telat ? 'LEWAT TEMPO' : esc(d.status.replace('_', ' ').toUpperCase())}
            </span>
          </div>
          <div style="font-size:13px; color:var(--on-surface-variant); margin-bottom:12px;">
            ${esc(d.keterangan || 'Tanpa keterangan')} &bull; Tempo: <strong>${formatTanggalPendek(d.tanggal_jatuh_tempo)}</strong>
          </div>
          <div class="row-between" style="align-items:baseline;">
            <div>
              <span class="text-muted" style="font-size:12px; display:block;">Sisa Tagihan</span>
              <span class="num" style="font-family:var(--font-display); font-size:22px; font-weight:700;">${rp(sisa)}</span>
            </div>
            <div style="text-align:right;">
              <span class="text-muted" style="font-size:12px; display:block;">Total Awal</span>
              <span class="num" style="font-family:var(--font-display); font-size:14px; font-weight:600; color:var(--on-surface-variant);">${rp(total)}</span>
            </div>
          </div>
          <div class="progress-track" title="Terbayar ${persen}%">
            <div class="progress-fill" data-pct="${persen}" style="width:0%;"></div>
          </div>
        </div>
        ${d.status !== 'lunas' ? `
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-pill btn-sm" onclick="bukaModalBayarById(${d.id_hp})">Catat Bayar / Cicil</button>
            ${jenis !== 'hutang_dagang' && d.no_hp ? `<a class="btn btn-wa btn-pill btn-sm" target="_blank" rel="noopener" href="https://wa.me/${encodeURIComponent(d.no_hp)}?text=${encodeURIComponent(waText)}">Ingatkan WA</a>` : ''}
          </div>
        ` : `<span class="text-primary" style="font-family:var(--font-display); font-size:13px; font-weight:600;">Sudah lunas</span>`}
      </div>
    `;
  }).join('');

  /* Animasi pengisian progress bar setelah render */
  requestAnimationFrame(() => {
    box.querySelectorAll('.progress-fill').forEach(bar => {
      bar.style.width = bar.dataset.pct + '%';
    });
  });
}

function bukaModalTambahHutang() {
  const label = {
    hutang_dagang: 'Hutang Agen Baru',
    piutang_dagang: 'Piutang Pembeli Baru',
    piutang_lainnya: 'Kasbon / Piutang Baru'
  };
  document.getElementById('judul-modal-hp').textContent = label[tabHutangAktif];
  document.getElementById('hp-tempo').value = new Date().toISOString().split('T')[0];
  document.getElementById('preview-hp-nominal').textContent = '';
  document.getElementById('modal-tambah-hp').classList.add('open');
  setTimeout(() => document.getElementById('hp-nama').focus(), 60);
}

async function simpanHutangBaru() {
  const nama = document.getElementById('hp-nama').value.trim();
  const total_nominal = Number(document.getElementById('hp-nominal').value);
  if (!nama || !total_nominal) return showToast('Nama dan nominal wajib diisi');

  const res = await apiJson('api.php?action=tambah_hutang', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      jenis: tabHutangAktif,
      nama,
      total_nominal,
      no_hp: document.getElementById('hp-wa').value.trim(),
      tanggal_jatuh_tempo: document.getElementById('hp-tempo').value,
      keterangan: document.getElementById('hp-ket').value.trim()
    })
  });

  if (res.status === 'ok') {
    tutupModal('modal-tambah-hp');
    document.getElementById('hp-nama').value = '';
    document.getElementById('hp-wa').value = '';
    document.getElementById('hp-nominal').value = '';
    document.getElementById('hp-ket').value = '';
    showToast(res.pesan);
    muatHutang(tabHutangAktif);
    muatBeranda();
  }
}

function bukaModalBayarById(id) {
  const item = cacheHutangMap[id];
  if (!item) return;
  document.getElementById('bayar-id-hp').value = item.id_hp;
  document.getElementById('bayar-info').textContent = `${item.nama} — Sisa tagihan: ${rp(item.sisa_nominal)}`;
  document.getElementById('bayar-nominal').value = item.sisa_nominal;
  updateNominalPreview('bayar-nominal', 'preview-bayar-nominal');
  document.getElementById('modal-bayar').classList.add('open');
  setTimeout(() => document.getElementById('bayar-nominal').focus(), 60);
}

async function prosesBayarHutang() {
  const res = await apiJson('api.php?action=bayar_hutang', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      id_hp: document.getElementById('bayar-id-hp').value,
      nominal_bayar: Number(document.getElementById('bayar-nominal').value)
    })
  });

  if (res.error) return showToast(res.error);
  tutupModal('modal-bayar');
  showToast(res.pesan);
  muatBeranda();
  muatHutang(tabHutangAktif);
}

function tutupModal(id) {
  document.getElementById(id).classList.remove('open');
}

async function muatLaporan(periode) {
  periodeLaporanAktif = periode;
  document.querySelectorAll('#tabs-laporan .tab-btn').forEach(b => {
    b.classList.toggle('active', b.getAttribute('data-periode') === periode);
  });

  const res = await apiJson('api.php?action=laporan&periode=' + periode);
  if (!res || !res.laporan) return;
  const l = res.laporan;
  dataLaporanTerakhir = { periode, ...l };
  const laba = Number(l.laba_rugi_bersih || 0);
  const isLaba = laba >= 0;
  const pend = Number(l.total_pendapatan || 0);
  const kul = Number(l.total_kulakan || 0);
  const ops = Number(l.total_operasional || 0);
  const bsk = Number(l.total_buah_busuk || 0);
  const maxBiaya = Math.max(pend, kul + ops + bsk, 1);

  const boxLap = document.getElementById('box-laporan');
  boxLap.innerHTML = `
    <div class="lap-hero ${isLaba ? 'laba' : 'rugi'}">
      <div style="font-family:var(--font-display); font-size:13px; font-weight:600; opacity:0.9;">${isLaba ? 'LABA BERSIH USAHA' : 'RUGI BERSIH USAHA'}</div>
      <div class="num" style="font-family:var(--font-display); font-size:32px; font-weight:700; margin-top:4px;">${rp(Math.abs(laba))}</div>
    </div>

    <div class="row-between" style="font-size:15px;">
      <strong>Total Penjualan</strong>
      <strong class="text-primary num">${rp(pend)}</strong>
    </div>
    <hr class="garis">

    <div style="margin-bottom:12px;">
      <div class="row-between"><span>Belanja Kulakan Buah</span><strong class="text-secondary num">- ${rp(kul)}</strong></div>
      <div class="mini-bar-track"><div class="mini-bar-fill" data-w="${Math.min(100, Math.round((kul / maxBiaya) * 100))}" style="width:0%; background:var(--secondary);"></div></div>
    </div>

    <div style="margin-bottom:12px;">
      <div class="row-between"><span>Biaya Operasional</span><strong class="text-secondary num">- ${rp(ops)}</strong></div>
      <div class="mini-bar-track"><div class="mini-bar-fill" data-w="${Math.min(100, Math.round((ops / maxBiaya) * 100))}" style="width:0%; background:#FF8843;"></div></div>
    </div>

    <div>
      <div class="row-between"><span>Buah Busuk / Susut</span><strong class="text-tertiary num">- ${rp(bsk)}</strong></div>
      <div class="mini-bar-track"><div class="mini-bar-fill" data-w="${Math.min(100, Math.round((bsk / maxBiaya) * 100))}" style="width:0%; background:var(--tertiary);"></div></div>
    </div>

    <hr class="garis">
    <small class="text-muted">*Kasbon pegawai tidak memotong perhitungan laba/rugi usaha.</small>
  `;

  requestAnimationFrame(() => {
    boxLap.querySelectorAll('.mini-bar-fill').forEach(b => {
      b.style.width = b.dataset.w + '%';
    });
  });

  document.getElementById('riwayat-count').textContent = res.riwayat.length + ' catatan';

  if (!res.riwayat.length) {
    document.getElementById('list-riwayat').innerHTML = '<div class="empty-state">Belum ada catatan pada periode ini.</div>';
    return;
  }

  document.getElementById('list-riwayat').innerHTML = `
    <table class="trx-table">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Kategori &amp; Keterangan</th>
          <th>Metode</th>
          <th style="text-align:right;">Nominal</th>
          <th style="text-align:right;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        ${res.riwayat.map(t => `
          <tr>
            <td style="white-space:nowrap;">
              <div style="font-family:var(--font-display); font-weight:600;">${formatTanggalPendek(t.tanggal)}</div>
              <small class="text-muted mono">${formatJam(t.tanggal)}</small>
            </td>
            <td>
              <strong style="font-family:var(--font-display);">${esc(t.nama_kategori)}</strong>
              <div style="font-size:13px; color:var(--on-surface-variant);">${esc(t.keterangan || '-')}</div>
            </td>
            <td><span class="badge badge-metode">${esc(t.metode_bayar)}</span></td>
            <td style="text-align:right; white-space:nowrap;">
              <strong class="num ${t.tipe === 'pemasukan' ? 'text-primary' : 'text-secondary'}" style="font-family:var(--font-display);">
                ${t.tipe === 'pemasukan' ? '+' : '-'} ${rp(t.nominal)}
              </strong>
            </td>
            <td style="text-align:right;">
              <button type="button" class="btn btn-hapus btn-pill btn-sm" onclick="hapusTransaksi(${t.id_transaksi})">Hapus</button>
            </td>
          </tr>
        `).join('')}
      </tbody>
    </table>
  `;
}

async function hapusTransaksi(id) {
  if (!confirm('Yakin ingin menghapus catatan ini?')) return;
  await apiJson('api.php?action=hapus_transaksi', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id_transaksi: id })
  });
  showToast('Catatan dihapus');
  muatLaporan(periodeLaporanAktif);
  muatBeranda();
}

function exportExcel(periodeOverride) {
  const p = periodeOverride || periodeLaporanAktif || 'bulan';
  showToast('Menyiapkan & mengunduh file Excel...');
  window.location.href = 'export_excel.php?periode=' + encodeURIComponent(p);
}

function bagikanLaporanWA() {
  if (!dataLaporanTerakhir) return;
  const l = dataLaporanTerakhir;
  const status = l.laba_rugi_bersih >= 0 ? 'LABA' : 'RUGI';
  const teks = `*Laporan Toko Buah (${l.periode.toUpperCase()})*\nPenjualan: ${rp(l.total_pendapatan)}\nKulakan: ${rp(l.total_kulakan)}\nOperasional: ${rp(l.total_operasional)}\nBuah Busuk: ${rp(l.total_buah_busuk)}\n------------------\n*${status} BERSIH: ${rp(Math.abs(l.laba_rugi_bersih))}*`;
  window.open('https://wa.me/?text=' + encodeURIComponent(teks), '_blank');
}

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-bg.open').forEach(m => m.classList.remove('open'));
  }
});

window.addEventListener('resize', () => updatePillGlider(false));
if (document.fonts && document.fonts.ready) {
  document.fonts.ready.then(() => updatePillGlider(false));
}

initTanggalHeader();
updatePillGlider(false);
initKategori();
muatBeranda();
</script>
</body>
</html>
