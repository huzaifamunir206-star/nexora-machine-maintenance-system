# NEXORA user guide

## Signing in

Open `http://127.0.0.1:8000` and use the account created by the installer. Accounts are created by an administrator; there is no self-registration.

If your account is inactive, sign-in is blocked. Contact an administrator.

## Dashboard

The dashboard shows live MySQL data:

- machine fleet and operational status
- open alerts by priority
- overdue schedules, due-today schedules and upcoming maintenance
- active and in-progress work orders
- completions and activities this month
- maintenance completion trend, alert posture, work-order pipeline and maintenance mix

The statistics and charts refresh automatically every 30 seconds while the page is open. There are no hardcoded dashboard figures.

## Plants and machines

**Plants** group machines by physical location. A plant can be deleted only when it has no machines.

**Machine types** are reusable classifications. A type can be deleted only when no machines reference it.

**Machines** belong to one plant and one machine type. Serial numbers are unique. A machine has one of four statuses:

- Operational
- Maintenance
- Out of service
- Retired

Retiring a machine is blocked while it has active schedules or work orders. Machines with maintenance history cannot be deleted; retire them instead.

## Maintenance types and schedules

**Maintenance types** describe the service category, such as Preventive, Corrective, Inspection or Calibration.

A **schedule** belongs to one machine and one maintenance type. It stores:

- frequency value and unit, or no frequency for a one-time service
- last maintenance date
- next due date
- reminder window in days

Only active schedules generate alerts.

Changing the next due date is blocked while open alerts exist. Pausing a schedule stops new alerts but preserves its history. Cancelling a schedule is blocked while an active work order exists.

## Alerts

There are four alert types:

- **Upcoming** — inside the reminder window
- **Due today**
- **Overdue**
- **Manual** — raised by a manager or admin

### Automatic scan

The alert scan can be run:

- from the Alerts page with **Run alert scan**
- from PowerShell with `php bin\generate_alerts.php`
- daily through Windows Task Scheduler

The scan creates one alert per due cycle and escalates it from upcoming to due to overdue. The database unique key prevents duplicate records even if two scans overlap.

### Acknowledge and dismiss

Acknowledging records who has seen the alert and when. A technician can acknowledge an alert only when it is linked to a work order assigned to them.

Dismissing closes the current due cycle. An alert with an active work order cannot be dismissed.

## Work orders

Create a work order:

- from an alert detail page
- from a schedule detail page
- directly from **Work orders → New work order**

A work order can be assigned to an active technician. The lifecycle is:

```text
Open → Assigned → In progress → Completed
                     ↕
                  On hold
```

Starting a work order changes the machine status to **Maintenance**. Activities can be recorded while the order is open. Activities are append-only: no editing or deletion.

### Completing a work order

Completion requires notes and a time value. In one transaction the system:

1. writes a `COMPLETION` activity
2. marks the work order completed
3. updates the schedule last maintenance date
4. calculates the next due date from the frequency
5. resolves the linked alert and any other open alert for that due cycle
6. returns the machine to Operational when no other active work order exists
7. notifies the creator and managers

If the schedule has no frequency, it is marked Completed after the work order.

### Cancelling a work order

Cancelling reopens the linked alert and unlinks it from the cancelled order, so a replacement work order can be created. The cancellation is recorded in the activity timeline.

## Maintenance history

**History** is a read-only ledger across all work orders. Filter by date, type, user, machine or plant. Use it to demonstrate the audit trail and maintenance history.

## Notifications

The bell in the top bar shows unread notifications and the latest five items. The Notifications page supports all/unread/read filters and mark-all-read.

Notifications are generated for:

- new or escalated automatic alerts → Admin/Manager
- manual alerts → Admin/Manager
- work-order assignment → assigned technician
- work-order completion → creator and managers
- work-order cancellation → creator

Notifications are in-app only. No email service is required.

## Reports

Reports include:

- work orders in the selected date range
- completion rate and average completion time
- recorded maintenance minutes and activity count
- active work orders and overdue schedules
- completion trend
- execution status and priority distribution
- maintenance type mix
- open alert priority mix
- work-order register
- technician workload
- machine summary
- overdue schedule list

Use **Export CSV** for the current filter set, or **Print** for a print-friendly report.

## User administration

Only an Admin can create or edit user accounts.

- Admin: full access, including users
- Manager: planning, assets, schedules, alerts, work orders and reports
- Technician: assigned execution and activity recording
- Viewer: read-only access

An administrator cannot deactivate their own account, and at least one active administrator must remain.

Every user can change their own password under **My profile**.

## Task Scheduler

See the Task Scheduler section in the project README. Use the full path to `php.exe`, the full path to `bin\generate_alerts.php`, and set **Start in** to the project folder.
