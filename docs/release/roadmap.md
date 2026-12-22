# ChoreStrike Development Roadmap

## Current Capability Snapshot (2026-12-22, Due Day and Derived Cleanliness Delivered)

The phases below are **historical delivery records** — several early phase
descriptions contain ambitions that were later removed or never shipped (the
notes in each phase mark the corrections). What the app can do **today**
(`0.8.0-alpha.7`, verified by the automated release gate and running on the
maintainer's family instance since 2026-12-20):

- **Shipped**: first-owner bootstrap with a guided setup wizard; invite-only
  membership by email with owner/member/child roles; floors/rooms structure;
  tasks with a due day derived from their rhythm and last completion
  (after completion, fixed weekdays or month days, once) and flex days as a
  buffer after it; room cleanliness that follows from the tasks,
  postponing, sleeping and bonus tasks, instructions, sub-tasks and per-task
  visibility; one task form; *Today* for every role with the live suggestion
  of the day, which the calendar shows 14 days ahead by energy, preferred
  days and absences, never refusing and keeping a child's daily task limit;
  early completion, recording work for others, exact undo and history
  corrections; absences without a request; exact shared-effort Coins with a
  coin factor per member and bonus days, on-time rhythm streaks, medals,
  titles and a household weekly goal; optional family reward catalog with
  requests, approval and fulfillment; opt-in ranking; an optional household
  arcade (five games opened by finished chores, scores only — no Coins or
  boosts); insights (activity list, member fairness, cleanliness over time,
  regularity); quiet defaults and one opt-in daily Nextcloud digest; EN+DE.
  The digest, the cleanliness history and the waking of sleeping tasks need
  the background jobs, which run since `0.8.0-alpha.7`
  ([RF-092-08](../engineering/deployment.md#background-jobs-before-the-fix-rf-092-08)).
- **Verification**: WP9 cross-provider and consecutive browser gates passed;
  CS-PLAN-082 qualified the NC35/PHP8.4 baseline; since `0.8.0-alpha.5` both
  runtime rows run Nextcloud 35 (the AIO row as AIO 15.3.2 ships it).
  `0.8.0-alpha.1` was deployed and adopted as the first retained baseline on
  2026-10-17; `0.8.0-alpha.2` (2026-10-19), `0.8.0-alpha.3` (2026-10-29) and
  `0.8.0-alpha.4` (2026-11-05) followed as app updates without a migration,
  and the family trial ran on them until its close on 2026-11-09.
  `0.8.0-alpha.5` (2026-11-24) brought the simplified core with the first five
  migration steps on the baseline, `0.8.0-alpha.6` (2026-12-19) three more;
  `0.8.0-alpha.7` (2026-12-20) followed without one. WP9 closed on 2026-12-22 with the real-device checklist and the
  operator's summary of the everyday use; the screen reader check is still to be done.
- **Not implemented** (do not assume otherwise): task approval workflows,
  external-calendar sync, Home-Assistant/webhook integrations, mobile apps,
  AI task suggestions, App Store publication.
- **Release posture**: `v0.8.x` internal alpha → `v0.9.x` private beta →
  `v1.0.0` stable manual-install release. Program/plan completion is NOT a
  deployment approval: every rollout is an explicit operator decision.

---

## Project Phases

### Phase 0: Foundation ✅ (Complete)
**Status**: Complete
**Timeline**: Week 1-2

- [x] Project setup and structure
- [x] MIT License
- [x] Documentation (README, CONTRIBUTING, CONCEPT, etc.)
- [x] Agent guidelines
- [x] Basic Nextcloud app structure
- [x] Frontend scaffolding (Vue.js 3)
- [x] Database schema design
- [x] Initial migrations
- [x] Development environment guide

**Deliverable**: Project ready for development

---

### Phase 1: Core Task Management (MVP) ✅ (Complete)
**Status**: Complete
**Timeline**: Week 3-6

#### Backend
- [x] Database migrations for core tables
  - [x] Houses
  - [x] Floors
  - [x] Rooms
  - [x] Tasks
  - [x] Room-Task assignments
- [x] API Controllers
  - [x] HouseController
  - [x] FloorController
  - [x] RoomController
  - [x] TaskController
  - [x] RoomTaskController
- [x] Service layer
  - [x] TaskService (CRUD, scheduling)
  - [x] RoomService (CRUD, cleanliness calculation)
- [x] Task templates (predefined common tasks)

#### Frontend
- [x] Dashboard view
  - [x] House overview
  - [x] Floor/Room list
  - [x] Quick stats
- [x] Room detail view
  - [x] Task list for room
  - [x] Add/edit/delete tasks
  - [x] Mark tasks complete
- [x] Task manager view
  - [x] All tasks overview
  - [x] Filter by status, priority, difficulty
  - [x] Create custom tasks
- [x] Settings view
  - [x] House configuration
  - [x] Floor/Room management

#### Features
- [x] Create/edit/delete rooms
- [x] Organize rooms into floors
- [x] Create tasks with:
  - [x] Name, description
  - [x] Difficulty (1-5 stars)
  - [x] Priority (1-3 levels)
  - [x] Frequency (daily, weekly, monthly, custom)
  - [x] Estimated time
- [x] Assign tasks to rooms
- [x] Mark tasks as complete
- [x] Basic task scheduling (calculate next due date)
- [x] Task history

**Deliverable**: Functional task management system (single user)

---

### Phase 2: Basic Gamification ✅ (Complete)
**Status**: Complete
**Timeline**: Week 7-10

#### Game Mechanics
- [x] Room cleanliness calculation
  - [x] Based on task completion status
  - [x] Visual indicators (cleanliness ring, status colors)
- [x] House Health system
  - [x] Aggregate cleanliness across all rooms
  - [x] Health bar visualization
- [x] Reward currency (Coins)
  - [x] Task-tier multiplier (Bronze/Silver/Gold)
  - [x] Personal coin multiplier for fairness
  - [x] Awarded on task completion

> **Note:** The original "monster spawn/sprite" layer was removed in
> `cs-plan-002-gamification-simplification` (Phase 0). House Health and room
> cleanliness were retained; completion confetti + Web-Audio SFX were added later
> (CS-PLAN-002 Phase 2).

#### Frontend Components
- [x] HouseHealthBar component
- [x] Cleanliness ring on room cards

**Deliverable**: Gamified task completion with visual feedback

---

### Phase 3: Multi-User Support ✅ (Complete)
**Status**: Complete
**Timeline**: Week 11-14 (Completed in 1 session)

#### Backend
- [x] User management
  - [x] HouseUser entity (enhanced with roles, scheduling preferences)
  - [x] User roles (owner, member, child)
  - [x] HouseUserService with full CRUD operations
- [x] Task assignment
  - [x] Assign tasks to specific users
  - [x] Database schema for assignment tracking
  - [x] RoomTaskService extensions
- [x] Points tracking per user
  - [x] UserStats entity with points, streaks, task counts
  - [x] UserStatsService with leaderboard queries
  - [x] GameLogicService enhancements
- [x] Streak tracking
  - [x] Current streak calculation
  - [x] Longest streak tracking
  - [x] Streak reset logic
- [x] Completed tasks history per user
  - [x] CompletedTask enhancements with user tracking

#### Frontend
- [x] User management UI
  - [x] UserManagement.vue component
  - [x] Member list display
  - [x] Add user form
  - [x] Role management (select dropdown)
  - [x] Remove user with confirmation dialog
- [x] Leaderboard view
  - [x] Leaderboard.vue component
  - [x] Sort by points (default)
  - [x] Filter by streaks
  - [x] Filter by tasks completed
  - [x] User stats display
  - [x] Current user highlighting
- [x] Task assignment UI (prepared for Phase 4)
- [x] User profile/stats (via leaderboard)

#### Features
- [x] Invite Nextcloud users to house
- [x] Assign tasks to users
- [x] Leaderboard with multiple views
- [x] Individual user stats
- [x] Streak tracking with reset logic
- [x] Task approval workflow (prepared for Phase 4)

#### Testing
- [x] 20+ Unit Tests for UserStatsService, HouseUserService, GameLogicService
- [x] 15+ E2E Tests for User Management and Leaderboard
- [x] Integration test cases

**Deliverable**: Multi-user household management with leaderboards and stats tracking

---

### Phase 4: Advanced Game Mechanics ✅ (Complete)
**Status**: Complete
**Timeline**: Week 15-18 (Completed ahead of schedule)

#### Features
- [x] Combo system
  - [x] Detect tasks completed within time window
  - [x] Award bonus points (10 points per task)
  - [x] Combo timeout (24 hours)
  - [x] Visual combo notification (AchievementNotification.vue)
- [x] Weekly medals (5 types)
  - [x] Team Anchor (10+ tasks/week) - 50 points
  - [x] Streak Keeper (7+ day streak) - 100 points
  - [x] Combo Master (5+ task combo) - 75 points
  - [x] Perfect Week (all tasks completed) - 200 points
  - [x] Legendary Helper (100+ total tasks) - 500 points
- [x] Medal display
  - [x] Medal badges with rarity colors
  - [x] Medal history (via MedalDisplay component)

#### Backend
- [x] Combo detection logic (P4-BE-001)
  - [x] Combo Entity with timeout logic
  - [x] ComboMapper with active combo queries
  - [x] ComboService with bonus calculation
  - [x] Migration Version1012
  - [x] 10 Unit Tests for ComboService
- [x] Medal calculation service (P4-BE-002)
  - [x] MedalService with award logic
  - [x] 5 Medal types with rarity system
  - [x] Weekly medal checking
  - [x] 12 Unit Tests for MedalService
- [x] API endpoints for combo and medals

#### Frontend
- [x] ComboNotification component (P4-FE-001)
- [x] MedalBadge component with rarity display (P4-FE-001)
  - [x] MedalDisplay.vue with rarity colors (common, rare, epic, legendary)
- [x] Combo indicator with timer (P4-FE-001)
  - [x] ComboIndicator.vue with progress tracking
- [x] Achievement notifications (P4-FE-002)
  - [x] AchievementNotification.vue with toast notifications
- [x] Weekly stats display (P4-FE-002)

#### Testing
- [x] Unit tests for combo detection (10 tests)
- [x] Unit tests for medal award conditions (12 tests)
- [x] E2E tests for combo and medal features (15+ tests)
- [x] Integration tests for frontend components

**Deliverable**: Enhanced gamification with combo system, weekly medals, achievement notifications, and comprehensive statistics

---

### Phase 5: Smart Scheduling ✅ (Complete)
**Status**: Complete
**Timeline**: Week 19-22 (Completed ahead of schedule)

#### Features
- [x] User availability settings
  - [x] Set available time per day
  - [x] Different schedules per weekday
  - [x] Energy budget configuration
- [x] Planning modes
  - [x] Weekend Warrior
  - [x] Daily Cleaner
  - [x] Auto-balance
- [x] Smart task distribution
  - [x] Based on available time
  - [x] Prioritize by urgency
  - [x] Balance workload across users
- [x] Daily task list
  - [x] Complete/uncomplete/skip/reschedule actions
  - [x] Energy cost display
  - [x] Priority indicators
- [x] Schedule optimization
  - [x] Workload variance minimization
  - [x] Related task grouping
  - [x] Reassignment suggestions

#### Backend
- [x] TaskSchedulerService with extracted collaborators
  - [x] TaskPriorityScorer
  - [x] AvailabilityCalculator
  - [x] TaskAssignmentAlgorithm
  - [x] ScheduleOptimizer
  - [x] TaskReassignmentSuggester
- [x] AvailabilitySettings entity + migration
- [x] Daily task API endpoints
- [x] SmartScheduler compatibility facade
- [x] 50+ unit tests (TaskSchedulerService + collaborators)

#### Frontend
- [x] AvailabilitySettings.vue (backend integrated)
- [x] DailyTaskList.vue (fully functional)
- [x] Energy budget sliders
- [x] Weekday availability toggles

**Deliverable**: Intelligent task scheduling with availability-based distribution

**Architecture Decision**: See [ADR-005](../adr/ADR-005-smart-scheduling.md) (Superseded)

> **Removed (CS-PLAN-025 / CR-SVC-08, 2026-08-09):** the smart-scheduler
> backend (`TaskSchedulerService` + 5 `Scheduling/*` collaborators,
> `SmartSchedulerService`, `SmartSchedulerController`, and the orphan
> `ComboService`/`HouseUserService`/`UserStatsService` + `Combo`/`UserStats`
> tables) was unreachable after the CS-016 auth-gap route removal and has been
> deleted. The live scheduling surface (`SchedulingController` +
> `SchedulingService`: preferences, energy, availability, suggestions) and the
> frontend components above remain. Re-add with `AuthorizationService` gating if
> smart scheduling is revived.

---

### Phase 6: Internationalization (i18n) ✅ (Complete)
**Status**: Complete
**Timeline**: Week 23-24 (Completed on schedule)

#### Features
- [x] Complete German translation
- [x] Complete English translation
- [x] Translation infrastructure
- [x] Locale-aware date/time formatting
- [x] Translatable task templates
- [x] Stable error codes vs localized messages

#### Tasks
- [x] Extract all translatable strings
- [x] Create .pot template
- [x] Translate to German
- [x] Translate to English
- [x] Test both languages
- [x] Documentation for translators

#### Implementation
- [x] P6-PLANNING: String inventory + gap report
- [x] P6-BE-FE-BOOTSTRAP: Translation workflow + key-sync validator
- [x] P6-FE-001: Dashboard, views, stores, scheduling, gamification localization
- [x] P6-BE-001: Backend API message localization with stable error codes
- [x] P6-TEST: Placeholder interpolation regression tests + l10n consistency suite
- [x] P6-FE Rest-Audit: All less frequent components verified localized

**Deliverable**: Fully multilingual app (DE, EN) with regression protection

---

### Phase 7: Polish & Optimization ✅ (Complete)
**Status**: Complete
**Timeline**: Week 25-28 (Completed ahead of schedule)

#### Performance
- [x] Frontend optimization
  - [x] Code splitting (Webpack 5 chunks: vendor/vue/nextcloud)
  - [x] Lazy loading (all routes with named chunks)
  - [x] Bundle size reduced: 727 KiB → 630 KiB (-13%)
- [x] Backend optimization
  - [x] Database indexes (Migration Version1015)
  - [x] Indexed tables: house_users, room_tasks, completed_tasks, user_stats, availability, task_scopes, task_claims, task_participants

#### UX Improvements
- [x] Loading states
  - [x] Dashboard skeleton loaders (header, health bar, stats, floors)
  - [x] TaskList skeleton loaders (5 animated task items)

#### Testing
- [x] Unit tests (PHP)
  - [x] 300 tests, 858 assertions passing
  - [x] Fixed Combo entity, GameLogicService, MedalService, Scheduling tests
  - [x] Excluded Mapper tests from unit suite (require DB)

**Deliverable**: Optimized, tested app ready for release preparation

---

### Phase 8: Release Preparation
**Status**: In Progress (partially delivered)
**Timeline**: Week 29-32

> **Correction (2026-09):** the app version was `0.1.1` (`0.8.0-alpha.1`
> since 2026-10-17, `0.8.0-alpha.2` since 2026-10-19, `0.8.0-alpha.3` since
> 2026-10-29, `0.8.0-alpha.4` since 2026-11-05, `0.8.0-alpha.5` since
> 2026-11-24, `0.8.0-alpha.6` since 2026-12-19, `0.8.0-alpha.7` since
> 2026-12-20, see the [changelog](../../CHANGELOG.md)) — the historical
> "v1.0.0 release candidate" claim in the old README was wrong and has been
> removed (CS-PLAN-068 D6). Phase 8's *targets* below remain the roadmap;
> they are not current capability.

**Release Direction**:
- `v0.8.x` is the internal alpha phase for personal real-world testing.
- `v0.9.x` is the private beta phase for invited testers and structured feedback. It starts after the three [simplified-core](../concepts/simplified-core.md#delivery) releases are built and tested as alpha versions (operator decision, 2026-11-10).
- `v1.0.0` is the first stable manual-install release.
- Nextcloud App Store submission is intentionally deferred until after stable release quality is proven.

#### Tasks
- [ ] Code Review (Day 1)
  - [ ] P6 & P7 code review
  - [x] PHP coding-standard check (`composer cs:check` — Nextcloud coding standard; part of every release gate)
  - [x] ESLint compliance check (part of every release gate)
  - [ ] Dead code removal
- [ ] Security audit
  - [ ] Input validation review
  - [ ] SQL injection prevention check
  - [ ] XSS prevention check
  - [ ] CSRF token verification
  - [ ] **Nextcloud isolation verification** (app cannot crash server)
- [ ] Internal Testing Phase
  - [ ] Test DB exploration (manual testing)
  - [x] Alpha deployment on the personal Nextcloud server (`0.8.0-alpha.1` 2026-10-17, `0.8.0-alpha.2` 2026-10-19, `0.8.0-alpha.3` 2026-10-29, `0.8.0-alpha.4` 2026-11-05, `0.8.0-alpha.5` 2026-11-24 with the first migration steps on the baseline, `0.8.0-alpha.6` 2026-12-19, `0.8.0-alpha.7` 2026-12-20; [deployment guide](../engineering/deployment.md#first-retained-baseline))
  - [x] Backup strategy verification (operator-confirmed whole-instance recovery procedure, 2026-10-11)
  - [x] Family trial (ran from 2026-10-19 until its close by operator decision on 2026-11-09, last on `0.8.0-alpha.4`; everyday use went on, and its evidence closed on the operator's summary with CS-PLAN-080 on 2026-12-22)
- [ ] Final testing
  - [x] Integration tests with Docker (canonical stack, every release gate)
  - [x] E2E test stabilization (Playwright gate passes on both runtime rows without retries)
  - [x] Manual test checklist ([release test plan](../testing/release-test-plan.md); the alpha execution record is still open)
- [ ] Documentation
  - [x] User guide ([`docs/user-guide.md`](../user-guide.md) and README, 2026-10-18)
  - [ ] API documentation completion
  - [x] Update screenshots (reproducible `npm run docs:screenshots`, 2026-10-18)
  - [ ] Create CHANGELOG.md for v1.0.0
- [ ] Release preparation
  - [ ] Create release notes
  - [ ] Prepare screenshots for app store
  - [ ] Evaluate App Store readiness after `v1.0.0`
  - [ ] Submit to Nextcloud App Store in a later post-`v1.0.0` release if readiness criteria are met
  - [ ] Create GitHub release

**Deliverable**: `v0.8.x` alpha -> `v0.9.x` beta -> `v1.0.0` stable manual-install release

---

## Future Enhancements (Post v1.0)

### v1.1 - Statistics & Insights
- [ ] Advanced statistics dashboard
- [ ] Task completion trends
- [ ] Room cleanliness history
- [ ] User performance analytics
- [ ] Export data (CSV, PDF)

### v1.2 - Notifications
- [ ] Task reminder notifications
- [ ] Overdue task alerts
- [ ] Combo opportunity notifications
- [ ] Medal award notifications
- [ ] Email notifications (optional)
- [ ] Push notifications (mobile)

### v1.3 - Integrations
- [ ] Calendar integration (tasks as events)
- [ ] Home Assistant integration
- [ ] IFTTT/Zapier webhooks
- [ ] Smart home device triggers

### v1.4 - Mobile App
- [ ] Native iOS app
- [ ] Native Android app
- [ ] Offline support
- [ ] Push notifications

### v2.0 - Advanced Features
- [ ] Custom game modes
- [ ] Seasonal events
- [ ] Achievement system
- [ ] Sound effects toggle
- [ ] Theme customization
- [ ] AI-powered task suggestions
- [ ] Voice commands integration

---

## Community Contributions Welcome!

We welcome contributions at any phase. Check [CONTRIBUTING.md](../CONTRIBUTING.md) for guidelines.

### High Priority Areas for Contributors
- Translations (more languages)
- Sound effects
- Testing
- Documentation improvements
- Bug fixes

---

**Last Updated**: 2026-12-22
**Current Phase**: Phase 8 (Release Preparation) — `v0.8` internal alpha,
`0.8.0-alpha.7` deployed on the maintainer's family instance; see the Current
Capability Snapshot at the top for what is shipped versus still open.
