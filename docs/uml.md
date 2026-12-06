# UML diagrams (Lecture 5)

## Context model
```mermaid
flowchart LR
  P[Patient] --> S((Hospital Appointment System))
  D[Doctor] --> S
  A[Admin] --> S
  S --> DB[(MySQL database)]
```

## Use case diagram (flowchart notation)
```mermaid
flowchart LR
  Patient([Patient]) --> UC1[Register / Login]
  Patient --> UC2[Manage profile]
  Patient --> UC3[View doctors and slots]
  Patient --> UC4[Book appointment]
  Patient --> UC5[Cancel appointment]
  Patient --> UC6[View history]
  Doctor([Doctor]) --> UC1
  Doctor --> UC7[Manage slots]
  Doctor --> UC8[Mark appointment completed]
  Admin([Admin]) --> UC1
  Admin --> UC9[Manage users and doctors]
  Admin --> UC10[View and cancel all appointments]
```
Redraw this in draw.io with proper UML use case ovals for the final slides.

## Class diagram
```mermaid
classDiagram
  class User { +id +name +email +role +phone +login() +logout() }
  class Patient { +bookAppointment() +cancelAppointment() +viewHistory() }
  class Doctor { +specialization +manageSlots() +completeAppointment() }
  class Admin { +manageUsers() +addDoctor() +viewAllAppointments() }
  class Slot { +date +time +isBooked }
  class Appointment { +status +createdAt }
  User <|-- Patient
  User <|-- Doctor
  User <|-- Admin
  Doctor "1" --> "*" Slot : offers
  Patient "1" --> "*" Appointment : makes
  Slot "1" --> "0..1" Appointment : reserved by
```

## Sequence diagram: book appointment
```mermaid
sequenceDiagram
  actor Patient
  participant UI as book.php
  participant M as models.php
  participant DB as MySQL
  Patient->>UI: choose slot, press Book
  UI->>UI: check login, role, CSRF
  UI->>M: book_slot(patient, slot)
  M->>DB: BEGIN, SELECT slot FOR UPDATE
  alt slot free
    M->>DB: UPDATE slot, INSERT appointment, COMMIT
    M-->>UI: true
    UI-->>Patient: appointment confirmed
  else slot taken
    M->>DB: ROLLBACK
    M-->>UI: false
    UI-->>Patient: slot unavailable
  end
```

## Sequence diagram: login
```mermaid
sequenceDiagram
  actor User
  participant L as login.php
  participant M as models.php
  participant DB as MySQL
  User->>L: email and password
  L->>M: find_user_by_email()
  M->>DB: SELECT
  DB-->>M: user row
  L->>L: password_verify()
  alt valid
    L-->>User: redirect to dashboard
  else invalid
    L-->>User: error message
  end
```

## State diagram: appointment status
```mermaid
stateDiagram-v2
  [*] --> Confirmed : patient books
  Confirmed --> Cancelled : patient or admin cancels
  Confirmed --> Completed : doctor marks done
  Cancelled --> [*]
  Completed --> [*]
```

## Activity diagram: booking process
```mermaid
flowchart TD
  A([Start]) --> B[Patient logs in]
  B --> C[Select doctor]
  C --> D[View available slots]
  D --> E{Slot still free?}
  E -- Yes --> F[Create appointment, mark slot booked]
  F --> G[Show confirmation]
  E -- No --> H[Show error, choose another slot]
  H --> D
  G --> I([End])
```

## Entity relationship (database)
```mermaid
erDiagram
  USERS ||--o| DOCTORS : "is a"
  DOCTORS ||--o{ SLOTS : offers
  USERS ||--o{ APPOINTMENTS : books
  SLOTS ||--o| APPOINTMENTS : "reserved by"
```

## Architecture (Lecture 6)
3-tier client-server: browser (client), Apache/PHP (application server), MySQL (database server).
MVC mapping: Model = `includes/models.php`, View = HTML in each page and `header/footer.php`, Controller = request handling at the top of each page.
Layers: presentation (pages), business logic (models.php functions), data (MySQL).
