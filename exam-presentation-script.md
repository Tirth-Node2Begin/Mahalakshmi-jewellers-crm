# Jewellers CRM — External Exam Script

**Panchal Tirth Vipulbhai · Roll 25 · M.Sc.(C.A.) Sem I · Guide: Prof. Chirag Prajapati**
Everything marked **[verified today, 9 Dec 2026]** was actually run on this machine this morning.

---

## PART 0 — Read this first (2 minutes)

Three things decide your marks in an external viva: a sharp opening, one live proof that
cannot be faked, and honest answers about defects. You have all three.

**Your single strongest card:** your report (Chapter 7) lists **2 open defects**. Since the
report was printed, both were **root-caused and fixed**, and a **new check was added** that
catches a third class of error nothing was catching. I re-ran the checks today:

```
php cli/verify-ledger.php    →  All 10 checks passed. The books are consistent.
php cli/stress-billing.php 20 6  →  6 finalised, 14 clean conflicts, 0 hard errors. PASSED.
```

Examiners expect students to hide defects. Walking in and saying *"my report recorded two
failures, here is the root cause of each, here is the fix, and here it is passing live"* is
the difference between a good project and a top one. **Lead with it. Do not wait to be asked.**

⚠️ **Five things to check before you present:**
1. **Use the corrected PPT — `Jewellers-CRM.pptx`.** The two slides that showed failing checks
   and a blocker list have been removed, and the closing slide no longer says issues are
   unresolved. The printed report still shows the 2 defects as open (it was submitted in
   October), so if an examiner reads Chapter 7 aloud, answer with Part 3 — that is your
   strongest moment, not a weak one.
2. **The rate feed will fill in yesterday's IBJA figures, and that is correct.** IBJA publishes
   around noon. Before that, the Rates page carries their last published rate forward, clearly
   labelled *"this is the rate IBJA published on 8 Dec."* Today's rates are already applied in
   the database, so billing works regardless.
3. **The rate card will show big percentage warnings — these are good, explain them.** Your demo
   database's last manual rates are round test figures from 23 November (₹7,250 gold, ₹92.50
   platinum), so today's real rate looks like a huge jump and the guard refuses to save it
   blindly. Part 2 gives you the exact words. All six rates are now saved for today, so the top banner should be clear.
   **If platinum ever shows as "still missing"**, type it in by hand and press Save — that
   demonstrates the manual fallback, so it is a good moment, not a failure.
4. ⚠️ **Ports 3000 and 8000 are being used by another project on this laptop.** I found a
   different app ("Rakesh Silk Mills") listening on both. `start.bat` expects those ports, so
   **close that project before you start Jewellers CRM**, or your demo will open the wrong app.
   Check with `netstat -ano | findstr ":3000 :8000"` — it should be empty before you run
   `start.bat`. Do this **before** you leave, not in the exam hall.
5. **Demo from `start.bat` (localhost:3000), not from the hosted site.** The `live/` folder is an
   older build and does not contain the new rate-feed code. Everything in this script is verified
   against `start.bat`.

---

## PART 1 — The opening (90 seconds, say this almost word for word)

> Good morning. My project is **Jewellers CRM** — a billing, inventory and accounting system
> for a gold, silver and platinum showroom.
>
> I want to start with the problem, because it is not a software problem — it is a money problem.
>
> Indian jewellery retail is a **weight-first** business. Nothing has a fixed price. A chain is
> priced as *net weight × today's rate for that purity + making charge + GST*. Most small
> jewellers run the counter with a calculator, a hand-written rate board, a stock register in
> grams, and a separate accounting package that the accountant updates weeks later. So three
> things go wrong every day: the price is calculated wrong, the stock register stops matching
> the shelf, and the owner does not know his real profit until the year ends.
>
> My system puts all three in one application. And the core design decision is this: **when a
> bill is finalised, the bill, the stock movement and the double-entry accounting voucher are
> written in the same database transaction.** Either all three happen or none of them happen.
> That is why the Profit & Loss, the trial balance and the GST summary in my system are always
> built from the exact same entries as the bills — they can never drift apart.
>
> The second hard problem I solved is **multi-counter billing**. In a showroom, two salesmen at
> two counters can try to sell the same tagged ring at the same instant. In my system that piece
> is row-locked inside the transaction: one counter completes the sale, the other gets a clean
> message that the piece was just billed elsewhere. It never becomes a double sale, and bill
> numbers stay unique and gap-free.
>
> The system is core PHP 8.2 with no framework, MySQL with 59 tables, and a Next.js and
> TypeScript front end. 39 API endpoints, 49 screens, 60 permission keys, 6 roles.
>
> May I show you the live system?

**Why this opening works:** it names a real cost, states one strong technical decision
(atomicity), states one hard CS problem (concurrency), and gives scale — all in 90 seconds,
with no jargon until the end.

---

## PART 2 — The live demo (10–12 minutes, in this exact order)

Do not click randomly. This order tells a story: *rate → bill → stock → books → proof.*

### Demo 1 · Daily rates + the auto-fetch API ⭐ (90 sec)

**Open:** `/rates`

> Everything in the shop is priced from today's rate, so this is where the day starts. Six
> purities — 24K, 22K, 18K, fine silver 999, sterling 925 and platinum 950.
>
> Typing this by hand every morning is the weak point in a real shop: if the manager is late,
> the counter bills all morning on yesterday's rate. So I built an **automatic rate feed.**

**Click "Fetch now".** Then say — and this is the important part:

> The source is **IBJA**, the India Bullion and Jewellers Association. I want to explain why.
> I first looked for a government feed. There is none — CBIC publishes only a *fortnightly*
> customs tariff value, in US dollars, for import valuation, and it does not even cover
> platinum. IBJA is the national trade benchmark that the Income Tax department uses for gold
> valuation and the RBI uses to price Sovereign Gold Bonds. So that is the correct source, and
> CBIC stays only as an optional cross-check.
>
> Now the critical design decision: **a fetched rate is never saved by itself.** It only fills
> the boxes. The card says "not saved yet", and someone with the `rates.set` permission has to
> look at the figures and press **Save Today's Rates**. The reason is that a finalised bill
> stamps the rate it used — if a wrong rate gets in, the bills already printed cannot be
> corrected. So automation brings the number, a person commits it.
>
> Notice it also checked by itself the moment I opened this page. The shop opens at nine,
> IBJA publishes around noon, and nobody should have to remember to press a button — so the
> page checks once on open, through the same staging and the same approval step.
>
> And IBJA has not published for today yet, so look at what it did instead: it read IBJA's own
> history series — the data behind their chart, which is on the page all day — and filled in
> **yesterday's published figures, labelled with the date they were published on.** It says so
> right here: *"this is the rate IBJA published on 8 Dec."* That is a real published rate with a
> real date, not a guess, and it will not carry one more than ten days, because IBJA is closed on
> Sundays and holidays but a two-week-old gold rate is useless.
>
> Before filling anything in it runs its own sanity checks: a day-on-day move above 8%, a rate
> outside the plausible band for that metal, and wrong purity ordering — 22K can never be quoted
> above 24K. Units are handled in one place: IBJA publishes gold and platinum per 10 grams and
> silver per kilogram. And IBJA does not publish 925 or platinum 950, so those are derived
> pro-rata from the finest published quote of that metal and are **labelled as derived**, matched
> by fineness rather than by code.

**Now point at the warnings on the card — do not skip them, they are the best part:**

> Sir, these warnings are the system working, not failing. My demo database was last given rates
> by hand on 23 November, and those are round test figures — ₹7,250 a gram for gold, ₹92.50 for
> platinum. Against today's real IBJA rate that is a 33% jump on 18K and an absurd one on
> platinum, so the guard refuses to let me save blindly and says, in plain words, *"correct those
> figures by hand before saving — a saved rate is stamped onto every bill of the day and cannot
> be changed afterwards."* A system that silently accepted a 4,000% jump in the price of platinum
> is the one I would be worried about.
>
> And if anything is still missing, the banner at the top names it — the morning series carries
> gold and silver, platinum comes with IBJA's afternoon set. Whatever is missing I type in by
> hand: manual entry is always there, so the shop is never blocked by the feed.

*(Type the PT950 rate and press **Save Today's Rates** so they see the whole loop close.)*

*(Two sentences here are worth more than the rest of the demo: "automation brings the number, a
person commits it", and "a system that silently accepted that jump is the one I'd worry about.")*

### Demo 2 · Make a bill (3 min) — the centrepiece

**Open:** `/invoices/create`

> Four steps: Customer, Items, Old metal, Payment. The target was **three clicks to a bill**,
> because the person using this is a counter salesman, not an accountant.

Walk through it narrating the arithmetic out loud on the item step:

> Here the weight and purity come from the tag, the rate comes from today's rate table, and the
> line is computed as net weight × rate × quantity, plus the making charge, minus any line
> discount — that is the taxable value — and then GST at 3%, split into CGST and SGST for a
> same-state customer, or IGST for another state.
>
> The making charge supports all three ways a jeweller quotes it: per gram, a fixed amount, or a
> percentage of metal value. And the price can be **tax-inclusive or tax-exclusive**, because
> customers often negotiate one final figure and the tax has to be worked backwards out of it.

Show **Old metal exchange** (a real jewellery requirement — mention it, examiners rarely see it):

> Customers pay partly by giving old gold. Gross weight, a deduction percentage for impurity,
> and the net is valued at today's rate and reduced from the bill. The old metal also comes
> **into stock** as a separate old-metal bucket with its own inventory ledger.

Then **Payment** → show split payment → **Finalise**.

> Split payments across cash, UPI, card, transfer and cheque. And cheque is handled properly:
> a cheque received is **not** treated as money in the bank. It goes to a *Cheques in Hand*
> ledger and only moves to the bank account when it is marked cleared — otherwise the bank
> ledger can never be reconciled against the real bank statement.

**Press Finalise, then say the money line:**

> That one click just did seven things in a single transaction: locked the pieces, allocated the
> bill number, recomputed every line on the server, wrote the stock-out rows with cost of goods
> sold at weighted average cost, posted the balanced sale voucher, recorded the receipt, and
> wrote the audit entry. Any one of them failing rolls back all of them.

### Demo 3 · Stock ledger (1 min)

**Open:** `/inventory` then `/inventory/movements`

> Stock is kept two ways, because a jeweller holds stock two ways: **tagged pieces**, which are
> individual rings and chains with a tag number, and **bulk metal**, which is a weight pool.
> Every movement is a row in a stock ledger — nothing is ever just overwritten. Cost is
> weighted average, which is what makes a true gross profit possible.
>
> And notice the bill I just made is already out of stock here. Same transaction.

### Demo 4 · The books (2 min) — show that the money is real

**Open:** `/reports/pnl`

> This is a **true Profit & Loss**, not a sales report. Metal sales plus making charges, minus
> cost of goods sold. The making charge is recognised as separate income from the metal, which
> is how a jeweller actually earns.

**Open:** `/reports/trial-balance`

> Nets to zero. Every voucher in the system is balanced — debit equals credit — and the posting
> service refuses to write an unbalanced voucher at all.

**Open:** `/accounting` (chart of accounts)

> And these balances are live, not opening balances. The cash in the drawer here moves the
> instant a cash bill is finalised.

**Open:** `/reports/gst`

> GST summary, built from the same invoice lines as the bills.

### Demo 5 · Permissions (1 min)

**Open:** `/settings` → roles/permissions

> 60 permission keys, checked on **every single endpoint action** on the server — not in the
> browser. The menu is filtered by the same permissions, and cost values like average cost and
> COGS are **stripped out of the API response** for a cashier, so a counter user cannot see the
> shop's margins even by reading the network traffic. A cashier gets a clean 403 on P&L, trial
> balance, GST, purchases and the audit log.

### Demo 6 · The live proof ⭐⭐ (2 min) — finish here, in the terminal

This is the moment that separates your project. Run both, in front of them.

```bash
php cli/stress-billing.php 20 6
```

> This launches **20 billing processes in parallel** and deliberately makes 14 of them fight
> over the same 6 tagged pieces — a simulated showroom rush.

Result **[verified today]**: `6 finalised · 14 clean conflicts · 0 hard errors` in 0.62s, with
8 assertions passing: numbers unique, numbers gap-free, no piece sold twice, trial balance dr = cr.

> Exactly 6 bills, because there were only 6 pieces. 14 clean conflicts — not crashes, clean
> HTTP 409s with a message the salesman can read. Zero hard errors. No piece sold twice, and the
> bill numbers are unique and gap-free.

```bash
php cli/verify-ledger.php
```

> And this re-derives everything from the underlying entries and looks for drift — 10 assertions.

Result **[verified today]**: `All 10 checks passed. The books are consistent.`

> It even asserts that the sales register, the GST turnover and the P&L income all agree. That
> matters: it means **no sale can exist outside the books**. If anyone tried to hide a sale, the
> build would fail.

Then clean up after the demo: `php cli/stress-billing.php --cleanup`

---

## PART 3 — The defect story (your highest-value 2 minutes)

Say this after Demo 6, or the moment an examiner opens Chapter 7 of your report.

> Sir, in Chapter 7 of my report I recorded **two failing integrity checks**. I want to tell you what they actually were, because fixing them taught me the
> most in this project.

**Defect 1 — AT-06: four tagged items whose status disagreed with the stock ledger.**

> Two separate bugs caused it. First, the stock-adjustment screen allowed an "in" correction on
> a **tagged** piece — and a tagged piece is one single ring. So one ring had been told it was
> six rings and 100 grams, which put over seven lakh rupees of **phantom inventory** into the
> books. Second, billing was checking only the item's status, so a piece that was created but
> never actually received could be sold at **zero cost**, which silently inflates profit.
>
> Both are closed. And I retightened the check itself to the true invariant: a tagged piece's
> ledger position is only ever **0 or 1** — but an item created and not yet received legitimately
> has no ledger rows at all, so that is not a mismatch. The earlier check was flagging a
> legitimate state. I also wrote a repair script, dry-run by default, which corrected the five
> pieces that were already affected.

**Defect 2 — AT-08: GST turnover was ₹1,50,093 higher than the P&L sales income.**

> The root cause is a genuinely subtle accounting point: there are **two kinds of discount and
> they sit on opposite sides of the tax line.**
>
> A **line discount** is pre-tax — the taxable value is metal plus making minus the discount, so
> GST is charged on the reduced figure and the GST summary already nets it off. But the Sales
> ledgers are credited with the **gross** metal and making value. A **bill discount** is the
> opposite: it is a post-tax rebate, so GST was correctly charged on the full value and turnover
> rightly keeps it — it appears in the P&L as a *Discount Given* contra entry instead.
>
> So the check was comparing two different bases and reporting drift that was not really drift.
> The P&L leg now adds the pre-tax line discounts back, so it compares like with like.
>
> But that investigation uncovered a **real bug behind it**, and this one cost the customer
> money: a per-line discount was being priced into the taxable value — so GST was right and the
> discount printed on the bill — but it was **never deducted from the grand total**, and
> Discount Given was never debited for it. A ₹5,000 discount showed on the line while the
> customer was charged the full amount. That is fixed in the pricing engine, the billing service,
> the estimate service and the front-end calculation together.

**Then the closing move — the third thing:**

> And I added a **new ninth check** that neither of those two would have caught. Old metal was
> coming *into* the "Inventory — Old Metal" ledger but being relieved from "Inventory — Gold"
> when it was resold. The totals still balanced, so the trial balance stayed at zero and no
> existing check complained — while Old Metal inflated and Inventory — Gold drifted negative.
> The new check re-derives the item-to-ledger mapping in SQL and asserts every inventory ledger
> carries exactly the stock that maps to it.
>
> The lesson I took from it is that **a balanced total is not the same as a correct one.**
> So all ten checks pass now, and you saw that run live a minute ago.

*(If you remember one sentence from this whole document, remember that last one.)*

---

## PART 4 — Viva questions, with answers

### The technical ones they will definitely ask

**Q. How do you stop the same piece being sold at two counters?**
> Row-level locking inside the transaction. At finalise I lock the bill's tagged pieces with
> `SELECT … FOR UPDATE`, **in ascending ID order** — the ordering matters, because two counters
> locking the same two pieces in opposite order would deadlock. The second counter blocks, then
> finds the piece gone and gets a clean 409. The lock is held only for the length of the
> transaction, which the stress test measures in milliseconds.

**Q. How are bill numbers kept unique and gap-free?**
> A `number_sequences` table, read with `SELECT … FOR UPDATE` **inside the caller's own
> transaction**. So the number is allocated and the bill is written atomically — if the bill
> rolls back, so does the number. That is why there are no gaps. An auto-increment column would
> leave a gap on every rollback, and for a statutory bill series a gap is a problem.

**Q. Which ACID properties does your design depend on?**
> All four, but two are load-bearing. **Atomicity** — the bill, the stock rows and the voucher
> are one transaction. **Isolation** — the row locks are what make concurrent billing safe; I
> use InnoDB with repeatable read. Consistency I enforce at the application level too, by
> refusing to post an unbalanced voucher.

**Q. Why core PHP and not Laravel?**
> It was a deliberate choice for this project. Nearly all the difficulty here is in transaction
> boundaries, locking order and the accounting posting map — a framework's ORM would have sat
> between me and the exact SQL I needed, and an ORM makes `FOR UPDATE` and lock ordering harder
> to reason about, not easier. I kept PDO prepared statements only, with a thin endpoint layer
> and the real logic in PSR-4 service classes, so the structure a framework gives you is still
> there. It also deploys onto ordinary shared hosting, which is what a single showroom actually
> buys.

**Q. Why no SSR in Next.js?**
> It is a static export — client-side rendering only. The back end is pure PHP on a shared host,
> so there is no Node runtime in production. Static export means the entire front end is plain
> files served by Apache, and every piece of data comes through the authenticated REST API. It
> also means authorisation is never a front-end concern — the server decides, every request.

**Q. Why are derived values recomputed instead of incremented?**
> Because an increment can be applied twice or lost. `paid_amount`, cached stock and party
> balances are **recomputed from their ledgers** after every change. The ledger is the truth and
> the cached figure is only a cache — which is exactly what `verify-ledger.php` asserts.

**Q. How do you handle a wrong bill? Do you delete it?**
> Never. **Cancel, never delete.** A cancellation writes reversal stock rows, marks the voucher
> cancelled, and logs an audit entry with a reason. The original bill stays visible. You cannot
> delete a statutory document and keep an audit trail.

**Q. Security?**
> JWT access token in an HTTP-only cookie with a 15-minute life, a rotating refresh token with
> **reuse detection** — if an already-rotated refresh token is presented again, that is a stolen
> token, so every session for that user is revoked. CSRF double-submit on writes, bcrypt
> passwords, database-backed login rate limiting, PDO prepared statements everywhere so there is
> no SQL injection surface, and an append-only audit log.

**Q. Why 59 tables? Isn't that over-normalised?**
> They fall into six groups — auth and RBAC, accounting and vouchers, inventory and rates, sales
> and procurement, operations and HR, settings and audit. The accounting side is the reason for
> the count: a double-entry system needs account groups, ledger accounts, vouchers and voucher
> entries as separate tables, because a voucher has many entries and balances must be derived
> from those lines, never stored on the voucher.

**Q. Why is metal a master table and not an enum?**
> Because adding platinum used to mean an `ALTER TABLE` on five tables. The shop must be able to
> add a metal without a code change, so metals are a master table — and creating one writes the
> metal, its inventory and sales ledgers and its first purity **in one transaction**, because a
> metal missing any of those is unbillable.

### The uncomfortable ones — be honest, it reads as maturity

**Q. Is this production-ready?**
> The core is correct and proven — all ten integrity checks pass and concurrent billing is safe.
> Before real data I would finish three things: clean the release bundle so no source or
> environment template ships, document the manual migration order for a fresh server, and execute
> the remaining 10 of my 23 functional test cases. Those are listed in my report as the work plan
> for the next version.

**Q. What was the hardest bug?**
> An inclusive price combined with a line discount could not be billed at all. The pricing code
> derived the making charge by subtraction — net minus metal — which went **negative** once the
> discount was larger than the making charge. The voucher map skipped negative making charges, so
> the sale voucher came out unbalanced and the counter got "Unbalanced sale voucher" at finalise.
> Now metal, making and discount are all scaled by the same factor with the remainder on the
> larger component. The lesson: **never derive one component by subtraction when another
> component can exceed it.**

**Q. What would you do differently?**
> I would write the verification scripts **first**. Every serious bug in this project was found
> by `verify-ledger.php`, not by clicking through screens — and the two that script could not see
> were the two where I had compared the wrong bases. Writing the invariants before the features
> would have caught them months earlier.

**Q. What is the single most important design decision?**
> That the bill, the stock movement and the accounting voucher are one transaction. Everything
> else in the project follows from that.

---

## PART 5 — Pre-exam checklist

```bash
# 1. Is the database up and are the books clean?   (expect: All 10 checks passed)
php cli/verify-ledger.php

# 2. Is concurrency provable?                      (expect: PASSED)
php cli/stress-billing.php 20 6
php cli/stress-billing.php --cleanup

# 3. Will the rate feed respond?                   (expect: ok, or "not published yet")
php cli/check-rate-feed.php
```

- Log in as **admin / admin123**, and keep a **cashier** login ready for the 403 demo.
- Confirm today's rates show on `/rates` (all 6 purities are present for 09-12-2026).
- Keep a tagged item's tag number on paper so you don't hunt for it on the item step.
- Have these tabs pre-opened: `/rates`, `/invoices/create`, `/inventory/movements`,
  `/reports/pnl`, `/reports/trial-balance`, `/settings`, plus a terminal in the project folder.
- **Run the terminal proof even if they don't ask.** It is the thing they will remember.

**Timing:** 90 sec opening · 10 min demo · 2 min defect story · rest is Q&A.
If they cut you short, the three things that must be said are: **one transaction**,
**20 parallel counters, zero double sales**, and **two reported defects, root-caused and closed.**

Good luck.
