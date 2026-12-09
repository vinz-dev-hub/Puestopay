## My system: PuestoPay: Public Market Stall Collection

**Developer:** Vinz Francis Magparoc (BSIT-3D)

### The problem in my own words
The Sta. Lumina public market has 120 stalls that pay daily fees to collectors, who issue paper tickets. Because everything is on paper, the market supervisor cannot verify the total daily collection, and stalls that fall behind on payments are only discovered during an audit. PuestoPay records every daily payment per stall and automatically reports arrears (unpaid days) so the supervisor can see the collection and the delinquent stalls at any time.

### Roles
| Role | What they can do |
| --- | --- |
| Collector | Logs in and records daily payments for their assigned stalls only. Can view the daily collection summary for their own payments. |
| Market supervisor | Manages stalls, vendors, daily rates, collectors and collector assignments. Can view all payments, the daily collection summary per collector, the arrears list and the monthly collection report. |

### Resources (my database tables)
| Resource | Fields |
| --- | --- |
| users | id, username, password_hash, role (collector / supervisor), created_at |
| collectors | id, user_id, full_name, contact_number, created_at |
| stalls | id, stall_number, vendor_name, daily_rate, collector_id, created_at |
| payments | id, stall_id, collector_id, payment_date, amount, created_at (unique on stall_id + payment_date) |

### Key feature
Arrears per stall: the system counts the days a stall has not paid by comparing its daily rate and start date against the payments recorded, and lists the unpaid days and amount owed. This must be computed and enforced in PHP, because the same server-side check also blocks duplicate payments for the same stall and day and prevents a collector from recording payments for stalls that are not assigned to them. React alone could be bypassed.

### Rules (who can do what)
- Collectors can only record payments for their assigned stalls.
- Only the market supervisor can create, edit or delete stalls, vendors, daily rates, collectors and collector assignments.
- A payment cannot be recorded twice for the same stall and day.