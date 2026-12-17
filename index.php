
<?php
require_once 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$csrf = $_SESSION['csrf_token'] ?? '';
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Student Management Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/buttons/3.2.0/css/buttons.bootstrap5.min.css" rel="stylesheet">
</head>

<body class="bg-body-tertiary">

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg bg-primary navbar-dark px-4">
    <a class="navbar-brand fw-bold" href="#">Student Management System</a>

    <div class="ms-auto d-flex align-items-center gap-3">
        <span class="text-white">
            Welcome, <?= htmlspecialchars($_SESSION['admin_username']) ?>
        </span>

        <button class="btn btn-outline-light btn-sm" id="darkMode">
            Dark Mode
        </button>

        <form method="POST" action="logout.php">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($csrf) ?>">
            <button class="btn btn-light btn-sm">Logout</button>
        </form>
    </div>
</nav>

<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">Admin Dashboard</h3>
            <p class="text-body-secondary mb-0">Manage all student records</p>
        </div>

        <button class="btn btn-primary" id="addButton">
            + Add Student
        </button>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-body-secondary">Total Students</h6>
                    <h2 id="totalCount">0</h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-body-secondary">Active Students</h6>
                    <h2 class="text-success" id="activeCount">0</h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-body-secondary">Inactive Students</h6>
                    <h2 class="text-danger" id="inactiveCount">0</h2>
                </div>
            </div>
        </div>

    </div>

    <!-- STUDENT TABLE -->
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h5 class="fw-bold mb-0">Student Records</h5>

                <select id="statusFilter" class="form-select w-auto">
                    <option value="">All Status</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>

            <div class="table-responsive">
                <table id="studentTable"
                       class="table table-striped table-hover align-middle w-100">

                    <thead class="table-primary">
                        <tr>
                            <th>Image</th>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Department</th>
                            <th>Program</th>
                            <th>Semester</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody></tbody>
                </table>
            </div>

        </div>
    </div>

</div>


<!-- ADD / EDIT STUDENT MODAL -->
<div class="modal fade" id="studentModal" tabindex="-1">

    <div class="modal-dialog modal-lg modal-dialog-scrollable">

        <div class="modal-content">

            <!-- Form now controls the complete modal layout -->
            <form id="studentForm"
                  class="d-flex flex-column flex-grow-1 overflow-hidden">

                <div class="modal-header flex-shrink-0">
                    <h5 class="modal-title" id="modalTitle">Add Student</h5>

                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <!-- Scrollable body -->
                <div class="modal-body flex-grow-1 overflow-auto">

                    <input type="hidden" name="id" id="studentId">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($csrf) ?>">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label">Student ID *</label>
                            <input type="text" name="student_id"
                                   id="studentCode" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="full_name"
                                   id="fullName" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email"
                                   id="email" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone"
                                   id="phone" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Gender *</label>
                            <select name="gender" id="gender"
                                    class="form-select" required>
                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth"
                                   id="dob" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Department *</label>
                            <input type="text" name="department"
                                   id="department" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Program *</label>
                            <input type="text" name="program"
                                   id="program" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Semester *</label>
                            <select name="semester" id="semester"
                                    class="form-select" required>
                                <option value="">Select Semester</option>
                                <?php for ($i=1; $i<=12; $i++): ?>
                                    <option value="<?= $i ?>"><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Status *</label>
                            <select name="status" id="status" class="form-select">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Student Image *</label>

                            <input type="file" id="imageInput"
                                   class="form-control"
                                   accept="image/jpeg,image/png,image/webp">

                            <small class="text-body-secondary">
                                JPG, PNG or WebP. Maximum resized image size 500 KB.
                            </small>

                            <div class="mt-3">
                                <img id="preview"
                                     class="img-thumbnail d-none"
                                     width="120"
                                     alt="Student preview">
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Always visible footer -->
                <div class="modal-footer flex-shrink-0 bg-body">

                    <button type="button" class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-primary"
                            id="saveButton">
                        Save Student
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>


<!-- VIEW MODAL -->
<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">

        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Student Details</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body overflow-auto" id="viewContent"></div>

        </div>
    </div>
</div>


<!-- IMAGE MODAL -->
<div class="modal fade" id="imageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">
            <div class="modal-body text-center">
                <img id="largeImage" class="img-fluid rounded"
                     alt="Student photograph">
            </div>
        </div>

    </div>
</div>


<!-- JAVASCRIPT LIBRARIES -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>

<script src="https://cdn.datatables.net/buttons/3.2.0/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/3.2.0/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/3.2.0/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/3.2.0/js/buttons.print.min.js"></script>


<script>

const API = 'api.php';
const csrfToken = <?= json_encode($csrf) ?>;

const studentModal = new bootstrap.Modal(
    document.getElementById('studentModal')
);

const viewModal = new bootstrap.Modal(
    document.getElementById('viewModal')
);

const imageModal = new bootstrap.Modal(
    document.getElementById('imageModal')
);

let students = [];
let table;
let editMode = false;
let selectedImage = null;


// Escape unsafe text
function escapeHTML(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);
}


// API helper
async function apiRequest(url, options = {}) {

    const response = await fetch(url, {
        credentials: 'same-origin',
        ...options
    });

    const result = await response.json();

    if (!response.ok || !result.success) {
        throw new Error(result.message || 'Request failed');
    }

    return result;
}


// Load records
async function loadStudents() {

    try {

        const result = await apiRequest(API);

        students = result.data;

        document.getElementById('totalCount').textContent =
            students.length;

        document.getElementById('activeCount').textContent =
            students.filter(s => s.status === 'Active').length;

        document.getElementById('inactiveCount').textContent =
            students.filter(s => s.status === 'Inactive').length;

        renderTable();

    } catch (error) {
        alert(error.message);
    }
}


// DataTable
function renderTable() {

    if (table) {
        table.destroy();
    }

    table = $('#studentTable').DataTable({

        data: students,
        pageLength: 10,
        order: [],
        dom: 'Bfrtip',

        buttons: [
            {
                extend: 'csvHtml5',
                text: 'Export CSV',
                title: 'Student Records',
                exportOptions: { columns: ':not(:last-child)' }
            },
            {
                extend: 'print',
                text: 'Print',
                title: 'Student Records',
                exportOptions: { columns: ':not(:last-child)' }
            }
        ],

        columns: [

            {
                data: 'image',
                orderable: false,
                render: function(data) {
                    if (!data) return 'No image';

                    return `<img src="${data}" width="45" height="45"
                    class="rounded-circle border student-photo"
                    alt="Student photo" role="button">`;
                }
            },

            { data: 'student_id', render: v => escapeHTML(v) },
            { data: 'full_name', render: v => escapeHTML(v) },
            { data: 'email', render: v => escapeHTML(v) },
            { data: 'phone', render: v => escapeHTML(v) },
            { data: 'department', render: v => escapeHTML(v) },
            { data: 'program', render: v => escapeHTML(v) },
            { data: 'semester', render: v => escapeHTML(v) },

            {
                data: 'status',
                render: function(data) {
                    const color = data === 'Active' ? 'success' : 'danger';

                    return `<span class="badge bg-${color}">
                    ${escapeHTML(data)}</span>`;
                }
            },

            {
                data: null,
                orderable: false,
                searchable: false,
                render: function(data, type, row) {
                    return `
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-info view-btn"
                                data-id="${Number(row.id)}">View</button>

                        <button class="btn btn-warning edit-btn"
                                data-id="${Number(row.id)}">Edit</button>

                        <button class="btn btn-danger delete-btn"
                                data-id="${Number(row.id)}">Delete</button>
                    </div>`;
                }
            }

        ]
    });
}


// Status filter
$('#statusFilter').on('change', function() {
    if (table) {
        table.column(8).search(this.value).draw();
    }
});


// Add student popup
document.getElementById('addButton').addEventListener('click', function() {

    editMode = false;
    selectedImage = null;

    document.getElementById('studentForm').reset();
    document.getElementById('studentId').value = '';

    document.getElementById('modalTitle').textContent = 'Add Student';
    document.getElementById('saveButton').textContent = 'Save Student';

    document.getElementById('imageInput').required = true;
    document.getElementById('preview').classList.add('d-none');

    studentModal.show();
});


// Resize image
async function resizeImage(file) {

    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        throw new Error('Only JPG, PNG and WebP images are allowed.');
    }

    if (file.size > 10 * 1024 * 1024) {
        throw new Error('Original image must be below 10 MB.');
    }

    const img = new Image();
    const objectURL = URL.createObjectURL(file);

    try {

        await new Promise((resolve, reject) => {
            img.onload = resolve;
            img.onerror = reject;
            img.src = objectURL;
        });

        const canvas = document.createElement('canvas');

        const scale = Math.min(1, 1200 / Math.max(img.width, img.height));

        canvas.width = Math.round(img.width * scale);
        canvas.height = Math.round(img.height * scale);

        canvas.getContext('2d').drawImage(
            img, 0, 0, canvas.width, canvas.height
        );

        let quality = 0.85;
        let blob;

        do {

            blob = await new Promise(resolve =>
                canvas.toBlob(resolve, 'image/webp', quality)
            );

            if (!blob) throw new Error('Image processing failed.');

            quality -= 0.1;

        } while (blob.size > 480 * 1024 && quality >= 0.35);

        if (blob.size > 512000) {
            throw new Error('Image could not be reduced below 500 KB.');
        }

        return new File([blob], 'student.webp', {
            type: 'image/webp'
        });

    } finally {
        URL.revokeObjectURL(objectURL);
    }
}


// Image preview
document.getElementById('imageInput').addEventListener('change', async function() {

    const file = this.files[0];

    if (!file) return;

    try {

        selectedImage = await resizeImage(file);

        const preview = document.getElementById('preview');

        preview.src = URL.createObjectURL(selectedImage);
        preview.classList.remove('d-none');

    } catch (error) {

        selectedImage = null;
        this.value = '';

        alert(error.message);
    }
});


// Save / Update student
document.getElementById('studentForm').addEventListener('submit', async function(e) {

    e.preventDefault();

    const button = document.getElementById('saveButton');

    if (!editMode && !selectedImage) {
        alert('Please select a student image.');
        return;
    }

    button.disabled = true;

    try {

        const formData = new FormData(this);

        formData.append('action', editMode ? 'update' : 'create');

        if (selectedImage) {
            formData.append('image', selectedImage);
        }

        await apiRequest(API, {
            method: 'POST',
            headers: { 'X-CSRF-Token': csrfToken },
            body: formData
        });

        studentModal.hide();

        alert(editMode
            ? 'Student updated successfully!'
            : 'Student added successfully!'
        );

        selectedImage = null;

        await loadStudents();

    } catch (error) {

        alert(error.message);

    } finally {

        button.disabled = false;
    }
});


// View / Edit / Delete / Image
$('#studentTable tbody').on(
    'click',
    '.view-btn, .edit-btn, .delete-btn, .student-photo',
    async function() {

    const row = table.row($(this).closest('tr')).data();

    if (!row) return;

    const id = Number($(this).data('id') || row.id);

    // Image popup
    if ($(this).hasClass('student-photo')) {

        if (row.image) {
            document.getElementById('largeImage').src = row.image;
            imageModal.show();
        }

        return;
    }

    // View
    if ($(this).hasClass('view-btn')) {

        const fields = [
            ['Student ID', row.student_id],
            ['Full Name', row.full_name],
            ['Email', row.email],
            ['Phone', row.phone],
            ['Gender', row.gender],
            ['Date of Birth', row.date_of_birth],
            ['Department', row.department],
            ['Program', row.program],
            ['Semester', row.semester],
            ['Status', row.status]
        ];

        let html = '<div class="text-center mb-3">';

        if (row.image) {
            html += `<img src="${row.image}"
                class="img-thumbnail rounded-circle mb-3"
                width="120" alt="Student photo">`;
        }

        html += '</div><div class="row g-3">';

        fields.forEach(([label, value]) => {
            html += `
                <div class="col-md-6">
                    <strong>${label}:</strong>
                    ${escapeHTML(value || 'N/A')}
                </div>`;
        });

        html += '</div>';

        document.getElementById('viewContent').innerHTML = html;

        viewModal.show();

        return;
    }

    // Edit
    if ($(this).hasClass('edit-btn')) {

        editMode = true;
        selectedImage = null;

        document.getElementById('studentForm').reset();

        document.getElementById('studentId').value = row.id;
        document.getElementById('studentCode').value = row.student_id;
        document.getElementById('fullName').value = row.full_name;
        document.getElementById('email').value = row.email;
        document.getElementById('phone').value = row.phone || '';
        document.getElementById('gender').value = row.gender;
        document.getElementById('dob').value = row.date_of_birth || '';
        document.getElementById('department').value = row.department;
        document.getElementById('program').value = row.program;
        document.getElementById('semester').value = row.semester;
        document.getElementById('status').value = row.status;

        document.getElementById('modalTitle').textContent = 'Edit Student';
        document.getElementById('saveButton').textContent = 'Update Student';

        document.getElementById('imageInput').required = false;

        const preview = document.getElementById('preview');

        if (row.image) {
            preview.src = row.image;
            preview.classList.remove('d-none');
        } else {
            preview.classList.add('d-none');
        }

        studentModal.show();

        return;
    }

    // Delete
    if ($(this).hasClass('delete-btn')) {

        if (!confirm('Are you sure you want to delete this student?')) {
            return;
        }

        const formData = new FormData();

        formData.append('action', 'delete');
        formData.append('id', id);
        formData.append('csrf_token', csrfToken);

        try {

            await apiRequest(API, {
                method: 'POST',
                headers: { 'X-CSRF-Token': csrfToken },
                body: formData
            });

            alert('Student deleted successfully!');

            await loadStudents();

        } catch (error) {

            alert(error.message);
        }
    }

});


// Dark mode
document.getElementById('darkMode').addEventListener('click', function() {

    const html = document.documentElement;

    const dark = html.getAttribute('data-bs-theme') === 'dark';

    html.setAttribute('data-bs-theme', dark ? 'light' : 'dark');

    this.textContent = dark ? 'Dark Mode' : 'Light Mode';
});


// Initial load
$(document).ready(function() {
    loadStudents();
});

</script>

</body>
</html>
