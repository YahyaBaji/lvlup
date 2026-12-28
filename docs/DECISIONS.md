# Milestone 0 — Decisions & Launch Blockers

This document records the product decisions and hosting constraints resolved before implementation begins. It is a living document — update it as owner confirmations arrive.

## Resolved Decisions

| Decision | Value | Source |
|---|---|---|
| Minimum registration age | 13 | PRD proposes 13 — pending legal verification |
| Parental consent (under-18) | TBD | Requires legal review for Morocco and other jurisdictions |
| Chat scope (MVP) | Preset icebreakers + filtered free-text | Resolves F-08 vs risk-section ambiguity; filtering enforced server-side |
| Darija scope | Matching / profile language only (not interface translation) | Interface remains Arabic / French / English |
| Quiz retake | Allowed after 30 days | To be confirmed by owner |
| Temperament score visibility | Private — never in user-facing API or profile | PRD requirement |
| Account age pool | Stored at registration; non-editable by user | Corrections via admin handling |
| Email verification | Required before match feed access | PRD requirement |
| Login rate limit | 5 attempts / 15 min per IP + email | PRD requirement |
| Request limits | 10 max pending outgoing; 30 new requests / user / day | PRD requirement |
| Request expiry | 7 days (lazy expiry on read; scheduled if cron available) | PRD requirement |
| Looking now expiry | 2 hours | PRD requirement |
| Message rate limit | 20 messages / minute per user | PRD requirement |
| Message retention | Delete after 90 days of match inactivity (if approved) | TBD |
| Moderation response target | Under 48 hours | PRD requirement |
| Report flag threshold | 3 reports from different users within 7 days | PRD requirement |

## Pending Owner Confirmations

1. **Minimum age** — Verify applicable law and hosting-provider rules for 13+ registration.
2. **Parental consent** — Is parental consent required for under-18 users in Morocco and other intended launch jurisdictions?
3. **Free PHP host** — Select a host meeting PHP 8.1+, MySQL, HTTPS, outgoing email, cron, and storage limits.
4. **Email delivery** — PHP `mail()`, SMTP, or third-party on the chosen host?
5. **Moderation coverage** — Who reviews and responds to reports when the owner is unavailable? (Decision needed within 48 hours.)
6. **Rank bands** — Exact launch rank bands and rank-to-tier mappings for Valorant, Fortnite, and PUBG.
7. **Native-speaker review** — Arrange review of Arabic, Darija, and French wording.
8. **Trademark** — Check LvlUp name/domain/trademark before public launch.
9. **Communities** — Identify communities for recruiting the first 30 users.
10. **Message retention** — Approve 90-day message deletion after match inactivity?

## Launch Blockers (Milestone 0 Exit Check)

- [ ] Hosting and email capabilities verified
- [ ] Safety/legal decisions affecting registration and under-18 users are owner-approved
- [ ] Chat and language-scope ambiguities documented
- [ ] Required reference images and all three logo assets available in the project