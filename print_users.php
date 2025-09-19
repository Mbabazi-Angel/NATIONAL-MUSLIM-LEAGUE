<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Rebuild query with GET parameters
    $sql = "
        SELECT DISTINCT u.user_id, u.email, u.contact, u.role, u.created_at,
               m.member_name, m.gender, m.marital_status, m.nationality, m.tribe,
               m.current_district, m.current_town, m.district_of_origin, m.town_of_origin
        FROM user u
        LEFT JOIN member m ON u.user_id = m.user_id
        LEFT JOIN academic_background ab ON u.user_id = ab.member_id
        LEFT JOIN employment e ON u.user_id = e.member_id
        WHERE 1=1
    ";
    $params = [];

    // Apply filters
    if (!empty($_GET['academic_level']) && is_array($_GET['academic_level'])) {
        $placeholders = implode(',', array_fill(0, count($_GET['academic_level']), '?'));
        $sql .= " AND ab.academic_level IN ($placeholders)";
        $params = array_merge($params, $_GET['academic_level']);
    }
    if (!empty($_GET['employment_status'])) {
        $sql .= " AND e.employment_status = ?";
        $params[] = $_GET['employment_status'];
    }
    if (!empty($_GET['employment_type'])) {
        $sql .= " AND e.employment_type = ?";
        $params[] = $_GET['employment_type'];
    }
    if (!empty($_GET['gender'])) {
        $sql .= " AND m.gender = ?";
        $params[] = $_GET['gender'];
    }
    if (!empty($_GET['marital_status'])) {
        $sql .= " AND m.marital_status = ?";
        $params[] = $_GET['marital_status'];
    }
    if (!empty($_GET['nationality'])) {
        $sql .= " AND m.nationality = ?";
        $params[] = $_GET['nationality'];
    }
    if (!empty($_GET['district'])) {
        $sql .= " AND (m.current_district = ? OR m.district_of_origin = ?)";
        $params[] = $_GET['district'];
        $params[] = $_GET['district'];
    }
    if (!empty($_GET['school'])) {
        $sql .= " AND ab.school_name = ?";
        $params[] = $_GET['school'];
    }

    $sql .= " ORDER BY u.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Print Users - National Muslim League</title>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
        }
        .print-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .print-options {
            margin-bottom: 20px;
        }
        @media print {
            .no-print {
                display: none;
            }
            .print-container {
                box-shadow: none;
                padding: 0;
            }
        }
    </style>
    <script>
        function printTable() {
            window.print();
        }
    </script>
</head>
<body>
    <div class="print-container">
        <div class="print-options no-print">
            <label for="paperSize">Paper Size:</label>
            <select id="paperSize" onchange="document.body.style.width = this.value === 'A4' ? '210mm' : '297mm';">
                <option value="A4">A4</option>
                <option value="A3">A3</option>
            </select>
            <button onclick="printTable()" class="btn btn-primary">Print</button>
            <a href="admin_dashboard.php" class="btn btn-secondary">Back</a>
        </div>
        <h2>Users Report</h2>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Full Name</th>
                    <th>Email & Contact</th>
                    <th>Demographics</th>
                    <th>Address</th>
                    <th>Role</th>
                    <th>Registered On</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $index => $user): ?>
                <tr>
                    <td><?php echo $index + 1; ?></td>
                    <td><?php echo htmlspecialchars($user['member_name'] ?? 'N/A'); ?></td>
                    <td>
                        <?php echo htmlspecialchars($user['email'] ?? 'N/A'); ?><br>
                        <?php echo htmlspecialchars($user['contact'] ?? 'N/A'); ?>
                    </td>
                    <td>
                        Gender: <?php echo htmlspecialchars($user['gender'] ?? 'N/A'); ?><br>
                        Nationality: <?php echo htmlspecialchars($user['nationality'] ?? 'N/A'); ?><br>
                        Marital Status: <?php echo htmlspecialchars($user['marital_status'] ?? 'N/A'); ?><br>
                        Tribe: <?php echo htmlspecialchars($user['tribe'] ?? 'N/A'); ?>
                    </td>
                    <td>
                        Current: <?php echo htmlspecialchars($user['current_district'] ?? 'N/A'); ?>, <?php echo htmlspecialchars($user['current_town'] ?? 'N/A'); ?><br>
                        Origin: <?php echo htmlspecialchars($user['district_of_origin'] ?? 'N/A'); ?>, <?php echo htmlspecialchars($user['town_of_origin'] ?? 'N/A'); ?>
                    </td>
                    <td><?php echo htmlspecialchars($user['role']); ?></td>
                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>