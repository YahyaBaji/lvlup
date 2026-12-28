# LvlUp — Gamer Matching Platform

> MVP built from the LvlUp PRD (20 Dec 2026). A platform that matches gamers with compatible teammates based on shared games, language, skill tier, play time, and playstyle — without exposing personal contact details until both users mutually opt in.

## Stack

| Layer | Technology |
|---|---|
| Frontend | React 18 + Vite + React Router + Tailwind CSS |
| i18n | react-i18next (English, French, Arabic — RTL) |
| Backend | PHP 8.x + PDO + MySQL (raw, no framework) |
| Database | MySQL 8.0 / MariaDB 10.4 |
| Auth | Server-side sessions, HTTP-only Secure SameSite=Lax cookies, CSRF tokens |

## Guardrails (from PRD)

- No payments, ads, paid boosts, social login, game API rank import, photo uploads, free-text bio, voice/video, native mobile app, public ban list, or groups larger than two.
- Never match Under-18 users with 18+ users.
- Frontend is not a security boundary — enforce age-pool, role, ownership, match, and block permissions in the API.
- Arabic, French, and English are the required interface languages. Darija is a supported player language for matching.
- Safety features ship together with chat: filtering, rate limits, report/block, moderation.
- Use the supplied LvlUp logo images exactly — do not redraw, retype, recolor, stretch, or add effects.

## Project Structure

```
lvlup/
├── README.md
├── .gitignore
├── docs/
│   ├── DECISIONS.md
│   └── PRD-AMBIGUITIES.md
├── backend/
│   ├── .env.example
│   ├── public/index.php
│   ├── config/database.php
│   ├── config/cors.php
│   ├── src/routes.php
│   ├── src/controllers/*.php
│   ├── src/middleware/*.php
│   ├── src/models/*.php
│   ├── migrations/*.sql
│   ├── seeds/*.sql
│   └── setup-db.php
└── frontend/
    ├── package.json
    ├── vite.config.js
    ├── tailwind.config.js
    ├── postcss.config.js
    ├── index.html
    ├── public/assets/
    └── src/
        ├── main.jsx
        ├── App.jsx
        ├── index.css
        ├── api/
        ├── components/
        ├── hooks/
        ├── locales/
        ├── pages/
        └── layout/
```

## Local Development

### Prerequisites

- PHP 8.1+ with `pdo_mysql`, `mbstring`, `curl`, `json`, `openssl`
- MySQL 8.0+ or MariaDB 10.4+
- Node.js 18+ and npm

### Backend Setup

```bash
cd backend
cp .env.example .env
# Edit .env with your database credentials

php setup-db.php          # Run migrations and seeds
php -S localhost:8000 -t public   # Start PHP dev server
```

### Frontend Setup

```bash
cd frontend
npm install
npm run dev               # Start Vite dev server on http://localhost:5173
```

### Database Reset

```bash
cd backend
php setup-db.php --reset   # Drops and recreates all tables, then re-seeds
```

## Milestones

| # | Milestone | Status |
|---|-----------|--------|
| 0 | Decisions & hosting verification | Planned |
| 1 | Repository, app skeleton, database | Planned |
| 2 | Authentication, age gate, account lifecycle (F-01, F-02) | Planned |
| 3 | UI shell, design system, localization (F-12) | Planned |
| 4 | Onboarding, player profile, skill model (F-03–F-05, F-10) | Planned |
| 5 | Matching engine, feed, filters (F-06) | Planned |
| 6 | Mutual opt-in, requests, notifications (F-07, F-14) | Planned |
| 7 | Matched chat, icebreakers, Discord reveal (F-08, F-13) | Planned |
| 8 | Safety, reporting, blocking, admin moderation (F-09, F-11) | Planned |
| 9 | Looking now, post-session feedback (F-15, F-16) | Planned |
| 10 | Security, privacy, accessibility, performance, analytics | Planned |
| 11 | QA, soft launch, handover | Planned |

## Out of Scope (MVP)

Social login (F-17), additional games (F-18), scheduled sessions/lobbies (F-19), native mobile app, voice/video chat, payments, automatic game-rank import, free-text bio, public ban lists, groups larger than two (F-20). No ads, paid boosts, or selling user data.

## License

Internal / portfolio project.