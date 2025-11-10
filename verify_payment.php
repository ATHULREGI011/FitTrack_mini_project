<?php
include("session_protect.php");
include("db.php"); // ✅ Ensure DB connection is included

// ✅ Admin check
if (!isset($_SESSION['admin_id'])) {
    header("Location: adminlogin.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_id = intval($_POST['payment_id']);
    $action = $_POST['action'];

    if ($action === 'approve') {
        // Fetch payment details
        $res = mysqli_query($conn, "SELECT * FROM payments WHERE id = $payment_id");
        $payment = mysqli_fetch_assoc($res);

        if ($payment) {
            $user_id = $payment['user_id'];
            $coach_id = $payment['coach_id'];
            $duration = $payment['duration'];

            // ✅ Update payment status
            $updated = mysqli_query($conn, "
                UPDATE payments 
                SET payment_status = 'success', assigned_status = 'assigned' 
                WHERE id = $payment_id
            ");

            if ($updated) {
                // ✅ Add to subscribed_coaches only if not already present
                $exists = mysqli_query($conn, "
                    SELECT id FROM subscribed_coaches 
                    WHERE user_id = $user_id AND coach_id = $coach_id
                ");
                if (mysqli_num_rows($exists) === 0) {
                    mysqli_query($conn, "
                        INSERT INTO subscribed_coaches (user_id, coach_id, subscribed_at)
                        VALUES ($user_id, $coach_id, NOW())
                    ");
                }

                // ✅ Insert user plan only if active plan doesn't exist
                $existing_plan = mysqli_query($conn, "
                    SELECT id FROM user_plans
                    WHERE user_id = $user_id AND coach_id = $coach_id AND status = 'active'
                ");

                if (mysqli_num_rows($existing_plan) === 0) {
                    $start_date = date("Y-m-d");
                    $end_date = date("Y-m-d", strtotime("+$duration months"));

                    mysqli_query($conn, "
                        INSERT INTO user_plans (user_id, coach_id, start_date, end_date, status)
                        VALUES ($user_id, $coach_id, '$start_date', '$end_date', 'active')
                    ");
                }

                $_SESSION['msg'] = "✅ Payment approved, coach assigned, and user plan activated.";
            } else {
                $_SESSION['msg'] = "❌ Failed to update payment status.";
            }
        } else {
            $_SESSION['msg'] = "❌ Payment not found.";
        }

    } elseif ($action === 'reject') {
        // ❌ Reject payment
        $rejected = mysqli_query($conn, "
            UPDATE payments 
            SET payment_status = 'failed' 
            WHERE id = $payment_id
        ");
        $_SESSION['msg'] = $rejected ? "❌ Payment rejected." : "⚠️ Failed to reject payment.";
    }
}

header("Location: admin_pending_payments.php");
exit();
?>
