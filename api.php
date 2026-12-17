
<?php
require_once 'db.php';

header('Content-Type: application/json; charset=utf-8');

function respond($success, $message, $data = null, $code = 200) {
    http_response_code($code);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Every API request requires admin login
if (!isset($_SESSION['admin_id'])) {
    respond(false, 'Unauthorized. Please login.', null, 401);
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// GET requests: View students
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->query("SELECT * FROM students ORDER BY id DESC");
        $students = $stmt->fetchAll();

        foreach ($students as &$student) {
            $student['image'] = $student['image']
                ? 'data:' . $student['image_type'] . ';base64,' . base64_encode($student['image'])
                : null;
        }
        unset($student);

        respond(true, 'Students retrieved successfully.', $students);

    } catch (PDOException $e) {
        respond(false, 'Unable to retrieve students.', null, 500);
    }
}

// Only POST requests can modify records
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Method not allowed.', null, 405);
}

// CSRF protection
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';

if (!isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)) {
    respond(false, 'Invalid security token.', null, 403);
}

// Delete student
if ($action === 'delete') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if (!$id) {
        respond(false, 'Invalid student ID.', null, 400);
    }

    $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
    $stmt->execute([$id]);

    if (!$stmt->rowCount()) {
        respond(false, 'Student not found.', null, 404);
    }

    respond(true, 'Student deleted successfully.');
}

// Validate student fields
$fields = [
    'student_id',
    'full_name',
    'email',
    'phone',
    'gender',
    'date_of_birth',
    'department',
    'program',
    'semester',
    'status'
];

$data = [];

foreach ($fields as $field) {
    $data[$field] = trim($_POST[$field] ?? '');
}

if (
    $data['student_id'] === '' ||
    $data['full_name'] === '' ||
    $data['email'] === '' ||
    $data['department'] === '' ||
    $data['program'] === '' ||
    $data['semester'] === ''
) {
    respond(false, 'Please fill all required fields.', null, 422);
}

if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Please enter a valid email address.', null, 422);
}

if (!in_array($data['gender'], ['Male', 'Female', 'Other'], true)) {
    respond(false, 'Invalid gender.', null, 422);
}

if (!in_array($data['status'], ['Active', 'Inactive'], true)) {
    respond(false, 'Invalid status.', null, 422);
}

if (!filter_var($data['semester'], FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 12]
])) {
    respond(false, 'Semester must be between 1 and 12.', null, 422);
}

if ($data['date_of_birth'] !== '') {
    $date = DateTime::createFromFormat('!Y-m-d', $data['date_of_birth']);

    if (!$date || $date->format('Y-m-d') !== $data['date_of_birth']) {
        respond(false, 'Invalid date of birth.', null, 422);
    }
} else {
    $data['date_of_birth'] = null;
}

// Validate uploaded image
$image = null;
$imageType = null;

if (isset($_FILES['image']) &&
    $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {

    $file = $_FILES['image'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        respond(false, 'Image upload failed.', null, 422);
    }

    if ($file['size'] > 512000) {
        respond(false, 'Image must be smaller than 500 KB.', null, 422);
    }

    $info = @getimagesize($file['tmp_name']);

    $allowed = [
        'image/jpeg' => 'image/jpeg',
        'image/png' => 'image/png',
        'image/webp' => 'image/webp'
    ];

    $mime = $info['mime'] ?? '';

    if (!$info || !isset($allowed[$mime])) {
        respond(false, 'Only JPG, PNG and WebP images are allowed.', null, 422);
    }

    $image = file_get_contents($file['tmp_name']);
    $imageType = $mime;
}

try {

    if ($action === 'create') {

        if (!$image) {
            respond(false, 'Please upload a student image.', null, 422);
        }

        $stmt = $pdo->prepare(
            "INSERT INTO students
            (student_id, full_name, email, phone, gender,
             date_of_birth, department, program, semester,
             status, image, image_type)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $data['student_id'], $data['full_name'],
            $data['email'], $data['phone'], $data['gender'],
            $data['date_of_birth'], $data['department'],
            $data['program'], $data['semester'],
            $data['status'], $image, $imageType
        ]);

        respond(true, 'Student added successfully.');

    } elseif ($action === 'update') {

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id) {
            respond(false, 'Invalid student ID.', null, 400);
        }

        if ($image) {
            $stmt = $pdo->prepare(
                "UPDATE students SET
                student_id=?, full_name=?, email=?, phone=?,
                gender=?, date_of_birth=?, department=?,
                program=?, semester=?, status=?, image=?, image_type=?
                WHERE id=?"
            );

            $stmt->execute([
                $data['student_id'], $data['full_name'],
                $data['email'], $data['phone'], $data['gender'],
                $data['date_of_birth'], $data['department'],
                $data['program'], $data['semester'],
                $data['status'], $image, $imageType, $id
            ]);

        } else {
            $stmt = $pdo->prepare(
                "UPDATE students SET
                student_id=?, full_name=?, email=?, phone=?,
                gender=?, date_of_birth=?, department=?,
                program=?, semester=?, status=?
                WHERE id=?"
            );

            $stmt->execute([
                $data['student_id'], $data['full_name'],
                $data['email'], $data['phone'], $data['gender'],
                $data['date_of_birth'], $data['department'],
                $data['program'], $data['semester'],
                $data['status'], $id
            ]);
        }

        if (!$stmt->rowCount()) {
            $check = $pdo->prepare("SELECT id FROM students WHERE id=?");
            $check->execute([$id]);

            if (!$check->fetch()) {
                respond(false, 'Student not found.', null, 404);
            }
        }

        respond(true, 'Student updated successfully.');

    } else {
        respond(false, 'Invalid action.', null, 400);
    }

} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        respond(false, 'Student ID or email already exists.', null, 409);
    }

    respond(false, 'Database operation failed.', null, 500);
}
