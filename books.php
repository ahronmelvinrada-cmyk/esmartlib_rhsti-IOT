<?php
require 'config.php';
require 'Ui2026.PHP';
auth();
$canManageBooks = in_array($_SESSION['u']['role'] ?? '', ['admin', 'librarian'], true);
ensure_book_request_schema($pdo);

// 1. Handle Single Book Addition
if (isset($_POST['add'])) {
    try {
        $n = max(1, (int)$_POST['quantity']);
        $pdo->prepare("INSERT INTO books(accession_no, title, author, publisher, category, quantity, available) VALUES(?,?,?,?,?,?,?)")
            ->execute([trim($_POST['accession_no']), $_POST['title'], $_POST['author'], $_POST['publisher'], $_POST['category'], $n, $n]);
        $m = 'Book added.';
    } catch (Exception $e) {
        $m = 'Error: Accession number already exists.';
    }
}

// 1a. Handle Book Editing
if (isset($_POST['edit_book'])) {
    $bookId = filter_var($_POST['edit_book'], FILTER_VALIDATE_INT);
    if ($bookId === false || $bookId < 1) {
        $m = 'Invalid book.';
    } else {
        try {
            $pdo->beginTransaction();
            $bookQuery = $pdo->prepare("SELECT id, quantity, available FROM books WHERE id=? FOR UPDATE");
            $bookQuery->execute([$bookId]);
            $book = $bookQuery->fetch();
            if (!$book) {
                $pdo->rollBack();
                $m = 'Book not found.';
            } else {
                $accession = trim($_POST['accession_no'] ?? '');
                $title = trim($_POST['title'] ?? '');
                $author = trim($_POST['author'] ?? '');
                $publisher = trim($_POST['publisher'] ?? '');
                $category = trim($_POST['category'] ?? '');
                $newQuantity = max(1, (int)($_POST['quantity'] ?? 1));

                if ($accession === '' || $title === '') {
                    $pdo->rollBack();
                    $m = 'Accession number and title are required.';
                } else {
                    $duplicate = $pdo->prepare("SELECT id FROM books WHERE accession_no=? AND id<>? LIMIT 1");
                    $duplicate->execute([$accession, $bookId]);
                    if ($duplicate->fetch()) {
                        $pdo->rollBack();
                        $m = 'Error: Accession number already exists.';
                    } else {
                        $activeLoans = $pdo->prepare("SELECT COUNT(*) FROM borrowings WHERE book_id=? AND returned_at IS NULL");
                        $activeLoans->execute([$bookId]);
                        $activeCount = (int)$activeLoans->fetchColumn();
                        if ($newQuantity < $activeCount) {
                            $pdo->rollBack();
                            $m = 'Quantity cannot be lower than the '.$activeCount.' currently borrowed copy'.($activeCount===1?'':'ies').'.';
                        } else {
                            $newAvailable = max(0, $newQuantity - $activeCount);
                            $pdo->prepare("UPDATE books SET accession_no=?, title=?, author=?, publisher=?, category=?, quantity=?, available=? WHERE id=?")
                                ->execute([$accession, $title, $author, $publisher, $category, $newQuantity, $newAvailable, $bookId]);
                            $pdo->commit();
                            $m = 'Book updated.';
                        }
                    }
                }
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Book update failed for book '.$bookId.': '.$e->getMessage());
            $m = 'Could not update the book.';
        }
    }
}

// 2. Handle CSV Import
if (isset($_POST['import_csv'])) {
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['csv_file']['tmp_name'];
        $fileName = $_FILES['csv_file']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($fileExtension === 'csv') {
            if (($handle = fopen($fileTmpPath, 'r')) !== FALSE) {
                $header = fgetcsv($handle);

                $successCount = 0;
                $errorCount = 0;

                $stmt = $pdo->prepare("INSERT INTO books(accession_no, title, author, publisher, category, quantity, available) VALUES(?,?,?,?,?,?,?)");

                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    // Columns: accession_no, title, author, publisher, category, quantity
                    if (count($data) >= 5) {
                        $accession = trim($data[0]);
                        $title = trim($data[1]);
                        $author = trim($data[2]);
                        $publisher = trim($data[3]);
                        $category = trim($data[4]);
                        $quantity = isset($data[5]) ? max(1, (int)$data[5]) : 1;

                        try {
                            $stmt->execute([$accession, $title, $author, $publisher, $category, $quantity, $quantity]);
                            $successCount++;
                        } catch (Exception $e) {
                            $errorCount++;
                        }
                    }
                }
                fclose($handle);
                $m = "CSV Imported! Success: $successCount, Skipped/Duplicates: $errorCount";
            } else {
                $m = 'Error: Cannot read the uploaded CSV file.';
            }
        } else {
            $m = 'Error: Please upload a valid .csv file.';
        }
    } else {
        $m = 'Error: Please select a CSV file to upload.';
    }
}

// 3. Handle Book Deletion
if (isset($_POST['del'])) {
    auth(['admin','librarian']);
    try {
        $pdo->prepare("DELETE FROM books WHERE id=?")->execute([$_POST['del']]);
        $m = 'Book deleted.';
    } catch (Exception $e) {
        $m = 'Cannot delete: book has transactions. Use Force delete to also remove its history.';
    }
}

if (isset($_POST['force_del'])) {
    auth(['admin','librarian']);
    $bookId = filter_var($_POST['force_del'], FILTER_VALIDATE_INT);
    if ($bookId === false || $bookId < 1) {
        $m = 'Invalid book.';
    } else {
        try {
            $pdo->beginTransaction();
            $bookExists = $pdo->prepare("SELECT id FROM books WHERE id=? FOR UPDATE");
            $bookExists->execute([$bookId]);
            if (!$bookExists->fetch()) {
                $pdo->rollBack();
                $m = 'Book not found.';
            } else {
                $pdo->prepare("DELETE FROM book_requests WHERE book_id=?")->execute([$bookId]);
                $pdo->prepare("DELETE FROM borrowings WHERE book_id=?")->execute([$bookId]);
                $deleteBook = $pdo->prepare("DELETE FROM books WHERE id=?");
                $deleteBook->execute([$bookId]);
                $pdo->commit();
                $m = 'Book and its transaction history deleted.';
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Force book deletion failed for book '.$bookId.': '.$e->getMessage());
            $m = 'Cannot force delete this book because of another database restriction.';
        }
    }
}

// 4. Handle bulk book deletion
if (isset($_POST['bulk_del']) || isset($_POST['force_bulk_del'])) {
    auth(['admin','librarian']);
    $forceDelete = isset($_POST['force_bulk_del']);
    $selectedIds = isset($_POST['delete_ids']) && is_array($_POST['delete_ids']) ? $_POST['delete_ids'] : [];
    $bookIds = [];
    foreach ($selectedIds as $selectedId) {
        $bookId = filter_var($selectedId, FILTER_VALIDATE_INT);
        if ($bookId !== false && $bookId > 0) $bookIds[$bookId] = $bookId;
    }

    if (!$bookIds) {
        $m = 'Select at least one book to delete.';
    } else {
        $deletedCount = 0;
        $skippedCount = 0;
        $bookExists = $pdo->prepare("SELECT id FROM books WHERE id=? FOR UPDATE");
        $deleteBook = $pdo->prepare("DELETE FROM books WHERE id=?");
        foreach ($bookIds as $bookId) {
            try {
                if ($forceDelete) {
                    $pdo->beginTransaction();
                    $bookExists->execute([$bookId]);
                    if (!$bookExists->fetch()) {
                        $pdo->rollBack();
                        $skippedCount++;
                        continue;
                    }
                    $pdo->prepare("DELETE FROM book_requests WHERE book_id=?")->execute([$bookId]);
                    $pdo->prepare("DELETE FROM borrowings WHERE book_id=?")->execute([$bookId]);
                }
                $deleteBook->execute([$bookId]);
                if ($deleteBook->rowCount() === 1) $deletedCount++;
                else $skippedCount++;
                if ($forceDelete) $pdo->commit();
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Bulk book deletion failed for book '.$bookId.': '.$e->getMessage());
                $skippedCount++;
            }
        }
        $m = 'Deleted '.$deletedCount.' book'.($deletedCount===1?'':'s').($forceDelete?' and removed their transaction history.':'.');
        if ($skippedCount) $m .= ' '.$skippedCount.' could not be deleted because they have transaction records or another database restriction.';
    }
}

$categoryFilter = trim($_GET['category'] ?? '');
$categoryOptions = $pdo->query("SELECT DISTINCT NULLIF(TRIM(category),'') AS category FROM books WHERE NULLIF(TRIM(category),'') IS NOT NULL ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
$sql = "SELECT b.id,b.accession_no,b.title,b.author,b.publisher,b.category,b.quantity,
    GREATEST(0,b.available-(SELECT COUNT(*) FROM book_requests r WHERE r.book_id=b.id AND r.status='approved')) AS available
    FROM books b WHERE (b.title LIKE ? OR b.accession_no LIKE ? OR b.author LIKE ?)";
$params = ['%'.($_GET['q']??'').'%', '%'.($_GET['q']??'').'%', '%'.($_GET['q']??'').'%' ];
if ($categoryFilter !== '') {
    if ($categoryFilter === '__uncategorized') {
        $sql .= " AND (b.category IS NULL OR TRIM(b.category)='')";
    } else {
        $sql .= " AND b.category=?";
        $params[] = $categoryFilter;
    }
}
$sql .= " ORDER BY b.title";
$s = $pdo->prepare($sql);
$s->execute($params);
$rows = $s->fetchAll();
if (($_GET['download'] ?? '') === 'books') {
    require_once 'export_helper.php';
    $exportRows = [];
    foreach ($rows as $row) {
        $exportRows[] = [
            $row['accession_no'], $row['title'], $row['author'], $row['publisher'],
            $row['category'], $row['quantity'], $row['available'],
        ];
    }
    export_excel_download('Book_Records',
        ['Accession / Book ID', 'Title', 'Author', 'Publisher', 'Category', 'Total Copies', 'Available'],
        $exportRows);
}

head('Books Catalog');
ui_css();
?>
<div class="pg">

<?php if (!empty($m)) echo '<div class="note">'.ic('info').'<span>'.h($m).'</span></div>'; ?>

<!-- Add Single Book -->
<form method="post" class="card">
  <div class="ph"><span class="pico"><?=ic('book')?></span><div><h3>Add book</h3><p>Add a title to the catalog and generate its QR code.</p></div></div>
  <div class="fgrid">
    <input name="accession_no" placeholder="Accession / Book ID" required>
    <input name="title" placeholder="Title" required>
    <input name="author" placeholder="Author">
    <input name="publisher" placeholder="Publisher">
    <input name="category" placeholder="Category">
    <input name="quantity" type="number" min="1" value="1" title="Quantity">
  </div>
  <div class="fact"><button name="add" value="1"><?=ic('plus')?>Add Book</button></div>
</form>

<!-- Import CSV -->
<form method="post" enctype="multipart/form-data" class="card">
  <div class="ph"><span class="pico"><?=ic('upload')?></span><div><h3>Import from CSV</h3><p>Add many books at once.</p></div></div>
  <div class="importrow">
    <input type="file" name="csv_file" accept=".csv" required>
    <button name="import_csv" value="1"><?=ic('upload')?>Import CSV</button>
  </div>
  <p class="hint">Columns (with header row): accession_no, title, author, publisher, category, quantity. Duplicate accession numbers are skipped.</p>
</form>

<!-- Search & Downloads -->
<form class="bar">
  <div class="sw"><?=ic('search')?><input name="q" placeholder="Search title, author or accession no..." value="<?=h($_GET['q']??'')?>"></div>
  <select name="category" class="category-filter" aria-label="Filter by category" onchange="this.form.submit()">
    <option value="">All categories</option>
    <?php foreach ($categoryOptions as $categoryOption):?>
      <option value="<?=h($categoryOption)?>" <?=($categoryFilter===($categoryOption))?'selected':''?>><?=h($categoryOption)?></option>
    <?php endforeach;?>
    <option value="__uncategorized" <?=($categoryFilter==='__uncategorized')?'selected':''?>>Uncategorized</option>
  </select>
  <button><?=ic('search')?>Search</button>
  <a class="btn ghost" href="?<?=h(http_build_query(['q'=>$_GET['q']??'','category'=>$categoryFilter,'download'=>'books']))?>"><?=ic('download')?>Download Book Records (Excel)</a>
  <button type="button" class="ghost" onclick="downloadQrCodesWord(this)"><?=ic('download')?>Download QR Codes (Word)</button>
  <small class="download-status" role="status" aria-live="polite"></small>
  <span class="badge"><?=count($rows)?> title<?=count($rows)==1?'':'s'?></span>
</form>

<?php if ($canManageBooks):?>
<div class="bulk-actions noprint">
  <label><input type="checkbox" id="select-all-books"> Select all books</label>
  <span id="selected-book-count">0 selected</span>
  <form method="post" id="bulk-delete-form" onsubmit="return confirmSelectedBookDeletion(event)">
    <button class="danger" name="bulk_del" value="1"><?=ic('trash')?>Delete selected</button>
    <button class="danger" name="force_bulk_del" value="1"><?=ic('trash')?>Force delete selected</button>
  </form>
</div>
<?php endif;?>

<div class="card book-table-card">
  <div class="tw">
    <table class="book-table <?=$canManageBooks?'admin':'staff'?>">
      <colgroup>
        <?php if($canManageBooks):?>
          <col style="width:5%"><col style="width:27%"><col style="width:17%"><col style="width:16%"><col style="width:13%"><col style="width:12%"><col style="width:10%">
        <?php else:?>
          <col style="width:34%"><col style="width:22%"><col style="width:18%"><col style="width:14%"><col style="width:12%">
        <?php endif;?>
      </colgroup>
      <thead><tr>
        <?php if($canManageBooks):?><th class="noprint">Select</th><?php endif;?>
        <th>Book title</th><th>Author</th><th>Accession no.</th><th>Category</th><th>Available</th>
        <?php if($canManageBooks):?><th class="noprint">Actions</th><?php endif;?>
      </tr></thead>
      <tbody>
      <?php if(!$rows):?><tr><td colspan="<?=$canManageBooks?'7':'5'?>" class="empty"><b>No books found</b>Try a different search or add a new book above.</td></tr><?php endif;?>
      <?php foreach($rows as $r):
        $pct=$r['quantity']>0?round($r['available']/$r['quantity']*100):0;
        $tone=$pct<=0?'low':($pct<50?'mid':'');
        $bookQrPayload=json_encode([
          (string)$r['title'],
          trim((string)($r['category']??''))
        ],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        if($bookQrPayload===false)throw new RuntimeException('Could not encode book QR data.');
        $bookQrData='BOOK:'.$bookQrPayload;
        $titleLength=function_exists('mb_strlen')?mb_strlen((string)$r['title'],'UTF-8'):strlen((string)$r['title']);
        $titleClass=$titleLength>42?'book-name-xs':($titleLength>33?'book-name-small':($titleLength>25?'book-name-compact':''));
        $authorLength=function_exists('mb_strlen')?mb_strlen((string)$r['author'],'UTF-8'):strlen((string)$r['author']);
        $authorClass=$authorLength>38?'book-name-xs':($authorLength>29?'book-name-small':($authorLength>22?'book-name-compact':''));
      ?>
        <tr class="book-row" data-book-title="<?=h($r['title'])?>" data-book-id="<?=h($r['accession_no'])?>" data-book-author="<?=h($r['author'])?>" data-book-publisher="<?=h($r['publisher'])?>" data-book-category="<?=h($r['category'])?>" data-book-quantity="<?=$r['quantity']?>" data-book-available="<?=$r['available']?>">
          <?php if($canManageBooks):?>
            <td class="noprint"><input class="book-select" type="checkbox" aria-label="Select <?=h($r['title'])?>" name="delete_ids[]" value="<?=$r['id']?>" form="bulk-delete-form"></td>
          <?php endif;?>
          <td>
            <button type="button" class="book-profile-open" aria-haspopup="dialog" aria-controls="book-qr-dialog" aria-label="Show QR code for <?=h($r['title'])?>" data-code="<?=h($bookQrData)?>">
              <span class="book-profile-icon"><?=ic('book')?></span>
              <span class="book-profile-copy"><strong class="<?=$titleClass?>"><?=h($r['title'])?></strong><small><?=h($r['accession_no'])?></small></span>
            </button>
            <div class="qr book-export-qr" data-code="<?=h($bookQrData)?>" aria-hidden="true"></div>
          </td>
          <td><span class="book-cell-copy <?=$authorClass?>"><?=h($r['author'])?:'—'?></span></td>
          <td><span class="book-cell-copy book-accession"><?=h($r['accession_no'])?></span></td>
          <td><span class="book-cell-copy"><?=h($r['category'])?:'—'?></span></td>
          <td>
            <span class="book-stock"><?=$r['available']?> / <?=$r['quantity']?></span>
            <div class="meter <?=$tone?> book-meter"><i style="width:<?=$pct?>%"></i></div>
          </td>
          <?php if($canManageBooks):?>
            <td class="book-actions noprint">
              <button type="button" class="ghost sm book-edit-open" data-book-id="<?=$r['id']?>" data-accession="<?=h($r['accession_no'])?>" data-title="<?=h($r['title'])?>" data-author="<?=h($r['author'])?>" data-publisher="<?=h($r['publisher'])?>" data-category="<?=h($r['category'])?>" data-quantity="<?=$r['quantity']?>" aria-haspopup="dialog" aria-controls="book-edit-dialog">
                <?=ic('edit')?>Edit
              </button>
              <form method="post" onsubmit="return confirm('Delete this book?')">
                <button class="danger sm" name="del" value="<?=$r['id']?>"><?=ic('trash')?>Delete</button>
              </form>
              <form method="post" onsubmit="return confirm('Force delete this book and permanently remove its borrow and request history?')">
                <button class="danger sm" name="force_del" value="<?=$r['id']?>"><?=ic('trash')?>Force delete</button>
              </form>
            </td>
          <?php endif;?>
        </tr>
      <?php endforeach;?>
      </tbody>
    </table>
  </div>
</div>

<dialog class="book-qr-dialog" id="book-qr-dialog" aria-labelledby="book-qr-title">
  <button type="button" class="ghost book-qr-close" aria-label="Close QR code dialog">Close</button>
  <h2 id="book-qr-title"></h2>
  <p id="book-qr-id"></p>
  <div class="qr book-qr-code"></div>
  <p id="book-qr-author"></p>
  <details class="book-view">
    <summary>Book details</summary>
    <dl>
      <div><dt>Publisher</dt><dd id="book-qr-publisher"></dd></div>
      <div><dt>Category</dt><dd id="book-qr-category"></dd></div>
      <div><dt>Copies</dt><dd id="book-qr-copies"></dd></div>
    </dl>
  </details>
</dialog>

<dialog class="book-edit-dialog" id="book-edit-dialog" aria-labelledby="book-edit-title">
  <form method="post" class="book-edit-form">
    <input type="hidden" name="edit_book" id="edit-book-id">
    <div class="ph"><span class="pico"><?=ic('edit')?></span><div><h3 id="book-edit-title">Edit book</h3><p>Update the catalog and stack information.</p></div></div>
    <div class="fgrid">
      <input name="accession_no" id="edit-accession" placeholder="Accession / Book ID" required>
      <input name="title" id="edit-title" placeholder="Title" required>
      <input name="author" id="edit-author" placeholder="Author">
      <input name="publisher" id="edit-publisher" placeholder="Publisher">
      <input name="category" id="edit-category" placeholder="Category">
      <input name="quantity" id="edit-quantity" type="number" min="1" value="1" title="Quantity">
    </div>
    <div class="fact">
      <button type="button" class="ghost" id="book-edit-close">Cancel</button>
      <button type="submit"><?=ic('edit')?>Save Changes</button>
    </div>
  </form>
</dialog>

</div>
<style>
.pg .bulk-actions{display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding:12px 16px;border:1px solid var(--line);border-radius:14px;background:var(--card)}
.pg .bulk-actions>label{display:flex;align-items:center;gap:8px;font-weight:700}
.pg .bulk-actions input[type=checkbox]{width:18px;height:18px;min-width:18px;min-height:18px;padding:0;margin:0;box-sizing:border-box;accent-color:var(--g)}
.pg .bulk-actions form{display:flex;flex:0 0 auto;width:auto;margin-left:auto}
.pg .bulk-actions button{width:auto;min-width:0;margin:0;background:var(--redbg);color:var(--red);box-shadow:none}
.pg .bulk-actions button:hover{background:#fbd3cf}
.pg #selected-book-count{color:var(--mute);font-size:13px}
.pg .bar{align-items:center}
.pg .bar .category-filter{flex:0 1 180px;width:180px;max-width:180px}
.pg .bar>button,.pg .bar>.btn{flex:0 0 auto;width:auto;white-space:nowrap}
.pg .bar .download-status:empty{display:none}
.pg .book-table-card{padding:0;overflow:hidden}
.pg .book-table-card .tw{max-width:100%;overflow-x:auto}
.pg .book-table{table-layout:fixed;margin:0;border:0;border-radius:0}
.pg .book-table.admin{min-width:1100px}
.pg .book-table.staff{min-width:900px}
.pg .book-table th{white-space:nowrap}
.pg .book-table th,.pg .book-table td{overflow-wrap:anywhere}
.pg .book-table tbody .book-row{height:100px}
.pg .book-table tbody .book-row td{vertical-align:middle;background:var(--card)}
.pg .book-table tbody .book-row:hover td{background:var(--leaf)}
.pg .book-select{width:18px;height:18px;min-width:18px;min-height:18px;padding:0;margin:0;box-sizing:border-box;accent-color:var(--g)}
.pg .book-profile-open{display:flex!important;align-items:center;gap:10px;width:100%;height:54px;min-width:0;margin:0;padding:4px 0;box-sizing:border-box;border:0!important;background:transparent!important;color:var(--ink)!important;box-shadow:none!important;text-align:left;appearance:none}
.pg .book-profile-open:hover{background:transparent!important;box-shadow:none!important;color:var(--g)!important}
.pg .book-profile-icon{display:grid;place-items:center;width:42px;height:42px;flex:none;border-radius:13px;background:var(--leaf);color:var(--g)}
.pg .book-profile-icon .ic{width:21px;height:21px}
.pg .book-profile-copy{display:grid;gap:3px;min-width:0;flex:1}
.pg .book-profile-copy strong{display:block;overflow:hidden;font-size:14px;line-height:1.2;text-overflow:ellipsis;white-space:nowrap}
.pg .book-profile-copy strong.book-name-compact{font-size:12px}
.pg .book-profile-copy strong.book-name-small{font-size:11px}
.pg .book-profile-copy strong.book-name-xs{font-size:10px}
.pg .book-profile-copy small{overflow:hidden;color:var(--mute);font-size:12px;text-overflow:ellipsis;white-space:nowrap}
.pg .book-export-qr{position:absolute;left:-10000px;top:0}
.pg .book-cell-copy{display:-webkit-box;overflow:hidden;-webkit-box-orient:vertical;-webkit-line-clamp:2;line-height:1.35}
.pg .book-cell-copy.book-name-compact{font-size:12px}
.pg .book-cell-copy.book-name-small{font-size:11px}
.pg .book-cell-copy.book-name-xs{font-size:10px}
.pg .book-accession{white-space:nowrap}
.pg .book-stock{font-size:13px;font-weight:700;white-space:nowrap}
.pg .book-meter{min-width:48px;height:5px;margin-top:6px}
.pg .book-actions form{margin:0}
.pg .book-actions form+form{margin-top:4px}
.pg .book-actions .sm{display:flex;align-items:center;justify-content:center;gap:4px;width:100%;min-height:32px;margin:0;padding:0 5px;font-size:11px;line-height:1;white-space:nowrap}
.pg .book-actions .ic{width:14px;height:14px;flex:none}
.pg .book-qr-dialog{width:min(92vw,400px);padding:24px;text-align:center;border:1px solid var(--line);border-radius:20px;background:var(--card);color:var(--ink);box-shadow:0 24px 70px #0004}
.pg .book-qr-dialog::backdrop{background:#10201899;backdrop-filter:blur(3px)}
.pg .book-qr-dialog h2{margin:8px 0 4px;font-size:20px;overflow-wrap:anywhere}
.pg .book-qr-dialog p{margin:0 0 12px;color:var(--mute);font-weight:600;overflow-wrap:anywhere}
.pg .book-qr-dialog .book-qr-code{display:table;margin:0 auto 12px;border:1px solid var(--line);border-radius:12px}
.pg .book-qr-dialog .book-qr-code img,.pg .book-qr-dialog .book-qr-code canvas{display:block;width:220px!important;height:220px!important}
.pg .book-qr-close{display:block;margin-left:auto}
.pg .book-view{width:100%;margin-top:12px;padding-top:12px;border-top:1px solid var(--line);text-align:left}
.pg .book-view summary{cursor:pointer;color:var(--g);font-size:13px;font-weight:800}
.pg .book-view dl{display:grid;gap:8px;margin:12px 0 2px;text-align:left}
.pg .book-view dl>div{display:grid;grid-template-columns:94px minmax(0,1fr);gap:8px}
.pg .book-view dt{color:var(--mute);font-size:12px;font-weight:700}
.pg .book-view dd{margin:0;color:var(--ink);font-size:13px;overflow-wrap:anywhere}
.pg .book-edit-dialog{width:min(92vw,620px);padding:24px;border:1px solid var(--line);border-radius:20px;background:var(--card);color:var(--ink);box-shadow:0 24px 70px #0004}
.pg .book-edit-dialog::backdrop{background:#10201899;backdrop-filter:blur(3px)}
.pg .book-edit-dialog .book-edit-form{margin:0}
.pg .book-edit-dialog .fact{display:flex;justify-content:flex-end}
.pg .book-edit-dialog .fact button{width:auto}
.pg .book-edit-dialog .book-actions .sm{margin-top:0}
.pg .book-actions .book-edit-open{display:flex;align-items:center;justify-content:center;gap:4px;width:100%;min-height:32px;margin:0 0 4px;padding:0 5px;background:var(--leaf);color:var(--g);font-size:11px;line-height:1;white-space:nowrap}
[data-theme="dark"] .pg .book-edit-dialog{background:var(--card);color:var(--ink)}
[data-theme="dark"] .pg .book-view{border-color:var(--line)}
@media(max-width:800px){
  .pg .bar .category-filter{flex:1 1 100%;width:100%;max-width:none}
  .pg .bar>button,.pg .bar>.btn{flex:1 1 100%;width:100%}
  .pg .book-table-card{overflow-x:auto}
  .pg .book-profile-open{min-width:210px}
  .pg .bulk-actions form{width:100%;margin-left:0}
  .pg .bulk-actions button{width:100%}
}
</style>
<?php
foot('<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script><script>
renderQR();
var bookChecks=document.querySelectorAll(".book-select");
var selectAllBooks=document.getElementById("select-all-books");
var selectedBookCount=document.getElementById("selected-book-count");
function updateSelectedBookCount(){
  var selected=document.querySelectorAll(".book-select:checked").length;
  if(selectedBookCount)selectedBookCount.textContent=selected+" selected";
  if(selectAllBooks)selectAllBooks.checked=bookChecks.length>0&&selected===bookChecks.length;
}
if(selectAllBooks)selectAllBooks.addEventListener("change",function(){
  bookChecks.forEach(function(box){box.checked=selectAllBooks.checked});
  updateSelectedBookCount();
});
bookChecks.forEach(function(box){box.addEventListener("change",updateSelectedBookCount)});
var bookQrDialog=document.getElementById("book-qr-dialog");
var bookQrCode=bookQrDialog&&bookQrDialog.querySelector(".book-qr-code");
document.querySelectorAll(".book-profile-open").forEach(function(button){
  button.addEventListener("click",function(){
    if(!bookQrDialog||!bookQrCode)return;
    var row=button.closest(".book-row");
    document.getElementById("book-qr-title").textContent=row.dataset.bookTitle;
    document.getElementById("book-qr-id").textContent="Accession ID: "+row.dataset.bookId;
    document.getElementById("book-qr-author").textContent=row.dataset.bookAuthor||"Author not specified";
    document.getElementById("book-qr-publisher").textContent=row.dataset.bookPublisher||"Not specified";
    document.getElementById("book-qr-category").textContent=row.dataset.bookCategory||"Not specified";
    document.getElementById("book-qr-copies").textContent=row.dataset.bookQuantity+" total, "+row.dataset.bookAvailable+" available";
    bookQrCode.innerHTML="";
    bookQrCode.dataset.code=button.dataset.code;
    bookQrCode.dataset.qrRendered="true";
    bookQrDialog.showModal();
    new QRCode(bookQrCode,{text:button.dataset.code,width:220,height:220,correctLevel:QRCode.CorrectLevel.M});
  });
});
if(bookQrDialog){
  bookQrDialog.querySelector(".book-qr-close").addEventListener("click",function(){bookQrDialog.close()});
  bookQrDialog.addEventListener("click",function(event){if(event.target===bookQrDialog)bookQrDialog.close()});
}
var bookEditDialog=document.getElementById("book-edit-dialog");
document.querySelectorAll(".book-edit-open").forEach(function(button){
  button.addEventListener("click",function(){
    if(!bookEditDialog)return;
    document.getElementById("edit-book-id").value=button.dataset.bookId;
    document.getElementById("edit-accession").value=button.dataset.accession;
    document.getElementById("edit-title").value=button.dataset.title;
    document.getElementById("edit-author").value=button.dataset.author;
    document.getElementById("edit-publisher").value=button.dataset.publisher;
    document.getElementById("edit-category").value=button.dataset.category;
    document.getElementById("edit-quantity").value=button.dataset.quantity;
    bookEditDialog.showModal();
  });
});
if(bookEditDialog){
  document.getElementById("book-edit-close").addEventListener("click",function(){bookEditDialog.close()});
  bookEditDialog.addEventListener("click",function(event){if(event.target===bookEditDialog)bookEditDialog.close()});
}
function confirmSelectedBookDeletion(event){
  var selected=document.querySelectorAll(".book-select:checked").length;
  if(!selected){alert("Select at least one book first.");return false}
  var force=event.submitter&&event.submitter.name==="force_bulk_del";
  return confirm(force
    ?"Force delete "+selected+" selected book"+(selected===1?"":"s")+" and permanently remove their borrow and request history?"
    :"Delete "+selected+" selected book"+(selected===1?"":"s")+"? Books with transaction records require Force delete.");
}
</script>');