<?php
require 'config.php'; 
if(isset($_POST['submit'])){
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];
    $user_type = $_POST['user_type'];

    if($password !== $cpassword){
        $error[] = 'Passwords did not match!';
    } else {
        $select = "SELECT * FROM registration WHERE email='$email'";
        $result = mysqli_query($conn, $select);

        if(mysqli_num_rows($result) > 0){
            $error[] = 'User already exists!!';
        } else {
            $pass_hashed = password_hash($password, PASSWORD_DEFAULT);

            $insert = "INSERT INTO registration(name, email, password, user_type) 
                       VALUES('$name', '$email', '$pass_hashed', '$user_type')";
            mysqli_query($conn, $insert);

            header('Location: log_in.php');
            exit;
        }
    }
}
?>


<!DOCTYPE html>

<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register Page</title>
  <style>
    :root {
      font-size: 16px; 
    }

    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background: linear-gradient(to bottom, #f9faf8, #dcdcdc);
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .form-container {
      background: #fff;
      padding: 2rem;
      border-radius: 0.5rem;
      box-shadow: 0 0.3rem 0.8rem rgba(0, 0, 0, 0.15);
      width: 100%;
      max-width: 22rem;
      text-align: center;
      margin:auto;
    }

    .form-container h2 {
      margin-bottom: 1.5rem;
      font-size: 1.4rem;
      letter-spacing: 0.05rem;
    }

    .form-container input,
    .form-container select {
      width: 90%;
      padding: 0.7rem;
      margin-bottom: 1rem;
      border: 1px solid #ddd;
      border-radius: 0.2rem;
      font-size: 0.95rem;
      outline: none;
    }

    .form-container input:focus,
    .form-container select:focus {
      border-color: #999;
    }

    .form-container button {
      width: 100%;
      padding: 0.8rem;
      border: none;
      background: #222;
      color: #fff;
      font-size: 1rem;
      font-weight: bold;
      border-radius: 0.3rem;
      cursor: pointer;
      transition: 0.3s;
    }

    .form-container button:hover {
      background: #e63946;
    }

    .form-container p {
      margin-top: 1rem;
      font-size: 0.9rem;
      color: #444;
    }

    .form-container p a {
      color: #e63946;
      text-decoration: none;
      font-weight: bold;
    }

    .form-container p a:hover {
      text-decoration: underline;
    }

     .form-container form .error_message{
          margin: auto;
          display: block;
          background: crimson;
          color:#fff;
          border-radius:5px;
     }


    @media (max-width: 20rem) {
      :root {
        font-size: 14px;
      }
    }
  </style>
</head>
<body>
  <div class="form-container">
    <h2>REGISTER NOW</h2>
    <?php
      if (isset($error)){
         foreach($error as $error){
        echo '<span class="error_message">'.$error.'</span>';
         }
     }
    ?>
    <form action="" method="post">
  <input type="text" name="name" placeholder="Enter your name" required>
  <input type="email" name="email" placeholder="Enter your email" required>
  <input type="password" name="password" placeholder="Enter your password" required>
  <input type="password" name="cpassword" placeholder="Confirm your password" required>
  <select name="user_type" required>
   <!-- <option value="user">User</option> -->
    <option value="admin">Admin</option>
  </select>
  <button type="submit" name="submit">Register Now</button>
</form>

    <p>already have an account? <a href="log_in.php">login now</a></p>
  </div>
</body>
</html>
