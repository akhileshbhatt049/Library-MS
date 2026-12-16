<?php
    require_once 'PHP/login/config/database.php';
    require_once 'PHP/login/includes/session.php';
    require_once 'PHP/login/includes/functions.php';
    require_once 'PHP/login/includes/csrf.php';

    requireUser();
    $conn   = getDB();
    $email  = currentUserEmail();
    $userId = currentUserId();

    //  Stats counts
    $stmt = $conn->prepare("SELECT COUNT(*) FROM BorrowBook WHERE Email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $total_requests = $stmt->get_result()->fetch_row()[0];
    $stmt->close();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM BorrowBook WHERE Email = ? AND Status = 'Pending'");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $pending_requests = $stmt->get_result()->fetch_row()[0];
    $stmt->close();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM BorrowBook WHERE Email = ? AND Status = 'Approved'");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $active_borrows = $stmt->get_result()->fetch_row()[0];
    $stmt->close();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM BorrowBook WHERE Email = ? AND Status = 'Approved' AND ReturnDate < CURDATE()");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $overdue_books = $stmt->get_result()->fetch_row()[0];
    $stmt->close();

    //  Recent books
    $recent_books = $conn->query(
        "SELECT id, BookName, Author, Category, ISBN, CoverImage, AvailableCopies
        FROM ManageBooksAdmin WHERE is_archived = 0 ORDER BY added_at DESC LIMIT 5"
    );

    //  Recent requests (correct column: created_at)
    $stmt = $conn->prepare(
        "SELECT BookName, Status, created_at FROM BorrowBook
        WHERE Email = ? ORDER BY created_at ASC LIMIT 3"
    );
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $recent_requests = $stmt->get_result();
    $stmt->close();

    //  User avatar
    $av = $conn->prepare(
    "SELECT fullname, phone, profile_image
     FROM Accounts WHERE user_id = ? LIMIT 1"
    );

    $av->bind_param('s', $userId);
    $av->execute();

    $account = $av->get_result()->fetch_assoc();
    $av->close();

    $studentName = $account['fullname'] ?? '';
    $phone = $account['phone'] ?? '';
    $avatarFile = $account['profile_image'] ?? null;

    $minDate = date('Y-m-d', strtotime('+1 day'));
    $maxDate = date('Y-m-d', strtotime('+30 days'));
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="/PHP_programs/Library-MS/Assets/CSS/global.css">
        <link rel="stylesheet" href="/PHP_programs/Library-MS/Assets/CSS/navbar.css">
        <link rel="stylesheet" href="/PHP_programs/Library-MS/Assets/CSS/Home.css">
        <title>Home — LibraryMS</title>
    </head>

    <body>
        <?php include 'PHP/login/includes/navbar.php'; ?>
        
        <div id="toast-container"></div>

        <div class="container page-wrapper">

            <!-- Welcome Section -->
            <div class="hero-section card" style="background:linear-gradient(135deg,var(--primary), var(--primary-light)); color:#fff; margin-bottom:1.5rem;">
                <h1 style="color:#ffff; margin-bottom:.35rem;">
                    Welcome back, <?= e(currentUserName()) ?> <span>!</span>
                </h1>
                <p style="color:rgba(255,255,255,.8); margin:0;"><?= date('l, F j, Y') ?></p>
            </div>

            <!-- Stats Count-->
            <div class="stats-grid" style="display:grid; grid-template-columns:repeat(4,1fr); gap:1rem; margin-bottom:1.75rem;">
                <?php
                $stats = [
                    ['Total Requests', $total_requests,  '#3b82f6'],
                    ['Pending',        $pending_requests, '#f59e0b'],
                    ['Active Borrows', $active_borrows,   '#10b981'],
                    ['Overdue',        $overdue_books,    '#ef4444'],
                ];
                foreach ($stats as [$label, $val, $color]):
                ?>
                    <div class="card" style="border-left:4px solid <?= $color ?>;padding:1.25rem;">
                        <div style="font-size:2.8rem;font-weight:700;color:<?= $color ?>;">
                            <?= (int)$val ?>
                        </div>
                        
                        <div style="color:var(--text-muted);font-size:.95rem;">
                            <?= $label ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>


            <!-- Recent Books -->
            <div class="home-layout" style="display:grid; grid-template-columns:1fr 0px; gap:2.5rem;">
                <div>
                    <div class="section-header">
                        <h2 class="section-title">Recently Added Books</h2>
                        
                        <a href="/PHP_programs/Library-MS/BorrowBooks.php" class="btn btn-secondary btn-sm">View All</a>
                    </div>
                    
                    <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:1rem; position:relative; left:20px;">
                        
                        <?php  while ($book = $recent_books->fetch_assoc()):
                                $bookData = htmlspecialchars(json_encode([ 'title'  => $book['BookName'], 'author' => $book['Author'], 'isbn'   => $book['ISBN'] ]), ENT_QUOTES, 'UTF-8'); ?>
                            
                            <div class="card card-hover" style="padding:0; overflow:hidden; display:flex; flex-direction:column;">
                                
                                <?php if ($book['CoverImage']): ?>
                                    <img src="/PHP_programs/Library-MS/Assets/uploads/books/<?= e($book['CoverImage']) ?>" 
                                        alt="Cover" style="width:100%; height:180px; object-fit:cover;"
                                    />
                                    
                                    <?php else: ?>
                                        <div style="width:100%; height:180px; background:linear-gradient(135deg,var(--primary),var(--primary-light)); display:flex; align-items:center; justify-content:center; font-size:2.5rem;">
                                            📖
                                        </div>
                                    <?php endif; ?>

                                    <div style="padding:.9rem; flex:1; display:flex; flex-direction:column;">
                                        <h4 style="margin:0 0 .3rem; font-size:.9rem; line-height:1.3;" title="<?= e($book['BookName']) ?>">
                                            <?= e(mb_strimwidth($book['BookName'], 0, 40, '…')) ?>
                                        </h4>

                                        <p style="color:var(--text-muted);font-size:.8rem;margin:0 0 .5rem;">
                                            <?= e($book['Author']) ?>
                                        </p>
                                            
                                        <span class="badge" style="background:#e0f2fe; color:#0369a1; font-size:.72rem; margin-bottom:.6rem;">
                                            <?= e($book['Category']) ?>
                                        </span>

                                        <?php if ($book['AvailableCopies'] > 0): ?>
                                            <span class="badge badge-approved" style="margin-bottom:.5rem;">
                                                Available (<?= (int)$book['AvailableCopies'] ?>)
                                            </span>
                                                
                                           <button type="button" class="btn btn-primary btn-sm" style="text-align:center;margin-top:auto;" onclick='openBorrowModal(<?= $bookData ?>)'>
                                                Borrow
                                            </button>
                                        <?php else: ?>
                        
                                        <span class="badge badge-rejected" style="margin-bottom:.5rem;">Unavailable</span>
                                            <a href="/PHP_programs/Library-MS/RequestBook.php?title=<?= urlencode($book['BookName']) ?>" class="btn btn-secondary btn-sm" style="text-align:center;margin-top:auto;">
                                                Request
                                            </a>
                                <?php endif; ?>
                                    </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>


         <!-- Borrow Modal -->
        <div class="modal-overlay" id="borrowModal">
            <div class="modal-box">
                <div class="modal-header">
                    <h3>Request to Borrow</h3>
                    <button class="modal-close" type="button">×</button>
                </div>

                <div class="modal-body">
                    <form id="borrowForm">
                        <?= csrfField() ?>

                        <div id="modal-book-info"
                            style="background:var(--surface-alt);border-radius:var(--radius-sm);padding:.9rem;margin-bottom:1rem;">

                            <h4 id="modal-book-title" style="margin:0 0 .2rem;"></h4>

                            <p id="modal-book-author"
                            style="color:var(--text-muted);margin:0 0 .2rem;font-size:.88rem;"></p>

                            <span style="font-size:.8rem;color:var(--text-muted);">
                                ISBN: <span id="modal-book-isbn"></span>
                            </span>
                        </div>

                        <input type="hidden" name="BookName" id="input-book-title">
                        <input type="hidden" name="Author" id="input-book-author">
                        <input type="hidden" name="ISBN" id="input-book-isbn">

                        <div class="form-group">
                            <label>Student Name</label>
                            <input type="text"
                                name="StudentName"
                                class="form-control"
                                value="<?= e($studentName) ?>"
                                readonly>
                        </div>

                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel"
                                name="phone"
                                class="form-control"
                                value="<?= e($phone) ?>"
                                required>
                        </div>

                        <div class="form-group">
                            <label>Expected Return Date</label>
                            <input type="date"
                                name="ReturnDate"
                                class="form-control"
                                required
                                min="<?= $minDate ?>"
                                max="<?= $maxDate ?>"
                                value="<?= $minDate ?>">

                            <small style="color:var(--text-muted);">
                                Maximum 30 days from today.
                            </small>
                        </div>

                        <button type="submit"
                                class="btn btn-primary btn-full"
                                id="borrow-submit-btn">
                            Submit Request
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <script src="/PHP_programs/Library-MS/Assets/JS/global.js"></script>
        
        <!-- Book request form submit -->
         <script>
            function openBorrowModal(book) {
                document.getElementById('modal-book-title').textContent = book.title;
                document.getElementById('modal-book-author').textContent = book.author;
                document.getElementById('modal-book-isbn').textContent = book.isbn;

                document.getElementById('input-book-title').value = book.title;
                document.getElementById('input-book-author').value = book.author;
                document.getElementById('input-book-isbn').value = book.isbn;

                openModal('borrowModal');
            }

            document.getElementById('borrowForm').addEventListener('submit', function(e) {
                e.preventDefault();

                const btn = document.getElementById('borrow-submit-btn');

                btn.disabled = true;
                btn.textContent = 'Submitting...';

                postForm('/PHP_programs/Library-MS/PHP/BorrowRequest.php', new FormData(this))
                    .then(r => {
                        if (r.success) {
                            toast(r.message, 'success', 7000);
                            closeModal('borrowModal');
                            this.reset();

                            setTimeout(() => location.reload(), 1500);
                        } else {
                            toast(r.message, 'error', 7000);
                        }
                    })
                    .catch(error => {
                        console.error(error);
                        toast('Network error. Please try again.', 'error', 7000);
                    })
                    .finally(() => {
                        btn.disabled = false;
                        btn.textContent = 'Submit Request';
                    });
            });
        </script>
       
    </body>
</html>