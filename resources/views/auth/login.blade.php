<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk - SIUPIN Nur Hidayah</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root{
            --navy:#14223a;
            --navy-2:#1b2a3f;
            --hijau:#2f7d4f;
            --hijau-tua:#256440;
            --cahaya:#f1d58a;
            --teks:#1b2a3f;
            --redup:#5b6b7f;
            --garis:#cfd7e0;
            --latar:#f6f8fb;
            --galat:#b3261e;
        }
        *{box-sizing:border-box}
        html,body{height:100%}
        body{
            margin:0;
            font-family:'IBM Plex Sans',system-ui,sans-serif;
            color:var(--teks);
            background:var(--latar);
            -webkit-font-smoothing:antialiased;
        }

        .halaman{min-height:100vh;display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,1fr)}

        /* ====== Panel kiri ====== */
        .panel{
            position:relative;overflow:hidden;color:#fff;
            background:
                radial-gradient(60% 55% at 22% 18%, rgba(241,213,138,.28), rgba(241,213,138,0) 70%),
                linear-gradient(160deg,var(--navy-2),var(--navy));
            padding:44px 52px;
            display:flex;flex-direction:column;justify-content:space-between;
        }
        .panel .pola{position:absolute;inset:0;width:100%;height:100%;pointer-events:none}
        .panel > *:not(.pola){position:relative}

        .brand{display:flex;align-items:center;gap:12px}
        .brand svg{width:46px;height:46px;flex:none}
        .brand b{display:block;font-size:21px;font-weight:700;letter-spacing:.4px;line-height:1.1}
        .brand small{color:rgba(255,255,255,.7);font-size:13px}

        .pesan{max-width:440px}
        .pesan h2{
            margin:0 0 14px;font-size:clamp(28px,3.2vw,40px);line-height:1.18;font-weight:600;letter-spacing:-.4px;
        }
        .pesan p{margin:0;color:rgba(255,255,255,.74);font-size:15.5px;line-height:1.65;max-width:38ch}

        .kaki{font-size:12.5px;color:rgba(255,255,255,.55)}

        /* Ilustrasi tengah panel kiri */
        .panel > svg.ilustrasi{
            position:absolute;left:20px;right:20px;top:84px;bottom:64px;
            width:calc(100% - 40px);height:calc(100% - 148px);
            pointer-events:none;z-index:0;
        }
        .panel > .brand,.panel > .kaki{z-index:1}

        /* ====== Panel kanan (form) ====== */
        .sisi-form{display:flex;align-items:center;justify-content:center;padding:32px 24px}
        .form-wrap{width:100%;max-width:380px}
        .form-wrap h1{margin:0 0 6px;font-size:26px;font-weight:600;letter-spacing:-.3px}
        .sub{margin:0 0 26px;color:var(--redup);font-size:14.5px;line-height:1.55}

        .info{
            margin:0 0 18px;padding:10px 12px;border-radius:8px;font-size:13.5px;
            background:#eaf5ee;color:var(--hijau-tua);border:1px solid #c6e2d1;
        }
        .alert-galat{
            margin:0 0 18px;padding:11px 13px;border-radius:8px;font-size:13.5px;line-height:1.5;
            background:#fdf2f2;color:var(--galat);border:1px solid #f5c6c4;
            display:flex;gap:8px;align-items:flex-start;
        }
        .alert-galat svg{width:17px;height:17px;flex:none;margin-top:2px}

        .field{margin-bottom:18px}
        label{display:block;font-size:13.5px;font-weight:500;margin-bottom:7px}
        .kotak{position:relative}
        .kotak > svg.ikon{
            position:absolute;left:13px;top:50%;transform:translateY(-50%);
            width:18px;height:18px;color:#8a98a9;pointer-events:none;
            transition:color .15s;
        }
        .kotak:focus-within > svg.ikon{color:var(--hijau)}

        input[type=email],input[type=password],input[type=text]{
            width:100%;padding:12px 14px 12px 42px;border:1.5px solid var(--garis);border-radius:10px;
            font:inherit;font-size:15px;color:inherit;background:#fff;
            transition:border-color .15s, box-shadow .15s;
        }
        input::placeholder{color:#9aa7b6}
        input:hover{border-color:#b6c2cf}
        input:focus{outline:none;border-color:var(--hijau);box-shadow:0 0 0 4px rgba(47,125,79,.16)}
        input.invalid{border-color:var(--galat)}
        input.invalid:focus{box-shadow:0 0 0 4px rgba(179,38,30,.14)}
        .kotak.sandi input{padding-right:46px}

        .lihat{
            position:absolute;right:6px;top:50%;transform:translateY(-50%);
            width:36px;height:36px;border:0;border-radius:8px;background:transparent;color:#7a8898;
            display:grid;place-items:center;cursor:pointer;
        }
        .lihat:hover{background:#eef2f6;color:var(--teks)}
        .lihat:focus-visible{outline:2px solid var(--hijau);outline-offset:1px}
        .lihat svg{width:19px;height:19px}
        .lihat .mata-tutup{display:none}
        .lihat[aria-pressed="true"] .mata-buka{display:none}
        .lihat[aria-pressed="true"] .mata-tutup{display:block}

        .galat{margin-top:7px;font-size:13px;color:var(--galat);display:flex;gap:6px;align-items:flex-start}
        .galat svg{width:15px;height:15px;flex:none;margin-top:2px}

        .ingat{
            display:flex;align-items:center;gap:10px;margin:2px 0 0;
            font-size:14px;font-weight:400;cursor:pointer;user-select:none;
        }
        .ingat input{
            appearance:none;-webkit-appearance:none;width:19px;height:19px;margin:0;flex:none;
            border:1.5px solid #aab6c3;border-radius:5px;background:#fff;display:grid;place-items:center;cursor:pointer;
            transition:background .15s,border-color .15s;
        }
        .ingat input::after{
            content:"";width:10px;height:6px;border-left:2.4px solid #fff;border-bottom:2.4px solid #fff;
            transform:rotate(-45deg) translate(1px,-1px);opacity:0;
        }
        .ingat input:checked{background:var(--hijau);border-color:var(--hijau)}
        .ingat input:checked::after{opacity:1}
        .ingat input:focus-visible{outline:2px solid var(--hijau);outline-offset:2px}

        button.masuk{
            width:100%;margin-top:26px;padding:13px 16px;border:0;border-radius:10px;
            background:var(--navy-2);color:#fff;font:inherit;font-weight:600;font-size:15.5px;cursor:pointer;
            display:flex;align-items:center;justify-content:center;gap:10px;
            transition:background .15s, transform .08s, box-shadow .15s;
            box-shadow:0 6px 16px rgba(20,34,58,.22);
        }
        button.masuk:hover{background:#26395a}
        button.masuk:active{transform:translateY(1px)}
        button.masuk:focus-visible{outline:3px solid rgba(47,125,79,.45);outline-offset:2px}
        button.masuk[disabled]{opacity:.85;cursor:progress}
        .putar{display:none;width:17px;height:17px;border:2.4px solid rgba(255,255,255,.35);border-top-color:#fff;border-radius:50%;animation:putar .7s linear infinite}
        button.masuk.memuat .putar{display:block}
        @keyframes putar{to{transform:rotate(360deg)}}

        .pemisah{
            display:flex;align-items:center;gap:12px;margin:18px 0;
            font-size:12.5px;color:#7a8898;
        }
        .pemisah::before,.pemisah::after{content:"";flex:1;height:1px;background:var(--garis)}

        a.masuk-sso{
            width:100%;padding:12.5px 16px;border:1.5px solid var(--hijau);border-radius:10px;
            background:var(--hijau);color:#fff;text-decoration:none;
            font:inherit;font-weight:600;font-size:15px;
            display:flex;align-items:center;justify-content:center;gap:9px;
            transition:background .15s, border-color .15s, transform .08s, box-shadow .15s;
            box-shadow:0 6px 16px rgba(47,125,79,.2);
        }
        a.masuk-sso:hover{background:var(--hijau-tua);border-color:var(--hijau-tua)}
        a.masuk-sso:active{transform:translateY(1px)}
        a.masuk-sso:focus-visible{outline:3px solid rgba(47,125,79,.45);outline-offset:2px}
        a.masuk-sso svg{width:18px;height:18px;flex:none}

        .bantuan{margin:22px 0 0;text-align:center;font-size:13px;color:var(--redup)}

        /* ====== Animasi masuk (sekali saat halaman dibuka) ====== */
        .form-wrap{animation:muncul .5s ease-out both}
        @keyframes muncul{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
        @media (prefers-reduced-motion:reduce){
            .form-wrap{animation:none}
            .putar{animation-duration:1.6s}
            *{transition:none !important}
        }

        /* ====== Responsif ====== */
        @media (max-width:880px){
            .halaman{grid-template-columns:1fr;grid-template-rows:auto 1fr}
            .panel{padding:22px 24px 26px;gap:0}
            .pesan,.kaki{display:none}
            .panel > svg.ilustrasi{display:none}
            .sisi-form{align-items:flex-start;padding:28px 20px 40px}
        }
    </style>
</head>
<body>
<div class="halaman">

    <aside class="panel">
        <!-- Pola bintang delapan titik, sangat halus -->
        <svg class="pola" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
            <defs>
                <pattern id="bintang" width="72" height="72" patternUnits="userSpaceOnUse">
                    <g fill="none" stroke="#fff" stroke-opacity=".09" stroke-width="1.2">
                        <rect x="18" y="18" width="36" height="36"/>
                        <rect x="18" y="18" width="36" height="36" transform="rotate(45 36 36)"/>
                        <circle cx="36" cy="36" r="4" stroke-opacity=".12"/>
                    </g>
                </pattern>
                <linearGradient id="pudar" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#fff" stop-opacity="1"/>
                    <stop offset="1" stop-color="#fff" stop-opacity=".25"/>
                </linearGradient>
                <mask id="topeng"><rect width="100%" height="100%" fill="url(#pudar)"/></mask>
            </defs>
            <rect width="100%" height="100%" fill="url(#bintang)" mask="url(#topeng)"/>
        </svg>

        <!-- Ilustrasi: undangan, kalender, presensi, notulensi -->
        <svg class="ilustrasi" viewBox="0 0 1000 1000" preserveAspectRatio="xMidYMid meet" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
          <defs>
            <radialGradient id="glowG" cx="50%" cy="54%" r="42%">
              <stop offset="0" stop-color="#5eea8f" stop-opacity=".30"/>
              <stop offset="1" stop-color="#5eea8f" stop-opacity="0"/>
            </radialGradient>
            <linearGradient id="front" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0" stop-color="#e3f5c0"/>
              <stop offset="1" stop-color="#9fd16a"/>
            </linearGradient>
            <linearGradient id="back" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0" stop-color="#7fbd57"/>
              <stop offset="1" stop-color="#5aa03f"/>
            </linearGradient>
            <linearGradient id="flap" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0" stop-color="#8ac761"/>
              <stop offset="1" stop-color="#5a9f40"/>
            </linearGradient>
            <linearGradient id="paper" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0" stop-color="#ffffff"/>
              <stop offset="1" stop-color="#e6edf7"/>
            </linearGradient>
            <linearGradient id="seal" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0" stop-color="#fbe5a0"/>
              <stop offset="1" stop-color="#d49a36"/>
            </linearGradient>
            <linearGradient id="badge" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0" stop-color="#3ccf7a"/>
              <stop offset="1" stop-color="#17895a"/>
            </linearGradient>
            <linearGradient id="glass" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0" stop-color="#ffffff" stop-opacity=".16"/>
              <stop offset="1" stop-color="#ffffff" stop-opacity=".05"/>
            </linearGradient>
            <filter id="shadow" x="-30%" y="-30%" width="160%" height="170%">
              <feDropShadow dx="0" dy="18" stdDeviation="18" flood-color="#000" flood-opacity=".38"/>
            </filter>
            <filter id="soft" x="-30%" y="-30%" width="160%" height="170%">
              <feDropShadow dx="0" dy="10" stdDeviation="10" flood-color="#000" flood-opacity=".28"/>
            </filter>
            <filter id="blur" x="-40%" y="-400%" width="180%" height="900%"><feGaussianBlur stdDeviation="30"/></filter>
            <!-- reusable octagram -->
            <g id="octa">
              <rect x="-1" y="-1" width="2" height="2"/>
              <rect x="-1" y="-1" width="2" height="2" transform="rotate(45)"/>
            </g>
            <!-- 4-point sparkle -->
            <path id="spark" d="M0,-12 C1.5,-3 3,-1.5 12,0 C3,1.5 1.5,3 0,12 C-1.5,3 -3,1.5 -12,0 C-3,-1.5 -1.5,-3 0,-12Z"/>
            <path id="check" d="M-9,0 L-3,6.5 L10,-7" fill="none" stroke="#fff" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
          </defs>
          <rect width="1000" height="1000" fill="url(#glowG)"/>
          <!-- orbit rings -->
          <g fill="none" stroke="#ffffff">
            <circle cx="500" cy="540" r="345" stroke-opacity=".10" stroke-dasharray="3 12" stroke-width="2" stroke-linecap="round"/>
            <circle cx="500" cy="540" r="268" stroke-opacity=".12" stroke-width="1.5"/>
            <circle cx="500" cy="540" r="190" stroke-opacity=".07" stroke-width="1.5"/>
          </g>
          <circle cx="500" cy="195" r="7" fill="#5eea8f"/>
          <circle cx="500" cy="195" r="14" fill="#5eea8f" opacity=".2"/>
          <circle cx="836" cy="640" r="6" fill="#f3d27a"/>
          <circle cx="190" cy="610" r="5" fill="#f3d27a" opacity=".8"/>
          <circle cx="768" cy="352" r="4" fill="#fff" opacity=".6"/>
          <!-- big octagram behind envelope -->
          <g transform="translate(500 540) scale(215)" fill="#5eea8f" fill-opacity=".05" stroke="#f3d27a" stroke-opacity=".28" stroke-width=".006">
            <use href="#octa"/>
          </g>
          <!-- ground glow under envelope -->
          <ellipse cx="500" cy="815" rx="250" ry="26" fill="#000" opacity=".35" filter="url(#blur)"/>
          <!-- ENVELOPE -->
          <g filter="url(#shadow)">
            <!-- back -->
            <rect x="300" y="520" width="400" height="262" rx="22" fill="url(#back)"/>
            <!-- open flap -->
            <path d="M300,545 Q300,520 322,520 L678,520 Q700,520 700,545 L520,395 Q500,380 480,395 Z" fill="url(#flap)"/>
          </g>
          <!-- paper (invitation) -->
          <g filter="url(#soft)">
            <rect x="340" y="392" width="320" height="320" rx="16" fill="url(#paper)"/>
          </g>
          <!-- paper header -->
          <rect x="340" y="392" width="320" height="64" rx="16" fill="#1d2c4c"/>
          <rect x="340" y="430" width="320" height="26" fill="#1d2c4c"/>
          <!-- header calendar icon -->
          <g transform="translate(372 424)">
            <rect x="-14" y="-12" width="28" height="26" rx="5" fill="none" stroke="#fff" stroke-width="2.6"/>
            <path d="M-14,-3 H14" stroke="#fff" stroke-width="2.6"/>
            <path d="M-7,-16 V-8 M7,-16 V-8" stroke="#fff" stroke-width="2.6" stroke-linecap="round"/>
          </g>
          <rect x="402" y="414" width="118" height="12" rx="6" fill="#fff" opacity=".92"/>
          <rect x="402" y="434" width="78" height="8" rx="4" fill="#9fb0cf"/>
          <!-- paper body lines -->
          <g fill="#c9d4e6">
            <rect x="366" y="484" width="268" height="10" rx="5"/>
            <rect x="366" y="508" width="224" height="10" rx="5"/>
            <rect x="366" y="532" width="250" height="10" rx="5"/>
          </g>
          <!-- agenda chips -->
          <rect x="392" y="574" width="92" height="30" rx="15" fill="#d8f2c0"/>
          <circle cx="410" cy="589" r="6" fill="#3ccf7a"/>
          <rect x="422" y="585" width="50" height="8" rx="4" fill="#5aa03f"/>
          <rect x="500" y="574" width="92" height="30" rx="15" fill="#ece3c4"/>
          <circle cx="518" cy="589" r="6" fill="#d49a36"/>
          <rect x="530" y="585" width="50" height="8" rx="4" fill="#b88626"/>
          <!-- green check badge on paper -->
          <g transform="translate(618 432)">
            <circle r="30" fill="#fff" opacity=".14"/>
            <circle r="23" fill="url(#badge)"/>
            <use href="#check"/>
          </g>
          <!-- front pocket -->
          <g filter="url(#soft)">
            <path d="M300,548 Q300,540 308,544 L500,690 L692,544 Q700,540 700,548 L700,760 Q700,782 678,782 L322,782 Q300,782 300,760 Z" fill="url(#front)"/>
          </g>
          <path d="M312,774 L476,640" stroke="#7fb352" stroke-opacity=".5" stroke-width="2" stroke-linecap="round" fill="none"/>
          <path d="M688,774 L524,640" stroke="#7fb352" stroke-opacity=".5" stroke-width="2" stroke-linecap="round" fill="none"/>
          <!-- seal: logo Panti Asuhan Nur Hidayah -->
  <g transform="translate(500 702)" filter="url(#soft)">
    <circle r="60" fill="#fff"/>
    <circle r="60" fill="none" stroke="#f3d27a" stroke-width="4"/>
    <image href="{{ asset('img/logo-nur-hidayah.png') }}" x="-52.0" y="-50.0" width="104" height="100" preserveAspectRatio="xMidYMid meet"/>
  </g>

  <!-- CARD: calendar (top-left) -->
          <g transform="translate(96 232) rotate(-7)" filter="url(#soft)">
            <rect width="236" height="206" rx="24" fill="url(#glass)" stroke="#fff" stroke-opacity=".22"/>
            <path d="M0,24 Q0,0 24,0 H212 Q236,0 236,24 V58 H0Z" fill="#3ccf7a" fill-opacity=".88"/>
            <rect x="58" y="-12" width="11" height="32" rx="5.5" fill="#e8eefc"/>
            <rect x="167" y="-12" width="11" height="32" rx="5.5" fill="#e8eefc"/>
            <rect x="26" y="22" width="86" height="12" rx="6" fill="#fff" opacity=".92"/>
            <g fill="#fff" fill-opacity=".16">
              <rect x="24" y="78" width="22" height="22" rx="7"/><rect x="56" y="78" width="22" height="22" rx="7"/><rect x="88" y="78" width="22" height="22" rx="7"/><rect x="120" y="78" width="22" height="22" rx="7"/><rect x="152" y="78" width="22" height="22" rx="7"/><rect x="184" y="78" width="22" height="22" rx="7"/>
              <rect x="24" y="110" width="22" height="22" rx="7"/><rect x="56" y="110" width="22" height="22" rx="7"/><rect x="152" y="110" width="22" height="22" rx="7"/><rect x="184" y="110" width="22" height="22" rx="7"/>
              <rect x="24" y="142" width="22" height="22" rx="7"/><rect x="56" y="142" width="22" height="22" rx="7"/><rect x="88" y="142" width="22" height="22" rx="7"/><rect x="152" y="142" width="22" height="22" rx="7"/>
            </g>
            <rect x="120" y="110" width="22" height="22" rx="7" fill="#f3d27a" fill-opacity=".85"/>
            <rect x="88" y="110" width="22" height="22" rx="7" fill="#3ccf7a"/>
            <g transform="translate(99 121) scale(.62)"><use href="#check"/></g>
            <rect x="120" y="142" width="22" height="22" rx="7" fill="#fff" fill-opacity=".3"/>
            <rect x="184" y="142" width="22" height="22" rx="7" fill="#fff" fill-opacity=".3"/>
          </g>
          <!-- CARD: presensi (top-right) -->
          <g transform="translate(676 262) rotate(6)" filter="url(#soft)">
            <rect width="236" height="152" rx="24" fill="url(#glass)" stroke="#fff" stroke-opacity=".22"/>
            <!-- avatars -->
            <g>
              <circle cx="52" cy="54" r="27" fill="#2b406b"/>
              <circle cx="52" cy="46" r="10" fill="#c9d6ef"/>
              <path d="M33,72 Q52,50 71,72 Q52,80 33,72Z" fill="#c9d6ef"/>
              <circle cx="74" cy="76" r="10" fill="url(#badge)" stroke="#16264a" stroke-width="2.5"/>
              <g transform="translate(74 76) scale(.5)"><use href="#check"/></g>
            </g>
            <g>
              <circle cx="118" cy="54" r="27" fill="#9a7a2a"/>
              <circle cx="118" cy="46" r="10" fill="#fbeab5"/>
              <path d="M99,72 Q118,50 137,72 Q118,80 99,72Z" fill="#fbeab5"/>
              <circle cx="140" cy="76" r="10" fill="url(#badge)" stroke="#16264a" stroke-width="2.5"/>
              <g transform="translate(140 76) scale(.5)"><use href="#check"/></g>
            </g>
            <g>
              <circle cx="184" cy="54" r="27" fill="#2f7d5a"/>
              <circle cx="184" cy="46" r="10" fill="#d4f3c3"/>
              <path d="M165,72 Q184,50 203,72 Q184,80 165,72Z" fill="#d4f3c3"/>
              <circle cx="206" cy="76" r="10" fill="url(#badge)" stroke="#16264a" stroke-width="2.5"/>
              <g transform="translate(206 76) scale(.5)"><use href="#check"/></g>
            </g>
            <rect x="24" y="108" width="82" height="26" rx="13" fill="#3ccf7a" fill-opacity=".25" stroke="#3ccf7a" stroke-opacity=".6"/>
            <text x="65" y="126" font-size="13" font-weight="700" fill="#aef5c8" text-anchor="middle">Hadir</text>
            <rect x="120" y="116" width="92" height="9" rx="4.5" fill="#fff" opacity=".35"/>
          </g>
          <!-- CARD: notulensi (bottom-right) -->
          <g transform="translate(662 770) rotate(-4)" filter="url(#soft)">
            <rect width="256" height="136" rx="24" fill="url(#glass)" stroke="#fff" stroke-opacity=".22"/>
            <rect x="22" y="24" width="30" height="30" rx="10" fill="#f3d27a" fill-opacity=".9"/>
            <g transform="translate(37 39) rotate(45)">
              <rect x="-3" y="-9" width="6" height="14" rx="1.5" fill="#6b4a0b"/>
              <path d="M-3,5 L0,10 L3,5Z" fill="#6b4a0b"/>
            </g>
            <rect x="64" y="26" width="110" height="11" rx="5.5" fill="#fff" opacity=".92"/>
            <rect x="64" y="44" width="70" height="8" rx="4" fill="#fff" opacity=".35"/>
            <g fill="#fff" fill-opacity=".28">
              <rect x="22" y="74" width="212" height="9" rx="4.5"/>
              <rect x="22" y="94" width="176" height="9" rx="4.5"/>
              <rect x="22" y="114" width="120" height="9" rx="4.5"/>
            </g>
            <rect x="22" y="74" width="64" height="9" rx="4.5" fill="#3ccf7a" fill-opacity=".8"/>
          </g>
          <!-- CHIP: clock (bottom-left) -->
          <g transform="translate(190 770)" filter="url(#soft)">
            <circle r="66" fill="url(#glass)" stroke="#fff" stroke-opacity=".22"/>
            <circle r="50" fill="none" stroke="#fff" stroke-opacity=".25" stroke-width="2"/>
            <g stroke="#fff" stroke-opacity=".55" stroke-width="3" stroke-linecap="round">
              <path d="M0,-44 V-38"/><path d="M44,0 H38"/><path d="M0,44 V38"/><path d="M-44,0 H-38"/>
            </g>
            <path d="M0,0 L0,-30" stroke="#fff" stroke-width="5" stroke-linecap="round"/>
            <path d="M0,0 L22,12" stroke="#3ccf7a" stroke-width="5" stroke-linecap="round"/>
            <circle r="6" fill="#f3d27a"/>
          </g>
          <!-- sparkles -->
          <g fill="#f3d27a">
            <use href="#spark" transform="translate(392 168) scale(.9)" opacity=".9"/>
            <use href="#spark" transform="translate(880 530) scale(.7)" opacity=".8"/>
            <use href="#spark" transform="translate(120 560) scale(.6)" opacity=".7"/>
            <use href="#spark" transform="translate(560 900) scale(.55)" opacity=".6"/>
          </g>
          <g fill="#5eea8f">
            <use href="#spark" transform="translate(655 170) scale(.7)" opacity=".85"/>
            <use href="#spark" transform="translate(300 650) scale(.5)" opacity=".7"/>
            <use href="#spark" transform="translate(905 760) scale(.5)" opacity=".6"/>
          </g>
        </svg>

        <div class="brand">
            <svg viewBox="0 0 48 48" aria-hidden="true">
                <rect x="5" y="9" width="32" height="30" rx="3" fill="none" stroke="#fff" stroke-width="3.4"/>
                <path d="M5 19h32M14 5v8M28 5v8" stroke="#fff" stroke-width="3.4" stroke-linecap="round"/>
                <circle cx="34" cy="34" r="10" fill="#2f7d4f" stroke="#14223a" stroke-width="2.4"/>
                <path d="M29 34l3.6 3.6 6.4-7.2" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <div><b>SIUPIN</b><small>Nur Hidayah</small></div>
        </div>


        <div class="kaki">Puskomdatin &#64;{{ date('Y') }}</div>
    </aside>

    <main class="sisi-form">
        <div class="form-wrap">
            <h1>Selamat datang kembali</h1>
            <p class="sub">Masuk dengan akun SIUPIN Anda untuk melanjutkan.</p>

            @if (session('status'))
                <div class="info" role="status">{{ session('status') }}</div>
            @endif

            @error('sso')
                <div class="alert-galat" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16.2v.1"/></svg>
                    <span>{{ $message }}</span>
                </div>
            @enderror

            <form method="POST" action="{{ route('login.proses') }}" id="formMasuk" novalidate>
                @csrf

                <div class="field">
                    <label for="username">Username</label>
                    <div class="kotak">
                        <svg class="ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-3.5 3.6-6 8-6s8 2.5 8 6"/></svg>
                        <input type="text" id="username" name="username" value="{{ old('username') }}"
                               placeholder="Masukkan username" required autofocus autocomplete="username"
                               autocapitalize="none" spellcheck="false"
                               class="@error('username') invalid @enderror"
                               @error('username') aria-invalid="true" aria-describedby="galat-username" @enderror>
                    </div>
                    @error('username')
                        <div class="galat" id="galat-username">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16.2v.1"/></svg>
                            <span>{{ $message }}</span>
                        </div>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">Kata sandi</label>
                    <div class="kotak sandi">
                        <svg class="ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4.5" y="10.5" width="15" height="10" rx="2.5"/><path d="M8 10.5V8a4 4 0 018 0v2.5"/></svg>
                        <input type="password" id="password" name="password"
                               placeholder="Masukkan kata sandi" required autocomplete="current-password"
                               class="@error('password') invalid @enderror"
                               @error('password') aria-invalid="true" aria-describedby="galat-password" @enderror>
                        <button type="button" class="lihat" id="lihatSandi" aria-label="Tampilkan kata sandi" aria-pressed="false">
                            <svg class="mata-buka" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="mata-tutup" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 6.2A10.6 10.6 0 0112 6c6.4 0 10 6 10 6a17 17 0 01-3.3 3.9M6.6 7.6A16.6 16.6 0 002 12s3.6 6 10 6c1.5 0 2.8-.3 4-.8"/><path d="M9.9 9.9a3 3 0 004.2 4.2"/></svg>
                        </button>
                    </div>
                    @error('password')
                        <div class="galat" id="galat-password">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16.2v.1"/></svg>
                            <span>{{ $message }}</span>
                        </div>
                    @enderror
                </div>

                <label class="ingat">
                    <input type="checkbox" name="ingat" value="1" @checked(old('ingat'))>
                    Ingat saya di perangkat ini
                </label>

                <button type="submit" class="masuk" id="tombolMasuk">
                    <span class="putar" aria-hidden="true"></span>
                    <span class="teks-tombol">Masuk</span>
                </button>
            </form>

            <div class="pemisah">atau</div>

            <a href="{{ route('sso.login') }}" class="masuk-sso" id="tombolSso">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3z"/>
                    <path d="M9.5 12.2l1.8 1.8 3.5-3.8"/>
                </svg>
                <span>Masuk dengan NH One Access</span>
            </a>

            <p class="bantuan">Lupa kata sandi? Hubungi admin SIUPIN.</p>
        </div>
    </main>
</div>

<script>
    (function () {
        var sandi = document.getElementById('password');
        var lihat = document.getElementById('lihatSandi');
        var form  = document.getElementById('formMasuk');
        var tombol = document.getElementById('tombolMasuk');
        var teks = tombol.querySelector('.teks-tombol');

        lihat.addEventListener('click', function () {
            var tampil = sandi.type === 'password';
            sandi.type = tampil ? 'text' : 'password';
            lihat.setAttribute('aria-pressed', tampil ? 'true' : 'false');
            lihat.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });

        function reset() {
            tombol.disabled = false;
            tombol.classList.remove('memuat');
            teks.textContent = 'Masuk';
        }

        form.addEventListener('submit', function () {
            tombol.disabled = true;
            tombol.classList.add('memuat');
            teks.textContent = 'Memproses...';
        });

        // Jika pengguna menekan tombol "kembali" di browser
        window.addEventListener('pageshow', function (e) { if (e.persisted) reset(); });
    })();
</script>
</body>
</html>