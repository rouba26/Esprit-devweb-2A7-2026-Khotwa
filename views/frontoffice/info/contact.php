<main id="main" class="hm-page">
  <div class="container"><h1>Who do you want to reach?</h1><p class="mn-lead">Each question has its own door. Pick the closest one.</p>
    <div class="hm-reach">
      <a class="is-sos" href="tel:190"><strong>Someone is in danger</strong><span>Call the SAMU on 190, or the emergency number where you are.</span><b>Call 190</b></a>
      <a href="index.php?action=medical_network"><strong>I have a question about my health</strong><span>Ask a professional. You can say it in your own words when you book.</span><b>Find a professional</b></a>
      <a href="index.php?action=support_groups"><strong>I want to talk to someone</strong><span>Write in a support circle, with your username or anonymously.</span><b>See the circles</b></a>
      <?php if (empty($_SESSION['user_id'])): ?>
      <a href="index.php?action=forgot"><strong>I cannot get into my account</strong><span>Choose a new password with your email address.</span><b>Reset my password</b></a>
      <a href="index.php?action=register&amp;type=professional"><strong>I am a professional</strong><span>Create a professional account. The team checks it before it opens.</span><b>Join the network</b></a>
      <?php else: ?>
      <a href="index.php?action=profile_edit"><strong>I need to change something in my account</strong><span>Your username, email, photo and password, or closing the account.</span><b>Edit my profile</b></a>
      <?php endif; ?>
    </div>
    <section class="pc" id="write" aria-labelledby="pc-t">
      <?php $err = fn($k) => isset($contact['errors'][$k]) ? '<p class="pc-err" id="pc-' . $k . '-err">' . e($contact['errors'][$k]) . '</p>' : ''; $bad = fn($k) => isset($contact['errors'][$k]) ? ' aria-invalid="true" aria-describedby="pc-' . $k . '-err"' : ''; ?>
      <h2 id="pc-t"><?= $contact['sent'] !== null ? 'We have your message' : 'None of these? Write to us' ?></h2>
      <?php if ($contact['sent'] !== null): ?>
      <div class="pc-card is-sent" role="status">
        <div class="pc-left"><p class="pc-hand">Thank you for writing.</p><p>If your message needs an answer, it will go to <strong><?= e($contact['sent']) ?></strong>.</p><form action="index.php#write"><input type="hidden" name="action" value="info"><input type="hidden" name="page" value="contact"><input type="hidden" name="again" value="1"><button class="or-link">Write another one</button></form></div>
        <div class="pc-right"><i class="pc-stamp" aria-hidden="true"><svg><use href="#kh-mark"/></svg></i><b class="pc-mark" aria-hidden="true"><?= date('j M Y') ?></b><p class="pc-to">To KHOTWA<br>Tunisia</p></div>
      </div>
      <?php else: ?>
      <p class="pc-lead">Your message goes to the KHOTWA team. This is not for emergencies: in danger, call <a href="tel:190">190</a>.</p>
      <form class="pc-card pc-form" method="post" action="index.php?action=info&amp;page=contact#write">
        <?= csrf_field() ?><p class="pc-trap" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></p>
        <?php if (isset($contact['errors']['form'])): ?><p class="pc-err pc-all" role="alert"><?= e($contact['errors']['form']) ?></p><?php endif; ?>
        <div class="pc-left"><label for="pc-message">Your message</label><textarea id="pc-message" name="message" rows="7" maxlength="<?= $contact['max'] ?>" required placeholder="Hello, I would like to ask…"<?= $bad('message') ?>><?= e($contact['message']) ?></textarea><?= $err('message') ?><small data-left hidden></small></div>
        <div class="pc-right"><i class="pc-stamp" aria-hidden="true"><svg><use href="#kh-mark"/></svg></i><p class="pc-to">To KHOTWA<br>Tunisia</p>
          <label for="pc-name">Your name <em>if you like</em></label><input id="pc-name" name="name" maxlength="80" autocomplete="name" value="<?= e($contact['name']) ?>">
          <label for="pc-email">Your email, for the answer</label><input id="pc-email" type="email" name="email" maxlength="150" required autocomplete="email" value="<?= e($contact['email']) ?>"<?= $bad('email') ?>><?= $err('email') ?>
          <button class="btn btn-primary">Send</button></div>
      </form>
      <?php endif; ?>
    </section></div>
</main>
