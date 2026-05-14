<?php
session_start();
require_once "db.php";

if(!isset($_SESSION['admin_id'])){
    header("Location: admin_login.php");
    exit;
}

if(isset($_GET['id'])){
    $id = (int)$_GET['id'];
    // Default to customer, but can handle seller if role is passed in URL
    $role = $_GET['role'] ?? 'customer'; 
    $table = ($role == 'seller') ? 'sellers' : 'customers';
    
    // 🚀 NEW ADDED: Suspend & Activate Logic
    if (isset($_GET['action']) && $_GET['action'] == 'suspend') {
        mysqli_query($conn, "UPDATE $table SET status='suspended' WHERE id=$id");
    } 
    elseif (isset($_GET['action']) && $_GET['action'] == 'activate') {
        // Agar seller hai toh 'approved' kar do, warna customer ko 'active' kar do
        $new_status = ($role == 'seller') ? 'approved' : 'active';
        mysqli_query($conn, "UPDATE $table SET status='$new_status' WHERE id=$id");
    } 
    // ORIGINAL CODE: Agar action set nahi hai, toh pehle ki tarah Delete kar do
    else {
        mysqli_query($conn,"DELETE FROM $table WHERE id=$id");
    }
}

// Redirect back to respective page
if(isset($_GET['role']) && $_GET['role'] == 'seller'){
    header("Location: admin_sellers.php");
} else {
    header("Location: admin_users.php");
}
exit;
?>