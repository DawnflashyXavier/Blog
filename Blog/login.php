<?php
session_start();
require_once "config/database.php";

$username=$password="";
$username_err=$password_err=$login_err="";

if($_SERVER["REQUEST_METHOD"]=="POST"){
    //username validation
    if(empty(trim($_POST["username"]))){
        $username_err="Please enter username";
    }else{
        $username=trim($_POST["username"]);
    }

    //password validation
    if(empty(trim($_POST["password"]))){
        $password_err="Please enter password";
    }else{
        $password=trim($_POST["password"]);
    }

    //validate credentials
    if(empty($username_err) && empty($password_err)){
        $sql="SELECT id, username, password FROM users WHERE username=:username";
        if($stmt=$pdo->prepare($sql)){
            $stmt->bindParam(":username", $param_username, PDO::PARAM_STR);
            $param_username=$username;

            if($stmt->execute()){
                if($stmt->rowCount()==1){
                    if($row=$stmt->fetch()){
                        $id=$row["id"];
                        $username=$row["username"];
                        $hashed_password=$row["password"];
                        if(password_verify($password, $hashed_password)){
                            session_start();
                            $_SESSION["loggedin"]=true;
                            $_SESSION["id"]=$id;
                            $_SESSION["username"]=$username;

                            header("location: welcome.php");
                            exit;
                        }else{
                            $login_err="Invalid username or password";
                        }
                    }
                }else{
                    $login_err="Invalid username or password";
                }
            }else{
                echo "Oops! Something went wrong. Please try again later.";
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
    <title>Log-In</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <H2>Login</H2>
        <p>Please fill in your credentials to log in.</p>
        <?php 
        if(!empty($login_err)){
            echo '<div class="alert alert-danger">' . $login_err . '</div>';
        }        
        ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group <?php echo (!empty($username_err)) ? 'has-error' : ''; ?>">
                <label>Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>">
                <span class="help-block"><?php echo $username_err; ?></span>
            </div>    
            <div class="form-group <?php echo (!empty($password_err)) ? 'has-error' : ''; ?>">
                <label>Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password">
                    <span class="toggle-password" onclick="togglePassword('password')">&#128065;</span>
                </div>
                <span class="help-block"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn" value="Login">
            </div>
            <p>Don't have an account? <a href="register.php">Sign up now</a>.</p>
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