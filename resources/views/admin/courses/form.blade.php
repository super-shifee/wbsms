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
        <label class="form-label" for="instructor_ids">Assigned instructors</label>
        <select id="instructor_ids" class="form-select" name="instructor_ids[]" multiple size="6">
            @foreach($lecturers as $lecturer)
                @php
                    $selectedInstructorIds = array_map('strval', old('instructor_ids', $course?->instructors->pluck('id')->all() ?: []));
                @endphp
                <option value="{{ $lecturer->id }}" @selected(in_array((string) $lecturer->id, $selectedInstructorIds, true))>
                    {{ $lecturer->name }} ({{ ucwords(str_replace('_', ' ', $lecturer->role)) }})
                </option>
            @endforeach
        </select>
        <div class="form-text">Select one or more active lecturers or department heads.</div>
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button class="btn btn-primary" type="submit">{{ $course ? 'Save Changes' : 'Create Course' }}</button>
    <a class="btn btn-outline-secondary" href="{{ route('dashboard.administrator.courses.index') }}">Cancel</a>
</div>
