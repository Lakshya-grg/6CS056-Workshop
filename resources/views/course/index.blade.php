<x-layouts.app title="Courses">
<h1>Courses</h1>

@if(session('success'))
    <p style="color:green">{{ session('success') }}</p>
@endif

<a href="{{ route('courses.create') }}">Create Course</a>

<div class="form-group">
    <label for="course-search">Search Courses</label>

    <input
        type="search"
        id="course-search"
        placeholder="Search by course name..."
    >
</div>

<table border="1" cellpadding="10">
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Duration</th>
            <th>Fee</th>
            <th>Difficulty</th>
            <th>Actions</th>
        </tr>
    </thead>

    <tbody id="course-results">

    @forelse($courses as $course)

        <tr>
            <td>{{ $course->id }}</td>

            <td>{{ $course->name }}</td>

            <td>{{ $course->duration }}</td>

            <td>Rs. {{ number_format($course->fee, 2) }}</td>

            <td>{{ $course->difficulty }}</td>

            <td>
                <a href="{{ route('courses.show', $course->id) }}">
                    View
                </a>

                <a href="{{ route('courses.edit', $course->id) }}">
                    Edit
                </a>

                <form
                    action="{{ route('courses.destroy', $course->id) }}"
                    method="POST"
                    class="inline-form"
                    onsubmit="return confirm('Are you sure you want to delete this record?')"
                >
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn">
                        Delete
                    </button>
                </form>
            </td>
        </tr>

    @empty

        <tr>
            <td colspan="6">No courses found.</td>
        </tr>

    @endforelse

</tbody>
</table>
<script>

const searchInput = document.querySelector('#course-search');
const courseResults = document.querySelector('#course-results');

// Store the timeout
let searchTimeout;

// Store the previous request controller
let courseController = null;


// Search courses using Fetch API
async function searchCourses(search) {

    // Cancel the previous request
    if (courseController) {
        courseController.abort();
    }

    // Create a new AbortController
    courseController = new AbortController();

    // Build URL parameters
    const params = new URLSearchParams();

    params.append('search', search);

    // Build search URL
    const url = `/courses/search?${params.toString()}`;

    try {

        // Send Fetch request
        const response = await fetch(url, {
            headers: {
                'Accept': 'application/json'
            },
            signal: courseController.signal
        });

        // Check response status
        if (!response.ok) {
            throw new Error('Failed to search courses.');
        }

        // Convert response to JSON
        const courses = await response.json();

        // Clear existing rows
        courseResults.innerHTML = '';

        // Check if courses exist
        if (courses.length === 0) {

            courseResults.innerHTML = `
                <tr>
                    <td colspan="6">No courses found.</td>
                </tr>
            `;

            return;
        }

        // Create table rows
        courses.forEach(course => {

            courseResults.insertAdjacentHTML(
                'beforeend',
                buildTableRow(course)
            );

        });

    } catch (error) {

        // Ignore cancelled requests
        if (error.name === 'AbortError') {
            return;
        }

        console.error('Course search error:', error);

        courseResults.innerHTML = `
            <tr>
                <td colspan="6">
                    Unable to load courses. Please try again.
                </td>
            </tr>
        `;
    }
}


// Build HTML for each course
function buildTableRow(course) {

    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

    return `
        <tr>

            <td>${course.id}</td>

            <td>${escapeHTML(course.name)}</td>

            <td>${course.duration}</td>

            <td>Rs. ${Number(course.fee).toFixed(2)}</td>

            <td>${escapeHTML(course.difficulty)}</td>

            <td>

                <a href="/courses/${course.id}">
                    View
                </a>

                <a href="/courses/${course.id}/edit">
                    Edit
                </a>

                <form
                    action="/courses/${course.id}"
                    method="POST"
                    class="inline-form"
                    onsubmit="return confirm('Are you sure you want to delete this record?')"
                >

                    <input
                        type="hidden"
                        name="_token"
                        value="${csrfToken}"
                    >

                    <input
                        type="hidden"
                        name="_method"
                        value="DELETE"
                    >

                    <button type="submit" class="btn">
                        Delete
                    </button>

                </form>

            </td>

        </tr>
    `;
}


// Escape text before inserting it into HTML
function escapeHTML(value) {

    return String(value ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[character]);

}


// Debounced search
searchInput.addEventListener('input', function() {

    // Clear previous timeout
    clearTimeout(searchTimeout);

    // Start a new timeout
    searchTimeout = setTimeout(() => {

        searchCourses(this.value);

    }, 400);

});

</script>
</x-layouts.app>
