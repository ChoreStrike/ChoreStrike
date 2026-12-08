# Code Review Record — 2026-12-08

## Standard A - CS-PLAN-092 Due Day and Derived Cleanliness

**Outcome:** `PASS-WITH-FIXES`. The plan moves `new/ → active/`.

### Scope and capture

- Tier: Standard A, one plan:
  `docs/plans/new/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md` with its backlog items
  (FEAT-UX-072 and TECH-RUNTIME-004 new; FEAT-UX-043, -055, -058, -071, BUG-I18N-002,
  BUG-API-002, BUG-UX-018, BUG-SEC-004, CR-SVC-69, TECH-DEPS-001, RELEASE-002),
  `ACTIVE_TASKS.md` and the plans index.
- Base HEAD `175494e4` on branch `feat/alpha6-round` in its pinned worktree, equal to the local
  `master`; the draft (intent-to-add) and three tracking files uncommitted (fingerprint
  `00bf9cf3`).
- Checked against the code: `SuggestionPlanner` (placement and overload), the cycle block of
  `WindowService`, `windowLabels.js`, `TaskRow.vue` and `taskDisplay.js`, `Room::jsonSerialize()`
  and its callers in `RoomTaskController`, `rooms.js` `reconcileRoom()`,
  `HouseService::getHouseStats()` and `resetHouse()`, `DangerZoneSettings.vue`, the `Cycle`
  entity, `CompletionReadModel`, `scripts/test-runtime.js` against the AIO v15.2.0 sources, and
  the `runtime-check` workflow and its recent runs.

### Findings

| ID | Severity | Area | Issue | Resolution |
|---|---|---|---|---|
| A1 | medium | WP-B | Every room payload comes from `Room::jsonSerialize()` with the stored value, and the completion and undo aggregates replace the cached room as-is, so a completion would overwrite the derived value | One room serialization carries the derived value; a contract test over every route that returns a room; a risk row |
| A2 | medium | WP-R | Resolving AIO's floating tags "from the published images" assumed every release maps to an image tag | Two resolution paths, the second at the precision the release pins with the operator's read-only report; anything else fails closed |
| A3 | medium | WP-A | The order of preferred days and the due-day bound was open | The due-day bound ranks above preferred days; tested |
| A4 | medium | WP-B | Removing the reset touches seven test files and the replay of retained `reset` journal events | Listed in §4; the replay keeps handling retained events; the concurrency test builds one as a fixture |
| A5 | low | WP-B | Two copies of the clean threshold (backend statistics, unused store getters) | One backend constant; the unused getters go; the value asked as Q-092-07 |
| A6 | low | WP-B | The history read model keeps `cleanlinessChange` (energy × 10), which no client shows | It goes; the API reference records it |
| A7 | low | WP-D | Category figures could reveal private tasks; the due day of a closed cycle was undefined | Figures count only what the viewer may see; the due day is the midpoint of the stored window |
| A8 | low | WP-A | A buffer class in `dueClass()` reaches the task list's grouping and filters | Their specs join §4 |
| A9 | low | §2 | The tier of the interim reviews was not named | The tier follows the review skill: Full for WP-A, WP-B and WP-E at least |
| A10 | low | §8 | No criterion for the operator's GUI acceptance, and Q-092-06/07 missing | Added |
| A11 | low | P-092-05, P-092-06 | Two product choices were proposed without the operator | Asked and answered as Q-092-06 and Q-092-07 |
| A12 | low | §5 | The manifest missed `Room.php`, `RoomTaskController`, `CompletionReadModel`, `TestDataService`, the house store and the reset tests | Added |

No open finding; nothing routed to the backlog.

### Decisions

Q-092-01 to Q-092-05 (asked with the draft) and Q-092-06, Q-092-07 (asked in this review), each
the recommended option (operator, 2026-12-08), recorded in the plan; P-092-01 to P-092-07
accepted.

### Gates

Docs-only change: `backlog:check` (including its link check of the scoped files),
`docs:encoding`, `agents:check`, `docsDrift.spec.js` and `repo-metadata.spec.js`,
`git diff --check` and LF endings.

### Transition

`new/ → active/`; owning items *In Progress*; one scoped review commit on `feat/alpha6-round`.
No implementation, merge or push yet.
