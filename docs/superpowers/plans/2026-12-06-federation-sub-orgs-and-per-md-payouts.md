# Federation sub-organisations & per-MD Paystack payouts

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` or `superpowers:executing-plans` to execute task-by-task. Steps use checkbox (`- [ ]`) syntax.

**Goal:** Let an umbrella federation like **NRL Hunter South Africa** host a season of matches where each match is run by a different match director, every MD collects their own entry money via their own Paystack payout account, and shooters still see one clean brand on the public calendar.

**Trigger:** Paul, 6 Dec 2026 — "for NRL we need each MD to have their own sub-account for registrations." Follow-up: Summerhill Steel Safari (`nrl-hunter-summerhill-steel-safari-2027`, hosted by NRL Hunter SA, MD Dawie Lubbe) needs on-site Paystack entries that pay out to Dawie, not the association.

**Architecture:** Extend the existing data model, don't replace it.

- `organisations.parent_id` already exists → used to attach a per-MD **sub-org** under the federation.
- `organisation_payout_accounts.organisation_id` stays one-payout-per-org → sub-orgs each own one payout account via Paystack sub-account (existing `App\Services\Paystack\SubaccountEnroller`).
- `events.host_organisation_id` points at the sub-org (not the federation parent) for money flow, but the public match page displays the **parent** federation as the host label.
- `App\Livewire\EnterEvent` + `App\Services\Paystack\PlatformFee` are already in place for on-site Paystack entries — this plan wires them into the sub-org host without further Paystack work.

**Product decisions (locked 6 Dec 2026):**

| Decision | Choice |
|---|---|
| Public host label | Parent only ("NRL Hunter South Africa"). Sub-org is admin-internal. |
| Sub-org creation | Self-serve in `/desk` after the federation parent MDs the applicant. |
| Payout visibility to parent | Parent admins get **read-only** rollups across all children. |
| Platform fee | Flat per-entry fee from the existing `PlatformFee` helper, unchanged. |

**Tech stack:** Laravel 12, Livewire 4, Filament 4, Pest 4, Postgres (prod) / SQLite (test). Existing Paystack split-payment plumbing. No new dependencies.

## Global constraints

- **PHP 8.3+** — curly braces always, constructor property promotion, explicit return types, PHPDoc blocks over inline comments.
- **Pint on dirty PHP** — `vendor/bin/pint --dirty --format agent` before every commit.
- **Pest first** — RED → GREEN → REFACTOR. Each task starts with a failing test.
- **No invented business data.** Factories only in tests.
- **"Match" in UI copy.** The matches → events rename is a separate task.
- **Site-wide context** — this is the `shootingsports` project, container names `shootingsports-*`, prod path `/opt/shootingsports`.
- **Do not change working APIs** without flagging. The mobile app reads `OrganisationResource` and `EventResource`; adding fields is fine, renaming or dropping is not.

---

## Task 0 — Feasibility & impact probe

**Deliverable:** `docs/superpowers/notes/2026-12-06-federation-sub-orgs-probe.md`

Answers three questions before any schema change:

1. How many existing organisations already use `parent_id`? (Query, don't guess.) Do any of them currently host events through the **child** org, or only through the parent?
2. Does `EventResource` / `OrganisationResource` already surface `parent_id` to the mobile app? If yes, how is it rendered? (We must not break existing clients.)
3. Does `App\Services\Paystack\PlatformFee` apply the same fee regardless of host-org type (association vs club)? Any federation-conditional logic to carry across?

- [ ] **Step 1:** Run the three queries / greps, paste results into the notes file.
- [ ] **Step 2:** For each finding, record one of `NO IMPACT` / `MINOR` / `BLOCKER`. If any `BLOCKER`, stop and bring it back to Paul.
- [ ] **Step 3:** Commit the notes file alone: `Probe: federation sub-org feasibility`.

---

## Task 1 — Public match page keeps the federation as the public host

**Why first:** The schema change in Task 2 flips `host_organisation_id` from the federation to the sub-org. Without the display rule landing first, every NRL Hunter S6 match will suddenly read "NRL Hunter — Dawie Lubbe" on the public page.

**Files:**
- Modify: `app/Models/Event.php` — `listedHost()` returns the top-level ancestor when the host has a `parent_id`.
- Add: `tests/Feature/EventListedHostTest.php` — covers (a) parentless host returns itself, (b) single-parent host returns the parent, (c) two-level chain returns the grandparent.

**Interfaces:**

```php
public function listedHost(): ?string
{
    $host = $this->hostOrganisation;

    if ($host === null) {
        return null;
    }

    return $host->topLevelAncestor()->name;
}
```

- [ ] **Step 1:** RED — write the three-case test against today's `listedHost()`. Expect it to fail on the "single-parent" case.
- [ ] **Step 2:** Add `Organisation::topLevelAncestor(): self` — walks `parent_id` to the root, memoised per-request.
- [ ] **Step 3:** Point `Event::listedHost()` at `topLevelAncestor()->name`.
- [ ] **Step 4:** Confirm `tests/Feature/NrlHunterEventsSeederTest.php`, `EventShowLayoutTest.php` still pass (host display is covered there).
- [ ] **Step 5:** Pint. Commit: `Public match host falls through to the top-level federation`.

---

## Task 2 — Sub-organisation enum & type

**Files:**
- Modify: `app/Enums/OrganisationType.php` — nothing new; sub-orgs stay `association` or `club` (type is a marketing fact, not a tree-position fact).
- Modify: `database/migrations/<new>_add_is_match_director_group_to_organisations.php`

**Decision:** We do **not** add a new `OrganisationType::MdSubOrg` enum value. A sub-org is any organisation with `parent_id IS NOT NULL` AND `is_md_group = true`. Keeping `is_md_group` as a column means we can later flip it on an existing child organisation without data migration.

- [ ] **Step 1:** RED — `tests/Feature/OrganisationIsMdGroupTest.php` covers (a) default false, (b) can be set on child only (validation rejects parentless + true).
- [ ] **Step 2:** Add migration `add_is_md_group_to_organisations` with `bool default false`, non-nullable.
- [ ] **Step 3:** Add the `Fillable` + cast on `Organisation`.
- [ ] **Step 4:** Add a model observer that rejects `is_md_group = true && parent_id === null` — guards against a loose Filament edit.
- [ ] **Step 5:** Pint. Commit: `Add is_md_group flag to organisations`.

---

## Task 3 — Self-serve "Create a match-director profile" flow in /desk

**Where it lives:** A new `/desk/federations/{federation}/apply` Livewire page that an approved MD reaches from their `/desk` home when they are attached (via `organisation_user`) to any organisation with `is_md_group = false` AND which is the parent of other `is_md_group = true` children — i.e., a federation that has already set up this pattern.

**Flow for Dawie:**
1. Paul approves Dawie as an MD, attaches him to NRL Hunter SA (`organisation_user` pivot with role `MatchDirector`). Done manually today via the seeder.
2. Dawie signs in, lands on `/desk`.
3. He sees a CTA: "Set up your match-director profile under NRL Hunter South Africa."
4. Clicks → Livewire form asks: profile name (default: his user name), town, contact email. Submits.
5. Server creates a new `Organisation` row with `parent_id = NRL Hunter SA`, `is_md_group = true`, `status = Published`, `type = association`, Dawie attached as `MatchDirector` on the new row, parent membership kept as-is.
6. He's redirected to his sub-org's `/desk` surface — same as the regular club MD surface, scoped to the sub-org.

**Files:**
- Add: `app/Livewire/Desk/CreateMdProfile.php`
- Add: `resources/views/livewire/desk/create-md-profile.blade.php`
- Add: `app/Actions/CreateMdSubOrganisation.php` — single source of truth for the creation (used by Livewire, future admin action, and tests).
- Add: `tests/Feature/CreateMdSubOrganisationTest.php` — covers (a) idempotent on re-submit, (b) copies parent's disciplines, (c) rejects when the user is not a parent MD.

- [ ] **Step 1:** RED — write `CreateMdSubOrganisationTest` against the yet-unwritten action. Three cases above.
- [ ] **Step 2:** Implement `CreateMdSubOrganisation` — uses a DB transaction, calls `syncDisciplines` from parent.
- [ ] **Step 3:** Build the Livewire page + view, respecting the design tokens (forest hero, lime button).
- [ ] **Step 4:** Route it in `routes/web.php` behind `['auth', 'verified', 'can:access-desk']`.
- [ ] **Step 5:** Add the CTA card on the desk dashboard (`App\Filament\Desk\Pages\DeskDashboard`) — only rendered when the eligible-federation list is non-empty.
- [ ] **Step 6:** Pint. Commit: `Self-serve MD sub-org under a federation`.

---

## Task 4 — Sub-org owns its own Paystack payout account

**Files:**
- No new tables — `organisation_payout_accounts` already keys off `organisation_id`.
- Modify: `app/Services/Paystack/SubaccountEnroller.php` — pass `settlement_bank` / `account_number` from the sub-org's payout account as normal. **Diff check:** confirm no code path assumes `organisation.parent_id IS NULL`.
- Modify: `app/Filament/Desk/Resources/PayoutAccounts/*` — resource must list payout accounts for the signed-in user's **sub-org**, not the federation parent.

- [ ] **Step 1:** RED — `tests/Feature/SubOrgPayoutAccountTest.php`: a sub-org MD can create a payout account on their sub-org and the Paystack sub-account is keyed to the sub-org's business name.
- [ ] **Step 2:** Walk `SubaccountEnroller` and confirm it already does the right thing. If so: test-only change; if not: minimal patch.
- [ ] **Step 3:** Verify the existing payout-account resource scoping in `/desk` uses the signed-in user's organisation list — not just the top-level parent.
- [ ] **Step 4:** Pint. Commit: `Sub-orgs can enrol their own Paystack payout`.

---

## Task 5 — Match submission picks the sub-org, not the parent federation

**Problem:** Today, `App\Livewire\Matches\SubmitMatch::resolveHost()` matches on the typed host name and attaches the match to the matching organisation. If Dawie types "NRL Hunter South Africa" the match lands on the federation (wrong). If he types his own sub-org name, it lands there (right).

**UX fix:** In the submit wizard, when the signed-in user has at least one `is_md_group = true` sub-org, surface a **select** of their sub-orgs *above* the free-text host field, with the text field only used for brand-new hosts. Copy: "Which of your match-director profiles is running this?"

**Files:**
- Modify: `app/Livewire/Matches/SubmitMatch.php` — new `md_sub_org_id` field, resolveHost prefers it.
- Modify: `resources/views/livewire/matches/submit-match.blade.php` — add the select ahead of `host_name`.
- Modify: `tests/Feature/MatchSubmissionTest.php` — (a) existing test still passes for parentless hosts, (b) new test: MD with two sub-orgs can pick either, and the event's host_organisation_id matches.

- [ ] **Step 1:** RED — the new sub-org picker test.
- [ ] **Step 2:** Add the field + validation (nullable; mutually exclusive with `host_name`).
- [ ] **Step 3:** Rewire `resolveHost` to prefer the sub-org id when present.
- [ ] **Step 4:** Add the UI control to the view, hidden when the user has no sub-orgs.
- [ ] **Step 5:** Pint. Commit: `Submit wizard surfaces MD sub-orgs for federation hosts`.

---

## Task 6 — Parent federation sees read-only rollups

**What parent admins see in their `/desk`:**

- Under the existing federation listing, a new "Season" section with a table of every child's matches in the current + next year.
- Columns: Match, Date, MD (sub-org name), Entries, Gross, Payouts cleared.
- No edit actions. No reassign. Only a "View match" link that opens the public page.

**Files:**
- Add: `app/Filament/Desk/Resources/Organisations/RelationManagers/ChildMatchesRelationManager.php`
- Add: `tests/Feature/FederationRollupTest.php`

- [ ] **Step 1:** RED — federation admin sees their children's matches; MD of a sibling sub-org does NOT see the rollup.
- [ ] **Step 2:** Build the relation manager, no `headerActions`, no `recordActions`.
- [ ] **Step 3:** Confirm it lazy-loads: the rollup should not N+1 by fetching each child's entries one match at a time. Use `with('entries')` eager load.
- [ ] **Step 4:** Pint. Commit: `Federation rollup of child-org matches, read-only`.

---

## Task 7 — Backfill: NRL Hunter S6

Operational step, not code. Runs once after all tasks above are green.

- [ ] **Step 1:** For each confirmed NRL Hunter S6 MD, create their sub-org via `CreateMdSubOrganisation` (seeder or tinker, driven from a short CSV Paul provides).
- [ ] **Step 2:** For each S6 match, UPDATE `events.host_organisation_id` to the correct MD's sub-org.
- [ ] **Step 3:** Verify every S6 match page still shows "NRL Hunter South Africa" as the public host (because Task 1 falls through to the top-level ancestor).
- [ ] **Step 4:** For the Summerhill Steel Safari specifically, have Dawie enrol his payout account via `/desk` and confirm Paystack sub-account creation.
- [ ] **Step 5:** Flip `accepts_platform_entries = true`, set `entry_fee_cents`, `entry_collection = Paystack` on the Summerhill event only. All other S6 matches stay on their current PractiScore flow until each MD opts in.

---

## Testing budget

- Unit + feature only; no mocking of Paystack HTTP (we have `tests/Feature/PaystackSplitClientTest.php` as the template for fakes).
- One Playwright happy-path smoke that walks: sign in as MD → create sub-org → set payout account → set an event on the sub-org → shooter enters & pays with Paystack test card → MD sees entry in `/desk`.

## Rollout order

1. Task 0 — probe (same day)
2. Tasks 1–2 — display rule + schema (same PR, behind `is_md_group = false` default so nothing changes for existing orgs)
3. Tasks 3–5 — creation flow + submit wizard
4. Task 6 — federation rollup
5. Task 7 — operational backfill for NRL Hunter S6

Each task is its own PR, each PR has its own tests, no task's migration lands without the paired code change.

## Out of scope for this plan

- Per-match payout **overrides** (Model A in the Dec 6 decision). Not building both models; `events.payout_account_id` is not added.
- Per-federation configurable platform fee. Stays flat.
- Public "sub-org directory" listing pages. The sub-org is never a public destination.
- MD-to-MD transfers of matches. Match ownership moves via admin only.
