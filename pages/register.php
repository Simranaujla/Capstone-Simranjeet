<?php


require_once __DIR__ . '/../config/security.php';

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Database connection
require_once '../config/database.php';

$message = "";

// Check if registration form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Validate CSRF token
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        http_response_code(403);
        exit("Invalid request. Please try again.");
    }

    // Retrieve form data
    $full_name = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $role_id = $_POST['role_id']  ?? '';
// Validate input types
if (!is_string($full_name) ||
    !is_string($email) ||
    !is_string($phone) ||
    !is_string($password) ||
    !is_string($role_id)) {

    http_response_code(400);
    exit("Invalid registration input.");
}

$full_name = trim($full_name);
$email = trim($email);
$phone = trim($phone);

    // Validate required fields
    if (
        empty($full_name) ||
        empty($email) ||
        empty($phone) ||
        empty($password)
    ) {

        $message = "All fields are required.";

    } elseif (!in_array((string) $role_id, ['1', '2'], true)) {

        $message = "Invalid role selected.";
    
    } elseif (!preg_match("/^[\p{L} .'-]+$/u", $full_name)
          || strlen($full_name) > 100) {
 
        $message = "Please enter a valid full name.";

    } elseif ($role_id === '1' &&
         (!getenv('EMPLOYER_REGISTRATION_CODE') ||
         !is_string($_POST['employer_code'] ?? null) ||
         !hash_equals(
             getenv('EMPLOYER_REGISTRATION_CODE'),
         $_POST['employer_code']
        ))) {

    $message = "Invalid employer registration code.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {

        $message = "Please enter a valid email address.";

    } else {

    // Validate phone number

        // Validate phone number
        if (!preg_match('/^\d{10}$/', $phone)) {
            $message = "Phone number must contain exactly 10 digits.";
        }
        else{

            // Validate password strength
            $password_pattern = "/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W]).{8,}$/";

            if (!preg_match($password_pattern, $password)) {

                $message = "Password must contain at least 8 characters, uppercase, lowercase, number, and special character.";

            } else {

                // Check if email already exists
            try{
                $check_email_sql = "SELECT user_id FROM users WHERE email = ? OR phone = ?";

                $check_stmt = mysqli_prepare($conn, $check_email_sql);

                mysqli_stmt_bind_param($check_stmt, "ss", $email,$phone);

                mysqli_stmt_execute($check_stmt);

                $email_result = mysqli_stmt_get_result($check_stmt);

                if (mysqli_num_rows($email_result) > 0) {

                    $message = "Email or phone number already exists.";

                } else {

                    // Hash password before storing in database
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    // Insert user into database
                    $sql = "INSERT INTO users 
                    (role_id, full_name, email, phone, password_hash,account_status)
                    VALUES (?, ?, ?, ?, ?,'Active')";

                    $stmt = mysqli_prepare($conn, $sql);

                    mysqli_stmt_bind_param(
                        $stmt,
                        "issss",
                        $role_id,
                        $full_name,
                        $email,
                        $phone,
                        $hashed_password
                    );

                    // Execute query
                    if (mysqli_stmt_execute($stmt)) {

                        $message = "Registration successful.";

                    } else {

                        error_log(mysqli_error($conn));

                        $message = "Unable to register account. Please try again.";
                    }
                }
            }catch (mysqli_sql_exception $e) {

               // Log database error on the server
                  error_log("Registration database error. Error code: " . $e->getCode());

              // Display user-friendly feedback
             $message = "Unable to register account. Please try again later.";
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

    <title>Register | Employee Time Tracking System</title>

   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
      crossorigin="anonymous">

    <link rel="stylesheet" href="../assets/css/register.css">
</head>

<body>

    <div class="container">

        <div class="register-card">

            <h1>Employee Time Tracking System</h1>

            <h2>Create Account</h2>

            <p class="subtitle">Enter your details to create an account.</p>

            <?php if (!empty($message)): ?>

                <div class="alert <?php echo $message === 'Registration successful.' ? 'alert-success' : 'alert-danger'; ?>" role="alert">

                    <?php echo htmlspecialchars($message); ?>

                </div>

            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token"
                     value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="mb-3">
                    <label for="full_name" class="form-label">Full Name</label>

                    <input type="text" id="full_name" name="full_name"
                           class="form-control" maxlength="100" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>

                    <input type="email" id="email" name="email"
                           class="form-control" maxlength="100" required>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label">Phone Number</label>

                    <input type="tel" id="phone" name="phone"
                           class="form-control" maxlength="10"
                           pattern="[0-9]{10}" required>

                    <small class="form-text">Enter a 10-digit phone number.</small>
                </div>

                <div class="mb-3">
                    <label for="role_id" class="form-label">Role</label>

                    <select id="role_id" name="role_id" class="form-select" required>
                        <option value="2">Employee</option>
                        <option value="1">Employer</option>
                    </select>
                </div>

                <div class="mb-3">
                     <label for="employer_code" class="form-label">
                          Employer Registration Code
                     </label>

                    <input type="password" id="employer_code"
                          name="employer_code" class="form-control">

                    <small class="form-text">
                           Required only when registering as an Employer.
                    </small>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>

                    <input type="password" id="password" name="password"
                           class="form-control" minlength="8"
                           autocomplete="new-password" required>

                    <small class="form-text">
                        At least 8 characters, including uppercase,
                        lowercase, a number and a special character.
                    </small>
                </div>

                <button type="submit" class="btn register-btn w-100">
                    Register
                </button>

            </form>

            <div class="login-link">
                Already have an account?
                <a href="login.php">Login</a>
            </div>

        </div>

    </div>

</body>

</html>