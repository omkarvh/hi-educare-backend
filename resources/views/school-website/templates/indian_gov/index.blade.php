{{-- Indian Gov Style Template --}}
@extends('school-website.layouts.base')

@section('page_title', 'Home')

@section('template_styles')
<style>
  @import url('https://fonts.googleapis.com/css2?family=Yatra+One&family=Tiro+Devanagari+Hindi:ital@0;1&family=Rajdhani:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700;800&display=swap');

  :root {
    --saffron: #FF6B00;
    --saffron-light: #FF9500;
    --india-green: #0B6B3A;
    --india-green-light: #138808;
    --navy: var(--sw-primary, #003087);
    --navy-deep: var(--sw-secondary, #001A52);
    --gold: var(--sw-accent, #C8991A);
    --gold-light: #F5C842;
    --cream: #FFF8EE;
    --ashoka: #1B4FD8;
    --white: #ffffff;
    --text-dark: #0D1B2A;
    --text-mid: #334155;
    --red-accent: #C0392B;
  }

  * { margin: 0; padding: 0; box-sizing: border-box; }
  html { scroll-behavior: smooth; }

  body {
    font-family: 'Poppins', sans-serif;
    background: #fff;
    color: var(--text-dark);
    overflow-x: hidden;
  }

  /* ══ TRICOLOR TOP BAR ══ */
  .tricolor-bar {
    height: 6px;
    background: linear-gradient(to right, var(--saffron) 33.33%, white 33.33%, white 66.66%, var(--india-green) 66.66%);
  }

  /* ══ GOV HEADER ══ */
  .gov-header {
    background: linear-gradient(135deg, var(--navy-deep) 0%, var(--navy) 60%, #0B4F9E 100%);
    padding: 12px 0 10px;
    border-bottom: 3px solid var(--gold);
    position: relative;
    overflow: hidden;
  }
  .gov-header::before {
    content: '';
    position: absolute;
    inset: 0;
    background: repeating-linear-gradient(45deg, transparent, transparent 30px, rgba(255,255,255,0.015) 30px, rgba(255,255,255,0.015) 60px);
  }
  .gov-header-inner {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 24px;
    display: flex;
    align-items: center;
    gap: 20px;
    position: relative;
  }
  .emblem-wrap {
    width: 72px;
    height: 72px;
    flex-shrink: 0;
  }
  .emblem-svg { width: 100%; height: 100%; }
  .school-title-block { flex: 1; }
  .school-hindi {
    font-family: 'Tiro Devanagari Hindi', serif;
    font-size: 20px;
    color: var(--gold-light);
    line-height: 1.2;
    letter-spacing: 0.5px;
    text-shadow: 0 2px 8px rgba(0,0,0,0.4);
  }
  .school-english {
    font-family: 'Rajdhani', sans-serif;
    font-size: 28px;
    font-weight: 700;
    color: #fff;
    letter-spacing: 2px;
    text-transform: uppercase;
    line-height: 1;
    text-shadow: 0 2px 10px rgba(0,0,0,0.5);
  }
  .school-tagline {
    font-size: 11px;
    color: rgba(255,255,255,0.75);
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-top: 4px;
    font-weight: 300;
  }
  .gov-badges {
    display: flex;
    flex-direction: column;
    gap: 6px;
    align-items: flex-end;
  }
  .badge-pill {
    background: rgba(255,255,255,0.12);
    border: 1px solid rgba(255,255,255,0.25);
    color: #fff;
    font-size: 10px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    padding: 4px 12px;
    border-radius: 20px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 600;
  }
  .badge-pill.gold { background: var(--gold); color: var(--navy-deep); border-color: var(--gold); }

  /* ══ NAV ══ */
  nav {
    background: var(--cream);
    border-bottom: 2px solid var(--saffron);
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 2px 20px rgba(0,0,0,0.12);
  }
  .nav-inner {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 24px;
    display: flex;
    align-items: center;
    gap: 0;
  }
  .nav-link {
    padding: 14px 18px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 600;
    font-size: 14px;
    letter-spacing: 1px;
    text-transform: uppercase;
    color: var(--navy);
    text-decoration: none;
    border-bottom: 3px solid transparent;
    transition: all 0.25s;
    position: relative;
  }
  .nav-link:hover { color: var(--saffron); border-bottom-color: var(--saffron); }
  .nav-link.active { color: var(--saffron); border-bottom-color: var(--saffron); }
  .nav-cta {
    margin-left: auto;
    background: var(--saffron);
    color: #fff;
    padding: 9px 24px;
    border-radius: 6px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    font-size: 13px;
    letter-spacing: 2px;
    text-transform: uppercase;
    text-decoration: none;
    transition: all 0.25s;
    border: 2px solid var(--saffron);
    animation: pulse-cta 2.5s infinite;
  }
  @keyframes pulse-cta {
    0%,100% { box-shadow: 0 0 0 0 rgba(255,107,0,0.4); }
    50% { box-shadow: 0 0 0 8px rgba(255,107,0,0); }
  }
  .nav-cta:hover { background: var(--navy); border-color: var(--navy); }

  /* ══ MARQUEE ══ */
  .marquee-wrap {
    background: var(--navy-deep);
    border-bottom: 2px solid var(--gold);
    padding: 8px 0;
    overflow: hidden;
    display: flex;
    align-items: center;
  }
  .marquee-label {
    background: var(--saffron);
    color: #fff;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    font-size: 12px;
    letter-spacing: 2px;
    text-transform: uppercase;
    padding: 4px 16px;
    white-space: nowrap;
    flex-shrink: 0;
    margin-right: 0;
  }
  .marquee-track {
    display: flex;
    animation: marquee-scroll 38s linear infinite;
    white-space: nowrap;
  }
  .marquee-track:hover { animation-play-state: paused; }
  @keyframes marquee-scroll {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); }
  }
  .marquee-item {
    color: var(--gold-light);
    font-family: 'Rajdhani', sans-serif;
    font-size: 14px;
    font-weight: 500;
    letter-spacing: 0.5px;
    padding: 0 32px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
  }
  .marquee-dot { color: var(--saffron); font-size: 18px; line-height: 1; }

  /* ══ HERO ══ */
  .hero {
    background: linear-gradient(160deg, var(--navy-deep) 0%, #0A2456 40%, #0E3B7E 70%, #153D7A 100%);
    min-height: 85vh;
    display: flex;
    align-items: center;
    position: relative;
    overflow: hidden;
  }
  .hero-bg-pattern {
    position: absolute;
    inset: 0;
    background-image: 
      radial-gradient(circle at 20% 50%, rgba(255,107,0,0.08) 0%, transparent 60%),
      radial-gradient(circle at 80% 20%, rgba(11,107,58,0.1) 0%, transparent 50%),
      radial-gradient(circle at 60% 80%, rgba(200,153,26,0.06) 0%, transparent 50%);
  }
  .chakra-bg {
    position: absolute;
    right: -100px;
    top: 50%;
    transform: translateY(-50%);
    width: 600px;
    height: 600px;
    opacity: 0.04;
    animation: spin-slow 80s linear infinite;
  }
  @keyframes spin-slow { to { transform: translateY(-50%) rotate(360deg); } }

  .floating-shapes {
    position: absolute;
    inset: 0;
    pointer-events: none;
  }
  .fs {
    position: absolute;
    border-radius: 50%;
    opacity: 0.06;
    animation: float-shape 8s ease-in-out infinite;
  }
  .fs1 { width: 300px; height: 300px; background: var(--saffron); top: -80px; left: -80px; animation-delay: 0s; }
  .fs2 { width: 200px; height: 200px; background: var(--gold); bottom: -60px; right: 200px; animation-delay: 3s; }
  .fs3 { width: 150px; height: 150px; background: var(--india-green); top: 40%; left: 30%; animation-delay: 5s; }
  @keyframes float-shape {
    0%,100% { transform: translateY(0) scale(1); }
    50% { transform: translateY(-30px) scale(1.05); }
  }

  .hero-inner {
    max-width: 1200px;
    margin: 0 auto;
    padding: 60px 24px;
    display: grid;
    grid-template-columns: 1.2fr 0.8fr;
    gap: 60px;
    align-items: center;
    position: relative;
    z-index: 2;
  }
  .hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,165,0,0.4);
    color: var(--gold-light);
    font-size: 11px;
    font-family: 'Rajdhani', sans-serif;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    font-weight: 600;
    padding: 6px 16px;
    border-radius: 30px;
    margin-bottom: 20px;
  }
  .badge-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--saffron); animation: blink 1.5s infinite; }
  @keyframes blink { 0%,100%{opacity:1}50%{opacity:0.3} }
  .hero h1 {
    font-family: 'Yatra One', cursive;
    font-size: 54px;
    line-height: 1.1;
    color: #fff;
    margin-bottom: 10px;
    text-shadow: 0 4px 20px rgba(0,0,0,0.4);
  }
  .hero h1 span.saffron { color: var(--saffron-light); }
  .hero h1 span.gold { color: var(--gold-light); }
  .hero-sub {
    font-family: 'Rajdhani', sans-serif;
    font-size: 18px;
    color: rgba(255,255,255,0.8);
    letter-spacing: 1.5px;
    text-transform: uppercase;
    margin-bottom: 20px;
    font-weight: 500;
  }
  .hero-desc {
    font-size: 15px;
    color: rgba(255,255,255,0.65);
    line-height: 1.75;
    margin-bottom: 32px;
    max-width: 480px;
  }
  .hero-btns { display: flex; gap: 14px; flex-wrap: wrap; }
  .btn-primary {
    background: linear-gradient(135deg, var(--saffron) 0%, #FF4500 100%);
    color: #fff;
    padding: 14px 32px;
    border-radius: 8px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    font-size: 15px;
    letter-spacing: 2px;
    text-transform: uppercase;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s;
    box-shadow: 0 8px 24px rgba(255,107,0,0.35);
  }
  .btn-primary:hover { transform: translateY(-3px); box-shadow: 0 14px 30px rgba(255,107,0,0.45); }
  .btn-outline {
    background: transparent;
    color: #fff;
    padding: 14px 32px;
    border-radius: 8px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 600;
    font-size: 15px;
    letter-spacing: 2px;
    text-transform: uppercase;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s;
    border: 2px solid rgba(255,255,255,0.4);
  }
  .btn-outline:hover { border-color: var(--gold-light); color: var(--gold-light); }

  /* Stats flying */
  .hero-stats {
    display: flex;
    gap: 16px;
    margin-top: 40px;
    flex-wrap: wrap;
  }
  .stat-chip {
    display: flex;
    flex-direction: column;
    align-items: center;
    background: rgba(255,255,255,0.07);
    border: 1px solid rgba(255,255,255,0.15);
    border-radius: 12px;
    padding: 14px 20px;
    min-width: 90px;
    transition: all 0.3s;
  }
  .stat-chip:hover { background: rgba(255,255,255,0.12); transform: translateY(-4px); }
  .stat-num {
    font-family: 'Rajdhani', sans-serif;
    font-size: 26px;
    font-weight: 700;
    color: var(--gold-light);
  }
  .stat-lbl { font-size: 10px; color: rgba(255,255,255,0.6); letter-spacing: 1px; text-transform: uppercase; }

  /* Hero right — card stack */
  .hero-cards {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
    position: relative;
  }
  .hcard {
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 16px;
    padding: 22px 18px;
    transition: all 0.35s;
    cursor: default;
    position: relative;
    overflow: hidden;
  }
  .hcard::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    border-radius: 16px 16px 0 0;
  }
  .hcard.saffron::before { background: var(--saffron); }
  .hcard.green::before { background: var(--india-green-light); }
  .hcard.gold::before { background: var(--gold); }
  .hcard.blue::before { background: var(--ashoka); }
  .hcard:hover { background: rgba(255,255,255,0.11); transform: translateY(-5px) scale(1.02); border-color: rgba(255,255,255,0.25); }
  .hcard-icon { font-size: 32px; margin-bottom: 10px; }
  .hcard-title {
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    font-size: 15px;
    color: #fff;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
  }
  .hcard-desc { font-size: 11px; color: rgba(255,255,255,0.55); line-height: 1.5; }
  .hcard.large { grid-column: span 2; display: flex; align-items: center; gap: 16px; }
  .hcard.large .hcard-icon { font-size: 42px; flex-shrink: 0; }

  /* ══ SECTION TITLE ══ */
  .section-wrap { padding: 80px 24px; max-width: 1200px; margin: 0 auto; }
  .section-title-block { text-align: center; margin-bottom: 56px; }
  .sec-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255,107,0,0.1);
    color: var(--saffron);
    border: 1px solid rgba(255,107,0,0.3);
    font-size: 11px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    padding: 5px 16px;
    border-radius: 30px;
    margin-bottom: 16px;
  }
  .sec-title {
    font-family: 'Yatra One', cursive;
    font-size: 42px;
    color: var(--navy-deep);
    line-height: 1.1;
    margin-bottom: 14px;
  }
  .sec-title span { color: var(--saffron); }
  .sec-desc {
    font-size: 15px;
    color: var(--text-mid);
    max-width: 580px;
    margin: 0 auto;
    line-height: 1.75;
  }
  .title-line {
    width: 80px;
    height: 4px;
    background: linear-gradient(90deg, var(--saffron), var(--gold));
    border-radius: 2px;
    margin: 16px auto 0;
  }

  /* ══ CLASSES SECTION ══ */
  .classes-section { background: var(--cream); }
  .classes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 16px;
  }
  .class-card {
    background: #fff;
    border-radius: 16px;
    padding: 24px 18px;
    text-align: center;
    border: 2px solid transparent;
    transition: all 0.35s;
    cursor: pointer;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    position: relative;
    overflow: hidden;
  }
  .class-card::after {
    content: '';
    position: absolute;
    bottom: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--saffron), var(--gold));
    transform: scaleX(0);
    transition: transform 0.35s;
  }
  .class-card:hover { border-color: var(--saffron); transform: translateY(-6px); box-shadow: 0 16px 32px rgba(255,107,0,0.15); }
  .class-card:hover::after { transform: scaleX(1); }
  .class-emoji { font-size: 38px; margin-bottom: 12px; display: block; }
  .class-label {
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    font-size: 16px;
    color: var(--navy);
    margin-bottom: 4px;
  }
  .class-sub { font-size: 11px; color: #888; letter-spacing: 0.5px; }
  .class-tag {
    display: inline-block;
    margin-top: 8px;
    background: rgba(255,107,0,0.1);
    color: var(--saffron);
    font-size: 10px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    padding: 3px 10px;
    border-radius: 20px;
  }

  /* ══ MARQUEE 2 — SUBJECTS ══ */
  .subjects-marquee { background: var(--navy-deep); padding: 14px 0; overflow: hidden; }
  .sm-track {
    display: flex;
    gap: 0;
    animation: marquee-scroll2 25s linear infinite;
    width: max-content;
  }
  @keyframes marquee-scroll2 {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); }
  }
  .sm-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0 30px;
    font-family: 'Rajdhani', sans-serif;
    font-size: 16px;
    font-weight: 600;
    color: rgba(255,255,255,0.85);
    letter-spacing: 1px;
    white-space: nowrap;
  }
  .sm-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--saffron); flex-shrink: 0; }

  /* ══ FEATURES ══ */
  .features-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
  }
  .feat-card {
    background: #fff;
    border: 1px solid #eee;
    border-radius: 20px;
    padding: 32px 28px;
    transition: all 0.35s;
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 16px rgba(0,0,0,0.05);
  }
  .feat-card::before {
    content: '';
    position: absolute;
    top: -60px; right: -60px;
    width: 160px; height: 160px;
    border-radius: 50%;
    opacity: 0.07;
    transition: all 0.5s;
  }
  .feat-card.c1::before { background: var(--saffron); }
  .feat-card.c2::before { background: var(--india-green); }
  .feat-card.c3::before { background: var(--navy); }
  .feat-card.c4::before { background: var(--gold); }
  .feat-card.c5::before { background: var(--red-accent); }
  .feat-card.c6::before { background: var(--ashoka); }
  .feat-card:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(0,0,0,0.12); }
  .feat-card:hover::before { transform: scale(1.5); opacity: 0.12; }
  .feat-icon-wrap {
    width: 58px; height: 58px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    margin-bottom: 20px;
  }
  .feat-card.c1 .feat-icon-wrap { background: rgba(255,107,0,0.12); }
  .feat-card.c2 .feat-icon-wrap { background: rgba(11,107,58,0.12); }
  .feat-card.c3 .feat-icon-wrap { background: rgba(0,48,135,0.12); }
  .feat-card.c4 .feat-icon-wrap { background: rgba(200,153,26,0.12); }
  .feat-card.c5 .feat-icon-wrap { background: rgba(192,57,43,0.12); }
  .feat-card.c6 .feat-icon-wrap { background: rgba(27,79,216,0.12); }
  .feat-title {
    font-family: 'Rajdhani', sans-serif;
    font-size: 20px;
    font-weight: 700;
    color: var(--navy-deep);
    margin-bottom: 10px;
    letter-spacing: 0.3px;
  }
  .feat-desc { font-size: 13.5px; color: var(--text-mid); line-height: 1.7; }

  /* ══ ANNOUNCEMENTS TICKER ══ */
  .notice-section {
    background: linear-gradient(135deg, #FFF5E6 0%, #FFFBF0 100%);
    border-top: 3px solid var(--gold);
    border-bottom: 3px solid var(--gold);
    padding: 50px 0;
    overflow: hidden;
    position: relative;
  }
  .notice-inner { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
  .notice-header {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 28px;
  }
  .notice-icon {
    width: 50px; height: 50px;
    background: var(--saffron);
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 24px;
    flex-shrink: 0;
  }
  .notice-title {
    font-family: 'Yatra One', cursive;
    font-size: 30px;
    color: var(--navy-deep);
  }
  .notice-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
  }
  .notice-card {
    background: #fff;
    border-radius: 14px;
    padding: 20px;
    border-left: 4px solid var(--saffron);
    box-shadow: 0 4px 16px rgba(0,0,0,0.06);
    transition: all 0.3s;
  }
  .notice-card:nth-child(2) { border-left-color: var(--india-green); }
  .notice-card:nth-child(3) { border-left-color: var(--navy); }
  .notice-card:hover { transform: translateX(6px); }
  .notice-date {
    font-size: 11px;
    color: #aaa;
    font-family: 'Rajdhani', sans-serif;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 6px;
  }
  .notice-text {
    font-size: 14px;
    color: var(--text-dark);
    line-height: 1.6;
    font-weight: 500;
  }
  .notice-tag {
    display: inline-block;
    margin-top: 8px;
    font-size: 10px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    padding: 3px 10px;
    border-radius: 20px;
  }
  .n-exam { background: rgba(255,107,0,0.1); color: var(--saffron); }
  .n-event { background: rgba(11,107,58,0.1); color: var(--india-green); }
  .n-holiday { background: rgba(0,48,135,0.1); color: var(--navy); }

  /* ══ ACHIEVEMENTS ══ */
  .achievements-section {
    background: linear-gradient(135deg, var(--navy-deep) 0%, var(--navy) 100%);
    padding: 70px 0;
    position: relative;
    overflow: hidden;
  }
  .achievements-section::before {
    content: '';
    position: absolute;
    inset: 0;
    background: repeating-linear-gradient(135deg, transparent, transparent 50px, rgba(255,255,255,0.015) 50px, rgba(255,255,255,0.015) 100px);
  }
  .ach-inner { max-width: 1200px; margin: 0 auto; padding: 0 24px; position: relative; }
  .ach-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 24px;
    margin-top: 48px;
  }
  .ach-item {
    text-align: center;
    padding: 32px 20px;
    border-radius: 20px;
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.12);
    transition: all 0.35s;
  }
  .ach-item:hover { background: rgba(255,255,255,0.1); transform: translateY(-8px); }
  .ach-num {
    font-family: 'Yatra One', cursive;
    font-size: 52px;
    color: var(--gold-light);
    line-height: 1;
    margin-bottom: 6px;
  }
  .ach-label {
    font-family: 'Rajdhani', sans-serif;
    font-size: 15px;
    font-weight: 600;
    color: rgba(255,255,255,0.8);
    letter-spacing: 1px;
    text-transform: uppercase;
  }
  .ach-icon { font-size: 36px; margin-bottom: 12px; display: block; }

  /* ══ TESTIMONIALS ══ */
  .testi-section { background: #F8FAFF; padding: 80px 0; }
  .testi-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
    margin-top: 48px;
  }
  .testi-card {
    background: #fff;
    border-radius: 20px;
    padding: 28px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.07);
    border: 1px solid #eef;
    transition: all 0.35s;
    position: relative;
  }
  .testi-card::before {
    content: '"';
    font-family: 'Yatra One', cursive;
    font-size: 80px;
    color: var(--saffron);
    opacity: 0.15;
    position: absolute;
    top: 10px; left: 20px;
    line-height: 1;
  }
  .testi-card:hover { transform: translateY(-6px); box-shadow: 0 16px 36px rgba(0,0,0,0.12); }
  .testi-text {
    font-size: 14px;
    color: var(--text-mid);
    line-height: 1.75;
    margin-bottom: 20px;
    font-style: italic;
    position: relative;
    z-index: 1;
  }
  .testi-person { display: flex; align-items: center; gap: 12px; }
  .testi-avatar {
    width: 44px; height: 44px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    font-size: 16px;
    color: #fff;
    flex-shrink: 0;
  }
  .av1 { background: linear-gradient(135deg, var(--saffron), #FF4500); }
  .av2 { background: linear-gradient(135deg, var(--india-green), #0A4F2B); }
  .av3 { background: linear-gradient(135deg, var(--navy), #0A1B52); }
  .testi-name { font-family: 'Rajdhani', sans-serif; font-weight: 700; font-size: 15px; color: var(--navy-deep); }
  .testi-role { font-size: 12px; color: #aaa; }
  .stars { color: var(--gold); font-size: 14px; letter-spacing: 2px; margin-bottom: 12px; }

  /* ══ MOVING PHOTO STRIP ══ */
  .photo-strip { overflow: hidden; padding: 20px 0; background: var(--cream); }
  .photo-track {
    display: flex;
    gap: 16px;
    animation: photo-scroll 30s linear infinite;
    width: max-content;
  }
  @keyframes photo-scroll { 0%{transform:translateX(0)} 100%{transform:translateX(-50%)} }
  .photo-card {
    width: 200px; height: 140px;
    border-radius: 16px;
    background: linear-gradient(135deg, var(--navy) 0%, #1a3a6e 100%);
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-size: 40px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
  }
  .photo-card-label {
    font-family: 'Rajdhani', sans-serif;
    font-size: 13px;
    font-weight: 700;
    color: rgba(255,255,255,0.9);
    letter-spacing: 1px;
    text-transform: uppercase;
    text-align: center;
    padding: 0 8px;
  }
  .photo-card:nth-child(odd) { background: linear-gradient(135deg, var(--india-green) 0%, #0A3D22 100%); }
  .photo-card:nth-child(3n) { background: linear-gradient(135deg, #6B2D8B 0%, #3D1155 100%); }
  .photo-card:nth-child(4n) { background: linear-gradient(135deg, var(--saffron) 0%, #CC4400 100%); }

  /* ══ ADMISSIONS CTA ══ */
  .cta-section {
    background: linear-gradient(135deg, var(--saffron) 0%, #FF4500 50%, var(--red-accent) 100%);
    padding: 70px 24px;
    text-align: center;
    position: relative;
    overflow: hidden;
  }
  .cta-section::before {
    content: '';
    position: absolute;
    inset: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.06'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
  }
  .cta-title {
    font-family: 'Yatra One', cursive;
    font-size: 46px;
    color: #fff;
    margin-bottom: 16px;
    text-shadow: 0 4px 16px rgba(0,0,0,0.2);
    position: relative;
  }
  .cta-sub {
    font-size: 17px;
    color: rgba(255,255,255,0.88);
    margin-bottom: 36px;
    font-family: 'Rajdhani', sans-serif;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    font-weight: 500;
    position: relative;
  }
  .cta-btns { display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; position: relative; }
  .btn-white {
    background: #fff;
    color: var(--saffron);
    padding: 16px 40px;
    border-radius: 10px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 800;
    font-size: 16px;
    letter-spacing: 2px;
    text-transform: uppercase;
    text-decoration: none;
    transition: all 0.3s;
    box-shadow: 0 8px 24px rgba(0,0,0,0.2);
  }
  .btn-white:hover { transform: translateY(-4px) scale(1.02); box-shadow: 0 16px 36px rgba(0,0,0,0.25); }
  .btn-ghost-white {
    background: transparent;
    color: #fff;
    padding: 16px 40px;
    border-radius: 10px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    font-size: 16px;
    letter-spacing: 2px;
    text-transform: uppercase;
    text-decoration: none;
    border: 2px solid rgba(255,255,255,0.6);
    transition: all 0.3s;
  }
  .btn-ghost-white:hover { border-color: #fff; background: rgba(255,255,255,0.1); }

  /* ══ FOOTER ══ */
  footer {
    background: var(--navy-deep);
    padding: 56px 24px 0;
    color: rgba(255,255,255,0.75);
  }
  .footer-inner {
    max-width: 1200px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr;
    gap: 40px;
    padding-bottom: 40px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
  }
  .footer-logo {
    font-family: 'Yatra One', cursive;
    font-size: 26px;
    color: #fff;
    margin-bottom: 14px;
  }
  .footer-tagline { font-size: 13px; line-height: 1.7; margin-bottom: 20px; }
  .footer-socials { display: flex; gap: 10px; }
  .social-btn {
    width: 38px; height: 38px;
    border-radius: 10px;
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.15);
    display: flex; align-items: center; justify-content: center;
    font-size: 16px;
    transition: all 0.3s;
    cursor: pointer;
    text-decoration: none;
  }
  .social-btn:hover { background: var(--saffron); border-color: var(--saffron); }
  .footer-col-title {
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    font-size: 14px;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: #fff;
    margin-bottom: 18px;
    position: relative;
    padding-bottom: 10px;
  }
  .footer-col-title::after {
    content: '';
    position: absolute;
    bottom: 0; left: 0;
    width: 30px; height: 2px;
    background: var(--saffron);
    border-radius: 2px;
  }
  .footer-links { list-style: none; display: flex; flex-direction: column; gap: 10px; padding: 0; }
  .footer-links li a {
    color: rgba(255,255,255,0.6);
    text-decoration: none;
    font-size: 13px;
    transition: all 0.25s;
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .footer-links li a::before { content: '›'; color: var(--saffron); font-size: 16px; }
  .footer-links li a:hover { color: var(--gold-light); padding-left: 4px; }
  .footer-bottom {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 12px;
    color: rgba(255,255,255,0.4);
    flex-wrap: wrap;
    gap: 10px;
  }
  .footer-bottom span { color: var(--gold-light); }

  /* Scroll animations */
  .reveal {
    opacity: 0;
    transform: translateY(30px);
    transition: opacity 0.7s ease, transform 0.7s ease;
  }
  .reveal.visible { opacity: 1; transform: translateY(0); }
  .reveal-delay-1 { transition-delay: 0.1s; }
  .reveal-delay-2 { transition-delay: 0.2s; }
  .reveal-delay-3 { transition-delay: 0.3s; }
  .reveal-delay-4 { transition-delay: 0.4s; }
  .reveal-delay-5 { transition-delay: 0.5s; }

  /* Counter animation */
  .count-num { display: inline-block; }

  .nav-login {
    margin-left: 12px;
    background: transparent;
    color: var(--navy);
    padding: 7px 18px;
    border-radius: 6px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    font-size: 13px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    text-decoration: none;
    border: 2px solid var(--navy);
    transition: all 0.25s;
  }
  .nav-login:hover { background: var(--navy); color: #fff; }

  /* ══ LOGIN MODAL ══ */
  .modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,10,40,0.72);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(6px);
  }
  .modal-overlay.open { display: flex; animation: fadeIn 0.25s ease; }
  @keyframes fadeIn { from{opacity:0} to{opacity:1} }
  .login-modal {
    background: #fff;
    border-radius: 24px;
    width: 100%;
    max-width: 460px;
    margin: 20px;
    overflow: hidden;
    box-shadow: 0 32px 80px rgba(0,0,0,0.35);
    animation: slideUp 0.3s ease;
    position: relative;
  }
  @keyframes slideUp { from{transform:translateY(40px);opacity:0} to{transform:translateY(0);opacity:1} }
  .modal-header {
    background: linear-gradient(135deg, var(--navy-deep), var(--navy));
    padding: 28px 32px 24px;
    position: relative;
  }
  .modal-emblem { font-size: 36px; margin-bottom: 8px; display: block; }
  .modal-school-name {
    font-family: 'Yatra One', cursive;
    font-size: 20px;
    color: #fff;
    margin-bottom: 2px;
  }
  .modal-subtitle { font-size: 12px; color: rgba(255,255,255,0.6); letter-spacing: 1px; text-transform: uppercase; }
  .modal-close {
    position: absolute;
    top: 16px; right: 16px;
    width: 32px; height: 32px;
    border-radius: 50%;
    background: rgba(255,255,255,0.15);
    border: none;
    color: #fff;
    font-size: 18px;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    transition: all 0.2s;
  }
  .modal-close:hover { background: rgba(255,255,255,0.3); }
  .modal-tricolor { height: 4px; background: linear-gradient(to right, var(--saffron) 33.33%, white 33.33%, white 66.66%, var(--india-green) 66.66%); }
  .modal-body { padding: 28px 32px 32px; }
  .login-tabs { display: flex; gap: 0; background: #f4f6fa; border-radius: 10px; padding: 4px; margin-bottom: 24px; }
  .ltab {
    flex: 1;
    padding: 9px 8px;
    border: none;
    background: transparent;
    border-radius: 8px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    font-size: 13px;
    letter-spacing: 1px;
    text-transform: uppercase;
    color: #888;
    cursor: pointer;
    transition: all 0.25s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
  }
  .ltab.active { background: #fff; color: var(--navy); box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
  .ltab:hover:not(.active) { color: var(--navy); }
  .login-field { margin-bottom: 18px; }
  .login-field label {
    display: block;
    font-size: 12px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: var(--text-mid);
    margin-bottom: 7px;
  }
  .login-field input {
    width: 100%;
    padding: 12px 16px;
    border: 1.5px solid #e0e4ee;
    border-radius: 10px;
    font-family: 'Poppins', sans-serif;
    font-size: 14px;
    color: var(--text-dark);
    transition: all 0.25s;
    outline: none;
    background: #fafbff;
  }
  .login-field input:focus { border-color: var(--navy); background: #fff; box-shadow: 0 0 0 3px rgba(0,48,135,0.1); }
  .login-field input::placeholder { color: #bbb; }
  .login-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
  .login-remember { display: flex; align-items: center; gap: 7px; font-size: 13px; color: var(--text-mid); cursor: pointer; }
  .login-remember input { width: auto; }
  .login-forgot { font-size: 13px; color: var(--saffron); text-decoration: none; font-weight: 600; }
  .login-forgot:hover { text-decoration: underline; }
  .btn-login {
    width: 100%;
    padding: 14px;
    background: linear-gradient(135deg, var(--navy-deep), var(--navy));
    color: #fff;
    border: none;
    border-radius: 10px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    font-size: 16px;
    letter-spacing: 2px;
    text-transform: uppercase;
    cursor: pointer;
    transition: all 0.3s;
  }
  .btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,48,135,0.3); }
  .login-divider { display: flex; align-items: center; gap: 12px; margin: 20px 0; }
  .login-divider span { font-size: 12px; color: #aaa; white-space: nowrap; }
  .login-divider::before, .login-divider::after { content:''; flex:1; height:1px; background:#eee; }
  .login-help {
    text-align: center;
    font-size: 12.5px;
    color: #999;
    margin-top: 16px;
  }
  .login-help a { color: var(--saffron); text-decoration: none; font-weight: 600; }
  .login-success {
    display: none;
    text-align: center;
    padding: 20px 0;
  }
  .login-success .success-icon { font-size: 52px; margin-bottom: 12px; display: block; }
  .login-success h3 { font-family: 'Yatra One', cursive; font-size: 24px; color: var(--navy-deep); margin-bottom: 8px; }
  .login-success p { font-size: 14px; color: #888; }
  .portal-tabs { display: none; }
  .portal-tabs.show { display: flex; flex-direction: column; gap: 12px; }
  .portal-btn {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 20px;
    border-radius: 12px;
    border: 1.5px solid #e0e4ee;
    background: #fafbff;
    cursor: pointer;
    transition: all 0.25s;
    text-decoration: none;
  }
  .portal-btn:hover { border-color: var(--navy); background: #f0f4ff; transform: translateX(6px); }
  .portal-icon { font-size: 28px; flex-shrink: 0; }
  .portal-label { font-family: 'Rajdhani', sans-serif; font-weight: 700; font-size: 15px; color: var(--navy-deep); }
  .portal-desc { font-size: 12px; color: #aaa; margin-top: 2px; }
  .portal-arrow { margin-left: auto; color: #ccc; font-size: 20px; }

  /* ══ GALLERY SECTION ══ */
  .gallery-section { background: var(--navy-deep); padding: 80px 0; }
  .gallery-inner { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
  .gallery-filters {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    justify-content: center;
    margin-bottom: 36px;
  }
  .gf-btn {
    padding: 8px 20px;
    border-radius: 30px;
    border: 1.5px solid rgba(255,255,255,0.2);
    background: transparent;
    color: rgba(255,255,255,0.65);
    font-family: 'Rajdhani', sans-serif;
    font-weight: 600;
    font-size: 13px;
    letter-spacing: 1px;
    text-transform: uppercase;
    cursor: pointer;
    transition: all 0.25s;
  }
  .gf-btn.active, .gf-btn:hover { background: var(--saffron); border-color: var(--saffron); color: #fff; }
  .gallery-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    grid-auto-rows: 180px;
    gap: 14px;
  }
  .g-item {
    border-radius: 16px;
    overflow: hidden;
    position: relative;
    cursor: pointer;
    transition: all 0.35s;
  }
  .g-item:hover { transform: scale(1.03); z-index: 2; }
  .g-item.wide { grid-column: span 2; }
  .g-item.tall { grid-row: span 2; }
  .g-face {
    width: 100%; height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    font-size: 44px;
    position: relative;
  }
  .g-item:nth-child(1) .g-face { background: linear-gradient(135deg, #FF6B00, #CC3300); }
  .g-item:nth-child(2) .g-face { background: linear-gradient(135deg, #0B6B3A, #074523); }
  .g-item:nth-child(3) .g-face { background: linear-gradient(135deg, #003087, #001552); }
  .g-item:nth-child(4) .g-face { background: linear-gradient(135deg, #6B2D8B, #3D1A52); }
  .g-item:nth-child(5) .g-face { background: linear-gradient(135deg, #C8991A, #8B6A0D); }
  .g-item:nth-child(6) .g-face { background: linear-gradient(135deg, #1B4FD8, #0F2E8A); }
  .g-item:nth-child(7) .g-face { background: linear-gradient(135deg, #D43F2A, #8B2318); }
  .g-item:nth-child(8) .g-face { background: linear-gradient(135deg, #138808, #0A5405); }
  .g-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0.65);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.35s;
    padding: 12px;
    text-align: center;
  }
  .g-item:hover .g-overlay { opacity: 1; }
  .g-overlay-title {
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    font-size: 15px;
    color: #fff;
    letter-spacing: 1px;
    margin-bottom: 4px;
  }
  .g-overlay-sub { font-size: 12px; color: rgba(255,255,255,0.7); }
  .g-label {
    position: absolute;
    bottom: 12px; left: 12px;
    background: rgba(0,0,0,0.55);
    color: #fff;
    font-family: 'Rajdhani', sans-serif;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
    padding: 4px 10px;
    border-radius: 8px;
  }

  /* ══ CONTACT SECTION ══ */
  .contact-section { background: var(--cream); padding: 80px 0; }
  .contact-inner { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
  .contact-grid { display: grid; grid-template-columns: 1fr 1.4fr; gap: 48px; align-items: start; }
  .contact-info-title {
    font-family: 'Yatra One', cursive;
    font-size: 34px;
    color: var(--navy-deep);
    margin-bottom: 16px;
    line-height: 1.2;
  }
  .contact-info-desc { font-size: 14px; color: var(--text-mid); line-height: 1.75; margin-bottom: 32px; }
  .cinfo-item {
    display: flex;
    gap: 16px;
    align-items: flex-start;
    margin-bottom: 22px;
  }
  .cinfo-icon {
    width: 46px; height: 46px;
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
  }
  .ci1 { background: rgba(255,107,0,0.12); }
  .ci2 { background: rgba(0,48,135,0.12); }
  .ci3 { background: rgba(11,107,58,0.12); }
  .ci4 { background: rgba(200,153,26,0.12); }
  .cinfo-label { font-family: 'Rajdhani', sans-serif; font-weight: 700; font-size: 13px; letter-spacing: 1px; text-transform: uppercase; color: #aaa; margin-bottom: 3px; }
  .cinfo-value { font-size: 14px; color: var(--text-dark); font-weight: 500; line-height: 1.5; }
  .map-box {
    margin-top: 28px;
    border-radius: 16px;
    overflow: hidden;
    border: 3px solid var(--gold);
    background: linear-gradient(135deg, var(--navy-deep), var(--navy));
    height: 160px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 10px;
    cursor: pointer;
    transition: all 0.3s;
  }
  .map-box:hover { border-color: var(--saffron); }
  .map-box span { font-size: 36px; }
  .map-label { font-family: 'Rajdhani', sans-serif; font-weight: 600; color: rgba(255,255,255,0.8); font-size: 14px; letter-spacing: 1px; }

  .contact-form-card {
    background: #fff;
    border-radius: 24px;
    padding: 36px;
    box-shadow: 0 8px 40px rgba(0,0,0,0.1);
    border: 1px solid #eee;
    position: relative;
    overflow: hidden;
  }
  .contact-form-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 5px;
    background: linear-gradient(90deg, var(--saffron), var(--gold), var(--india-green));
  }
  .form-title {
    font-family: 'Yatra One', cursive;
    font-size: 24px;
    color: var(--navy-deep);
    margin-bottom: 6px;
  }
  .form-sub { font-size: 13px; color: #aaa; margin-bottom: 26px; }
  .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
  .form-group { margin-bottom: 18px; }
  .form-group label {
    display: block;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 700;
    font-size: 11px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: var(--text-mid);
    margin-bottom: 7px;
  }
  .form-group label span { color: var(--saffron); }
  .form-group input, .form-group select, .form-group textarea {
    width: 100%;
    padding: 12px 16px;
    border: 1.5px solid #e4e8f0;
    border-radius: 10px;
    font-family: 'Poppins', sans-serif;
    font-size: 14px;
    color: var(--text-dark);
    background: #fafbff;
    outline: none;
    transition: all 0.25s;
    resize: vertical;
  }
  .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
    border-color: var(--saffron);
    background: #fff;
    box-shadow: 0 0 0 3px rgba(255,107,0,0.1);
  }
  .form-group select { appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23aaa' d='M6 8L1 3h10z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 16px center; }
  .form-group textarea { min-height: 100px; }
  .form-check { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 22px; }
  .form-check input { margin-top: 3px; flex-shrink: 0; }
  .form-check label { font-size: 13px; color: var(--text-mid); line-height: 1.5; }
  .form-check label a { color: var(--saffron); }
  .btn-submit {
    width: 100%;
    padding: 15px;
    background: linear-gradient(135deg, var(--saffron) 0%, #CC3300 100%);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 800;
    font-size: 16px;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 6px 20px rgba(255,107,0,0.3);
  }
  .btn-submit:hover { transform: translateY(-3px); box-shadow: 0 12px 30px rgba(255,107,0,0.4); }
  .form-sent { display: none; text-align: center; padding: 30px 0; }
  .form-sent .sent-icon { font-size: 56px; margin-bottom: 14px; display: block; animation: bounce 0.6s ease; }
  @keyframes bounce { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-14px)} }
  .form-sent h3 { font-family: 'Yatra One', cursive; font-size: 26px; color: var(--india-green); margin-bottom: 8px; }
  .form-sent p { font-size: 14px; color: #888; line-height: 1.6; }

  @media(max-width:992px){
    .hero-inner { grid-template-columns: 1fr; gap: 40px; }
    .hero-cards { display: none; }
    .hero h1 { font-size: 38px; }
    .features-grid { grid-template-columns: 1fr 1fr; }
    .ach-grid { grid-template-columns: repeat(2, 1fr); }
    .testi-grid { grid-template-columns: 1fr; }
    .notice-grid { grid-template-columns: 1fr; }
    .contact-grid { grid-template-columns: 1fr; }
    .gallery-grid { grid-template-columns: repeat(2, 1fr); }
    .g-item.wide { grid-column: span 1; }
    .footer-inner { grid-template-columns: 1fr 1fr; gap: 30px; }
  }

  @media(max-width:576px){
    .features-grid { grid-template-columns: 1fr; }
    .ach-grid { grid-template-columns: 1fr; }
    .footer-inner { grid-template-columns: 1fr; }
    .gallery-grid { grid-template-columns: 1fr; }
    .g-item.tall { grid-row: span 1; }
    .nav-inner { flex-wrap: wrap; justify-content: center; }
    .nav-link { padding: 10px 12px; font-size: 12px; }
    .nav-cta { margin: 10px auto; width: 100%; text-align: center; }
  }
</style>
@endsection

@section('content')

@php
    $isSlugPreview = request()->is('s/*');
    $getRoute = function(string $name, array $params = []) use ($isSlugPreview, $school) {
        if ($isSlugPreview) {
            return route($name . '.slug', array_merge(['school_slug' => $school->slug], $params));
        }
        return route($name, $params);
    };
@endphp

<!-- ══ LOGIN MODAL ══ -->
<div class="modal-overlay" id="loginModal" onclick="if(event.target===this)closeLogin()">
  <div class="login-modal">
    <div class="modal-header">
      <button class="modal-close" onclick="closeLogin()">✕</button>
      <span class="modal-emblem">🏛</span>
      <div class="modal-school-name">{{ $school->name }}</div>
      <div class="modal-subtitle">Student & Staff Portal Login</div>
    </div>
    <div class="modal-tricolor"></div>
    <div class="modal-body">
      <div class="portal-tabs show" id="portalLinks">
        <a class="portal-btn" href="{{ route('login') }}">
          <span class="portal-icon">🎒</span>
          <div class="portal-info">
            <div class="portal-label">Student Portal</div>
            <div class="portal-desc">Access your classes, exams & reports</div>
          </div>
          <span class="portal-arrow">›</span>
        </a>
        <a class="portal-btn" href="{{ route('login') }}">
          <span class="portal-icon">👩‍🏫</span>
          <div class="portal-info">
            <div class="portal-label">Faculty & Staff Login</div>
            <div class="portal-desc">Manage attendance, marks & notifications</div>
          </div>
          <span class="portal-arrow">›</span>
        </a>
      </div>
      <p class="login-help">Need help? Contact school administration.</p>
    </div>
  </div>
</div>

<!-- Tricolor Bar -->
<div class="tricolor-bar"></div>

<!-- Gov Header -->
<div class="gov-header">
  <div class="gov-header-inner">
    <div class="emblem-wrap">
      <svg class="emblem-svg" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
        <circle cx="50" cy="35" r="28" fill="none" stroke="#C8991A" stroke-width="2.5"/>
        <circle cx="50" cy="35" r="20" fill="none" stroke="#C8991A" stroke-width="1.5"/>
        <circle cx="50" cy="35" r="4" fill="#C8991A"/>
        <g stroke="#C8991A" stroke-width="1.2" opacity="0.9">
          <line x1="50" y1="7" x2="50" y2="15"/>
          <line x1="50" y1="55" x2="50" y2="63"/>
          <line x1="22" y1="35" x2="30" y2="35"/>
          <line x1="70" y1="35" x2="78" y2="35"/>
          <line x1="30.5" y1="14.5" x2="36" y2="20"/>
          <line x1="64" y1="50" x2="69.5" y2="55.5"/>
          <line x1="69.5" y1="14.5" x2="64" y2="20"/>
          <line x1="30.5" y1="55.5" x2="36" y2="50"/>
        </g>
        <ellipse cx="36" cy="72" rx="7" ry="10" fill="#C8991A" opacity="0.9"/>
        <ellipse cx="50" cy="70" rx="7" ry="11" fill="#D4A822"/>
        <ellipse cx="64" cy="72" rx="7" ry="10" fill="#C8991A" opacity="0.9"/>
        <rect x="20" y="82" width="60" height="5" rx="2" fill="#C8991A"/>
        <text x="50" y="97" text-anchor="middle" font-size="8" fill="#C8991A" font-family="serif" letter-spacing="1">सत्यमेव जयते</text>
      </svg>
    </div>
    <div class="school-title-block">
      <div class="school-hindi">{{ $school->name }}</div>
      <div class="school-english">{{ $school->short_name ?: $school->name }}</div>
      <div class="school-tagline">{{ $config->hero_subtitle ?: 'Excellence in Education' }}</div>
    </div>
    <div class="gov-badges">
      <span class="badge-pill gold">⭐ {{ $school->affiliated_by ?: 'CBSE Affiliated' }}</span>
      <span class="badge-pill">🏛 Govt. Recognized</span>
      <span class="badge-pill">🏅 NAAC Accredited</span>
    </div>
  </div>
</div>

<!-- Sticky Nav -->
<nav>
  <div class="nav-inner">
    @if(in_array('hero', $sections))<a href="#home" class="nav-link active">Home</a>@endif
    @if(in_array('about', $sections))<a href="#about" class="nav-link">About</a>@endif
    @if(in_array('stats', $sections))<a href="#stats" class="nav-link">Stats</a>@endif
    @if(in_array('notices', $sections))<a href="#notices" class="nav-link">Notices</a>@endif
    @if(in_array('events', $sections))<a href="#events" class="nav-link">Events</a>@endif
    @if(in_array('gallery', $sections))<a href="#gallery" class="nav-link">Gallery</a>@endif
    @if(in_array('contact', $sections))<a href="#contact" class="nav-link">Contact</a>@endif
    <a href="#" class="nav-login" onclick="openLogin();return false;">🔐 Portal Login</a>
    <a href="#contact" class="nav-cta">🎓 Admissions Open</a>
  </div>
</nav>

<!-- Latest News Ticker -->
@if(in_array('notices', $sections) && $notices->count() > 0)
<div class="marquee-wrap">
  <span class="marquee-label">📢 Latest Announcements</span>
  <div style="overflow:hidden;flex:1">
    <div class="marquee-track">
      @foreach($notices as $notice)
        <span class="marquee-item">
          <span class="marquee-dot">●</span> 
          <a href="{{ $getRoute('school.website.notices') }}" style="color: inherit; text-decoration: none;">
            {{ $notice->title }} — {{ \Carbon\Carbon::parse($notice->published_at)->format('d M, Y') }}
          </a>
        </span>
      @endforeach
      {{-- duplicate for seamless loop --}}
      @foreach($notices as $notice)
        <span class="marquee-item">
          <span class="marquee-dot">●</span> 
          <a href="{{ $getRoute('school.website.notices') }}" style="color: inherit; text-decoration: none;">
            {{ $notice->title }} — {{ \Carbon\Carbon::parse($notice->published_at)->format('d M, Y') }}
          </a>
        </span>
      @endforeach
    </div>
  </div>
</div>
@endif

<!-- RENDER CUSTOM RESOLVED SECTIONS IN SEQUENCE -->
@foreach($sections as $sec)

  {{-- 1. HERO SECTION --}}
  @if($sec === 'hero')
    <section class="hero" id="home" style="@if($config->hero_image) background: linear-gradient(160deg, rgba(0,26,82,0.92) 0%, rgba(0,26,82,0.96) 100%), url('{{ \App\Support\Media::url($config->hero_image) }}') center/cover no-repeat; @endif">
      <div class="hero-bg-pattern"></div>
      <svg class="chakra-bg" viewBox="0 0 500 500" xmlns="http://www.w3.org/2000/svg" fill="none" stroke="white" stroke-width="1.5">
        <circle cx="250" cy="250" r="240"/>
        <circle cx="250" cy="250" r="180"/>
        <circle cx="250" cy="250" r="120"/>
        <circle cx="250" cy="250" r="20"/>
        <g stroke="white" stroke-width="1.2" opacity="0.6">
          <line x1="250" y1="10" x2="250" y2="490"/>
          <line x1="10" y1="250" x2="490" y2="250"/>
          <line x1="75" y1="75" x2="425" y2="425"/>
          <line x1="425" y1="75" x2="75" y2="425"/>
        </g>
      </svg>
      <div class="floating-shapes">
        <div class="fs fs1"></div>
        <div class="fs fs2"></div>
        <div class="fs fs3"></div>
      </div>
      <div class="hero-inner">
        <div class="hero-left">
          <div class="hero-badge"><span class="badge-dot"></span> Admissions Open {{ date('Y') }}–{{ date('Y') + 1 }}</div>
          <h1>Shaping <span class="saffron">India's</span><br>Future <span class="gold">Leaders</span></h1>
          <div class="hero-sub">Rooted in Indian Values · Powered by Excellence</div>
          <p class="hero-desc">
            {{ $config->hero_subtitle ?: 'A premier institution dedicated to holistic education, modern science, and global excellence. Where every child\'s potential blossoms.' }}
          </p>
          <div class="hero-btns">
            <a href="#contact" class="btn-primary">🎓 Apply for Admission</a>
            <a href="#about" class="btn-outline">📚 Explore Campus</a>
          </div>
          <div class="hero-stats">
            <div class="stat-chip">
              <div class="stat-num">40+</div>
              <div class="stat-lbl">Years</div>
            </div>
            <div class="stat-chip">
              <div class="stat-num">{{ $stats['students'] * 12 }}+</div>
              <div class="stat-lbl">Alumni</div>
            </div>
            <div class="stat-chip">
              <div class="stat-num">98.7%</div>
              <div class="stat-lbl">Results</div>
            </div>
            <div class="stat-chip">
              <div class="stat-num">{{ $stats['staff'] }}+</div>
              <div class="stat-lbl">Faculty</div>
            </div>
          </div>
        </div>
        <div class="hero-right">
          <div class="hero-cards">
            <div class="hcard saffron">
              <div class="hcard-icon">🎨</div>
              <div class="hcard-title">Arts & Craft</div>
              <div class="hcard-desc">Creative learning from KG onwards</div>
            </div>
            <div class="hcard green">
              <div class="hcard-icon">🔬</div>
              <div class="hcard-title">Smart Labs</div>
              <div class="hcard-desc">Fully equipped science & computer labs</div>
            </div>
            <div class="hcard gold">
              <div class="hcard-icon">🏏</div>
              <div class="hcard-title">Sports Hub</div>
              <div class="hcard-desc">Cricket, Chess, Athletics & more</div>
            </div>
            <div class="hcard blue">
              <div class="hcard-icon">🎭</div>
              <div class="hcard-title">Cultural Fest</div>
              <div class="hcard-desc">Annual events, Dances & Dramas</div>
            </div>
            <div class="hcard saffron large">
              <div class="hcard-icon">🏆</div>
              <div>
                <div class="hcard-title">98.7% Board Results</div>
                <div class="hcard-desc">Top performers in Region — All India Rank holders every year</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Subjects Marquee -->
    <div class="subjects-marquee">
      <div class="sm-track">
        @foreach(['Mathematics', 'Science', 'Hindi & Sanskrit', 'English', 'Social Studies', 'Computer Science', 'Physics', 'Chemistry', 'Biology', 'Physical Education', 'Music & Dance', 'Yoga & Meditation'] as $subject)
          <span class="sm-item"><span class="sm-dot"></span>{{ $subject }}</span>
        @endforeach
        {{-- duplicate --}}
        @foreach(['Mathematics', 'Science', 'Hindi & Sanskrit', 'English', 'Social Studies', 'Computer Science', 'Physics', 'Chemistry', 'Biology', 'Physical Education', 'Music & Dance', 'Yoga & Meditation'] as $subject)
          <span class="sm-item"><span class="sm-dot"></span>{{ $subject }}</span>
        @endforeach
      </div>
    </div>
  @endif

  {{-- 2. ABOUT SECTION --}}
  @if($sec === 'about')
    <section class="classes-section" id="about">
      <div class="section-wrap">
        <div class="section-title-block reveal">
          <div class="sec-badge">🏫 About Our Legacy</div>
          <h2 class="sec-title">From <span>Tiny Tots</span> to Toppers</h2>
          <p class="sec-desc">Comprehensive education designed with age-appropriate curriculum, modern infrastructure, and national values.</p>
          <div class="title-line"></div>
        </div>
        
        <div class="row align-items-center g-5 mb-5">
            <div class="col-lg-7 reveal">
                <div style="font-size: 15px; color: var(--text-mid); line-height: 1.8; text-align: justify;">
                    {!! nl2br(e($config->about_content ?: 'Welcome to ' . $school->name . '. We pride ourselves on offering a beautifully balanced educational journey that blends deep-rooted national values with modern scientific tools. Our dedicated teaching staff works continuously to ensure that every student thrives.')) !!}
                </div>
            </div>
            <div class="col-lg-5 text-center reveal reveal-delay-2">
                @if($school->logo)
                    <img src="{{ \App\Support\Media::url($school->logo) }}" alt="School Logo" class="img-fluid rounded shadow p-4 bg-white" style="max-height: 250px;">
                @else
                    <div class="d-inline-block bg-white p-5 rounded-circle shadow text-primary">
                        <i class="fas fa-university fa-5x"></i>
                    </div>
                @endif
            </div>
        </div>

        <div class="classes-grid reveal">
          <div class="class-card">
            <span class="class-emoji">🧸</span>
            <div class="class-label">KG 1</div>
            <div class="class-sub">Ages 3–4</div>
            <span class="class-tag">Play & Learn</span>
          </div>
          <div class="class-card">
            <span class="class-emoji">🌈</span>
            <div class="class-label">KG 2</div>
            <div class="class-sub">Ages 4–5</div>
            <span class="class-tag">Foundation</span>
          </div>
          <div class="class-card">
            <span class="class-emoji">📖</span>
            <div class="class-label">Class 1–5</div>
            <div class="class-sub">Ages 6–10</div>
            <span class="class-tag">Primary</span>
          </div>
          <div class="class-card">
            <span class="class-emoji">✏️</span>
            <div class="class-label">Class 6–8</div>
            <div class="class-sub">Ages 11–13</div>
            <span class="class-tag">Middle School</span>
          </div>
          <div class="class-card">
            <span class="class-emoji">📐</span>
            <div class="class-label">Class 9–10</div>
            <div class="class-sub">Ages 14–15</div>
            <span class="class-tag">Secondary</span>
          </div>
          <div class="class-card">
            <span class="class-emoji">🏆</span>
            <div class="class-label">Class 11–12</div>
            <div class="class-sub">Sr. Secondary</div>
            <span class="class-tag">Board Streams</span>
          </div>
        </div>
      </div>
    </section>
  @endif

  {{-- 3. STATS / ACHIEVEMENTS SECTION --}}
  @if($sec === 'stats')
    <section class="achievements-section" id="stats">
      <div class="ach-inner">
        <div class="section-title-block reveal" style="color:#fff">
          <div class="sec-badge" style="background:rgba(200,153,26,0.2);color:var(--gold-light);border-color:rgba(200,153,26,0.4)">🏅 Our Metrics</div>
          <h2 class="sec-title" style="color:#fff">Numbers That <span>Speak</span></h2>
          <p class="sec-desc" style="color:rgba(255,255,255,0.65)">Dedicated to continuous institutional growth and success</p>
          <div class="title-line"></div>
        </div>
        <div class="ach-grid">
          <div class="ach-item reveal reveal-delay-1">
            <span class="ach-icon">🎓</span>
            <div class="ach-num" data-target="{{ max(100, $stats['students'] * 12) }}">0</div>
            <div class="ach-label">Alumni Strong</div>
          </div>
          <div class="ach-item reveal reveal-delay-2">
            <span class="ach-icon">🏆</span>
            <div class="ach-num" data-target="{{ $stats['students'] }}">0</div>
            <div class="ach-label">Active Students</div>
          </div>
          <div class="ach-item reveal reveal-delay-3">
            <span class="ach-icon">👩‍🏫</span>
            <div class="ach-num" data-target="{{ $stats['staff'] }}">0</div>
            <div class="ach-label">Expert Faculty</div>
          </div>
          <div class="ach-item reveal reveal-delay-4">
            <span class="ach-icon">🏛</span>
            <div class="ach-num" data-target="{{ $stats['classes'] }}">0</div>
            <div class="ach-label">Total Classes</div>
          </div>
        </div>
      </div>
    </section>
  @endif

  {{-- 4. NOTICES SECTION --}}
  @if($sec === 'notices' && $notices->count() > 0)
    <section class="notice-section" id="notices">
      <div class="notice-inner">
        <div class="notice-header reveal">
          <div class="notice-icon">📋</div>
          <div>
            <h2 class="notice-title">Latest Circulars & Notices</h2>
            <p style="font-size:13px;color:#666;margin-top:4px">Stay updated with all school announcements</p>
          </div>
        </div>
        <div class="notice-grid">
          @foreach($notices->take(3) as $notice)
            <div class="notice-card reveal reveal-delay-{{ $loop->iteration }}">
              <div class="notice-date">📅 {{ \Carbon\Carbon::parse($notice->published_at)->format('d M, Y') }}</div>
              <div class="notice-text">
                <a href="{{ $getRoute('school.website.notices') }}" style="color: inherit; text-decoration: none; font-weight: bold;">
                  {{ $notice->title }}
                </a>
                <p class="text-muted small mt-2 mb-0">{{ Str::limit(strip_tags($notice->content), 120) }}</p>
              </div>
              <span class="notice-tag n-exam">{{ $notice->category ?: 'Official' }}</span>
            </div>
          @endforeach
        </div>
        <div class="text-center mt-5">
            <a href="{{ $getRoute('school.website.notices') }}" class="btn btn-outline-primary btn-sm fw-bold">View All Circulars &raquo;</a>
        </div>
      </div>
    </section>
  @endif

  {{-- 5. EVENTS SECTION --}}
  @if($sec === 'events' && $events->count() > 0)
    <section class="testi-section" id="events">
      <div style="max-width:1200px;margin:0 auto;padding:0 24px">
        <div class="section-title-block reveal">
          <div class="sec-badge">📅 School Activities</div>
          <h2 class="sec-title">Upcoming <span>Events</span></h2>
          <p class="sec-desc">Mark your calendar for these exciting upcoming campus events.</p>
          <div class="title-line"></div>
        </div>
        <div class="testi-grid">
          @foreach($events->take(3) as $event)
            <div class="testi-card reveal reveal-delay-{{ $loop->iteration }}">
              <div class="stars">📅 {{ \Carbon\Carbon::parse($event->start_date)->format('M d, Y') }}</div>
              <p class="testi-text" style="font-style: normal; font-weight: 500; font-size: 16px; color: var(--navy-deep);">
                {{ $event->title }}
              </p>
              <div class="testi-person mt-3">
                <div class="testi-avatar av{{ $loop->iteration }}"><i class="fas fa-clock"></i></div>
                <div>
                  <div class="testi-name">{{ \Carbon\Carbon::parse($event->start_time)->format('h:i A') }}</div>
                  <div class="testi-role">{{ $event->location ?: 'Main Campus' }}</div>
                </div>
              </div>
            </div>
          @endforeach
        </div>
        <div class="text-center mt-5">
            <a href="{{ $getRoute('school.website.events') }}" class="btn btn-outline-success btn-sm fw-bold">View Academic Calendar &raquo;</a>
        </div>
      </div>
    </section>
  @endif

  {{-- 6. GALLERY SECTION --}}
  @if($sec === 'gallery' && $albums->count() > 0)
    <section class="gallery-section" id="gallery">
      <div class="gallery-inner">
        <div class="section-title-block reveal" style="color:#fff">
          <div class="sec-badge" style="background:rgba(255,107,0,0.2);color:var(--saffron-light);border-color:rgba(255,107,0,0.4)">📸 Photo Gallery</div>
          <h2 class="sec-title" style="color:#fff">Life at <span>Our Campus</span></h2>
          <p class="sec-desc" style="color:rgba(255,255,255,0.6)">A glimpse into our vibrant daily school life, celebrations, and sports.</p>
          <div class="title-line"></div>
        </div>
        <div class="gallery-filters reveal">
          <button class="gf-btn active" onclick="filterGallery('all',this)">🌟 All Albums</button>
          @foreach($albums as $album)
            <button class="gf-btn" onclick="filterGallery('album-{{ $album->id }}',this)">📂 {{ Str::limit($album->title, 15) }}</button>
          @endforeach
        </div>
        <div class="gallery-grid reveal">
          @foreach($albums as $album)
            @if($album->images->count() > 0)
              @foreach($album->images->take(2) as $img)
                <div class="g-item {{ $loop->first && $album->images->count() > 1 ? 'wide tall' : '' }}" data-cat="album-{{ $album->id }}">
                  <div class="g-face" style="background: linear-gradient(rgba(0,0,0,0.2), rgba(0,0,0,0.4)), url('{{ \App\Support\Media::url($img->image_path) }}') center/cover no-repeat;">
                    <div class="g-label">{{ Str::limit($album->title, 18) }}</div>
                    <a href="{{ $getRoute('school.website.gallery.album', ['album' => $album->id]) }}" class="g-overlay text-decoration-none">
                      <div class="g-overlay-title">{{ $album->title }}</div>
                      <div class="g-overlay-sub">{{ $img->caption ?: 'View Album Details' }}</div>
                    </a>
                  </div>
                </div>
              @endforeach
            @endif
          @endforeach
        </div>
        <div class="text-center mt-5">
            <a href="{{ $getRoute('school.website.gallery') }}" class="btn-primary">View All Albums &raquo;</a>
        </div>
      </div>
    </section>
  @endif

  {{-- 7. CONTACT / ADMISSION ENQUIRY SECTION --}}
  @if($sec === 'contact')
    <section class="contact-section" id="contact">
      <div class="contact-inner">
        <div class="section-title-block reveal">
          <div class="sec-badge">📬 Admissions Open</div>
          <h2 class="sec-title">Contact <span>Our Office</span></h2>
          <p class="sec-desc">Submit an enquiry or drop by for a tour of our state-of-the-art campus.</p>
          <div class="title-line"></div>
        </div>
        <div class="contact-grid">
          <!-- Info side -->
          <div class="contact-info reveal">
            <h3 class="contact-info-title">Visit Us or<br>Write to Us 🙏</h3>
            <p class="contact-info-desc">Our administrative office is open Monday to Saturday, 7:00 AM to 3:00 PM. For admissions-related questions, reach out below.</p>
            <div class="cinfo-item">
              <div class="cinfo-icon ci1">📍</div>
              <div>
                <div class="cinfo-label">Address</div>
                <div class="cinfo-value">{{ $school->address ?: ' Raiput, Chhattisgarh, India' }}</div>
              </div>
            </div>
            <div class="cinfo-item">
              <div class="cinfo-icon ci2">📞</div>
              <div>
                <div class="cinfo-label">Phone</div>
                <div class="cinfo-value">{{ $school->phone ?: '+91 771-XXX-XXXX' }}</div>
              </div>
            </div>
            <div class="cinfo-item">
              <div class="cinfo-icon ci3">📧</div>
              <div>
                <div class="cinfo-label">Email</div>
                <div class="cinfo-value">{{ $school->email ?: 'info@school.edu.in' }}</div>
              </div>
            </div>
            <div class="cinfo-item">
              <div class="cinfo-icon ci4">🕐</div>
              <div>
                <div class="cinfo-label">Office Hours</div>
                <div class="cinfo-value">Mon – Sat: 7:00 AM – 3:00 PM<br>Sunday: Closed</div>
              </div>
            </div>
            <div class="map-box" onclick="window.open('https://maps.google.com','_blank')">
              <span>🗺️</span>
              <div class="map-label">📍 View on Google Maps</div>
            </div>
          </div>
          <!-- Form side -->
          <div class="contact-form-card reveal reveal-delay-2">
            <div id="contactFormWrap">
              <h3 class="form-title">Send Us a Message ✉️</h3>
              <p class="form-sub">Fill in the details below, and we'll get back to you within 24 hours.</p>
              <div class="form-row">
                <div class="form-group">
                  <label>Full Name <span>*</span></label>
                  <input type="text" placeholder="Ramesh Sharma" id="cf-name">
                </div>
                <div class="form-group">
                  <label>Mobile Number <span>*</span></label>
                  <input type="tel" placeholder="+91 XXXXX XXXXX" id="cf-phone">
                </div>
              </div>
              <div class="form-group">
                <label>Email Address</label>
                <input type="email" placeholder="example@gmail.com" id="cf-email">
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>Enquiry Type <span>*</span></label>
                  <select id="cf-type">
                    <option value="">— Select —</option>
                    <option value="Admission Play School">New Admission (KG1–Class 5)</option>
                    <option value="Admission Secondary">New Admission (Class 6–12)</option>
                    <option value="Fee Structure Query">Fee Structure</option>
                    <option value="General Query">General Query</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Student Class</label>
                  <select id="cf-class">
                    <option value="">— Optional —</option>
                    <option value="KG 1">KG 1</option>
                    <option value="KG 2">KG 2</option>
                    <option value="Class 1–5">Class 1–5</option>
                    <option value="Class 6–8">Class 6–8</option>
                    <option value="Class 9–10">Class 9–10</option>
                    <option value="Class 11–12">Class 11–12</option>
                  </select>
                </div>
              </div>
              <div class="form-group">
                <label>Your Message <span>*</span></label>
                <textarea placeholder="Please describe your query in detail..." id="cf-msg"></textarea>
              </div>
              <div class="form-check">
                <input type="checkbox" id="cf-agree" checked>
                <label for="cf-agree">I agree to the privacy policy and consent to being contacted regarding my enquiry.</label>
              </div>
              <button class="btn-submit" onclick="submitForm()">🚀 Submit Enquiry</button>
            </div>
            <div class="form-sent" id="formSent">
              <span class="sent-icon">🎉</span>
              <h3>Enquiry Received!</h3>
              <p>Thank you for reaching out.<br>Our admissions team will contact you within <strong>24 hours</strong>.<br>You can also reach us directly at <strong>{{ $school->phone ?: '+91 771-XXX-XXXX' }}</strong>.</p>
            </div>
          </div>
        </div>
      </div>
    </section>
  @endif

@endforeach

<!-- Photo Moving Strip (Always displayed before footer as visual highlight) -->
<div class="photo-strip">
  <div class="photo-track">
    <div class="photo-card">🏆<div class="photo-card-label">Sports Day</div></div>
    <div class="photo-card">🎨<div class="photo-card-label">Art Exhibition</div></div>
    <div class="photo-card">🔬<div class="photo-card-label">Science Fair</div></div>
    <div class="photo-card">🎭<div class="photo-card-label">Cultural Fest</div></div>
    <div class="photo-card">📚<div class="photo-card-label">Library Day</div></div>
    <div class="photo-card">🌱<div class="photo-card-label">Eco Campus</div></div>
    <div class="photo-card">🏏<div class="photo-card-label">Cricket Hub</div></div>
    <div class="photo-card">🎵<div class="photo-card-label">Music Carnival</div></div>
    {{-- duplicate for loop --}}
    <div class="photo-card">🏆<div class="photo-card-label">Sports Day</div></div>
    <div class="photo-card">🎨<div class="photo-card-label">Art Exhibition</div></div>
    <div class="photo-card">🔬<div class="photo-card-label">Science Fair</div></div>
    <div class="photo-card">🎭<div class="photo-card-label">Cultural Fest</div></div>
    <div class="photo-card">📚<div class="photo-card-label">Library Day</div></div>
    <div class="photo-card">🌱<div class="photo-card-label">Eco Campus</div></div>
    <div class="photo-card">🏏<div class="photo-card-label">Cricket Hub</div></div>
    <div class="photo-card">🎵<div class="photo-card-label">Music Carnival</div></div>
  </div>
</div>

<!-- FOOTER -->
<footer id="footer">
  <div class="footer-inner">
    <div>
      <div class="footer-logo">🏛 {{ $school->short_name ?: $school->name }}</div>
      <p class="footer-tagline">Nurturing young minds with scientific temper, deep values, and futuristic skills. Serving the community with integrity.</p>
      <div class="footer-socials">
        @if(!empty($config->social_links['facebook'])) <a class="social-btn" href="{{ $config->social_links['facebook'] }}" target="_blank" title="Facebook">📘</a> @endif
        @if(!empty($config->social_links['youtube'])) <a class="social-btn" href="{{ $config->social_links['youtube'] }}" target="_blank" title="YouTube">📺</a> @endif
        @if(!empty($config->social_links['instagram'])) <a class="social-btn" href="{{ $config->social_links['instagram'] }}" target="_blank" title="Instagram">📸</a> @endif
        @if(!empty($config->social_links['twitter'])) <a class="social-btn" href="{{ $config->social_links['twitter'] }}" target="_blank" title="Twitter">🐦</a> @endif
        @if(!empty($config->social_links['whatsapp'])) <a class="social-btn" href="https://wa.me/{{ $config->social_links['whatsapp'] }}" target="_blank" title="WhatsApp">💬</a> @endif
      </div>
    </div>
    <div>
      <div class="footer-col-title">Quick Links</div>
      <ul class="footer-links">
        <li><a href="#about">About Legacy</a></li>
        <li><a href="#notices">Notice Board</a></li>
        <li><a href="#events">Events Calendar</a></li>
        <li><a href="#gallery">Photo Gallery</a></li>
        <li><a href="#contact">Admission Desk</a></li>
      </ul>
    </div>
    <div>
      <div class="footer-col-title">Portal access</div>
      <ul class="footer-links">
        <li><a href="{{ route('login') }}">Student Dashboard</a></li>
        <li><a href="{{ route('login') }}">Parent Portal</a></li>
        <li><a href="{{ route('login') }}">Faculty Login</a></li>
        <li><a href="{{ route('login') }}">Staff Login</a></li>
        <li><a href="{{ route('login') }}">Admin Login</a></li>
      </ul>
    </div>
    <div>
      <div class="footer-col-title">Contact Office</div>
      <ul class="footer-links">
        <li><a href="#contact">📍 {{ Str::limit($school->address ?: 'School Campus Address', 25) }}</a></li>
        <li><a href="#contact">📞 {{ $school->phone ?: '+91 771-XXX-XXXX' }}</a></li>
        <li><a href="#contact">📧 {{ $school->email ?: 'info@school.edu.in' }}</a></li>
        <li><a href="#contact">🕐 Mon–Sat: 7AM – 3PM</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <span>© {{ date('Y') }} {{ $school->name }}. All Rights Reserved.</span>
    <span>Powered by <span>🏛</span> ProjectWorlds ERP</span>
  </div>
  <div class="tricolor-bar" style="margin-top:20px"></div>
</footer>

@endsection

@section('template_scripts')
<script>
  // ── Scroll reveal ──
  const reveals = document.querySelectorAll('.reveal');
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('visible'); });
  }, { threshold: 0.1 });
  reveals.forEach(r => observer.observe(r));

  // ── Counter animation ──
  function animateCounter(el) {
    const target = parseInt(el.dataset.target);
    const suffix = el.dataset.suffix || '';
    const step = target / (2000 / 16);
    let current = 0;
    const timer = setInterval(() => {
      current += step;
      if (current >= target) { current = target; clearInterval(timer); }
      el.textContent = (current >= 1000 ? Math.floor(current/1000) + 'K' : Math.floor(current)) + suffix;
    }, 16);
  }
  const counters = document.querySelectorAll('.ach-num[data-target]');
  const counterObserver = new IntersectionObserver((entries) => {
    entries.forEach(e => {
      if (e.isIntersecting && !e.target.classList.contains('counted')) {
        e.target.classList.add('counted');
        animateCounter(e.target);
      }
    });
  }, { threshold: 0.5 });
  counters.forEach(c => counterObserver.observe(c));

  // ── Sticky nav active state ──
  const navLinks = document.querySelectorAll('.nav-link');
  window.addEventListener('scroll', () => {
    const pos = window.scrollY + 120;
    document.querySelectorAll('section[id]').forEach(s => {
      if (pos >= s.offsetTop && pos < s.offsetTop + s.offsetHeight) {
        navLinks.forEach(l => l.classList.remove('active'));
        const active = document.querySelector(`.nav-link[href="#${s.id}"]`);
        if (active) active.classList.add('active');
      }
    });
  });

  // ── LOGIN MODAL ──
  function openLogin() {
    document.getElementById('loginModal').classList.add('open');
    document.body.style.overflow = 'hidden';
  }
  function closeLogin() {
    document.getElementById('loginModal').classList.remove('open');
    document.body.style.overflow = '';
  }
  document.addEventListener('keydown', e => { if(e.key==='Escape') closeLogin(); });

  // ── GALLERY FILTER ──
  function filterGallery(cat, btn) {
    document.querySelectorAll('.gf-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.g-item').forEach(item => {
      const show = cat === 'all' || item.dataset.cat === cat;
      item.style.opacity = show ? '1' : '0.15';
      item.style.transform = show ? '' : 'scale(0.92)';
      item.style.pointerEvents = show ? 'auto' : 'none';
    });
  }

  // ── CONTACT FORM ──
  function submitForm() {
    const name = document.getElementById('cf-name').value.trim();
    const phone = document.getElementById('cf-phone').value.trim();
    const email = document.getElementById('cf-email').value.trim();
    const type = document.getElementById('cf-type').value;
    const className = document.getElementById('cf-class').value;
    const msg = document.getElementById('cf-msg').value.trim();
    const agreed = document.getElementById('cf-agree').checked;
    
    if (!name || !phone || !type || !msg) { alert('Please fill all required (*) fields.'); return; }
    if (!agreed) { alert('Please agree to the privacy policy to continue.'); return; }
    
    const btn = document.querySelector('.btn-submit');
    btn.textContent = '⏳ Sending...';
    btn.disabled = true;
    
    fetch('{{ $getRoute("school.website.enquiry") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            name: name,
            phone: phone,
            email: email,
            enquiry_type: type,
            class_name: className,
            message: msg
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            document.getElementById('contactFormWrap').style.display = 'none';
            document.getElementById('formSent').style.display = 'block';
        } else {
            alert(data.message || 'An error occurred. Please try again.');
            btn.textContent = '🚀 Submit Enquiry';
            btn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('A system error occurred. Please try again.');
        btn.textContent = '🚀 Submit Enquiry';
        btn.disabled = false;
    });
  }
</script>
@endsection
