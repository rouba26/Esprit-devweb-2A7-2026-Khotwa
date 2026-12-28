<footer class="footer" data-mark="<?= account_mark() ?>"><div class="container"><div class="f-help"><span class="f-help-num">190</span><span><b>Need help right now?</b> Call the SAMU, or the emergency number where you are. KHOTWA is not a medical service.</span></div><div class="f-grid"><div><a class="logo" href="index.php?action=home" aria-label="KHOTWA, home"><svg class="lg-mark" aria-hidden="true" focusable="false"><use href="#kh-mark"/></svg><span class="lg-word">KHOTWA</span></a><p class="f-lead">Every step makes a difference.</p><p class="ar" lang="ar" style="font-size:1.25rem">كل خطوة تصنع الفرق</p><?= lang_buttons('social langs') ?></div>
<div><h4>Navigate</h4><ul><li><a href="index.php?action=home">Home</a></li><li><a href="index.php?action=info&amp;page=explore">Explore</a></li><li><a href="index.php?action=info&amp;page=recovery-journey">Your Journey</a></li><li><a href="index.php?action=info&amp;page=prevention">Prevention</a></li></ul></div>
<div><h4>Explore</h4><ul><li><a href="index.php?action=info&amp;page=smart-orientation">Smart Orientation</a></li><li><a href="index.php?action=medical_network">Medical Network</a></li><li><a href="index.php?action=info&amp;page=recovery-journey">Recovery Journey</a></li><li><a href="index.php?action=info&amp;page=emotional-support">Emotional & Social Support</a></li><li><a href="index.php?action=info&amp;page=prevention">Prevention & Education</a></li><li><a href="index.php?action=info&amp;page=community">Awareness & Community</a></li></ul></div>
<div><h4>KHOTWA</h4><ul><li><a href="index.php?action=info&amp;page=about">About KHOTWA</a></li><li><a href="index.php?action=info&amp;page=contact">Contact</a></li><li><a href="index.php?action=info&amp;page=privacy">Privacy Policy</a></li></ul></div></div>
<div class="f-bottom"><span>© 2026 KHOTWA, a student project</span><span class="f-meta"><button class="f-tour" type="button" data-tour-reset>Show the welcome tour again</button><span>Made in Tunisia, one step at a time.</span></span><span class="f-toast" role="status" aria-live="polite" hidden></span></div></div></footer>
<?php include_once FRONT_INC . 'signin_modal.php'; ?>
<?php include_once FRONT_INC . 'rating_card.php'; ?>
<?php
$kcwHideOnPage = !empty($hideCompanionWidget)
    || (($_GET['action'] ?? '') === 'info' && ($_GET['page'] ?? '') === 'emotional-support');
if (!$kcwHideOnPage) { include_once FRONT_INC . 'companion_widget.php'; }
?>
<script defer src="<?= so_asset('js/khotwa-tour.js') ?>"></script>
<?php if (is_m2_page()) { include_once FRONT_INC . 'chat_widget.php'; } ?>
