<?php

require_once '../config/session_check.php';
require_once '../config/database.php';

// Restrict access to employers only
if ($_SESSION['role_id'] != 1) {
    header("Location: dashboard.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$message_type = "danger";

// Get and validate record ID
$record_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$record_id || $record_id <= 0) {
    header("Location: manage_records.php");
    exit();
}

// Fetch selected employee time record
try {
    $sql = "SELECT time_records.*, users.full_name
            FROM time_records
            INNER JOIN users
            ON time_records.user_id = users.user_id
            WHERE time_records.record_id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $record_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $record = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    // Only completed shifts can be edited
    if (!$record || empty($record['punch_in'])
        || empty($record['punch_out'])) {

        header("Location: manage_records.php");
        exit();
    }

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Unable to load time record. Please try again.");
}

// Process time record update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $punch_in = $_POST['punch_in'] ?? '';
    $punch_out = $_POST['punch_out'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Validate CSRF token
    if (!is_string($csrf_token) ||
        !hash_equals($_SESSION['csrf_token'], $csrf_token)) {

        $message = "Invalid request. Please try again.";

    } elseif (!is_string($punch_in) ||
              !is_string($punch_out) ||
              empty($punch_in) || empty($punch_out)) {

        $message = "Punch in and punch out are required.";

    } else {

        // Validate date and time format
        $start = DateTime::createFromFormat(
            'Y-m-d\TH:i', $punch_in
        );

        $end = DateTime::createFromFormat(
            'Y-m-d\TH:i', $punch_out
        );

        if (!$start || !$end ||
            $start->format('Y-m-d\TH:i') !== $punch_in ||
            $end->format('Y-m-d\TH:i') !== $punch_out) {

            $message = "Please enter valid dates and times.";

        } elseif ($end <= $start) {

            $message = "Punch out must be after punch in.";

        } elseif ($end->getTimestamp() > time()) {

            $message = "Work records cannot contain future times.";

        } else {

            // Calculate corrected work hours
            $total_hours = round(
                ($end->getTimestamp() -
                 $start->getTimestamp()) / 3600, 2
            );

            $work_date = $start->format('Y-m-d');
            $punch_in = $start->format('Y-m-d H:i:s');
            $punch_out = $end->format('Y-m-d H:i:s');

            if ($total_hours <= 0 || $total_hours > 999.99) {

                $message = "Invalid total work hours.";

            } else {

                try {

                    // Check for overlapping work records
                    $check_sql = "SELECT record_id
                                  FROM time_records
                                  WHERE user_id = ?
                                  AND record_id != ?
                                  AND punch_in < ?
                                  AND (punch_out > ?
                                  OR punch_out IS NULL)";

                    $check_stmt = mysqli_prepare(
                        $conn, $check_sql
                    );

                    mysqli_stmt_bind_param(
                        $check_stmt,
                        "iiss",
                        $record['user_id'],
                        $record_id,
                        $punch_out,
                        $punch_in
                    );

                    mysqli_stmt_execute($check_stmt);

                    $check_result = mysqli_stmt_get_result(
                        $check_stmt
                    );

                    $overlap = mysqli_num_rows($check_result) > 0;

                    mysqli_stmt_close($check_stmt);

                    if ($overlap) {

                        $message = "This shift overlaps another work record.";

                    } else {

                        // Update time record and reset approval
                        $update_sql = "UPDATE time_records
                                       SET work_date = ?,
                                           punch_in = ?,
                                           punch_out = ?,
                                           total_hours = ?,
                                           approval_status = 'Pending'
                                       WHERE record_id = ?
                                       AND punch_out IS NOT NULL";

                        $update_stmt = mysqli_prepare(
                            $conn, $update_sql
                        );

                        mysqli_stmt_bind_param(
                            $update_stmt,
                            "sssdi",
                            $work_date,
                            $punch_in,
                            $punch_out,
                            $total_hours,
                            $record_id
                        );

                        mysqli_stmt_execute($update_stmt);
                        mysqli_stmt_close($update_stmt);

                        // Update displayed record information
                        $record['work_date'] = $work_date;
                        $record['punch_in'] = $punch_in;
                        $record['punch_out'] = $punch_out;
                        $record['total_hours'] = $total_hours;
                        $record['approval_status'] = "Pending";

                        $message = "Time record updated successfully.";
                        $message_type = "success";
                    }

                } catch (mysqli_sql_exception $e) {

                    error_log($e->getMessage());

                    $message = "Unable to update time record. Please try again.";
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Time Record</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/edit_time_record.css">
</head>

<body class="edit-record-page">

    <nav class="navbar navbar-dark">
        <div class="container-fluid">

            <a class="navbar-brand" href="dashboard.php">
                Employee Time Tracking System
            </a>

            <a href="logout.php" class="btn btn-outline-light">
                Logout
            </a>

        </div>
    </nav>

    <main class="container py-4">

        <div class="card shadow-sm edit-record-card">

            <div class="card-body">

                <h1>Edit Time Record</h1>

                <p class="text-muted">
                    Update employee work hours and shift information.
                </p>

                <?php if (!empty($message)) { ?>

                    <div class="alert alert-<?php echo $message_type; ?>" role="alert">
                        <?php echo htmlspecialchars($message); ?>
                    </div>

                <?php } ?>

                <div class="record-summary">

                    <p>
                        <strong>Employee:</strong>
                        <?php echo htmlspecialchars($record['full_name']); ?>
                    </p>

                    <p>
                        <strong>Recorded Hours:</strong>
                        <?php echo number_format($record['total_hours'], 2); ?> hrs
                    </p>

                    <p>
                        <strong>Approval Status:</strong>
                        <?php echo htmlspecialchars($record['approval_status']); ?>
                    </p>

                </div>

                <form method="POST">

                    <input type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <div class="mb-3">

                        <label for="punch_in" class="form-label">
                            Punch In
                        </label>

                        <input type="datetime-local"
                            name="punch_in"
                            id="punch_in"
                            class="form-control"
                            value="<?php echo date('Y-m-d\TH:i', strtotime($record['punch_in'])); ?>"
                            required>

                    </div>

                    <div class="mb-3">

                        <label for="punch_out" class="form-label">
                            Punch Out
                        </label>

                        <input type="datetime-local"
                            name="punch_out"
                            id="punch_out"
                            class="form-control"
                            value="<?php echo date('Y-m-d\TH:i', strtotime($record['punch_out'])); ?>"
                            required>

                    </div>

                    <div class="record-note">

                        Total work hours will be calculated automatically.
                        Edited records will require approval again.

                    </div>

                    <button type="submit"
                        class="btn btn-primary w-100"
                        onclick="return confirm('Save changes to this time record?')">

                        Save Changes

                    </button>

                </form>

                <a href="manage_records.php"
                    class="btn btn-outline-primary w-100 mt-3">

                    Back to Records

                </a>

            </div>

        </div>

    </main>

</body>
</html>