# SpendCo

SpendCo helps you plan each month and see where every ringgit goes—before it’s gone

## Author

- [@muhddaimann](https://www.github.com/muhddaimann)

## Tech

- Expo React Native (TypeScript)
- React Navigation / Expo Router
- React Native Paper (MD3)

```bash

SpendCo – personal monthly budget & spending companion
├─ About
│ ├─ Mission — Make monthly spending clear, simple, and in control.
│ ├─ Problem — People set budgets, but can’t see where money actually goes.
│ ├─ Outcome — Less “end of month panic”, more intentional spending.
│ ├─ Positioning — Light-weight, monthly-first money overview (not a full bank app).
├─ User Persona
│ ├─ Primary — Young working adult managing salary month-to-month.
│ ├─ Secondary — Fresh grads, interns, first-jobbers learning to budget.
│ ├─ Tertiary — Couples / housemates tracking shared monthly expenses.
│ ├─ Pain
│ │ ├─ “I don’t know where my money went.”
│ │ ├─ Budget only lives in Notes/Excel, hard to maintain.
│ │ ├─ End of month always short / need to top up from savings.
│ ├─ Goal
│ │ ├─ See all spending vs budget in one glance.
│ │ ├─ Keep essentials safe, control impulse buys.
│ │ ├─ Build a simple habit they can actually stick to.
│ ├─ User Story
│ │ ├─ User registers, verifies email, and logs in so their data is secure.
│ │ ├─ User goes through onboarding (currency, salary date, main categories).
│ │ ├─ User lands on “This month” screen and sees: “You’ve spent RM X this month” from transactions.
│ │ ├─ User is asked: “Do you want to set a monthly budget?” with two paths:
│ │ │ ├─ Path A – user sets monthly budget (total + by category).
│ │ │ │ ├─ Home shows budget vs spent vs remaining in one glance.
│ │ │ │ ├─ User gets gentle warnings when close to limit or overspending.
│ │ │ ├─ Path B – user skips budget for now.
│ │ │ │ ├─ Home still shows “You’ve spent RM X this month” and simple breakdown.
│ │ │ │ ├─ App occasionally nudges: “Want to lock in a budget so you don’t overshoot?”
│ │ ├─ User can later enable or edit monthly budget from Settings / Budget screen.



├─ Core Jobs-to-be-Done
│ ├─ Plan — Set a monthly budget and split by simple categories.
│ ├─ Track — Log daily/weekly spending quickly (no complex form).
│ ├─ Watch — See remaining balance by month & category in real time.
│ ├─ Reflect — End-of-month summary: where did most money go?
├─ Core Features
│ ├─ Monthly Budget
│ │ ├─ Set total monthly cap.
│ │ ├─ Allocate to categories (Food, Transport, Bills, Fun, etc.).
│ ├─ Spend Tracking
│ │ ├─ Quick add expense (amount + category + optional note).
│ │ ├─ Today / This week / This month view.
│ ├─ Insights
│ │ ├─ Progress bar for each category (used vs budget).
│ │ ├─ Simple charts (top 3 categories, daily spend trend).
│ │ ├─ “Warning” when close to limit.
│ ├─ Quality-of-life
│ │ ├─ Default categories but editable.
│ │ ├─ Duplicate last expense (for recurring spend).
│ │ ├─ Light/dark mode for daily use.
├─ Non-Goals (for now)
│ ├─ No splitting bills / fronts / reimbursements (that’s Klek-type app).
│ ├─ No investment/loan tracking.
│ ├─


spendco_prod
├─ users
│ ├─ POST   /api/users/register        – Create user, send verification email
│ ├─ GET    /api/users/me              – Get current user profile (id, email, nickname)
│ ├─ PATCH  /api/users/me              – Update profile (nickname, currency, locale)
│ └─ GET    /api/users                 – List all users (admin/debug)
│
├─ email_verifications
│ ├─ POST   /api/email/verify          – Verify email by token
│ └─ POST   /api/email/resend          – Resend verification email to logged-in user
│
├─ auth_tokens
│ ├─ POST   /api/auth/login            – Login with email/username + password, create token
│ └─ POST   /api/auth/logout           – Logout, revoke current token
│
├─ password_resets
│ ├─ POST   /api/auth/forgot-password  – Request reset link (email), create token if user exists
│ └─ POST   /api/auth/reset-password   – Submit token + new password, verify & update
│
├─ budgets
│ ├─ GET    /api/budgets/summary       – Get current month summary (budget, spent, remaining, status)
│ ├─ GET    /api/budgets               – List budgets by month (filters: year, month)
│ ├─ GET    /api/budgets/{id}          – Get a single budget with category breakdown
│ ├─ POST   /api/budgets               – Create/update month budget (year, month, label, total_amount)
│ └─ PATCH  /api/budgets/{id}          – Adjust label or total_amount
│
├─ budget_categories
│ ├─ GET    /api/budgets/{id}/categories      – List categories for a budget
│ ├─ POST   /api/budgets/{id}/categories      – Add categories (Food, Transport, Bills, Fun, etc.)
│ ├─ PATCH  /api/budget-categories/{id}       – Update label or planned_amount
│ └─ DELETE /api/budget-categories/{id}       – Remove category from a budget
│
├─ transactions
│ ├─ GET    /api/transactions                 – List spend transactions (filters: date range, category, amount range)
│ ├─ GET    /api/transactions/summary         – Per-month/per-category totals (for charts & insights)
│ ├─ GET    /api/transactions/{id}            – Transaction details
│ ├─ POST   /api/transactions                 – Add spending (amount, category_id, date, note, merchant, payment_method)
│ ├─ PATCH  /api/transactions/{id}            – Edit transaction (amount, date, category, note)
│ └─ DELETE /api/transactions/{id}            – Delete transaction
│
├─ recurring_rules
│ ├─ GET    /api/recurring-rules              – List recurring spend rules (e.g. Netflix, rent)
│ ├─ POST   /api/recurring-rules              – Create rule (label, amount, cadence, next_date, category_id)
│ ├─ PATCH  /api/recurring-rules/{id}         – Update rule (amount, schedule, category)
│ └─ DELETE /api/recurring-rules/{id}         – Remove rule (no more auto-suggestions)
│
├─ insights
│ ├─ GET    /api/insights/overview            – High-level overview (top categories, burn rate, forecast)
│ ├─ GET    /api/insights/monthly             – Month-over-month comparison (last 6 months)
│ └─ GET    /api/insights/warnings            – “Close to limit” / “unusual spike” flags
│
├─ activities
│ ├─ GET    /api/activities                   – List activity timeline (filters: month, type: budget/transaction)
│ └─ POST   /api/activities                   – Internal log entry (budget created, transaction added, etc.)
│
├─ notifications
│ ├─ GET    /api/notifications                – List notifications for current user
│ ├─ PATCH  /api/notifications/{id}/read      – Mark single notification as read
│ ├─ PATCH  /api/notifications/read-all       – Mark all as read
│ └─ POST   /api/notifications                – Internal create notification (budget hit, spike in spend, etc.)
│
└─ tables/
   ├─ users.sql                   – users table definition
   ├─ email_verifications.sql     – email verification tokens
   ├─ auth_tokens.sql             – auth session tokens
   ├─ password_resets.sql         – reset tokens (user_id, token, expires_at, used_at)
   ├─ budgets.sql                 – monthly budgets per user
   ├─ budget_categories.sql       – per-budget category breakdown
   ├─ transactions.sql            – individual spending records
   ├─ recurring_rules.sql         – recurring spend templates
   ├─ activities.sql              – activity log entries
   └─ notifications.sql           – stored notifications

```
