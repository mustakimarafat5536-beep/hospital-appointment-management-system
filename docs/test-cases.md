# Test plan (Lecture 2 / 9)

Stages: component testing (model functions), system testing (full flows), customer/user testing (each member tries another member's role).

| ID | Feature | Steps | Expected result | Result |
|---|---|---|---|---|
| T1 | Register | Fill valid form | Account created, redirected to login | |
| T2 | Register duplicate email | Register same email twice | Error "already registered" | |
| T3 | Register weak password | Password of 5 characters | Error shown, no account | |
| T4 | Login valid | Correct email and password | Redirect to dashboard for correct role | |
| T5 | Login invalid | Wrong password | Error, no session | |
| T6 | Access control | Patient opens `admin.php` directly | 403 message | |
| T7 | Access control | Logged-out user opens `dashboard.php` | Redirect to login | |
| T8 | Doctor adds slot | Choose date and time | Slot appears in list | |
| T9 | Duplicate slot | Add same date/time again | Error "already exists" | |
| T10 | View doctors | Patient opens doctors page | List with specializations | |
| T11 | Book slot | Patient clicks Book | Appointment confirmed, slot disappears from free list | |
| T12 | Double booking | Two patients open same slot, both click Book | Only one succeeds; other sees error | |
| T13 | Cancel | Patient cancels confirmed appointment | Status cancelled, slot free again | |
| T14 | Cancel other's appointment | Patient POSTs another patient's appointment id | Rejected, nothing changes | |
| T15 | History | Patient opens My appointments | Own appointments only, with status | |
| T16 | Complete | Doctor marks appointment completed | Status completed | |
| T17 | Admin add doctor | Admin submits form | Doctor can log in and sees schedule page | |
| T18 | Admin delete user | Admin deletes a patient | User removed | |
| T19 | SQL injection | Enter `' OR 1=1 --` in login email | Login fails | |
| T20 | XSS | Register name `<script>alert(1)</script>` | Shown as text, no script runs | |
| T21 | Past slots | Add a slot in the past | Not shown to patients | |

Fill the Result column (Pass/Fail) during testing and log failures as GitHub Issues labelled `bug`.


## Test Summary

| Total Test Cases | Passed | Failed | Not Tested |
|---|---|---|---|
| 21 | 0 | 0 | 21 |

## Testing Notes

- All test cases must be executed using the local XAMPP environment.
- Record each result as Pass or Fail.
- Report failed test cases as GitHub Issues with the `bug` label.
- Retest failed cases after fixes.