@extends('layouts.app')

@section('title', 'Generate Schedule · '.config('app.name'))

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <h1 class="h3 mb-3">Generate Schedule</h1>
            @include('admin.partials.errors')
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form id="generate-schedule-form" method="POST" action="{{ route('dashboard.administrator.schedule-generation.generate') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="academic_year_id">Academic Year</label>
                                <select id="academic_year_id" class="form-select" name="academic_year_id" required>
                                    <option value="">Select academic year</option>
                                    @foreach($academicYears as $academicYear)
                                        <option value="{{ $academicYear->id }}" @selected(old('academic_year_id') == $academicYear->id)>{{ $academicYear->label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="semester_id">Semester</label>
                                <select id="semester_id" class="form-select" name="semester_id" required>
                                    <option value="">Select semester</option>
                                    @foreach($semesters as $semester)
                                        <option value="{{ $semester->id }}" data-academic-year-id="{{ $semester->academic_year_id }}" @selected(old('semester_id') == $semester->id)>{{ $semester->name ?: 'Semester '.$semester->number }} — {{ $semester->academicYear?->label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="department_id">Department</label>
                                <select id="department_id" class="form-select" name="department_id" required>
                                    <option value="">Select department</option>
                                    @foreach($departments as $department)
                                        <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="type">Schedule Type</label>
                                <select id="type" class="form-select" name="type" required>
                                    <option value="class" selected>Class</option>
                                </select>
                                <div class="form-text">Automatic generation currently supports class timetables.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="student_year">Student Year</label>
                                <select id="student_year" class="form-select" name="student_year" required>
                                    <option value="">Select student year</option>
                                    @foreach($studentYears as $year)
                                        <option value="{{ $year }}" @selected((string) old('student_year') === (string) $year)>Year {{ $year }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="section_id">Active Section</label>
                                <select id="section_id" class="form-select" name="section_id" required>
                                    <option value="">Select section</option>
                                    @foreach($sections as $section)
                                        <option value="{{ $section->id }}" data-department-id="{{ $section->department_id }}" data-year="{{ $section->year_of_study }}" data-capacity="{{ $section->capacity }}" @selected((string) old('section_id') === (string) $section->id)>{{ $section->department?->name }} - Year {{ $section->year_of_study }} - {{ $section->name }} - capacity {{ $section->capacity }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text" id="sections-help">Select a department and student year to see matching active sections.</div>
                                @if($sections->isEmpty())
                                    <div class="form-text text-warning">No active sections exist. Create or activate a section with the correct department, student year, and planned capacity.</div>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="course_id">Active Course</label>
                                <select id="course_id" class="form-select" name="course_id" required>
                                    <option value="">Select course</option>
                                    @foreach($courses as $course)
                                        <option value="{{ $course->id }}" data-department-id="{{ $course->department_id }}" data-credits="{{ $course->credits }}" @selected((string) old('course_id') === (string) $course->id)>{{ $course->code }} - {{ $course->title }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text" id="courses-help">Courses are filtered by department, active semester offering, and student year.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="instructor_id">Assigned Lecturer</label>
                                <select id="instructor_id" class="form-select" name="instructor_id" required>
                                    <option value="">Select course first</option>
                                    @foreach($lecturers as $lecturer)
                                        <option value="{{ $lecturer->id }}" data-department-id="{{ $lecturer->department_id }}" @selected((string) old('instructor_id') === (string) $lecturer->id)>{{ $lecturer->name }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text" id="lecturers-help">Only course-assigned lecturers with approved availability are selectable.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="room_id">Suitable Classroom</label>
                                <select id="room_id" class="form-select" name="room_id" required>
                                    <option value="">Select classroom</option>
                                    @foreach($rooms as $room)
                                        <option value="{{ $room->id }}" data-capacity="{{ $room->capacity }}" @selected((string) old('room_id') === (string) $room->id)>{{ $room->name }} - capacity {{ $room->capacity }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text" id="rooms-help">Rooms are filtered by the selected section capacity. Conflicts are checked during generation.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="weekday">Teaching Day</label>
                                <select id="weekday" class="form-select" name="weekday" required>
                                    <option value="">Select day</option>
                                    @foreach([1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'] as $number=>$day)
                                        <option value="{{ $number }}" @selected((string) old('weekday', '1') === (string) $number)>{{ $day }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="start_time">Available from</label>
                                <input id="start_time" class="form-control" name="start_time" type="time" value="{{ old('start_time', '08:00') }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="end_time">Available until</label>
                                <input id="end_time" class="form-control" name="end_time" type="time" value="{{ old('end_time', '17:00') }}" required>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-4">
                            <button id="generate-schedule-button" class="btn btn-primary" type="submit">Generate &amp; Publish Schedule</button>
                            <a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.schedules.index') }}">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const academicYear = document.getElementById('academic_year_id');
            const semester = document.getElementById('semester_id');
            const department = document.getElementById('department_id');
            const studentYear = document.getElementById('student_year');
            const section = document.getElementById('section_id');
            const course = document.getElementById('course_id');
            const lecturer = document.getElementById('instructor_id');
            const room = document.getElementById('room_id');
            const weekday = document.getElementById('weekday');
            const startTime = document.getElementById('start_time');
            const endTime = document.getElementById('end_time');
            if (!academicYear || !semester || !department || !studentYear || !section || !course || !lecturer || !room || !weekday) return;

            const options = Array.from(semester.options);
            function filterSemesters() {
                const selectedYear = academicYear.value;
                const selectedSemester = semester.value;
                let found = false;
                options.forEach(function (option) {
                    if (!option.value) { option.hidden = false; return; }
                    option.hidden = option.dataset.academicYearId !== selectedYear;
                    if (!option.hidden && option.value === selectedSemester) found = true;
                });
                if (!found) semester.value = '';
            }
            const sectionOptions = Array.from(section.options);
            const courseOptions = Array.from(course.options);
            const lecturerOptions = Array.from(lecturer.options);
            const roomOptions = Array.from(room.options);
            const yearOptions = Array.from(studentYear.options);
            const courseInstructorMap = @json($courseInstructorMap);
            const courseOfferingMap = @json($courseOfferingMap);
            const availabilityMap = @json($approvedAvailabilityMap);
            const toMinutes = value => {
                if (!value) return null;
                const [hours, minutes] = value.split(':').map(Number);
                return hours * 60 + minutes;
            };
            function selectOnlyMatch(select, matchingOptions) {
                if (matchingOptions.some(option => option.value === select.value)) return;
                select.value = matchingOptions.length === 1 ? matchingOptions[0].value : '';
            }
            function filterStudentYears() {
                const current = studentYear.value;
                yearOptions.forEach(option => {
                    if (!option.value) return;
                    const hasSection = sectionOptions.some(sectionOption => sectionOption.value
                        && sectionOption.dataset.departmentId === department.value
                        && sectionOption.dataset.year === option.value);
                    option.hidden = !department.value || !hasSection;
                });
                selectOnlyMatch(studentYear, yearOptions.filter(option => option.value && !option.hidden));
                if (!studentYear.value && current) studentYear.value = '';
            }
            function filterSections() {
                let visible = 0;
                sectionOptions.forEach(option => {
                    if (!option.value) return;
                    const matches = option.dataset.departmentId === department.value && option.dataset.year === studentYear.value;
                    option.hidden = !matches;
                    if (!matches && option.selected) option.selected = false;
                    if (matches) visible++;
                });
                selectOnlyMatch(section, sectionOptions.filter(option => option.value && !option.hidden));
                document.getElementById('sections-help').textContent = !department.value
                    ? 'Select a department to see active sections.'
                    : !studentYear.value
                        ? 'Select a student year to see active sections.'
                        : visible ? visible + ' active section(s) match.' : 'No active section matches this department and year. Create or activate one.';
                filterRooms();
            }
            function filterCourses() {
                let visible = 0;
                courseOptions.forEach(option => {
                    if (!option.value) return;
                    const offerings = courseOfferingMap[String(option.value)] || [];
                    const offeredForSelection = offerings.some(offering => Number(offering.semester_id) === Number(semester.value)
                        && Number(offering.year_of_study) === Number(studentYear.value));
                    const matches = option.dataset.departmentId === department.value && offeredForSelection;
                    option.hidden = !matches;
                    if (!matches && option.selected) option.selected = false;
                    if (matches) visible++;
                });
                selectOnlyMatch(course, courseOptions.filter(option => option.value && !option.hidden));
                document.getElementById('courses-help').textContent = visible
                    ? visible + ' active course offering(s) match this department, semester, and year.'
                    : 'No active course offering matches these selections. Add the real course offering in Course Management.';
                filterLecturers();
            }
            function hasApprovedSlot(lecturerId) {
                const credits = Number(course.selectedOptions[0]?.dataset.credits || 3);
                const duration = Math.max(60, Math.min(180, credits * 30));
                const from = toMinutes(startTime.value);
                const until = toMinutes(endTime.value);
                const periods = availabilityMap[String(lecturerId)] || [];
                if (from === null || until === null || until <= from) return false;
                for (let slot = Math.ceil(from / 30) * 30; slot + duration <= until; slot += 30) {
                    if (periods.some(period => Number(period.weekday) === Number(weekday.value)
                        && toMinutes(period.start_time) <= slot
                        && toMinutes(period.end_time) >= slot + duration)) return true;
                }
                return false;
            }
            function filterLecturers() {
                const assignedIds = (courseInstructorMap[String(course.value)] || []).map(String);
                let visible = 0;
                lecturerOptions.forEach(option => {
                    if (!option.value) return;
                    const matches = option.dataset.departmentId === department.value
                        && assignedIds.includes(option.value)
                        && hasApprovedSlot(option.value);
                    option.hidden = !matches;
                    if (!matches && option.selected) option.selected = false;
                    if (matches) visible++;
                });
                selectOnlyMatch(lecturer, lecturerOptions.filter(option => option.value && !option.hidden));
                document.getElementById('lecturers-help').textContent = !course.value
                    ? 'Choose a course to see its active assigned lecturers.'
                    : visible ? visible + ' assigned lecturer(s) have approved availability for this day and time range.'
                        : 'No active course-assigned lecturer has approved availability in this range. Assign a lecturer or approve availability.';
            }
            function filterRooms() {
                const selectedSection = section.selectedOptions[0];
                const capacity = Number(selectedSection?.dataset.capacity || 0);
                let visible = 0;
                roomOptions.forEach(option => {
                    if (!option.value) return;
                    const matches = capacity > 0 && Number(option.dataset.capacity) >= capacity;
                    option.hidden = !matches;
                    if (!matches && option.selected) option.selected = false;
                    if (matches) visible++;
                });
                const matchingRooms = roomOptions.filter(option => option.value && !option.hidden)
                    .sort((left, right) => Number(left.dataset.capacity) - Number(right.dataset.capacity));
                if (!matchingRooms.some(option => option.value === room.value)) room.value = matchingRooms[0]?.value || '';
                document.getElementById('rooms-help').textContent = !section.value
                    ? 'Choose a section to filter rooms by planned capacity.'
                    : visible > 1 ? 'Recommended ' + matchingRooms[0].textContent.trim() + ' as the smallest room that fits. Choose another if needed.'
                        : visible ? 'The only active room with sufficient capacity was selected.'
                        : 'No active room can fit planned capacity ' + capacity + '. Add or activate a larger real room.';
            }
            academicYear.addEventListener('change', filterSemesters);
            semester.addEventListener('change', filterCourses);
            department.addEventListener('change', () => { filterStudentYears(); filterSections(); filterCourses(); });
            studentYear.addEventListener('change', () => { filterSections(); filterCourses(); });
            section.addEventListener('change', filterRooms);
            course.addEventListener('change', filterLecturers);
            [weekday, startTime, endTime].forEach(input => input.addEventListener('change', filterLecturers));
            filterSemesters();
            filterStudentYears();
            filterSections();
            filterCourses();

            const form = document.getElementById('generate-schedule-form');
            const submitButton = document.getElementById('generate-schedule-button');
            form.addEventListener('submit', function () {
                if (!form.reportValidity()) return;
                submitButton.disabled = true;
                submitButton.textContent = 'Generating and publishing...';
            });
        });
    </script>
@endsection
