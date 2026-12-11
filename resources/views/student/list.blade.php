
<x-layouts.app title="Students">

    <h1>Students</h1>

    <div class="list-toolbar">
        <a href="{{ route('students.create') }}" class="btn">
            Create Student
        </a>

        <div class="list-search">
            <label for="student-search">Search Students</label>
            <input
                type="search"
                id="student-search"
                name="search"
                placeholder="Search students..."
            >
        </div>
    </div>

    <div class="pagination-controls">
        <button type="button" id="student-previous" disabled>Previous</button>
        <span id="student-page">Page 1</span>
        <button type="button" id="student-next" disabled>Next</button>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody id="student-table-body">
            {{-- Students will be loaded using Fetch API --}}
        </tbody>
    </table>

    <script>
        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null;
        let studentSearchTimeout;

        const studentTableBody = document.querySelector('#student-table-body');
        const studentSearch = document.querySelector('#student-search');
        const studentPrevious = document.querySelector('#student-previous');
        const studentNext = document.querySelector('#student-next');
        const studentPage = document.querySelector('#student-page');

        function createLink(label, href) {
            const link = document.createElement('a');
            link.textContent = label;
            link.href = href;
            return link;
        }

        function renderStudents(data) {
            studentTableBody.replaceChildren();

            if (!Array.isArray(data.students) || data.students.length === 0) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 5;
                cell.textContent = 'No students found.';
                row.appendChild(cell);
                studentTableBody.appendChild(row);
                return;
            }

            data.students.forEach((student) => {
                const row = document.createElement('tr');

                [student.id, student.name, student.email, student.phone].forEach((value) => {
                    const cell = document.createElement('td');
                    cell.textContent = value;
                    row.appendChild(cell);
                });

                const actions = document.createElement('td');
                actions.appendChild(createLink('View', `/students/${encodeURIComponent(student.id)}`));
                actions.appendChild(document.createTextNode(' '));
                actions.appendChild(createLink('Edit', `/students/${encodeURIComponent(student.id)}/edit`));
                actions.appendChild(document.createTextNode(' '));

                const form = document.createElement('form');
                form.action = `/students/${encodeURIComponent(student.id)}`;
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
                studentTableBody.appendChild(row);
            });
        }

        function updateStudentPagination(currentPage, lastPage) {
            studentPrevious.disabled = currentPage === 1;
            studentNext.disabled = currentPage === lastPage;
            studentPage.textContent = `Page ${currentPage}`;
        }

        async function loadStudents(page = 1) {
            if (studentController) {
                studentController.abort();
            }

            studentController = new AbortController();
            const params = new URLSearchParams();
            params.set('search', studentSearch.value);
            params.set('page', page);

            try {
                const response = await fetch(`{{ route('students.data') }}?${params.toString()}`, {
                    signal: studentController.signal,
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error(`Request failed with status ${response.status}`);
                }

                let data;
                try {
                    data = await response.json();
                } catch (error) {
                    throw new Error('The server returned invalid JSON');
                }

                renderStudents(data);
                currentStudentPage = data.current_page;
                lastStudentPage = data.last_page;
                updateStudentPagination(currentStudentPage, lastStudentPage);
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                studentTableBody.replaceChildren();
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 5;
                cell.textContent = 'Unable to load students. Please try again.';
                row.appendChild(cell);
                studentTableBody.appendChild(row);
                updateStudentPagination(currentStudentPage, lastStudentPage);
            }
        }

        studentNext.addEventListener('click', () => {
            if (currentStudentPage < lastStudentPage) {
                loadStudents(currentStudentPage + 1);
            }
        });

        studentPrevious.addEventListener('click', () => {
            if (currentStudentPage > 1) {
                loadStudents(currentStudentPage - 1);
            }
        });

        studentSearch.addEventListener('input', () => {
            clearTimeout(studentSearchTimeout);
            studentSearchTimeout = setTimeout(() => {
                loadStudents(1);
            }, 300);
        });

        document.addEventListener('DOMContentLoaded', () => {
            loadStudents(1);
        });
    </script>

</x-layouts.app>
