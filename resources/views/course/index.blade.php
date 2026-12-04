<x-layouts.app title="Courses">
<h1>Courses</h1>

@if(session('success'))
    <p style="color:green">{{ session('success') }}</p>
@endif

<a href="{{ route('courses.create') }}">Create Course</a>

<table border="1" cellpadding="10">
    <thead>
        <tr>
            <th>Name</th>
            <th>Duration</th>
            <th>Fee</th>
            <th>Difficulty</th>
            <th>Actions</th>
        </tr>
    </thead>

    <tbody>
        @foreach($courses as $course)
            <tr>
                <td>{{ $course->name }}</td>
                <td>{{ $course->duration }}</td>
                <td>{{ $course->fee }}</td>
                <td>{{ $course->difficulty }}</td>

                <td>
                    <a href="{{ route('courses.show', $course) }}">
                        View
                    </a>

                    <a href="{{ route('courses.edit', $course) }}">
                        Edit
                    </a>

                    <form action="{{ route('courses.destroy', $course) }}"
                          method="POST" style="display:inline">

                        @csrf
                        @method('DELETE')

                        <button type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
</x-layouts.app>
