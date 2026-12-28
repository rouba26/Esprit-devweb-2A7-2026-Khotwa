<?php $pageTitle = 'Home'; ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title><?= e($pageTitle) ?> — KHOTWA</title>
<meta name="description" content="KHOTWA helps young people understand addiction, find support and move forward, without judgment. Every journey begins with one step.">
<meta name="theme-color" content="#000B16">
<link rel="icon" type="image/svg+xml" href="img/khotwa-mark.svg?v=3">
<script src="js/khotwa-tier.js?v=2"></script>
<link rel="preload" href="assets/fonts/readex-pro-latin-full-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="css/home-template.css?v=60"><link rel="stylesheet" href="css/nav-groups.css?v=3">
<link rel="stylesheet" href="assets/vendor/lenis/lenis.css"><link rel="stylesheet" href="css/khotwa-v2.css?v=22"><link rel="stylesheet" href="css/khotwa-home.css?v=54">
</head><body id="top" class="kh-home"><?php include FRONT_INC . 'public_nav.php'; ?>

<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
 <symbol id="i-compass" viewBox="0 0 32 32"><circle cx="16" cy="16" r="12" fill="none" stroke="currentColor" stroke-width="2.5"/><path d="M21 11l-3 8-8 3 3-8z" fill="currentColor"/></symbol>
 <symbol id="i-cross" viewBox="0 0 32 32"><path d="M12 5h8v7h7v8h-7v7h-8v-7H5v-8h7z" fill="currentColor"/></symbol>
 <symbol id="i-flag" viewBox="0 0 32 32"><path d="M8 28V5m0 2h16l-4 6 4 6H8" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/></symbol>
 <symbol id="i-chat" viewBox="0 0 32 32"><path d="M5 8h22v14H15l-6 5v-5H5z" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/></symbol>
 <symbol id="i-book" viewBox="0 0 32 32"><path d="M16 8c-3-3-8-3-11-2v18c3-1 8-1 11 2 3-3 8-3 11-2V6c-3-1-8-1-11 2zM16 8v18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/></symbol>
 <symbol id="i-mega" viewBox="0 0 32 32"><path d="M5 13h6l11-6v18l-11-6H5zM11 19l2 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/></symbol>
 <symbol id="i-go" viewBox="0 0 20 20"><path d="M4 10h11M11 5l5 5-5 5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
 <symbol id="i-step" viewBox="0 0 24 12"><path d="M3 0h18q3 0 3 3v2.5L17.5 12H3q-3 0-3-3V3q0-3 3-3z"/></symbol>
</defs></svg>

<main id="main"><div class="page-flash"><?php render_flashes(); ?></div>

<!-- 1 · THE LIGHT YOU CARRY: real-time 3D, driven by js/khotwa-hero.js. Without it, four still pictures. -->
<section class="kh-hero" id="hero" data-step="Start">
 <div class="kh-stage" data-ch="0">
  <div class="kh-ch is-on"><picture class="kh-still"><source media="(orientation:portrait)" srcset="assets/light/1-tall.webp"><img src="assets/light/1.webp" alt="A small light over stepping stones in a dark valley" width="1600" height="900" loading="lazy" decoding="async"></picture><div class="kh-ch-copy">
   <h1 class="kh-title">The light you&nbsp;carry.</h1>
   <p class="kh-lead">Even on the hardest nights, something in you still shines. KHOTWA helps you follow it, without judgment and without giving your name.</p>
   <div class="kh-actions"><a class="btn btn-gold" href="#next">Take your first step <span class="steps" aria-hidden="true"><i></i><i></i><i></i></span></a><a class="btn kh-btn-line" href="index.php?action=prendre_rdv">Book an appointment</a></div>
  </div></div>
  <div class="kh-ch"><picture class="kh-still"><source media="(orientation:portrait)" srcset="assets/light/2-tall.webp"><img src="assets/light/2.webp" alt="Other lights join it" width="1600" height="900" loading="lazy" decoding="async"></picture><div class="kh-ch-copy"><h2 class="kh-title">You will not travel&nbsp;alone.</h2><p class="kh-lead">There are health professionals you can book, and people ready to listen.</p></div></div>
  <div class="kh-ch"><picture class="kh-still"><source media="(orientation:portrait)" srcset="assets/light/3-tall.webp"><img src="assets/light/3.webp" alt="Flowers have opened where the light went by" width="1600" height="900" loading="lazy" decoding="async"></picture><div class="kh-ch-copy"><h2 class="kh-title">What you pass through starts to&nbsp;grow.</h2><p class="kh-lead">Every small step counts. Slipping back is part of the road, not the end of it.</p></div></div>
  <div class="kh-ch kh-ch-dawn"><picture class="kh-still"><source media="(orientation:portrait)" srcset="assets/light/4-tall.webp"><img src="assets/light/4.webp" alt="Morning over the lake: the lights form the KHOTWA mark" width="1600" height="900" loading="lazy" decoding="async"></picture><div class="kh-ch-copy"><h2 class="kh-title">Every step makes a&nbsp;difference.</h2><p class="kh-kufi" lang="ar" dir="rtl">كل خطوة تصنع الفرق</p><p class="kh-lead">Yours can start here.</p></div></div>
  <i class="kh-seed" aria-hidden="true"></i>
  <p class="kh-cue" aria-hidden="true">Scroll to guide the light</p>
  <a class="kh-skip-intro" href="#explore">Skip intro</a>
 </div>
</section>

<!-- 2 · SIX DOORS in one white street; the one you stand in front of opens ---->
<section class="ko-street" id="explore" data-step="Explore">
 <div class="ko-wall" aria-hidden="true"></div>
 <div class="kh-explore-pin" id="ways">
  <div class="kh-explore-track">
   <header class="kh-explore-head">
    <h2 class="kh-h2" data-hexp="35">Six ways in. Start with any&nbsp;one.</h2>
    <p>Each one opens onto a different kind of help. Look around, pick one, or come back later.</p>
    <div class="kh-ways-nav" hidden><button type="button" data-go="-1" aria-controls="ways" aria-label="Previous ways in"><svg aria-hidden="true"><use href="#i-go"/></svg></button><button type="button" data-go="1" aria-controls="ways" aria-label="More ways in"><svg aria-hidden="true"><use href="#i-go"/></svg></button></div>
   </header>
   <a class="ko-door" href="index.php?action=info&amp;page=smart-orientation"><span class="ko-way" aria-hidden="true"><img src="assets/world/door-orient.webp" alt="" width="1000" height="1029" loading="lazy" decoding="async"><span class="ko-leaves"><i style="background-image:url(assets/world/leaf-orient.webp)"></i><i style="background-image:url(assets/world/leaf-orient.webp)"></i></span><b data-lamp></b></span><span class="ko-sign"><strong>Smart Orientation</strong><span class="ko-p">A few guided questions to see which kind of support may suit you.</span><span class="ko-go">Find your direction<svg aria-hidden="true"><use href="#i-go"/></svg></span></span></a>
   <a class="ko-door" href="index.php?action=medical_network"><span class="ko-way" aria-hidden="true"><img src="assets/world/door-medical.webp" alt="" width="1000" height="1029" loading="lazy" decoding="async"><span class="ko-leaves"><i style="background-image:url(assets/world/leaf-medical.webp)"></i><i style="background-image:url(assets/world/leaf-medical.webp)"></i></span><b data-lamp></b></span><span class="ko-sign"><strong>Medical Network</strong><span class="ko-p">Find health professionals and organisations, and book a visit.</span><span class="ko-go">Find support<svg aria-hidden="true"><use href="#i-go"/></svg></span></span></a>
   <a class="ko-door" href="index.php?action=info&amp;page=recovery-journey"><span class="ko-way" aria-hidden="true"><img src="assets/world/door-recovery.webp" alt="" width="1000" height="1029" loading="lazy" decoding="async"><span class="ko-leaves"><i style="background-image:url(assets/world/leaf-recovery.webp)"></i><i style="background-image:url(assets/world/leaf-recovery.webp)"></i></span><b data-lamp></b></span><span class="ko-sign"><strong>Recovery Journey</strong><span class="ko-p">Set realistic goals and watch every small step count.</span><span class="ko-go">Plan your steps<svg aria-hidden="true"><use href="#i-go"/></svg></span></span></a>
   <a class="ko-door" href="index.php?action=info&amp;page=emotional-support"><span class="ko-way" aria-hidden="true"><img src="assets/world/door-support.webp" alt="" width="1000" height="1029" loading="lazy" decoding="async"><span class="ko-leaves"><i style="background-image:url(assets/world/leaf-support.webp)"></i><i style="background-image:url(assets/world/leaf-support.webp)"></i></span><b data-lamp></b></span><span class="ko-sign"><strong>Emotional &amp; Social Support</strong><span class="ko-p">A place to listen, to share and to be heard by people who understand.</span><span class="ko-go">Find a listening space<svg aria-hidden="true"><use href="#i-go"/></svg></span></span></a>
   <a class="ko-door" href="index.php?action=info&amp;page=prevention"><span class="ko-way" aria-hidden="true"><img src="assets/world/door-learn.webp" alt="" width="1000" height="1029" loading="lazy" decoding="async"><span class="ko-leaves"><i style="background-image:url(assets/world/leaf-learn.webp)"></i><i style="background-image:url(assets/world/leaf-learn.webp)"></i></span><b data-lamp></b></span><span class="ko-sign"><strong>Prevention &amp; Education</strong><span class="ko-p">Clear lessons and quizzes about addiction, written without judgment.</span><span class="ko-go">Start learning<svg aria-hidden="true"><use href="#i-go"/></svg></span></span></a>
   <a class="ko-door" href="index.php?action=info&amp;page=community"><span class="ko-way" aria-hidden="true"><img src="assets/world/door-community.webp" alt="" width="1000" height="1029" loading="lazy" decoding="async"><span class="ko-leaves"><i style="background-image:url(assets/world/leaf-community.webp)"></i><i style="background-image:url(assets/world/leaf-community.webp)"></i></span><b data-lamp></b></span><span class="ko-sign"><strong>Awareness &amp; Community</strong><span class="ko-p">Campaigns, events and initiatives you can join or start.</span><span class="ko-go">Join in<svg aria-hidden="true"><use href="#i-go"/></svg></span></span></a>
  </div>
 </div>
</section>

<!-- 3 · THE MESSAGE you did not send: it types "I'm fine.", deletes it, then you choose -->
<section class="kw ko-msg" id="next" data-step="Your step" data-dark>
 <div class="container">
  <div class="kh-head"><h2 class="kh-h2">What's your next step?</h2><p>There is no wrong answer. Pick the one closest to where you are today.</p></div>
  <div class="ko-phone">
   <div class="ko-top" aria-hidden="true"><svg><use href="#kh-mark"/></svg><b>KHOTWA</b></div>
   <div class="ko-chat">
    <p class="ko-in">How are you, really?</p>
    <p class="ko-out" hidden></p>
    <div class="ko-in ko-reply" hidden><span class="ko-dots" aria-hidden="true"><i></i><i></i><i></i></span><div class="kh-next-out" id="next-out" aria-live="polite" hidden></div></div>
   </div>
   <div class="ko-write" aria-hidden="true"><span class="ko-type"></span><i></i></div>
   <div class="ko-picks" role="group" aria-label="Choose your next step">
    <button type="button" data-choice="understand" aria-pressed="false">I want to understand.</button>
    <button type="button" data-choice="talk" aria-pressed="false">I need someone to talk to.</button>
    <button type="button" data-choice="help" aria-pressed="false">I want to help someone.</button>
   </div>
  </div>
 </div>
</section>

<!-- 4 · THE LEAFLET: folded in four, one line drawn across it ----------------->
<section class="kw ko-how" id="how" data-step="How it works">
 <div class="container">
  <div class="kh-head"><h2 class="kh-h2">How KHOTWA works.</h2><p>Four steps. You can stop on any of them for as long as you need.</p></div>
  <ol class="ko-leaflet">
   <li><div class="ko-panel"><svg viewBox="0 36 460 250" aria-hidden="true" focusable="false"><path pathLength="1" d="M0 250H230A90 90 0 1 1 230 70A90 90 0 0 1 230 250L186 206L217 147L274 114L243 173L186 206L230 250H460"/></svg><h3>Discover</h3><p>Get to know the platform and what it offers.</p></div></li>
   <li><div class="ko-panel"><svg viewBox="1840 36 460 250" aria-hidden="true" focusable="false"><path pathLength="1" d="M1840 250H2070C2040 224 1990 218 1944 230V108C1990 96 2040 102 2070 128C2100 102 2150 96 2196 108V230C2150 218 2100 224 2070 250V128V250H2300"/></svg><h3>Understand</h3><p>Reflect on your situation and name what you need.</p></div></li>
   <li><div class="ko-panel"><svg viewBox="1380 36 460 250" aria-hidden="true" focusable="false"><path pathLength="1" d="M1380 250H1462L1480 206H1470Q1440 206 1440 176V120Q1440 90 1470 90H1584Q1614 90 1614 120V176Q1614 206 1584 206H1512L1462 250H1770L1722 216H1674Q1648 216 1648 190V164Q1648 138 1674 138H1764Q1790 138 1790 164V190Q1790 216 1764 216H1754L1770 250H1840"/></svg><h3>Connect</h3><p>Find support and resources that fit you.</p></div></li>
   <li><div class="ko-panel"><svg viewBox="920 36 460 250" aria-hidden="true" focusable="false"><path pathLength="1" d="M920 250H1000V214H1056V178H1112V142H1168V58L1226 80L1168 102V142H1214C1262 142 1250 250 1312 250H1380"/></svg><h3>Move forward</h3><p>Set goals and keep going, one step at a time.</p></div></li>
  </ol>
 </div>
</section>

<!-- 5 · THE DIARY: your light shows what is between the lines ------------------>
<section class="kw ko-learn" id="learn" data-step="Learn">
 <div class="container">
  <div class="kh-head"><h2 class="kh-h2">Learn, question, share.</h2><p>Short, honest reading about addiction and the people around it.</p></div>
  <div class="ko-desk">
   <article class="ko-diary">
    <div class="ko-page kw-signs"><ul class="ko-days"><li><b>Mon</b>Slept&nbsp;badly. Long week.</li><li><b>Tue</b>Told Mum I was busy. I&nbsp;wasn't.</li><li><b>Wed</b>Just&nbsp;one, to relax.</li><li><b>Thu</b>Skipped football again.</li><li><b>Fri</b>Same as Wednesday. I'm&nbsp;fine.</li></ul><ul class="ko-days ko-seen" aria-hidden="true"><li><b>Mon</b><mark>Slept&nbsp;badly</mark>. Long week.<em>sleep</em></li><li><b>Tue</b>Told Mum I was busy. <mark>I&nbsp;wasn't</mark>.<em>hiding it</em></li><li><b>Wed</b><mark>Just&nbsp;one</mark>, to relax.<em>needing it</em></li><li><b>Thu</b>Skipped football <mark>again</mark>.<em>pulling away</em></li><li><b>Fri</b>Same as Wednesday. <mark>I'm&nbsp;fine</mark>.<em>really?</em></li></ul><i aria-hidden="true"></i></div>
    <div class="ko-page ko-guide"><span class="kicker">Guide</span><h3>Noticing the first signs</h3><p>A habit rarely becomes a problem overnight. This guide looks at the small changes worth noticing in yourself or in someone close to you, and what to do next.</p><a class="link" href="index.php?action=info&amp;page=prevention">Read the guide</a></div>
   </article>
   <div class="ko-card kh-quiz" id="quiz"><span class="kh-quiz-tag">Myth or fact?</span><h3>“Asking for help is a sign of weakness.”</h3><div class="opts"><button type="button" data-ans="myth">Myth</button><button type="button" data-ans="fact">Fact</button></div><p class="fb" aria-live="polite"></p><span class="ko-stamp" aria-hidden="true">Myth</span></div>
   <div class="ko-slips">
    <article class="ko-slip"><span class="kicker">Awareness</span><h3>Talking without judgment</h3><p>Simple ways to open a conversation with a friend who may be struggling.</p></article>
    <article class="ko-slip"><span class="kicker">Understanding</span><h3>Why asking for help is hard</h3><p>Shame, fear and silence: what holds people back, and how to ease it.</p></article>
   </div>
   <ul class="kh-res">
    <li><a href="index.php?action=info&amp;page=prevention">How to talk to a friend<svg aria-hidden="true"><use href="#i-go"/></svg></a></li>
    <li><a href="index.php?action=info&amp;page=prevention">Know your limits: a self-check<svg aria-hidden="true"><use href="#i-go"/></svg></a></li>
    <li><a href="index.php?action=medical_network">Where to find professional help<svg aria-hidden="true"><use href="#i-go"/></svg></a></li>
   </ul>
   <div class="ko-flyer"><h3>Small actions, shared widely.</h3><p>Campaigns and events run by the KHOTWA community.</p><a class="btn btn-primary" href="index.php?action=info&amp;page=community">See what's happening</a><div class="ko-tabs" aria-hidden="true"><i>one step</i><i>one step</i><i>one step</i><i>one step</i><i>one step</i><i>one step</i><i>one step</i></div></div>
  </div>
 </div>
</section>

<!-- 6 · THREE RITUALS: a window, a letter, a circle of chairs ------------------>
<section class="kw ko-room" id="rituals" data-step="Rituals">
 <div class="container">
  <div class="kh-head"><h2 class="kh-h2">Three small rituals, only on KHOTWA.</h2><p>Little things to do on a hard day, or a good one.</p></div>
  <div class="ko-room-row">
   <div class="ko-room-copy"><h3>My Future Self</h3><p>Imagine who you want to become. Start building that future today.</p>
    <div class="ko-cal" role="group" aria-label="See the tree outside the window grow">
     <button type="button" data-age="0" aria-pressed="true"><b>Today</b><i aria-hidden="true"></i>One small step</button>
     <button type="button" data-age="1" aria-pressed="false"><b>Next month</b><i aria-hidden="true"></i>A habit that holds</button>
     <button type="button" data-age="2" aria-pressed="false"><b>One day</b><i aria-hidden="true"></i>The change you imagined</button>
    </div>
    <a class="btn btn-primary" href="index.php?action=info&amp;page=recovery-journey">Imagine my path</a></div>
   <div class="ko-window kw-tree" data-now="0"><img src="assets/world/tree-1.webp" alt="Outside the window, a tree with bare branches" width="800" height="1039" loading="lazy" decoding="async"><img src="assets/world/tree-2.webp" alt="The same tree with its first leaves" width="800" height="1039" loading="lazy" decoding="async"><img src="assets/world/tree-3.webp" alt="The same tree in full leaf" width="800" height="1039" loading="lazy" decoding="async"><img class="ko-frame" src="assets/world/window.webp" alt="" width="1280" height="1120" loading="lazy" decoding="async"></div>
  </div>
 </div>
</section>

<section class="kw kw-scene kw-letter" id="capsule-ritual" data-dark>
 <picture class="kw-bg" aria-hidden="true"><source media="(orientation:portrait)" srcset="assets/world/dusk-tall.webp"><img src="assets/world/dusk.webp" alt="" width="2000" height="1125" loading="lazy" decoding="async"></picture>
 <div class="container">
  <div class="kw-letter-copy"><h2 class="kh-h2">My Future Capsule</h2><p>Write today what you want your future self to remember.</p></div>
  <div class="kw-paper"><i data-ember aria-hidden="true"></i>
   <label for="letter">Dear me,</label>
   <textarea id="letter" rows="5" maxlength="2000" placeholder="Start here. A few words are enough."></textarea>
   <div class="kw-paper-end"><button class="btn btn-primary" type="button" data-open="capsule">Write my capsule</button><p>Your capsule stays on this device only.</p></div>
   <img class="ko-pen" src="assets/world/pen.webp" alt="" width="420" height="413" loading="lazy" decoding="async">
   <div class="ko-envelope" aria-hidden="true"><span>To me,<br>a little later</span><img src="assets/world/seal.webp?v=3" alt="" width="260" height="259" loading="lazy" decoding="async"></div>
  </div>
 </div>
 <img class="kw-bank" src="assets/world/bank-2.webp" alt="" width="2200" height="620" loading="lazy" decoding="async">
</section>

<section class="kw ko-circle" id="circle" data-dark>
 <div class="ko-stage"><picture><source media="(orientation:portrait)" srcset="assets/world/room-0-tall.webp?v=3"><img src="assets/world/room-0.webp?v=3" alt="Chairs in the evening light. One of them is orange." width="2000" height="1125" loading="lazy" decoding="async"></picture><picture><source media="(orientation:portrait)" srcset="assets/world/room-1-tall.webp?v=3"><img src="assets/world/room-1.webp?v=3" alt="The chairs look empty, but the shadows on the wall show people sitting together." width="2000" height="1125" loading="lazy" decoding="async"></picture><picture><source media="(orientation:portrait)" srcset="assets/world/room-2-tall.webp?v=3"><img src="assets/world/room-2.webp?v=3" alt="" width="2000" height="1125" loading="lazy" decoding="async"></picture><button type="button" class="ko-seat" aria-pressed="false"><span>Take this seat</span></button></div>
 <div class="container"><div class="ko-circle-copy">
  <h2 class="kh-h2" data-hexp="25">The Invisible Circle</h2>
  <p>Sometimes, knowing you're not alone changes everything.</p>
  <a class="btn btn-gold" href="index.php?action=info&amp;page=emotional-support">Discover the circle <span class="steps" aria-hidden="true"><i></i><i></i><i></i></span></a>
 </div></div>
</section>

<!-- 7 · THE FIRST STEP ------------------------------------------------------>
<section class="kh-final" id="first-step" data-step="Your first step" data-dark>
 <div class="container">
  <div class="kh-final-panel"><div class="kh-lantern" aria-hidden="true"></div>
   <svg class="kh-final-mark" viewBox="480 100 590 510" aria-hidden="true" focusable="false"><?php include FRONT_INC . 'khotwa_mark.php'; ?></svg>
   <div class="kh-final-copy">
    <h2 class="kh-h2">Your first step matters.</h2>
    <p>You don't have to figure everything out today. Start by finding out what support is there for you.</p>
    <a class="btn btn-gold" href="index.php?action=info&amp;page=smart-orientation">Take your first step <span class="steps" aria-hidden="true"><i></i><i></i><i></i></span></a>
   </div>
  </div>
 </div>
</section>

<section class="kh-partner" id="partner" data-dark>
 <div class="container kh-partner-grid">
  <div><h2 class="kh-h2">Are you a health professional?</h2><p>Join the KHOTWA network and be the person someone finds when they take their first step.</p>
  <a class="btn btn-light" href="index.php?action=register&amp;type=professional">Become a partner <span class="steps" aria-hidden="true"><i></i><i></i><i></i></span></a></div>
  <div class="ko-badge" aria-hidden="true"><i></i><div><svg><use href="#kh-mark"/></svg><b>KHOTWA network</b><span>Your name here</span><small>Health professional</small></div></div>
 </div>
</section>
</main>

<div class="kh-dock" aria-hidden="true"><a class="btn btn-gold" href="#next" tabindex="-1">Take your first step</a><a class="kh-dock-book" href="index.php?action=prendre_rdv" tabindex="-1">Book</a></div>

<div class="modal" id="capsule" role="dialog" aria-modal="true" aria-labelledby="cap-t"><div class="modal-box"><button class="modal-x" aria-label="Close">✕</button>
 <h3 id="cap-t" style="margin-bottom:.5rem">My Future Capsule</h3>
 <form id="capsule-form" novalidate><p id="capsule-error" class="alert" role="alert" hidden></p><div class="field"><label for="msg">Your message to your future self</label><textarea class="input" id="msg" name="msg" rows="4"></textarea></div>
 <div class="field"><label for="date">Open on</label><input class="input" type="date" id="date" name="date"></div>
 <button class="btn btn-primary" type="submit">Seal my capsule</button><p class="alert alert-success" id="capsule-ok" hidden style="margin-top:1rem">Your capsule is sealed in this browser.</p></form></div></div>
<?php include FRONT_INC . 'public_footer.php'; ?>
<script src="assets/vendor/lenis/lenis.min.js"></script><script src="assets/vendor/gsap/gsap.min.js"></script><script src="assets/vendor/gsap/ScrollTrigger.min.js"></script>
<script src="js/home-template.js?v=58"></script><script src="js/khotwa-home.js?v=32"></script><script src="js/khotwa-hero.js?v=8" data-world="js/khotwa-light.js?v=15"></script></body></html>
