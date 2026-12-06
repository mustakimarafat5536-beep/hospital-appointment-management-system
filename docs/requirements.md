# Requirements (Lecture 4)

## Stakeholders
Patients, doctors, hospital administrators.

## Functional requirements
| ID | Requirement | Priority | Status |
|---|---|---|---|
| FR1 | A visitor can register as a patient with name, email, phone, and password. | Must | Done |
| FR2 | Users can log in and log out; the system redirects by role. | Must | Done |
| FR3 | A patient can view and edit their profile (name, phone). | Should | Done |
| FR4 | A patient can view doctors with their specializations. | Must | Done |
| FR5 | A patient can view a doctor's available dates and times. | Must | Done |
| FR6 | A patient can book an available slot. | Must | Done |
| FR7 | A patient can cancel a confirmed appointment; the slot becomes free. | Must | Done |
| FR8 | A patient can view appointment history with status. | Must | Done |
| FR9 | A patient can reschedule an appointment. | Could | Future work (cancel and rebook) |
| FR10 | A doctor can add and remove availability slots. | Must | Done |
| FR11 | A doctor can see bookings and mark them completed. | Should | Done |
| FR12 | An admin can add doctors, delete users, and view/cancel all appointments. | Must | Done |

## Non-functional requirements
| ID | Requirement | How it is met |
|---|---|---|
| NFR1 Security | Passwords never stored in plain text. | `password_hash()` / `password_verify()` |
| NFR2 Security | Protect against SQL injection, XSS, CSRF. | PDO prepared statements, `htmlspecialchars`, CSRF tokens |
| NFR3 Security | Role-based access on every page. | `require_role()` |
| NFR4 Integrity | A slot cannot be double booked. | Transaction with `SELECT ... FOR UPDATE` and unique key |
| NFR5 Usability | Pages work on desktop and mobile; clear status messages. | Responsive CSS, flash messages |
| NFR6 Maintainability | Separate data access from pages. | `models.php` |
| NFR7 Privacy | Patients see only their own appointments. | Queries filter by patient id; cancel checks ownership |

## Out of scope
Notifications, payments, video consultation, medical records.

## User stories (examples)
- As a patient, I want to see free slots so that I can choose a convenient time.
- As a doctor, I want to publish my availability so that patients can book me.
- As an admin, I want to add doctors so that they can manage their schedule.
