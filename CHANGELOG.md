# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

- **App metadata matches Nextcloud's schema:** `appinfo/info.xml` loses the element
  `default_language`, which Nextcloud never read, and lists the others in the order
  Nextcloud expects. Nothing changes for the household: the language still follows
  each member's setting, the browser and the server's default.

## [0.8.0-alpha.7] - 2026-12-20

### Background Jobs

Deployed on 2026-12-20 as an app update on the retained baseline; the data
change matched the expectation exactly, and both background jobs run.

One fix, shipped on its own: the app's background jobs run for the first time.
Nothing else changes for the household, no migration step runs, and the 34
applied migrations stay unchanged. The app metadata moves from `0.8.0-alpha.6`
to `0.8.0-alpha.7`, and that update registers the jobs.

- **Qualification:** gates run on the latest upstream Nextcloud (35.0.4) and on
  the Nextcloud of the current AIO release v15.3.2 (35.0.4 with PHP 8.4.29,
  Redis for sessions, cache and locking).

#### Fixed after 0.8.0-alpha.6

- **The background jobs run:** up to `0.8.0-alpha.6` Nextcloud never registered
  them, because the app's metadata named them in an element Nextcloud does not
  read. So no daily digest was sent, sleeping tasks did not wake on their day,
  missed rounds were recorded only when somebody touched the task, and the
  cleanliness history stayed empty; it starts with this fix instead of the update
  to `0.8.0-alpha.6`. **Expect changed figures after the update:** the first run
  records the missed rounds since `0.8.0-alpha.5`, so streaks, weekly goals and
  weekly medals of those weeks can drop. Coins stay as they are. Wake a sleeping
  task whose day has passed by hand before the update; otherwise the rounds it
  slept through since that day count as missed.

## [0.8.0-alpha.6] - 2026-12-19

### Due Day, Derived Cleanliness and Everyday Polish

Deployed on 2026-12-19 as an app update on the retained baseline; the data
change matched the expectation exactly. The background jobs did not run on this
version either; what depends on them starts with the next one.

The answer to the first weeks of everyday use of `0.8.0-alpha.5`: every task
names the day it is due and treats the days after it as a buffer, the
cleanliness of a room follows from its tasks instead of a stored number, and
Insights shows how both develop. The app metadata moves from `0.8.0-alpha.5` to
`0.8.0-alpha.6` so the update is detected. Three migration steps run: `1039`
adds the table of the daily cleanliness, the icon and colour columns of floors
and rooms and two indexes; `1040` forgets the old check values of repeated
commands; `1041` adds a column to the wallets that remembers ended
memberships. Nothing is deleted, no completion, Coin or streak is rewritten, and
the 31 applied migrations stay unchanged.

- **Qualification:** gates run on the latest upstream Nextcloud (35.0.4) and on
  the Nextcloud of the current AIO release v15.3.2 (35.0.4 with PHP 8.4.29,
  Redis for sessions, cache and locking).

#### What is due, and how clean it is

- **The due day is the target:** *Today*, the task list, the calendar and the
  task form name the day a task is due (*Due Wed*, *Due today*). The flex days
  after it are a buffer in a warm colour (*Buffer until Fri*, then *Last day*);
  red stays for a task whose buffer is over. Work in the buffer still counts as
  on time. Contract: [ADR-023](docs/adr/ADR-023-due-day-as-the-target.md).
- **The suggestion aims at the due day:** it fills the days up to the due day
  first, your preferred days before the others, and uses the buffer only when
  nothing before fits. *Today* lists tasks in their buffer first, then those due
  today, then those due later.
- **Cleanliness follows from the tasks:** a task counts 100 % on the day it is
  done, 50 % on its next due day and 0 % on the due day after that. A room is the
  average of its tasks by priority, a floor and the house the average of their
  rooms. **Expect lower numbers than before:** a task that is always done on its
  due day averages about 75 %, and a room counts as clean from 50 %. Private,
  sleeping, bonus and one-time tasks do not count, and a room without other
  tasks shows no percentage. Contract:
  [ADR-024](docs/adr/ADR-024-derived-cleanliness.md).
- **The house reset is gone,** with the *Danger Zone* in the settings: nothing
  is stored that it could reset.

#### Insights

- **Cleanliness over time:** a line for the last 4 or 12 weeks, for the house, a
  floor or a room, also as a table. The history starts on the day of the update;
  earlier days stay empty, and a past day no longer changes.
- **Regularity:** which tasks get done by their due day, in the buffer, late or
  not at all, per task and per category, for the last 4 or 12 weeks. It compares
  tasks, never people, and leaves out the private tasks of others.
- **Ranking over a longer period:** the current week or the last 4 or 12 weeks.
  Each person counts only from the Monday their participation began, never
  before it; participation itself does not change.

#### Everyday use

- **More templates, by topic and level:** the catalog grows from 48 to 74
  templates. *From template* also offers pets, houseplants, laundry, and car and
  bike, and switches between *Putzteufel* (everything) and *Putzmuffel* (the
  essentials).
- **Icons and colours for floors and rooms:** in the task list, in front of the
  place of every task and where you choose a room. Each place gets a colour by
  itself; owners choose another icon or colour under *Settings → Household →
  Floors & Rooms*.
- **Put several tasks to sleep at once:** *Select tasks* in the task list, then
  *Sleep until…* or *Wake up*, for example before a holiday. The result says how
  many could not be changed, and those stay selected.
- **Print the week:** *Print* in the calendar puts the week on paper without
  navigation and buttons, dark on white.
- **Leave the household:** adults and owners leave on their own under
  *Settings*, after a confirmation. Their completed work and their Coins stay in
  the household's records. The last owner first makes someone else an owner; a
  child is removed by an owner.

#### Fixed after 0.8.0-alpha.5

- **Names show as written:** a name such as *Mom's room* or *Bath & WC* no longer
  appears with codes like `&#39;` or `&amp;` in it.
- **Members with a space or an apostrophe in their Nextcloud user ID** can be
  edited by an owner: their planning, their coin factor and their arcade
  progress.
- **Two rare corrections of fixed days hold:** a round that an undo leaves behind
  later work is recorded as missed once its window is over, and a reopened round
  takes its postponement back. The first background run after the update also
  records the rounds that earlier undos left behind; the streak and the weekly
  goal of those weeks follow, Coins do not.
- **Lists and figures stay current:** a task created while a list reloads no
  longer drops out of it, one created in the second of the day's first
  suggestion joins *Today*, and an undo in Insights rereads every figure.
- **Participation in the ranking starts on the household's Monday,** where it was
  stored as the Sunday before in time zones east of UTC.
- **Permissions are read again at the last moment:** someone who was removed while
  their own request waited can no longer delete a task, save preferences or tick
  a sub-task with it.

#### Privacy after 0.8.0-alpha.5

- **Erasing an account reaches further:** somebody who left the household earlier
  is now removed from everything they had caused there, and the check values
  that recognise a repeated command no longer allow a guess at a user ID. The
  update forgets the old check values; a command sent before the update and
  repeated after it is refused once instead of confirmed.
- ***Last cleaned* keeps private work private:** a room's date follows only tasks
  the whole household may see.

#### Changed after 0.8.0-alpha.5

- **Compatible dependency updates:** the bundled `dompurify` moves to 3.5.1 and
  `vue` to 3.5.46; `cross-spawn`, `ws`, `terser`, `semver` and
  `http-proxy-middleware` close their advisories in the build and test tooling.
  Major updates stay open as TECH-DEPS-001.

## [0.8.0-alpha.5] - 2026-11-24

### Simplified Core, Releases A, B and C

Deployed on 2026-11-24 as an app update on the retained baseline, the first
that runs migration steps; the data change matched the expectation exactly.
Three releases that answer the family trial, shipped as one version: Release A
shows each thing once, lets everyone enter an absence without a request and
makes finishing a task easier to notice; Release B derives what is due from
each task's rhythm and last completion and lets every member act without
asking; Release C suggests a day for every task instead of an applied weekly
plan. The app metadata moves from `0.8.0-alpha.4` to `0.8.0-alpha.5` so the
update is detected, and the app now requires Nextcloud 35. Five migration
steps run, the first on the retained baseline: `1034` switches the animation
on (Release A); `1035` and `1037` add columns and the tables of closed rounds,
their sub-task progress and bonus days; `1036` fills only those new columns
for the cutover; `1038` adds the table of the daily suggestion. Nothing is
deleted, and the 26 applied migrations stay unchanged. The three sections after
this one ship with it.

- **Qualification:** gates run on the latest upstream Nextcloud (35.0.3) and on
  the Nextcloud of the current AIO release v15.1.1 (35.0.3 with PHP 8.4.28,
  Redis for sessions, cache and locking).

#### Release A — one place for everything (qualified 2026-11-15)

- **Today replaces My Day and the Dashboard:** one landing page for every
  role. A status line shows your own work for the day against your energy, the
  weekly goal, your streak and your Coins. Overdue work comes first in its own
  block, then today's work, then *Also possible today* behind one line. The
  Dashboard tiles, the room cards and *Next appointments* are gone; upcoming
  work is in the calendar and house health in Insights.
- **Tasks by due date, by room or by person:** a switch in Tasks. By room,
  floors are headings and each room opens to its tasks, with its open and
  overdue counts, its cleanliness and *Last cleaned*; *New* in a room heading
  adds a task to that room. By due date lists missed work first. The room page
  is gone.
- **Eight navigation entries:** Today, Tasks, Calendar, Insights, Absence,
  Rewards, Arcade and Settings, then Help. The ranking is a section of
  Insights, and *My Requests* opens from Rewards and from the personal
  settings. Old addresses of the Dashboard, a room page and the leaderboard
  lead to their new place.
- **Settings in two areas:** *Personal* and *Household*, each with categories
  that start closed. Your own days and energy are under *Planning*. Members
  who are not owners see the personal area only.
- **Absence without a request:** everyone, children included, enters an
  absence for themselves, and it counts at once. No reason is asked or shown.
  Everyone sees all entries; you delete your own and an owner deletes any, as
  long as it has not ended. Deleting frees the days from the next day, and what
  the absence already excused stays excused. A request from before the update
  can still be decided or withdrawn. The interface says *Absence* where it
  said *Pause*.
- **Insights at a glance:** four key figures, fairness as one bar per person,
  the ranking, and one line per completed task with the Coins it paid. *Correct
  split* and *Undo* open with a tap on the line.
- **Finishing a task is easier to notice:** the completion animation is on by
  default and sound stays opt-in. The row's check mark pops in, the message
  names the Coins you earned, and a new title is announced. Reduced-motion
  settings still switch animations off.
- **The update switches the animation on for everyone, once:** also for members
  who had switched it off, because a stored "off" cannot be told apart from a
  value nobody chose. Switch it off again under *Settings → Personal →
  Notifications & feedback*. Sound is not touched. This is the migration step
  `1034Date20261111000000`: it changes the animation setting and the version
  of each stored preference row and nothing else.
- **Task categories:** owners add, rename, reorder and delete categories in
  the household settings; *Other* stays. The task list filters by category. A
  task whose category was deleted reads as *Other* until someone saves it.
- **Arcade controls for owners:** the number of finished chores that opens each
  game is a setting, and an owner can reset one person's progress so the games
  unlock anew. Highscores stay.
- **Colour schemes:** each person picks *Standard* or one of five accent
  schemes (Ocean, Forest, Sunset, Berry, Slate) under *Settings → Personal →
  Appearance*. The choice follows them to every device. Backgrounds and text
  stay with Nextcloud's light or dark theme, and a high-contrast theme keeps
  *Standard*.
- **Fixed:** the reward list no longer moves under a tap when the balance
  arrives; the ranking highlights your own row again; the energy value on an
  overdue row is legible in the light theme.
- **Under the hood:** `fast-xml-parser` 5.12.1 closes its advisory, and two
  unused packages are gone. The PHP test suites load on case-sensitive file
  systems, and a CI suite that runs no test now fails.

#### Release B — due windows and trust

What is due follows from each task's rhythm and its last completion; nothing
is agreed, requested or stored ahead. Contract:
[ADR-021](docs/adr/ADR-021-derived-due-windows.md).

- **Due windows instead of appointments:** every task has a window, its next
  day plus and minus its flex days: after completion, on a fixed weekday, on a
  fixed day of the month, or once. The window follows from the last completion
  and is never edited directly; until a task is done for the first time, its
  *First date* sets it. A changed rhythm, flex or energy applies to open work
  at once, and completed work keeps what it recorded. Future dates are no
  longer stored, agreed or handed over, and there are no catch-up dates.
- **One red entry per task:** an overdue task stands on *Today* once, however
  many rounds it missed. On a fixed day it leaves when the next window opens.
- **Early completion:** a task can be done at any time before its window,
  except on the same day as its last completion, and counts as on time. A
  fixed day keeps its day.
- **Postpone:** everyone, children included, moves the window of an opened
  task by half its flex days, up to three times per round; it still counts as
  on time. Tasks without flex days and overdue tasks cannot be postponed.
- **Recording for someone else:** a short tap on *Done* opens *Who did the
  work?*: tick everyone who did it, change their shares if needed, and tick the
  steps that are done. A private task credits only people who may see it.
  Partly ticked steps stay saved for the round.
- **History and corrections:** an opened task lists who did it when. Your own
  latest entry offers *Change date* and *Delete*; owners change and delete
  every entry, and only they change its people. *Insights* lists every
  postponement, changed date, deleted entry and absence between the
  completions.
- **Sleeping tasks:** a task can sleep, for example over the winter, until it
  is woken: on its wake date, with *Wake up*, or by completing it. While
  asleep it is never due, never overdue and not suggested.
- **Bonus tasks:** voluntary tasks that are always available and never
  overdue, in their own section of *Today*. They pay energy and Coins once per
  person and day and count neither for nor against the weekly goal, the streak
  or the ranking. Tasks marked voluntary before the update become bonus tasks.
- **Coin factor and bonus days:** under *Settings → Household → Rewards* an
  owner gives each person a factor of × 1, × 2 or × 3, and starts bonus days,
  one to three days in which everyone's Coins count × 1.5; *Today* shows them.
  Both change Coins only and are frozen with each completion, so an undo takes
  back exactly what was paid.
- **One form and one row:** *New Task*, *New* in a room and *Edit* open the
  same form: name, room, people, energy, how often the task repeats with its
  flex days, and its sub-tasks, plus *From template* and *More*. It shows the
  next window read-only, moves a task to another room with its history, asks
  whether a change to a task several rooms share is for this room or for all,
  and deletes a task. Every task is one row that opens in place, on *Today*
  and in *Tasks*. The details view, the due-date and *Last done* editors, the
  handover of a single date, *Restart* and the bulk assignment are gone. The
  task list also filters by people and by floor or room.
- **Capacity never refuses:** a full day no longer blocks an assignment, a
  date or a new task; Release C shows overload instead.
- **Streaks and the weekly goal follow the windows:** a round is classified
  once, when it is done, and counts in the week its window ends; a window that
  lies entirely inside your absence never counts against you, and work you do
  in it still counts.
  Current and longest streaks and every claimed weekly goal stay as they were
  before the update.

#### Release C — a suggestion instead of a plan

Nobody plans and applies a week any more: ChoreStrike suggests, and
recalculates when something changes. Contract:
[ADR-022](docs/adr/ADR-022-live-suggestion.md).

- **Suggested for today:** *Today* shows what is suggested to you for today,
  where it showed what was due, and each task says how long its window stays
  open. Every task gets a day inside its window: one of your preferred days
  first, else the day you have the most energy left. An unassigned task is
  suggested to one person, a task with several people to all of them on the
  same day. What was suggested for today stays on today's list, so it does not
  jump during the day; a task created during the day joins it when its window
  includes today.
- **Preferred days:** a star next to a day under *Settings → Planning*. Owners
  set every member's days, energy and preferred days under *Settings →
  Household → Planning of the members*. A child's daily task limit still
  limits what *Today* suggests to that child.
- **The calendar shows the suggestion:** the week is a list of days, for the
  next 14 days with the suggestion and each day's suggested energy against the
  energy you have. A task that fits no day of its window is marked *does not
  fit*, and an overfull day is highlighted. Further ahead the calendar shows
  when work is due, and past days show what was done; *Month* shows the grid.
- **The weekly plan is gone:** with it its preview and apply and the overload
  warning before applying. An old link to it opens the calendar.
- **The daily summary** counts the work suggested to you for today and your
  overdue tasks; the lines about agreements are gone.
- **Help:** the glossary explains the suggestion, postponing, sleeping and
  bonus tasks, the coin factor and bonus days.

### Fixed after 0.8.0-alpha.4

- **A changed energy applies at once:** it now reaches everything still open,
  overdue and one-time tasks included, and the task list shows it without a
  reload. Before, open tasks kept showing and paying the old value until they
  were done, and a one-time task never took the new one. Completed work keeps
  its value. With the due windows of Release B, open work takes its energy from
  the task itself, so a task changed before the update shows the new value at
  once.
- **A one-time task stays done:** one edited before it was completed stayed
  active and came back with the next job pass, ready to pay again. Editing a
  task shared by several rooms no longer adds work to a room that has finished.
- **Completing after someone else's edit recovers:** the conflict now rereads
  the list, so the next attempt works without reloading the page.
- **The second digest switch says what it delivers:** it is called *Daily
  household updates*, where it said weekly, and its hint says that both
  switches feed the one daily summary.
- **The German daily summary counts in German:** with more than one task or
  household update it said *planned tasks* and *household updates* in
  English; the plural forms are translated now.
- **The fairness table counts what was recorded:** it adds up each person's
  frozen share of valid work. An energy edit no longer changes past work,
  shared work no longer counts in full for the person who completed it, and
  undone work no longer counts.
- **Overdue task descriptions are readable:** their muted text reached only
  3.5:1 on the overdue background and now uses the main text color. The contrast
  test did not see it, because it measured views before their data had loaded.
- **Day ranges are right on SQLite:** there the daily summary missed the day's
  planned tasks and agreed catch-up work, a week left out its Sunday for the
  weekly goal and the ranking, streaks could count a day twice, and early work
  on an interval task could remove a pending task of the day before its
  successor. SQLite stores these dates with a time of day, and the comparisons
  now hold for either form. PostgreSQL and MySQL/MariaDB were not affected;
  stored data stays as it is.

### Security after 0.8.0-alpha.4

- **Sanitizer update:** the bundled `dompurify` moves to 3.4.17 and closes three
  advisories. The bundled callers use default options and no hooks, so the
  affected options were not reached. `follow-redirects`, `fast-uri`, `qs` and
  `body-parser` take their patches in the same lockfile update.
- **Erasing an account removes it completely:** erasing the account of someone
  who left the household also removes their links in stored appointments,
  their own absences, the snapshots that named them and the places that still
  held their Nextcloud user ID: the creator of a task, the names of a takeover,
  who assigned a task and the consent records of the old weekly plan. An
  account created again under the same ID starts without the erased person's
  private tasks.

### Changed after 0.8.0-alpha.4

- **Compatible dependency updates:** `vue` 3.5.44, `@nextcloud/auth` 2.6,
  `@nextcloud/axios` 2.6, `@nextcloud/router` 3.2 and the build and test tooling
  within their major versions. Major updates stay open as TECH-DEPS-001.
- **Building needs Node.js 24.15:** the updated test tooling requires it, so
  the minimum for building from source rises from 24.14 to 24.15 within 24.x.
  The package builder and CI run on exactly that version.

## [0.8.0-alpha.4] - 2026-11-05

### Everyday Fixes

Deployed on 2026-11-05 as an app update on the retained baseline; the family
trial continues on it. The defects and everyday fixes from the second feedback
round of the family trial; the app metadata moves from `0.8.0-alpha.3` to
`0.8.0-alpha.4` so the update is detected. No schema or migration change: the
26 migrations of the retained baseline stay unchanged.

- **Energy is the only effort measure:** one energy stands for about ten
  minutes, and a task takes 1 to 20. The task dialog shows bolts with their
  time; *Longer task* takes a value above 5 and explains the daily budget.
  The filter in Tasks follows. Estimated time leaves the interface; stored
  values stay, as do existing tasks, saved occurrences and earlier payouts.
  Coins stay at ten per energy.
- **One task row:** My Day, Tasks and the room view show a task the same way,
  with floor and room below the title, the energy in its own colour, the flex
  days after the recurrence (*Every 3 days ±2*) and the people. A one-time task
  says so, and a row shows the energy that completing it pays.
- **A child's own tasks stay on My Day:** the daily limit now caps only the
  unassigned tasks offered to a child, never what the child owes. *Next
  appointments* follows the *My tasks* filter.
- **Refused changes explain themselves:** a refused date or assignee change
  answers with its reason instead of an HTTP 500 and shows it in the dialog,
  which also says what was already saved. *Last done* is refused on every
  cadence while an appointment is missed.
- **Floors & Rooms:** a room can be renamed in the list and shows its number of
  tasks. There is one expand mark everywhere, a chevron that turns, and reorder
  controls use arrows.
- **Setup wizard:** floors are numbered correctly, with a choice whether the
  first floor above ground counts as 1st or 2nd. Existing floors stay.
- **Removed:** the form for agreeing a catch-up appointment, Quick clean, the
  separate flex window display and the *Teamwork bonus* label, which promised a
  bonus that no longer exists. A missed chore keeps its date and can still be
  completed; agreed appointments and retained entries keep showing and replaying.
- **Fixed:** the app frame keeps its margins and a long view reaches its end;
  every select shows its whole value; a task repeating every n days no longer
  says *Daily*; the facts of an overdue row stay legible in the dark theme.
- **Quieter logs:** members no longer trigger an owner-only read, and log
  entries carry the app name, so a filter on `chorestrike` finds them.
- **Qualification:** gates run on the latest upstream Nextcloud (35.0.2) and on
  the Nextcloud of the current AIO release v14.4.3 (34.0.5, Redis for sessions,
  cache and locking).

## [0.8.0-alpha.3] - 2026-10-29

### Trial Feedback Round

Deployed on 2026-10-29 as an app update on the retained baseline; the family
trial continues on it. The fixes from the first feedback round of the family
trial; the app metadata moves from `0.8.0-alpha.2` to `0.8.0-alpha.3` so the
update is detected. No schema or migration change: the 26 migrations of the
retained baseline stay unchanged.

- **New tasks keep the context:** *New task* in the Tasks tab takes over the
  active floor, room and person filter; the "mine" and "unassigned" filters
  preselect nobody.
- **Flexible windows fit the rhythm:** a task's flex days are at most half its
  period (four for a weekly task, 15 for a monthly one), and a fixed schedule
  opens at most seven days early. A stored value above the new cap stays valid
  when unrelated fields are edited.
- **Work inside its window:** My Day lists open-window work planned for another
  day under *Also possible today*. Widening a task's flexible window opens its
  already planned occurrences at once, and *Done* before a window opens says
  *Not open yet*.
- **"Last done on" after setup:** an adult can record when a room task was last
  done. An interval task then plans its next occurrence from that day, and the
  room card shows it; the entry is no completion and earns no reward.
- **Unique room names:** creating or renaming a room, also in the setup wizard,
  appends the next free number to a name that already exists.
- **Dialogs keep your input:** a click next to a form dialog no longer closes it
  and its buttons stay in view; Esc, the close button and *Cancel* still close.
- **The real reason for a refusal:** a refused change shows its reason instead
  of "changed in the meantime"; only a truly outdated view still says so.
- **Owners can remove another owner** while at least one owner remains; leaving
  the house yourself is not possible yet.
- **Fixed:** the checklist button in My Day appears only for tasks that have a
  checklist; a direct switch from one room to another reloads the room page;
  clicking a member or weekday chip no longer makes the page jump; bars, tracks
  and icons stay visible in the dark theme.
- **Under the hood:** the toolchain moves to Node 24 / npm 11 with ESLint 10 and
  the current Nextcloud build configuration; expiring old digest entries works
  in bounded batches; applying a weekly plan no longer scans the change list
  per task.
- **Qualification:** gates run on the latest upstream Nextcloud (35.0.2) and on
  the Nextcloud of the current AIO release v14.4.2 (34.0.5, PHP 8.4.27, Redis
  for sessions, cache and locking).

## [0.8.0-alpha.2] - 2026-10-19

### Family-Trial Start

Deployed on 2026-10-19 as an app update on the retained baseline; the family
trial runs on it. The app metadata moves from
`0.8.0-alpha.1` to `0.8.0-alpha.2` so the update is detected. No schema or
migration change: the 26 migrations of the retained baseline are unchanged and
now pinned by a test.

- **Household arcade:** five short games — Spot Sprint, Sock Match, Crumb Snake,
  Tile Breaker and Dust Runner — with a highscore list each. They unlock through
  finished chores (0, 3, 10, 25 and 50; helping counts, undone work does not),
  and the house owner can switch that gate off in the settings. The arcade stays
  optional per member; color, motion and sound follow the personal opt-ins
  (CS-PLAN-086).
- **Overdue means missed:** the calendar marks a day red only when that
  occurrence's window has ended, and a task created, rescheduled, completed,
  undone or re-split inside its open flex window no longer turns red until the
  next list refresh (CR-084-01/03).
- **A reviewed work split is never dropped:** completing a task again while its
  first completion is still being saved is refused with a hint to check the
  work split when the split differs, instead of silently reporting the first
  completion (CR-084-02).
- **Phones:** the Insights fairness table scrolls inside its own box and the
  room page fits the screen; no view scrolls sideways any more (UX-018).

The fixes collected after `0.8.0-alpha.1` below are part of this version.

### Fixed after 0.8.0-alpha.1

- **No log warning on every notification poll:** ChoreStrike rejects other
  apps' notifications with Nextcloud's `UnknownNotificationException` instead
  of a plain `InvalidArgumentException`, which Nextcloud logs as deprecated on
  every poll (and as an error from Nextcloud 39). Reported by the first
  production deployment.
- **New app icon:** the broom mascot of the brand mark replaces the old house
  icon — a white glyph in the Nextcloud header, a dark one in notifications,
  and the color mascot when ChoreStrike is installed as a web app (CS-PLAN-087).
- **Icons load from the real app folder:** the notification icon and the web-app
  manifest no longer point to `/apps/chorestrike/`, which answers 404 where
  apps live under `custom_apps` (AIO). The app's own manifest is now actually
  used — it was never linked before, so a home-screen install got Nextcloud's
  generic manifest.
- **Every navigation entry has an icon** (five had none on Nextcloud 34/35).
- **My Day on phones:** a task's name and details keep the full card width
  above the *Done* and *Checklist* buttons instead of shrinking to a few
  characters per line.
- **Dialogs cover the whole page:** the setup wizard and the app's dialogs
  now lie above Nextcloud's navigation toggle, which used to draw over them.
- **Contact through GitHub only:** questions go to GitHub Discussions,
  security reports to GitHub private vulnerability reporting and conduct
  reports to *Report content*; the project mailbox is no longer published.

## [0.8.0-alpha.1] - 2026-10-17

### Family-Trial Candidate

Deployed on 2026-10-17 and adopted as the first retained baseline. First
version of the `v0.8` alpha stage
([release strategy](docs/release/release-strategy.md)); the app metadata moves
from `0.1.1` to `0.8.0-alpha.1` so a deployed update is detected and phones
load the new scripts. No schema or migration change. The `v0.8.0-alpha.1` tag
follows only after the completed manual alpha record.

- **Completion needs a deliberate press:** *Done* and *Quick clean* complete
  after a 600 ms press-and-hold (pointer, touch or held Enter/Space) with a
  filling ring; a short tap shows a hint and sends nothing. Every completion
  entry point is guarded against double submission. *Claim overdue* keeps its
  confirmation dialog, *Undo* stays one tap.
- **Calmer feedback, diagnosable failures:** a check mark and, on Android, a
  short vibration confirm every completion (confetti and sound stay opt-in;
  reduced motion respected). Failure toasts name the API error code, e.g.
  "Could not complete the task (CONFLICT)".
- **Readable in both themes:** colors follow the Nextcloud light/dark theme
  (not only the device setting); badges and status text meet WCAG AA contrast.
- **Fewer clicks:** every dashboard tile opens its filtered destination, room
  cards are keyboard-operable links, and *All tasks* shows pages of 20 compact
  rows with filters behind a *Filters* toggle; *Completed* loads finished
  tasks on demand.
- **Fixed:** the dashboard's house-health bar shows its fill and icons again,
  with room between the house name and the percentage; Nextcloud's navigation
  toggle no longer covers the start of view headings; a task is overdue only
  after its due day has ended in the house time zone (no red status, claim
  button or takeover record from midnight); an agreed handover is no longer
  recorded as an overdue takeover; claiming an overdue task completes without
  a second dialog; deleted tasks no longer appear in room task lists or
  inflate room statistics; a checklist item could be listed twice after
  adding it.
- **Qualification:** gates run on the latest upstream Nextcloud (35.0.2) and on
  the exact Nextcloud of the operator's AIO release (34.0.4, with Redis for
  sessions, cache and locking like AIO), including phone-sized Chromium and
  WebKit browser projects.

### Repository Migration (2026-10-16)

- Moved the project to the GitHub organization
  [ChoreStrike/ChoreStrike](https://github.com/ChoreStrike/ChoreStrike) from
  the previous Codeberg host, and consolidated the whole history onto one
  contributor identity. Original author and committer dates are preserved and
  the working tree is unchanged (identical `HEAD` tree object).
- **Every commit hash changed.** Earlier qualification evidence names
  pre-migration commits; resolve those through
  [`docs/release/history-migration-2026-10-commit-map.tsv`](docs/release/history-migration-2026-10-commit-map.tsv).
- The `v0.1.0` tag was deleted. It pointed outside the main line, at a disjoint
  pre-rename (`ChoreWars`) prototype root that is not an ancestor of any
  released code. No tags currently exist.
- CI moved to GitHub Actions: Docker-free checks run on every push, the full
  gate and the browser matrices are manual, and the weekly runtime-drift check
  stays scheduled. The binding quality gate remains the local Docker run.
- Security reports can now use GitHub private vulnerability reporting next to
  the documented mailbox.
- Decision record: [ADR-018](docs/adr/ADR-018-repository-hosting-and-contributor-identity.md).

### Current Pre-Release Summary (2026-10-07)

- Delivered family-rhythm WP0-WP8: occurrence-based planning, agreements and
  pauses, exact shared-work accounting, targeted corrections, rhythm recognition,
  quiet opt-in daily digests, all-role My Day and the optional reward catalog
  with requests, reservations, approval, fulfillment and cancellation.
- Retired personal/teamwork multipliers, streak freezes, the boost shop and
  game-earned Coins. Snake is scores-only; recognition uses the rhythm series
  rather than selectable title packs.
- Qualified Nextcloud 35/PHP 8.4 with a named Nextcloud 34 AIO compatibility row;
  real MariaDB, PostgreSQL and SQLite gates and consecutive browser gates pass.
- Family comprehension/14-day evidence, actual deployment and explicit retained-
  baseline adoption remain pending. No stable release or upgrade support for
  earlier disposable development installations is claimed.

### Earlier Development Notes

The notes below preserve intermediate development history; mechanics and paths
may have been superseded by the current summary. The app version was `0.1.1`
until `0.8.0-alpha.1` (2026-10-17); older headings are not a claim of current
stable-release status.

### Added
- **Role Title System** (CS-PLAN-006): server-authoritative progression overlay on top of the existing gamification stats. Three title packs × three tiers (9 titles), each themed around a different progression signal — Home Helpers (`contributionScore`), Team Energy (`longestStreak`), Cozy Home (`coins`). New `lib/Titles/TitleCatalog.php` + `lib/Service/TitleService.php`; `selected_title_pack` + `unlocked_titles` columns on `chorestrike_house_users` (`Version1025`, with a `postSchemaChange` backfill so existing users aren't re-celebrated on deploy); configurable thresholds via `RewardConfigService` (`titles_enabled` flag + 9 `title_threshold_*` keys); `TitleBadge`/`TitlePicker` Vue components on Settings + Leaderboard; title-unlock celebration + Nextcloud notification; `GET /users/{id}/titles` + `PUT /users/{id}/titles/select` API. Closes `ROLE-TITLE-SYSTEM-001` / `GAMIFICATION-CONCEPTS-001`.

### Changed
- Gamification simplification Phase 0 + Phase 1 core (CS-PLAN-002): removed the Sparks and Monsters dead systems; live task completion path was already secure, the unrouted duplicate accepting a client-supplied user id was removed as dead code; `claimOverdueTask` now persists claim fields (centralized in `RoomTask::markClaimed`); completing another member's overdue task now records a takeover (original assignee streak unaffected). See `docs/plans/active/cs-plan-002-gamification-simplification.md` for full scope and remaining work.
- `GameLogicService::handleTaskCompletion` now tracks the all-time `longestStreak` from the effective (post-freeze) streak (CS-PLAN-006: the team-energy title signal was previously never advanced).
- Repository & documentation restructure (CS-PLAN-009): docs/repository-structure cleanup with no application-code, build, or runtime-behavior change. Removed the stale duplicate root `MANUAL_TEST_CHECKLIST.md` (its unique content referenced the removed Monsters feature and obsolete scripts) and the redundant `phpunit.xml.dist` (`composer.json`/CI use `phpunit.xml`). Archived historical backlog snapshots (`CODE_REVIEW_2026-03-{07,11,14}.md`, `ALPHA_TEST_RESULTS_2026-03-22.md`) to `archive/` and relocated shipped/obsolete phase files (`phase-5/6` → `docs/plans/done/`, `phase-11` → `docs/plans/done/`, obsolete `phase-10` → `archive/2026-07/`). Renamed the 20 non-standard `CAPITALS.md` docs to kebab-case under thematic subfolders (`docs/engineering/`, `docs/api/README.md`, `docs/release/`, `docs/operations/`, `docs/testing/`, `docs/concepts/`, `docs/standards/i18n-workflow.md`) and swept all live references. Hardened the Playwright `outputDir`. Only `README.md`/`LICENSE`/`CHANGELOG.md`/`AGENTS.md`/`CONTRIBUTING.md`/`CODE_OF_CONDUCT.md`/`SECURITY.md` remain CAPITALS at root; only `README.md` in `docs/`. Historical records (`docs/plans/done/`, the `Recently Completed` section of `ACTIVE_TASKS.md`, prior `CHANGELOG` entries, backlog phase task descriptions) intentionally retain old names as frozen history.

### Removed
- API endpoint `GET /api/v1/minigames/sparks` and the Sparks currency from the frontend (DB columns retained harmlessly).
- Monsters logic (`GameLogicService::calculateMonsterCount`/`getMonsterType`, `RoomMapper::updateMonsterCount`, `Room::hasMonsters`/`addMonster`/`removeMonster`) and monster UI (`RoomCard` toggle/display, `QuickStats` monsters stat, `RoomDetail` MonsterSprite). The `MonsterSprite.vue`, `MonsterCollection.vue`, and `GameStats.vue` components are archived under `archive/2026-06/gamification-monsters/`.
- Dead unrouted `RoomController::completeTask()` (the live completion path `RoomTaskController::complete()` was already secure).

### Fixed (CS-PLAN-006 review pass)
- Title-unlock notifications no longer drop when two packs unlock the same tier rank — the notification object id is now pack-qualified (`{pack}.{tier}`), so each unlock survives Nextcloud's `(app, user, objectType, objectId)` dedup.
- The title picker now mirrors the server-authoritative unlocked set instead of recomputing `signal >= threshold` from a separately-fetched (and optimistically mutated) stats object, so checkmarks can no longer disagree with the server's `currentTitle`.
- Title state (`currentTitle`/`catalog`/`unlockedTitles`) is now cleared on logout/house-switch — the titles store `reset()` is wired into `resetAllStores()`.
- Title threshold config now rejects non-strictly-ascending values within a pack (throws before any write) so `getCurrentTitle()`'s "highest qualifying tier" semantics can never break silently.
- The ever-grown `unlockedTitles` cache is no longer exposed in the generic user payload (`GET /users`, active user, leaderboard); the `GET /users/{id}/titles` endpoint is now the sole source of the live-derived unlocked-title list.

## [0.1.1] - 2026-06-22

### Changed
- Renamed project attribution from "ChoreWars Contributors" to "ChoreStrike Contributors" in `LICENSE`, `package.json`, and `CONTRIBUTING.md`.
- Aligned `package.json` version to `0.1.1` to match `appinfo/info.xml`.
- Standardized repository URLs to the canonical Codeberg host in `README.md`, `SECURITY.md`, `docs/DEVELOPMENT.md`, and `docs/TESTING.md`.
- Updated the vulnerability reporting policy to use Codeberg instead of GitHub Security Advisories.
- Consolidated deployment documentation into a single `docs/DEPLOYMENT.md`.
- Relocated `docs/CONCEPT.md` to `docs/concepts/DESIGN.md` and refreshed its header.
- Refreshed the stale directory tree in `docs/ARCHITECTURE.md`.

### Removed
- Untracked the committed `vendor/` directory (1249 files); `vendor/` is now gitignored while `composer.lock` stays tracked. Run `composer install` after a fresh checkout.
- Untracked the Nextcloud sync-client artifact `.sync-exclude.lst`.
- Removed the empty `img/emojis/` and `img/icons/` directories.

### Fixed
- Removed the incorrect `<logging/>` app type from `appinfo/info.xml`.

> Repository cleanup only — no application code changes. All removed files are preserved under `archive/2026-06/`.

## [1.0.0] - 2026-03-05

### Added

#### Core Features
- **House Management**: Automatic house creation, multi-user sharing, house name customization
- **Floor System**: Multi-floor organization with custom names, sorting, and deletion
- **Room Management**: Rooms within floors, cleanliness tracking, monster spawning for overdue tasks
- **Task System**: Full task lifecycle with frequency, difficulty, priority, and checklists
- **Task Templates**: Pre-defined templates for common household tasks by category
- **Smart Scheduling**: AI-powered task suggestions based on availability and energy budget

#### Gamification
- **Sparks System**: Earn sparks for completing tasks based on difficulty
- **Combo System**: Multiplier bonuses for completing tasks quickly
- **Monster Invasion**: Cute dust monsters spawn in neglected rooms
- **Achievements**: Unlockable badges for milestones and accomplishments
- **Medals**: Weekly recognition for different play styles (Tank, Scout, etc.)
- **Leaderboards**: Competition by sparks, streaks, and tasks completed

#### Collaboration
- **Multi-User Support**: Share house with family/roommates
- **Role System**: Owner, Member, Child roles with permission levels
- **Task Assignment**: Assign tasks to specific users or leave open
- **Task Approval**: Parents can review children's completed tasks

#### Technical
- **Full i18n Support**: English and German translations
- **REST API**: Complete API for all operations
- **Database Migrations**: 15 migrations for schema evolution
- **Unit Tests**: 274+ unit tests with 948+ assertions
- **E2E Tests**: Playwright-based end-to-end tests
- **Security Audit**: Complete security review passed

### Changed
- Renamed from "ChoreWars" to "ChoreStrike"
- Upgraded to Vue 3 Composition API
- Migrated from Vuex to Pinia for state management
- Refactored controllers to use service layer (Clean Architecture)

### Security
- All endpoints use `@NoAdminRequired` (authenticated access only)
- All database queries use prepared statements
- Input validation on all endpoints
- House membership checks on all data access
- No XSS vulnerabilities (no `v-html` usage)

## [0.1.0] - 2026-02-24

### Added
- Initial project scaffolding
- Basic documentation structure
- Development environment setup

---

**Legend:**
- `Added` for new features
- `Changed` for changes in existing functionality
- `Deprecated` for soon-to-be removed features
- `Removed` for now removed features
- `Fixed` for any bug fixes
- `Security` in case of vulnerabilities
