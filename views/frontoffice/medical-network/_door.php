<?php
// The door of one professional and the brass plate beside it. Needs $pro (a row of users).
$doorOf = ['Psychologue' => 'support', 'Psychiatre' => 'medical', 'Addictologue' => 'recovery', 'Médecin généraliste' => 'orient'];
$doorName = $doorOf[$pro['specialite'] ?? ''] ?? 'medical';
?>
<span class="or-door" data-d="<?= $doorName ?>" aria-hidden="true"><img src="assets/world/door-medical.webp" width="1000" height="1029" alt="" loading="lazy"><span><i></i><i></i></span></span>
