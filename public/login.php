<?php
session_start();
require_once '../db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = new Database();
    $db = $database->connect();
    $username = $_POST['username'];
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE username = :username";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['username'] = $user['username'];

        if ($user['role'] == 'admin') header('Location: admin.php');
        elseif ($user['role'] == 'cashier') header('Location: cashier.php');
        elseif ($user['role'] == 'kitchen') header('Location: kitchen.php');
    } else {
        $error = "Invalid username or password";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Cafeteria System</title>
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
        :root {
            --bg-body: #f4f7f6;
            /* PINALITAN KO NA NG ORANGE/GOLD PARA TERNO SA CASHIER */
            --primary-color: #EBAF62; 
            --primary-hover: #d49a4f;
            --text-dark: #334155;
            --shadow: 0 10px 40px rgba(0,0,0,0.08);
        }

        body {
            font-family: 'Public Sans', sans-serif;
            background-color: var(--bg-body);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }

        .login-card {
            background: white;
            padding: 40px;
            border-radius: 24px;
            box-shadow: var(--shadow);
            width: 100%;
            max-width: 400px;
            border: 1px solid rgba(255,255,255,0.5);
        }

        .brand-icon {
            width: 60px;
            height: 60px;
            background: rgba(235, 175, 98, 0.15); /* Soft Orange BG */
            color: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin: 0 auto 20px auto;
        }

        h3 {
            color: var(--text-dark);
            font-weight: 800;
            text-align: center;
            margin-bottom: 5px;
        }

        .subtitle {
            text-align: center;
            color: #94a3b8;
            font-size: 0.9rem;
            margin-bottom: 30px;
        }

        .form-control {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 12px 15px;
            border-radius: 12px;
            font-size: 0.95rem;
            transition: 0.3s;
        }

        .form-control:focus {
            background-color: #fff;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(235, 175, 98, 0.2); /* Orange Glow */
        }

        .input-group-text {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-right: none;
            border-radius: 12px 0 0 12px;
            color: #94a3b8;
        }
        
        .input-with-icon {
            border-left: none;
            border-radius: 0 12px 12px 0;
        }

        .btn-login {
            background-color: var(--primary-color);
            color: white;
            font-weight: 700;
            padding: 14px;
            border-radius: 12px;
            width: 100%;
            border: none;
            margin-top: 10px;
            transition: 0.2s;
            box-shadow: 0 4px 15px rgba(235, 175, 98, 0.4); /* Orange Shadow */
        }

        .btn-login:hover {
            background-color: var(--primary-hover);
            transform: translateY(-2px);
        }

        .alert-danger {
            border-radius: 10px;
            font-size: 0.9rem;
            border: none;
            background-color: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="brand-icon">
            <i class="bi bi-cup-hot-fill"></i>
        </div>
        <h3>Welcome Back</h3>
        <p class="subtitle">Cafeteria Point of Sale</p>

        <?php if(isset($error)) echo "<div class='alert alert-danger text-center'><i class='bi bi-exclamation-circle me-2'></i>$error</div>"; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-bold text-muted">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" name="username" class="form-control input-with-icon" placeholder="Enter username" required>
                </div>
            </div>
            
            <div class="mb-4">
                <label class="form-label small fw-bold text-muted">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" class="form-control input-with-icon" placeholder="Enter password" required>
                </div>
            </div>

            <button type="submit" class="btn-login">SIGN IN</button>
        </form>
        
        <div class="text-center mt-4">
            <small class="text-muted">System v2.0</small>
        </div>
    </div>

</body>
</html>