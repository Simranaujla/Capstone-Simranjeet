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
    WHERE user_id = ? ß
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
    
    
 }


// Get current employee ID
$user_id = $_SESSION['user_id'];

// Get today's date and current week dates
$today = date("Y-m-d");
$week_start = date("Y-m-d", strtotime("monday this week"));
$week_end = date("Y-m-d", strtotime("sunday this week"));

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
?>

<!DOCTYPE html>
<html>
    <head>
        <title>Time Tracking</title>
    </head>

    <body>
        <h1>Time Tracking</h1>

        <p> Welcome, <?php echo $_SESSION['full_name']; ?> </p>

        <p><?php echo $message; ?> </p>
        <form method="POST">
            <input type="hidden"
            name="csrf_token"
              value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

        <button type="submit" name ="action" value="punch_in">Punch In</button>
        <button type="submit" name ="action" value="punch_out">Punch Out</button>

        </form>

        <h2>Work Records</h2>
        <table border="1" cellpadding="10 ">
            <tr>
                <th>Date</th>
                <th>Punch In</th>
                <th>Punch Out</th>
                <th>Total Hours</th>
            </tr>

            <?php while($row = mysqli_fetch_assoc($records_result)) { ?>
             
              <tr>
                  <td><?php echo $row['work_date']; ?></td>
                  <td><?php echo $row['punch_in']; ?></td>
                  <td><?php echo $row['punch_out']; ?></td>
                  <td><?php echo $row['total_hours']; ?></td>
              </tr>
           
            <?php } ?>
        </table>

        <a href="dashboard.php">Back to Dashboard</a>
    </body>
</html>