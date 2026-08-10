# VRPHOA Portal Physical Test Plan

Version: 2026-08-10

Audience: committee member, managing agent, HOA admin, or resident tester

Purpose: this is a manual test script for checking the portal by user type. It is written so a person can execute it with a browser today, and so the same steps can later be translated into Playwright automated tests with screenshots.

## 1. Test Setup

### 1.1 Environment Details

Record these before testing:

| Item | Value |
| --- | --- |
| Portal URL |  |
| Build / branch / commit |  |
| Browser and version |  |
| Device | Desktop / tablet / phone |
| Tester name |  |
| Test date |  |
| Seeded database? | Yes / No |

### 1.2 Seeded Test Accounts

If the database was seeded with `DatabaseSeeder` and `TEST_USER_PASSWORD`, these accounts should exist. Ask the developer for the password through a secure channel.

| User type | Email | Expected access |
| --- | --- | --- |
| Super Admin | `super-admin@vrphoa.test` | Full access to all portal and admin areas |
| Managing Agent | `managing-agent@vrphoa.test` | Operational admin access, finance, users, approvals, audit |
| HOA Admin | `hoa-admin@vrphoa.test` | HOA admin access, approvals, documents, rules, audit |
| Committee Member | `committee-member@vrphoa.test` | Committee/resident style access with selected approval abilities |
| Resident | `resident@vrphoa.test` | Resident portal access |
| Resident 01-10 | `resident01@vrphoa.test` through `resident10@vrphoa.test` | Additional resident users |

### 1.3 General Pass Criteria

For every page:

- Page loads without a server error, blank screen, or broken layout.
- Navigation highlights the current section where applicable.
- Forms show validation messages for required invalid fields.
- Successful saves show a success/status message.
- Restricted users do not see admin-only navigation.
- Directly visiting a restricted URL shows login, forbidden, or redirect behavior, not private data.
- Desktop and mobile layouts remain usable.

### 1.4 Evidence To Capture

For every failure, capture:

- User account used.
- URL.
- Steps taken.
- Expected result.
- Actual result.
- Screenshot.
- Console/network error if available.

## 2. Public Visitor Tests

Run these while logged out.

| ID | Area | Steps | Expected result |
| --- | --- | --- | --- |
| PUB-01 | Home page | Open `/`. Click main home page links such as learn more, login, and register. | Home page loads, images display, links route correctly. |
| PUB-02 | Public pages | Open `/about-community`, `/documents`, `/contact`, `/privacy`, `/terms`, and `/notices` if available. | Each page loads with readable content and no authentication requirement unless intentionally protected. |
| PUB-03 | Contact form | Open `/contact`. Submit empty form, then submit valid name/email/message. | Empty form validates. Valid form returns a clear success or configured mail error without crashing. |
| PUB-04 | Login protection | While logged out, open `/dashboard`, `/settings/profile`, `/vehicles`, `/queries`, `/incidents`, `/events`, `/rules`, `/document-library`. | User is redirected to login or denied safely. |
| PUB-05 | Registration property search | On registration, use the property search field if present. Try a short invalid query and a known property number/street. | Short query is handled cleanly. Known property results are selectable. |

## 3. Authentication And Account Tests

| ID | User | Steps | Expected result |
| --- | --- | --- | --- |
| AUTH-01 | Any seeded user | Log in with a valid email and password. | User reaches `/dashboard`. |
| AUTH-02 | Any seeded user | Try an incorrect password. | Login fails with a useful error and no crash. |
| AUTH-03 | Any seeded user | Log out from desktop user menu. Repeat from mobile menu. | User returns to logged-out state and protected pages require login. |
| AUTH-04 | New applicant | Register a new resident with valid details and selected/searched property. | Account is created with pending access; user is sent to login with an application-submitted message. |
| AUTH-05 | Pending applicant | Try to log in as a pending applicant. | Login is blocked with an application awaiting approval message. |
| AUTH-06 | Password reset | Use forgot password with a known email and an unknown email. | Page accepts request without exposing whether the email exists. |
| AUTH-07 | Email verification | If verification is enabled, test unverified user flow. | Unverified users are prompted to verify before verified-only portal areas. |

## 4. Shared Logged-In Tests

Run once as Resident, Committee Member, HOA Admin, Managing Agent, and Super Admin unless the page is not visible.

| ID | Area | Steps | Expected result |
| --- | --- | --- | --- |
| SHARED-01 | Dashboard | Open `/dashboard`. Review summary cards, lists, charts, and empty states. | Correct role-specific dashboard appears. No broken counters or layout overlap. |
| SHARED-02 | Settings profile | Open `/settings/profile`. Update name only, then restore original name. | Save succeeds and user menu/dashboard reflects the updated name. |
| SHARED-03 | Settings appearance | Open `/settings/appearance`. Change theme/display preference if controls are present. | Preference changes without page errors. |
| SHARED-04 | Settings security | Open `/settings/security`. Complete password confirmation when prompted. | Security page loads after confirmation. Two-factor/recovery code controls behave normally if enabled. |
| SHARED-05 | Mobile navigation | Resize browser to mobile width or use a phone. Open sidebar/menu and visit Dashboard, Settings, and one module. | Menu opens/closes, items are tappable, no text overlaps. |
| SHARED-06 | Browser refresh | Refresh each major page after interacting with filters/forms. | Page reloads without losing session or causing a Livewire error. |

## 5. Resident User Tests

Log in as `resident@vrphoa.test`.

| ID | Area | Steps | Expected result |
| --- | --- | --- | --- |
| RES-01 | Resident navigation | Inspect sidebar. | Resident sees resident modules such as Residents, Vehicle tags, Queries, Incidents, Events, Marketplace, HOA rules, Documents, and Payments if permitted. Admin section is not visible. |
| RES-02 | Residents directory | Open `/occupancy`. Search/filter if controls exist. | Resident records visible according to permission. Create/edit/delete admin actions are hidden unless allowed. |
| RES-03 | Vehicle tag application | Open `/vehicles`. Submit an empty form, then submit valid make/model/color/plate/reason and selected resident if required. | Empty form validates. Valid application is submitted and appears in the list as pending. |
| RES-04 | Vehicle tag reason variants | Submit or inspect reasons: new, replacement, other. | Replacement asks for old registration; other asks for other reason. |
| RES-05 | Vehicle tag detail | Select a submitted application. | Detail panel shows resident, vehicle, property/household if linked, status, and submitted date. Confirmation download appears only after approval. |
| RES-06 | Queries | Open `/queries`. Submit an empty query, then submit a valid category/subject/description and attachment if supported. | Empty form validates. Valid query appears in list and can be selected. Assignment controls are hidden. |
| RES-07 | Incidents | Open `/incidents`. Submit an incident with category, severity, title, description, location, and occurred date. | Incident is recorded and visible. Staff assignment/closure controls are hidden unless permitted. |
| RES-08 | Events | Open `/events`. Select a published event. RSVP with party size and note, then cancel RSVP. | RSVP count/status updates; cancel removes or changes the RSVP state. |
| RES-09 | Marketplace | Open `/marketplace`. Search and select an ad if available. Remove selection if available. | Search filters list. Selection saves with status message. |
| RES-10 | HOA rules | Open `/rules`. Search, filter category, view a rule, click Printable PDF. | Approved rules are visible. PDF downloads/opens without error. Admin approve/edit controls are hidden. |
| RES-11 | Documents | Open `/document-library`. Search/filter/view a document and open external/local link if present. | Published permitted documents are visible. Admin publish/archive/delete controls are hidden. |
| RES-12 | Payments | If visible, open `/finance?tab=payments` or Payments nav. | Resident should not access admin financial management unless intentionally permitted. Confirm expected access with product owner. |
| RES-13 | Direct admin URL checks | Try `/admin`, `/admin/users`, `/admin/resident-applications`, `/admin/roles`, `/admin/audit`. | Resident is denied or redirected and does not see admin data. |

## 6. Committee Member Tests

Log in as `committee-member@vrphoa.test`.

| ID | Area | Steps | Expected result |
| --- | --- | --- | --- |
| COM-01 | Navigation | Inspect sidebar and try resident modules. | Committee member sees allowed portal sections but not full Admin section unless explicitly granted. |
| COM-02 | Committee directory | Open `/committee`. View committee list. Try assigning/editing/removing a portfolio if controls are visible. | View works. Create/update/delete controls appear only for permitted users. |
| COM-03 | Documents | Open `/document-library`. Create a draft document if New document is visible. Try local upload and external URL provider. | Committee member can create documents if permitted. Publish/archive/delete are hidden unless approve/delete permissions exist. |
| COM-04 | Vehicle approvals permission | Open `/admin/vehicles` directly. | Committee member has `vehicles.approve` in RBAC; verify whether approval screen is accessible. If accessible, can review pending items. If not accessible due admin nav/route policy, log as product decision to confirm. |
| COM-05 | Queries | Open `/queries`. Select a query and try updating/closing if controls are available. | Committee member can view/update/close according to permission, but assignment controls should be hidden. |
| COM-06 | Incidents | Open `/incidents`. Select an incident and try updating/closing if controls are available. | Committee member can view/update/close according to permission, but assignment controls should be hidden. |
| COM-07 | Events | Open `/events`. Create or edit event if form controls are visible. | Committee member can create/update events according to permission. |
| COM-08 | Restricted admin areas | Try `/admin/users`, `/admin/roles`, `/admin/audit`, `/finance`. | Committee member is denied unless product owner says otherwise. |

## 7. HOA Admin Tests

Log in as `hoa-admin@vrphoa.test`.

| ID | Area | Steps | Expected result |
| --- | --- | --- | --- |
| HOA-01 | Admin overview | Open `/admin`. | Admin dashboard loads with user, role, property, household, and pending application counts. |
| HOA-02 | User management | Open `/admin/users`. Search by name/email/role. Create a test user, edit name/roles, then deactivate if safe. | Search filters. Create/update/deactivate show status messages and persist. |
| HOA-03 | Resident applications | Open `/admin/resident-applications`. Filter pending/approved/rejected/all. Open one pending application. | List and detail pages load with applicant/property/occupancy details. |
| HOA-04 | Approve application | Create a new resident application first if needed. Approve it, selecting/confirming property and household details. | Application status becomes approved; user access becomes approved; linked household/occupancy records are created. |
| HOA-05 | Reject application | Create another new resident application. Reject with reason. | Application status becomes rejected; user access is rejected; reason is saved. |
| HOA-06 | RBAC list | Open `/admin/roles`. Inspect roles and permission counts. | Roles display with users and permissions. |
| HOA-07 | RBAC edit | Edit a non-super-admin role. Toggle a harmless permission, save, then restore. | Save succeeds and permission change is reflected. Super-admin edit should be blocked or not allowed. |
| HOA-08 | Properties admin | Open `/admin/properties`. Search, create a property, edit it, then deactivate if safe. | Property CRUD works; required fields validate. |
| HOA-09 | Households admin | Open `/admin/households`. Search, create/edit household with property, payment status, members/occupants if available. | Household saves and displays linked records. |
| HOA-10 | Occupancy admin | Open `/admin/occupancy` and `/occupancy`. Create/edit/end a resident record if controls are present. | Occupancy lifecycle works and permissions match role. |
| HOA-11 | Ownerships admin | Open `/admin/ownerships`. Create/edit/end ownership if test data exists. | Ownership records save and end correctly. |
| HOA-12 | Vehicle approvals | Open `/admin/vehicles`. Review pending application. Approve one, reject one, and mark an approved one complete with tag number and fee. | State changes from Pending to Approved/Rejected/Collected; confirmation download appears after approval. |
| HOA-13 | Posts admin | Open `/admin/posts`. Create, edit, and delete a post. | Admin content CRUD works and moderation status/published fields persist. |
| HOA-14 | Communications admin | Open `/admin/communications`. Create, edit, and delete a communication. | Communication CRUD works and appears in relevant notices/community areas if published. |
| HOA-15 | HOA rules admin | Open `/admin/rules`. Create draft rule, view it, edit, approve, discard, delete if safe. | Rule status transitions work; approved rules appear on `/rules`. |
| HOA-16 | Documents | Open `/document-library`. Create document, publish, archive, delete if safe. | Status transitions work and access links behave correctly. |
| HOA-17 | Finance | Open `/finance`. Test tabs: ledger, levies, statements, payments, recurring, EFT imports. Submit empty forms and one safe valid transaction if test data exists. | Validation appears for empty forms. Valid actions show status and update summaries. |
| HOA-18 | Audit | Open `/admin/audit`. Search/filter if controls exist, then open one audit detail. | Activity list and detail pages load, including recent admin actions. |

## 8. Managing Agent Tests

Log in as `managing-agent@vrphoa.test`.

Run all HOA Admin tests, then additionally confirm:

| ID | Area | Steps | Expected result |
| --- | --- | --- | --- |
| MA-01 | Finance depth | Exercise finance ledger, levy generation, statements, payments, recurring payments, and EFT import with safe test data. | Managing Agent can perform full financial workflow granted by RBAC. |
| MA-02 | Deletion authority | For posts, documents, rules, properties, households, and vehicles, confirm whether delete/deactivate controls appear. | Controls match managing-agent permissions. |
| MA-03 | Audit visibility | Perform an admin action, then open `/admin/audit` and locate the entry. | Audit entry records actor, subject, description, and changed values where available. |
| MA-04 | Resident application flow | Approve and reject test resident applications. | Managing Agent can complete both workflows. |

## 9. Super Admin Tests

Log in as `super-admin@vrphoa.test`.

Run all HOA Admin and Managing Agent tests, then additionally confirm:

| ID | Area | Steps | Expected result |
| --- | --- | --- | --- |
| SA-01 | Full navigation | Inspect sidebar and direct URLs for every route listed in this plan. | Super Admin can access all modules. |
| SA-02 | Super-admin RBAC guard | Attempt to edit the super-admin role if the UI allows it. | System blocks changes to super-admin role permissions. |
| SA-03 | Cross-role verification | Temporarily create a disposable user with resident role, log in as that user, then restore/deactivate. | Role changes affect visible navigation and direct URL access. |
| SA-04 | Audit after RBAC/user changes | Open `/admin/audit` after user/role edits. | Audit records role/user changes. |

## 10. Module-Specific Regression Checklist

Use this list to make sure every component was touched at least once.

| Component | Manual checks |
| --- | --- |
| Public home/layout | Home page, header links, hero image, login/register links, mobile layout |
| Public portal pages | About community, public documents page, contact, privacy, terms, notices |
| Auth | Login, logout, register, pending approval, forgot/reset password, email verification |
| Dashboard | Resident, committee, HOA admin, managing agent, super admin dashboards |
| Settings | Profile, appearance, security, password confirmation, two-factor controls if enabled |
| Admin dashboard | Counts, quick links, permission protection |
| Users | Search, create, edit roles, deactivate |
| Resident applications | Filter, detail, approve, reject, pending login block |
| RBAC | Role list, edit allowed role, super-admin protection |
| Properties | Search, create, edit, deactivate, direct portal directory |
| Households | Search, create, edit, members, occupants, payment status, deactivate |
| Occupancy/residents | Search, user linking, property linking, create/edit/end/delete according to permission |
| Ownerships | Create/edit/end/delete according to permission |
| Committee | View directory, assign portfolio, edit/remove if permitted |
| Vehicle tags | Resident submit, admin approve/reject/collect, confirmation download |
| Queries | Resident submit, staff assign/update/close, filters, attachment handling |
| Incidents | Resident submit, staff assign/update/close, category/severity filters, export link |
| Events | Create/edit event, upload image, RSVP, cancel RSVP, calendar feed |
| Marketplace | Browse/search/select/remove selections |
| Posts/community | Browse posts, create/edit, comment, react, report, moderation queue if accessible |
| Admin posts/communications | CRUD, moderation/published status |
| HOA rules | Public view/search/PDF, admin create/edit/approve/discard/delete |
| Documents | Search/filter/view, local upload, external URL, publish/archive/delete |
| Finance | Ledger, levies, statements, payments, recurring payments, EFT imports, summaries |
| Notifications | Preferences page and save behavior |
| Audit | List, detail, recent admin activity |
| PWA/offline | Manifest loads, service worker/offline page if configured |

## 11. Permission Matrix Smoke Test

Use direct URL checks after logging in as each role.

| URL | Resident | Committee | HOA Admin | Managing Agent | Super Admin |
| --- | --- | --- | --- | --- | --- |
| `/dashboard` | Allow | Allow | Allow | Allow | Allow |
| `/admin` | Deny | Deny | Allow | Allow | Allow |
| `/admin/users` | Deny | Deny | Allow | Allow | Allow |
| `/admin/resident-applications` | Deny | Deny | Allow | Allow | Allow |
| `/admin/roles` | Deny | Deny | Allow | Allow | Allow |
| `/admin/properties` | Deny | Deny | Allow | Allow | Allow |
| `/admin/households` | Deny | Deny | Allow | Allow | Allow |
| `/admin/vehicles` | Deny | Confirm expected | Allow | Allow | Allow |
| `/admin/audit` | Deny | Deny | Allow | Allow | Allow |
| `/finance` | Confirm expected | Deny | Allow | Allow | Allow |
| `/vehicles` | Allow | Allow | Allow | Allow | Allow |
| `/queries` | Allow | Allow | Allow | Allow | Allow |
| `/incidents` | Allow | Allow | Allow | Allow | Allow |
| `/events` | Allow | Allow | Allow | Allow | Allow |
| `/rules` | Allow | Allow | Allow | Allow | Allow |
| `/document-library` | Allow | Allow | Allow | Allow | Allow |

## 12. Mobile And Browser Coverage

Run a smaller smoke pass on:

| Browser/device | Required checks |
| --- | --- |
| Chrome desktop | Full plan preferred |
| Edge desktop | Login, dashboard, one form, one admin page |
| Mobile width or phone | Login, sidebar/menu, dashboard, vehicle tags, queries, settings |
| Slow network simulation if available | Login and Livewire forms show loading states and recover |

## 13. Defect Log Template

Copy this block for each issue:

```text
Defect ID:
Role/account:
URL:
Browser/device:
Steps:
Expected:
Actual:
Screenshot/file:
Severity: Critical / High / Medium / Low
Notes:
```

## 14. Future Playwright Automation Notes

Suggested automation groups:

- `auth.spec.ts`: login, logout, registration pending flow, protected route redirects.
- `roles-navigation.spec.ts`: sidebar visibility and direct URL permission matrix for each seeded role.
- `resident-workflows.spec.ts`: vehicle tag submission, query submission, incident submission, event RSVP, rule/document viewing.
- `admin-workflows.spec.ts`: users, resident applications, properties, households, vehicle approvals, rules, documents.
- `finance.spec.ts`: finance tab navigation and form validation, with transactional test data.
- `visual-regression.spec.ts`: screenshots for dashboard, sidebar desktop/mobile, major module pages, admin pages.

Recommended screenshot points:

- Logged-out home page desktop and mobile.
- Each role dashboard.
- Resident vehicle tag form and submitted detail.
- Admin vehicle approval detail before and after approval.
- Resident application detail before approval.
- Rules view and rules admin detail.
- Document library list and document detail.
- Finance tabs.
- Audit detail page.

Automation data notes:

- Use seeded accounts listed in section 1.2.
- Generate unique test data using a timestamp suffix, for example `PW-20260810-001`.
- Where an action changes shared records, either create disposable data first or restore the previous state in cleanup.
- Capture screenshots after navigation and after successful form submission.
- Assert both UI text and HTTP status/redirect behavior for restricted routes.
