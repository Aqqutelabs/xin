<section class="home-ask" id="ask" aria-labelledby="home-ask-title">
 <div class="wrap">
  <div class="ha-copy">
   <p class="eyebrow">Anonymous messaging</p>
   <?php $askHeading = xinng_feature('home_hero') ? 'h2' : 'h1'; ?>
   <<?= $askHeading ?> id="home-ask-title">Real friends.<br><span>Unfiltered<br>conversations.</span></<?= $askHeading ?>>
   <p class="ha-tag">Ask. Reveal. Share.</p>
   <a class="button" href="<?= $isSignedIn ? 'ask' : 'signup' ?>"><?= $isSignedIn ? 'Open your inbox' : 'Get your anonymous link' ?> <?= home_icon('arrow') ?></a>
  </div>
  <div class="ha-scene">
   <div class="ha-stage">
    <div class="ha-story" role="group" aria-label="Example answer card">
     <strong>✦ Ask</strong>
     <div><small>Anonymous</small>Who’s your<br>secret crush?</div>
     <b>The one who<br>just asked. 👀</b>
     <span>xin.ng/mia/ask</span>
    </div>
    <span class="ha-note ha-top">What’s your biggest ick?</span>
    <span class="ha-note ha-side">Your laugh is<br>my favourite sound.</span>
    <span class="ha-note ha-base">Okay, I wrote that song about you.</span>
    <img class="ha-dragon" src="assets/images/drag-xinng/stare.png" alt="" loading="<?= xinng_full_mode() ? 'lazy' : 'eager' ?>" decoding="async">
    <span class="ha-face" aria-hidden="true"><i></i></span>
    <svg class="ha-heart" viewBox="0 0 100 98" aria-hidden="true">
     <defs><radialGradient id="ha-ruby" cx=".34" cy=".25" r=".76">
      <stop stop-color="#ffaca3"/><stop offset=".39" stop-color="#ff403d"/><stop offset=".75" stop-color="#d00619"/><stop offset="1" stop-color="#710317"/>
     </radialGradient></defs>
     <path fill="url(#ha-ruby)" d="M50 20C24-14-15 18 9 54Q22 74 45 90Q50 94 55 90Q78 74 91 54C115 18 76-14 50 20"/>
     <path d="M16 32 Q18 18 31 18M64 19Q70 15 77 19" fill="none" stroke="#fff" stroke-opacity=".73" stroke-width="6" stroke-linecap="round"/>
    </svg>
   </div>
  </div>
 </div>
</section>
