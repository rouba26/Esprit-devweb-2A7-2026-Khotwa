# M4 · Emotional & Social Support + AI Addons — Khotwa

> **Nobody has to carry it alone.**
> Part of **Khotwa** (*"Ose le premier pas"*) — an addiction prevention and support platform developed at **Esprit School of Engineering (Tunisia)**, Projet Technologies Web 2A, 2026–2027.

This branch contains the complete **Module 4 (Emotional & Social Support)** alongside the **AI addons and NLP/safety infrastructure** built for the Khotwa platform.

> **Important disclaimer:** All tools, insights, and AI-assisted responses in this module are **indicative and supportive only**. They do not replace medical advice or emergency services. In an emergency in Tunisia, call **SAMU 190**.

---

## Table of Contents

1. [Overview of M4 Features](#1-overview-of-m4-features)
2. [AI Addons & Architecture](#2-ai-addons--architecture)
3. [Safety, Privacy & Security](#3-safety-privacy--security)
4. [Folder Structure](#4-folder-structure)
5. [Database Schema & Migrations](#5-database-schema--migrations)
6. [Configuration & Setup](#6-configuration--setup)
7. [Back-Office (Moderation & Analytics)](#7-back-office-moderation--analytics)
8. [Integration with Main Khotwa App](#8-integration-with-main-khotwa-app)

---

## 1. Overview of M4 Features

M4 is designed as a calm, judgment-free evening living room (`css/place-support.css` + full Arabic RTL support) with strict privacy controls and anonymous participation options.

### Core Community & Wellbeing Features

| Feature | Route (`?action=`) | Description |
|---|---|---|
| **My Little Light** (Support Space) | `support_space`, `support_mood`, `support_companion`, `support_mood_clear` | Daily 1–5 mood check-in, 30-day light history, customizable companion, and gentle breathing/grounding activities. Strictly private. |
| **Calm Corner** | `support_calm` | 10-minute candle timer, 5 real-world grounding actions, and 4 no-score canvas mini-games designed to ride out cravings or overwhelm. Nothing is saved. |
| **Support Circles** | `support_groups`, `support_group`, `post_create`, `post_edit`, `post_delete`, `post_report`, `post_react` | Moderated anonymous peer support groups organized by theme (`alcool`, `drogues`, `famille`, `general`, `rechute`). Members can toggle **"Stay anonymous"** so their username is hidden server-side, react supportively, reply in threads (`parent_id`), and report harmful content. |
| **Time Capsules (Letters)** | `support_capsules` | Private letters written to your future self and locked in SQL until a chosen target date (`date_cible`). |
| **My Staircase** | `support_futur` | Private vision board with a personal reflection and up to 6 achievable recovery steps. |
| **My Messages** | `support_mine` | Personal history of the user's group posts, editing/deletion, and **Les Échos** consent toggle. |

### AI-Powered M4 Features

| Feature | Route (`?action=`) | How It Works |
|---|---|---|
| **Mes Mots** ("Say it better") | `mes_mots`, `mes_mots_step`, `mes_mots_draft`, `mes_mots_save`, `mes_mots_view`, `mes_mots_download`, `mes_mots_delete` | An AI-guided interview (4–6 adaptive questions) that helps a user put difficult feelings into a calm, structured letter addressed to a **parent**, **friend**, or **professional**. Supports tone rewriting (**shorter**, **softer**, **direct**), saving, downloading, and deleting. Nothing is ever sent automatically. Works via Gemini/OpenAI/local LLM **and** has a full zero-key local NLP drafting & rewriting fallback. |
| **Les Échos** (Semantic Peer Matching) | `echo_match`, `echo_consent`, `echo_helpful` | Matches a user's situation against approved, consented anonymous community posts so they know they are not alone. Uses **vector embeddings** when an external/local AI provider is configured, and seamlessly falls back to **`LocalNlpEngine` TF-IDF + Cosine Similarity** with emotion & theme weighting. Requires explicit **author opt-in consent** and **admin moderation** (any edited post returns to `pending`). |
| **Companion Guide Chatbot** | `support_guide_chat` | Context-aware floating assistant available across every M4 tab. Detects the user's current tab, analyzes emotional tone, answers questions in **EN / FR / AR**, suggests the best M4 tool via an action button, enforces a session rate limit (15 msgs / 10 min), and falls back cleanly to local NLP replies when offline. |

---

## 2. AI Addons & Architecture

The AI layer follows a **graceful multi-provider, fallback-first architecture** so the platform stays functional with or without external API keys.

```text
User Input (EN / FR / AR / Tunisian Darija)
        │
        ▼
[1] SupportSafetyService::hasDistress()   ◄── Fixed multilingual crisis rules run FIRST
        │ (if distress → immediate SAMU 190 response, NO AI call)
        ▼
[2] SupportSafetyService::scrubPii()      ◄── Strips emails, phones, names, username
        │
        ▼
[3] AiClient (Provider Router: config/ai.php)
        ├── Provider: 'gemini'  (GEMINI_API_KEY, default gemini-flash-lite-latest + gemini-embedding-001)
        ├── Provider: 'openai'  (OPENAI_API_KEY, gpt-4o-mini + text-embedding-3-small)
        ├── Provider: 'local'   (LocalAiClient → Python FastAPI ai_service on port 8001)
        └── Fallback: LocalNlpEngine (Pure PHP — zero external dependency)
```

### All AI Components Included in This Branch

#### A. Core M4 & Shared AI Services (PHP)
- **`config/ai.php`** — Central provider configuration (`auto`, `local`, `gemini`, `openai`), timeouts, and model names read strictly from environment variables or `config/local.php` (never committed).
- **`services/AiClient.php`** — Unified server-side chat and embedding client for Gemini, OpenAI, and the local Python service. Keys are never exposed to the browser.
- **`services/LocalNlpEngine.php`** — Pure PHP multilingual NLP engine (710 lines) supporting **English, French, Arabic, and Tunisian Darija (Arabizi)**:
  - Text normalization/folding (accents, Arabic hamza/tashkeel, apostrophes) & lightweight suffix stemming.
  - **TF-IDF vectorization & sparse cosine similarity** for `matchEchoes()`.
  - Weighted **emotion & sentiment analysis** across 6 categories (`craving`, `lonely`, `family_tension`, `anxious`, `heavy`, `hopeful`) with **negation handling**.
  - Adaptive interview question selection, structured letter drafting, and extractive/rule-based tone rewriting (`shorter`, `softer`, `direct`) in EN/FR/AR.
- **`services/SupportSafetyService.php`** — Mandatory pre-AI safety gate with multilingual distress detection (EN/FR/AR/Tunisian Darija) and PII redaction.
- **`models/LocalAiClient.php`** — Secure HTTP bridge to the local Python microservice (`X-Khotwa-Token` stored locally in `storage/ai_token.txt`).
- **`models/CrisisGuard.php`** — Shared crisis guardrail model.

#### B. Local Python AI Microservice (`ai_service/`)
- FastAPI service (`main.py`, `analysis.py`, `companion.py`, `nlp.py`) providing **Thompson Sampling** recommendations, local NLP analysis, and companion support.
- Includes `Dockerfile`, `.dockerignore`, `requirements.txt`, `test_ai.py`, and `README.md`.
- Run locally:
  ```bash
  cd ai_service
  pip install -r requirements.txt
  python -m uvicorn main:app --port 8001
  ```

#### C. Additional Website AI Addons Included
- **Companion & Talk AI** (`controllers/CompanionController.php`, `controllers/TalkController.php`, `services/ChatService.php`, `models/CompanionProfile.php`, `models/CompanionStore.php`, views, CSS/RTL, JS) — Conversational orientation companion & guided talk interface.
- **Event Assistant AI** (`controllers/EventAssistantController.php`, `css/event-assistant.css`, `js/event-assistant.js`, `docs/M6_EVENT_ASSISTANT.md`, `tests/test_event_assistant.py`) — Interactive AI assistant for community events & awareness.
- **Voice-to-Consultation AI** (`voice_service/server.py`, `controllers/VoiceConsultationController.php`, `js/voice-consultation.js`, `voice_service/start_voice.bat`) — Local Whisper speech-to-text service for consultation note-taking (`.venv/` intentionally excluded from Git).
- **Archived Help Chatbot** (`docs/help-chat-kept/`) — Earlier floating help chatbot preserved for reference (removed from the main site on 24 December 2026).

---

## 3. Safety, Privacy & Security

| Protection | Implementation |
|---|---|
| **Crisis Safety Gate** | Fixed multilingual distress patterns (EN / FR / AR / Tunisian Darija) execute **before** any LLM call and return immediate SAMU **190** emergency guidance. |
| **PII Redaction** | `SupportSafetyService::scrubPii()` strips emails, phone numbers, self-introduced names, and the session username before sending any prompt to an external AI provider. |
| **Secrets Management** | API keys are read from `GEMINI_API_KEY` / `OPENAI_API_KEY` environment variables (or ignored `config/local.php`). No keys or tokens are ever committed. |
| **SQL Injection** | 100% PDO prepared statements. |
| **XSS Protection** | All outputs escaped via `e()` / `htmlspecialchars()`. |
| **CSRF Protection** | Session CSRF tokens validated via `UserController::checkCsrf()` on every state-changing POST request. |
| **Rate Limiting** | Companion Guide enforces a sliding-window session limit (15 messages per 10 minutes). |
| **Consent & Moderation** | Les Échos strictly enforces opt-in consent (`author_consent = 1`) and admin approval (`status = 'approved'`). Editing an echo automatically sends it back to moderation. |
| **Anonymity** | When a user toggles "Stay anonymous", their identity is masked server-side in views and responses. |
| **Full i18n & RTL** | Supports English, French, and Arabic with dedicated RTL stylesheets under `css/rtl/`. |

---

## 4. Folder Structure

The folder preserves Khotwa's exact MVC layout so files can be dropped directly into the main repository.

```text
M4 _emotionel and social support/
├── README.md                          # This documentation
├── INTEGRATION_SNIPPETS.md            # Exact index.php routes & sidebar/nav hooks
├── .gitignore                         # Excludes secrets, .venv, __pycache__, logs
│
├── config/
│   ├── ai.php                         # Shared AI provider configuration
│   └── journey_ai.php                 # Local Python AI service configuration
│
├── controllers/
│   ├── SupportGroupController.php     # M4 groups CRUD, browsing & stats
│   ├── PostController.php             # M4 posts, replies, reports, capsules, staircase, moderation
│   ├── WellbeingController.php        # M4 My Little Light, mood check-in, Calm Corner, reactions
│   ├── MesMotsController.php          # M4 AI-guided letter builder
│   ├── EchoController.php             # M4 Les Échos matching, consent & moderation queue
│   ├── SupportGuideController.php     # M4 Companion Guide AI chatbot
│   ├── CompanionController.php        # AI Companion addon
│   ├── TalkController.php             # AI Talk addon
│   ├── EventAssistantController.php   # AI Event Assistant addon
│   └── VoiceConsultationController.php# Whisper Voice-to-Consultation controller
│
├── models/
│   ├── SupportGroupModel.php
│   ├── PostModel.php
│   ├── WellbeingModel.php
│   ├── SupportLetterModel.php
│   ├── EchoModel.php
│   ├── LocalAiClient.php
│   ├── CrisisGuard.php
│   ├── CompanionProfile.php
│   └── CompanionStore.php
│
├── services/
│   ├── AiClient.php                   # Gemini / OpenAI / Local HTTP router
│   ├── LocalNlpEngine.php             # Multilingual TF-IDF, emotion analysis & drafting
│   ├── SupportSafetyService.php       # Distress detection & PII scrubbing
│   └── ChatService.php                # Shared chat helper
│
├── views/
│   ├── frontoffice/
│   │   ├── support/                   # 14 M4 views (space, calm, groups, group, mes_mots, capsules, futur, mine, etc.)
│   │   ├── info/emotional-support.php # Public M4 overview page
│   │   └── smart-orientation/         # companion.php, talk.php
│   └── backoffice/
│       └── support/                   # 6 admin views (groups, form, moderation, echoes, stats, wellbeing)
│
├── css/                               # place-support, mes-mots, echoes, support-guide, companion, talk, event-assistant + rtl/
├── js/                                # support, mes-mots, echoes, support-guide, companion, event-assistant, voice-consultation
│
├── database/
│   ├── sources/m4/m4_support.sql      # support_groups + posts tables & demo data
│   ├── migration_m4_mes_mots.sql      # support_letters table
│   ├── migration_m4_echoes.sql        # echo_consents + echo_helpful tables
│   └── migration_m4_local_ai_seed.sql # Optional seed echoes for local TF-IDF testing
│
├── ai_service/                        # Python FastAPI AI microservice (Thompson Sampling, NLP)
├── voice_service/                     # Python Whisper voice transcription service
├── tests/test_event_assistant.py      # Event Assistant tests
└── docs/
    ├── M4_INTEGRATION.md
    ├── M4_README.md
    ├── M6_EVENT_ASSISTANT.md
    └── help-chat-kept/                # Archived chatbot (removed from main site 24 Dec 2026)
```

---

## 5. Database Schema & Migrations

Execute the SQL files **once** in this order against `khotwa_final` (after the core `users` table exists):

1. `database/sources/m4/m4_support.sql`
   - `support_groups` (id, nom, description, theme, regles, statut, animateur_id, created_at)
   - `posts` (id, group_id, parent_id, user_id, type `public|capsule|futur`, contenu, anonyme, epingle, statut, nb_signalements, signaleurs, date_cible, vision, lettre, etapes, created_at)
2. `database/migration_m4_mes_mots.sql`
   - `support_letters` (id, user_id, recipient_type `parent|friend|professional`, body, created_at)
3. `database/migration_m4_echoes.sql`
   - `echo_consents` (post_id, author_consent, status `pending|approved|withdrawn`, embedding, updated_at)
   - `echo_helpful` (post_id, user_id, created_at)
4. `database/migration_m4_local_ai_seed.sql` *(optional, idempotent)*
   - Adds 3 approved sample echoes for immediate local TF-IDF matching tests.

---

## 6. Configuration & Setup

### Zero-Key Local Mode (Default)
Out of the box, `config/ai.php` defaults to `'provider' => 'auto'`. Without any API keys, M4 automatically uses **`LocalNlpEngine`** for:
- Les Échos matching (TF-IDF + cosine similarity + emotion bonus)
- Mes Mots adaptive questions, drafting & tone rewriting
- Companion Guide contextual replies & emotion detection

### Enabling External AI (Gemini or OpenAI)
Set environment variables on your server (never hardcode keys in source files):

```bash
# Option 1: Google Gemini
export GEMINI_API_KEY="your-key-here"
export KHOTWA_GEMINI_MODEL="gemini-flash-lite-latest"
export KHOTWA_GEMINI_EMBED_MODEL="gemini-embedding-001"

# Option 2: OpenAI
export OPENAI_API_KEY="your-key-here"
export KHOTWA_CHAT_MODEL="gpt-4o-mini"
```

### Enabling the Local Python AI Microservice (`ai_service/`)
```bash
cd ai_service
pip install -r requirements.txt
python -m uvicorn main:app --port 8001
```
And set `KHOTWA_AI_PROVIDER=local` when `/health`, `/llm`, and `/embed` endpoints are active.

---

## 7. Back-Office (Moderation & Analytics)

Administrators have dedicated management pages under `views/backoffice/support/`:
- **Support Groups Management** (`admin_support_groups`, create / edit / toggle / delete)
- **Content Moderation** (`admin_support_moderation`, `admin_post_decision`) — review reported posts and hide/restore messages
- **Les Échos Queue** (`admin_echoes`, `admin_echo_decision`) — approve or reject consented posts before they enter similarity matching
- **Wellbeing Statistics** (`admin_wellbeing_stats`) — anonymous mood trends overview
- **Community Statistics** (`admin_support_stats`) — group & post activity metrics

---

## 8. Integration with Main Khotwa App

See [INTEGRATION_SNIPPETS.md](INTEGRATION_SNIPPETS.md) for the exact `index.php` routes, back-office sidebar links, and `UserController::checkCsrf()` requirement.
