<?php 
 
require_once '../config/session_check.php';
require_once '../config/database.php';

// Verify user login session
 if (!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
 }

 // Only employees can access the time tracking page
if ($_SESSION['role_id'] != 2) {
    header("Location: dashboard.php");
    exit();
}

 $message = "";

 // Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST"){
    // Validate CSRF token
    if (!is_string($_POST['csrf_token'] ?? null) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {

        http_response_code(403);
        exit("Invalid request. Please try again.");
    }

    $user_id = $_SESSION['user_id'];

    $action = $_POST['action'] ?? '';

    // Validate requested action
    if (!in_array($action, ['punch_in', 'punch_out'], true)) {
        http_response_code(400);
        exit("Invalid action.");
    }


    $work_date = date("Y-m-d");



    //Punch out 
    try{

    if ($action == "punch_out") {

    $find_sql = "SELECT * FROM time_records
     WHERE user_id = ? 
     AND punch_out is NULL 
     ORDER BY record_id DESC
     LIMIT 1 ";
    

    $find_stmt = mysqli_prepare($conn, $find_sql);

    mysqli_stmt_bind_param(
        $find_stmt,
        "i",
        $user_id
    );
     
    mysqli_stmt_execute($find_stmt);

    $record = mysqli_fetch_assoc(
        mysqli_stmt_get_result($find_stmt)
    );

    if ($record){
        $punch_out = date("Y-m-d H:i:s");
        $hours=
        (
            strtotime($punch_out)
            -
            strtotime($record['punch_in'])
        ) / 3600;

        $update_sql = "UPDATE time_records
        SET punch_out = ? ,
        total_hours = ? 
        WHERE record_id = ? ";


        $update_stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param(
            $update_stmt,
            "sdi",
            $punch_out,
            $hours,
            $record['record_id']
        );

        mysqli_stmt_execute($update_stmt);

        $message = "Punch Out successful.";

    }
     else{
        $message = "No active punch in found.";
       
    }
    } elseif ($action == "punch_in"){
    // Save punch in timestamp
    $punch_in = date ("Y-m-d H:i:s");

    //Check if user already punched in today 
    $check_sql = "SELECT * FROM time_records
    WHERE user_id = ? 
    AND punch_out IS NULL";

    $check_stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param(
        $check_stmt,
        "i",
        $user_id

    );

    mysqli_stmt_execute($check_stmt);

    $check_result = mysqli_stmt_get_result($check_stmt);




    
    if (mysqli_num_rows($check_result) > 0){
        $message = "You already have an active shift. Please punch out first.";
    }else{
        // Insert time record into database
        $sql = "INSERT INTO time_records
            (user_id, work_date, punch_in) 
            VALUES (?,?,?)";

        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            error_log(mysqli_error($conn));
            exit("Unable to process your request. Please try again.");
        }

        mysqli_stmt_bind_param(
             $stmt,
             "iss",
             $user_id,
             $work_date,
             $punch_in
        );

        if (mysqli_stmt_execute($stmt)){
             $message = "Punch In successful.";
        }else{
             error_log(mysqli_error($conn));
                    $message = "Unable to save time record. Please try again.";
        }

      }
    
    }
    
    } catch (mysqli_sql_exception $e) {

    // Log database error on the server
    error_log("Time tracking action failed. Error code: " . $e->getCode());

    // Display user-friendly feedback
    $message = "Unable to process your request. Please try again later.";
}
 }


// Get current employee ID
$user_id = $_SESSION['user_id'];

// Get today's date and current week dates
$today = date("Y-m-d");
$week_start = date("Y-m-d", strtotime("monday this week"));
$week_end = date("Y-m-d", strtotime("sunday this week"));


// Default values if records cannot be retrieved
$daily_hours = null;
$weekly_hours = null;
$records_result = null;
$start_date = "";
$end_date = "";

try {
// Calculate today's total work hours
$daily_sql = "SELECT COALESCE(SUM(total_hours), 0) AS daily_hours
              FROM time_records
              WHERE user_id = ?
              AND work_date = ?
              AND punch_out IS NOT NULL";

$daily_stmt = mysqli_prepare($conn, $daily_sql);

mysqli_stmt_bind_param(
    $daily_stmt,
    "is",
    $user_id,
    $today
);

mysqli_stmt_execute($daily_stmt);

$daily_result = mysqli_stmt_get_result($daily_stmt);
$daily_row = mysqli_fetch_assoc($daily_result);
$daily_hours = $daily_row['daily_hours'];

mysqli_stmt_close($daily_stmt);

// Calculate weekly total work hours
$weekly_sql = "SELECT COALESCE(SUM(total_hours), 0) AS weekly_hours
               FROM time_records
               WHERE user_id = ?
               AND work_date BETWEEN ? AND ?
               AND punch_out IS NOT NULL";

$weekly_stmt = mysqli_prepare($conn, $weekly_sql);

mysqli_stmt_bind_param(
    $weekly_stmt,
    "iss",
    $user_id,
    $week_start,
    $week_end
);

mysqli_stmt_execute($weekly_stmt);

$weekly_result = mysqli_stmt_get_result($weekly_stmt);
$weekly_row = mysqli_fetch_assoc($weekly_result);
$weekly_hours = $weekly_row['weekly_hours'];

mysqli_stmt_close($weekly_stmt);

// Get selected filter dates
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Validate filter input types
if (!is_string($start_date) || !is_string($end_date)) {

    $message = "Invalid date filter.";
    $start_date = "";
    $end_date = "";
}

// Validate selected date range
if (!empty($start_date) && !empty($end_date)
    && $start_date > $end_date) {

    $message = "Start date cannot be after end date.";

    $start_date = "";
    $end_date = "";
}

// Fetch employee time records
$records_sql = "SELECT * FROM time_records
                WHERE user_id = ?";

// Filter records by date
if (!empty($start_date) && !empty($end_date)) {

    $records_sql .= " AND work_date BETWEEN ? AND ?
                      ORDER BY record_id DESC";

    $records_stmt = mysqli_prepare($conn, $records_sql);

    mysqli_stmt_bind_param(
        $records_stmt,
        "iss",
        $user_id,
        $start_date,
        $end_date
    );
}

else {

    $records_sql .= " ORDER BY record_id DESC";

    $records_stmt = mysqli_prepare($conn, $records_sql);

    mysqli_stmt_bind_param(
        $records_stmt,
        "i",
        $user_id
    );
}

mysqli_stmt_execute($records_stmt);

$records_result = mysqli_stmt_get_result($records_stmt);

} catch (mysqli_sql_exception $e) {

    // Log database error on the server
    error_log("Unable to retrieve work records. Error code: " . $e->getCode());

    $message .= " Unable to load work hours and records. Please try again later.";

    $daily_hours = null;
    $weekly_hours = null;
    $records_result = null;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Time Tracking</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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

        <h1>Time Tracking</h1>

        <p>
            Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>
        </p>

        <?php if (!empty($message)) { ?>

            <div class="alert alert-info" role="alert">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php } ?>

        <!-- Daily and weekly work hours -->
        <div class="row g-3 mb-4">

            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body">

                        <h2 class="h5">Today's Hours</h2>

                        <p class="h2">
                            <?php echo $daily_hours !== null
                                 ? number_format($daily_hours, 2) . " hrs"
                               : "Unavailable"; ?>
                        </p>

                        <small>
                            <?php echo htmlspecialchars($today); ?>
                        </small>

                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body">

                        <h2 class="h5">This Week's Hours</h2>

                        <p class="h2">
                            <?php echo $weekly_hours !== null
                              ? number_format($weekly_hours, 2) . " hrs"
                           : "Unavailable"; ?>
                        </p>

                        <small>
                            <?php echo htmlspecialchars($week_start); ?>
                            to
                            <?php echo htmlspecialchars($week_end); ?>
                        </small>

                    </div>
                </div>
            </div>

        </div>

        <!-- Punch in and punch out -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <h2 class="h5">Manage Work Shift</h2>

                <form method="POST">

                    <input type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <button type="submit"
                        name="action"
                        value="punch_in"
                        class="btn btn-primary">

                        Punch In

                    </button>

                    <button type="submit"
                        name="action"
                        value="punch_out"
                        class="btn btn-outline-danger">

                        Punch Out

                    </button>

                </form>

            </div>
        </div>

        <!-- Work records -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <h2 class="h5 mb-3">Work Records</h2>

                <!-- Date filtering -->
                <form method="GET" class="row g-3 mb-4">

                    <div class="col-md-4">

                        <label for="start_date" class="form-label">
                            From Date
                        </label>

                        <input type="date"
                            class="form-control"
                            id="start_date"
                            name="start_date"
                            value="<?php echo htmlspecialchars($start_date); ?>"
                            required>

                    </div>

                    <div class="col-md-4">

                        <label for="end_date" class="form-label">
                            To Date
                        </label>

                        <input type="date"
                            class="form-control"
                            id="end_date"
                            name="end_date"
                            value="<?php echo htmlspecialchars($end_date); ?>"
                            required>

                    </div>

                    <div class="col-md-4 d-flex align-items-end gap-2">

                        <button type="submit" class="btn btn-primary">
                            Filter Records
                        </button>

                        <a href="time_tracking.php"
                            class="btn btn-outline-secondary">

                            Clear

                        </a>

                    </div>

                </form>

                <!-- Employee records table -->
                <div class="table-responsive">

                    <table class="table table-bordered table-hover align-middle">

                        <thead>
                            <tr>
                                <th scope="col">Date</th>
                                <th scope="col">Punch In</th>
                                <th scope="col">Punch Out</th>
                                <th scope="col">Total Hours</th>
                                <th scope="col">Approval Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if ($records_result === null) { ?>

                                 <tr>
                                     <td colspan="5" class="text-center">
                                          Work records are currently unavailable.
                                      </td>
                                  </tr>

                             <?php } elseif (mysqli_num_rows($records_result) > 0) { ?>

                                <?php while ($row = mysqli_fetch_assoc($records_result)) { ?>

                                    <tr>

                                        <td>
                                            <?php echo htmlspecialchars($row['work_date']); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row['punch_in']); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row['punch_out'] ?? 'In Progress'); ?>
                                        </td>

                                        <td>
                                            <?php if ($row['total_hours'] !== null) { ?>

                                                <?php echo number_format($row['total_hours'], 2); ?> hrs

                                            <?php } else { ?>

                                                -

                                            <?php } ?>
                                        </td>

                                        <td>

                                            <?php if ($row['approval_status'] == 'Approved') { ?>

                                                <span class="badge bg-success">
                                                    Approved
                                                </span>

                                            <?php } elseif ($row['approval_status'] == 'Rejected') { ?>

                                                <span class="badge bg-danger">
                                                    Rejected
                                                </span>

                                            <?php } else { ?>

                                                <span class="badge bg-warning text-dark">
                                                    Pending
                                                </span>

                                            <?php } ?>

                                        </td>

                                    </tr>

                                <?php } ?>

                            <?php } else { ?>

                                <tr>
                                    <td colspan="5" class="text-center">
                                        No work records found.
                                    </td>
                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>
        </div>

        <a href="dashboard.php" class="btn btn-outline-secondary">
            Back to Dashboard
        </a>

    </main>

</body>
</html>