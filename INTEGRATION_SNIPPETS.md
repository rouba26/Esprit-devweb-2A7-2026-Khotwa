# Integration Snippets for Khotwa Main Router & Layout

This file contains the exact routes and navigation hooks extracted from Khotwa's main `index.php` so any teammate can integrate **M4 (Emotional & Social Support)** and its **AI Addons** into the main branch cleanly.

---

## 1. Routes in `index.php`

### M4 · Emotional & Social Support (Core + Wellbeing + AI)

```php
// ---- M4 · Emotional & Social Support ----
case 'support_groups':             (new SupportGroupController())->index();       break;
case 'support_group':              (new SupportGroupController())->show();        break;
case 'post_create':                (new PostController())->create();              break;
case 'post_edit':                  (new PostController())->edit();                break;
case 'post_delete':                (new PostController())->delete();              break;
case 'post_report':                (new PostController())->report();              break;
case 'support_mine':               (new PostController())->mine();                break;
case 'support_capsules':           (new PostController())->capsules();            break;
case 'support_futur':              (new PostController())->futur();               break;
case 'admin_support_groups':       (new SupportGroupController())->adminList();   break;
case 'admin_support_group_create': (new SupportGroupController())->adminCreate(); break;
case 'admin_support_group_edit':   (new SupportGroupController())->adminEdit();   break;
case 'admin_support_group_toggle': (new SupportGroupController())->adminToggle(); break;
case 'admin_support_group_delete': (new SupportGroupController())->adminDelete(); break;
case 'admin_support_stats':        (new SupportGroupController())->adminStats();  break;
case 'admin_support_moderation':   (new PostController())->adminModeration();     break;
case 'admin_post_decision':        (new PostController())->adminDecision();       break;

// M4 · Support space, mood check-in, calm corner, reactions
case 'support_space':              (new WellbeingController())->space();          break;
case 'support_mood':               (new WellbeingController())->moodSave();       break;
case 'support_companion':          (new WellbeingController())->companionSave();  break;
case 'support_mood_clear':         (new WellbeingController())->moodClear();      break;
case 'support_calm':               (new WellbeingController())->calm();           break;
case 'post_react':                 (new WellbeingController())->react();          break;
case 'admin_wellbeing_stats':      (new WellbeingController())->adminStats();     break;

// M4 · Feature 1: Mes Mots (AI-guided letter builder)
case 'mes_mots':                   (new MesMotsController())->index();            break;
case 'mes_mots_step':              (new MesMotsController())->step();             break;
case 'mes_mots_draft':             (new MesMotsController())->draft();            break;
case 'mes_mots_save':              (new MesMotsController())->save();             break;
case 'mes_mots_view':              (new MesMotsController())->view();             break;
case 'mes_mots_download':          (new MesMotsController())->download();         break;
case 'mes_mots_delete':            (new MesMotsController())->delete();           break;

// M4 · Feature 2: Les Échos (AI semantic peer matching)
case 'echo_match':                 (new EchoController())->match();               break;
case 'echo_consent':               (new EchoController())->toggleConsent();       break;
case 'echo_helpful':               (new EchoController())->helpful();             break;
case 'admin_echoes':               (new EchoController())->adminQueue();          break;
case 'admin_echo_decision':        (new EchoController())->adminDecision();       break;

// M4 · Companion Guide AI Chatbot
case 'support_guide_chat':         (new SupportGuideController())->chat();        break;
```

### Website AI Addons (Companion, Talk, Event Assistant, Voice)

```php
// Companion & Talk (M1 / shared AI)
case 'so_companion':       (new CompanionController())->show();  break;
case 'so_companion_send':  (new CompanionController())->send();  break;
case 'so_companion_clear': (new CompanionController())->clear(); break;
case 'so_talk':            (new TalkController())->show();    break;
case 'so_talk_send':       (new TalkController())->send();    break;
case 'so_talk_confirm':    (new TalkController())->confirm(); break;
case 'so_talk_clear':      (new TalkController())->clear();   break;

// Event Assistant (M6 AI)
case 'event_assistant':    (new EventAssistantController())->handle(); break;

// Voice-to-Consultation (M2 Whisper AI)
case 'voice_status':
case 'voice_transcribe':
    require_once __DIR__ . '/controllers/VoiceConsultationController.php';
    (new VoiceConsultationController())->handle($action);
    break;
```

---

## 2. Database Migration Order

Run these SQL scripts **once** on the `khotwa_final` database (after `users` table exists):

1. `database/sources/m4/m4_support.sql` — Creates `support_groups` and `posts` tables + demo groups & posts.
2. `database/migration_m4_mes_mots.sql` — Creates `support_letters` table (Mes Mots).
3. `database/migration_m4_echoes.sql` — Creates `echo_consents` and `echo_helpful` tables (Les Échos).
4. `database/migration_m4_local_ai_seed.sql` — Optional idempotent seed with 3 sample approved echoes for local TF-IDF matching.

---

## 3. Back-Office Sidebar Links (`views/backoffice/includes/sidebar.php`)

```php
<a class="<?= $on('support_groups') ?>" href="index.php?action=admin_support_groups">♥ M4 · Support Groups</a>
<a class="<?= $on('support_moderation') ?>" href="index.php?action=admin_support_moderation">⚑ M4 · Moderation</a>
<a class="<?= $on('echoes') ?>" href="index.php?action=admin_echoes">✦ M4 · Les Échos</a>
<a class="<?= $on('wellbeing_stats') ?>" href="index.php?action=admin_wellbeing_stats">☀ M4 · Wellbeing Stats</a>
<a class="<?= $on('support_stats') ?>" href="index.php?action=admin_support_stats">▥ M4 · Statistics</a>
```

---

## 4. Required Public Helper in `controllers/UserController.php`

```php
public static function checkCsrf(): bool
```
