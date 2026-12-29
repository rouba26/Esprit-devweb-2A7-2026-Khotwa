<div align="center">

# Khotwa · M4 — Emotional & Social Support + AI Addons

> *"Nobody has to carry it alone."*
> **A calm, anonymous, judgment-free support room backed by responsible, fallback-first AI for English, French, Arabic & Tunisian Darija.**

<p>
  <img src="https://img.shields.io/badge/PHP-8%2B%20MVC-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8+ MVC">
  <img src="https://img.shields.io/badge/MySQL-PDO%20Prepared-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL PDO">
  <img src="https://img.shields.io/badge/Python-FastAPI%20%2B%20Whisper-3776AB?style=for-the-badge&logo=python&logoColor=white" alt="Python FastAPI">
  <img src="https://img.shields.io/badge/AI-Gemini%20%7C%20OpenAI%20%7C%20Local%20NLP-D97736?style=for-the-badge" alt="Hybrid AI">
</p>
<p>
  <img src="https://img.shields.io/badge/Languages-EN%20%7C%20FR%20%7C%20AR%20%7C%20Darija-1B3A46?style=flat-square" alt="Languages">
  <img src="https://img.shields.io/badge/Safety%20Gate-SAMU%20190%20%2B%20PII%20Scrub-C0392B?style=flat-square" alt="Safety Gate">
  <img src="https://img.shields.io/badge/RTL-Full%20Arabic%20Support-2E7D4F?style=flat-square" alt="RTL Support">
  <img src="https://img.shields.io/badge/Progress-12%20Done%20%7C%206%20Todo-2E7D4F?style=flat-square" alt="Board Progress">
</p>

**[Defense Guide PDF](docs/M4_Emotional_Support_and_AI_Presentation_Guide.pdf)** ·
**[Integration Snippets](INTEGRATION_SNIPPETS.md)** ·
**[Project Board (#27–#44)](https://github.com/users/rouba26/projects/10/views/1)** ·
**[AI Architecture](#-ai-architecture-safe--fallback-first)** ·
**[Setup](#-quick-setup)**

</div>

---

> [!IMPORTANT]
> **Medical Disclaimer:** All tools, matching scores, and AI-assisted responses in this module are **indicative and supportive only**. They do not replace medical advice or emergency services. In an emergency in Tunisia, call **SAMU 190**.

---

## ✨ What's Inside M4

Built as part of **Khotwa** (*"Ose le premier pas"*) at **Esprit School of Engineering (Tunisia)** — Projet Technologies Web 2A (2026–2027).

### M4 Core & Wellbeing Features

| Feature | Route (`?action=`) | Highlights |
|---|---|---|
| **My Little Light** | `support_space`, `support_mood`, `support_companion` | Daily 1–5 mood check-in, 30-day light history, customizable companion, breathing & grounding. Strictly private. |
| **Calm Corner** | `support_calm` | 10-minute candle timer, 5 grounding actions, and 4 no-score canvas mini-games to ride out cravings. Zero data saved. |
| **Support Circles** | `support_groups`, `support_group`, `post_create/edit/delete/report` | Moderated peer groups (`alcool`, `drogues`, `famille`, `general`, `rechute`), threaded replies (`parent_id`), reactions, and server-side **Stay anonymous** mode. |
| **Time Capsules** | `support_capsules` | Private letters addressed to your future self and locked in SQL until `date_cible`. |
| **My Staircase** | `support_futur` | Private vision board storing a reflection and up to 6 achievable recovery steps. |
| **My Messages** | `support_mine` | Personal post history, edit/delete controls, and opt-in consent toggle for **Les Échos**. |

### M4 AI-Powered Features

| AI Feature | Route (`?action=`) | Online Mode (LLM / Embeddings) | Zero-Key Offline Fallback (`LocalNlpEngine`) |
|---|---|---|---|
| **Mes Mots** *("Say it better")* | `mes_mots`, `_step`, `_draft`, `_save`, `_view`, `_download`, `_delete` | Adaptive 4–6 question interview + grounded letter drafting + tone rewrite via Gemini / OpenAI / FastAPI | Emotion-adaptive prompts, EN/FR/AR paragraph builder, **extractive TF-IDF summary** (`shorter`), empathetic reframing (`softer`), bullet cleanup (`direct`) |
| **Les Échos** *(Peer Matching)* | `echo_match`, `echo_consent`, `echo_helpful` | Dense semantic **vector embeddings** (`gemini-embedding-001` / `text-embedding-3-small`) | Smoothed **TF-IDF + sparse cosine similarity** with `+0.14` emotion & `+0.08` theme bonuses |
| **Companion Guide** *(AI Chatbot)* | `support_guide_chat` | Tab-aware empathetic assistant (EN/FR/AR, max 75 words) + validated route action button | Emotion-aware local guide replies with smart route suggestions (rate-limited: **15 msgs / 10 min**) |

---

## 🧠 AI Architecture (Safe & Fallback-First)

Every M4 AI call passes through a **4-stage defensive pipeline**. If an external LLM is offline, slow, or has no API key configured, the platform **never crashes** — it seamlessly degrades to `services/LocalNlpEngine.php`.

```mermaid
flowchart TD
    A["User Input<br/>(EN · FR · AR · Tunisian Darija)"] --> B["CSRF + Auth + Rate Limit Check<br/>(15 msgs / 10 min for chat)"]
    B --> C{"Stage 1: SupportSafetyService::hasDistress()<br/>Deterministic crisis rules run FIRST"}
    C -- "Match detected" --> S["Immediate SAMU 190 Guidance<br/>(NO AI call made)"]
    C -- "Safe" --> D["Stage 2: SupportSafetyService::scrubPii()<br/>Strips emails, phones, names & session username"]
    D --> E{"Stage 3: AiClient Provider Router<br/>(config/ai.php)"}
    E -- "GEMINI_API_KEY" --> G["Google Gemini<br/>gemini-flash-lite-latest<br/>gemini-embedding-001"]
    E -- "OPENAI_API_KEY" --> O["OpenAI<br/>gpt-4o-mini<br/>text-embedding-3-small"]
    E -- "KHOTWA_AI_PROVIDER=local" --> L["Local Python FastAPI<br/>Port 8001 · X-Khotwa-Token"]
    E -- "Offline / No Key / Error" --> F["LocalNlpEngine.php<br/>Pure PHP · Zero External Keys<br/>TF-IDF · Cosine Sim · Emotion Lexicon"]
```

### M4 System Ecosystem

```mermaid
flowchart LR
    subgraph Front["Front-Office (LTR + Arabic RTL)"]
        F1["My Little Light & Calm Corner"]
        F2["Support Circles & Capsules"]
        F3["Mes Mots & Les Echos"]
        F4["Companion Guide Widget"]
    end

    subgraph Core["AI & Safety Layer"]
        S1["SupportSafetyService"]
        S2["AiClient Router"]
        S3["LocalNlpEngine (710 lines)"]
    end

    subgraph Back["Back-Office Admin"]
        B1["Groups CRUD & Stats"]
        B2["Reported Post Moderation"]
        B3["Les Echos Approval Queue"]
    end

    subgraph DB["MySQL / MariaDB (PDO)"]
        D1[("support_groups & posts")]
        D2[("support_letters")]
        D3[("echo_consents & echo_helpful")]
    end

    Front --> Core
    Core --> DB
    Back --> DB
```

---

## 🛡️ Safety, Privacy & Security

| Protection | How It Works |
|---|---|
| **Crisis Safety Gate** | Fixed multilingual distress patterns (EN / FR / AR / Tunisian Darija) run **before** any LLM call and return immediate **SAMU 190** emergency guidance. |
| **PII Redaction** | `scrubPii()` replaces emails, phone numbers, self-introduced names (*"my name is…"*, *"je m'appelle…"*, *"ismi…"*, *"اسمي…"*), and the session username before any external API call. |
| **Zero Committed Secrets** | Keys come strictly from `GEMINI_API_KEY` / `OPENAI_API_KEY` env vars or git-ignored `config/local.php`. Local bridge token lives in ignored `storage/ai_token.txt`. |
| **Double Consent Gate** | **Les Échos** only matches posts where `author_consent = 1` **AND** admin set `status = 'approved'`. Editing an approved post resets it to `pending`. |
| **Web Security** | 100% PDO prepared statements (`EMULATE_PREPARES = false`), `e()` XSS escaping, `UserController::checkCsrf()` on every POST, server-side anonymity masking. |
| **Multilingual & RTL** | Full English, French, and Arabic support with dedicated RTL CSS mirrors under `css/rtl/`. |

---

## 🤖 Additional Website AI Addons on This Branch

| Component | Key Files | Role |
|---|---|---|
| **Local Python AI Service** | `ai_service/` (`main.py`, `analysis.py`, `companion.py`, `nlp.py`, `Dockerfile`) | FastAPI microservice (port `8001`) with **Thompson Sampling** recommendations & NLP analysis |
| **Voice-to-Consultation** | `voice_service/` (`server.py`, `start_voice.bat`), `VoiceConsultationController.php` | Local **Whisper** speech-to-text for consultation note dictation (`.venv/` excluded) |
| **Companion & Talk AI** | `CompanionController.php`, `TalkController.php`, `ChatService.php` | Orientation companion & guided conversational interface with RTL styles |
| **M6 Event Assistant** | `EventAssistantController.php`, `js/event-assistant.js`, `tests/test_event_assistant.py` | AI assistant for community awareness events (`docs/M6_EVENT_ASSISTANT.md`) |
| **Archived Help Chatbot** | `docs/help-chat-kept/` | Earlier floating chatbot preserved for reference (removed from active site 24 Dec 2026) |

---

## 📦 Project Structure, Database & Setup

<details>
<summary><strong>📁 Folder Structure (click to expand)</strong></summary>

```text
M4-Emotional-and-Social-Support/
├── .github/workflows/m4-lint.yml      # Automated PHP 8.3 & Python 3.11 CI check
├── README.md                          # Module documentation (this page)
├── INTEGRATION_SNIPPETS.md            # Exact index.php routes & sidebar hooks
├── config/                            # ai.php, journey_ai.php
├── controllers/                       # 6 M4 controllers + 4 AI addon controllers
├── models/                            # 5 M4 models + 4 shared/AI models
├── services/                          # AiClient, LocalNlpEngine, SupportSafetyService, ChatService
├── views/
│   ├── frontoffice/support/           # 14 M4 views (space, calm, groups, mes_mots, capsules, futur, mine...)
│   ├── frontoffice/info/              # emotional-support.php
│   ├── frontoffice/smart-orientation/ # companion.php, talk.php
│   └── backoffice/support/            # 6 admin views (groups, form, moderation, echoes, stats, wellbeing)
├── css/ & css/rtl/                    # Full LTR + Arabic RTL stylesheets
├── js/                                # Module & AI addon client scripts
├── database/                          # 4 SQL migrations & optional seed
├── ai_service/                        # Python FastAPI AI microservice
├── voice_service/                     # Python Whisper voice service
├── tests/                             # test_event_assistant.py
└── docs/                              # M4_Emotional_Support_and_AI_Presentation_Guide.pdf + docs
```

</details>

<details>
<summary><strong>🗄️ Database Migrations Order (click to expand)</strong></summary>

Run **once** in this order against `khotwa_final` (after core `users` table exists):

1. `database/sources/m4/m4_support.sql` — `support_groups`, `posts` (unified Single-Table Inheritance: `public`, `capsule`, `futur`, replies via `parent_id`)
2. `database/migration_m4_mes_mots.sql` — `support_letters`
3. `database/migration_m4_echoes.sql` — `echo_consents`, `echo_helpful`
4. `database/migration_m4_local_ai_seed.sql` *(optional, idempotent)* — 3 sample approved echoes for local TF-IDF testing

</details>

<details id="-quick-setup">
<summary><strong>🚀 Quick Setup (Zero-Key & External AI Modes)</strong></summary>

**Zero-Key Local Mode (Default):**  
Works out of the box with `provider => 'auto'` using `LocalNlpEngine.php`.

**Optional External AI (Environment Variables — never hardcode keys):**
```bash
# Option 1: Google Gemini
export GEMINI_API_KEY="your-key-here"
export KHOTWA_GEMINI_MODEL="gemini-flash-lite-latest"
export KHOTWA_GEMINI_EMBED_MODEL="gemini-embedding-001"

# Option 2: OpenAI
export OPENAI_API_KEY="your-key-here"
export KHOTWA_CHAT_MODEL="gpt-4o-mini"
```

**Optional Local Python AI Microservice:**
```bash
cd ai_service
pip install -r requirements.txt
python -m uvicorn main:app --port 8001
```

</details>

---

## 📋 Tracking & Progress

Tracked on the **[Khotwa GitHub Project Board](https://github.com/users/rouba26/projects/10/views/1)**:
- **Done (`12` closed issues):** `#27` – `#38` (DB schema, Support Circles, My Little Light, Calm Corner, Capsules & Staircase, Back Office, Safety Gate, `AiClient` + `LocalNlpEngine`, Mes Mots, Les Échos, Companion Guide, RTL & Docs)
- **Todo (`6` open issues):** `#39` – `#44` (Live API key testing, *"La Lettre de ton meilleur jour"*, real-browser RTL/mobile QA, clean PR into `main`, Windows Whisper mic test, `LocalNlpEngine` unit tests)

See **[INTEGRATION_SNIPPETS.md](INTEGRATION_SNIPPETS.md)** for the exact `index.php` routes and back-office sidebar hooks.

---

<div align="center">
  <sub>Built with care by <strong>Mohamed Rayen Ourabi</strong> (<code>@ourabi456</code>) · Esprit School of Engineering — Web 2A (2026–2027)</sub>
</div>
