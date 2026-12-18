# House Setup & Cleaning Templates

> How a new ChoreStrike household gets a usable cleaning plan in ~5 minutes,
> and how per-room tasks are added from the template catalog. Implemented in
> CS-PLAN-027.

## 1. Goals

- **First-run onboarding:** a brand-new house (no floors) is greeted by a setup
  wizard that generates floors, rooms, tasks, and assignments in one step.
- **Template-based cleaning plans:** a curated, room-type-based catalog with two
  cleaning levels so households can scale the plan to their “cleaning attitude”.
- **German-first, translatable content:** casual, kid-friendly copy via the
  standard Nextcloud `t()` mechanism.

## 2. Room types as the organizing principle

Templates are scoped to **room types**, not individual rooms. A template lists
the room types it applies to (e.g. *vacuum* → bedroom, living, kids, office,
generic). The v1 room-type set:

| ID | Default name (DE) | Icon | Hosts |
|----|-------------------|------|-------|
| `kitchen` | Küche | Utensils | kitchen tasks |
| `bathroom` | Bad | Bath | bathroom tasks |
| `bedroom` | Schlafzimmer | Bed | bedroom tasks |
| `living` | Wohnzimmer | Sofa | living tasks |
| `kids` | Kinderzimmer | Baby | kids tasks |
| `office` | Büro | Briefcase | office tasks |
| `hallway` | Flur & Treppenhaus | DoorOpen | **floor-wide** tasks (one per floor) |
| `household` | Haushalt & Co. | WashingMachine | **house-wide** tasks (one per house) |
| `basement` | Keller | Package | basement tasks |
| `outdoor` | Garten & Balkon | Trees | outdoor tasks |
| `generic` | Zimmer | Home | minimal generic set |

Room-type definitions live in `lib/Templates/RoomTypes.json` (id, defaultName,
icon, ordered template IDs). Rooms carry a `room_type` column (default
`generic`).

### Topics: templates without a room type

Some chores belong to no room: pets, houseplants, laundry, car and bike
(CS-PLAN-092 WP-C, FEAT-UX-043). They form **topics** (`topics` in the catalog):

| ID | Name (DE) | Templates |
|----|-----------|-----------|
| `pets` | Haustiere | litter box, bowls, beds and blankets, cage, aquarium |
| `plants` | Zimmerpflanzen | watering (also a household template), fertilizing, dusting leaves |
| `laundry` | Wäsche | doing laundry (also a household template), folding, ironing |
| `vehicles` | Auto & Fahrrad | car interior, car wash, bike care |

A topic is **no room type**: no room can have it, so the setup wizard creates
nothing for it. Only *From template* in the task form offers the topics, below
the room types; the member chooses the room the task lives in. A template names
at most one topic (`topic`) and may name room types as well: the two household
templates above appear under *Haushalt & Co.* and under their topic. The garden
is no topic: its templates belong to the room type `outdoor`.

**Floor/house-wide chores need no new scope columns** (decision
[ADR-008](../adr/ADR-008-room-type-template-materialization.md)): floor-wide
chores live in one `hallway` room per floor, house-wide chores in one
`household` room. Materialization stays 100% room-based.

## 3. Cleaning levels

| Key | Label | Semantics |
|-----|-------|-----------|
| `putzteufel` | Putzteufel | All applicable tasks, standard frequencies; includes daily micro-tasks and monthly deep cleans. |
| `putzmuffel` | Putzmuffel | About 70 % of the templates (52 of 74: essentials only), most of them half as often. Daily micro-tasks and most deep cleans are omitted. |

Each template carries per-level scheduling data:
`"levels": { "putzteufel": { frequencyType, frequencyValue, estimatedMinutes },
"putzmuffel": { ... } | null }`. `null` means the task is not part of the
relaxed plan. Putzmuffel therefore produces strictly fewer tasks than
Putzteufel for the same house.

**Putzteufel is a strict superset** (FEAT-UX-043): every template has a
Putzteufel entry, Putzmuffel leaves some out, and a template in both levels
comes in Putzteufel at least as often and takes at least as long. Rhythms are
compared in days (a week 7, a month 30). `TaskTemplateCatalogTest` enforces
this on the shipped catalog, together with: unique IDs, known categories, room
types and topics, a home for every template (room types or a topic), room-type
lists that match the templates, at least one Putzmuffel template in every room
type and topic, and German copy for every catalog text.

## 4. The catalog (v2 schema)

`lib/Templates/TaskTemplates.json` ships 74 leveled templates (English source
text) and the list of topics (`"topics": [{ "id": "pets", "name": "Pets" }, …]`).
A template of a topic carries `"roomTypes": []` and `"topic": "pets"`. A template:

```json
{
  "id": "generic_vacuum",
  "name": "Vacuum the room",
  "description": "Vacuum or sweep the floor.",
  "instructions": "...",
  "category": "cleaning",
  "energyCost": 2,
  "priority": 2,
  "roomTypes": ["generic"],
  "levels": {
    "putzteufel": { "frequencyType": "weekly", "frequencyValue": 1, "estimatedMinutes": 15 },
    "putzmuffel": { "frequencyType": "weekly", "frequencyValue": 2, "estimatedMinutes": 12 }
  },
  "tags": ["weekly", "vacuum", "floor"]
}
```

### Localization (i18n)
Catalog strings are **English source text** in the JSON; `TemplateService`
resolves them at runtime via `IL10N::t()`. German translations live in
`l10n/de.json` and are complete and casual/kid-friendly; English works via the
source-text fallback. The `.pot` is regenerated as an explicit step. There is
no static `t()` call inside the data files — the process is documented here and
in [i18n-and-content-policy.md](i18n-and-content-policy.md).

## 5. Backend

- **`TemplateService`** — `getCatalog()` (levels, room types, topics,
  templates), `getTopics()`, `getTemplatesForRoomType()` (a
  template matches when any of its `roomTypes[]` equals the requested type; a
  topic is no room type and matches none),
  `materializeTemplate(templateId, level, overrides)`
  (returns a Task-ready payload; whitelisted overrides only). Localization via
  `t()`.
- **`HouseSetupService`** — validates the wizard payload (house name,
  1–6 floors, 1–12 rooms/floor, valid room types, assignees must be members)
  and creates floors → rooms (with `room_type`) → tasks (one Task per
  template and room, D-091-88: a template is materialized once, but every room
  gets a definition of its own, so an edit in one room never changes another
  room's task) → `RoomTask` links with per-room assignees, all in a single DB
  transaction. Auto-creates the
  toggleable `household` and per-floor `hallway` rooms. Bulk materialization
  never swallows failures (BUG-TEMPLATE-001): every skipped template is logged
  with its id and reported in the result.
  **Atomic setup contract (CS-PLAN-062):** inside the transaction the service
  first locks the house row (`HouseMapper::findForUpdate` — first lock of the
  documented order), rechecks the first-run gate via
  `FloorMapper::countByHouseId` (a raced second apply gets
  `ConflictException` → `409 HOUSE_ALREADY_SET_UP`), revalidates every
  distinct assignee membership at the transaction boundary (a membership
  removed after the pre-check fails the apply with 400 and zero writes), and
  writes the optional `houseName` (trimmed, length-validated; absent/blank
  keeps the current name) to the locked house row. Any failure rolls back
  every write of the run; the response echoes the effective `houseName`.
- **`SetupController`** — `GET /api/v1/setup/catalog` and
  `POST /api/v1/setup/apply` (`@NoAdminRequired`, `ensureHouseMember`,
  owner gate in the service since WP2). The controller performs no first-run
  pre-check of its own — the gate lives inside the service transaction
  (single gate owner); it only maps `ConflictException` to the unchanged
  `409 HOUSE_ALREADY_SET_UP` envelope.
- **Templates after setup** (CS-PLAN-091 WP-B6, FEAT-UX-043) — there is no
  template endpoint of its own any more: the one task form reads
  `GET /api/v1/setup/catalog`, fills a template into its fields and saves
  through the ordinary creation aggregate `POST /api/v1/room-tasks`. Whatever
  is saved is a task of its own; `POST /room-tasks/from-template` is pruned.

## 6. Frontend

- **Setup wizard** (`src/components/Setup/SetupWizard.vue`, `src/store/setup.js`):
  4 steps — *Quick Start* (house name, home type, floors, basement,
  rooms/floor, level) → *Room List* (editable name, room type, person;
  household/hallway toggles) → *Preview* → apply → **Invite Family**
  (CS-PLAN-038): optional email list (add/remove rows) inviting existing
  Nextcloud accounts as members; skippable and non-blocking. Today
  opens the wizard automatically on a first-run house (no floors) for the
  owner; "Start empty" skips it. A manual entry point (*Set up your home* on
  Today and under *Floors & Rooms* in the Settings) stays available while the
  house has no floors (CS-PLAN-090 D-090-12).
  CS-PLAN-062 behavior: the house name travels in the apply payload (no
  separate rename request); step 4 renders the apply result (confirmed house
  name, created floors/rooms/tasks, skipped templates with catalog labels);
  invitations report a per-recipient status row (`{name} joined the house` /
  the localized failure reason) instead of a count toast — the step stays
  open so statuses stay visible and failing rows remain editable for retry;
  a raced `409` renders a recoverable "already set up — continue to the app"
  state, validation 400s keep the user on the preview step with all input
  preserved. The overlay is a labeled modal dialog (`role="dialog"`,
  `aria-modal`) with a focus trap, Esc closes (the backdrop no longer
  discards input), `aria-current` on the step list, and ≥ 44 px touch
  targets with accessible names on all controls.
  **Empty-house E2E profile (WP3 exit gate):** the `emptyhouse` test profile
  (reset only, family NC accounts reused) drives
  `tests/e2e/setup-wizard-journey.spec.ts` — bootstrap → owner → wizard
  through the UI → persisted structure → invite → invited member view, plus
  a raced-409/invalid-assignee zero-write proof (serial DB pool).
- **From template in the one form** (`src/components/Tasks/TaskTemplateFill.vue`,
  CS-PLAN-091 WP-B6): *From template* in `TaskForm` lists the catalog
  templates of a room type — the chosen room's type first, any other type
  selectable, the household's templates under every type — or of a topic,
  which stands alone, with their rhythm and energy. The **level switch**
  (CS-PLAN-092 WP-C) decides which templates are offered and how often each
  one comes: Putzteufel offers all of them, Putzmuffel its part with its own
  rhythm. It starts in Putzteufel, the wizard's default: the level a household
  chose in its setup is not stored, so the browser keeps the level a member
  chose last (`localStorage`, `chorestrike:template-level`) and falls back to
  Putzteufel when it holds none or an unknown one. A choice only fills the
  form's name, rhythm, energy, priority, category, description and
  instructions; everything stays editable and the save is the ordinary
  create (see [`task-model-and-sync.md`](task-model-and-sync.md) §Creation
  Model).
- **Essential onboarding help (WP8, CS-PLAN-079)**: the wizard's invite
  step carries the contextual "Accounts and roles" explanation (shared
  help modal) — every person, including a child, needs their own existing
  Nextcloud account; a shared device uses separate sign-ins. The optional
  reward catalog is administered by owners in Settings → Rewards, never
  in the wizard.

## 7. Authorization

- Wizard `apply` and `catalog` require house membership (`ensureHouseMember`,
  designated bootstrap endpoints, ADR-010); `apply` is additionally
  owner-gated in `HouseSetupService` (`requireHouseOwner`, WP2 §3.4).
- A task filled from a template is created through `POST /room-tasks`, which
  validates room ownership server-side (a cross-house `roomId` → `404` before
  any write) and rejects a non-member assignee.
- **Member management** (CS-PLAN-038): invite/role-change/remove are
  owner-gated (`requireHouseOwner`) in the backend; the Settings Members
  section mirrors the gate via `userStore.isHouseOwner`. The wizard invite step
  also runs post-apply for the (first-run) owner. Self-role changes and last-owner
  demotion are rejected by `HouseService`, with API regression coverage in
  `RoleGuardApiTest`; the disabled UI control mirrors these backend guards.

Family membership uses existing Nextcloud accounts, including children; the app
does not create local child profiles or offer a shared-device profile switcher.
The wizard's invite step creates members; a child role is selected through
Settings member management. Account provisioning and sign-in must therefore be
part of a family's onboarding instructions, not assumed to happen in the wizard.

## 8. Legacy removal (decision D7)

The pre-CS-027 codebase had two dead template systems: a JSON
`TemplateController` (`/api/v1/templates/*`) and a DB-backed `is_template`
mechanism (`/api/v1/tasks/templates`, `createDefaultTemplates`). Both were
**removed** (pre-release, no backward-compat requirement — project-rules §1):
the `is_template` column/entity field, the `TaskMapper::findTemplates`/
`createFromTemplate`, the `TaskService` template methods, the
`TaskController` template endpoints, and the `TemplateController` (archived).
Their room-type filtering is generalized and relocated into the
`SetupController` catalog. The misnamed `TemplateSelector.vue` (a
recurrence-preset picker) was renamed `RecurrencePresetSelector.vue`; it went
with the one form's rhythm field (CS-PLAN-091 WP-B6), as did the per-room
picker and its from-template endpoint.

## 9. Icons and colours of floors and rooms

Every floor and room has an icon on a small coloured tile (FEAT-UX-055, CS-PLAN-092 WP-S).
The tile helps to find a place at a glance; the name always stays next to it, so a colour
is never the only thing that tells two places apart, and assistive technology reads the
name and skips the tile.

### The catalog

A stored icon or colour is a **key of a fixed catalog**, never a colour value or a free
text: 33 icons from the bundled Fluent set and 12 colours (`red`, `orange`, `yellow`,
`lime`, `green`, `teal`, `sky`, `blue`, `indigo`, `purple`, `pink`, `grey`). The
server holds the lists in `AppearanceCatalog` and the client in
`src/utils/appearance.js`; a test keeps them equal. The catalog holds every icon of the
room types (section 2) and `Home`, so what the setup stores is always a key of it.

A colour key stands for two pairs of values, one for the light and one for the dark theme:
the tile and the icon on it (`--cs-place-<key>-bg` and `--cs-place-<key>-fg` in
`src/styles/tokens.css`). The pairs come from one lightness and chroma per role and
theme, so the twelve read as one family; the icon stands at 6.6:1 or more on its tile in
both themes, and a test pins 4.5:1.

### What a place shows without a choice

| | Icon | Colour |
|---|---|---|
| **Floor** | the building | by its position in the order of the floors: blue, orange, green, purple, teal, pink, yellow, red, indigo, lime, sky, then again from the start |
| **Room** | the stored one; the setup stores the icon of the room type, a room added by hand gets the house | the colour its floor shows, chosen or automatic |

*Automatic* is worked out on the client and stored nowhere: the three columns of the
schema step (`floors.icon`, `floors.color`, `rooms.color`) are empty until someone
chooses, and a household that existed before shows the table above without any change
to its data. Because the automatic colour follows the position, moving a floor moves its
automatic colour with the place in the order; a chosen colour stays. Grey is never given
automatically. A room's icon from before the catalog that it does not hold shows the
icon of the room type and stays stored as it is.

### Choosing

The owner chooses in **Settings → Household → Floors & Rooms**: editing a floor or a room
opens one dialog with the name, the icons and the colours. Each colour is shown as the
tile the place would get, *Automatic* says what it gives (for a room: the colour of its
floor), and both choices are groups of radio buttons, so the arrow keys move within a
group and every choice has a name. Only what changed is sent. Icon and colour belong to
the structure of the household, which the owner keeps (section 7, ADR-006); members see
them and do not change them.

### Where they show

- the task list by room: the heading of a floor and every room;
- the place of a task row, on *Today* and in every list (the room's tile);
- the room choice of the task form and of the list's quick filter, also on its button
  once a room or floor is chosen;
- the floors and rooms in the settings and the edit dialog.

The choice of the cleanliness chart stays a plain list.

### Rules of the API

`icon` and `color` are optional on creating and updating a floor or room and in the
floors and rooms of the setup. A value the catalog does not hold is refused with
`400 VALIDATION_ERROR` before anything is written. On an update a field that is left out
stays as it is and the empty text sets *automatic*; a room always has an icon, so its
empty icon is refused. Details: [API reference](../api/README.md#floors).
