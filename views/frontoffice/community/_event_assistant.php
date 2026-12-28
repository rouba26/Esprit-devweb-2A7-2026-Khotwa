<?php
$eaCopy = [
'en'=>['title'=>'Your personal event guide','intro'=>'Tell me what interests you. I can help you find workshops, talks and community activities that are open for registration.','chat'=>'What would you like to explore?','stress'=>'Stress management','workshop'=>'Practical workshops','week'=>'This week','online'=>'Online events','message'=>'Describe your interests or ask a question…','send'=>'Send','privacy'=>'Personalize with my data (optional)','history'=>'Use my previous registrations, supported campaigns and profile city.','orientation'=>'Use only the broad theme of my latest Smart Orientation questionnaire. No scores or answers.','note'=>'You decide what to share. Suggestions are not a medical recommendation.','clear'=>'Start over','results'=>'Suggested tickets','more'=>'Other events','why'=>'Why these?','all'=>'See all events'],
'fr'=>['title'=>'Votre guide des événements','intro'=>'Dites-moi ce qui vous intéresse. Je vous aide à trouver des ateliers, conférences et activités communautaires ouverts aux inscriptions.','chat'=>'Que souhaitez-vous découvrir ?','stress'=>'Gestion du stress','workshop'=>'Ateliers pratiques','week'=>'Cette semaine','online'=>'En ligne','message'=>'Décrivez vos intérêts ou posez une question…','send'=>'Envoyer','privacy'=>'Personnaliser avec mes données (facultatif)','history'=>'Utiliser mes inscriptions précédentes, campagnes soutenues et ville du profil.','orientation'=>'Utiliser uniquement le thème général de mon dernier questionnaire Smart Orientation. Aucun score ni réponse.','note'=>'Vous choisissez quoi partager. Les suggestions ne sont pas des recommandations médicales.','clear'=>'Recommencer','results'=>'Billets suggérés','more'=>'Autres événements','why'=>'Pourquoi ceux-ci ?','all'=>'Voir tous les événements'],
'ar'=>['title'=>'دليلك الشخصي للفعاليات','intro'=>'أخبرني بما يهمك. سأساعدك في العثور على الورش والمحاضرات والأنشطة المجتمعية المتاحة للتسجيل.','chat'=>'ماذا ترغب في اكتشافه؟','stress'=>'إدارة التوتر','workshop'=>'ورش عملية','week'=>'هذا الأسبوع','online'=>'فعاليات عن بعد','message'=>'صف اهتماماتك أو اطرح سؤالاً…','send'=>'إرسال','privacy'=>'تخصيص باستخدام بياناتي (اختياري)','history'=>'استخدام تسجيلاتي السابقة والحملات التي دعمتها ومدينة ملفي الشخصي.','orientation'=>'استخدام الموضوع العام فقط من آخر استبيان Smart Orientation، دون الدرجات أو الإجابات.','note'=>'أنت تختار ما تشاركه. الاقتراحات ليست توصيات طبية.','clear'=>'ابدأ من جديد','results'=>'تذاكر مقترحة','more'=>'فعاليات أخرى','why'=>'لماذا هذه؟','all'=>'عرض كل الفعاليات']
];
$eaLanguage=lang();
$eaText=$eaCopy[$eaLanguage]??$eaCopy['en'];
?>
<section class="ea" id="event-assistant" data-lang="<?= e($eaLanguage) ?>" data-url="index.php?action=event_assistant" translate="no" aria-labelledby="ea-title">
  <div class="ea-heading">
    <div class="ea-guide">
      <span class="ea-stamp" aria-hidden="true">K</span>
      <div><p class="ea-hand">Khotwa Event Assistant</p><h2 id="ea-title"><?= e($eaText['title']) ?></h2><p><?= e($eaText['intro']) ?></p></div>
    </div>
    <a class="or-link ea-all" href="#event-catalogue"><?= e($eaText['all']) ?> ↓</a>
  </div>
  <div class="ea-desk">
    <div class="ea-conversation">
      <div class="ea-titlebar"><strong><?= e($eaText['chat']) ?></strong><button type="button" class="ea-text" data-ea="reset"><?= e($eaText['clear']) ?></button></div>
      <div class="ea-messages" role="log" aria-live="polite" aria-relevant="additions" id="ea-messages"></div>
      <div class="ea-chips">
        <?php foreach (['stress','workshop','week','online'] as $topic): ?><button type="button" data-topic="<?= e($topic) ?>"><?= e($eaText[$topic]) ?></button><?php endforeach; ?>
      </div>
      <form id="ea-form" class="ea-form" autocomplete="off">
        <?= csrf_field() ?>
        <label class="sr-only" for="ea-message"><?= e($eaText['message']) ?></label>
        <textarea id="ea-message" name="message" rows="2" maxlength="500" placeholder="<?= e($eaText['message']) ?>"></textarea>
        <button class="btn btn-primary" type="submit"><?= e($eaText['send']) ?> <span aria-hidden="true">↗</span></button>
      </form>
      <details class="ea-privacy">
        <summary><?= e($eaText['privacy']) ?></summary>
        <label><input type="checkbox" id="ea-history"> <span><?= e($eaText['history']) ?></span></label>
        <label><input type="checkbox" id="ea-orientation"> <span><?= e($eaText['orientation']) ?></span></label>
      </details>
      <p class="ea-note"><?= e($eaText['note']) ?></p>
    </div>
    <div class="ea-board">
      <div class="ea-titlebar"><h3><?= e($eaText['results']) ?></h3><span id="ea-mode" role="status"></span></div>
      <div id="ea-status" class="ea-status" role="status" aria-live="polite"></div>
      <div id="ea-results" class="ea-tickets" aria-busy="false"></div>
      <div class="ea-actions">
        <button class="btn btn-primary" type="button" data-ea="more" disabled><?= e($eaText['more']) ?></button>
        <button class="ea-text" type="button" data-ea="why" disabled><?= e($eaText['why']) ?></button>
        <a class="ea-text" href="#event-catalogue" data-ea="all"><?= e($eaText['all']) ?> ↓</a>
      </div>
    </div>
  </div>
</section>
