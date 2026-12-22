# Web Based Schedule Management System for Ambo University Woliso Campus

## 1. Introduction
This project develops a web-based schedule management system for Ambo University Woliso Campus. The system creates, manages and publishes class and exam schedules and allocates rooms. It stores the data centrally, detects clashes and gives staff and students online access.

Its general objective is to replace slow, error-prone scheduling with an accurate and accessible web system. It covers Woliso Campus only. Student registration, grading and fee payment are outside its scope.

## 2. Statement of the problem
Scheduling at the campus is assumed to be done manually, using spreadsheets, paper and notice boards. This should be confirmed through interviews and observation. Manual scheduling causes these problems:
- Preparing timetables takes much time and effort.
- Rooms, instructors or student sections can be double-booked.
- Changes reach students and instructors late.
- People must visit notice boards to see schedules.
- Old schedules are hard to find and reuse.

## 3. System requirements
Users: Administrator, Department Head, Instructor, Student.

### 3.1 Functional requirements
| ID | Requirement | User |
|----|-------------|------|
| FR1 | Log in and log out with role-based access | All |
| FR2 | Manage user accounts, departments and rooms | Administrator |
| FR3 | Manage courses, instructors and sections | Department head |
| FR4 | Create, edit and delete class and exam schedules | Department head |
| FR5 | Block double-booking of a room, instructor or section | System |
| FR6 | Publish schedules and announcements | Department head |
| FR7 | Request a schedule change | Instructor |
| FR8 | Search, view and print schedules | All |
| FR9 | Generate room usage and teaching load reports | Administrator, Department head |

### 3.2 Non-functional requirements
- Security: passwords are hashed and access depends on role.
- Performance: common pages load within 3 seconds on the campus network.
- Usability: screens work on phones and computers.
- Availability: reachable during working hours and registration periods.
- Reliability: the database is backed up daily.
- Maintainability: code is modular and documented.

## 4. UML diagrams (described in text)

### 4.1 Use cases
- Administrator: log in, manage users and rooms.
- Department head: log in, manage courses and sections, create schedule, publish schedule.
- Instructor: log in, request schedule change, view and print schedule.
- Student: log in, view and print schedule.
- Creating a schedule always includes a conflict check.

### 4.2 Classes
- User (userId, name, username, passwordHash, role; login, logout). Administrator, DepartmentHead, Instructor and Student inherit from User.
- DepartmentHead creates many Schedules and posts many Announcements.
- Instructor teaches many Schedules and sends many ChangeRequests.
- Schedule (scheduleId, type, semester, status; checkConflict, publish). Each Schedule has one Course, Section, Room and TimeSlot.
- ChangeRequest (reason, status). Each belongs to one Schedule.
- Announcement (title, body, postedAt).
- Course (code, title, credits). Section (name, year). Room (name, capacity). TimeSlot (day, start, end).

### 4.3 Sequence: create schedule
1. Department head enters class details in the web interface.
2. The interface submits them to the schedule controller.
3. The controller checks the database for overlaps.
4. If there is a conflict, show a warning. Otherwise save the entry and show the updated schedule.

### 4.4 Activity: prepare a schedule
Log in (repeat if invalid), select semester and section, enter class details, check conflict (fix if found), save, repeat for more classes, then publish.

### 4.5 States of a schedule entry
- Create -> Draft
- Draft -> Validated (check passes)
- Draft -> In Conflict (clash); In Conflict -> Draft (edit)
- Validated -> Published (publish)
- Published -> Change Requested (request)
- Change Requested -> Published (rejected) or Draft (approved)
- Published -> Archived (semester ends)

## 5. References
1. Object Management Group. (2017). Unified Modeling Language, Version 2.5.1.
2. Sommerville, I. (2016). Software Engineering (10th ed.). Pearson.
3. Ambo University. Woliso Campus.
