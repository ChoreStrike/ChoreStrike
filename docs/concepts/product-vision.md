# Product Vision

## Mission

ChoreStrike helps families and shared homes get necessary, often tedious chores
done with less organizing and reminding. Planning is the product; playful
recognition supports it rather than becoming another obligation.

The intended experience is a cleaning companion with explicit household
planning: agree who does what and when, see a manageable list, complete the
work, and recognize reliable participation. Sweepy is a product reference,
not a feature-parity commitment.

## Product Direction (2026-09-16)

- Family-first: useful to children and adults, including mixed abilities,
  alternating presence days, and households with little spare time.
- Keep chosen days or a self-defined recurrence rhythm. Daily chores are
  supported, but daily activity is never a requirement for every member.
- Reward reliability, not app visits, speed of tapping, or doing unnecessary
  extra chores to protect a counter.
- Be calm: no guilt-based streak threats or repeated engagement prompts.
  An empty planned day should feel complete, not like lost progress.
- Free, open-source Nextcloud app (MIT), without a paid planning tier.
  This is not a promise of free Nextcloud hosting or a standalone mobile app.

The agreed planning, rhythm, reminder and reward contracts are implemented
through WP0-WP8. WP9 verified them; its technical gates passed, and the family
evidence closed on 2026-12-22 on the operator's summary
([CS-PLAN-080](../plans/done/cs-plan-080-wp9-cross-db-and-family-evidence.md)).
See the current-state distinction below and the
[program plan](../plans/done/cs-plan-070-family-rhythm-and-reward-clarification.md).

## Design Principles

1. Motivation over punishment.
2. Cooperative progress over individual pressure.
3. Fairness over raw output.
4. Practical utility first, playful layer second.
5. Mobile-friendly, low-friction use inside Nextcloud; external task sync is not shipped.
6. **Simplicity for all ages**: The interface must be intuitive and accessible for children, seniors, and everyone in between. No complex workflows, minimal steps to complete tasks, clear visual feedback.

## Core Product Outcomes

- Households agree recurring chores, responsibilities and realistic due windows.
- Every member gets a manageable share based on capacity and availability.
- Planning clearly distinguishes a fixed weekday from an interval after completion.
- Progress recognizes keeping that agreement, with neutral recovery after illness,
  absence, overload or a missed task.
- Useful work and optional rewards remain separate: the app still helps a family
  that does not want coins, rankings or minigames.

## Non-Goals

- No punitive mechanics or hard failure states.
- No dependency on external SaaS services.
- No mandatory competitive gameplay.
- No daily-login obligation, purchased streak protection, or paid advantages.
- No requirement to use a reward shop to benefit from planning.

## Terminology Baseline

- Use "energy" as the effort unit.
- Avoid military resource terms for rewards (for example, avoid "ammo").
- Use "Coins" as the reward currency name.

## Current Implementation Versus Target

| Area | Current behavior | Remaining product gap |
|---|---|---|
| Planning | Fixed and interval recurrence, concrete occurrences, agreed amendments/handovers, pauses and whole-day capacity checks support owner preview/apply, Calendar and Today. | Validate comprehension and organizing effort in everyday family use. |
| Family use | Nextcloud-account membership, owner/member/child roles, Today as the landing page of every role, child limits and shared-device state reset are implemented. | Real-instance onboarding and voluntary adult/child evidence remain pending. |
| Streaks | On-time planned-day fulfillment with neutral free days and recognized dated pauses; catch-up does not rewrite a miss as on-time work. | Confirm that participants understand pending, confirmed and neutral states. |
| Rewards | Effort-only Coins, exact work shares, rhythm medals/titles, weekly goal and optional catalog/request lifecycle are implemented. The arcade (five household games, opened by finished chores) has scores only, without Coins or boosts. | Validate optional-feature comprehension and perceived pressure through WP9. |
| Calm UX | Quiet completion feedback, personal opt-ins/quiet hours, at most one daily digest and voluntary ranking; reduced motion overrides animation. | Demonstrate unaided opt-out and collect anonymous family feedback. |
| Completion | ChoreStrike UI and authenticated app API. | No Tasks/CalDAV client synchronization; the former stub was removed. |

## Existing Baseline, Not a New Reward Decision

- Coins is the currency name. Contribution and spendable Coins are separate;
  actual work shares determine credit, without personal or role multipliers.
- On 2026-09-17 the user chose planned-day streaks, neutral dated pauses instead
  of freezes, effort-based Coins without multipliers, retained recognition and an
  optional family reward catalog. The arcade is separate from the family economy.
  These contracts are now implemented; see the concept's dated decisions and
  the program plan for delivery evidence and the remaining human gate.
- The approved default experience is planning-first: tasks/next appointments,
  small positive progress feedback, optional arcade/catalog, sound initially off
  and controllable animation. Rankings are initially off and include only
  voluntary participants, including a child's right to decline/leave. Shared
  activity history and private-task visibility remain separate contracts.
- C5 now specifies one landing page for all ages (Today), quiet feedback without default
  sound (the celebration animation is on by default since CS-PLAN-090),
  personal cross-device opt-ins, one optional shared daily digest,
  prospective voluntary plan-fulfillment rankings and a required comprehension test
  plus two-week family trial. See the [UI/evidence contract](ui-use-cases.md#approved-calm-ux-and-evidence-c5-2026-09-17)
  and [delivery contract](task-model-and-sync.md#approved-delivery-contract-c5-2026-09-17).
  Technical delivery does not establish comprehension or everyday-use evidence.
- [Gamification and rewards](gamification-and-rewards.md) separates current
  mechanics from proposed options. [Task model](task-model-and-sync.md) and
  [energy and balancing](energy-and-balancing.md) describe the existing foundation.
