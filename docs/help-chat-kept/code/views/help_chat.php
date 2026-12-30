<?php
// "Need help?": the little light in the corner. It answers with the prepared texts of assets/help/answers.json, inside the browser (js/khotwa-help-ui.js, js/khotwa-help.js).
?>
<link rel="stylesheet" href="<?= so_asset('css/khotwa-help.css') ?>">
<button class="kc-open" type="button" id="kc-open" aria-haspopup="dialog" aria-controls="kc" aria-expanded="false" aria-label="Need help?" hidden><span>Need help?</span><img src="<?= so_asset('assets/help/light.webp') ?>" width="66" height="83" alt=""></button>
<div class="kc" id="kc" role="dialog" aria-labelledby="kc-t" hidden data-brain="<?= so_asset('js/khotwa-help.js') ?>" data-answers="<?= so_asset('assets/help/answers.json') ?>"<?= empty($_SESSION['user_id']) ? '' : ' data-in' ?>>
 <div class="kc-h"><img src="<?= so_asset('assets/help/light.webp') ?>" width="84" height="105" alt=""><h2 id="kc-t">What are you looking for?</h2><p>Ask me, or pick a subject.</p><button class="kc-x" type="button" aria-label="Close">×</button></div>
 <div class="kc-log" id="kc-log" role="log" aria-live="polite" tabindex="0" aria-label="Answers"></div>
 <form class="kc-f" id="kc-f" autocomplete="off"><input id="kc-q" type="text" maxlength="300" placeholder="Write your question" aria-label="Write your question" enterkeyhint="send"><button type="submit">Ask</button><p>What you write stays in your browser.</p></form>
 <p class="kc-sos"><span>In danger?</span> <a href="tel:190">Call 190</a></p>
</div>
<script defer src="<?= so_asset('js/khotwa-help-ui.js') ?>"></script>
