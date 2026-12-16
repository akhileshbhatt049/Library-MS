<?php
// ADMIN/Admin_UserAccount.php
require_once '../PHP/login/includes/session.php';
requireAdmin();
require_once '../PHP/login/config/database.php';
$conn = getDB();
require_once '../PHP/login/includes/functions.php';
require_once '../PHP/login/includes/csrf.php';

$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;
$users = $conn->query("
    SELECT
        id,
        fullname,
        email,
        phone,
        status,
        profile_image,
        created_at,
        last_login
    FROM Accounts
    WHERE is_admin = 0
    ORDER BY id DESC
    LIMIT $limit OFFSET $offset
");
$total = $conn->query("SELECT COUNT(*) FROM Accounts WHERE is_admin=0")->fetch_row()[0];
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>User Accounts</title>
  <link rel="stylesheet" href="../Assets/CSS/global.css">
  <link rel="stylesheet" href="Admin CSS/admin-global.css">
</head>

<body>
  <div class="admin-wrapper">
    <?php include 'sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-topbar">
        <button class="sidebar-toggle" id="sidebar-toggle">&#9776;</button>
        <div class="topbar-info">
          <span class="admin-name"><?php echo e(currentUserName()); ?></span>
        </div>
      </header>
      <div class="admin-content">
        <div class="admin-page-header">
          <h1>User Accounts</h1>

          <a href="ExportUserAccounts.php" class="btn btn-secondary btn-sm">
            Download Excel
          </a>
        </div>
        <div class="admin-card">
          <table class="data-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = $users->fetch_assoc()): ?>
                <tr>
                  <td><?php echo e($row['id']); ?></td>
                  <td><?php echo e($row['fullname']); ?></td>
                  <td><?php echo e($row['email']); ?></td>
                  <td>
                    <button type="button" class="action-btn view-user-btn" data-modal="userDetailsModal" data-user="<?= e(json_encode([
                      'id' => $row['id'],
                      'fullname' => $row['fullname'],
                      'email' => $row['email'],
                      'phone' => $row['phone'],
                      'status' => $row['status'],
                      'profile_image' => basename((string) ($row['profile_image'] ?? '')),
                      'created_at' => $row['created_at'],
                      'last_login' => $row['last_login'],
                      'login_locked_until' => $row['login_locked_until']
                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>">
                      View
                    </button>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php echo renderPagination($page, $total, $limit, ''); ?>
        </div>
      </div>
    </main>
  </div>


  <!-- User Details Modal -->
  <div class="modal" id="userDetailsModal">
    <div class="modal-content">

      <div class="modal-header">
        <h2>User Details</h2>
        <button type="button" class="close-modal">&times;</button>
      </div>

      <div style="text-align:center; margin-bottom:1.5rem;">

        <img id="userDetailAvatar" src="" alt="User Profile" hidden style="
                    width:100px;
                    height:100px;
                    border-radius:50%;
                    object-fit:cover;
                    border:3px solid var(--border);
                ">

        <h3 id="userDetailName" style="margin-top:10px;">
          User Name
        </h3>

        <span id="userDetailStatus" class="badge">
          Active
        </span>

      </div>

      <div style="
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
            gap:1rem;
        ">

        <div>
          <strong>Account ID</strong>
          <p id="detailId">—</p>
        </div>

        <div>
          <strong>Full Name</strong>
          <p id="detailFullname">—</p>
        </div>

        <div>
          <strong>Email Address</strong>
          <p id="detailEmail">—</p>
        </div>

        <div>
          <strong>Phone Number</strong>
          <p id="detailPhone">—</p>
        </div>

        <div>
          <strong>Account Status</strong>
          <p id="detailStatus">—</p>
        </div>

        <div>
          <strong>Account Created</strong>
          <p id="detailCreated">—</p>
        </div>

        <div>
          <strong>Last Login</strong>
          <p id="detailLastLogin">—</p>
        </div>

        <div>
          <strong>Failed Login Attempts</strong>
          <p id="detailFailedAttempts">—</p>
        </div>

      </div>

      <div class="modal-footer">
        <button type="button" class="btn close-modal">
          Close
        </button>
      </div>

    </div>
  </div>


  <script src="../Assets/JS/global.js"></script>
  <script src="Admin JS/admin.js"></script>


  <script>

    // Open and populate user details modal
    document.querySelectorAll('.view-user-btn').forEach(button => {

      button.addEventListener('click', function () {

        const user = JSON.parse(this.dataset.user);

        // Display user information
        document.getElementById('userDetailName').textContent =
          user.fullname;

        document.getElementById('detailId').textContent =
          user.id;

        document.getElementById('detailFullname').textContent =
          user.fullname;

        document.getElementById('detailEmail').textContent =
          user.email;

        document.getElementById('detailPhone').textContent =
          user.phone;

        document.getElementById('detailStatus').textContent =
          user.status;

        document.getElementById('detailCreated').textContent =
          user.created_at || 'Not available';

        document.getElementById('detailLastLogin').textContent =
          user.last_login || 'Never logged in';

        document.getElementById('detailLockedUntil').textContent =
          user.login_locked_until || 'Not locked';

        document.getElementById('userDetailStatus').textContent =
          user.status;

        // Display profile picture
        const avatar = document.getElementById('userDetailAvatar');

        if (user.profile_image) {

          avatar.src =
            '/PHP_programs/Library-MS/Assets/uploads/avatars/' +
            encodeURIComponent(user.profile_image);

          avatar.hidden = false;

          avatar.onerror = function () {
            this.hidden = true;
          };

        } else {
          avatar.hidden = true;
        }

      });

    });

  </script>
</body>

</html>