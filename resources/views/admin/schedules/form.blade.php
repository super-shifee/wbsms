<div class="row g-3">
    <div class="col-md-4"><label class="form-label" for="department_id">Department</label><select id="department_id" class="form-select" name="department_id" required><option value="">Select department</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected((string)old('department_id',$schedule?->section?->department_id)===(string)$department->id)>{{ $department->name }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label" for="academic_year_id">Academic Year</label><select id="academic_year_id" class="form-select" name="academic_year_id" required><option value="">Select year</option>@foreach($academicYears as $year)<option value="{{ $year->id }}" @selected((string)old('academic_year_id',$schedule?->semester?->academic_year_id)===(string)$year->id)>{{ $year->label }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label" for="semester_id">Semester</label><select id="semester_id" class="form-select" name="semester_id" required><option value="">Select semester</option>@foreach($semesters as $semester)<option value="{{ $semester->id }}" data-academic-year-id="{{ $semester->academic_year_id }}" @selected((string)old('semester_id',$schedule?->semester_id)===(string)$semester->id)>{{ $semester->name ?: 'Semester '.$semester->number }} — {{ $semester->academicYear?->label }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label" for="student_year">Student Year</label><select id="student_year" class="form-select" name="student_year" required><option value="">Select year</option>@for($year=1;$year<=8;$year++)<option value="{{ $year }}" @selected((string)old('student_year',$schedule?->section?->year_of_study)===(string)$year)>Year {{ $year }}</option>@endfor</select></div>
    <div class="col-md-5"><label class="form-label" for="section_id">Section</label><select id="section_id" class="form-select" name="section_id" required><option value="">Select section</option>@foreach($sections as $section)<option value="{{ $section->id }}" data-department-id="{{ $section->department_id }}" data-year-of-study="{{ $section->year_of_study }}" data-capacity="{{ $section->capacity }}" @selected((string)old('section_id',$schedule?->section_id)===(string)$section->id)>{{ $section->name }} — Year {{ $section->year_of_study }}</option>@endforeach</select><div class="form-text" id="section-help">Select a department and student year to see matching sections.</div></div>
    <div class="col-md-4"><label class="form-label" for="course_id">Course</label><select id="course_id" class="form-select" name="course_id" required><option value="">Select course</option>@foreach($courses as $course)<option value="{{ $course->id }}" data-department-id="{{ $course->department_id }}" data-credits="{{ $course->credits }}" @selected((string)old('course_id',$schedule?->course_id)===(string)$course->id)>{{ $course->code }} — {{ $course->title }}</option>@endforeach</select><div class="form-text" id="course-help">Select a department to see matching courses.</div></div>
    <div class="col-md-6"><label class="form-label" for="instructor_id">Lecturer</label><select id="instructor_id" class="form-select" name="instructor_id" required><option value="">Select lecturer</option>@foreach($lecturers as $lecturer)<option value="{{ $lecturer->id }}" data-department-id="{{ $lecturer->department_id }}" data-course-ids="{{ implode(',', $lecturerCourseIds[$lecturer->id] ?? []) }}" @selected((string)old('instructor_id',$schedule?->instructor_id)===(string)$lecturer->id)>{{ $lecturer->name }}</option>@endforeach</select><div class="form-text" id="lecturer-help">Select a course to see eligible lecturers.</div></div>
    <div class="col-md-6"><label class="form-label" for="room_id">Classroom</label><select id="room_id" class="form-select" name="room_id" required><option value="">Select classroom</option>@foreach($rooms as $room)<option value="{{ $room->id }}" data-capacity="{{ $room->capacity }}" @selected((string)old('room_id',$schedule?->room_id)===(string)$room->id)>{{ $room->name }} (Capacity {{ $room->capacity }})</option>@endforeach</select><div class="form-text" id="room-help">Select a section to see eligible classrooms.</div></div>
    <input type="hidden" name="type" value="class">
    <div class="col-md-4"><label class="form-label" for="weekday">Day</label><select id="weekday" class="form-select" name="weekday" required><option value="">Select day</option>@foreach([1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'] as $number=>$day)<option value="{{ $number }}" @selected((string)old('weekday',$schedule?->weekday)===(string)$number)>{{ $day }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label" for="start_time">Start time</label><input id="start_time" class="form-control" name="start_time" type="time" value="{{ old('start_time',$schedule?->start_time) }}" required></div>
    <div class="col-md-4"><label class="form-label" for="end_time">End time</label><input id="end_time" class="form-control" name="end_time" type="time" value="{{ old('end_time',$schedule?->end_time) }}" required></div>
</div>
<div id="schedule-validation-feedback" class="alert alert-danger d-none mt-3" role="alert"></div>
<div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit">{{ $schedule?'Save Changes':'Create Schedule' }}</button><a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.schedules.index') }}">Cancel</a></div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const department = document.getElementById('department_id');
        const studentYear = document.getElementById('student_year');
        const section = document.getElementById('section_id');
        const course = document.getElementById('course_id');
        const lecturer = document.getElementById('instructor_id');
        const academicYear = document.getElementById('academic_year_id');
        const semester = document.getElementById('semester_id');
        const room = document.getElementById('room_id');
        const weekday = document.getElementById('weekday');
        const startTime = document.getElementById('start_time');
        const endTime = document.getElementById('end_time');
        const lecturerAvailabilityMap = @json($lecturerAvailabilityMap ?? []);
        const courseOfferingMap = @json($courseOfferingMap ?? []);
        const scheduleOccupancyMap = @json($scheduleOccupancyMap ?? []);
        const editingScheduleId = Number(@json($editingScheduleId ?? 0));

        const sectionOptions = section ? Array.from(section.options) : [];
        const courseOptions = course ? Array.from(course.options) : [];
        const lecturerOptions = lecturer ? Array.from(lecturer.options) : [];
        const semesterOptions = semester ? Array.from(semester.options) : [];
        const yearOptions = studentYear ? Array.from(studentYear.options) : [];

        function overlappingEntries() {
            if (!semester?.value || !weekday?.value || !startTime?.value || !endTime?.value || endTime.value <= startTime.value) return [];

            return scheduleOccupancyMap.filter(entry => Number(entry.id) !== editingScheduleId
                && Number(entry.semester_id) === Number(semester.value)
                && Number(entry.weekday) === Number(weekday.value)
                && startTime.value < entry.end_time
                && endTime.value > entry.start_time);
        }

        function optionsFor(select) {
            return Array.from(select.options).filter(option => option.value && !option.hidden && !option.disabled);
        }

        function keepOrSelectOnly(select, candidates) {
            if (candidates.some(option => option.value === select.value)) return;
            select.value = candidates.length === 1 ? candidates[0].value : '';
        }

        function filterStudentYears() {
            if (!department || !studentYear || !section) return;

            const selectedDepartment = department.value;
            const selectedYear = studentYear.value;
            let remainsVisible = false;
            yearOptions.forEach(option => {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }
                const hasSection = sectionOptions.some(sectionOption => sectionOption.value
                    && sectionOption.dataset.departmentId === selectedDepartment
                    && sectionOption.dataset.yearOfStudy === option.value);
                option.hidden = !selectedDepartment || !hasSection;
                if (!option.hidden && option.value === selectedYear) remainsVisible = true;
            });

            const matchingYears = optionsFor(studentYear);
            if (!remainsVisible) keepOrSelectOnly(studentYear, matchingYears);
        }

        function filterSections() {
            if (!department || !studentYear || !section) return;

            const selectedDepartment = department.value;
            const selectedYear = studentYear.value;
            const selectedSection = section.value;
            let visibleCount = 0;
            let remainsVisible = false;
            const occupiedSections = overlappingEntries().map(entry => Number(entry.section_id));

            sectionOptions.forEach(function (option) {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                const matchesDepartment = Boolean(selectedDepartment) && option.dataset.departmentId === selectedDepartment;
                const matchesYear = !selectedYear || option.dataset.yearOfStudy === selectedYear;
                const isFree = !occupiedSections.includes(Number(option.value));
                option.hidden = !(matchesDepartment && matchesYear && isFree);

                if (!option.hidden) visibleCount++;
                if (!option.hidden && option.value === selectedSection) remainsVisible = true;
            });

            const matchingSections = optionsFor(section);
            if (!remainsVisible) keepOrSelectOnly(section, matchingSections);

            filterRooms();

            const help = document.getElementById('section-help');
            if (!selectedDepartment || !selectedYear) {
                help.textContent = 'Select a department and student year to see matching sections.';
            } else if (visibleCount === 0) {
                help.innerHTML = `No free active section matches this department, student year, and time. <a href="{{ route('dashboard.administrator.sections.index') }}">Manage sections</a>.`;
            } else {
                help.textContent = visibleCount + ' matching section(s) available.';
            }
        }

        function filterCourses() {
            if (!department || !course) return;

            const selectedDepartment = department.value;
            const selectedCourse = course.value;
            let visibleCount = 0;
            let remainsVisible = false;
            const selectedSectionId = Number(section?.value || 0);
            const alreadyScheduledCourseIds = scheduleOccupancyMap
                .filter(entry => Number(entry.id) !== editingScheduleId
                    && Number(entry.semester_id) === Number(semester?.value)
                    && Number(entry.section_id) === selectedSectionId)
                .map(entry => Number(entry.course_id));

            courseOptions.forEach(function (option) {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                const offerings = courseOfferingMap[String(option.value)] || [];
                const offered = offerings.some(offering => Number(offering.semester_id) === Number(semester?.value)
                    && Number(offering.year_of_study) === Number(studentYear?.value));
                const notAlreadyScheduled = !alreadyScheduledCourseIds.includes(Number(option.value));
                option.hidden = !selectedDepartment || option.dataset.departmentId !== selectedDepartment || !offered || !notAlreadyScheduled;
                if (!option.hidden) visibleCount++;
                if (!option.hidden && option.value === selectedCourse) remainsVisible = true;
            });

            if (!remainsVisible) keepOrSelectOnly(course, optionsFor(course));

            const help = document.getElementById('course-help');
            if (!selectedDepartment) {
                help.textContent = 'Select a department to see matching courses.';
            } else if (visibleCount === 0) {
                help.innerHTML = `No active course is offered for this semester and student year, or this section already has the course. <a href="{{ route('dashboard.administrator.courses.index') }}">Manage courses and offerings</a>.`;
            } else {
                help.textContent = visibleCount + ' matching course(s) available.';
            }

            filterLecturers();
        }

        function filterLecturers() {
            if (!department || !course || !lecturer) return;

            const selectedDepartment = department.value;
            const selectedCourse = course.value;
            const selectedLecturer = lecturer.value;
            let visibleCount = 0;
            let remainsVisible = false;
            const conflicts = overlappingEntries();
            const hasRequestedTime = Boolean(weekday?.value && startTime?.value && endTime?.value && endTime.value > startTime.value);

            lecturerOptions.forEach(function (option) {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                const courseIds = (option.dataset.courseIds || '').split(',').filter(Boolean);
                const matchesDepartment = Boolean(selectedDepartment) && option.dataset.departmentId === selectedDepartment;
                const teachesCourse = Boolean(selectedCourse) && courseIds.includes(selectedCourse);
                const periods = lecturerAvailabilityMap[String(option.value)] || [];
                const availableAtRequestedTime = !hasRequestedTime || periods.some(period => period.weekday === Number(weekday.value)
                    && period.start_time <= startTime.value && period.end_time >= endTime.value);
                const hasNoConflict = !hasRequestedTime || !conflicts.some(entry => Number(entry.instructor_id) === Number(option.value));
                option.hidden = !(matchesDepartment && teachesCourse && availableAtRequestedTime && hasNoConflict);

                if (!option.hidden) visibleCount++;
                if (!option.hidden && option.value === selectedLecturer) remainsVisible = true;
            });

            if (!remainsVisible) keepOrSelectOnly(lecturer, optionsFor(lecturer));

            const help = document.getElementById('lecturer-help');
            if (!selectedDepartment || !selectedCourse) {
                help.textContent = 'Select a department and course to see eligible lecturers.';
            } else if (visibleCount === 0) {
                help.innerHTML = `No assigned active lecturer has approved availability at this time. <a href="{{ route('dashboard.administrator.courses.index') }}">Manage course assignments</a> or review <a href="{{ route('dashboard.administrator.availability.index') }}">availability requests</a>.`;
            } else if (!selectedLecturer && optionsFor(lecturer).length === 1) {
                help.textContent = 'The only eligible active assigned lecturer with approved availability was selected.';
            } else {
                help.textContent = visibleCount + ' eligible lecturer(s) available.';
            }
        }

        function filterSemesters() {
            if (!academicYear || !semester) return;

            const selectedYear = academicYear.value;
            const selectedSemester = semester.value;
            let remainsVisible = false;

            semesterOptions.forEach(function (option) {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                option.hidden = !selectedYear || option.dataset.academicYearId !== selectedYear;
                if (!option.hidden && option.value === selectedSemester) remainsVisible = true;
            });

            if (!remainsVisible) semester.value = '';
            else semester.value = selectedSemester;
        }

        function filterRooms() {
            if (!section || !room) return;

            const selectedSection = section.options[section.selectedIndex];
            const sectionCapacity = selectedSection && selectedSection.value
                ? Number(selectedSection.dataset.capacity || 0)
                : 0;

            const roomOptions = Array.from(room.options);
            const selectedRoom = room.value;
            let visibleCount = 0;
            let remainsVisible = false;
            const conflicts = overlappingEntries();

            roomOptions.forEach(function (option) {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                const hasCapacity = Boolean(section?.value) && Number(option.dataset.capacity) >= sectionCapacity;
                const isFree = !conflicts.some(entry => Number(entry.room_id) === Number(option.value));
                const eligible = hasCapacity && isFree;
                option.hidden = !eligible;
                if (!option.hidden) visibleCount++;
                if (!option.hidden && option.value === selectedRoom) remainsVisible = true;
            });

            const matchingRooms = optionsFor(room).sort((left, right) => Number(left.dataset.capacity) - Number(right.dataset.capacity));
            if (!remainsVisible) room.value = matchingRooms[0]?.value || '';

            const help = document.getElementById('room-help');
            if (!section.value) {
                help.textContent = 'Select a section to see eligible classrooms.';
            } else if (visibleCount === 0) {
                help.innerHTML = `No free active room has enough capacity for this section. <a href="{{ route('dashboard.administrator.rooms.index') }}">Manage rooms</a>.`;
            } else if (!selectedRoom && matchingRooms.length === 1) {
                help.textContent = 'The only free room with sufficient capacity was selected.';
            } else if (!remainsVisible && matchingRooms.length > 1) {
                help.textContent = `Recommended ${matchingRooms[0].textContent.trim()} because it is the smallest free room that fits; you can choose another.`;
            } else {
                help.textContent = visibleCount + ' eligible classroom(s) available.';
            }
        }

        function checkAvailability() {
            if (!lecturer || !weekday || !startTime || !endTime) return;

            const lecturerId = String(lecturer.value);
            const selectedWeekday = Number(weekday.value);
            const start = startTime.value;
            const end = endTime.value;

            if (!lecturerId || !selectedWeekday || !start || !end) {
                return;
            }

            const availability = (lecturerAvailabilityMap[lecturerId] || []).filter(function (entry) {
                return entry.weekday === selectedWeekday;
            });

            const eligible = availability.some(function (entry) {
                return entry.start_time <= start && entry.end_time >= end;
            });

            const help = document.getElementById('lecturer-help');
            if (!eligible) {
                help.textContent = 'The selected lecturer has no approved availability covering this day and time.';
            } else {
                help.textContent = 'The selected lecturer has approved availability covering this day and time.';
            }
        }

        department?.addEventListener('change', function () {
            filterStudentYears();
            filterSections();
            filterCourses();
        });
        studentYear?.addEventListener('change', function () {
            filterSections();
            filterCourses();
            filterRooms();
        });
        section?.addEventListener('change', function () {
            filterCourses();
            filterRooms();
        });
        course?.addEventListener('change', function () {
            filterLecturers();
            checkAvailability();
        });
        lecturer?.addEventListener('change', checkAvailability);
        [weekday, startTime, endTime].forEach(input => input?.addEventListener('change', function () {
            filterSections();
            filterCourses();
            filterLecturers();
            filterRooms();
            checkAvailability();
        }));
        academicYear?.addEventListener('change', function () { filterSemesters(); filterCourses(); });
        semester?.addEventListener('change', filterCourses);
        studentYear?.addEventListener('change', filterCourses);

        filterSemesters();
        filterStudentYears();
        filterSections();
        filterCourses();
        filterLecturers();
        filterRooms();
        checkAvailability();

        const scheduleForm = document.querySelector('#schedule-validation-feedback')?.closest('form');
        scheduleForm?.addEventListener('submit', function (event) {
            const feedback = document.getElementById('schedule-validation-feedback');
            const missing = [];

            if (!department?.value) missing.push('Select a department.');
            if (!academicYear?.value) missing.push('Select an academic year.');
            if (!semester?.value) missing.push('Select a semester.');
            if (!studentYear?.value) missing.push('Select a student year.');
            if (!section?.value) missing.push('Select a valid section.');
            if (!course?.value) missing.push('Select a valid course.');
            if (!lecturer?.value) missing.push('Select an eligible lecturer.');
            if (!room?.value) missing.push('Select an eligible classroom.');
            if (!weekday?.value) missing.push('Select a weekday.');
            if (!startTime?.value) missing.push('Enter a start time.');
            if (!endTime?.value) missing.push('Enter an end time.');

            if (startTime?.value && endTime?.value && endTime.value <= startTime.value) {
                missing.push('The end time must be later than the start time.');
            }

            if (course?.value && startTime?.value && endTime?.value) {
                const credits = Number(course.selectedOptions[0]?.dataset.credits || 0);
                const expectedDuration = Math.max(60, Math.min(180, credits * 30));
                const actualDuration = toMinutes(endTime.value) - toMinutes(startTime.value);
                if (actualDuration !== expectedDuration) {
                    missing.push(`This course requires a ${expectedDuration}-minute class period based on its credits.`);
                }
            }

            if (lecturer?.value && weekday?.value && startTime?.value && endTime?.value) {
                const availability = (lecturerAvailabilityMap[String(lecturer.value)] || []).filter(function (entry) {
                    return entry.weekday === Number(weekday.value);
                });
                const covered = availability.some(function (entry) {
                    return entry.start_time <= startTime.value && entry.end_time >= endTime.value;
                });
                if (!covered) {
                    missing.push('The lecturer has no approved availability covering this day and time.');
                }
            }

            if (missing.length > 0) {
                event.preventDefault();
                feedback.textContent = missing.join(' ');
                feedback.classList.remove('d-none');
            }
        });
    });
</script>
