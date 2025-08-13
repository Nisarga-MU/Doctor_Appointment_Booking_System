<?php

session_start();

// Check if the user is logged in and is an admin
if (isset($_SESSION["user"])) {
    if (($_SESSION["user"]) == "" || $_SESSION['usertype'] != 'a') {
        header("location: ../login.php");
        exit();
    }
} else {
    header("location: ../login.php");
    exit();
}

if ($_POST) {
    // Import database
    include("../connection.php");

    $title = $_POST["title"];       // Session title
    $docid = $_POST["docid"];       // Doctor ID
    $nop = (int)$_POST["nop"];      // Number of patients
    $date = $_POST["date"];         // Session date
    $time = $_POST["time"];         // Start time of session

    // Check how many patients are already booked for the session
    $sqlBookingCount = "SELECT COUNT(*) AS booking_count FROM appointment 
                        WHERE scheduleid = (SELECT scheduleid FROM schedule WHERE docid = ? AND scheduledate = ? AND scheduletime = ?)";
    $stmtBookingCount = $database->prepare($sqlBookingCount);
    $stmtBookingCount->bind_param("iss", $docid, $date, $time);
    $stmtBookingCount->execute();
    $resultBookingCount = $stmtBookingCount->get_result();
    $bookingCount = $resultBookingCount->fetch_assoc()['booking_count'];

    // Check if the number of current bookings exceeds or matches the maximum allowed patients (nop)
    if ($bookingCount >= $nop) {
        // If the session is full, redirect with error message
        header("location: schedule.php?action=session-error&message=The session is already full.");
        exit();
    }

    // Insert the session into the database if there is space
    $sql = "INSERT INTO schedule (docid, title, scheduledate, scheduletime, nop) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $database->prepare($sql);
    $stmt->bind_param("isssi", $docid, $title, $date, $time, $nop);
    
    if ($stmt->execute()) {
        // If insertion was successful, redirect with success message
        header("location: schedule.php?action=session-added&title=$title");
    } else {
        // If there was an error, show failure message
        header("location: schedule.php?action=session-error&message=Failed to add session.");
    }
}

?>
