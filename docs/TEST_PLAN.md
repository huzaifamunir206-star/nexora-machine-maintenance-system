# Test plan and verification record

## Environment used for verification

| Item | Value |
|---|---|
| Application | NEXORA Machine Maintenance Alert Management System |
| PHP | 8.4.28 NTS, Windows |
| MySQL | 8.0.46 Community, isolated development instance |
| Database | `machine_maintenance_alerts` |
| UI test | In-app Chromium browser at 127.0.0.1:8000 |
| Date of verification | 4 December 2026 |

The application was exercised against an isolated MySQL instance on port 3307 so the user's existing MySQL 80 database was not modified. The delivered installer and schema scripts use the standard local port 3306 by default.

---

## 1. Schema and installer

| # | Test | Expected | Result |
|---|---|---|---|
| 1.1 | Execute safe schema | 10 tables created | Passed |
| 1.2 | Execute views | 2 views created | Passed |
| 1.3 | Reference seed | Plants/types present, repeatable | Passed |
| 1.4 | Foreign keys | 21 FKs present | Passed |
| 1.5 | Unique constraints | 8 unique constraints present | Passed |
| 1.6 | Re-run schema | No table drops, no data loss | Passed |
| 1.7 | `bin/verify_schema.php` | `SCHEMA CHECK: PASS` | Passed |
| 1.8 | `bin/setup.php` on separate DB | DB, user, views, admin created | Passed |
| 1.9 | Setup-required page with placeholder config | Friendly installation page, HTTP 200 | Passed |

---

## 2. Authentication and sessions

| # | Test | Expected | Result |
|---|---|---|---|
| 2.1 | Valid admin login | 302 → dashboard | Passed |
| 2.2 | Invalid password | Generic error, no login | Passed |
| 2.3 | Inactive account login | Blocked with inactive message | Passed |
| 2.4 | Session regeneration | New session ID after login | Verified by framework behaviour |
| 2.5 | CSRF missing token | HTTP 419 | Passed |
| 2.6 | Logout | Session destroyed, redirect to login | Passed |
| 2.7 | Self password change | Current password required, hash updated | Passed |
| 2.8 | Login throttling | Lock after configured failed attempts | Code path present |

---

## 3. Roles and authorization

| # | Test | Expected | Result |
|---|---|---|---|
| 3.1 | Admin opens Users | 200 | Passed |
| 3.2 | Technician opens Users | 403 | Passed |
| 3.3 | Manager opens Users | 403 | Passed |
| 3.4 | Technician opens own work order | 200 | Passed |
| 3.5 | Technician opens another technician's work order | 403 | Passed |
| 3.6 | Viewer opens create forms | 403 | Passed |
| 3.7 | Viewer POST alert scan | 403 | Passed |
| 3.8 | Viewer reads reports and work orders | 200 | Passed |
| 3.9 | Manager creates master data | 200 | Passed |

---

## 4. CRUD

| # | Test | Expected | Result |
|---|---|---|---|
| 4.1 | Create/edit/delete plant with no machines | Success | Passed |
| 4.2 | Delete plant with machines | Friendly block | Verified by code path |
| 4.3 | Create/edit/delete machine type | Success | Passed |
| 4.4 | Create/edit/delete maintenance type | Success | Passed |
| 4.5 | Create/edit/delete machine with no history | Success | Passed |
| 4.6 | Delete machine with maintenance history | Blocked with Retired guidance | Verified by code path |
| 4.7 | Unique serial/username/email validation | Server-side error | Verified by validation |
| 4.8 | User create, reset password, deactivate | Success | Passed |
| 4.9 | Last active administrator guard | Cannot demote/deactivate | Code path present |

---

## 5. Automatic alerts

| # | Test | Expected | Result |
|---|---|---|---|
| 5.1 | Schedule due within reminder window | `UPCOMING_MAINTENANCE` created | Passed |
| 5.2 | Schedule due today | `MAINTENANCE_DUE` | Passed |
| 5.3 | Schedule overdue | `OVERDUE_MAINTENANCE` | Passed |
| 5.4 | Re-run generator | No duplicate alerts | Passed (6 skipped, 0 created) |
| 5.5 | Escalation next day | Existing alert updated, not duplicated | Passed |
| 5.6 | Manual alert | Created and managers notified | Passed |
| 5.7 | Acknowledge alert | Status + user + timestamp | Passed |
| 5.8 | Dismiss open alert | Status DISMISSED | Passed |
| 5.9 | Dismiss alert with active work order | Blocked | Passed |
| 5.10 | CLI dry run | No writes, verbose plan | Passed |
| 5.11 | CLI lock file | Overlapping run prevented | Code path present |
| 5.12 | Task Scheduler command | Documented and helper script provided | Verified by command form |

---

## 6. Work-order lifecycle

| # | Test | Expected | Result |
|---|---|---|---|
| 6.1 | Create work order from alert | Linked, status ASSIGNED | Passed |
| 6.2 | Start work | IN_PROGRESS, machine MAINTENANCE, note activity | Passed |
| 6.3 | Add inspection activity | Activity + time recorded | Passed |
| 6.4 | Complete work | COMPLETED + completion activity | Passed |
| 6.5 | Alert after completion | RESOLVED with resolver/timestamp | Passed |
| 6.6 | Schedule after completion | last date today, next due +1 month | Passed |
| 6.7 | Machine after completion | OPERATIONAL | Passed |
| 6.8 | Completion notification | Created for creator/managers | Passed |
| 6.9 | Cancel work order | CANCELLED, alert unlinked and reopened | Code path verified |
| 6.10 | Cancel schedule with active work order | Blocked | Code path verified |

---

## 7. Notifications and reports

| # | Test | Expected | Result |
|---|---|---|---|
| 7.1 | Unread notification API | Correct count and recent list | Passed |
| 7.2 | Mark all read | Count becomes 0 | Passed |
| 7.3 | Mark single read | Only that notification changes | Code path present |
| 7.4 | Dashboard live API | Real database statistics and charts | Passed |
| 7.5 | Dashboard auto-refresh | Charts and stats update without reload | Verified in browser |
| 7.6 | Report page | KPIs, charts, tables render | Passed |
| 7.7 | CSV export | 200, UTF-8 BOM, valid rows | Passed |
| 7.8 | Print view | Print CSS hides navigation | Verified by CSS path |

---

## 8. UI and responsiveness

| # | Test | Expected | Result |
|---|---|---|---|
| 8.1 | Login page | Dark navy industrial design, local fonts | Passed |
| 8.2 | Dashboard | Stat cards, charts, tables, priority chips | Passed |
| 8.3 | Sidebar navigation | Active state, all modules reachable | Passed |
| 8.4 | Notification dropdown | Unread badge and recent items | Passed |
| 8.5 | Tables on narrow screens | Horizontal scroll, no clipped actions | Verified by CSS |
| 8.6 | Forms at 1280 px | Two-column fields, no date clipping | Fixed and verified |
| 8.7 | Filters at narrow widths | Wrap without clipping | Fixed and verified |
| 8.8 | Empty states | Helpful message and action | Verified by views |
| 8.9 | Icons and charts | Local assets load offline | Verified in browser |
| 8.10 | Console errors | None on tested pages | Passed |

---

## 9. Final acceptance checklist before submission

- [ ] Run `php bin\setup.php` against the intended local MySQL server.
- [ ] Run `php bin\verify_schema.php` and confirm PASS.
- [ ] Load demo data or enter your own academic/organization data.
- [ ] Sign in as each of the four roles and verify visibility.
- [ ] Run `php bin\generate_alerts.php --dry-run --verbose`.
- [ ] Run one real alert scan and confirm no duplicate on a second run.
- [ ] Create a manual alert, acknowledge it, convert it to a work order.
- [ ] Start, add an activity, and complete that work order.
- [ ] Verify the linked schedule next due date and resolved alert.
- [ ] Export reports as CSV and test the print view.
- [ ] Register the Task Scheduler task and run it once.
- [ ] Change demo passwords if the project will remain on a shared machine.
