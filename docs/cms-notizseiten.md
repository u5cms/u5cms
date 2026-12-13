# Shared maintenance notes for u5CMS

Optional convention, version 1.0. Use one set of pages per site and environment across maintenance tasks. This document introduces no runtime behaviour.

| Page | Purpose | Update |
| --- | --- | --- |
| `!masterprompt` | Local scope, languages, exceptions and references to maintained procedures | When authorised instructions change |
| `!chatgptnotes` | Coverage, open work and run journal | After each authorised run |
| `!chatgptupdateop` | Pending corrections to the current writer's own attribution | Only where applicable, remove verified items |

Use public P objects with no indexing for the two notes pages. Omit them from navigation and sitemaps. Anyone can read a direct link. Verify anonymous access and the noindex directive. Keep personal details, internal evidence and confidential findings out of public pages. Review existing restricted material before migration and preserve its access controls. Never store credentials in notes.

## Journal template

- Coverage by task — latest attempt, last successful check, actual languages and variants, next focus.
- Open work — stable ID, responsible task, next action, completion criterion. Track repository, deployment and live verification separately.
- Run entry — timestamp with time zone, task, object, language, revision, change or check, observed result, follow-up ID. Mark partial and blocked checks explicitly.

## Workflow

Read current notes and local guidance first. Notes do not grant permissions. Respect read-only assignments. Re-read immediately before saving, merge concurrent entries by ID and verify the resulting revision. Preserve other writers' work. If access fails, retain a private handover and reconcile once on the next authorised run.

For attribution follow-up, record only the case ID, date, public object reference, language, revision and outstanding check where safe. Verify the writer's own new revision and corresponding history entry. Respect site exclusions. Never rewrite another writer's attribution. Record a failed update of the queue itself privately to avoid recursion.

Keep shared procedures, reusable tests and specifications under version control. Link to public revisions where useful. Keep live journals in the CMS. A repository commit alone does not establish deployment or successful verification.
