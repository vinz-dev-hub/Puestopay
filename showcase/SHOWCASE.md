## My system: PuestoPay: Public Market Stall Collection

**Developer:** Vinz Francis Magparoc (BSIT-3D)

### The problem
The Sta. Lumina public market has 120 stalls that pay daily fees to collectors, who issue paper tickets. Because everything is on paper, the market supervisor cannot verify the total daily collection, and stalls that fall behind on payments are only discovered during an audit. Collectors can also record the same payment twice, or collect from stalls that are not theirs, and nobody notices until the books are checked.

### What it does
PuestoPay records every daily payment per stall and automatically reports arrears (unpaid days), so the supervisor can see the collection and the delinquent stalls at any time.

| Module | What it does |
| --- | --- |
| Stall registry | Keeps each stall's number, vendor, daily rate, start date and assigned collector |
| Payment entry | Collectors record the daily payment for their assigned stalls |
| Daily collection summary | Shows the number of payments and the total collected per collector, per day |
| Arrears list | Lists the unpaid days and the amount owed for every stall, computed from its daily rate and start date |
| Monthly collection report | Shows the total collected for each day of a month, plus the month total |

**Rules enforced in PHP (not only in React):**
- Collectors can only record payments for their assigned stalls.
- Only the market supervisor can create or edit stalls, vendors, daily rates, collectors and collector assignments.
- A payment cannot be recorded twice for the same stall and day.

### How to use it
**1. Sign in.** Open the login page and use a demo account (password for all of them: `demo1234`).

| Account | Role | What you can try |
| --- | --- | --- |
| `supervisor` | Market supervisor | Manage stalls and collectors, view the arrears list and the monthly report |
| `collector1` | Collector | Record payments for your own stalls and see your daily summary |
| `collector2` | Collector | Same as above, with a different set of stalls |
| `collector3` | Collector | Same as above, with a different set of stalls |

**2. As a collector:**
1. Open **Payments** and pick the date.
2. Press **Record payment** on an unpaid stall. The status changes to **Paid**.
3. Open **Home** to see how many payments you recorded and how much you collected.

**3. As the market supervisor:**
1. **Home:** pick a date to see the total collected and the totals per collector.
2. **Stalls:** add a stall or edit its vendor, rate, collector and start date.
3. **Collectors:** add a collector account or edit their details.
4. **Arrears:** see which stalls have unpaid days, how much they owe, and which dates are unpaid.
5. **Monthly report:** pick a month to see the collection for each day.

**4. Try to break a rule.** Record a payment for the same stall and date twice, and the system refuses with a conflict message.