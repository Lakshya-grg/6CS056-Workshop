<x-layouts.app title="Create Course">
<h1>Create Course</h1>

@if($errors->any())
    @foreach($errors->all() as $error)
        <p style="color:red">{{ $error }}</p>
    @endforeach
@endif

<form action="{{ route('courses.store') }}" method="POST">
    @csrf

    <label>Course Name</label>
    <input type="text" name="name" required>
    <br><br>

    <label>Description</label>
    <textarea name="description"></textarea>
    <br><br>

    <label>Duration</label>
    <input type="number" name="duration" min="1" required>
    <br><br>

    <label>Fee</label>
    <input type="number" name="fee" step="0.01" min="0" required>
    <br><br>

    <label>Difficulty</label>
    <input type="text" name="difficulty" required>
    <br><br>

    <label>Active</label>
    <input type="checkbox" name="is_active" value="1" checked>
    <br><br>

    <button type="submit">Save Course</button>
</form>
</x-layouts.app>
