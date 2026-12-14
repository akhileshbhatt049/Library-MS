<?php
    require_once 'PHP/login/config/database.php';

    $db = getDB();

    $stmt = $db->query("SELECT COUNT(*) as count FROM Accounts WHERE is_admin = 1");
    $row = $stmt->fetch_assoc();

    if ($row['count'] > 0) {
        $message = "Admin already exists. Delete this file for security.";
        $color = "var(--warning)";
    } 
    else {
        $fullname = 'Administrator';
        $email = 'admin@library.com';
        $phone = '9702617996';
        $password = password_hash('Admin@123', PASSWORD_DEFAULT);
        $is_admin = 1;
        $user_id = 'ADMIN001';
        $status = 'active';

        $insert = $db->prepare("INSERT INTO Accounts (user_id, fullname, email, phone, password, is_admin, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insert->bind_param("sssssis", $user_id, $fullname, $email, $phone, $password, $is_admin, $status);

        if ($insert->execute()) {
            $message = "Default Admin created successfully.<br><br>Email: admin@library.com<br>Password: Admin@123";
            $color = "var(--success)";
        } 
        else {
            $message = "Failed to create default admin.";
            $color = "var(--danger)";
        }
    }
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Setup</title>

        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: 'Segoe UI', Arial, sans-serif;
                background: linear-gradient(135deg, #e8eef7, #dce6f1);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }

            .card {
                background: #ffffff;
                width: 100%;
                max-width: 440px;
                border-radius: 16px;
                overflow: hidden;
                position: relative;
                left: 12%;
                box-shadow: 0 15px 40px rgba(15, 35, 60, 0.12);
                animation: fadeIn 0.5s ease;
            }

            .card-header {
                background: linear-gradient(135deg, #142b49, #1e4975);
                color: white;
                padding: 30px 20px;
                text-align: center;
            }

            .icon {
                width: 65px;
                height: 65px;
                margin: 0 auto 15px;
                border-radius: 50%;
                background: rgba(255,255,255,0.15);
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 30px;
            }

            .card-header h1 {
                font-size: 25px;
                font-weight: 600;
                margin-bottom: 6px;
            }

            .card-header p {
                color: #cbd9e9;
                font-size: 13px;
            }

            .card-body {
                padding: 35px 28px;
                text-align: center;
            }

            .status-icon {
                width: 65px;
                height: 65px;
                border-radius: 50%;
                background: #dcfce7;
                color: #16a34a;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 32px;
                margin: 0 auto 18px;
            }

            .message {
                color: <?= htmlspecialchars($color, ENT_QUOTES, 'UTF-8') ?>;
                font-size: 16px;
                line-height: 1.7;
                margin-bottom: 28px;
            }

            .warning {
                display: flex;
                gap: 12px;
                align-items: flex-start;
                text-align: left;
                color: #991b1b;
                background: #fef2f2;
                border: 1px solid #fecaca;
                border-left: 4px solid #dc2626;
                padding: 16px;
                border-radius: 8px;
                font-size: 13px;
                line-height: 1.6;
                margin-bottom: 25px;
            }

            .warning-icon {
                font-size: 20px;
            }

            .warning strong {
                display: block;
                margin-bottom: 4px;
                font-size: 14px;
            }

            .btn {
                display: block;
                width: 100%;
                padding: 14px;
                background: linear-gradient(135deg, #1e3a5f, #285887);
                color: white;
                text-decoration: none;
                font-size: 15px;
                font-weight: 600;
                border-radius: 8px;
                transition: all 0.3s ease;
            }

            .btn:hover {
                background: #142b49;
                transform: translateY(-2px);
                box-shadow: 0 6px 15px rgba(30, 58, 95, 0.2);
            }

            .footer {
                margin-top: 22px;
                color: #94a3b8;
                font-size: 12px;
            }

            @keyframes fadeIn {
                from {
                    opacity: 0;
                    transform: translateY(15px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            @media (max-width: 480px) {
                .card-body {
                    padding: 28px 20px;
                }

                .card-header h1 {
                    font-size: 22px;
                }
            }

        </style>
    </head>

    <body>

        <div class="card">

            <div class="card-header">
                <div class="icon">🛡️</div>
                <h1>Admin Setup</h1>
                <p>System Administration</p>
            </div>

            <div class="card-body">

                <div class="status-icon">✓</div>

                <div class="message">
                    <?= $message ?>
                </div>

                <a href="Sign_up.php" class="btn">
                    Go to Login &nbsp; →
                </a>

                <div class="footer">
                    Secure Admin Panel
                </div>

            </div>

        </div>

    </body>
</html>
