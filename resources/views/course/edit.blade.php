<x-layouts.app title="Edit Course">
<h1>Edit Course</h1>

@if($errors->any())
    @foreach($errors->all() as $error)
        <p style="color:red">{{ $error }}</p>
    @endforeach
@endif

<form action="{{ route('courses.update', $course) }}" method="POST">
    @csrf
    @method('PUT')

    <label>Course Name</label>
    <input type="text" name="name"
           value="{{ old('name', $course->name) }}" required>
    <br><br>

    <label>Description</label>
    <textarea name="description">{{ old('description', $course->description) }}</textarea>
    <br><br>

    <label>Duration</label>
    <input type="number" name="duration"
           value="{{ old('duration', $course->duration) }}" required>
    <br><br>

    <label>Fee</label>
    <input type="number" name="fee" step="0.01"
           value="{{ old('fee', $course->fee) }}" required>
    <br><br>

    <label>Difficulty</label>
    <input type="text" name="difficulty"
           value="{{ old('difficulty', $course->difficulty) }}" required>
    <br><br>

    <label>Active</label>
    <input type="checkbox" name="is_active" value="1"
           {{ old('is_active', $course->is_active) ? 'checked' : '' }}>
    <br><br>

    <button type="submit">Update Course</button>
</form>
</x-layouts.app>
