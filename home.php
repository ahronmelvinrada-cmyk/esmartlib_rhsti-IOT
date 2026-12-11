<?php
require 'config.php';
require_once 'Ui2026.PHP';

$libraryName = setting($pdo, 'library_name', 'eSmartlib');
$schoolName = setting($pdo, 'school_name', 'The Ripple of Hope Skills and Technology Institute (RHSTI)');
$schoolLogo = 'assets/rhsti-school-logo.jpg';
?>
<!doctype html>
<html lang="fil">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?=h($libraryName)?> | <?=h($schoolName)?></title>
  <meta name="description" content="Impormasyon tungkol sa RHSTI library system at gabay sa paggawa ng student account.">
  <?=pwa_head_assets()?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/style.css?v=<?=filemtime(__DIR__.'/assets/style.css')?>">
  <style>
    body.home-page{min-height:100vh;background:radial-gradient(ellipse at 94% 4%,rgba(40,118,229,.14),transparent 34rem),radial-gradient(ellipse at 3% 42%,rgba(31,122,70,.09),transparent 30rem),linear-gradient(180deg,#f8fbff 0%,var(--bg) 58%,#edf3fa 100%);font-family:var(--app-font-family,'Plus Jakarta Sans',system-ui,sans-serif)}
    .home-page *{box-sizing:border-box}
    .home-wrap{width:min(1120px,calc(100% - 40px));margin:0 auto}
    .home-header{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:20px 0}
    .home-brand{display:flex;align-items:center;gap:12px;color:var(--ink);font-weight:800;text-decoration:none}
    .home-brand img{width:48px;height:48px;object-fit:contain;border-radius:50%;background:#fff}
    .home-brand small{display:block;color:var(--mute);font-size:12px;font-weight:600}
    .home-actions{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
    .home-actions a,.home-cta{min-height:44px;padding:10px 18px;border-radius:12px;font-weight:800;text-decoration:none}
    .home-actions .home-signin{color:var(--gd);background:var(--leaf)}
    .home-actions .home-register,.home-cta{color:#fff;background:var(--g)}
    .home-hero{position:relative;overflow:hidden;display:grid;grid-template-columns:1.2fr .8fr;align-items:center;gap:28px;margin:12px 0 30px;padding:clamp(28px,6vw,64px);border-radius:28px;color:#fff;background:radial-gradient(80% 80% at 100% 0%,var(--g),transparent 58%),linear-gradient(140deg,var(--gd),#101d31);box-shadow:0 28px 65px -42px rgba(20,43,77,.65)}
    .home-hero::before{position:absolute;top:-150px;right:-100px;width:340px;height:340px;border:1px solid #ffffff24;border-radius:50%;box-shadow:0 0 0 32px #ffffff08,0 0 0 64px #ffffff06;content:"";pointer-events:none}
    .home-hero>*{position:relative;z-index:1}
    .home-hero h1{max-width:680px;margin:0 0 16px;font-size:clamp(34px,5vw,58px);line-height:1.08;letter-spacing:-.04em}
    .home-hero p{max-width:620px;margin:0 0 24px;color:#d9e6f4;font-size:17px}
    .home-hero .home-cta{display:inline-flex;align-items:center;justify-content:center;gap:8px}
    .home-hero .home-cta.secondary{margin-left:8px;color:#fff;background:#ffffff1a;border:1px solid #ffffff3d}
    .home-school-card{padding:22px;border:1px solid #ffffff30;border-radius:20px;background:#ffffff12;backdrop-filter:blur(8px)}
    .home-school-card .eyebrow{display:block;margin-bottom:8px;color:#a8cdfb;font-size:12px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
    .home-school-card h2{margin:0 0 10px;font-size:21px;line-height:1.3}
    .home-school-card p{margin:0;color:#d9e6f4;font-size:14px}
    .home-section{margin:36px 0}
    .home-section-heading{max-width:680px;margin:0 0 18px}
    .home-section-heading h2{margin:0 0 6px;font-size:clamp(24px,3vw,32px);letter-spacing:-.03em}
    .home-section-heading p{margin:0;color:var(--mute)}
    .home-cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
    .home-card{padding:22px;border:1px solid var(--line);border-radius:18px;background:var(--card)}
    .home-card .home-icon{display:grid;place-items:center;width:44px;height:44px;margin-bottom:14px;border-radius:14px;background:var(--leaf);color:var(--g);font-size:21px;font-weight:800}
    .home-card h3{margin:0 0 7px;font-size:17px}
    .home-card p{margin:0;color:var(--mute);font-size:14px}
    .home-steps{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;counter-reset:signup-step}
    .home-step{position:relative;min-height:120px;padding:20px 20px 20px 72px;border:1px solid var(--line);border-radius:16px;background:var(--card);counter-increment:signup-step}
    .home-step:before{content:counter(signup-step);position:absolute;top:20px;left:20px;display:grid;place-items:center;width:36px;height:36px;border-radius:12px;background:var(--leaf);color:var(--gd);font-weight:800}
    .home-step h3{margin:0 0 5px;font-size:16px}
    .home-step p{margin:0;color:var(--mute);font-size:14px}
    .home-note{margin-top:16px;padding:16px 18px;border:1px solid var(--line);border-left:4px solid var(--g);border-radius:12px;background:var(--card);color:var(--mute);font-size:14px}
    .home-bottom{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;margin:38px 0 24px;padding:24px;border-radius:18px;background:var(--leaf)}
    .home-bottom h2{margin:0 0 4px;font-size:20px}
    .home-bottom p{margin:0;color:var(--mute);font-size:14px}
    .home-footer{padding:10px 0 24px;color:var(--mute);font-size:12px;text-align:center}
    @media(max-width:760px){
      .home-wrap{width:min(600px,calc(100% - 28px))}
      .home-header{align-items:flex-start}
      .home-brand{font-size:14px}
      .home-brand img{width:42px;height:42px}
      .home-actions{gap:6px}
      .home-actions .language-switcher{flex:0 0 auto}
      .home-actions a{min-height:40px;padding:8px 11px;font-size:13px}
      .home-hero{grid-template-columns:1fr;gap:22px;margin-top:8px;padding:28px 22px}
      .home-hero p{font-size:15px}
      .home-cards{grid-template-columns:1fr}
      .home-steps{grid-template-columns:1fr}
    }
    @media(max-width:420px){
      .home-header{flex-direction:column}
      .home-actions{width:100%}
      .home-actions a{flex:1;text-align:center}
      .home-actions .language-switcher{flex:0 0 100%;justify-content:flex-end}
      .home-hero .home-cta{width:100%;margin:0 0 8px}
    }
  </style>
</head>
<body class="home-page">
  <header class="home-wrap home-header">
    <a class="home-brand" href="home.php">
      <img src="<?=h($schoolLogo)?>" alt="Logo ng RHSTI">
      <span><?=h($libraryName)?><small><?=h($schoolName)?></small></span>
    </a>
    <nav class="home-actions" aria-label="Account navigation">
      <a class="home-signin" href="login.php?view=signin">Mag-login</a>
      <a class="home-register" href="login.php?view=register">Gumawa ng account</a>
    </nav>
  </header>

  <main class="home-wrap">
    <section class="home-hero">
      <div>
        <h1>Maligayang pagdating sa RHSTI Library</h1>
        <p>Gamitin ang <?=h($libraryName)?> para mas madaling makita at mapamahalaan ang mga serbisyo ng school library—mula sa paghiram at pagsasauli ng libro hanggang sa library attendance.</p>
        <a class="home-cta" href="login.php?view=register">Gumawa ng student account <span aria-hidden="true">&rarr;</span></a>
        <a class="home-cta secondary" href="#gabay">Tingnan ang gabay</a>
      </div>
      <div class="home-school-card" aria-label="Impormasyon ng paaralan">
        <span class="eyebrow">School library system</span>
        <h2>The Ripple of Hope Skills and Technology Institute (RHSTI)</h2>
        <p>Ang <?=h($schoolName)?> ay library system para sa mga mag-aaral, guro, at kawani ng paaralan. Para sa seguridad, student account lamang ang maaaring gawin sa public registration; ang teacher at staff account ay ibinibigay ng library staff.</p>
      </div>
    </section>

    <section class="home-section" aria-labelledby="services-title">
      <div class="home-section-heading">
        <h2 id="services-title">Ano ang puwedeng gawin dito?</h2>
        <p>Mga pangunahing serbisyo ng library na maa-access sa pamamagitan ng account mo.</p>
      </div>
      <div class="home-cards">
        <article class="home-card"><span class="home-icon" aria-hidden="true">▤</span><h3>Library books</h3><p>Subaybayan ang mga hiniram at isinauling libro at tingnan ang iyong loan information.</p></article>
        <article class="home-card"><span class="home-icon" aria-hidden="true">⌁</span><h3>QR transactions</h3><p>Gumagamit ang library staff ng QR scanning para mapabilis ang pagproseso ng borrow at return.</p></article>
        <article class="home-card"><span class="home-icon" aria-hidden="true">◷</span><h3>Library attendance</h3><p>Itinatala ng system ang library visits at nagbibigay-daan sa staff na pamahalaan ang attendance.</p></article>
      </div>
    </section>

    <section class="home-section" id="gabay" aria-labelledby="guide-title">
      <div class="home-section-heading">
        <h2 id="guide-title">Paano gumawa ng student account</h2>
        <p>Mag-register muna bago mag-login. Para ito sa mga mag-aaral; ang teacher at staff account ay ibinibigay ng library staff.</p>
      </div>
      <div class="home-steps">
        <article class="home-step"><h3>Buksan ang Register</h3><p>Pindutin ang “Gumawa ng account” o “Register” sa login page.</p></article>
        <article class="home-step"><h3>Ilagay ang school details</h3><p>Ihanda ang Student ID number (numero lamang), buong pangalan, aktibong email, at Grade 11 o Grade 12. Maaari ring ilagay ang track, strand, at section.</p></article>
        <article class="home-step"><h3>Gumawa ng password</h3><p>Gumamit ng hindi bababa sa 8 character na may kahit isang letra at isang numero. Ilagay ulit ito sa confirmation field.</p></article>
        <article class="home-step"><h3>Mag-login sa account</h3><p>Pagkatapos mag-register, bumalik sa Sign in. Gamitin ang Student ID number bilang username at ang password na ginawa mo.</p></article>
      </div>
      <p class="home-note"><strong>Paalala:</strong> Isang account lang ang maaaring gumamit ng isang email address. Kung hindi ka mag-aaral o hindi gumana ang registration, makipag-ugnayan sa library staff. Ang teacher at staff account ay ginagawa ng awtorisadong staff.</p>
    </section>

    <section class="home-bottom">
      <div><h2>Handa ka na bang magsimula?</h2><p>Mag-login kung mayroon ka nang account, o gumawa ng student account.</p></div>
      <div class="home-actions"><a class="home-signin" href="login.php?view=signin">Mag-login</a><a class="home-register" href="login.php?view=register">Register bilang student</a></div>
    </section>
  </main>
  <footer class="home-wrap home-footer">&copy; <?=date('Y')?> <?=h($schoolName)?> &middot; School Library</footer>
  <script src="assets/language.js?v=<?=filemtime(__DIR__.'/assets/language.js')?>"></script>
</body>
</html>
