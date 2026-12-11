
<x-layouts.app title="Courses">

    <h1>Courses</h1>

    <div class="list-toolbar">
        <a href="{{ route('courses.create') }}" class="btn">
            Create Course
        </a>

        <div class="list-search">
            <label for="course-search">Search Courses</label>
            <input
                type="search"
                id="course-search"
                name="search"
                placeholder="Search by course name..."
            >
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Description</th>
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->description }}</td>
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ $course->fee }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>

                    <td>
                        <a href="{{ route('courses.show', $course) }}">
                            View
                        </a>

                        <a href="{{ route('courses.edit', $course) }}">
                            Edit
                        </a>

                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        let searchTimeout;
        let courseController = null;

        function createCourseActionLink(label, href) {
            const link = document.createElement('a');
            link.textContent = label;
            link.href = href;
            return link;
        }

        function buildTableRow(course) {
            const row = document.createElement('tr');
            const values = [
                course.id,
                course.name,
                course.description ?? '',
                course.duration + ' weeks',
                course.fee,
                course.difficulty,
                course.is_active ? 'Yes' : 'No',
            ];

            values.forEach((value) => {
                const cell = document.createElement('td');
                cell.textContent = value;
                row.appendChild(cell);
            });

            const actions = document.createElement('td');
            actions.appendChild(createCourseActionLink('View', `/courses/${encodeURIComponent(course.id)}`));
            actions.appendChild(document.createTextNode(' '));
            actions.appendChild(createCourseActionLink('Edit', `/courses/${encodeURIComponent(course.id)}/edit`));
            actions.appendChild(document.createTextNode(' '));

            const form = document.createElement('form');
            form.action = `/courses/${encodeURIComponent(course.id)}`;
            form.method = 'POST';
            form.className = 'inline-form';
            form.addEventListener('submit', (event) => {
                if (!confirm('Are you sure you want to delete this record?')) {
                    event.preventDefault();
                }
            });

            const csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = '_token';
            csrf.value = document.querySelector('meta[name="csrf-token"]').content;

            const method = document.createElement('input');
            method.type = 'hidden';
            method.name = '_method';
            method.value = 'DELETE';

            const button = document.createElement('button');
            button.type = 'submit';
            button.className = 'btn';
            button.textContent = 'Delete';

            form.append(csrf, method, button);
            actions.appendChild(form);
            row.appendChild(actions);

            return row;
        }

        async function searchCourses(search) {
            if (courseController) {
                courseController.abort();
            }

            courseController = new AbortController();
            const params = new URLSearchParams();
            params.set('search', search);

            try {
                const response = await fetch(`{{ route('courses.search') }}?${params.toString()}`, {
                    signal: courseController.signal,
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error(`Search failed with status ${response.status}`);
                }

                let courses;
                try {
                    courses = await response.json();
                } catch (error) {
                    throw new Error('The server returned invalid JSON');
                }

                courseResults.replaceChildren();

                if (!Array.isArray(courses) || courses.length === 0) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');
                    cell.colSpan = 8;
                    cell.textContent = 'No courses found.';
                    row.appendChild(cell);
                    courseResults.appendChild(row);
                    return;
                }

                courses.forEach((course) => {
                    courseResults.appendChild(buildTableRow(course));
                });
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                courseResults.replaceChildren();
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 8;
                cell.textContent = 'Unable to search courses. Please try again.';
                row.appendChild(cell);
                courseResults.appendChild(row);
            }
        }

        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                searchCourses(searchInput.value);
            }, 300);
        });
    </script>

</x-layouts.app>
