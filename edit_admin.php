<?php
session_start();

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "Access denied. Admins only.";
    header("Location: login.php");
    exit();
}

// Database connection
require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Check if user_id is provided
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        $_SESSION['error'] = "Invalid admin ID.";
        header("Location: manage_admins.php");
        exit();
    }

    $user_id = $_GET['id'];

    // Fetch admin details
    $stmt = $pdo->prepare("
        SELECT u.user_id, u.email, u.contact, m.member_name 
        FROM user u 
        LEFT JOIN member m ON u.user_id = m.user_id 
        WHERE u.user_id = ? AND u.role = 'Admin'
    ");
    $stmt->execute([$user_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        $_SESSION['error'] = "Admin not found.";
        header("Location: manage_admins.php");
        exit();
    }

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $member_name = $_POST['member_name'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone1 = $_POST['phone1'] ?? '';
        $password = $_POST['password'] ?? '';

        // Validation
        $errors = [];
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid or empty email";
        }
        if (empty($member_name) || strlen($member_name) > 255) {
            $errors[] = "Invalid or empty member name";
        }
        if (!empty($phone1) && !preg_match('/^\+?[0-9]{7,15}$/', $phone1)) {
            $errors[] = "Invalid phone format";
        }
        if (!empty($password) && strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters";
        }

        // Check duplicate email (excluding current user)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM user WHERE email = ? AND user_id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = "Email already exists";
        }

        if (!empty($errors)) {
            $_SESSION['error'] = implode(', ', $errors);
            header("Location: edit_admin.php?id=$user_id");
            exit();
        }

        // Update database
        $pdo->beginTransaction();
        try {
            // Update user table
            $sql = "UPDATE user SET email = ?, contact = ?";
            $params = [$email, $phone1];
            if (!empty($password)) {
                $sql .= ", password = ?";
                $params[] = password_hash($password, PASSWORD_DEFAULT);
            }
            $sql .= " WHERE user_id = ?";
            $params[] = $user_id;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            // Update member table
            $stmt = $pdo->prepare("UPDATE member SET member_name = ? WHERE user_id = ?");
            $stmt->execute([$member_name, $user_id]);

            $pdo->commit();
            $_SESSION['success'] = "Admin updated successfully.";
            header("Location: manage_admins.php");
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Database error: " . htmlspecialchars($e->getMessage());
            header("Location: edit_admin.php?id=$user_id");
            exit();
        }
    }

} catch (PDOException $e) {
    $_SESSION['error'] = "Database connection error: " . htmlspecialchars($e->getMessage());
    header("Location: manage_admins.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit Admin - National Muslim League</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/index.css">
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background: #f4f4f4; 
        }
        .dashboard-container { 
            display: flex; 
            min-height: 100vh; 
        }
        .sidebar { 
            width: 250px; 
            background: #2c3e50; 
            color: white; 
            padding: 1rem; 
            position: fixed; 
            height: 100%; 
            overflow-y: auto; 
        }
        .sidebar h4 { 
            text-align: center; 
            margin-bottom: 2rem; 
        }
        .sidebar .nav-link { 
            color: white; 
            padding: 0.75rem 1rem; 
            border-radius: 5px; 
            margin-bottom: 0.5rem; 
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { 
            background: #3498db; 
        }
        .content { 
            margin-left: 250px; 
            flex-grow: 1; 
            padding: 2rem; 
        }
        .dashboard-card { 
            background: white; 
            border-radius: 10px; 
            padding: 1.5rem; 
            box-shadow: 0 4px 8px rgba(0,0,0,0.1); 
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: static;
                height: auto;
            }
            .content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <nav class="sidebar">
            <h4>Admin - National Muslim League</h4>
            <ul class="nav flex-column">
                <li class="nav-item"><a href="admin_dashboard.php" class="nav-link">Manage Members</a></li>
                <li class="nav-item"><a href="manage_admins.php" class="nav-link active">Manage Admins</a></li>
                <li class="nav-item"><a href="reports.php" class="nav-link">Reports</a></li>
                <li class="nav-item"><a href="logout.php" class="nav-link">Logout</a></li>
            </ul>
        </nav>
        <div class="content">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($_SESSION['success']); ?>
                    <?php unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($_SESSION['error']); ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            <div class="dashboard-card">
                <h2>Edit Admin</h2>
                <form method="POST" action="edit_admin.php?id=<?php echo htmlspecialchars($user_id); ?>">
                    <div class="row">
                        <div class="col-md-2 form-group">
                            <label for="member_name">Full Name *</label>
                            <input type="text" class="form-control" id="member_name" name="member_name" value="<?php echo htmlspecialchars($admin['member_name'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-2 form-group">
                            <label for="email">Email *</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                        </div>
                        <div class="col-md-2 form-group">
                            <label for="phone1">Phone (Optional)</label>
                            <input type="text" class="form-control" id="phone1" name="phone1" value="<?php echo htmlspecialchars($admin['contact'] ?? ''); ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label for="password">Password (Optional)</label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="manage_admins.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>