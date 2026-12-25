<div align="center">

![Statamic Automations](art/cover.png)

# Statamic Automations

**A visual automation layer built specifically for Statamic websites.**

[![Latest Version on Packagist](https://img.shields.io/packagist/v/goldnead/statamic-automations.svg?style=flat-square)](https://packagist.org/packages/goldnead/statamic-automations)
[![License](https://img.shields.io/badge/license-commercial-blue?style=flat-square)](LICENSE)
[![Statamic](https://img.shields.io/badge/statamic-6.x-orange?style=flat-square)](https://statamic.com)
[![Tests](https://github.com/goldnead/statamic-automations/actions/workflows/tests.yml/badge.svg)](https://github.com/goldnead/statamic-automations/actions/workflows/tests.yml)
[![Build](https://github.com/goldnead/statamic-automations/actions/workflows/build.yml/badge.svg)](https://github.com/goldnead/statamic-automations/actions/workflows/build.yml)
[![Lint](https://github.com/goldnead/statamic-automations/actions/workflows/lint.yml/badge.svg)](https://github.com/goldnead/statamic-automations/actions/workflows/lint.yml)

Build automations for Statamic forms, entries, leads and webhooks  
— with a familiar visual flow builder inside the Control Panel.

</div>

---

> Statamic Automations gives your site a lightweight visual workflow builder. Create automations from forms, content events, LeadHub contacts and webhooks — without writing a custom Laravel listener for every small process.
>
> Build flows with **Trigger**, **Filter**, **Branch** and **Action** nodes, test them with real sample data, and inspect every run with node-by-node logs.
>
> _It's not a full n8n replacement. It's the **missing automation layer** for Statamic websites._

![Visual flow builder](screenshots/builder.png)

<p align="center">
  <img src="screenshots/dashboard.png" width="49%" alt="Overview dashboard" />
  <img src="screenshots/runs.png" width="49%" alt="Run history" />
</p>

## Why this exists

Statamic is wonderful as a CMS and developer framework, but typical website automations still demand:

- custom Laravel events + listeners
- hand-rolled webhooks
- third-party tools like Zapier / Make / n8n
- opaque "what just happened?" lead and form pipelines

For most Statamic projects an external automation tool is overkill, and custom code for every small workflow is expensive to maintain. **Statamic Automations** sits exactly in that gap.

## Features

- 🎨 **Visual node-based flow builder** inside the Control Panel
- ⚡ **Triggers** for forms, entries, assets, users, leads and webhooks
- 🔀 **Filter** and **Branch** nodes for simple logic
- 🛠 **Actions** for emails, webhooks, LeadHub updates and Statamic changes
- 🪄 **Token picker** for using event data in actions (`{{ form.email }}`, `{{ lead.full_name }}` …)
- 🧪 **Test runs** with real sample data — no real side-effects in test mode
- 📋 **Node-by-node execution logs** with redacted sensitive payloads
- 📊 **Activity view** — per-step numbers on the canvas, a funnel over a timeframe, a filterable log with CSV export, and who is inside the flow right now
- 🧩 Optional **Webhook Manager** + **LeadHub** integrations (auto-detected, never required)
- 🔌 **Connections** — set up an external API once (base URL, auth, test button); each operation becomes an action in the builder. Raw bodies, any HTTP method, JSON or XML answers
- 📅 **CalDAV** — find calendar events and keep a block in their description up to date, without touching anything else in the event
- 📦 **Templates** that copy into user-owned automations
- 📤 **JSON export / import** for version control, starter kits and cross-environment moves
- 👨‍💻 Public **developer API** for custom triggers, actions and conditions

## Requirements

- PHP **8.2+**
- Laravel **12.x** or **13.x**
- Statamic **6.x**
- `goldnead/statamic-brand-context` — a hard runtime dependency, not optional. Every
  automation, run and audit entry is scoped to a brand, and handles are unique per brand
  rather than per install. Until that package is on Packagist, `composer require` cannot
  resolve it from this package alone: a `repositories` block declared inside a dependency
  is ignored by Composer, only the root project's is read.

## Installation

```bash
composer require goldnead/statamic-automations
php artisan migrate
```

That's it. The addon ships its compiled Control Panel assets (Inertia + Vue 3)
under `resources/dist/build/`, and Statamic publishes them to your site's
`public/vendor/statamic-automations/` automatically on install — **there is no
end-user build step.**

Optionally publish the config to customise defaults:

```bash
php artisan vendor:publish --tag=statamic-automations-config
```

> **Developing the addon?** The frontend is built with the official Statamic 6
> Vite convention (`@statamic/cms/vite-plugin`). From a clone, run
> `composer install && npm install && npm run build`, or use
> `scripts/setup-playground.sh` to spin up a full Statamic 6 playground.

Make sure your queue worker is running so automation runs are dispatched off the request thread:

```bash
php artisan queue:work --queue=default
```

## Quick start

1. Open the Statamic CP and navigate to **Automations**.
2. Click **New automation**.
3. Click the **+** on the empty canvas, then pick a **Trigger** (e.g. _Form Submitted_)
   from the node library on the left. The canvas lays nodes out for you — you never drop
   one onto free space, and you never draw a connection by hand.
4. Click the **+** below the trigger to add **Filter** or **Branch** nodes if you need
   conditions, then **Action** nodes (e.g. _Send Email_). Each node is wired to the **+**
   you clicked, so the flow connects itself.
5. To insert a node between two existing ones, click the **+** that sits on the edge
   between them.
6. Click **Validate** then **Test** with sample data.
7. Toggle **Enabled** when ready — the automation now runs against real events.

Or skip steps 2–5 and start from a **template**: the eight most common patterns ship as
one-click installs, each copied into an automation of your own that addon updates never
touch.

## Built-in nodes

### Triggers

| Trigger | Group | Source |
|---|---|---|
| Manual Trigger | Manual | For testing & ad-hoc runs |
| Form Submitted | Statamic | A Statamic form receives a submission |
| Entry Published | Statamic | An entry is published |
| Lead Created _(LeadHub)_ | LeadHub | A new lead is added |
| Lead Status Changed _(LeadHub)_ | LeadHub | A lead transitions between statuses |
| Lead Tag Added _(LeadHub)_ | LeadHub | A tag is added to a lead |
| Lead Note Added _(LeadHub)_ | LeadHub | A note is added to a lead |
| Lead Follow-up Due _(LeadHub)_ | LeadHub | A scheduled follow-up becomes due |
| Funnel Step Entered _(Funnels)_ | Funnels | A visitor arrives on a step. Filterable by funnel **and** step — this one is busy. |
| Funnel Form Submitted _(Funnels)_ | Funnels | Somebody hands over their address inside a funnel |
| Funnel Offer Accepted _(Funnels)_ | Funnels | An offer was accepted **and paid**, not merely clicked |
| Funnel Completed _(Funnels)_ | Funnels | A visitor reaches the end of a funnel |
| Funnel Offer Declined _(Funnels)_ | Funnels | An upsell or downsell was turned down. Filterable by funnel, step and offer; `step.offer` names what was declined. |
| Upsell Declined _(Funnels)_ | Funnels | Only a no **after a paid purchase** in the same funnel. Carries that purchase under `payment`; filterable by the declined offer and the offer bought before. |
| Payment Paid _(Payments)_ | Payments | The provider confirmed the money. Once per payment, however often the webhook arrives. |
| Payment Failed _(Payments)_ | Payments | Failed, expired or cancelled. Reported once, not per redelivery. |
| Checkout Abandoned _(Payments)_ | Payments | Started and left unpaid past the waiting period. Reported once; a later payment ends it. |
| Payment Refunded _(Payments)_ | Payments | Money went back. Carries what moved **and** whether everything is now repaid; only the second is safe to withdraw access on. |
| Subscription Started _(Payments)_ | Payments | Provider confirmed **and** the first cycle is paid. Not the place to grant access, that already happened on Payment Paid. |
| Subscription Renewed _(Payments)_ | Payments | Once per charged cycle. `times_charged` against `times` is "instalment 3 of 12". |
| Subscription Cancelled _(Payments)_ | Payments | Somebody left. Cancelled is not over: `ended_at` says when access stops. |
| Subscription Ended _(Payments)_ | Payments | It ran to its end, for example a payment plan paid off. Deliberately not the same as cancelled. |
| Subscription Start Failed _(Payments)_ | Payments | The money arrived and no subscription exists. Put an alert to a person behind this, not a customer mail. |
| Subscription Paused / Resumed _(Payments)_ | Payments | Paused from the CP or the portal; `resumes_at` is empty when nobody set a date. Resumed says `by`, `schedule` when the date was reached. |
| Subscription Payment Upcoming _(Payments)_ | Payments | A set number of days before the next charge. Once per charge date. |
| Card Expiring / Card Expired _(Payments)_ | Payments | Stripe cards and Mollie credit card mandates only. A SEPA mandate never fires these. |
| Subscription Charge Failed _(Payments)_ | Payments | Once per failed charge, with `attempt` counting failures in a row. Filter "Only failure number" answers the third one differently. |
| Payment Plan Completed _(Payments)_ | Payments | The last instalment is paid. Only the good ending, unlike Subscription Ended. |
| Subscription Changed _(Payments)_ | Payments | Upgrade or downgrade, filterable by direction. Old product and amounts under `change`. |
| Subscription Replaced _(Payments)_ | Payments | A purchase ended an earlier agreement, as the product says it should. Cancelled fires too; this one says why. |
| Checkout Blocked _(Payments)_ | Payments | Block list, rate limit or captcha refused a checkout. For alerts to your team, never a mail to `blocked.email`. Carries the network (`blocked.ip_prefix`, /24 or /48), not the address. |
| Payment Charged Back _(Payments)_ | Payments | The bank reversed a payment. Access is already withdrawn; tell a person in time. |
| Access Granted _(Entitlements)_ | Entitlements | A grant became active. Where the welcome mail belongs; the entitlements addon sends nothing itself. |
| Access Revoked _(Entitlements)_ | Entitlements | Withdrawn deliberately, with the reason and **who did it**. A chargeback and a goodwill refund are the same row. |
| Access Expired _(Entitlements)_ | Entitlements | The window closed on its own. Comes from a scheduled pass, so it can arrive after the fact. |
| Access Renewed _(Entitlements)_ | Entitlements | An existing grant runs longer. Not a second Access Granted, or you greet the same person every month. |
| Access Pending Confirmation _(Entitlements)_ | Entitlements | Parked awaiting a double opt-in. Nobody has access yet, so do not deliver here. |
| Booking Requested _(Booking)_ | Booking | Requested but still awaiting confirmation. Booking Made follows once it is confirmed. |
| Booking Made _(Booking)_ | Booking | A slot is taken. Filterable by endpoint, which a site with more than one needs. |
| Booking Cancelled _(Booking)_ | Booking | Cancelled or rejected; `status` tells the two apart. |
| Booking Rescheduled _(Booking)_ | Booking | Moved to a different time. The only one here that can repeat on a redelivery. |
| Invoice Issued _(Invoices)_ | Invoices | A document was written. Fires only on a real write, never when an existing invoice is handed back. |
| Credit Note Issued _(Invoices)_ | Invoices | Carries both documents, because a credit note alone says nothing about what it undid. |
| Invoice Delivered _(Invoices)_ | Invoices | The invoice went out. `email` is the address it actually left for. |
| Seat Pool Opened / Closed _(Offers)_ | Offers | A purchase of several seats opened a pool, or it closed (a refund). About the buyer who owns it (`pool.owner.email`). |
| Seat Invited / Accepted / Revoked _(Offers)_ | Offers | About the seat's person (`seat.email`). No claim or manage token is ever in the context. |
| Offer Sold Out _(Offers)_ | Offers | Once, when the quantity limit is reached. For the team or a waiting list; no person attached. |
| Coupon Redeemed _(Offers)_ | Offers | A paid purchase used a coupon. Filterable by code, in any case. |
| Offer Link Switched _(Offers)_ | Offers | The short link now sends to its fallback: `date` or `sold_out`. After a deadline it fires on the first visit after it. |
| Learner Enrolled / Course Completed _(Courses)_ | Courses | Once per learner and course. The learner is looked up by id and lands under `user` (id, email, name), the course under `course` with its title. A learner who cannot be found is skipped with a log warning. |
| Lesson Completed / Lesson Unlocked _(Courses)_ | Courses | Filterable by course and lesson slug. Unlocked fires only for writes, not for lessons opened by date alone. |
| Quiz Passed / Quiz Failed _(Courses)_ | Courses | Score, result and assessment under `quiz`. Failed fires on every attempt. |
| Drip Paused / Drip Resumed _(Courses)_ | Courses | `reason` is `payment_failed`, `payment_recovered` or `manual`. |
| Course Access Suspended / Restored _(Courses)_ | Courses | The course closed or opened again for a learner, whatever the entitlement says. |
| Team Member Added / Removed _(Courses)_ | Courses | About the member, not the buyer: `member.email` is the subject, the buyer is under `owner`. |
| Commission Earned / Reversed _(Affiliates)_ | Affiliates | Once per commission row, with the partner. Filterable by kind (sale, recurring, bump, upsell, joint venture). |
| Partner Applied / Approved _(Affiliates)_ | Affiliates | The partner's address is the subject; `partner.code` is the referral code. |

**Offer and pricing option.** Every payment trigger that carries a product has three filters:
*Product* (the exact handle, as before), *Offer* (every way of buying one offer, whichever pricing
option or amount) and *Pricing option* (exactly one option, for example `offer:kurs:raten3`). The
last two need statamic-offers for their pickers; the matching works on the handle alone.

| Booking Created _(cal.com)_ | cal.com | Somebody booked and it stands. Filterable by event type slug or ID. |
| Booking Requested _(cal.com)_ | cal.com | Booked but still awaiting confirmation. Not the place for a confirmation mail. |
| Booking Cancelled _(cal.com)_ | cal.com | An appointment that stood was called off, with the reason. |
| Booking Rejected _(cal.com)_ | cal.com | A request was turned down. Not the same as a cancellation, and it carries its own reason. |
| Booking Rescheduled _(cal.com)_ | cal.com | Moved. cal.com replaces rather than edits: `uid` is the new booking, `rescheduled_from_uid` the old. |
| Webhook Received _(Webhook Manager)_ | Webhook Manager | An inbound endpoint receives a validated request |
| Outbound Webhook Failed _(Webhook Manager)_ | Webhook Manager | A delivery exhausts its retries and fails for good |

**What was booked.** For the booking addon's own bookings (endpoint `native:<handle>`) every
_(Booking)_ trigger also carries the event type: `booking.event_type` (its handle),
`booking.event_title`, `booking.price_cents` (`0` when it is free), `booking.currency`, and the
guest's answers by question handle, for example `{{ booking.answers.mail-einwilligung }}`. It is the
event type as it was when the guest booked; bookings from before the booking addon kept that
snapshot carry the current one. A checkbox answers `yes` or `no`, so use a condition
`equals yes`; "is not empty" and a bare `{{ if … }}` in a mail are true for `no` as well. For bookings that came in from a provider these fields are empty.

### Logic

| Node | Purpose |
|---|---|
| Filter | Stop the flow if conditions aren't met |
| Branch | Split into `true` / `false` paths |
| Stop | End the flow with status `stopped` |
| Delay | Wait for minutes / hours / days, then continue |
| Wait for Automation | Hold the run while the same person is still inside **another** automation, then report how that one ended (`state`: `none`, `ran_to_end`, `opted_out`, `ended_early`; `ran_to_end` as a bool). Optional: wait for a run that starts a moment later, and wait until the next calendar day so two series never mail on the same day. See [Sequences](docs/sequences.md#wait-for-automation-two-series-one-person) |

### Actions

| Action | Group | Notes |
|---|---|---|
| Send Email | Email | **Transactional only** — token-resolved subject + body, or a managed template. See below |
| Send Webhook (Simple) | HTTP | Direct POST/PUT/PATCH |
| Send Webhook _(via Webhook Manager)_ | Webhook Manager | Inherits transport, signing, retry, logs |
| Add Log Entry | Utilities | Writes to your Laravel log channel |
| Create / Update Entry | Statamic | Create or edit an entry from token-resolved data |
| Publish / Unpublish / Delete Entry | Statamic | Change or remove an entry by id |
| Create Term | Statamic | Add a taxonomy term |
| Create / Update User | Statamic | Create or merge field data on a user |
| Assign User Role · Add User to Group | Statamic | Add/remove a role or group membership |
| Set Global Value | Statamic | Set a key on a global set (per site) |
| Compose Text | Logic | Plain text from the run data with sandboxed Antlers: loops, conditions, modifiers. Output `text`, `is_empty` |
| Query Data Source · Get Pages · Get Page Text _(Notion)_ | Notion | Read only, credential from a connection. Properties come as plain values, dates with their time zone applied. See [Integrations](docs/integrations.md#notion) |
| Stop Flow | Logic | Ends the flow intentionally |
| Create or Update Lead _(LeadHub)_ | LeadHub | Email-based upsert |
| Change Lead Status _(LeadHub)_ | LeadHub | |
| Add / Remove Lead Tag _(LeadHub)_ | LeadHub | |
| Add Lead Note _(LeadHub)_ | LeadHub | Token-resolved body |
| Create / Complete Follow-up _(LeadHub)_ | LeadHub | |
| Grant Access _(Entitlements)_ | Entitlements | Idempotent by (subject, product, source, reference). Branch on `grants_access`; **fails** when the grant it finds is revoked or expired, because re-granting does not reopen one. |
| Revoke Access _(Entitlements)_ | Entitlements | Withdraws **every** grant the subject holds for the product; reports how many actually changed. |
| Check Access _(Entitlements)_ | Entitlements | Looks up **now** whether an address holds a product; `require` or `forbid`. Ends the run (a stop, not a failure) when the condition does not hold, fails when the check cannot be made. |
| Recent Grant _(Entitlements)_ | Entitlements | Asks "has this person just unlocked something?": the newest active grant of an address inside `within_minutes` (default 60), optionally limited to `sources`. Output `found`, `product_slug`, `product_title`, `source`, `granted_at`. Nothing found is a success with `found` false. See [Integrations](docs/integrations.md#recent-grant) |
| Issue Invoice _(Invoices)_ | Invoices | Writes the invoice for a paid payment, or returns the one already written. Branch on `created`. |
| Issue Credit Note _(Invoices)_ | Invoices | Reverses the **whole** invoice. Put a full-refund condition in front of it. |

### Send Email is the transactional node

It takes an address, a subject and a body, and sends them. It asks nobody whether the
recipient agreed to be mailed, whether the address is suppressed, whether the person has
opted out, or how much mail they have already had this week — because a password reset,
a booking confirmation and an alert to your own team must go out regardless of all four.
For the same reason it adds no unsubscribe link and no sender identification.

**Marketing mail needs all of that**, so it needs a different node.
[`goldnead/statamic-marketing`](https://github.com/goldnead/statamic-marketing) contributes
**Send Marketing Email** (`marketing.send_email`), which runs the send through consent,
suppression, opt-out and the frequency cap in that order and whose mails carry the
unsubscribe link and postal line from the campaign layout. A mail that is genuinely
transactional but happens to go to a subscriber belongs there too, classified
`transactional` — that exempts it from the cap and keeps the gates.

This is not only advice. With the marketing addon installed, Send Email **refuses** a mail
addressed to the person a marketing run is about (a *Subscriber Confirmed* or
*Unsubscribed* trigger, sending to that same subscriber) and names the node to use
instead. A mail to any other address in the same flow — the unsubscribe alert to your
team, the "campaign finished" notice — is untouched. Sites that need the old behaviour
can set `automations.send_email.refuse_marketing_recipients` to `false`; every send the
switch then lets through is written to the log.

There is a second route to the same mail: a flow with no marketing trigger that
**subscribes** an address itself (*Subscribe to List*) and then writes to it. That one is
only **warned** about, because the identical graph is also how a site delivers a file
somebody requested when it subscribes them first. Nothing in the run tells the two apart,
and refusing on a guess would break working flows — so the warning names the node to move
to and the mail goes out.

## Templates

Eight curated templates ship with the addon — each one is **copied** into a user-owned automation when installed, so updates to the addon never silently change your existing flows.

- **New Lead Notification** — email the admin when a LeadHub lead is created
- **Form Submission to Webhook** — forward submissions to an external URL
- **Qualified Lead to CRM** — push qualified leads + add note + schedule follow-up
- **Workshop Inquiry Flow** — capture, tag, notify, schedule follow-up
- **Lead Magnet Delivery** — send the requested file, create a tagged lead, log the delivery. The mail answers the request and nothing more; a follow-up needs a subscription and the marketing send node
- **Follow-up Reminder** — daily reminders for due follow-ups
- **Entry Published Notification** — webhook on collection publish (Slack-friendly)
- **Webhook Failure Alert** — admin email when a destination keeps failing

## Activity

For a saved automation, the builder has a third view next to **Flow** and **Mails** (the
list of what a sequence sends), on the same switch in its header: **Activity**. It answers
where people are in the flow, what each step did, and who is still inside it. It needs the
`view automation runs` permission, the export included. Before the first real run it says
so, rather than showing a wall of zeroes.

- **Numbers on the canvas.** Every node card carries how many runs reached it, got through
  it and failed on it. A node nothing has run through yet shows nothing at all — not a
  zero. A fresh automation should not look like a broken one.
- **A funnel with a timeframe** (last 7 / 30 / 90 days, or all time): enrolled, in progress,
  ran to the end, exited, failed. It shows **where** people stop, not only how many did.
- **A log** of node runs, filtered by step, outcome and timeframe, paginated on the server
  rather than truncated at a fixed row count — plus a **CSV export** of the same selection.
- **In the workflow** — who is inside the automation right now, since when, and at which
  step. Runs that are about nobody (a scheduled run, a webhook that carried no address) are
  counted below the list instead of being dropped from it silently.

Two things about what the numbers mean, because they decide how the screen reads:

**Runs are counted, not rows.** A run is one enrolment: one subject, one pass through the
automation. A loop writes one row per body node per iteration, and a wait-until node is
written again when the run resumes — counted as rows, a step reported many times over, and
since the bars are drawn against the busiest node, every other step shrank against it. That
drew a collapse exactly where none had happened.

**"In the workflow" has no timeframe.** The question is who is in the flow *now*, and that
is not a question about a period. Windowed, somebody enrolled 40 days ago and parked in a
60-day wait fell out of the list at the default "last 30 days", and out of the count beside
it, so nothing on screen suggested anyone was missing.

Four endpoints answer with data, never with a page, all under the automation:

```
GET /cp/automations/api/automations/{id}/activity             # funnel + per-node numbers
GET /cp/automations/api/automations/{id}/activity/node-runs   # the log, paginated
GET /cp/automations/api/automations/{id}/activity/export      # the same selection as CSV
GET /cp/automations/api/automations/{id}/activity/subjects    # who is in the flow now
```

The migration that comes with this adds `automation_uuid` and `is_test` to
`automation_node_runs`. Both are decided on the parent run and copied down when it is
created: `is_test` is needed in the **filter**, not as a label, and without the copies every
one of these figures would need a join back to the parent.

## Works with

Automations is the **orchestration layer** in a small family of addons. Each one owns a different concern:

- **statamic-automations** — orchestration: multi-step workflows (triggers → conditions → actions) built visually in the CP.
- **[statamic-webhook-manager](https://github.com/goldnead/statamic-webhook-manager)** — transport: reliable HTTP in and out (delivery, retries, auth, signing, logging). Automations can delegate its webhook delivery to it.
- **[statamic-leadhub](https://github.com/goldnead/statamic-leadhub)** — CRM: contacts, follow-ups and opportunities whose events become automation triggers.

Note that both Automations and Webhook Manager can react to the same Statamic events (e.g. an entry save). Pick **one place per concern**: if a save should just fire a webhook, configure it in Webhook Manager; if it should run a multi-step workflow, build it here — don't wire the same event in both.

## Optional integrations

Sister addons are detected automatically through `class_exists`. The package keeps working without them.

**Which brand runs.** With `brand-context.multi_brand` on, a sister addon's event starts the
automations of the brand it belongs to, not of the brand that happens to be current: an explicit
`brandId` on the event, else `brand_id` on the subscription, payment, partner, commission or grant it
carries, else (course events) the site of the course entry via `brand-context.sites`. A scheduler
without a brand and a webhook that fell back to the default brand both land in the right place. An
event with no brand while none is current starts nothing and logs a warning.

| Integration | Class | Adds |
|---|---|---|
| Webhook Manager | `Goldnead\WebhookManager\Facades\WebhookManager` | "Send Webhook (via Webhook Manager)" action with Webhook Manager destinations |
| LeadHub | `Goldnead\Leadhub\Facades\LeadHub` | 5 LeadHub triggers + 7 LeadHub actions |
| Funnels | `Goldnead\StatamicFunnels\Models\Funnel` | 6 funnel triggers |
| Payments | `Goldnead\StatamicPayments\Models\Payment` | 20 payment triggers |
| Offers | `Goldnead\StatamicOffers\Models\Offer` | 8 offer triggers, and the offer and pricing option pickers on the payment triggers |
| Courses | `Goldnead\Courses\ServiceProvider` | 12 course triggers |
| Affiliates | `Goldnead\Affiliates\ServiceProvider` | 4 partner triggers |

**Funnels map.** statamic-funnels can point its map at an automation. A card shows the automation's name, whether it is on, a link to its editor and the runs started over the period (test runs left out). The map stores only the automation's handle; everything else is read here each time the map is shown.
| Entitlements | `Goldnead\Entitlements\EntitlementManager` | 5 entitlement triggers + 2 actions |
| Booking | `Goldnead\StatamicBooking\Models\Booking` | 4 booking triggers |
| Invoices | `Goldnead\Invoices\InvoiceWriter` | 3 invoice triggers + 2 actions |

**cal.com is the exception**: not an addon, not detected, no dependency. The connector brings its
own route, signature check, replay guard and redelivery guard, and registers its five triggers like
any other built-in node. It needs one thing to work: `STATAMIC_AUTOMATIONS_CALCOM_SECRET`. Without
it the route accepts nothing rather than everything. Triggers only for now; a cal.com action would
need an API key, which is a different credential in a different place.
See [docs/integrations.md](docs/integrations.md#calcom).

Class names are configurable in `config/automations.php` under `integrations`, so you can swap implementations or use a fork.

Two actions you might expect are deliberately missing. **There is no refund action**: the payments
addon cannot ask a provider for a refund, it can only record one that already happened in the
provider's own dashboard, so an action by that name would move no money while writing a refunded
amount and firing the refund event, which makes the invoices addon issue a credit note for money
that never went back. **There are no booking actions**: the booking addon exposes no public way to
create, move or cancel a booking, and writing to its table directly would bypass its idempotency
key and fire none of its events.

### Sent mail on the contact's timeline

With LeadHub installed, a **Send Email** step writes an entry onto the recipient's contact
timeline, so the contact screen can answer "what has this person had from us" including the
mails that never went out as a campaign — often the first ones somebody ever gets.

What the entry **cannot** say, it says itself: an automation's mail goes out through the
mailer, not through marketing's tracked send path. No pixel, no rewritten links, so there is
no open and no click to report. One entry, _sent_, with that note on it. A timeline that
stayed quiet about it would read as "never opened", which is a different and untrue thing.

- **Only for contacts that already exist.** A mail to an address with no contact leaves no
  trace; creating a record here would be the automation quietly filing people.
- **Never fatal.** It hangs off the end of a send that has already succeeded, so a CRM
  mid-upgrade cannot turn a delivered mail into a failed step.
- **Test runs write nothing**, including with `test_mode.send_real_emails` turned on.
- **No class name of the sibling addon appears in this path.** It all goes through
  `Integrations\LeadHub\LeadHubAdapter`, which answers "not installed" without an error —
  that is what keeps the integration optional.
- `marketing.send_email` stays out of it and reports itself, or every such mail would stand
  on the contact twice.

Turn it off with `automations.timeline.enabled`.

## Connections

**Automations → Connections** lets a CP user wire up an external service without code. It needs the permission `manage automation connections`.

- **Connection:** name, handle, base URL, timeout, default headers and a test path. Auth is `none`, `bearer`, `basic` or a custom `header`. Credentials are stored encrypted (`encrypted:array`), never sent back to the browser (a placeholder stands in; empty on save keeps the stored value), and *Test connection* answers with status and duration only, never the body.
- **Operation:** method, path, URL parameters and a JSON body built from key/value rows, all fed by the operation's inputs as `{{ input.x }}`. Output fields map dot paths of the JSON answer (`message_id` → `ts`). A non-2xx status fails the step unless *Fail on an error status* is switched off.
- **Raw requests (2.23):** the method can be any HTTP token (`REPORT`, `PROPFIND`, …). *Request content* switches from JSON rows to a raw text template with its own content type, where `{{ input.x }}` inserts text, `{{ input.x | json }}` a JSON literal and `{{ input.x | xml }}` an XML-escaped value. Operation *Headers* (templated, e.g. `Depth` → `1`) go on top of the connection's default headers; the connection's auth always wins.
- **Response format (2.23):** `auto` (by Content-Type), `json`, `xml` or `text`. XML is read into an array without namespaces, so `multistatus.response.0.href` works as an output path; an element that repeats becomes a list. The output also carries `headers`, lowercased and masked (`{{ node.headers.etag }}`), without `set-cookie`.
- **In the builder:** each operation is an action `connection.<connection>.<operation>`, grouped under the connection's name. Its output is `status`, the mapped fields, `headers` and `body`. Test runs send nothing and show a preview with header names only.

A connection is also the credential for the built-in **CalDAV** actions (`caldav.find_events`, `caldav.upsert_description_block`): base URL = the calendar collection, Basic auth with an app password. See [docs/integrations.md](docs/integrations.md#caldav).

Security: the base URL must resolve to a public address, checked on save and before every call, with the call pinned to the checked IP; `STATAMIC_AUTOMATIONS_CONNECTIONS_ALLOW_PRIVATE_HOSTS=true` lifts that for a local service. Redirects are not followed. Credentials are applied only at call time, so they never reach the run log, and a service echoing one back gets it masked as `••••`.

Full guide with a Slack example: <https://docs.adriangoldner.dev/automations/connections>.

## Extending Automations

The addon exposes a full public extensibility API. A third-party addon (or your host app) registers custom nodes and data sources from any service provider's `boot()` — the very same surface the built-ins are registered through. Server-registered nodes appear in the CP node library with **no frontend build**, and their `schema()` becomes the config form automatically.

```php
use Goldnead\StatamicAutomations\Facades\Automations;

public function boot(): void
{
    // Nodes — handle-less overload reads ::handle() from the class.
    Automations::registerAction(SendToInternalApiAction::class);
    Automations::registerTrigger(InvoicePaidTrigger::class);
    Automations::registerLogicNode(BusinessHoursGate::class);

    // Populate a custom <select> picker (options_source: 'shop.products').
    Automations::registerOptionSource('shop.products', fn ($request) =>
        \App\Models\Product::all()->map(fn ($p) => ['value' => $p->id, 'label' => $p->name])->all()
    );

    // Turn any application event into a trigger — one call registers the node
    // AND subscribes a listener that funnels the event into the dispatcher.
    Automations::registerEventTrigger(\App\Events\OrderShipped::class, [
        'handle' => 'order_shipped',
        'label' => 'Order Shipped',
        'group' => 'Shop',
        'payload' => 'order',                                   // → {{ order.id }}
        'output_schema' => ['order' => ['id' => 'string', 'total' => 'number']],
    ]);
}
```

Custom **actions** implement `AutomationAction`, **triggers** `AutomationTrigger`, **logic nodes** `AutomationLogicNode` (all extend the shared `AutomationNode`). Event triggers can also be declared config-only in `config/automations.php` under `event_triggers`. A malformed registration throws immediately (`Automations::describe()`), never silently no-ops.

Full documentation — interface definitions, the schema-field vocabulary, option-source reference and worked copy-paste examples for every extension point — lives at <https://docs.adriangoldner.dev/automations/extending>.

### Asking who is inside a sequence

Every trigger has a **Pauses the newsletter** toggle (off by default; node config key `_pauses_newsletter`). A sender that broadcasts to a list can ask which of its recipients are currently inside a flagged automation, and leave them out:

```php
use Goldnead\StatamicAutomations\Facades\Automations;

Automations::subjectInPausingRun('jane@example.com');                       // bool
Automations::subjectsInPausingRuns(['jane@example.com', 'john@example.com']); // list<string>, lower-cased
```

"Inside" means a run in `queued`, `running` or `waiting` (a run parked on a delay or a course lesson counts for as long as it waits); finished, stopped, failed, cancelled and test runs do not. The subject is the run's `subject_key`, normally the lower-cased address. Automations only answers; what the sender does with it is up to the sender (statamic-marketing skips them, with a per-campaign override).

## Export & Import

Every automation can be exported to a portable JSON file (schema-versioned), and re-imported in any environment:

- **Export**: `GET /cp/automations/api/automations/{id}/export` (or click _Export_ in the builder topbar)
- **Import**: drop a JSON file on `/cp/automations/import`
- **File sync**: optionally store automations in `resources/automations/{handle}.json` for Git-based versioning

Imports always create new automations (never silently overwrite), start disabled, and surface warnings for missing integrations or unknown node types.

## Configuration

See [`config/automations.php`](config/automations.php). Highlights:

- `queue` / `queue_connection` — dedicated queue for automation runs
- `runs.prune_after_days` — default 30. Setting it to `null` in the file disables pruning entirely; the Control Panel field will not go below 1, on purpose
- `test_mode.*` — fine-grained switches for what runs during a test (default: nothing real)
- `security.redact_keys` — patterns redacted in run logs
- `integrations.*` — class names for sister addon detection
- `file_storage.path` — where exported JSON files are written
- `send_email.refuse_marketing_recipients` — default `true`; see [Send Email](#send-email-is-the-transactional-node)
- `timeline.enabled` — default `true`; whether a sent mail is written onto the recipient's LeadHub timeline

### Settings in the Control Panel

Part of that file can also be changed under **Settings → Addon settings** in the Control
Panel (permission: `manage automation settings`): queue name and connection, run retention
and how long failed runs are kept, whether the full context is stored and encrypted, all five
test-mode switches, and the redaction list.

That screen is not this addon's any more. It belongs to
[`goldnead/statamic-brand-context`](https://github.com/goldnead/statamic-brand-context), which
draws one page for the whole suite — one section per installed addon, this one included. The
old address, `/cp/automations/settings`, redirects there. The change also fixes a defect this
addon shipped with: settings are now stored **per brand**, where the old table had no brand
column and two brands on one install silently shared a value.

Only the **difference** to the config file is stored, one row per changed key in
`brand_settings`. A value set back to what the file says deletes its row again, so the
config file stays the default and a later release can still move it. An install that never
opens the screen behaves exactly as before. The other side of that: if a value in
`config/automations.php` does not match what the site actually does, look here first —
editing the file will not move a key somebody has already overridden.

The overrides are pushed onto the live config **at boot**, not in a CP middleware. A queue
worker that starts hours later boots the same way and sees them; a setting that held only for
web requests would be one that appears to work and does not where the work happens. This addon
announces its settings to the shared layer in its own `boot()`; brand-context applies them once
every provider has had the chance to register.

Nothing is applied while `config:cache` builds its file. A baked override would outlive the
row it came from — deleting a setting would have no effect until somebody ran `config:clear`
— and it would also make the next boot read the baked value as the packaged default, so a
value reset to the file's own default would be stored rather than deleted. Caching your
config is safe; every process applies the overrides on its own boot.

Not editable there, on purpose:

- anything resolved from `env()` — a key in the database would sit in a backup instead of the
  secret store.
- `storage.driver` — it decides where automations live, and cannot be switched under a
  running install without moving them first.
- `integrations` — not a setting but a detection: whether a sibling addon is installed is
  decided by Composer, so a control here would be a switch that does nothing. It is shown
  read-only on the **Automations dashboard**, which is where it moved when the settings screen
  became the suite's.

### Upgrading from a release before 2026-09-06

`migrate` carries every row of the old `automation_settings` table into `brand_settings`,
under the namespace `automations` and on the default brand — the only honest reading of a
value that was set when brands did not apply. Nothing is lost and nothing has to be re-entered.

`automation_settings` is **left in place** for one minor version. Dropping it in the same
release that stops reading it would mean a `migrate:rollback` comes up with every setting
silently back at its packaged default. It goes in the next minor, together with the
`/cp/automations/settings` redirect.

## Personal data

The addon stores personal data as a by-product of running automations, and it is worth
knowing where before a deletion request arrives.

| What | Where | Removed by |
|---|---|---|
| The address a run is about, lower-cased (`subject_key`) | `automation_runs` | `php artisan automations:prune`, per `runs.prune_after_days` |
| Trigger context and node input / output payloads — whatever the form, entry or webhook carried | `automation_runs.context`, `automation_node_runs.input` / `.output` | the same pruning; node runs are deleted with their run |
| One entry per mail an automation sent | the contact's timeline **in LeadHub**, not in a table here | deleting the contact or the entry in LeadHub |

Before a payload is written, keys matching `security.redact_keys` are replaced with
`[REDACTED]`, and `runs.encrypt_context` encrypts the stored context at rest.
`runs.store_full_context` set to `false` keeps only what a run needs to be read back, and
`timeline.enabled` set to `false` stops the timeline entry being written at all.

Deletion is `php artisan automations:prune` (default 30 days, `--dry-run` first to see the
count, `--days` to override); schedule it if you want it to happen without being asked.
Nothing leaves the site except through integrations you configured yourself.

## Testing

```bash
composer test          # or: vendor/bin/pest
```

The package ships with unit + feature tests for the engine, validators, integrations, exporter/importer, registries and the CP API.

### Component tests (Vitest)

```bash
npm test               # or: npx vitest run   /   npx vitest  (watch)
npm run test:js        # the older node:test suite for pure builder functions
```

PHPUnit reaches the route, the FormRequest, the controller and the props it
hands to Inertia. `tests/js/*.test.mjs` reaches the builder's pure functions
(auto-layout, history, validation, icons). Neither could execute a line of the
component logic in between — a `.toLowerCase()` on a value the backend also
stores as an array, or a `??` that should have been a `||`, throws or renders
wrong at mount time and nowhere else.

- Vitest reads the same `vite.config.js`. Under `VITEST` the Statamic Vite
  plugin is swapped for the plain Vue plugin, because the former rewrites
  `vue` to `window.Vue` — correct for the CP bundle, fatal in a test process.
- `@statamic/cms/ui` and `@statamic/cms/inertia` are shims that destructure a
  global `__STATAMIC__` at import time. `tests/js/setup.js` installs it before
  any test module loads and answers every requested name with a stub that
  mirrors its scalar attributes into the DOM
  (`<div data-stub="Badge" data-attr-variant="success">`), so a test can assert
  what a component was handed without pinning the CP's real markup.
- Component tests live in `tests/js/**/*.test.js`; the pure-function suite stays
  in `tests/js/*.test.mjs` and is run by `npm run test:js`.

### The whole suite against MySQL

```bash
mysql -e 'CREATE DATABASE automations_test'
vendor/bin/pest -c phpunit.mysql.xml
```

The default run is in-memory SQLite, which has no InnoDB key-length limit, no
per-character byte cost and no fixed column widths — so it cannot see the class
of defect that took `statamic-notifications` v1.0.3 down on production.
`tests/Unit/IndexKeyLengthTest.php` closes that gap without a server: it
compiles this package's own migration files through Laravel's MySQL grammar in
pretend mode and measures every index the way InnoDB would, plus asserts
headroom and that no unique covers a nullable column. `phpunit.mysql.xml` is
for the run that proves the compiled DDL and the real engine agree.

## Documentation

The user documentation lives at **<https://docs.adriangoldner.dev/automations/>**.

| Document | Topic |
|---|---|
| [Installation](https://docs.adriangoldner.dev/automations/installation) | Install, requirements, queue setup |
| [Building an automation](https://docs.adriangoldner.dev/automations/building) | The builder, step by step |
| [Concepts](https://docs.adriangoldner.dev/automations/concepts) | Triggers, logic, actions, context |
| [Nodes](https://docs.adriangoldner.dev/automations/nodes) | Every built-in node and its config |
| [Templates](https://docs.adriangoldner.dev/automations/templates) | Catalog of every built-in template |
| [Runs](https://docs.adriangoldner.dev/automations/runs) | Run logs, retries, partial retries |
| [Export / import](https://docs.adriangoldner.dev/automations/export-import) | JSON moves and `automations:sync` |
| [Configuration](https://docs.adriangoldner.dev/automations/configuration) | Every config key |
| [Integrations](https://docs.adriangoldner.dev/automations/integrations) | LeadHub, Webhook Manager, Marketing |
| [Connections](https://docs.adriangoldner.dev/automations/connections) | External APIs as actions, set up in the CP |
| [Extending](https://docs.adriangoldner.dev/automations/extending) | Custom triggers, actions, conditions |
| [Reference](https://docs.adriangoldner.dev/automations/reference) | The CP JSON API |
| [Sequences](https://docs.adriangoldner.dev/automations/sequences) | The mail list, the linearity rule, re-entry, enrollment numbers |
| [Troubleshooting](https://docs.adriangoldner.dev/automations/troubleshooting) | When something does not fire |
| [Changelog](CHANGELOG.md) | Versioned release notes |

Absolute links on purpose: `/docs` is `export-ignore`d, so a relative `docs/*.md` link is
dead in the Composer tarball a customer actually installs.

## Status

Shipping since v1.0.0; see the [changelog](CHANGELOG.md) for what changed when.

The PHP suite is Pest on `orchestra/testbench`, booted through Statamic's `AddonTestCase`;
the JS side is `node --test` for the pure composables and Vitest + `@vue/test-utils` for
mounted components. What each covers, and how to run them, is under
[Testing](#testing). CI runs Pest across PHP 8.2 / 8.3 / 8.4 ×
Laravel 12 / 13, a `--prefer-lowest` leg, a MySQL leg, both JS runners, Pint and PHPStan,
and a job that rebuilds the committed CP bundle and fails if it drifted from source.

Out of scope for v1, per the PRD non-goals: code nodes and arbitrary loop detection inside
branches.

## License

Commercial software, licensed (not sold) through the Statamic Marketplace.
See [LICENSE](LICENSE). © 2026 Adrian Goldner.
