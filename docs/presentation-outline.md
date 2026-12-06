# Presentation outline (about 10 minutes, 4 speakers)

1. **Title and team** (Member 1, 30 s): project name, members, roles.
2. **Problem and goals** (Member 1, 1 min): why online appointment booking; why this matters (L01: dependability, privacy).
3. **Process model** (Member 1, 1.5 min): incremental development (L02), the three increments, throw-away prototype, how GitHub Issues tracked the work.
4. **Requirements** (Member 2, 1.5 min): functional vs non-functional (L04), user stories, MoSCoW priority, what was left as future work.
5. **System models** (Member 2, 2 min): context, use case, sequence (book), class, state diagrams (L05).
6. **Architecture and design** (Member 3, 2 min): 3-tier client-server + MVC + layered (L06), database ER design, why a separate slots table, transaction to prevent double booking (L07).
7. **Live demo** (Members 3 and 4, 2 min): register patient, doctor adds slot, patient books, cancel, admin view.
8. **Testing** (Member 4, 1 min): component, system, user testing; table of results; bugs found and fixed (L09).
9. **GitHub and teamwork** (Member 1, 30 s): branches, pull requests, commit history.
10. **Conclusion** (Member 1, 30 s): limitations, future work (rescheduling, notifications), questions.

## Role statements (one sentence each, adapt)
- Member 1: "I managed the plan, the GitHub repository, and the process documentation."
- Member 2: "I wrote the requirements and produced the UML models."
- Member 3: "I designed the architecture and database and implemented authentication and booking logic."
- Member 4: "I built the user interface and wrote and ran the test cases."

## Likely questions
- Why incremental and not waterfall? Requirements for booking rules were not fully known; early working versions.
- How do you prevent double booking? Transaction with row lock plus unique key on (doctor, date, time).
- How is security handled? Password hashing, prepared statements, output escaping, CSRF tokens, role checks.
- Why no rescheduling? Out of time; cancel-and-rebook covers it; listed as future work.
