<div class="row g-3">
    <div class="col-md-4"><label class="form-label" for="department_id">Department</label><select id="department_id" class="form-select" name="department_id" required><option value="">Select department</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected((string)old('department_id',$schedule?->section?->department_id)===(string)$department->id)>{{ $department->name }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label" for="academic_year_id">Academic Year</label><select id="academic_year_id" class="form-select" name="academic_year_id" required><option value="">Select year</option>@foreach($academicYears as $year)<option value="{{ $year->id }}" @selected((string)old('academic_year_id',$schedule?->semester?->academic_year_id)===(string)$year->id)>{{ $year->label }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label" for="semester_id">Semester</label><select id="semester_id" class="form-select" name="semester_id" required><option value="">Select semester</option>@foreach($semesters as $semester)<option value="{{ $semester->id }}" data-academic-year-id="{{ $semester->academic_year_id }}" @selected((string)old('semester_id',$schedule?->semester_id)===(string)$semester->id)>{{ $semester->name ?: 'Semester '.$semester->number }} — {{ $semester->academicYear?->label }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label" for="student_year">Student Year</label><select id="student_year" class="form-select" name="student_year" required><option value="">Select year</option>@for($year=1;$year<=8;$year++)<option value="{{ $year }}" @selected((string)old('student_year',$schedule?->section?->year_of_study)===(string)$year)>Year {{ $year }}</option>@endfor</select></div>
    <div class="col-md-5"><label class="form-label" for="section_id">Section</label><select id="section_id" class="form-select" name="section_id" required><option value="">Select section</option>@foreach($sections as $section)<option value="{{ $section->id }}" data-department-id="{{ $section->department_id }}" data-year-of-study="{{ $section->year_of_study }}" data-capacity="{{ $section->capacity }}" @selected((string)old('section_id',$schedule?->section_id)===(string)$section->id)>{{ $section->name }} — Year {{ $section->year_of_study }}</option>@endforeach</select><div class="form-text" id="section-help">Select a department and student year to see matching sections.</div></div>
    <div class="col-md-4"><label class="form-label" for="course_id">Course</label><select id="course_id" class="form-select" name="course_id" required><option value="">Select course</option>@foreach($courses as $course)<option value="{{ $course->id }}" data-department-id="{{ $course->department_id }}" @selected((string)old('course_id',$schedule?->course_id)===(string)$course->id)>{{ $course->code }} — {{ $course->title }}</option>@endforeach</select><div class="form-text" id="course-help">Select a department to see matching courses.</div></div>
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

        const sectionOptions = section ? Array.from(section.options) : [];
        const courseOptions = course ? Array.from(course.options) : [];
        const lecturerOptions = lecturer ? Array.from(lecturer.options) : [];
        const semesterOptions = semester ? Array.from(semester.options) : [];

        function filterSections() {
            if (!department || !studentYear || !section) return;

            const selectedDepartment = department.value;
            const selectedYear = studentYear.value;
            const selectedSection = section.value;
            let visibleCount = 0;
            let remainsVisible = false;

            sectionOptions.forEach(function (option) {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                const matchesDepartment = !selectedDepartment || option.dataset.departmentId === selectedDepartment;
                const matchesYear = !selectedYear || option.dataset.yearOfStudy === selectedYear;
                option.hidden = !(matchesDepartment && matchesYear);

                if (!option.hidden) visibleCount++;
                if (!option.hidden && option.value === selectedSection) remainsVisible = true;
            });

            if (!remainsVisible) section.value = '';

            filterRooms();

            const help = document.getElementById('section-help');
            if (!selectedDepartment || !selectedYear) {
                help.textContent = 'Select a department and student year to see matching sections.';
            } else if (visibleCount === 0) {
                help.textContent = 'No sections found for this department and student year.';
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

            courseOptions.forEach(function (option) {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                option.hidden = !selectedDepartment || option.dataset.departmentId !== selectedDepartment;
                if (!option.hidden) visibleCount++;
                if (!option.hidden && option.value === selectedCourse) remainsVisible = true;
            });

            if (!remainsVisible) course.value = '';

            const help = document.getElementById('course-help');
            if (!selectedDepartment) {
                help.textContent = 'Select a department to see matching courses.';
            } else if (visibleCount === 0) {
                help.textContent = 'No courses found for this department.';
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

            lecturerOptions.forEach(function (option) {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                const courseIds = (option.dataset.courseIds || '').split(',').filter(Boolean);
                const matchesDepartment = !selectedDepartment || option.dataset.departmentId === selectedDepartment;
                const teachesCourse = !selectedCourse || courseIds.includes(selectedCourse);
                option.hidden = !(matchesDepartment && teachesCourse);

                if (!option.hidden) visibleCount++;
                if (!option.hidden && option.value === selectedLecturer) remainsVisible = true;
            });

            if (!remainsVisible) lecturer.value = '';

            const help = document.getElementById('lecturer-help');
            if (!selectedDepartment || !selectedCourse) {
                help.textContent = 'Select a department and course to see eligible lecturers.';
            } else if (visibleCount === 0) {
                help.textContent = 'No eligible lecturers found for this department and course.';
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

            roomOptions.forEach(function (option) {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                const eligible = sectionCapacity === 0 || Number(option.dataset.capacity) >= sectionCapacity;
                option.hidden = !eligible;
                if (!option.hidden) visibleCount++;
                if (!option.hidden && option.value === selectedRoom) remainsVisible = true;
            });

            if (!remainsVisible) room.value = '';

            const help = document.getElementById('room-help');
            if (!section.value) {
                help.textContent = 'Select a section to see eligible classrooms.';
            } else if (visibleCount === 0) {
                help.textContent = 'No active classrooms have enough capacity for this section.';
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
            }
        }

        department?.addEventListener('change', function () {
            filterSections();
            filterCourses();
        });
        studentYear?.addEventListener('change', function () {
            filterSections();
            filterRooms();
        });
        section?.addEventListener('change', filterRooms);
        course?.addEventListener('change', function () {
            filterLecturers();
            checkAvailability();
        });
        lecturer?.addEventListener('change', checkAvailability);
        weekday?.addEventListener('change', checkAvailability);
        startTime?.addEventListener('change', checkAvailability);
        endTime?.addEventListener('change', checkAvailability);
        academicYear?.addEventListener('change', filterSemesters);

        filterSections();
        filterCourses();
        filterLecturers();
        filterRooms();
        filterSemesters();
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
