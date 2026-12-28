<?php
// "How was KHOTWA for you?": appears at the end of the home page and of the public pages (js/khotwa-rate.js).
// On the other pages it stays hidden and only delivers a rating chosen just before logging in.
$rateMember = !empty($_SESSION['user_id']);
$rateHere = in_array($_GET['action'] ?? 'home', ['home', 'info'], true);
if ($rateMember || $rateHere):
    $rateWords = [1 => 'Not helpful', 'A little helpful', 'Helpful', 'Very helpful', 'It really helped me'];
?>
<link rel="stylesheet" href="<?= so_asset('css/khotwa-rate.css') ?>">
<aside class="kr" id="rate" aria-labelledby="kr-t" hidden data-rated="<?= RatingController::mine() ?>"<?= $rateHere ? ' data-here' : '' ?><?= $rateMember ? ' data-token="' . e(UserController::getCsrfToken()) . '"' : '' ?>>
 <button class="kr-x" type="button" aria-label="Close the rating">✕</button>
 <svg class="kr-ok" viewBox="0 0 40 40" aria-hidden="true" focusable="false"><circle cx="20" cy="20" r="20" fill="#00777A"/><path d="m11.500 20.500 6 6 11-12.500" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>
 <h2 id="kr-t">How was KHOTWA for you?</h2>
 <div class="kr-steps" role="group" aria-label="Your rating, from 1 to 5"><?php foreach ($rateWords as $n => $word): ?><button type="button" data-score="<?= $n ?>" data-word="<?= e($word) ?>" aria-pressed="false" aria-label="<?= $n ?> out of 5: <?= e($word) ?>"><span><?= $n ?></span></button><?php endforeach; ?><svg class="kr-flag" viewBox="0 0 24 34" aria-hidden="true" focusable="false"><path d="M5 33V3" stroke="#002345" stroke-width="2.4" stroke-linecap="round"/><path d="M6 3.5C11 .8 14 7 21 4v11c-7 3-10-3.200-15-.5Z" fill="#009E9F"/></svg></div>
 <p class="kr-word" role="status">Pick a step</p>
 <p class="kr-note">Only the team sees it, with your username.</p>
 <button class="kr-again" type="button">Change my rating</button>
</aside>
<script defer src="<?= so_asset('js/khotwa-rate.js') ?>"></script>
<?php endif; ?>
