<?php
@include 'config.php';

session_start();

if (isset($_POST['submit'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    // Fetch admin details
    $select = "SELECT * FROM registration WHERE email='$email' AND user_type='admin' LIMIT 1";
    $result = mysqli_query($conn, $select);

    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);

        // Verify password
        if (password_verify($password, $row['password'])) {
            $_SESSION['admin_name'] = $row['name'];
            $_SESSION['admin_email'] = $row['email'];
            header('location: admin.php'); // redirect to dashboard
            exit();
        } else {
            $error[] = 'Incorrect password!';
        }
    } else {
        $error[] = 'Admin not found!';
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Page</title>
  <style>
    :root {
      font-size: 16px; /* base */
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
      box-shadow: 0 0.3rem 0.8rem rgba(0,0,0,0.15);
      width: 100%;
      max-width: 22rem;
      text-align: center;
    }

    .form-container h2 {
      margin-bottom: 1.5rem;
      font-size: 1.4rem;
      letter-spacing: 0.05rem;
    }

    .form-container input {
      width: 90%;
      padding: 0.7rem;
      margin-bottom: 1rem;
      border: 1px solid #ddd;
      border-radius: 0.2rem;
      font-size: 0.95rem;
      outline: none;
    }

    .form-container input:focus {
      border-color: #999;
    }

    .form-container button {
      width: 90%;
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
      background: #ff0015ff;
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

    /* Responsive for small screens */
    @media (max-width: 20rem) {
      :root {
        font-size: 14px;
      }
    }
  </style>
</head>
<body>
  <div class="form-container">
    <h2>LOGIN NOW</h2>
     <?php
      if (isset($error)){
         foreach($error as $err){
           echo '<span class="error_message">'.$err.'</span>';
         }
      }
    ?>
   <form action="" method="post">
  <input type="email" name="email" placeholder="Enter your email" required>
  <input type="password" name="password" placeholder="Enter your password" required>
  <button type="submit" name="submit">Login Now</button>
    </form>

    <p>Don't have an account? <a href="register.php">register now</a></p>
  </div>
</body>
</html>
