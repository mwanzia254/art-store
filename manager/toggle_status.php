<?php
require_once "../config/database.php";
require_once "../includes/manager_auth.php";

if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'manager'){
    echo json_encode(['success'=>false]);
    exit();
}

if(isset($_POST['id'])){
    $id = intval($_POST['id']);

    // Get current status
    $stmt = $conn->prepare("SELECT status FROM users WHERE id=? AND role='cashier'");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if($result->num_rows === 0){
        echo json_encode(['success'=>false]);
        exit();
    }

    $row = $result->fetch_assoc();
    $new_status = $row['status'] == 1 ? 0 : 1;

    // Update status
    $stmt = $conn->prepare("UPDATE users SET status=? WHERE id=? AND role='cashier'");
    $stmt->bind_param("ii", $new_status, $id);
    if($stmt->execute()){
        echo json_encode(['success'=>true, 'status'=>$new_status]);
    } else {
        echo json_encode(['success'=>false]);
    }
} else {
    echo json_encode(['success'=>false]);
}