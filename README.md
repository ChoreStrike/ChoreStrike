# ChoreStrike

**Shared chores, fair plans, less reminding.**

[![checks](https://github.com/ChoreStrike/ChoreStrike/actions/workflows/checks.yml/badge.svg)](https://github.com/ChoreStrike/ChoreStrike/actions/workflows/checks.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![Nextcloud 35](https://img.shields.io/badge/Nextcloud-35-0082c9)](https://nextcloud.com)
[![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777bb4)](https://www.php.net)
[![Status: alpha 0.8.0-alpha.7](https://img.shields.io/badge/status-alpha%200.8.0--alpha.7-orange)](#project-status)

ChoreStrike is a gamified household task management app for Nextcloud.
Families and flatmates organize their home in floors and rooms. What is due
follows from how often a task repeats and when it was last done, ChoreStrike
suggests a fair day for it, and finished work earns effort-based Coins, rhythm
medals and an opt-in ranking, all inside their own Nextcloud. Planning comes
first; using the reward catalog and games is optional.

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/my-day.png" alt="Today: a teenager's status line and the tasks suggested for today, each with a round Done button"></td>
    <td width="50%"><img src="docs/screenshots/reward-catalog.png" alt="Reward catalog: family rewards with Coin prices and a Request button"></td>
  </tr>
  <tr>
    <td align="center"><b>Today</b>: your status and today's suggested tasks</td>
    <td align="center"><b>Rewards</b>: an optional family catalog</td>
  </tr>
</table>

<sub>Screenshots: seeded demo household on Nextcloud 35, version 0.8.0-alpha.7.</sub>

New here? The [user guide](docs/user-guide.md) walks a household through
setup, everyday use and planning.

## Concept

- **One shared household**: The first person who opens the app becomes the
  owner and sets up floors and rooms with a guided wizard. Everyone else
  joins by **invitation** to the email address of their Nextcloud account —
  invite-only, no self-enrollment.
- **A suggestion, not a plan**: Every task has a due day that follows from its
  rhythm and its last completion, with a buffer after it. ChoreStrike spreads
  the open work over the days by everyone's energy, preferred days and
  absences, and recalculates whenever something changes. Nothing has to be
  applied, and a full day refuses nothing.
- **Recognition without pressure**: Coins reflect actual effort and shared
  work; rhythm progress reflects chores done within their window. Absences are
  neutral, not missed opportunities to earn a streak.
- **Trust instead of requests**: Adults and children start on *Today*, with
  their own status and overdue work first. Everyone may postpone a task,
  record work for someone else and correct their own latest entry; the recent
  activity shows all of it, and owners can correct any entry.

## Key Features (Implemented)

- **Household structure** — floors and rooms with icons and colours, a
  cleanliness for each room that follows from its tasks, house health,
  per-house timezone for correct day boundaries.
- **Tasks** — due days with a buffer, after completion, on fixed weekdays or
  days of the month, or once, each with flex days; a first date until the first
  completion; postponing, sleeping tasks (several at once) and voluntary bonus
  tasks; templates by room and by topic;
  priorities, energy cost (1–20), step-by-step instructions, sub-task
  checklists, owner-managed categories and per-task visibility (public /
  private / admins only). One form creates and edits tasks and moves them
  between rooms; the task list groups by due date, by room or by person.
- **Live suggestion** — *Today* and the calendar suggest a day for each task,
  up to its due day where it fits, 14 days ahead, by each member's energy per
  day, preferred days and absences; overload is shown, never refused, and a
  child's daily task limit holds. The week can be printed.
- **Execution** - Today for every member, early completion, recording work for
  others with shared-work allocation, sub-tasks ticked inside the completion,
  undo, and history entries whose date the recorder or an owner corrects.
- **Absence** - everyone enters an absence for themselves without a request;
  the household sees all entries, and the owner can delete any.
- **Recognition** - effort-only Coins with exact shared accounting, a coin
  factor per person and owner-started bonus days (Coins only), on-time rhythm
  streaks, medals, titles, a household weekly goal and voluntary ranking.
- **Family rewards** - an optional owner-managed catalog, child requests with
  approval, adult requests, reserved balances, fulfillment and cancellation.
  Existing requests remain accessible when catalog browsing is hidden.
- **Optional arcade** - five household games with per-game highscores that
  finished chores open one by one (owners set the thresholds and can open
  all); scores only, with no Coins, boosts or planning advantage.
- **Insights** — key figures, cleanliness over time, which tasks get done
  regularly, member fairness, the ranking over 1, 4 or 12 weeks and an activity
  list with completions, postponements, date changes, deletions and absences.
- **Quiet defaults** - reminders and sound are off by default; the celebration
  animation is on, and each person can switch it off.
  Personal preferences control a bounded daily Nextcloud digest and quiet hours;
  reduced-motion settings override animations.
- **Colour schemes** - each person picks one of six accent schemes, kept
  across devices; Nextcloud's light, dark and high-contrast themes stay in
  charge of backgrounds and text.
- **Two languages** — English and German, fully translated.

Not implemented: general chore-approval workflows, external-task/CalDAV sync
or standalone mobile apps. The
[product vision](docs/concepts/product-vision.md) distinguishes the family-first
target from today's implementation. The app is free and MIT-licensed; running
a Nextcloud instance may still have hosting costs.

## Installation

### Requirements

- Nextcloud 35
- PHP 8.4.x
- MySQL/MariaDB, PostgreSQL or SQLite (via Nextcloud's database layer)

ChoreStrike is a **pre-release app (`0.8.0-alpha.7`, internal alpha)**. Its
first [retained baseline](docs/engineering/deployment.md#first-retained-baseline)
was adopted on 2026-10-17: from it, updates preserve household data — the
updates to `0.8.0-alpha.2` on 2026-10-19, `0.8.0-alpha.3` on 2026-10-29 and
`0.8.0-alpha.4` on 2026-11-05 ran without a migration and kept every table.
The update to `0.8.0-alpha.5` on 2026-11-24 ran the first five migration
steps on that baseline: one switches the animation on in every stored
preference, the others add columns and four tables and fill only the new
columns. Nothing was deleted, and apart from that switch every stored value
kept its content. The update to `0.8.0-alpha.6` on 2026-12-19 ran three more
steps, which add one table and a few columns and forget the old check values of
repeated commands. The update to `0.8.0-alpha.7` on 2026-12-20 ran no step and
kept every table; it is the first version whose background jobs run.
Disposable development installs remain
fresh-install-only; there is no upgrade promise for them.

These bounds follow the pinned test runtime (CS-PLAN-082, 2026-10-06;
Nextcloud 35 only since `0.8.0-alpha.5`): fresh NC35 installations
and the complete backend suite are verified on all three providers, and the
canonical Docker test environment provisions this pinned runtime by default
(Nextcloud 35.0.4 / PHP 8.4.29 / PostgreSQL 18.7; frozen inventory in
`docker/test-runtime.json`). AIO deployment, production rollout and
retained-baseline adoption remain separate, explicitly approved steps; see
[CS-PLAN-082](docs/plans/done/cs-plan-082-current-stable-test-baseline-and-data-preservation.md)
and the [runtime baseline note](docs/engineering/testing.md#runtime-baseline-cs-plan-082).

### Manual installation

Use the [deployment guide](docs/engineering/deployment.md) to select a verified
commit, build a production artifact, back up the target and enable the app.
Build tooling requires PHP 8.4, Composer, Node.js 24.15+ within 24.x and
npm 11.8.2+ within 11.x. The guide's generic commands need adaptation to the
actual AIO/container setup; they are not a complete AIO runbook.

Do not deploy the Docker test environment or run its seeds/resets on a family
instance. Installation and retained-baseline adoption are separate decisions.

## Getting Started

1. **Open ChoreStrike** — the first visitor becomes the owner; on
   *Today* the setup wizard guides through house name, floors and rooms,
   optional task templates from the quick-start catalog, and invitations.
2. **Invite your household** — owners invite people by the email address of
   their existing Nextcloud account and assign the role (owner, member or
   child). ChoreStrike sends no email; invited people see the shared household
   the next time they open the app.
3. **Create tasks** — owners and adult members add tasks per room (or from the
   template catalog), set how often they repeat with their flex days and
   when they are first due, write short instructions, and assign them.
4. **Set your days** — under *Settings → Planning* everyone marks the days
   they can help, their energy per day and their preferred days; owners can
   do it for others. The suggestion spreads the work over those days.
5. **Work through Today** — every member sees overdue work, today's
   suggestion and the bonus tasks, and completes a task by pressing and
   holding *Done* for 0.6 seconds; a short tap opens *Who did the work?* to
   record it for others or tick its steps. Undo is available right on the
   confirmation.

## Technical Stack

- **Platform**: self-hosted Nextcloud app with invite-only membership and
  role-based access. Email delivery uses your Nextcloud server's configured
  mail service.
- **Frontend**: Vue 3 (Composition API) + Pinia
- **Backend**: PHP 8.4.x (Nextcloud app framework, service architecture)
- **Database**: SQLite / MySQL / PostgreSQL (via Nextcloud DB abstraction)
- **Testing**: PHPUnit (backend), Jest (frontend), Playwright (E2E)

## Project Status

ChoreStrike is a privately maintained, non-commercial open source project,
not a hosted service.

**v0.8.0-alpha.7 — alpha pre-release.** The core household workflow (setup wizard,
invitations, tasks with due windows, the live suggestion, Today,
completion/undo, gamification, insights, optional rewards and the arcade) is
implemented. Cross-database
verification and repeated browser gates have passed. The family trial ran on
the maintainer's family instance from 2026-10-19 and closed on 2026-11-09.
`0.8.0-alpha.5` with the three [simplified-core](docs/concepts/simplified-core.md)
releases that answer the trial's feedback was in household use there from
2026-11-24; `0.8.0-alpha.6` answers the feedback of those weeks and was
installed on 2026-12-19. This version makes the background jobs run and has been
installed since 2026-12-20.
The household uses the app actively. The family acceptance closed on 2026-12-22 on
the maintainer's summary, with the checklist on real phones passed; the check with a
real screen reader is still to be done. The app is not yet
published in the Nextcloud App Store; roadmap targets are described in
[roadmap.md](docs/release/roadmap.md).

## Contact

Ask questions in
[GitHub Discussions](https://github.com/ChoreStrike/ChoreStrike/discussions/categories/q-a).
For non-sensitive bug reports and feature requests, see
[Contributing](docs/CONTRIBUTING.md).

Report security vulnerabilities privately through GitHub as described in the
[security policy](docs/SECURITY.md), not in a public issue or discussion. Do
not include passwords, tokens or real household data in posts or attachments.

## Contributing

ChoreStrike is an open source project (MIT) and welcomes contributions —
code, design, translations and ideas. See [CONTRIBUTING.md](docs/CONTRIBUTING.md).
The repository lives at
[github.com/ChoreStrike/ChoreStrike](https://github.com/ChoreStrike/ChoreStrike);
non-sensitive bugs and feature requests belong in its
[issue tracker](https://github.com/ChoreStrike/ChoreStrike/issues).

## Documentation

### Using ChoreStrike

- [User guide](docs/user-guide.md) - Setup, everyday use, planning and optional features
- [Security](docs/SECURITY.md) - Vulnerability reporting policy

### Developing ChoreStrike

- [Architecture](docs/engineering/architecture.md) - System design overview
- [API Documentation](docs/api/README.md) - REST API endpoints
- [App security architecture](docs/standards/guidelines/security.md) - Authorization and validation rules
- [Deployment](docs/engineering/deployment.md) - Installation and deployment guide
- [Testing](docs/engineering/testing.md) - Testing strategies
- [Roadmap](docs/release/roadmap.md) - Release planning
- [Contributing](docs/CONTRIBUTING.md) - How to contribute
- [Third-party code & assets](docs/THIRD_PARTY.md) - Vendored libraries and licences

---

Made with ❤️ for cleaner homes and happier households
