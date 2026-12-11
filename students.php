    <?php require 'config.php';require 'Ui2026.PHP';auth();
    $canManageStudents=in_array($_SESSION['u']['role'],['admin','librarian'],true);
    ensure_student_account_status_schema($pdo);
      ensure_user_email_schema($pdo);
      ensure_book_request_schema($pdo);
      photo_col($pdo);

      function student_delete_record($pdo,$studentId,$force){
        $pdo->beginTransaction();
        try{
          $studentQuery=$pdo->prepare("SELECT photo FROM students WHERE id=? FOR UPDATE");
          $studentQuery->execute([$studentId]);
          $student=$studentQuery->fetch();
          if(!$student){
            $pdo->commit();
            return false;
          }
          $photo=$student['photo'];

          if($force){
            $activeLoans=$pdo->prepare("SELECT book_id FROM borrowings WHERE student_id=? AND returned_at IS NULL FOR UPDATE");
            $activeLoans->execute([$studentId]);
            $loanCounts=[];
            foreach($activeLoans->fetchAll(PDO::FETCH_COLUMN) as $bookId){
              $bookId=(int)$bookId;
              $loanCounts[$bookId]=($loanCounts[$bookId]??0)+1;
            }
            $restoreBook=$pdo->prepare("UPDATE books SET available=LEAST(quantity,available+?) WHERE id=?");
            foreach($loanCounts as $bookId=>$loanCount)$restoreBook->execute([$loanCount,$bookId]);

            $pdo->prepare("DELETE FROM borrowings WHERE student_id=?")->execute([$studentId]);
            $pdo->prepare("DELETE FROM attendance WHERE student_id=?")->execute([$studentId]);
            $pdo->prepare("DELETE FROM book_requests WHERE student_id=?")->execute([$studentId]);
          }

          $resetTable=$pdo->query("SHOW TABLES LIKE 'password_reset_codes'");
          if($resetTable&&$resetTable->fetchColumn()){
            $pdo->prepare("DELETE FROM password_reset_codes WHERE user_id IN (SELECT id FROM users WHERE student_id=?)")
              ->execute([$studentId]);
          }
          $lockTable=$pdo->query("SHOW TABLES LIKE 'student_login_locks'");
          if($lockTable&&$lockTable->fetchColumn()){
            $pdo->prepare("DELETE FROM student_login_locks WHERE student_id=?")->execute([$studentId]);
          }
          $pdo->prepare("DELETE FROM users WHERE student_id=?")->execute([$studentId]);
          $deleteStudent=$pdo->prepare("DELETE FROM students WHERE id=?");
          $deleteStudent->execute([$studentId]);
          if($deleteStudent->rowCount()!==1)throw new RuntimeException('Student was not deleted.');

          $pdo->commit();
          if($photo)photo_delete_file($photo);
          return true;
        }catch(Exception $e){
          if($pdo->inTransaction())$pdo->rollBack();
          throw $e;
        }
      }

    if(isset($_POST['del'])||isset($_POST['force_del'])){
      auth(['admin','librarian']);
      $forceDelete=isset($_POST['force_del']);
      $studentId=filter_var($forceDelete?$_POST['force_del']:$_POST['del'],FILTER_VALIDATE_INT);
      if($studentId===false||$studentId<1){$m='Invalid student.';}
      else try{
        if(student_delete_record($pdo,$studentId,$forceDelete)){
          $m=$forceDelete?'Student and their history deleted.':'Student deleted.';
        }else{$m='Student not found.';}
      }catch(Exception $e){
        error_log('Student deletion failed for student '.$studentId.': '.$e->getMessage());
        $m=$forceDelete
          ?'Cannot force delete this student because of another database restriction.'
          :'Cannot delete: student has records. Use Force delete to remove the student and their history.';
      }
    }
    if(isset($_POST['toggle_account'])){
      auth(['admin','librarian']);
      $studentId=filter_var($_POST['toggle_account'],FILTER_VALIDATE_INT);
      $active=isset($_POST['activate_account'])?1:0;
      if($studentId===false||$studentId<1){$m='Invalid student account.';}
      else{
        $account=$pdo->prepare("SELECT id FROM students WHERE id=?");$account->execute([$studentId]);
        if(!$account->fetch()){$m='Student not found.';}
        else{
          $pdo->prepare("UPDATE students SET account_active=? WHERE id=?")->execute([$active,$studentId]);
          $m=$active?'Student account activated.':'Student account deactivated.';
        }
      }
    }

    if(isset($_POST['bulk_del'])||isset($_POST['force_bulk_del'])){
      auth(['admin','librarian']);
      $forceDelete=isset($_POST['force_bulk_del']);
      $selectedIds=isset($_POST['delete_ids'])&&is_array($_POST['delete_ids'])?$_POST['delete_ids']:[];
      $studentIds=[];
      foreach($selectedIds as $selectedId){
        $studentId=filter_var($selectedId,FILTER_VALIDATE_INT);
        if($studentId!==false&&$studentId>0)$studentIds[$studentId]=$studentId;
      }
      if(!$studentIds){$m='Select at least one student to delete.';}
      else{
        $deletedCount=0;$skippedCount=0;
        foreach($studentIds as $studentId){
          try{
            if(student_delete_record($pdo,$studentId,$forceDelete))$deletedCount++;
            else $skippedCount++;
          }catch(Exception $e){
            error_log('Bulk student deletion failed for student '.$studentId.': '.$e->getMessage());
            $skippedCount++;
          }
        }
        $m='Deleted '.$deletedCount.' student'.($deletedCount===1?'':'s').($forceDelete?' and removed their history.':'.');
        if($skippedCount)$m.=' '.$skippedCount.' could not be deleted because of linked records or another database restriction.';
      }
    }
    if(isset($_POST['rmphoto'])){auth(['admin','librarian']);photo_remove($pdo,(int)$_POST['rmphoto']);$m='Photo removed.';}
    $sections=$pdo->query("SELECT DISTINCT section FROM students WHERE section IS NOT NULL AND TRIM(section)<>'' ORDER BY section")->fetchAll(PDO::FETCH_COLUMN);
    $q=is_string($_GET['q']??null)?trim($_GET['q']):'';
    $section=is_string($_GET['section']??null)?$_GET['section']:'';
    if(!in_array($section,$sections,true))$section='';
    $where=[];$params=[];
    if($q!==''){$where[]='(name LIKE ? OR student_no LIKE ?)';$like='%'.$q.'%';$params[]=$like;$params[]=$like;}
    if($section!==''){$where[]='section = ?';$params[]=$section;}
    $sql='SELECT * FROM students'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY name';
    $s=$pdo->prepare($sql);$s->execute($params);$rows=$s->fetchAll();

    head('Students');ui_css();?>
    <div class="pg">

    <?php if(!empty($m))echo '<div class="note">'.ic('info').'<span>'.h($m).'</span></div>';?>

    <form class="bar">
      <div class="sw"><?=ic('search')?><input name="q" placeholder="Search name or Student ID..." value="<?=h($q)?>"></div>
      <label class="section-filter"><span>Section</span><select name="section" aria-label="Filter students by section" onchange="this.form.submit()">
        <option value="">All sections</option>
        <?php foreach($sections as $sectionOption):?><option value="<?=h($sectionOption)?>" <?=$section===$sectionOption?'selected':''?>><?=h($sectionOption)?></option><?php endforeach;?>
      </select></label>
      <button><?=ic('search')?>Search</button>
      <button type="button" class="ghost" onclick="downloadQrCodesWord(this)"><?=ic('download')?>Download QR Codes (Word)</button>
      <small class="download-status" role="status" aria-live="polite"></small>
      <span class="badge"><?=count($rows)?> student<?=count($rows)==1?'':'s'?><?=($section!=='')?' in '.h($section):''?></span>
    </form>

    <?php if($canManageStudents):?>
    <div class="bulk-actions noprint">
      <label><input type="checkbox" id="select-all-students"> Select all students</label>
      <span id="selected-student-count">0 selected</span>
      <form method="post" id="bulk-delete-students-form" onsubmit="return confirmSelectedStudentDeletion(event)">
        <button class="danger" name="bulk_del" value="1"><?=ic('trash')?>Delete selected</button>
        <button class="danger" name="force_bulk_del" value="1"><?=ic('trash')?>Force delete selected</button>
      </form>
    </div>
    <?php endif;?>

    <div class="card student-table-card">
      <div class="tw">
        <table class="student-table <?=$canManageStudents?'admin':'staff'?>">
          <colgroup>
            <?php if($canManageStudents):?>
              <col style="width:5%"><col style="width:25%"><col style="width:20%"><col style="width:13%"><col style="width:10%"><col style="width:27%">
            <?php else:?>
              <col style="width:40%"><col style="width:32%"><col style="width:28%">
            <?php endif;?>
          </colgroup>
          <thead><tr>
            <?php if($canManageStudents):?><th class="noprint">Select</th><?php endif;?>
            <th>Student profile</th><th>Grade / Strand</th><th>Section</th>
            <?php if($canManageStudents):?><th>Account</th><th class="noprint">Actions</th><?php endif;?>
          </tr></thead>
          <tbody>
          <?php if(!$rows):?><tr><td colspan="<?=$canManageStudents?'6':'3'?>" class="empty"><b>No students found</b>Try another name, Student ID, or section filter.</td></tr><?php endif;?>
          <?php foreach($rows as $r):?>
            <?php
            $studentNameLength=function_exists('mb_strlen')?mb_strlen((string)$r['name'],'UTF-8'):strlen((string)$r['name']);
            $studentNameClass=$studentNameLength>42?'student-name-xs':($studentNameLength>33?'student-name-small':($studentNameLength>25?'student-name-compact':''));
            ?>
            <tr class="student-row" data-profile-id="<?=$r['id']?>" data-student-name="<?=h($r['name'])?>" data-student-id="<?=h($r['student_no'])?>">
        <?php if($canManageStudents):?>
          <td class="noprint"><input class="student-select" type="checkbox" aria-label="Select <?=h($r['name'])?>" name="delete_ids[]" value="<?=$r['id']?>" form="bulk-delete-students-form"></td>
        <?php endif;?>
        <td>
          <button type="button" class="student-profile-open" aria-haspopup="dialog" aria-controls="student-qr-dialog" aria-label="Show QR code for <?=h($r['name'])?>" data-code="<?=h('STU:'.$r['student_no'].'|NAME:'.$r['name'])?>">
            <?=avatar($r)?>
            <span><strong class="<?=$studentNameClass?>"><?=h($r['name'])?></strong><small><?=h($r['student_no'])?></small></span>
          </button>
          <div class="qr student-export-qr" data-code="<?=h('STU:'.$r['student_no'].'|NAME:'.$r['name'])?>" aria-hidden="true"></div>
        </td>
        <td><span class="student-cell-copy"><?=($r['grade']!==''?'Grade '.h($r['grade']):'—')?><?=($r['strand']!=='')?' · '.h($r['strand']):''?></span></td>
        <td><span class="student-cell-copy"><?=h($r['section'])?:'—'?></span></td>
        <?php if($canManageStudents):?>
          <td><span class="account-status <?=$r['account_active']?'active':'inactive'?>"><?=$r['account_active']?'Active':'Deactivated'?></span></td>
          <td class="student-actions noprint">
            <div class="student-action-grid">
              <a class="ghost sm" href="Student_view.php?id=<?=$r['id']?>"><?=ic('user')?>View / Edit</a>
              <form method="post" onsubmit="return confirm('<?=$r['account_active']?'Deactivate':'Activate'?> this student account?')">
                <input type="hidden" name="toggle_account" value="<?=$r['id']?>">
                <?php if($r['account_active']):?>
                  <button class="ghost sm" name="deactivate_account" value="1">Deactivate</button>
                <?php else:?>
                  <button class="ghost sm" name="activate_account" value="1">Activate</button>
                <?php endif;?>
              </form>
              <?php if(!empty($r['photo'])):?>
                <form method="post" onsubmit="return confirm('Remove this student photo?')"><button class="ghost sm" name="rmphoto" value="<?=$r['id']?>"><?=ic('camera')?>Remove photo</button></form>
              <?php else:?>
                <span class="student-action-placeholder" aria-hidden="true"></span>
              <?php endif;?>
              <form method="post" onsubmit="return confirm('Delete this student?')"><button class="danger sm" name="del" value="<?=$r['id']?>"><?=ic('trash')?>Delete</button></form>
              <form method="post" onsubmit="return confirm('Force delete this student and permanently remove their borrow, attendance, and request history?')"><button class="danger sm" name="force_del" value="<?=$r['id']?>"><?=ic('trash')?>Force delete</button></form>
            </div>
          </td>
        <?php endif;?>
            </tr>
          <?php endforeach;?>
          </tbody>
        </table>
      </div>
    </div>

    <dialog class="student-qr-dialog" id="student-qr-dialog" aria-labelledby="student-qr-name">
      <button type="button" class="ghost student-qr-close" aria-label="Close QR code dialog">Close</button>
      <h2 id="student-qr-name"></h2>
      <p id="student-qr-id"></p>
      <div class="qr student-qr-code"></div>
      <a class="ghost student-qr-profile" href="#"><?=ic('user')?><?=$canManageStudents?'View / Edit profile':'View profile'?></a>
    </dialog>

    </div>
    <style>
    .pg .bulk-actions{display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding:12px 16px;border:1px solid var(--line);border-radius:14px;background:var(--card)}
    .pg .bulk-actions>label{display:flex;align-items:center;gap:8px;font-weight:700}
    .pg .bulk-actions input[type=checkbox]{width:18px;height:18px;min-width:18px;min-height:18px;padding:0;margin:0;box-sizing:border-box;accent-color:var(--g)}
    .pg .bulk-actions form{display:flex;flex:0 0 auto;width:auto;margin-left:auto}
    .pg .bulk-actions button{width:auto;min-width:0;margin:0;background:var(--redbg);color:var(--red);box-shadow:none}
    .pg .bulk-actions button:hover{background:#fbd3cf}
    .pg #selected-student-count{color:var(--mute);font-size:13px}
    .pg .student-table-card{padding:0;overflow:hidden}
    .pg .student-table-card .tw{max-width:100%;overflow-x:auto}
    .pg .student-table{table-layout:fixed;margin:0;border:0;border-radius:0}
    .pg .student-table.admin{min-width:980px}
    .pg .student-table.staff{min-width:760px}
    .pg .student-table th{white-space:nowrap}
    .pg .student-table th,.pg .student-table td{overflow-wrap:anywhere}
    .pg .student-table tbody .student-row{height:100px}
    .pg .student-table tbody .student-row td{vertical-align:middle;background:var(--card)}
    .pg .student-table tbody .student-row:hover td{background:var(--leaf)}
    .pg .student-cell-copy{display:-webkit-bLox;overflow:hidden;-webkit-box-orient:vertical;-webkit-line-clamp:2;line-height:1.35}
    .pg .student-select{width:18px;height:18px;min-width:18px;min-height:18px;padding:0;margin:0;box-sizing:border-box;accent-color:var(--g)}
    .pg .student-profile-open{display:flex;align-items:center;gap:10px;width:100%;height:54px;min-width:0;margin:0;padding:4px 0;box-sizing:border-box;background:none;color:var(--ink);box-shadow:none;text-align:left}
    .pg .student-profile-open:hover{background:none;box-shadow:none;color:var(--g)}
    .pg .student-profile-open .pav{width:42px;height:42px;flex:none}
    .pg .student-profile-open span:last-child{display:grid;gap:3px;min-width:0;flex:1}
    .pg .student-profile-open strong{display:block;overflow:hidden;font-size:14px;line-height:1.2;text-overflow:ellipsis;white-space:nowrap}
    .pg .student-profile-open strong.student-name-compact{font-size:12px}
    .pg .student-profile-open strong.student-name-small{font-size:11px}
    .pg .student-profile-open strong.student-name-xs{font-size:10px}
    .pg .student-profile-open small{overflow:hidden;color:var(--mute);font-size:12px;text-overflow:ellipsis;white-space:nowrap}
    .pg .student-export-qr{position:absolute;left:-10000px;top:0}
    .pg .student-actions{min-width:0}
    .pg .student-action-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-items:center;gap:6px}
    .pg .student-action-grid>a,.pg .student-action-grid>form{width:100%;min-width:0;margin:0}
    .pg .student-action-placeholder{min-height:32px}
    .pg .student-actions .sm{display:flex;align-items:center;justify-content:center;gap:4px;width:100%;min-height:32px;margin:0;padding:0 5px;font-size:11px;line-height:1;white-space:nowrap}
    .pg .student-actions .ic{width:14px;height:14px;flex:none}
    .pg .account-status{padding:4px 9px;border-radius:999px;font-size:11px;font-weight:700}
    .pg .account-status.active{background:#d1fae5;color:#065f46}
    .pg .account-status.inactive{background:#ffe4e6;color:#be123c}
    .pg .student-qr-dialog{width:min(92vw,430px);padding:24px;text-align:center;border:1px solid var(--line);border-radius:20px;background:var(--card);color:var(--ink);box-shadow:0 24px 70px #0004}
    .pg .student-qr-dialog::backdrop{background:#10201899;backdrop-filter:blur(3px)}
    .pg .student-qr-dialog h2{margin:8px 0 4px;font-size:21px}
    .pg .student-qr-dialog p{margin:0 0 18px;color:var(--mute);font-weight:600}
    .pg .student-qr-dialog .student-qr-code{display:table;margin:0 auto 18px;padding:10px;border:1px solid var(--line);border-radius:12px}
    .pg .student-qr-dialog .student-qr-code img,.pg .student-qr-dialog .student-qr-code canvas{display:block;width:190px!important;height:190px!important}
    .pg .student-qr-close{display:block;margin-left:auto}
    .pg .student-qr-profile{display:inline-flex}
    </style>
    <?php foot('<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script><script>
    renderQR();
    var studentChecks=document.querySelectorAll(".student-select");
    var selectAllStudents=document.getElementById("select-all-students");
    var selectedStudentCount=document.getElementById("selected-student-count");
    function updateSelectedStudentCount(){
      var selected=document.querySelectorAll(".student-select:checked").length;
      if(selectedStudentCount)selectedStudentCount.textContent=selected+" selected";
      if(selectAllStudents)selectAllStudents.checked=studentChecks.length>0&&selected===studentChecks.length;
    }
    if(selectAllStudents)selectAllStudents.addEventListener("change",function(){
      studentChecks.forEach(function(box){box.checked=selectAllStudents.checked});
      updateSelectedStudentCount();
    });
    studentChecks.forEach(function(box){box.addEventListener("change",updateSelectedStudentCount)});
    var qrDialog=document.getElementById("student-qr-dialog");
    var qrDialogCode=qrDialog&&qrDialog.querySelector(".student-qr-code");
    document.querySelectorAll(".student-profile-open").forEach(function(button){
      button.addEventListener("click",function(){
        if(!qrDialog||!qrDialogCode)return;
        var row=button.closest(".student-row");
        document.getElementById("student-qr-name").textContent=row.dataset.studentName;
        document.getElementById("student-qr-id").textContent=row.dataset.studentId;
        document.querySelector(".student-qr-profile").href="Student_view.php?id="+row.dataset.profileId;
        qrDialogCode.innerHTML="";
        qrDialogCode.dataset.code=button.dataset.code;
        qrDialogCode.dataset.qrRendered="true";
        qrDialog.showModal();
        new QRCode(qrDialogCode,{text:button.dataset.code,width:190,height:190});
      });
    });
    if(qrDialog){
      qrDialog.querySelector(".student-qr-close").addEventListener("click",function(){qrDialog.close()});
      qrDialog.addEventListener("click",function(event){if(event.target===qrDialog)qrDialog.close()});
    }
    function confirmSelectedStudentDeletion(event){
      var selected=document.querySelectorAll(".student-select:checked").length;
      if(!selected){alert("Select at least one student first.");return false}
      var force=event.submitter&&event.submitter.name==="force_bulk_del";
      return confirm(force
        ?"Force delete "+selected+" selected student"+(selected===1?"":"s")+" and permanently remove their borrow, attendance, and request history?"
        :"Delete "+selected+" selected student"+(selected===1?"":"s")+"? Students with linked records require Force delete.");
    }
    </script>');