<?php
session_start();
require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $user_id = $_POST['user_id'] ?? 0;
    if ($user_id <= 0) {
        throw new Exception('Invalid user ID.');
    }

    // Fetch member details
    $stmt = $pdo->prepare("
        SELECT m.member_name, m.current_photo, m.current_district, m.current_parish, m.current_town,
               m.resume_path, m.additional_info
        FROM member m
        WHERE m.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$member) {
        throw new Exception('Member not found.');
    }

    // Fetch academic background
    $stmt = $pdo->prepare("
        SELECT academic_level, school_name, start_year, end_year, award_received, awarding_body, award_file
        FROM academic_background
        WHERE member_id = (SELECT member_id FROM member WHERE user_id = ?)
    ");
    $stmt->execute([$user_id]);
    $academic_background = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Build response HTML
    $output = '<h5>' . htmlspecialchars($member['member_name'] ?? 'Unknown') . '</h5>';
    if ($member['current_photo']) {
        $output .= '<img src="' . htmlspecialchars($member['current_photo']) . '" alt="Profile Photo" style="width:100px;height:100px;border-radius:50%;margin-bottom:1rem;">';
    } else {
        $output .= '<img src="images/default-profile.png" alt="Default Profile Photo" style="width:100px;height:100px;border-radius:50%;margin-bottom:1rem;">';
    }
    $output .= '<p>Location: ' . htmlspecialchars($member['current_district'] . ', ' . $member['current_parish'] . ', ' . $member['current_town']) . '</p>';

    $output .= '<h6>Academic Background</h6>';
    if (empty($academic_background)) {
        $output .= '<p>No academic background available.</p>';
    } else {
        $output .= '<ul>';
        foreach ($academic_background as $edu) {
            $output .= '<li>';
            $output .= htmlspecialchars($edu['academic_level']) . ' at ' . htmlspecialchars($edu['school_name']);
            $output .= ' (' . htmlspecialchars($edu['start_year']) . '-' . htmlspecialchars($edu['end_year']) . ')';
            $output .= ' - ' . htmlspecialchars($edu['award_received']) . ' by ' . htmlspecialchars($edu['awarding_body']);
            if ($edu['award_file']) {
                $output .= ' <a href="' . htmlspecialchars($edu['award_file']) . '" target="_blank">View Certificate</a>';
            }
            $output .= '</li>';
        }
        $output .= '</ul>';
    }

    $output .= '<h6>Employment History</h6>';
    if (empty($member['resume_path']) && empty($member['additional_info'])) {
        $output .= '<p>No employment history available.</p>';
    } else {
        $output .= '<p>';
        if ($member['resume_path']) {
            $output .= 'Resume: <a href="' . htmlspecialchars($member['resume_path']) . '" target="_blank">View Resume</a><br>';
        }
        if ($member['additional_info']) {
            $output .= 'Additional Info: ' . htmlspecialchars($member['additional_info']);
        }
        $output .= '</p>';
    }

    echo $output;
} catch (Exception $e) {
    echo '<p>Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
?>