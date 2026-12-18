# ChoreStrike User Guide

ChoreStrike is a household task app inside your own Nextcloud. A family or a
flat shares one household: the tasks of every room, a fair suggestion of who
does what on which day, and a calm *Today* page for everyone. Finished work earns Coins; everything
else — rewards, a weekly ranking, an arcade — is optional and can stay off.

ChoreStrike follows your Nextcloud language (English or German). This guide
shows the English interface.

## Who is who

Every person in the household has one role. A household can have several
owners.

| | Owner | Member (adult) | Child |
|---|:-:|:-:|:-:|
| Complete tasks and tick checklist steps | ✓ | ✓ | ✓ |
| Record work for others, postpone, change or delete your own latest entry | ✓ | ✓ | ✓ |
| Own availability, absences and notification settings | ✓ | ✓ | ✓ |
| Create, edit and assign tasks, put several to sleep at once | ✓ | ✓ | — |
| Request rewards | ✓ | ✓ | ✓ (an owner approves) |
| Invite people, change roles, remove members | ✓ | — | — |
| Set up floors and rooms, house settings, reward catalog | ✓ | — | — |
| Correct any entry, set coin factors, start bonus days | ✓ | — | — |
| Set others' availability and daily limits | ✓ | — | — |
| Leave the household | ✓ (not the last owner) | ✓ | — |

Nobody can change their own role. An owner can remove any other person,
another owner too (for example the administrator account that opened
ChoreStrike first); the last owner cannot be demoted, so a household always
keeps an owner. An adult leaves the household under **Settings → Leave
household**, after a confirmation: their tasks lose them as assignee, their
open reward requests are cancelled and their personal settings and digests
end, while their completed work and their Coins stay in the records of the
household. The last owner first makes someone else an owner; a child cannot
leave, an owner removes them.

## First start

The first person who opens ChoreStrike becomes the household's owner. On
**Today**, the setup wizard opens by itself while the household has no
floors yet; you can also start it with **Set up your home**, there or under
**Settings → Household → Floors & Rooms**.

<img src="screenshots/guide-setup-wizard.png" alt="Setup wizard, Quick Start step: house name, home type, floors, rooms per floor and the cleaning level" width="720">

1. **Quick Start** — house name, home type, number of floors, floor numbering, basement, rooms
   per floor and the cleaning level: *Putzteufel* adds all suitable tasks at
   standard frequencies, *Putzmuffel* only the essentials, less often.
2. **Room List** — name and adjust the rooms. Room names are unique in the
   house: a name that is already taken gets a number, such as "Bedroom 2"
   (also for the hallway the wizard adds on each floor).
3. **Preview** — check the suggested tasks, then **Let's go!**
4. **Invite Family** — add the people who share the household.

**Start empty** skips the wizard; you can then create floors, rooms and tasks
yourself.

**Icons and colours.** Every floor and room has an icon on a small coloured tile, so you
find a place at a glance: in the task list by room, in front of the place of every task and
where you choose a room. Without a choice a floor gets a colour by its position and its
rooms follow it; a room has the icon of its kind. As the owner you change this under
**Settings → Household → Floors & Rooms**: the pencil of a floor or room opens its name,
33 icons and 12 colours. **Automatic** goes back to the colour a place gets by itself.

**When is it first due?** Each task the wizard creates is first due tomorrow.
To change that, open the task in **Tasks** with its arrow, choose **Edit** and
set its **First date**; that works until the task is done for the first time.

**Invitations.** You invite people by the email address of their existing
account on your Nextcloud — ChoreStrike sends no email; the person is part of
the household right away and sees it the next time they open the app. People
invited in the wizard start as members; choose *Owner*, *Member* or *Child* in
**Settings → Household → Members**. Nobody can join without an invitation: anyone else
sees "You are not a member of this household yet".

## Every day: Today

*Today* opens first. At the top stands your own status: the energy of your
open work against your energy for the day, the household's shared weekly
goal, how many days in a row you confirmed, and your Coins. Below it:

- **Overdue** — tasks whose window has ended and that are still open, in a red
  block with the day they were planned for and the days since. A task stands
  there once, however many rounds it missed; a task on fixed days leaves the
  block when its next window opens.
- **Suggested for today** — what ChoreStrike suggests you do today. Each task
  names when it is due (*Due today*, *Due tomorrow*, *Due Wed*). After its due
  day it shows its buffer in a warm colour (*Buffer until Fri*, on the last day
  *Last day*). Tasks in their buffer come first, then those due today, then
  those that are due later.
- **Also possible today** — one line that opens the other tasks whose window
  is open today; Done counts them on time.
- **Bonus** — voluntary tasks that are always there and never overdue, such as
  cooking; each counts once per person and day. While bonus days run, a line at
  the top says so.

ChoreStrike suggests a day for every task, up to its **due day** where it
fits: one of your **preferred days** first, else the day you have the most
energy left. It suggests a day in the buffer after the due day only when
nothing before fits, and then the earliest one, a preferred day first. Work
that fits no day is shown on its due day, or today once the due day has
passed. The
suggestion adapts when something is done, postponed or changed, but what it
suggested for today stays on today's list, so the list does not jump during
the day; a task created during the day joins when its window includes today.
It is advice: you may do any task on any day. An unassigned task is suggested
to one person; for everyone else it is *also possible*. A task with several
people is suggested to all of them on the same day.

What comes up later is in the **Calendar**. **My tasks** and **Everyone**
switch between what is suggested to you and the whole household's; your status
stays about you.

| | |
|:-:|:-:|
| <img src="screenshots/guide-my-day-phone.png" alt="Today on a phone: the status line and the tasks suggested for today, each with a round Done button" width="300"> | <img src="screenshots/guide-undo-phone.png" alt="After completing a task: a Task completed message with an Undo button" width="300"> |
| Today on a phone | Right after completing: undo |

**Tasks** is the one list of everything. Its switch groups it *By due date*, *By room* or
*By person*. By room, each floor is a heading and each room a row with its icon, its open and overdue
tasks, how clean it is and when it was last cleaned; a tap opens the room, and **New** in
that row adds a task to it.

**How clean a room is.** The percentage follows from the room's tasks. A task counts 100 %
on the day it is done, 50 % on its next due day and 0 % on the due day after that, falling
evenly in between. Done on its due day every time, a task averages about 75 %; earlier work
raises that, work in the buffer lowers it. A room is the average of its tasks, where a higher
priority weighs more, and counts as clean from 50 %. Only recurring tasks that everyone in
the household sees count: private, sleeping, bonus and one-time tasks do not, and a room
without such tasks shows no percentage. **Insights** shows the house health, the average of
all rooms with a value, how many rooms are clean, and how many need cleaning: the rooms with
at least one task past its due day, even when the room as a whole still counts as clean.
The current value is worked out whenever you look, and nothing resets it.

**Cleanliness over time.** Below these figures, **Insights** draws how clean the household
was on each day of the last 4 or 12 weeks; **Area** switches the line to a floor or a room.
Each past day shows the value it ended with, and later corrections do not change it. The
last point is today's current value, so it moves as soon as a task is done. Move the pointer
over the line, drag a finger along it or use the arrow keys to read the value of a day;
**Show the values as a table** lists the same numbers. A break in the line is a day without
a value. The history starts on the day your household was updated to this version: earlier
days stay empty.

**Regularity.** Below the chart, **Insights** shows which tasks get done regularly,
for the last 4 or 12 weeks. Every time a task was due and then got done or was missed
counts once: done **by the due day**, done **in the buffer** after it, done **late** after
its window had ended, or **missed** (a task on fixed days that nobody did). The percentage
of a row is the share done by the due day; the bar shows the split and the line below it
gives the numbers. The list starts with the tasks that are done least regularly, and the
same figures are summed per category. Tasks that are still open are not counted, and you
only see the tasks you may see: a private task of someone else is in no row and in no
category. The figures compare tasks, never people.

**Creating and editing a task.** **New Task** in **Tasks**, or **New** in a room's row,
opens the task form; **Edit** in an opened task opens the same form. It asks for the name,
the room (one button: a floor opens its rooms), who does it, the energy, how often it repeats — after completion, on fixed days or
once — with its flex days, and its sub-tasks. **From template** fills it with a suggestion
for the room, or for a topic that belongs to no room: pets, houseplants, laundry, car and
bike. The switch above the list chooses the level: **Putzteufel** offers every template,
**Putzmuffel** only the essentials, most of them less often; your browser remembers the level
you chose last. You can change everything before saving. **More** holds the description,
instructions, priority, category and visibility. Until a task is done for the first time,
its **First date** decides when it is first due; after that the form shows the next due day
with its window, which follows from the last completion. A **Bonus task** is voluntary, always available and
never overdue. **Sleeping** rests a task, for example over the winter, until it is woken: by
its wake date, by **Wake up** in the opened task or by completing it.
**Select tasks** above the list puts several tasks to sleep at once: tick them, then
**Sleep until…** with the day they wake up, or **Wake up**. A task that could not be
changed stays selected, and the result says how many.
When several rooms share a task, saving asks whether the change is for this room only or for
all of them. **Delete task** removes it after asking; what was done stays in the history.
Children do not create or edit tasks.

**Categories.** Each task has a category, chosen in the task form. Owners keep the list
under **Settings → Household → Task categories**: add, rename, reorder and delete
categories. *Other* always stays last and collects every task without a fitting category;
a task whose category was deleted counts as *Other* until someone gives it a new one. In
**Tasks**, the filters include **Category**.

**Finding tasks.** **My tasks**, **Unassigned** and **Everyone** choose whose tasks the list
shows; **People** next to them ticks any members you like, with **All** and **None**. The
button below takes a floor or one of its rooms. **Filters** holds the rest: status,
priority, energy, visibility, category and the search.

Every task shows the same facts on *Today* and in **Tasks**: below its
name stand the floor and room, then its energy, how often it repeats and who
does it. *Every 3 days ±2* means every three days, with two flex days either
way.

**Due day and buffer.** Every task has a due day: the day to be done by, and
earlier is welcome. Its flex days reach both ways: the days before the due day
are early days, the days after it a buffer in which the task is slowly becoming
overdue. Work in the buffer still counts as on time, and the task list keeps
such tasks under *In the buffer*, between the overdue ones and those due today.
Only when the buffer is over is the task overdue. The opened task names its due
day and its window.

**Completing a task.** Press and hold **Done** (on *Today* the round check
button) for 0.6 seconds until the ring is full (with a keyboard: hold Enter or
Space). That completes everything at once: the task with all its steps, for
the people it is assigned to, or for you when it is nobody's. So a task is
never completed by accident.

**Who did it?** A short tap on **Done** opens **Who did the work?** instead.
Tick everyone who did it; their shares are equal unless you change them, and
add up to 100 %. You can record a task for someone else without ticking
yourself. The steps of the task are there too: tick the ones that are done and
close the dialog to keep the task open, or press **Done** to complete it with
all of them.

**Postpone.** Open a task with its arrow — on *Today* or in **Tasks**; it opens
in place with everything else about it. **Postpone** moves its
due window by half its flex days, up to three times; the button shows how
often that is still possible. A postponed task still counts as on time. A task
without flex days and a task that is already overdue cannot be postponed.

**History and corrections.** The opened task lists who did it when. Your own
latest entry offers **Change date**, when the work was done on another day, and
**Delete**, when it was not done after all; the date decides when the task is
due next. Owners can change and delete every entry, and only they change the
people of an entry (**Correct split** in **Insights**).

**Undo.** The *Task completed* message offers **Undo** for about five seconds.

**Recent activity.** **Insights** lists the completions of the household and,
between them, every postponement, changed date, deleted entry and absence.
Nobody has to ask first: everyone can see what happened.

**Sub-tasks.** If a task has sub-tasks, open it with its arrow and tick each
one as you go; the task stays open until it is done. Adults and owners edit the
sub-tasks in the task form.

## Planning the week

Under **Settings → Planning**, everyone sets **My Availability** (the days you
can help) and the energy for each day. The **star** next to a day marks it as
preferred: the suggestion plans your work there first. Nobody applies a plan:
what is due follows from each task's rhythm and from when it was last done,
and the suggestion spreads it over the days.

The **Calendar** shows the week as a list of days, for the next 14 days with
the suggestion: each task with its due day and window, and next to the day how
much energy is suggested against the energy you have that day. A task on its
due day stands out, and one suggested in the buffer after it is marked in the
warm colour of the buffer. **My tasks** and
**Everyone** switch between your suggestion and the household's. A task that
fits no day of its window is marked *does not fit*, and a day with more than
it holds is highlighted. A full day refuses nothing; work can always be
recorded, postponed or shared. Days further ahead show when work is due,
without a suggestion; past days show what was done. **Month** shows the grid
of the planned days. **Print** prints the week as it is shown: on paper without
the navigation and the buttons, dark on white, under a heading that names the
household, the week and whose tasks it shows.

Owners set every member's days, energy and preferred days under **Settings →
Household → Planning of the members**, and can give a child a **daily task
limit**: *Today* then suggests the child at most that many tasks, and
unassigned work beyond it goes to someone else. The child's own tasks above
the limit stay visible under *Also possible today*.

Each unit of **energy** stands for about 10 minutes of work. The task dialog
lists 1 to 5; **Longer task** takes up to 20. A changed energy applies at once
to everything still open, overdue tasks included. Completed work keeps its value.

## Optional features

### Coins and rewards

Finished work earns **Coins**: 10 per energy unit of the task, split by the
shares of everyone who did it. Nothing is ever taken away as a punishment; an
undo or a corrected split adjusts the Coins of that completion.

**Coin factor and bonus days.** Under **Settings → Household → Rewards** an
owner gives each person a **coin factor** of × 1, × 2 or × 3, so that someone
with less time can collect as many Coins as the others, and can start **bonus
days**: for one to three days everyone's Coins count × 1.5, on top of the
factor. Both apply to work recorded from then on and change Coins only; energy,
the weekly goal, the streak, the ranking and the arcade stay as they are. An
undo takes back exactly what was paid, and a corrected split keeps the factors
of the moment the work was recorded.

<img src="screenshots/reward-catalog.png" alt="Reward catalog: family rewards with Coin prices and a Request button" width="720">

- The **reward catalog** is off until an owner switches it on under
  **Settings → Household → Rewards** and adds rewards with Coin prices. Each person can still hide it with
  **Show the reward catalog** in their own settings.
- **Requesting** a reward reserves its Coins. A child's request waits for an
  owner's approval; an owner confirms the delivery for a child, adults confirm
  their own. A request can be cancelled until it is delivered.
- **My Requests** opens from **Rewards** and always from your **Settings**,
  even when the catalog is hidden.

### Weekly ranking

The ranking is a section of **Insights**. It is off unless an owner switches it
on under **Settings → Household → House**, and then each person decides for
themselves with **Join next week**; it counts from the following
Monday, and **Withdraw participation** ends it. It compares only the on-time
share of public tasks, and only of people who joined. The switch above the list
shows the current week or the last 4 or 12 weeks. Each person counts only from
the Monday their participation began; when that lies inside the period, the
list says *counted since* that day.

### Notifications, sounds and celebrations

<img src="screenshots/guide-settings.png" alt="Notification settings: daily task digest, daily household updates, delivery time, quiet time and feedback effects" width="720">

**Settings** has two areas. *Personal* is what you decide for yourself: your
title, notifications and feedback, the appearance, your planning, the way
to your reward requests and, for adults, leaving the household. *Household* is for owners: house, members, floors and
rooms, task categories, rewards and arcade. Every category
opens with a tap.

**Appearance** picks the accent colour of the app for you alone: *Standard*
(the colour of your Nextcloud) or Ocean, Forest, Sunset, Berry or Slate. It
changes buttons, highlights, progress, the energy value and the celebration,
and follows you to every device. Backgrounds and text keep your Nextcloud
theme, light or dark. With a high-contrast Nextcloud theme the app keeps the
standard colours.

Everything under *Notifications & feedback* is personal — owners cannot change
it for others. The digests and sounds are off by default; the celebration
animation is on.

- **Daily task digest** and **Daily household updates** arrive together as one
  daily summary: a Nextcloud notification at your delivery time (and by email
  if your Nextcloud forwards notifications), at most once a day. It contains
  counts, never task details. Household updates are your overdue tasks that
  someone else did, absences and reward requests.
- **Quiet time** holds deliveries back during the hours you choose.
- **Sounds** can be switched on, and the **celebration animation** can be
  switched off; your device's reduced-motion setting always wins. Finishing a
  chore always shows a short confirmation, with the Coins it earned you.

### Absence

Away, ill or simply out for a few days? Open **Absence**, pick the first and
the last day and choose **Enter**. That is all: no reason and no request, for
children as well, and it counts at once. Nothing is planned for you during
that time, and a task whose whole window lies inside your absence never counts
against you.

Everyone sees all entries. You can delete your own entry as long as it has
not ended; today stays as it is, and from tomorrow the days count as usual
again. Owners can delete any entry, enter an absence for the whole household
and enter one for someone afterwards, for days that have already passed.

### Arcade

A small arcade for a break with five household games: Spot Sprint, Sock
Match, Crumb Snake, Tile Breaker and Dust Runner. It is optional — **Show the
arcade** in your settings hides it — and keeps scores only: no Coins, no
boosts and no advantage in planning. Every game has its own highscores.

Unless an owner changes it, Spot Sprint is always open and the other games
open once you have finished 3, 10, 25 or 50 chores (helping on a chore counts
too). Owners manage this under **Settings → Household → Arcade**:

- **Unlock games with finished chores** switched off opens every game for
  everyone.
- **Finished chores per game** sets how many chores open each game, from 0
  (open right away) to 500.
- **Start over** resets one person after a confirmation: the games lock again
  for them and open with chores they finish after the reset. Their
  highscores stay, and the list shows each person's finished chores since
  their last reset.

Every game's start screen has **Sound** and **Effects** switches. They are
the same personal settings as under *Notifications, sounds and celebrations*
(sound off, effects on by default), so sounds, sparkles and the floating
score stay a choice; your device's reduced-motion setting always wins.

## Privacy

- Everything stays in your own Nextcloud; ChoreStrike uses no external
  service and sends no email itself.
- Each task is **Public** (the whole household), **Private** (its creator and
  assignees; owners do not see it) or **Admins only** (owners).
- Digests contain counts only; the ranking lists only people who joined.

## Help and troubleshooting

- **Help** in the navigation opens a short glossary; the **?** buttons next to
  headings explain that topic.
- **"You are not a member of this household yet"** — ask an owner to invite
  you with the email address of your Nextcloud account.
- **No setup wizard** — open **Today**; while the household has no
  floors, owners can start it with **Set up your home**.
- **An error message** about completing, undoing or a checklist ends with a
  short reference in brackets, such as *(CONFLICT)*, *(HTTP 500)* or
  *(NETWORK)*. Mention it when you report the problem.

Report bugs and ideas in the
[issue tracker](https://github.com/ChoreStrike/ChoreStrike/issues) — never
include passwords or real household data. Report security problems privately
as described in the [security policy](SECURITY.md). Ask questions in
[GitHub Discussions](https://github.com/ChoreStrike/ChoreStrike/discussions/categories/q-a).
