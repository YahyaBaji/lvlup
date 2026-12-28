# PRD Ambiguities

Ambiguities identified in the PRD tasks file and how they were resolved (or remain pending).

## Resolved

### F-08 vs Risk Section — Free-text chat
The PRD tasks file says F-08 specifies "filtered short free-text chat," but the risk section says "no free-text chat in the MVP."

**Resolution:** MVP chat includes **preset icebreakers + filtered free-text**. All free-text is passed through server-side filtering (phone, email, links, social handles, blocked terms) before storage. If the owner later decides preset-only, the free-text path can be removed without changing the database schema.

### Darija scope
The interface is specified as Arabic/French/English, but the launch language list also includes Darija.

**Resolution:** Darija is a **matching/profile language only**. It is available for user language selection and matching, but is not an interface translation language. Interface translations exist for English, French, and Arabic only.

### Quiz retake
The PRD mentions "if confirmed" for the quiz retake rule.

**Resolution:** Quiz retake is allowed after 30 days, pending owner confirmation.

## Pending

1. **Message retention** — PRD says "proposed message deletion after 90 days of match inactivity, if approved." Pending owner approval.
2. **Rank bands** — Exact rank-to-tier mappings for Valorant, Fortnite, PUBG not specified in PRD. Placeholder values seeded; owner to confirm.
3. **Bookmark/save** — PRD says "only if it is included in the final PRD interpretation." Not built in MVP.