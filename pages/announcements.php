<?php 
require_once __DIR__ . '/../config/security.php';
    session_start();
    require_once '../config/session_check.php';
    require_once '../config/database.php';
    if(!isset($_SESSION['user_id'])){
        header("Location: login.php");
        exit();

    }
   
    
    $message = "";
    // Generate CSRF token
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    //Process announcement form submission
    if ($_SERVER ["REQUEST_METHOD"] == "POST"){

        if ($_SESSION['role_id'] != 1) {
        http_response_code(403);
        exit("Access denied.");
         }
    // Validate CSRF token
    if (!is_string($_POST['csrf_token'] ?? null) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {

        http_response_code(403);
        exit("Invalid request. Please try again.");
    }


        $title = trim($_POST['title']) ?? '';
        $announcement = trim($_POST['message']) ?? '';

        if (!is_string($title) || !is_string($announcement)) {
          http_response_code(400);
          exit("Invalid announcement input.");
         }

        $title = trim($title);
        $announcement = trim($announcement);

        //Validate required announcement fields
        if (empty($title) || empty($announcement)){
            $message = "Title and announcement message are required.";
        }

        else{
          try{
            //Save announcement to database
            $sql = "INSERT INTO announcements
            (title,message,created_by)
            VALUES (?,?,?)";

             $stmt = mysqli_prepare($conn,$sql);

            mysqli_stmt_bind_param(
                $stmt,
                "ssi",
                $title,
                $announcement,
                $_SESSION['user_id']
            );
            mysqli_stmt_execute($stmt);
             mysqli_stmt_close($stmt);

           
                $message = "Announcement posted successfully.";
            
          }
            catch(mysqli_sql_exception $e){
                error_log($e->getMessage());
                $message = "Unable to post announcement. Please try again.";

            }
        
        }

    }
    

    //Fetch announcements from database
    $announcement_sql ="SELECT 
    announcements.title,
    announcements.message,
    announcements.created_at,
    users.full_name
    FROM announcements
    INNER JOIN users
    ON announcements.created_by = users.user_id
    ORDER BY announcements.created_at DESC";

    try {

    $announcement_result = mysqli_query(
        $conn, $announcement_sql
    );

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit("Unable to load announcements. Please try again.");
}


?>

<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Announcements</title>

        <link rel="stylesheet" href="../assets/css/style.css">
        <link rel="stylesheet" href="../assets/css/announcements.css">
    </head>

    <body class="announcements-page">
        
    <header class="announcement-header">

        <h1>Employee Time Tracking System</h1>

    </header>

    <main class="announcement-container">

        <?php if ($_SESSION['role_id'] == 1) { ?>
            <h2> Create Announcements</h2>
            <p class="announcement-feedback"><?php echo htmlspecialchars($message); ?></p>
            <form method="POST" class="announcement-form">
                <input type="hidden"
                 name="csrf_token"
                 value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <label for="title">Title</label>
                <input type="text" name="title" id="title" placeholder="Enter announcement title" required><br><br>

                <label for="message">Message</label><br>
                <textarea id="message" name="message" rows="5" placeholder="Write your announcement here..." required></textarea><br><br>

                <button type="submit">Post Announcement</button>

            </form>
            <h2>Posted Announcements</h2>
        <?php } else { ?>
        

        <h2>Workplace Announcements</h2>
        <p>Stay informed about important workplace updates.</p>

        <?php } ?>

        <?php 
          if(mysqli_num_rows($announcement_result)>0){
            while ($row = mysqli_fetch_assoc($announcement_result)) { ?>
            <article class="announcement-card">
                <h3><?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?></h3>

                <p><?php echo nl2br(htmlspecialchars($row['message'], ENT_QUOTES, 'UTF-8')); ?></p>

                <small>
                    Posted by:
                    <?php echo htmlspecialchars($row['full_name'], ENT_QUOTES, 'UTF-8'); ?>
                    <?php echo htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8'); ?>
                </small>        
                </article>
        <?php
            }
          } else{

          ?>
            <p class="announcement-empty"> No announcement available.</p>
          
         <?php } ?>

        <a href="dashboard.php" class="announcement-back">Back to Dashboard</a>
        </main>
    </body> 
</html>
