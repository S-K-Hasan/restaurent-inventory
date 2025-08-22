<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Page</title>
  <style>
    :root {
      font-size: 20px; 
    }

    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background: linear-gradient(to bottom, #f9faf8, #dcdcdc);
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      text-align: center;
      padding: 1rem;
    }

  .container {
  max-width: 20rem;
  width: 100%;
  margin: auto;
  padding: 2rem;
  border: 2px solid #C9BFBF;
  border-radius: 20px; 
  box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

    .badge {
      background: #fc0015ff;
      color: #fff;
      padding: 0.2rem 0.6rem;
      border-radius: 0.3rem;
      font-weight: bold;
      font-size: 0.9rem;
    }

    h1 {
      margin: 0.6rem 0;
      font-size: 1.8rem; 
    }

    p {
      color: #333;
      margin-bottom: 1.2rem;
      font-size: 1rem;
    }

    .buttons {
      display: flex;
      justify-content: center;
      gap: 0.8rem;
      flex-wrap: wrap;
      
    }

    .buttons a {
      text-decoration: none;
      background: #222;
      color: #fff;
      padding: 0.5rem 1.2rem;
      border-radius: 0.2rem;
      transition: 0.3s;
      font-size: 0.9rem;
    }

    .buttons a:hover {
      background:  #fc0015ff;
    }

   
    @media (max-width: 20rem) { 
      :root {
        font-size: 14px;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <p>hi, <span class="badge">Shanto</span></p>
    <h1>welcome</h1>
    <p>Continue to your management site--</p>
    <div class="buttons">
      <a href="log_in.php">login</a>
      <a href="register.php">register</a>
      <a href="#">logout</a>
    </div>
  </div>
</body>
</html>

