<?php

session_start();

// Check if the user is logged in as a patient
if (isset($_SESSION["user"])) {
    if ($_SESSION["user"] == "" || $_SESSION['usertype'] != 'p') {
        header("location: ../login.php");
    } else {
        $useremail = $_SESSION["user"];
    }
} else {
    header("location: ../login.php");
}

include("../connection.php");

// Fetch patient details
$sqlmain = "SELECT * FROM patient WHERE pemail=?";
$stmt = $database->prepare($sqlmain);
$stmt->bind_param("s", $useremail);
$stmt->execute();
$userrow = $stmt->get_result();
$userfetch = $userrow->fetch_assoc();
$userid = $userfetch["pid"];
$username = $userfetch["pname"];

if ($_POST) {
    if (isset($_POST["booknow"])) {
        $apponum = $_POST["apponum"];
        $scheduleid = $_POST["scheduleid"];
        $date = $_POST["date"];

        // Step 1: Get the current number of bookings for this session
        $sqlBookingCount = "SELECT COUNT(*) AS booking_count FROM appointment WHERE scheduleid = ?";
        $stmtBookingCount = $database->prepare($sqlBookingCount);
        $stmtBookingCount->bind_param("i", $scheduleid);
        $stmtBookingCount->execute();
        $resultBookingCount = $stmtBookingCount->get_result();
        $bookingCount = $resultBookingCount->fetch_assoc()['booking_count'];

        // Step 2: Get the session's details (maximum number of patients - nop)
        $sqlSessionDetails = "SELECT nop FROM schedule WHERE scheduleid = ?";
        $stmtSessionDetails = $database->prepare($sqlSessionDetails);
        $stmtSessionDetails->bind_param("i", $scheduleid);
        $stmtSessionDetails->execute();
        $resultSessionDetails = $stmtSessionDetails->get_result();
        $sessionDetails = $resultSessionDetails->fetch_assoc();
        $maxPatients = $sessionDetails['nop'];  // Maximum number of patients for the session

        // Step 3: Check if the session is full
        if ($bookingCount < $maxPatients) {
            // If there is space, proceed with the booking
            $sql2 = "INSERT INTO appointment (pid, apponum, scheduleid, appodate) VALUES (?, ?, ?, ?)";
            $stmt2 = $database->prepare($sql2);
            $stmt2->bind_param("iiis", $userid, $apponum, $scheduleid, $date);
            $stmt2->execute();

            // Redirect to the appointment page with success
            header("location: appointment.php?action=booking-added&id=" . $apponum . "&titleget=none");
        } else {
            // If the booking limit is exceeded, show a "session full" message
            echo '<p style="color: red; font-weight: bold;">Sorry, this session has reached the maximum number of bookings. Please choose a different time or session.</p>';
        }
    }
}

?>
