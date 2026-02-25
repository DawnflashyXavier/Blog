<?php
session_start();
require_once 'config/database.php';

$profile_image = $firstname = $lastname = $username = $email = $password = $confirm_password ="";
$profile_image_err = $firstname_err = $lastname_err = $username_err = $email_err = $password_err = $confirm_password_err = $register_err = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    //validate profile picture
    if(isset($_FILES["profile_image"]) && $_FILES["profile_image"]["error"] == 0){
            $allowed = ["jpg" => "image/jpeg", "jpeg" => "image/jpeg", "png" => "image/png", "gif" => "image/gif"];
            $filename = $_FILES["profile_image"]["name"];
            $filetype = $_FILES["profile_image"]["type"];
            $filesize = $_FILES["profile_image"]["size"];

            // Verify file extension
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if(!array_key_exists($ext, $allowed)){
                $profile_image_err = "Please select a valid image format(jpg, jpeg, png, gif)";
            }

            // verify file size - 5MB maximum
              if($filesize > 5 *1024 * 1024){
                $profile_image_err = "File size is larger than the allowed limit of 5MB.";
              }
            // verify MIME type of the file
            if(in_array($filetype, $allowed)){
                // check for errors before moving the file
                if(empty($profile_image_err)){
                    $newfilename = uniqid() . "." . $ext;
                    $upload_dir = "uploads/";
                    if(!is_dir($upload_dir)){
                        mkdir($upload_dir, 0755, true);
                    }
                    $destination = $upload_dir . $newfilename;
                    if(move_uploaded_file($_FILES["profile_image"]["tmp_name"], $destination)){
                        $profile_image = $destination;
                    }else{
                        $profile_image_err = "There was an error uploading your file. Please try again.";
                    }
                }
            }else{
                $profile_image_err = "Please select a valid image format(jpg, jpeg, png, gif)";
            }

    }
    //firstname
    if(empty(trim($_POST["firstname"]))){
        $firstname_err = "Please enter a first name";
    }else{
        $firstname = trim($_POST["firstname"]);
    }

    //lastname
    if(empty(trim($_POST["lastname"]))){
        $lastname_err = "Please enter your lastname";
    }else{
        $lastname = trim($_POST["lastname"]);
    }

    //username
    if(empty(trim($_POST["username"]))){
        $username_err = "Please enter your username";
    }else{
        //username check
        $sql = "SELECT id FROM users WHERE username = :username";
        if($stmt = $pdo->prepare($sql)){
            $stmt->bindParam(":username", $param_username, PDO::PARAM_STR);
            $param_username=trim($_POST["username"]);
            if($stmt->execute()){
                if($stmt->rowCount()==1){
                    $username_err="This username is already taken.";

                }else{
                    $username=trim($_POST["username"]);

                }
            }else{
                $register_err="Oops! Something went wrong. Please try again later";
            }
            unset($stmt);
        }
    }
    //email
    if (empty(trim($_POST["email"]))) {
        $email_err = "Please enter an email.";
    } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
        $email_err = "Please enter a valid email address.";
    } else {
        // Check if email already exists
        $sql = "SELECT id FROM users WHERE email = :email";
        if ($stmt = $pdo->prepare($sql)) {
            $stmt->bindParam(":email", $param_email, PDO::PARAM_STR);
            $param_email = trim($_POST["email"]);
            if ($stmt->execute()) {
                if ($stmt->rowCount() == 1) {
                    $email_err = "This email is already registered.";
                } else {
                    $email = trim($_POST["email"]);
                }
            } else {
                $register_err = "Oops! Something went wrong. Please try again later.";
            }
            unset($stmt);
        }
    }

    //password
    if(empty(trim($_POST["password"]))){
        $password_err = "Please enter a password.";
    }elseif(strlen(trim($_POST["password"])) < 6){
        $password_err = "Password must have at least 6 characters.";
    }else{
        $password = trim($_POST["password"]);
    }
    //confirm password
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "Please confirm password.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($password_err) && ($password != $confirm_password)) {
            $confirm_password_err = "Password did not match.";
        }
    }

    //check for errors before inserting into database
    if (empty($firstname_err) && empty($lastname_err) && empty($username_err) && empty($email_err) && empty($password_err) && empty($confirm_password_err)) {
        $sql = "INSERT INTO users (profile_image, firstname, lastname, username, email, password) VALUES (:profile_image, :firstname, :lastname, :username, :email, :password)";
        if ($stmt = $pdo->prepare($sql)) {
            $stmt->bindParam(":profile_image", $param_profile_image, PDO::PARAM_STR);
            $stmt->bindParam(":firstname", $param_firstname, PDO::PARAM_STR);
            $stmt->bindParam(":lastname", $param_lastname, PDO::PARAM_STR);
            $stmt->bindParam(":username", $param_username, PDO::PARAM_STR);
            $stmt->bindParam(":email", $param_email, PDO::PARAM_STR);
            $stmt->bindParam(":password", $param_password, PDO::PARAM_STR);
            

            $param_profile_image = $profile_image;
            $param_firstname = $firstname;
            $param_lastname = $lastname;
            $param_username = $username;
            $param_email = $email;
            $param_password = password_hash($password, PASSWORD_DEFAULT);

            if ($stmt->execute()) {
                // Redirect to login page
                header("location: login.php");
                exit;
            } else {
                $register_err = "Something went wrong. Please try again later.";
            }
            unset($stmt);
        }
    }
    unset($pdo);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h2>Register</h2>
        <p>Please fill this form to create an account.</p>
        <?php 
        if(!empty($register_err)){
            echo '<div class="error">' . $register_err . '</div>';
        }
        ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label>Profile Picture</label>
                <input type="file" name="profile_image" class="form-control <?php echo (!empty($profile_image_err)) ? 'is-invalid' : ''; ?>">
                <span class="invalid-feedback"><?php echo $profile_image_err; ?></span>
            </div>    
            <div class="form-group">
                <label>First Name</label>
                <input type="text" name="firstname" value="<?php echo htmlspecialchars($firstname); ?>">
                <span class="help-block"><?php echo $firstname_err; ?></span>
            </div>    
            <div class="form-group <?php echo (!empty($lastname_err)) ? 'has-error' : ''; ?>">
                <label>Last Name</label>
                <input type="text" name="lastname" value="<?php echo htmlspecialchars($lastname); ?>">
                <span class="help-block"><?php echo $lastname_err; ?></span>
            </div>    
            <div class="form-group <?php echo (!empty($username_err)) ? 'has-error' : ''; ?>">
                <label>Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>">
                <span class="help-block"><?php echo $username_err; ?></span>
            </div>    
            <div class="form-group <?php echo (!empty($email_err)) ? 'has-error' : ''; ?>">
                <label>Email</label>
                <input type="text" name="email" value="<?php echo htmlspecialchars($email); ?>">
                <span class="help-block"><?php echo $email_err; ?></span>
            </div>    
            <div class="form-group <?php echo (!empty($password_err)) ? 'has-error' : ''; ?>">
                <label>Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" value="">
                    <span class="toggle-password" onclick="togglePassword('password')">&#128065;</span>
                </div>
                <span class="help-block"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group <?php echo (!empty($confirm_password_err)) ? 'has-error' : ''; ?>">
                <label>Confirm Password</label>
                <div class="password-wrapper">
                    <input type="password" id="confirm_password" name="confirm_password" value="">
                    <span class="toggle-password" onclick="togglePassword('confirm_password')">&#128065;</span>
                </div>
                <span class="help-block"><?php echo $confirm_password_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn" value="Register">
            </div>
            <p>Already have an account? <a href="login.php">Login here</a> </p>
        </form>
    </div>    
    <script>
function togglePassword(id) {
    var input = document.getElementById(id);
    if (input.type === "password") {
        input.type = "text";
    } else {
        input.type = "password";
    }
}
</script>
    
</body>
</html>