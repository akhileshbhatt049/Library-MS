<?php
require_once 'PHP/login/config/database.php';
require_once 'PHP/login/includes/session.php';
require_once 'PHP/login/includes/functions.php';
require_once 'PHP/login/includes/csrf.php';

requireUser();
$conn   = getDB();
$email  = currentUserEmail();
$userId = currentUserId();

// ── Already-requested ISBNs ───────────────────────────────────
$requested_isbns = [];
$stmt = $conn->prepare(
    "SELECT ISBN FROM BorrowBook WHERE Email = ? AND Status IN ('Pending','Approved')"
);
$stmt->bind_param('s', $email);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $requested_isbns[] = $row['ISBN'];
}
$stmt->close();


// Pagination
$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));


// Total books
$totalBooks = (int)$conn->query(
    "SELECT COUNT(*) FROM ManageBooksAdmin WHERE is_archived = 0"
)->fetch_row()[0];

$totalPages = max(1, (int)ceil($totalBooks / $limit));
$page = min($page, $totalPages);

$offset = ($page - 1) * $limit;

// Fetch only 10 books
$stmt = $conn->prepare(
    "SELECT id, BookName, Author, ISBN, Category, CoverImage, AvailableCopies
     FROM ManageBooksAdmin
     WHERE is_archived = 0
     ORDER BY BookName ASC
     LIMIT ? OFFSET ?"
);

$stmt->bind_param('ii', $limit, $offset);
$stmt->execute();
$books = $stmt->get_result();
$stmt->close();

// ── Categories ────────────────────────────────────────────────
$categories = [];
$cat_res = $conn->query(
    "SELECT DISTINCT Category FROM ManageBooksAdmin WHERE is_archived = 0 AND Category != '' ORDER BY Category"
);
while ($row = $cat_res->fetch_assoc()) {
    $categories[] = $row['Category'];
}

// ── Borrow history (correct column: created_at) ───────────────
$stmt = $conn->prepare(
    "SELECT id, BookName, ISBN, Status, ReturnDate, created_at
     FROM BorrowBook WHERE Email = ? ORDER BY created_at ASC"
);
$stmt->bind_param('s', $email);
$stmt->execute();
$history = $stmt->get_result();
$stmt->close();

// ── Phone pre-fill ────────────────────────────────────────────
$accountStmt = $conn->prepare(
    "SELECT fullname, phone FROM Accounts WHERE user_id = ? LIMIT 1"
);

$accountStmt->bind_param('s', $userId);
$accountStmt->execute();

$account = $accountStmt->get_result()->fetch_assoc();

$studentName = $account['fullname'] ?? '';
$phone = $account['phone'] ?? '';

$accountStmt->close();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrow Books — LibraryMS</title>
    <link rel="stylesheet" href="/PHP_programs/Library-MS/Assets/CSS/global.css">
    <link rel="stylesheet" href="/PHP_programs/Library-MS/Assets/CSS/navbar.css">
    <link rel="stylesheet" href="/PHP_programs/Library-MS/Assets/CSS/Borrow Books.css">
</head>

<body>
    <?php include 'PHP/login/includes/navbar.php'; ?>
    <div id="toast-container"></div>

    <div class="container page-wrapper">
        <div class="section-header" style="margin-bottom:1.25rem;">
            <h1>Borrow Books <span class="badge badge-pending" style="font-size:.7rem;vertical-align:middle;"><?= $totalBooks ?> Books</span></h1>
        </div>

        <!-- Filters -->
        <div class="filters-bar card" style="padding:.9rem 1.25rem;gap:.75rem;margin-bottom:1.25rem;">
            <div class="search-bar" style="flex:1;">
                <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8" />
                    <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="text" id="search-books" class="form-control" placeholder="Search by title, author or ISBN…" style="padding-left:2.4rem;border-radius:999px;">
            </div>
            <select id="category-filter" class="form-control" style="max-width:200px;">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Books Grid -->
        <div id="book-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:1rem;margin-bottom:2rem;">
            <?php while ($book = $books->fetch_assoc()):
                $already = in_array($book['ISBN'], $requested_isbns);
                $bookData = htmlspecialchars(json_encode([
                    'title'  => $book['BookName'],
                    'author' => $book['Author'],
                    'isbn'   => $book['ISBN'],
                ]), ENT_QUOTES);
            ?>
                <div class="card book-card card-hover"
                    data-title="<?= strtolower(e($book['BookName'])) ?>"
                    data-author="<?= strtolower(e($book['Author'])) ?>"
                    data-isbn="<?= strtolower(e($book['ISBN'])) ?>"
                    data-category="<?= e($book['Category']) ?>"
                    style="padding:0;overflow:hidden;display:flex;flex-direction:column;">
                    <?php if ($book['CoverImage']): ?>
                        <img src="/PHP_programs/Library-MS/Assets/uploads/books/<?= e($book['CoverImage']) ?>"
                            alt="Cover" style="width:100%;height:180px;object-fit:cover;">
                    <?php else: ?>
                        <div style="width:100%;height:180px;background:linear-gradient(135deg,#1e3a5f,#2d5a8e);display:flex;align-items:center;justify-content:center;font-size:2.5rem;">📖</div>
                    <?php endif; ?>
                    <div style="padding:.9rem;flex:1;display:flex;flex-direction:column;gap:.4rem;">
                        <h4 style="margin:0;font-size:.88rem;line-height:1.3;" title="<?= e($book['BookName']) ?>"><?= e(mb_strimwidth($book['BookName'], 0, 40, '…')) ?></h4>
                        <p style="color:var(--text-muted);font-size:.78rem;margin:0;"><?= e($book['Author']) ?></p>
                        <span class="badge" style="background:#e0f2fe;color:#0369a1;font-size:.7rem;"><?= e($book['Category']) ?></span>
                        <p style="color:var(--text-muted);font-size:.72rem;margin:0;">ISBN: <?= e($book['ISBN']) ?></p>
                        <div style="margin-top:auto;">
                            <?php if ($already): ?>
                                <span class="badge badge-pending" style="display:block;text-align:center;padding:.5rem;">Already Requested</span>
                            <?php elseif ($book['AvailableCopies'] > 0): ?>
                                <span class="badge badge-approved" style="margin-bottom:.4rem;">Available (<?= (int)$book['AvailableCopies'] ?>)</span>
                                <button type="button" class="btn btn-primary btn-sm btn-full" onclick='openBorrowModal(<?= $bookData ?>)'>Request Borrow</button>
                            <?php else: ?>
                                <span class="badge badge-rejected" style="margin-bottom:.4rem;">Unavailable</span>
                                <a href="/PHP_programs/Library-MS/RequestBook.php?title=<?= urlencode($book['BookName']) ?>" class="btn btn-secondary btn-sm btn-full" style="text-align:center;">Request Book</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination" style="display:flex; justify-content:center; align-items:center; gap:8px; margin:25px 0;">

                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>" class="btn btn-secondary btn-sm">
                        Previous
                    </a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?= $i ?>"
                    class="btn <?= $i === $page ? 'btn-primary' : 'btn-secondary' ?> btn-sm">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?>" class="btn btn-secondary btn-sm">
                        Next
                    </a>
                <?php endif; ?>

            </div>
        <?php endif; ?>
        <div id="no-results" class="empty-state" style="display:none;">
            <div style="font-size:3rem;">🔍</div>
            <h3>No books match your search</h3>
            <p>Try different keywords or clear the filter.</p>
        </div>

        <!-- Borrow History -->
        <div class="card">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1rem;flex-wrap:wrap;">

                <h3 style="margin:0;cursor:pointer;" id="toggle-history">
                    My Borrow History <span id="hist-arrow">▼</span>
                </h3>

                <a href="/PHP_programs/Library-MS/ExportBorrowHistory.php"
                class="btn btn-secondary btn-sm">
                    Download Excel
                </a>

            </div>
            
            <div id="history-content">
                <?php if ($history->num_rows > 0): ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>ISBN</th>
                                    <th>Status</th>
                                    <th>Return Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $history->fetch_assoc()):
                                    $overdue = ($row['Status'] === 'Approved' && strtotime($row['ReturnDate']) < time());
                                    $days    = daysUntil($row['ReturnDate']);
                                ?>
                                    <tr class="<?= $overdue ? 'row-overdue' : '' ?>">
                                        <td data-label="Book"><?= e($row['BookName']) ?></td>
                                        <td data-label="ISBN"><?= e($row['ISBN']) ?></td>
                                        <td data-label="Status">
                                            <?php $sc = ['Approved' => 'badge-approved', 'Rejected' => 'badge-rejected', 'Returned' => 'badge-returned']; ?>
                                            <span class="badge <?= $sc[$row['Status']] ?? 'badge-pending' ?>"><?= e($row['Status']) ?></span>
                                        </td>
                                        <td data-label="Return Date"><?= $row['ReturnDate'] ? date('M j, Y', strtotime($row['ReturnDate'])) : '—' ?></td>


                                        <!-- Cancel Button -->
                                        <td data-label="Action">
                                            <?php if ($row['Status'] === 'Pending'): ?>
                                                <button
                                                    type="button"
                                                    class="btn btn-danger btn-sm"
                                                    onclick="cancelBorrowRequest(<?= (int)$row['id'] ?>)">
                                                    Cancel Request
                                                </button>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                        
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color:var(--text-muted);">No borrow history yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Borrow Modal -->
    <div class="modal-overlay" id="borrowModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Request to Borrow</h3>
                <button class="modal-close" onclick="closeModal('borrowModal')">×</button>
            </div>
            <div class="modal-body">
                <form id="borrowForm">
                    <?= csrfField() ?>
                    <div id="modal-book-info" style="background:var(--surface-alt);border-radius:var(--radius-sm);padding:.9rem;margin-bottom:1rem;">
                        <h4 id="modal-book-title" style="margin:0 0 .2rem;"></h4>
                        <p id="modal-book-author" style="color:var(--text-muted);margin:0 0 .2rem;font-size:.88rem;"></p>
                        <span style="font-size:.8rem;color:var(--text-muted);">ISBN: <span id="modal-book-isbn"></span></span>
                    </div>
                    <input type="hidden" name="BookName" id="input-book-title">
                    <input type="hidden" name="Author" id="input-book-author">
                    <input type="hidden" name="ISBN" id="input-book-isbn">
                    <div class="form-group">
                        <label>Student Name</label>
                        <input type="text" name="StudentName" class="form-control"   value="<?= e($studentName) ?>" required placeholder="Your full name">
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" class="form-control" value="<?= e($phone) ?>" required placeholder="9XXXXXXXXX">
                    </div>
                    <div class="form-group">
                        <label>Expected Return Date</label>
                        <input type="date" name="ReturnDate" class="form-control" required
                            min="<?= $minDate ?>" max="<?= $maxDate ?>" value="<?= $minDate ?>">
                        <small style="color:var(--text-muted);">Maximum 30 days from today.</small>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full" id="borrow-submit-btn">Submit Request</button>
                </form>
            </div>
        </div>
    </div>

    <script src="/PHP_programs/Library-MS/Assets/JS/global.js"></script>
    <script src="/PHP_programs/Library-MS/Assets/JS/borrow_books.js"></script>
    <script>
        // Search + filter
        const grid = document.getElementById('book-grid');
        const noRes = document.getElementById('no-results');

        function filterBooks() {
            const q = document.getElementById('search-books').value.toLowerCase().trim();
            const cat = document.getElementById('category-filter').value.toLowerCase();
            let vis = 0;
            grid.querySelectorAll('.book-card').forEach(c => {
                const matchQ = !q || c.dataset.title.includes(q) || c.dataset.author.includes(q) || c.dataset.isbn.includes(q);
                const matchCat = !cat || c.dataset.category.toLowerCase() === cat;
                c.style.display = (matchQ && matchCat) ? '' : 'none';
                if (matchQ && matchCat) vis++;
            });
            noRes.style.display = vis === 0 ? 'block' : 'none';
        }
        document.getElementById('search-books').addEventListener('input', filterBooks);
        document.getElementById('category-filter').addEventListener('change', filterBooks);

        // Collapsible history
        document.getElementById('toggle-history').addEventListener('click', () => {
            const c = document.getElementById('history-content');
            const a = document.getElementById('hist-arrow');
            c.style.display = c.style.display === 'none' ? '' : 'none';
            a.textContent = c.style.display === 'none' ? '▶' : '▼';
        });

        // Modal populate
        function openBorrowModal(book) {
            document.getElementById('modal-book-title').textContent = book.title;
            document.getElementById('modal-book-author').textContent = book.author;
            document.getElementById('modal-book-isbn').textContent = book.isbn;
            document.getElementById('input-book-title').value = book.title;
            document.getElementById('input-book-author').value = book.author;
            document.getElementById('input-book-isbn').value = book.isbn;
            openModal('borrowModal');
        }

        // Borrow form submit
        document.getElementById('borrowForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('borrow-submit-btn');
            btn.disabled = true;
            btn.textContent = 'Submitting…';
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
                .catch(() => toast('Network error. Please try again.', 'error', 7000))
                .finally(() => {
                    btn.disabled = false;
                    btn.textContent = 'Submit Request';
                });
        });


        function cancelBorrowRequest(id) {

        if (!confirm('Are you sure you want to cancel this request?')) {
            return;
        }

        const formData = new FormData();

        formData.append('action', 'cancel');
        formData.append('request_id', id);
        formData.append('csrf_token', getCSRFToken());

        postForm('/PHP_programs/Library-MS/PHP/BorrowRequest.php', formData)
            .then(response => {
                if (response.success) {
                    toast(response.message, 'success', 7000);

                    setTimeout(() => location.reload(), 1000);
                } else {
                    toast(response.message, 'error', 7000);
                }
            })
            .catch(error => {
                console.error(error);
                toast('Unable to cancel request.', 'error', 7000);
            });
    }


    
    </script>
</body>

</html>