<link rel="stylesheet" href="css/medical-premium.css">
<div class="kh-chat" id="kh-chat">
<button type="button" class="kh-launch" aria-expanded="false" aria-controls="kh-panel"><span aria-hidden="true">✦</span> Assistant Khotwa</button>
<section id="kh-panel" class="kh-panel" hidden aria-label="Assistant Khotwa">
<header><div><strong>✦ Khotwa AI</strong><small>Votre guide dans Khotwa</small></div><button type="button" id="kh-close" aria-label="Fermer">×</button></header>
<?php if(in_array($_SESSION['role'] ?? '', ['user','professional'],true)): ?>
<div id="chat-answer" role="log" aria-live="polite"><p class="kh-bubble">Bonjour ! Comment puis-je vous aider à naviguer dans Khotwa ?</p></div>
<form id="medical-chat" action="index.php?action=medical_chat" method="post" novalidate><?= csrf_field() ?><label class="kh-consent"><input type="checkbox" name="demo_consent" value="1"> Questions fictives uniquement, transmises au fournisseur IA. Aucune donnée personnelle ou médicale.</label><textarea name="question" maxlength="500" rows="2" aria-label="Votre question" placeholder="Comment réserver un rendez-vous ?"></textarea><div class="kh-actions"><button type="submit">Envoyer ↗</button><button type="button" id="chat-reset">Effacer</button></div></form>
<?php else: ?><p class="kh-guest">Connectez-vous pour discuter avec votre assistant.</p><a class="kh-login" href="index.php?action=login">Connexion</a><?php endif; ?>
</section></div><script src="js/medical-experience.js" defer></script><script src="js/chat-widget.js" defer></script>
