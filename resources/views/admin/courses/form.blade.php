<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label" for="code">Course code</label>
        <input id="code" class="form-control" name="code" value="{{ old('code', $course?->code) }}" maxlength="30" required>
    </div>
    <div class="col-md-8">
        <label class="form-label" for="title">Course title</label>
        <input id="title" class="form-control" name="title" value="{{ old('title', $course?->title) }}" maxlength="180" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="department_id">Department</label>
        <select id="department_id" class="form-select" name="department_id" required>
            <option value="">Select department</option>
            @foreach($departments as $department)
                <option value="{{ $department->id }}" @selected((string) old('department_id', $course?->department_id) === (string) $department->id)>
                    {{ $department->name }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="credits">Credits</label>
        <input id="credits" class="form-control" name="credits" type="number" min="1" value="{{ old('credits', $course?->credits) }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="is_active">Status</label>
        <select id="is_active" class="form-select" name="is_active">
            <option value="1" @selected((string) old('is_active', $course?->is_active === false ? '0' : '1') === '1')>Active</option>
            <option value="0" @selected((string) old('is_active', $course?->is_active === false ? '0' : '1') === '0')>Inactive</option>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label" for="offerings">Offered semester and student years</label>
        @php
            $selectedOfferings = array_map('strval', old('offerings', $course?->offerings->map(fn ($offering) => $offering->semester_id.':'.$offering->year_of_study)->all() ?: []));
        @endphp
        <select id="offerings" class="form-select" name="offerings[]" multiple size="10" required>
            @foreach($semesters as $semester)
                <optgroup label="{{ $semester->academicYear?->label }} - {{ $semester->name ?: 'Semester '.$semester->number }}">
                    @for($year=1;$year<=8;$year++)
                        @php
                            $offeringValue = $semester->id . ':' . $year;
                        @endphp
                        <option value="{{ $offeringValue }}" @selected(in_array((string)$offeringValue, $selectedOfferings, true))>{{ $semester->name ?: 'Semester '.$semester->number }} - Year {{ $year }}</option>
                    @endfor
                </optgroup>
            @endforeach
        </select>
        <div class="form-text">Choose each real semester and year where this course is offered. These selections control the schedule generator.</div>
    </div>
    <div class="col-12">
        <label class="form-label" for="instructor_ids">Assigned instructors</label>
        @php
            $selectedInstructorIds = array_map('strval', old('instructor_ids', $course?->instructors->pluck('id')->all() ?: []));
        @endphp
        <select id="instructor_ids" class="form-select" name="instructor_ids[]" multiple size="6"
            data-instructors-url="{{ route('dashboard.administrator.courses.instructors') }}">
            @foreach($lecturers as $lecturer)
                <option value="{{ $lecturer->id }}" data-department-id="{{ $lecturer->department_id }}" @selected(in_array((string) $lecturer->id, $selectedInstructorIds, true))>
                    {{ $lecturer->name }}
                </option>
            @endforeach
        </select>
        <div class="form-text" id="instructor-help">Only active instructors from the selected course department can be assigned.</div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const department = document.getElementById('department_id');
        const instructors = document.getElementById('instructor_ids');
        if (!department || !instructors) return;
        const help = document.getElementById('instructor-help');
        let activeRequest;

        department.addEventListener('change', async function () {
            instructors.replaceChildren();
            instructors.disabled = true;
            if (help) help.textContent = '';
            activeRequest?.abort();

            if (!department.value) {
                instructors.disabled = false;
                if (help) help.textContent = 'Select a department to load its active instructors.';
                return;
            }

            const requestController = new AbortController();
            activeRequest = requestController;
            if (help) help.textContent = 'Loading active instructors…';

            try {
                const url = new URL(instructors.dataset.instructorsUrl, window.location.origin);
                url.searchParams.set('department_id', department.value);
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: requestController.signal,
                });
                if (!response.ok) throw new Error('Unable to load instructors.');

                const eligibleInstructors = await response.json();
                eligibleInstructors.forEach(instructor => {
                    const option = new Option(instructor.name, instructor.id);
                    instructors.add(option);
                });
                if (help) {
                    help.textContent = eligibleInstructors.length
                        ? 'Only active instructors from the selected course department can be assigned.'
                        : 'No active instructors are available in this department.';
                }
            } catch (error) {
                if (error.name !== 'AbortError' && activeRequest === requestController && help) {
                    help.textContent = 'The instructor list could not be loaded. Change the department or reload this page.';
                }
            } finally {
                if (activeRequest === requestController) instructors.disabled = false;
            }
        });
    });
</script>

<div class="d-flex gap-2 mt-4">
    <button class="btn btn-primary" type="submit">{{ $course ? 'Save Changes' : 'Create Course' }}</button>
    <a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.courses.index') }}">Cancel</a>
</div>
