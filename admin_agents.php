<?php
include "admin_layout.php"; // Sidebar aur header include ho gaya
require_once "db.php";

$msg = "";

// --- ADD NEW AGENT LOGIC ---
if(isset($_POST['add_agent'])){
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $vehicle = mysqli_real_escape_string($conn, $_POST['vehicle']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Secure hashing

    // Check if email already exists
    $check = mysqli_query($conn, "SELECT id FROM delivery_agents WHERE email='$email'");
    if(mysqli_num_rows($check) > 0){
        $msg = "<div class='msg' style='color:#ef4444;'>❌ Email already registered for another agent!</div>";
    } else {
        $query = "INSERT INTO delivery_agents (name, email, password, phone, vehicle_number) 
                  VALUES ('$name', '$email', '$password', '$phone', '$vehicle')";
        if(mysqli_query($conn, $query)){
            $msg = "<div class='msg' style='color:#10b981;'>✅ New Agent Enrolled Successfully!</div>";
        }
    }
}

// --- DELETE AGENT LOGIC ---
if(isset($_GET['delete_id'])){
    $id = (int)$_GET['delete_id'];
    mysqli_query($conn, "DELETE FROM delivery_agents WHERE id=$id");
    echo "<script>window.location.href='admin_agents.php';</script>";
}

// --- FETCH ALL AGENTS ---
$agents = mysqli_query($conn, "SELECT * FROM delivery_agents ORDER BY id DESC");
?>

<div class="main-header">
    <h1>Logistics Fleet</h1>
    <p style="color: var(--text-muted); margin-top: -30px; margin-bottom: 40px; font-style: italic;">Manage your manuscript transporters and delivery couriers.</p>
</div>

<?php echo $msg; ?>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 40px;">
    
    <div style="background: var(--bg-card); padding: 30px; border: 1px solid var(--border-subtle); border-radius: 8px;">
        <h3 style="color: var(--accent-gold); margin-bottom: 25px; font-family: 'Playfair Display';">Enroll New Agent</h3>
        <form method="POST">
            <div style="margin-bottom: 20px;">
                <label style="display:block; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 8px;">Full Name</label>
                <input type="text" name="name" required style="width:100%; background:rgba(0,0,0,0.3); border:1px solid var(--border-subtle); padding:12px; color:white; outline:none;">
            </div>
            <div style="margin-bottom: 20px;">
                <label style="display:block; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 8px;">Email Address</label>
                <input type="email" name="email" required style="width:100%; background:rgba(0,0,0,0.3); border:1px solid var(--border-subtle); padding:12px; color:white; outline:none;">
            </div>
            <div style="margin-bottom: 20px;">
                <label style="display:block; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 8px;">Contact Number</label>
                <input type="text" name="phone" required style="width:100%; background:rgba(0,0,0,0.3); border:1px solid var(--border-subtle); padding:12px; color:white; outline:none;">
            </div>
            <div style="margin-bottom: 20px;">
                <label style="display:block; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 8px;">Vehicle Number</label>
                <input type="text" name="vehicle" required placeholder="e.g. GJ-01-AB-1234" style="width:100%; background:rgba(0,0,0,0.3); border:1px solid var(--border-subtle); padding:12px; color:white; outline:none;">
            </div>
            <div style="margin-bottom: 30px;">
                <label style="display:block; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 8px;">Security PIN / Password</label>
                <input type="password" name="password" required style="width:100%; background:rgba(0,0,0,0.3); border:1px solid var(--border-subtle); padding:12px; color:white; outline:none;">
            </div>
            <button name="add_agent" style="width:100%; background:var(--accent-gold); border:none; padding:15px; font-weight:bold; cursor:pointer; text-transform:uppercase; letter-spacing:1px;">Authorise Agent</button>
        </form>
    </div>

    <div style="background: var(--bg-card); padding: 30px; border: 1px solid var(--border-subtle); border-radius: 8px;">
        <h3 style="color: var(--accent-gold); margin-bottom: 25px; font-family: 'Playfair Display';">Active Fleet</h3>
        <table style="width:100%; border-collapse: collapse; font-size: 0.9rem;">
            <thead>
                <tr style="text-align: left; border-bottom: 1px solid var(--accent-gold);">
                    <th style="padding: 15px 10px; color: var(--accent-gold);">Agent</th>
                    <th style="padding: 15px 10px; color: var(--accent-gold);">Vehicle</th>
                    <th style="padding: 15px 10px; color: var(--accent-gold);">Status</th>
                    <th style="padding: 15px 10px; color: var(--accent-gold);">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($agents)): ?>
                <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                    <td style="padding: 15px 10px;">
                        <div style="font-weight: bold;"><?= $row['name'] ?></div>
                        <div style="font-size: 0.75rem; color: var(--text-muted);"><?= $row['email'] ?></div>
                    </td>
                    <td style="padding: 15px 10px; font-family: monospace;"><?= $row['vehicle_number'] ?></td>
                    <td style="padding: 15px 10px;">
                        <span style="font-size: 0.7rem; background: rgba(16,185,129,0.1); color: #10b981; padding: 4px 8px; border-radius: 4px; border: 1px solid #10b981;">ACTIVE</span>
                    </td>
                    <td style="padding: 15px 10px;">
                        <a href="?delete_id=<?= $row['id'] ?>" onclick="return confirm('Remove this agent from fleet?')" style="color: #ef4444; text-decoration: none; font-size: 0.8rem; font-weight: bold;">DISMISS</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

</div>

</div> </body>
</html>