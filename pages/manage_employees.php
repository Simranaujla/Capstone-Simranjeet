<?php

require_once '../config/session_check.php';
require_once '../config/database.php';


// Restrict access to employer accounts
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: dashboard.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

//Get employee search text
$search="";
if (isset($_GET['search'])){
    $search = trim($_GET['search']);
}

// Get status update message
$message = $_SESSION['employee_message'] ?? '';
$message_type = $_SESSION['employee_message_type'] ?? 'success';

unset($_SESSION['employee_message']);
unset($_SESSION['employee_message_type']);

$result = null;


try {
    // Search employees by name or email
    if ($search !== '') {

        $sql = "SELECT user_id, full_name, email, phone, account_status
                FROM users
                WHERE role_id = 2
                AND (full_name LIKE ? OR email LIKE ?)
                ORDER BY full_name";

        $stmt = mysqli_prepare($conn, $sql);

        $search_term = "%" . $search . "%";

        mysqli_stmt_bind_param(
            $stmt,
            "ss",
            $search_term,
            $search_term
        );

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        mysqli_stmt_close($stmt);
    }

    else {
        // Fetch all employee profiles
        $sql = "SELECT user_id, full_name, email, phone, account_status
                FROM users
                WHERE role_id = 2
                ORDER BY full_name";

        $result = mysqli_query($conn, $sql);
    }
}

catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());

    $message = "Unable to load employee records. Please try again.";
    $message_type = "danger";
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Employees</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <nav class="navbar navbar-dark">
        <div class="container-fluid">

            <a class="navbar-brand" href="dashboard.php">
                Employee Time Tracking System
            </a>

            <a class="btn btn-outline-light" href="logout.php">
                Logout
            </a>

        </div>
    </nav>

    <main class="container py-4">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">

            <h1 class="mb-0">Manage Employees</h1>

            <a href="create_employee.php" class="btn btn-primary">
                + Create New Employee
            </a>

        </div>

        <p class="text-muted">
            View, search and manage employee accounts.
        </p>

        <?php if (!empty($message)) { ?>

            <div class="alert alert-<?php echo htmlspecialchars($message_type); ?>" role="alert">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php } ?>

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <!-- Employee search form -->
                <form method="GET" class="row g-2 align-items-end">

                    <div class="col-md-8">

                        <label for="search" class="form-label">
                            Search Employees
                        </label>

                        <input type="text"
                            class="form-control"
                            id="search"
                            name="search"
                            placeholder="Search by name or email"
                            value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">

                    </div>

                    <div class="col-md-2 d-grid">

                        <button type="submit" class="btn btn-primary">
                            Search
                        </button>

                    </div>

                    <div class="col-md-2 d-grid">

                        <a href="manage_employees.php"
                            class="btn btn-outline-secondary">
                            Clear
                        </a>

                    </div>

                </form>

            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <h2 class="h5 mb-0">Employee List</h2>

                    <?php if ($result) { ?>

                        <span class="text-muted">
                            Total: <?php echo mysqli_num_rows($result); ?>
                        </span>

                    <?php } ?>

                </div>

                <div class="table-responsive">

                    <table class="table table-bordered table-hover align-middle mb-0">

                        <thead>
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">Email</th>
                                <th scope="col">Phone</th>
                                <th scope="col">Status</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if ($result && mysqli_num_rows($result) > 0) { ?>

                            <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                                <tr>

                                    <td>
                                        <?php echo htmlspecialchars($row['full_name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row['email']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($row['phone'] ?? ''); ?>
                                    </td>

                                    <td>

                                        <?php if ($row['account_status'] === 'Active') { ?>

                                            <span class="badge text-bg-success">
                                                Active
                                            </span>

                                        <?php } elseif ($row['account_status'] === 'Inactive') { ?>

                                            <span class="badge text-bg-secondary">
                                                Inactive
                                            </span>

                                        <?php } else { ?>

                                            <span class="badge text-bg-warning">
                                                Not Assigned
                                            </span>

                                        <?php } ?>

                                    </td>

                                    <td>

                                        <div class="d-flex flex-wrap gap-2">

                                            <a href="edit_employee.php?id=<?php echo (int)$row['user_id']; ?>"
                                                class="btn btn-outline-primary btn-sm">
                                                Edit
                                            </a>

                                            <!-- Update employee status -->
                                            <form method="POST"
                                                action="update_employee_status.php">

                                                <input type="hidden"
                                                    name="csrf_token"
                                                    value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                                <input type="hidden"
                                                    name="id"
                                                    value="<?php echo (int)$row['user_id']; ?>">

                                                <?php if ($row['account_status'] === 'Active') { ?>

                                                    <input type="hidden"
                                                        name="status"
                                                        value="Inactive">

                                                    <button type="submit"
                                                        class="btn btn-outline-danger btn-sm"
                                                        onclick="return confirm('Are you sure you want to deactivate this employee?');">
                                                        Deactivate
                                                    </button>

                                                <?php } else { ?>

                                                    <input type="hidden"
                                                        name="status"
                                                        value="Active">

                                                    <button type="submit"
                                                        class="btn btn-outline-success btn-sm"
                                                        onclick="return confirm('Are you sure you want to activate this employee?');">
                                                        Activate
                                                    </button>

                                                <?php } ?>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">

                                    <?php echo $result
                                        ? "No employees found."
                                        : "Employee records are unavailable."; ?>

                                </td>
                            </tr>

                        <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>
        </div>

        <div class="mt-4">

            <a href="dashboard.php" class="btn btn-outline-secondary">
                Back to Dashboard
            </a>

        </div>

    </main>

</body>
</html>