<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    $_SESSION['error'] = "Access denied.";
    header("Location: login.php");
    exit();
}

require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (!isset($_GET['id'])) {
        $_SESSION['error'] = "Invalid member ID.";
        header("Location: admin_dashboard.php");
        exit();
    }

    $user_id = $_GET['id'];

    // Fetch member details
    $stmt = $pdo->prepare("
        SELECT u.user_id, u.email, u.contact, m.member_name, m.maiden_name, m.gender, m.marital_status, 
               m.nationality, m.tribe, m.phone1, m.phone2, m.current_photo, m.current_district, 
               m.current_parish, m.current_town, m.district_of_origin, m.town_of_origin, 
               m.father_name, m.father_address, m.mother_name, m.mother_address
        FROM user u
        LEFT JOIN member m ON u.user_id = m.user_id
        WHERE u.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$member) {
        $_SESSION['error'] = "Member not found.";
        header("Location: admin_dashboard.php");
        exit();
    }

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = $_POST['email'] ?? '';
        $contact = $_POST['contact'] ?? '';
        $member_name = $_POST['member_name'] ?? '';
        $maiden_name = $_POST['maiden_name'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $marital_status = $_POST['marital_status'] ?? '';
        $nationality = $_POST['nationality'] ?? '';
        $tribe = $_POST['tribe'] ?? '';
        $phone1 = $_POST['phone1'] ?? '';
        $phone2 = $_POST['phone2'] ?? '';
        $current_district = $_POST['current_district'] ?? '';
        $current_parish = $_POST['current_parish'] ?? '';
        $current_town = $_POST['current_town'] ?? '';
        $district_of_origin = $_POST['district_of_origin'] ?? '';
        $town_of_origin = $_POST['town_of_origin'] ?? '';
        $father_name = $_POST['father_name'] ?? '';
        $father_address = $_POST['father_address'] ?? '';
        $mother_name = $_POST['mother_name'] ?? '';
        $mother_address = $_POST['mother_address'] ?? '';

        // Validate required fields
        if (empty($member_name) || empty($email) || empty($gender)) {
            $_SESSION['error'] = "Full Name, Email, and Gender are required.";
            header("Location: edit_member.php?id=$user_id");
            exit();
        }

        // Update user table
        $stmt = $pdo->prepare("UPDATE user SET email = ?, contact = ? WHERE user_id = ?");
        $stmt->execute([$email, $contact, $user_id]);

        // Update member table
        $stmt = $pdo->prepare("
            UPDATE member SET member_name = ?, maiden_name = ?, gender = ?, marital_status = ?, 
                   nationality = ?, tribe = ?, phone1 = ?, phone2 = ?, current_district = ?, 
                   current_parish = ?, current_town = ?, district_of_origin = ?, town_of_origin = ?, 
                   father_name = ?, father_address = ?, mother_name = ?, mother_address = ?
            WHERE user_id = ?
        ");
        $stmt->execute([
            $member_name, $maiden_name, $gender, $marital_status, $nationality, $tribe, 
            $phone1, $phone2, $current_district, $current_parish, $current_town, 
            $district_of_origin, $town_of_origin, $father_name, $father_address, 
            $mother_name, $mother_address, $user_id
        ]);

        $_SESSION['success'] = "Member updated successfully.";
        header("Location: admin_dashboard.php");
        exit();
    }

    // Fetch options for dropdowns
    $stmt = $pdo->query("SELECT DISTINCT nationality FROM member WHERE nationality IS NOT NULL ORDER BY nationality");
    $nationalities = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

    $stmt = $pdo->query("SELECT DISTINCT marital_status FROM member WHERE marital_status IS NOT NULL ORDER BY marital_status");
    $marital_statuses = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

    $stmt = $pdo->query("SELECT DISTINCT current_district FROM member WHERE current_district IS NOT NULL 
                         UNION SELECT DISTINCT district_of_origin FROM member WHERE district_of_origin IS NOT NULL 
                         ORDER BY current_district");
    $districts = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . htmlspecialchars($e->getMessage());
    header("Location: admin_dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit Member - National Muslim League</title>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/index.css">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f4f4f4; }
        .form-container { max-width: 800px; margin: auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .current-photo { max-width: 200px; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>Edit Member</h2>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <form method="POST" action="">
            <div class="form-group mb-3">
                <label for="member_name">Full Name</label>
                <input type="text" class="form-control" id="member_name" name="member_name" value="<?php echo htmlspecialchars($member['member_name'] ?? ''); ?>" required>
            </div>
            <div class="form-group mb-3">
                <label for="maiden_name">Maiden Name</label>
                <input type="text" class="form-control" id="maiden_name" name="maiden_name" value="<?php echo htmlspecialchars($member['maiden_name'] ?? ''); ?>">
            </div>
            <div class="form-group mb-3">
                <label for="email">Email</label>
                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($member['email'] ?? ''); ?>" required>
            </div>
            <div class="form-group mb-3">
                <label for="contact">Contact (User Table)</label>
                <input type="text" class="form-control" id="contact" name="contact" value="<?php echo htmlspecialchars($member['contact'] ?? ''); ?>">
            </div>
            <div class="form-group mb-3">
                <label for="phone1">Phone 1</label>
                <input type="text" class="form-control" id="phone1" name="phone1" value="<?php echo htmlspecialchars($member['phone1'] ?? ''); ?>">
            </div>
            <div class="form-group mb-3">
                <label for="phone2">Phone 2</label>
                <input type="text" class="form-control" id="phone2" name="phone2" value="<?php echo htmlspecialchars($member['phone2'] ?? ''); ?>">
            </div>
            <div class="form-group mb-3">
                <label for="gender">Gender</label>
                <select class="form-control" id="gender" name="gender" required>
                    <option value="Male" <?php echo ($member['gender'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo ($member['gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                </select>
            </div>
            <div class="form-group mb-3">
                <label for="marital_status">Marital Status</label>
                <select class="form-control" id="marital_status" name="marital_status">
                    <option value="">Select</option>
                    <?php foreach ($marital_statuses as $status): ?>
                        <option value="<?php echo htmlspecialchars($status); ?>" <?php echo ($member['marital_status'] ?? '') === $status ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($status); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group mb-3">
                <label for="nationality">Nationality</label>
                <select class="form-control" id="nationality" name="nationality">
                    <option value="">Select</option>
                    <?php foreach ($nationalities as $nationality): ?>
                        <option value="<?php echo htmlspecialchars($nationality); ?>" <?php echo ($member['nationality'] ?? '') === $nationality ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($nationality); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group mb-3">
                <label for="tribe">Tribe</label>
                <input type="text" class="form-control" id="tribe" name="tribe" value="<?php echo htmlspecialchars($member['tribe'] ?? ''); ?>">
            </div>
            <div class="form-group mb-3">
                <label for="current_district">Current District</label>
                <select class="form-control" id="current_district" name="current_district">
                    <option value="">Select</option>
                    <?php foreach ($districts as $district): ?>
                        <option value="<?php echo htmlspecialchars($district); ?>" <?php echo ($member['current_district'] ?? '') === $district ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($district); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group mb-3">
                <label for="current_parish">Current Parish</label>
                <input type="text" class="form-control" id="current_parish" name="current_parish" value="<?php echo htmlspecialchars($member['current_parish'] ?? ''); ?>">
            </div>
            <div class="form-group mb-3">
                <label for="current_town">Current Town</label>
                <input type="text" class="form-control" id="current_town" name="current_town" value="<?php echo htmlspecialchars($member['current_town'] ?? ''); ?>">
            </div>
            <div class="form-group mb-3">
                <label for="district_of_origin">District of Origin</label>
                <select class="form-control" id="district_of_origin" name="district_of_origin">
                    <option value="">Select</option>
                    <?php foreach ($districts as $district): ?>
                        <option value="<?php echo htmlspecialchars($district); ?>" <?php echo ($member['district_of_origin'] ?? '') === $district ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($district); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group mb-3">
                <label for="town_of_origin">Town of Origin</label>
                <input type="text" class="form-control" id="town_of_origin" name="town_of_origin" value="<?php echo htmlspecialchars($member['town_of_origin'] ?? ''); ?>">
            </div>
            <div class="form-group mb-3">
                <label for="father_name">Father's Name</label>
                <input type="text" class="form-control" id="father_name" name="father_name" value="<?php echo htmlspecialchars($member['father_name'] ?? ''); ?>">
            </div>
            <div class="form-group mb-3">
                <label for="father_address">Father's Address</label>
                <input type="text" class="form-control" id="father_address" name="father_address" value="<?php echo htmlspecialchars($member['father_address'] ?? ''); ?>">
            </div>
            <div class="form-group mb-3">
                <label for="mother_name">Mother's Name</label>
                <input type="text" class="form-control" id="mother_name" name="mother_name" value="<?php echo htmlspecialchars($member['mother_name'] ?? ''); ?>">
            </div>
            <div class="form-group mb-3">
                <label for="mother_address">Mother's Address</label>
                <input type="text" class="form-control" id="mother_address" name="mother_address" value="<?php echo htmlspecialchars($member['mother_address'] ?? ''); ?>">
            </div>
            <div class="form-group mb-3">
                <label>Current Photo</label><br>
                <?php if (!empty($member['current_photo'])): ?>
                    <img src="<?php echo htmlspecialchars($member['current_photo']); ?>" class="current-photo" alt="Member Photo">
                    <p>Note: To change the photo, upload a new one via a separate form (not implemented here).</p>
                <?php else: ?>
                    <p>No photo available.</p>
                <?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="admin_dashboard.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</body>
</html>