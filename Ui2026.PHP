<?php
/* Shared 2026 UI kit: icons + styles for inner pages.
   Usage: require 'Ui2026.PHP' (after config.php), then call ui_css() right after head(...). */

function ic($k){
    static $p = [
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'upload'   => '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
        'download' => '<path d="M12 4v12M7 11l5 5 5-5M4 20h16"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'print'    => '<path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2"/><path d="M6 14h12v7H6z"/>',
        'scan'     => '<path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M4 12h16"/>',
        'camera'   => '<path d="M4 8h3l2-3h6l2 3h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13.5" r="3.5"/>',
        'trash'    => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'edit'     => '<path d="m4 20 4.2-1 10.4-10.4a2 2 0 0 0-2.8-2.8L5.4 16.2Z"/><path d="m14.5 7.1 2.4 2.4"/>',
        'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'dashboard'=> '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>',
        'id-card'  => '<rect x="3" y="5" width="18" height="15" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 17a3 3 0 0 1 6 0m3-6h3m-3 4h3M9 5V3h6v2"/>',
        'books'    => '<path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H10v17H5.5A1.5 1.5 0 0 1 4 18.5zM10 5h4.5A1.5 1.5 0 0 1 16 6.5v13a1.5 1.5 0 0 1-1.5 1.5H10m6-14h2.5A1.5 1.5 0 0 1 20 8.5v10a1.5 1.5 0 0 1-1.5 1.5H16"/>',
        'user-circle'=>'<circle cx="12" cy="12" r="9"/><circle cx="12" cy="9" r="3"/><path d="M6.5 19a5.5 5.5 0 0 1 11 0"/>',
        'send'     => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
        'clipboard-list'=>'<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5V3h6v1.5M9 10h6m-6 4h6m-6 4h3"/>',
        'history'  => '<path d="M3 12a9 9 0 1 0 2.64-6.36L3 8"/><path d="M3 3v5h5m4-1v5l3 2"/>',
        'settings' => '<path d="M9.6 2h4.8l.7 3.1a7.4 7.4 0 0 1 1.8 1l2.9-1.2 2.4 4.2-2.3 2.1v2l2.3 2.1-2.4 4.2-2.9-1.2a7.4 7.4 0 0 1-1.8 1l-.7 3.1H9.6l-.7-3.1a7.4 7.4 0 0 1-1.8-1l-2.9 1.2-2.4-4.2 2.3-2.1v-2L1.8 9.1l2.4-4.2 2.9 1.2a7.4 7.4 0 0 1 1.8-1L9.6 2Z"/><circle cx="12" cy="12" r="3.2"/>',
        'book'     => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2V5Z"/><path d="M19 19v2H6"/>',
        'file'     => '<path d="M14 3H7a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1V7l-4-4Z"/><path d="M14 3v4h4"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'return'   => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>',
    ];
    return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$k] ?? '') . '</svg>';
}

/* ---------- Admin settings (key/value table) ---------- */
function settings_init($pdo){
    static $d=false; if($d) return; $d=true;
    try{ $pdo->exec("CREATE TABLE IF NOT EXISTS settings (k VARCHAR(64) NOT NULL PRIMARY KEY, v TEXT NULL)"); }catch(Exception $e){}
}
function setting($pdo,$k,$def=''){
    static $c=null;
    if($c===null){ $c=[]; settings_init($pdo); try{ foreach($pdo->query("SELECT k,v FROM settings") as $r) $c[$r['k']]=$r['v']; }catch(Exception $e){} }
    return (isset($c[$k])&&$c[$k]!=='') ? $c[$k] : $def;
}
function setting_set($pdo,$k,$v){
    settings_init($pdo);
    $pdo->prepare("INSERT INTO settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)")->execute([$k,(string)$v]);
}

/* ---------- Student profile photos ---------- */
function photo_col($pdo){
    static $done=false; if($done) return; $done=true;
    try{
        $r=$pdo->query("SHOW COLUMNS FROM students LIKE 'photo'");
        if(!$r||!$r->fetch()) $pdo->exec("ALTER TABLE students ADD COLUMN photo VARCHAR(255) NULL");
    }catch(Exception $e){}
}
function ensure_face_schema($pdo){
    static $done=false; if($done) return; $done=true;
    try{
        $r=$pdo->query("SHOW COLUMNS FROM students LIKE 'face_descriptor'");
        if(!$r||!$r->fetch()) $pdo->exec("ALTER TABLE students ADD COLUMN face_descriptor TEXT NULL");
    }catch(Exception $e){}
}
function photo_path_ok($p){ return $p && strpos($p,'uploads/students/')===0 && strpos($p,'..')===false; }
function photo_delete_file($p){ if(photo_path_ok($p)){ $f=__DIR__.'/'.$p; if(is_file($f)) @unlink($f); } }
function teacher_photo_path_ok($p){ return $p && strpos($p,'uploads/teachers/')===0 && strpos($p,'..')===false; }
function teacher_photo_save($pdo,$teacherId,$file){
    $error=$file['error']??UPLOAD_ERR_NO_FILE;
    if($error===UPLOAD_ERR_NO_FILE)return 'Choose a photo first.';
    if($error===UPLOAD_ERR_INI_SIZE||$error===UPLOAD_ERR_FORM_SIZE)return 'That photo is too large for the server.';
    if($error!==UPLOAD_ERR_OK)return 'Photo upload failed. Please try again.';
    if(($file['size']??0)>8*1024*1024)return 'Photo is too large (maximum 8 MB).';
    $image=@getimagesize($file['tmp_name']??'');
    $extensions=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
    if(!$image||!isset($extensions[$image[2]]))return 'Only JPG, PNG, or WEBP photos are allowed.';
    $directory=__DIR__.'/uploads/teachers';
    if(!is_dir($directory)&&!@mkdir($directory,0755,true))return 'Cannot create the teacher photo folder. Check hosting folder permissions.';
    if(!is_writable($directory))return 'The teacher photo folder is not writable. Check hosting folder permissions.';
    $protection=$directory.'/.htaccess';
    if(!is_file($protection)&&@file_put_contents($protection,"<FilesMatch \"\\.(php|phtml|phar)$\">\nRequire all denied\n</FilesMatch>\n")===false){
        return 'Could not protect the teacher photo folder. Check hosting folder permissions.';
    }
    try{$filename='t'.(int)$teacherId.'_'.bin2hex(random_bytes(8)).'.'.$extensions[$image[2]];}
    catch(Throwable $e){return 'Could not create a safe photo filename.';}
    if(!move_uploaded_file($file['tmp_name'],$directory.'/'.$filename))return 'Could not save the photo. Please try again.';
    $relativePath='uploads/teachers/'.$filename;
    try{
        $query=$pdo->prepare("SELECT photo FROM teachers WHERE id=?");
        $query->execute([$teacherId]);
        $oldPhoto=$query->fetchColumn();
        if($oldPhoto===false){@unlink($directory.'/'.$filename);return 'Teacher account not found.';}
        $pdo->prepare("UPDATE teachers SET photo=? WHERE id=?")->execute([$relativePath,$teacherId]);
        if($oldPhoto&&$oldPhoto!==$relativePath&&teacher_photo_path_ok($oldPhoto)&&is_file(__DIR__.'/'.$oldPhoto))@unlink(__DIR__.'/'.$oldPhoto);
    }catch(PDOException $e){
        @unlink($directory.'/'.$filename);
        error_log('Teacher profile photo update failed: '.$e->getMessage());
        return 'Could not update your profile photo. Please try again.';
    }
    return '';
}
function teacher_photo_remove($pdo,$teacherId){
    $query=$pdo->prepare("SELECT photo FROM teachers WHERE id=?");
    $query->execute([$teacherId]);
    $oldPhoto=$query->fetchColumn();
    if($oldPhoto===false)return false;
    $pdo->prepare("UPDATE teachers SET photo=NULL WHERE id=?")->execute([$teacherId]);
    if($oldPhoto&&teacher_photo_path_ok($oldPhoto)&&is_file(__DIR__.'/'.$oldPhoto))@unlink(__DIR__.'/'.$oldPhoto);
    return true;
}
function photo_remove($pdo,$sid){
    $s=$pdo->prepare("SELECT photo FROM students WHERE id=?"); $s->execute([$sid]); $old=$s->fetchColumn();
    $pdo->prepare("UPDATE students SET photo=NULL,face_descriptor=NULL WHERE id=?")->execute([$sid]);
    photo_delete_file($old);
}
/* returns '' on success, or an error message */
function photo_save($pdo,$sid,$f){
    $err=$f['error']??UPLOAD_ERR_NO_FILE;
    if($err===UPLOAD_ERR_NO_FILE) return 'Choose a photo first.';
    if($err===UPLOAD_ERR_INI_SIZE||$err===UPLOAD_ERR_FORM_SIZE) return 'That photo is too large for the server.';
    if($err!==UPLOAD_ERR_OK) return 'Upload failed. Please try again.';
    if(($f['size']??0)>8*1024*1024) return 'Photo is too large (max 8 MB).';
    $info=@getimagesize($f['tmp_name']);
    $okTypes=[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP];
    if(!$info||!in_array($info[2],$okTypes,true)) return 'Only JPG, PNG or WEBP images are allowed.';
    $dir=__DIR__.'/uploads/students';
    if(!is_dir($dir)&&!@mkdir($dir,0755,true)) return 'Cannot create the upload folder.';
    if(!is_file($dir.'/.htaccess')) @file_put_contents($dir.'/.htaccess',"<FilesMatch \"\\.(php|phtml|phar)\$\">\nRequire all denied\n</FilesMatch>\n");
    $name='s'.(int)$sid.'_'.time().'.jpg'; $dest=$dir.'/'.$name;
    if(function_exists('imagecreatetruecolor')){
        $src=false;
        if($info[2]===IMAGETYPE_JPEG) $src=@imagecreatefromjpeg($f['tmp_name']);
        elseif($info[2]===IMAGETYPE_PNG) $src=@imagecreatefrompng($f['tmp_name']);
        elseif(function_exists('imagecreatefromwebp')) $src=@imagecreatefromwebp($f['tmp_name']);
        if(!$src) return 'Could not read that image.';
        if($info[2]===IMAGETYPE_JPEG&&function_exists('exif_read_data')){
            $ex=@exif_read_data($f['tmp_name']); $o=$ex['Orientation']??1;
            $rot=[3=>180,6=>-90,8=>90][$o]??0;
            if($rot){ $r=@imagerotate($src,$rot,0); if($r) $src=$r; }
        }
        $w=imagesx($src); $h=imagesy($src); $s=min($w,$h);
        $out=imagecreatetruecolor(480,480);
        imagefill($out,0,0,imagecolorallocate($out,255,255,255));
        imagecopyresampled($out,$src,0,0,intdiv($w-$s,2),intdiv($h-$s,2),480,480,$s,$s);
        if(!imagejpeg($out,$dest,86)) return 'Could not save the photo.';
    }else{
        $ext=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'][$info[2]];
        $name='s'.(int)$sid.'_'.time().'.'.$ext; $dest=$dir.'/'.$name;
        if(!move_uploaded_file($f['tmp_name'],$dest)) return 'Could not save the photo.';
    }
    $s=$pdo->prepare("SELECT photo FROM students WHERE id=?"); $s->execute([$sid]); $old=$s->fetchColumn();
    $pdo->prepare("UPDATE students SET photo=?,face_descriptor=NULL WHERE id=?")->execute(['uploads/students/'.$name,$sid]);
    if($old&&$old!=='uploads/students/'.$name) photo_delete_file($old);
    return '';
}
function avatar($r,$size=''){
    $p=$r['photo']??'';
    if(photo_path_ok($p)&&is_file(__DIR__.'/'.$p))
        return '<img class="pav '.$size.'" src="'.h($p).'" alt="'.h($r['name']??'').'" loading="lazy">';
    $t=trim($r['name']??'?'); $ini=function_exists('mb_substr')?mb_strtoupper(mb_substr($t,0,1)):strtoupper(substr($t,0,1));
    return '<span class="pav '.$size.'">'.h($ini).'</span>';
}
function library_pass($student,$logoPath='assets/rhsti-school-logo.jpg',$libraryName='eSmartlib',$schoolName='RHSTI Library'){
  $logoAllowed=$logoPath==='assets/rhsti-school-logo.jpg'||(strpos($logoPath,'uploads/library/')===0&&strpos($logoPath,'..')===false);
  $logoPathOk=$logoAllowed&&is_file(__DIR__.'/'.$logoPath);
?>
<div class="library-pass-print">
  <div class="pass-actions noprint">
    <div><strong>Library pass</strong><small>Both sides on one Letter-size image. Each card is 3.37 x 2.13 in. Print at 100% / Actual size; do not select Fit to page.</small></div>
    <button type="button" onclick="downloadLibraryPass(this)"><?=ic('download')?>Download Pass Image</button>
    <small class="pass-download-status" role="status" aria-live="polite"></small>
  </div>
  <div class="pass-sides">
    <div class="pass-side-wrap">
      <small class="pass-side-label">FRONT</small>
      <article class="library-pass library-pass-front" aria-label="Front of student library pass">
        <div class="pass-top">
          <span class="pass-brand"><?php if($logoPathOk):?><img src="<?=h($logoPath)?>?v=<?=filemtime(__DIR__.'/'.$logoPath)?>" alt=""><?php else:?><i>e</i><?php endif;?><span><?=h($libraryName)?><small><?=h($schoolName)?></small></span></span>
          <span class="pass-tag">LIBRARY PASS</span>
        </div>
        <div class="pass-content">
          <?=avatar($student,'pass-photo')?>
          <div class="pass-details">
            <small>STUDENT NAME</small>
            <h2><?=h($student['name'])?></h2>
            <span class="pass-id-label">STUDENT ID</span>
            <strong class="pass-id"><?=h($student['student_no'])?></strong>
          </div>
          <div class="qr pass-qr" data-code="<?=h('STU:'.$student['student_no'].'|NAME:'.$student['name'])?>"></div>
        </div>
        <div class="pass-bottom"><span>STUDENT IDENTIFICATION</span><span>SCAN FOR LIBRARY ACCESS</span></div>
      </article>
    </div>
    <div class="pass-side-wrap">
      <small class="pass-side-label">BACK</small>
      <article class="library-pass library-pass-back" aria-label="Back of student library pass">
        <div class="pass-back-heading">
          <span class="pass-brand"><?php if($logoPathOk):?><img src="<?=h($logoPath)?>?v=<?=filemtime(__DIR__.'/'.$logoPath)?>" alt=""><?php else:?><i>e</i><?php endif;?><span><?=h($schoolName)?><small>STUDENT DETAILS</small></span></span>
          <span class="pass-tag">STUDENT PASS</span>
        </div>
        <div class="pass-back-details">
          <div><small>EMAIL</small><strong><?=h($student['email']??'')?:'Add email in My Profile'?></strong></div>
          <div><small>SECTION</small><strong><?=h($student['section']??'')?:'—'?></strong></div>
          <div><small>GRADE</small><strong><?=h($student['grade']??'')?:'—'?></strong></div>
          <div><small>STRAND / TRACK</small><strong><?=h(trim(($student['strand']??'').' / '.($student['track']??''),' /'))?:'—'?></strong></div>
        </div>
        <div class="pass-signature">
          <div class="pass-signature-line">
            <small>STUDENT SIGNATURE</small>
            <canvas class="pass-signature-canvas" aria-label="Draw your signature here" role="img"></canvas>
          </div>
          <div class="pass-signature-tools noprint">
            <span>Draw your signature above</span>
            <button type="button" class="ghost" onclick="clearPassSignature(this)">Clear</button>
          </div>
        </div>
        <div class="pass-back-footer"><span>PROPERTY OF <?=h(strtoupper($schoolName))?></span><span>IF FOUND, PLEASE RETURN TO THE LIBRARY</span></div>
      </article>
    </div>
  </div>
</div>
<?php }

/* Sidebar behaviour only (avatar + mobile hamburger). Sidebar CSS lives in style.css. */
function ui_side(){ static $done=false; if($done) return; $done=true; ?>
<script>
(function(){
  var a=document.querySelector('aside'); if(!a) return;
  var w=a.querySelector('.who');
  if(w && !w.querySelector('.av2')){
    var d=document.createElement('div'); d.className='av2';
    d.setAttribute('aria-hidden','true');
    var username=w.querySelector('.who-info b');
    d.textContent=(username?username.textContent:'?').trim().charAt(0).toUpperCase();
    w.insertBefore(d,w.firstChild);
  }
  if(!a.parentElement.classList.contains('student-app')&&!a.querySelector('.burger')){
    var b=document.createElement('button'); b.type='button'; b.className='burger';
    b.setAttribute('aria-label','Menu'); b.setAttribute('aria-expanded','false');
    b.innerHTML='<span></span><span></span><span></span>';
    var br=a.querySelector('.brand'); a.insertBefore(b,br?br.nextSibling:a.firstChild);
    var nav=a.querySelector('nav');
    if(nav&&!nav.id)nav.id='site-navigation';
    if(nav)b.setAttribute('aria-controls',nav.id);
    b.onclick=function(){
      var open=a.classList.toggle('open');
      b.setAttribute('aria-expanded',open?'true':'false');
    };
    if(nav)nav.addEventListener('click',function(e){
      if(e.target.closest('a')){
        a.classList.remove('open');
        b.setAttribute('aria-expanded','false');
      }
    });
    document.addEventListener('keydown',function(e){
      if(e.key==='Escape'){
        a.classList.remove('open');
        b.setAttribute('aria-expanded','false');
      }
    });
  }
})();
</script>
<?php }

function ui_css(){ ui_side(); ?>
<style>
.pg{display:grid;gap:18px;--r:20px}
.pg *{box-sizing:border-box}
.pg .ic{width:18px;height:18px;flex:none}

/* Cards */
.pg .card{margin:0;border-radius:var(--r);padding:22px;overflow:visible}
.pg .ph{display:flex;align-items:center;gap:14px;margin-bottom:16px;flex-wrap:wrap}
.pg .ph h3{margin:0;font-size:17px;font-weight:800;letter-spacing:-.02em}
.pg .ph p{margin:2px 0 0;color:var(--mute);font-size:13px}
.pg .ph .badge{margin-left:auto}
.pg .pico{width:44px;height:44px;border-radius:14px;background:var(--leaf);color:var(--g);display:grid;place-items:center}
.pg .pico .ic{width:22px;height:22px}

/* Forms */
.pg .fgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px}
.pg input,.pg select{width:100%;margin:0;height:46px;padding:0 14px;border-radius:13px;background:#f8fbf9;border:1px solid var(--line);transition:border-color .2s,box-shadow .2s,background .2s}
.pg input:hover,.pg select:hover{border-color:var(--g)}
.pg input:focus,.pg select:focus{background:#fff;border-color:var(--g);outline:0;box-shadow:0 0 0 4px var(--leaf)}
.pg .fact{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:16px}

/* Buttons */
.pg button,.pg .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;margin:0;height:46px;padding:0 20px;border-radius:13px;font-weight:700;transition:transform .15s,box-shadow .2s,background .2s,filter .2s}
.pg button{background:var(--g);color:#fff;box-shadow:0 10px 22px -12px var(--g)}
.pg button:hover{transform:translateY(-1px);filter:brightness(.92)}
.pg button:active{transform:translateY(0)}
.pg .ghost{background:#fff;color:var(--gd);border:1px solid var(--line);box-shadow:none}
.pg .ghost:hover{background:var(--leaf);border-color:var(--g)}
.pg .danger{background:var(--redbg);color:var(--red);box-shadow:none;height:38px;padding:0 14px;font-size:13px;width:100%}
.pg .danger:hover{background:#fbd3cf}
.pg .link{display:inline-flex;align-items:center;gap:6px;color:var(--g);font-weight:700;text-decoration:none;font-size:14px}
.pg .link:hover{text-decoration:underline}

/* File picker */
.pg input[type=file]{height:auto;padding:10px;border:2px dashed var(--line);background:var(--bg);color:var(--mute);cursor:pointer}
.pg input[type=file]:hover{border-color:var(--g);background:var(--leaf)}
.pg input[type=file]::file-selector-button{margin-right:12px;border:0;border-radius:10px;padding:10px 16px;background:var(--g);color:#fff;font:inherit;font-weight:700;cursor:pointer}
.pg .hint{color:var(--mute);font-size:12.5px;margin:12px 0 0}
.pg .importrow{display:grid;grid-template-columns:1fr auto;gap:12px;align-items:center}
@media(max-width:640px){.pg .importrow{grid-template-columns:1fr}}

/* Search bar */
.pg .bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.pg .sw{position:relative;flex:1 1 260px}
.pg .sw .ic{position:absolute;left:15px;top:50%;transform:translateY(-50%);color:var(--mute);pointer-events:none}
.pg .sw input{padding-left:44px}
.pg .section-filter{display:flex;align-items:center;gap:8px;padding:0 10px 0 14px;border:1px solid var(--line);border-radius:12px;background:var(--card);color:var(--mute);font-size:12px;font-weight:700;white-space:nowrap}
.pg .section-filter select{min-width:132px;margin:0;padding:10px 28px 10px 4px;border:0;background:transparent;color:var(--ink);font-size:13px;font-weight:700}
.pg .section-filter select:focus{outline:0}
.pg .section-filter:focus-within{outline:3px solid var(--g);border-color:var(--g)}
.pg .badge{display:inline-block;font-size:12px;font-weight:700;padding:6px 12px;border-radius:999px;background:#eef3ef;color:var(--mute)}
@media(max-width:640px){.pg .bar>*{flex:1 1 100%}.pg .bar .sw{flex-basis:100%}.pg .section-filter{justify-content:space-between;min-height:44px}.pg .section-filter select{flex:1;text-align:right}.pg .bar .badge{flex:0 0 auto}}

/* Avatars / profile photo */
.pg .pav{width:48px;height:48px;border-radius:50%;object-fit:cover;display:grid;place-items:center;flex:none;background:var(--gd);color:#fff;font-weight:800;font-size:18px;border:3px solid #fff;box-shadow:0 8px 18px -8px rgba(0,0,0,.3)}
.pg img.pav{display:block}
.pg .pav.xl{width:124px;height:124px;font-size:46px;border-width:4px}
.pg .qrcard{position:relative}
.pg .qrcard .pav{position:absolute;top:12px;right:12px;width:46px;height:46px;font-size:17px}
.pg .pcol{display:flex;flex-direction:column;align-items:center;gap:10px;min-width:150px}
.pg .pcol button{height:40px;font-size:14px;padding:0 16px}
.pg .pwrap{position:relative}
.pg .camb{position:absolute;right:2px;bottom:2px;width:38px;height:38px;border-radius:50%;background:var(--g);color:#fff;display:grid;place-items:center;border:3px solid #fff;cursor:pointer;transition:transform .15s,background .2s,filter .2s}
.pg .camb:hover{transform:scale(1.08);filter:brightness(.92)}
.pg input.hid{display:none}
.pg .lbtn{display:inline-flex;align-items:center;gap:8px;height:40px;padding:0 16px;border-radius:13px;border:1px solid var(--line);background:#fff;color:var(--gd);font-weight:700;font-size:14px;cursor:pointer;transition:background .2s,border-color .2s}
.pg .lbtn:hover{background:var(--leaf);border-color:var(--g)}
.pg .ghost.rm{color:var(--red)}
.pg .ghost.rm:hover{background:var(--redbg);border-color:#f4c7c2}
.pg .sm{height:34px;padding:0 12px;font-size:12.5px;width:100%}
.pg a.vbtn{display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;height:38px;margin-top:6px;border-radius:13px;font-weight:700;font-size:13px;text-decoration:none;border:1px solid var(--line);transition:background .2s,border-color .2s}
.pg .phint{color:var(--mute);font-size:11.5px}

/* Notices */
.pg .note{display:flex;align-items:center;gap:10px;background:#ecfdf5;border:1px solid #bbf7d0;color:#14532d;border-radius:14px;padding:12px 16px;font-weight:600;animation:rise .35s ease both}
.pg .msg{display:block;border-radius:14px;padding:14px 18px;font-weight:700;font-size:15px;border-left:5px solid currentColor;animation:rise .3s ease both;margin:0}
.pg .msg.good{background:#ecfdf5;color:#166534}
.pg .msg.bad{background:var(--redbg);color:var(--red)}
#log:empty{display:none}
@keyframes rise{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}

/* QR grid */
.pg .qrgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(215px,1fr));gap:16px}
.pg .qrcard{padding:18px;gap:8px;align-items:center;text-align:center;transition:transform .25s,box-shadow .25s,border-color .25s}
.pg .qrcard:hover{transform:translateY(-4px);box-shadow:0 18px 40px -20px rgba(15,31,23,.3);border-color:var(--g)}
.pg .qr{display:grid;place-items:center;padding:12px;border:1px solid var(--line);border-radius:16px;background:#fff;margin-bottom:4px}
.pg .qr img,.pg .qr canvas{border-radius:6px}
.pg .qrcard b{font-size:15px;line-height:1.3;letter-spacing:-.01em}
.pg .qrcard small{color:var(--mute);font-size:12.5px}
.pg .chips{display:flex;gap:6px;flex-wrap:wrap;justify-content:center}
.pg .chip{display:inline-block;padding:3px 10px;border-radius:999px;background:var(--leaf);color:var(--gd);font-size:12px;font-weight:700}
.pg .chip.id{background:#f1f5f3;color:var(--mute);font-feature-settings:"tnum"}
.pg .qrcard form{width:100%;margin-top:6px}
.pg .meter{width:100%;height:7px;border-radius:99px;background:#e9efea;overflow:hidden;margin-top:2px}
.pg .meter i{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#34d399,var(--g))}
.pg .meter.mid i{background:linear-gradient(90deg,#fbbf24,var(--amber))}
.pg .meter.low i{background:linear-gradient(90deg,#fb7185,var(--red))}
.pg .empty{grid-column:1/-1;text-align:center;padding:48px 10px;color:var(--mute)}
.pg .empty b{display:block;color:var(--ink);font-size:17px;margin-bottom:4px}

/* Scanner pages */
.pg .scan{text-align:center;padding:32px 22px}
.pg .scan .ph{justify-content:center;text-align:left}
.pg .scanwrap{position:relative;max-width:640px;margin:6px auto 0}
.pg .scanwrap .ic{position:absolute;left:20px;top:50%;transform:translateY(-50%);width:24px;height:24px;color:var(--g);pointer-events:none}
.pg .big{height:68px;max-width:none;font-size:20px;font-weight:600;padding:0 20px 0 58px;border:2px solid var(--g);border-radius:18px;background:#f8fcf9}
.pg .big:focus{box-shadow:0 0 0 6px var(--leaf)}
.pg .scan .fact{justify-content:center}
.pg #reader{width:100%;max-width:440px;min-height:0;margin:16px auto 0;border-radius:18px;overflow:hidden;background:#101713}

/* Tables */
.pg .tw{overflow-x:auto;margin:0 -6px;padding:0 6px}
.pg table{border:0;border-radius:0;background:transparent;overflow:visible;border-collapse:separate;border-spacing:0 6px;min-width:560px}
.pg th{background:transparent;color:var(--mute);font-size:11.5px;text-transform:uppercase;letter-spacing:.07em;border-bottom:0;padding:6px 14px}
.pg td{background:#f8fbf9;border-bottom:0;padding:14px;font-size:14px}
.pg td:first-child{border-radius:14px 0 0 14px;font-weight:700}
.pg td:last-child{border-radius:0 14px 14px 0}
.pg tr:hover td{background:var(--leaf)}
.pg .pill{display:inline-flex;align-items:center;gap:6px;padding:4px 11px;border-radius:999px;font-weight:700;font-size:12px}
.pg .pill.ok{background:#d1fae5;color:#065f46}
.pg .pill.late{background:#ffe4e6;color:#be123c}
.pg .pill.in{background:#dbeafe;color:#1d4ed8}
.pg .pill.out{background:#eef3ef;color:var(--mute)}
.pg .muted{color:var(--mute)}

.pg .library-pass-print{display:grid;gap:10px;justify-items:start}
.pg .pass-actions{display:flex;align-items:center;justify-content:space-between;gap:14px;width:100%;max-width:680px}
.pg .pass-actions strong,.pg .pass-actions small{display:block}
.pg .pass-actions strong{font-size:15px}
.pg .pass-actions small{color:var(--mute);font-size:12px}
.pg .pass-actions button{display:inline-flex;align-items:center;gap:8px;margin:0}
.pg .library-pass{position:relative;display:flex;flex-direction:column;justify-content:space-between;overflow:hidden;width:min(100%,680px);aspect-ratio:1.586;padding:24px 28px;border:1px solid #cde3d2;border-radius:22px;background:radial-gradient(ellipse at 8% 12%,rgba(77,177,111,.22),transparent 34%),radial-gradient(ellipse at 100% 58%,rgba(139,205,158,.24),transparent 35%),linear-gradient(155deg,#e7f4e9 0%,#f2f7f1 42%,#edf5ee 100%);box-shadow:0 16px 35px -22px #1f7a4640;color:#0f3d26;isolation:isolate}
.pg .library-pass::before,.pg .library-pass::after{position:absolute;z-index:-1;pointer-events:none;content:""}
.pg .library-pass::before{inset:0;opacity:.035;background-image:linear-gradient(#0f3d26 1px,transparent 1px),linear-gradient(90deg,#0f3d26 1px,transparent 1px);background-size:22px 22px;-webkit-mask-image:radial-gradient(80% 80% at 30% 30%,#000,transparent);mask-image:radial-gradient(80% 80% at 30% 30%,#000,transparent)}
.pg .library-pass::after{right:17%;bottom:-95px;width:250px;height:250px;border:1px solid rgba(31,122,70,.14);border-radius:50%;box-shadow:0 0 0 20px rgba(31,122,70,.035),0 0 0 42px rgba(31,122,70,.025)}
.pg .pass-top,.pg .pass-content,.pg .pass-brand{display:flex;align-items:center}
.pg .pass-top{justify-content:space-between;gap:12px}
.pg .pass-brand{gap:10px;font-size:15px;font-weight:800;line-height:1.1}
.pg .pass-brand img{display:block;width:38px;height:38px;object-fit:contain;border-radius:10px;background:#fff;padding:3px}
.pg .pass-brand i{display:grid;width:38px;height:38px;place-items:center;border-radius:12px;background:linear-gradient(145deg,#2a9d5c,#17653a);color:#fff;font-size:24px;font-style:normal;box-shadow:0 8px 18px -8px #1f7a4680}
.pg .pass-brand small{display:block;margin-top:4px;color:#557663;font-size:10px;font-weight:600}
.pg .pass-tag{padding:7px 11px;border:1px solid rgba(31,122,70,.24);border-radius:999px;background:rgba(255,255,255,.55);color:#17653a;font-size:9px;font-weight:800;letter-spacing:.11em}
.pg .pass-content{flex:1;gap:18px;min-height:0;padding:14px 0}
.pg .library-pass .pass-photo{width:82px;height:82px;border:3px solid #ffffffcc;background:#d5e9db;color:#145b36;font-size:30px;box-shadow:0 8px 18px #052d1c55}
.pg .library-pass img.pass-photo{display:block}
.pg .pass-details{min-width:0;flex:1}
.pg .pass-details>small,.pg .pass-id-label{display:block;color:#557663;font-size:9px;font-weight:800;letter-spacing:.12em}
.pg .pass-details h2{overflow:hidden;margin:5px 0 12px;font-size:clamp(16px,3vw,24px);font-weight:800;line-height:1.15;text-overflow:ellipsis}
.pg .pass-id-label{font-size:8px}
.pg .pass-id{display:block;margin-top:3px;font-size:15px;font-variant-numeric:tabular-nums;letter-spacing:.05em}
.pg .library-pass .pass-qr{display:grid;flex:none;width:112px;height:112px;place-items:center;margin:0;padding:7px;border:0;border-radius:14px;background:#fff}
.pg .pass-qr img,.pg .pass-qr canvas{display:block;width:98px!important;height:98px!important;border-radius:4px}
.pg .pass-bottom{display:flex;justify-content:space-between;gap:10px;padding-top:10px;border-top:1px solid rgba(31,122,70,.2);color:#557663;font-size:8px;font-weight:700;letter-spacing:.1em}
@media(max-width:520px){.pg .pass-actions{align-items:stretch;flex-direction:column;gap:9px}.pg .pass-actions button{justify-content:center;min-height:44px}.pg .library-pass{padding:16px;border-radius:17px}.pg .pass-content{gap:10px}.pg .library-pass .pass-photo{width:58px;height:58px;font-size:22px}.pg .library-pass .pass-qr{width:82px;height:82px;padding:5px}.pg .pass-qr img,.pg .pass-qr canvas{width:72px!important;height:72px!important}.pg .pass-brand{font-size:13px}.pg .pass-brand i{width:32px;height:32px;font-size:20px}.pg .pass-tag{padding:5px 7px;font-size:7px}.pg .pass-details h2{font-size:clamp(13px,3.8vw,19px)}.pg .pass-id{font-size:12px}.pg .pass-bottom{font-size:6px}}
.pg .pass-actions{max-width:1100px}
.pg .pass-sides{display:grid;grid-template-columns:repeat(2,minmax(0,324px));gap:14px;width:min(100%,680px)}
.pg .pass-side-wrap{min-width:0}
.pg .pass-side-label{display:block;margin:0 0 6px 4px;color:var(--mute);font-size:10px;font-weight:800;letter-spacing:.12em}
.pg .library-pass{width:min(100%,324px);max-width:324px;padding:12px 14px;border-radius:12px}
.pg .pass-content{gap:9px;padding:7px 0}
.pg .library-pass .pass-photo{width:48px;height:48px;font-size:20px}
.pg .pass-brand{gap:6px;font-size:11px}
.pg .pass-brand img,.pg .pass-brand i{width:25px;height:25px;border-radius:7px}
.pg .pass-brand i{font-size:16px}
.pg .pass-brand small{margin-top:2px;font-size:8px}
.pg .pass-tag{padding:4px 6px;font-size:7px}
.pg .pass-details>small,.pg .pass-id-label{font-size:7px}
.pg .pass-details h2{margin:3px 0 6px;font-size:15px}
.pg .pass-id{font-size:11px}
.pg .library-pass .pass-qr{width:112px;height:112px;padding:5px;border-radius:9px}
.pg .pass-qr img,.pg .pass-qr canvas{width:102px!important;height:102px!important}
.pg .pass-bottom{padding-top:5px;font-size:5px}
.pg .library-pass-back{border-color:#b8d5c9;background:radial-gradient(ellipse at 92% 10%,rgba(83,171,135,.2),transparent 36%),linear-gradient(145deg,#f3f8f4,#e8f2ed);color:#163d32}
.pg .pass-back-heading{display:flex;align-items:center;justify-content:space-between;gap:8px}
.pg .library-pass-back .pass-brand small{color:#688779}
.pg .pass-back-details{display:grid;grid-template-columns:1fr 1fr;gap:5px 10px;padding:4px 0}
.pg .pass-back-details>div{min-width:0}
.pg .pass-back-details>div:first-child,.pg .pass-back-details>div:last-child{grid-column:1/-1}
.pg .pass-back-details small,.pg .pass-signature-line>small{display:block;color:#688779;font-size:7px;font-weight:800;letter-spacing:.1em}
.pg .pass-back-details strong{display:block;margin-top:2px;font-size:9px;line-height:1.2;overflow-wrap:anywhere}
.pg .pass-signature{margin-top:auto}
.pg .pass-signature-canvas{display:block;width:100%;height:20px;border-bottom:1px solid #6f9180;touch-action:none;cursor:crosshair}
.pg .pass-signature-tools{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:2px;color:#688779;font-size:8px}
.pg .pass-signature-tools button{min-height:22px;margin:0;padding:2px 8px;font-size:9px}
.pg .pass-back-footer{display:flex;justify-content:space-between;gap:8px;margin-top:2px;padding-top:3px;border-top:1px solid rgba(31,122,70,.2);color:#688779;font-size:6px;font-weight:700;letter-spacing:.06em}
@media(max-width:760px){.pg .pass-sides{grid-template-columns:minmax(0,324px)}.pg .pass-actions{align-items:stretch;flex-direction:column;gap:9px}.pg .pass-actions button{justify-content:center;min-height:44px}}

@media(max-width:640px){.pg .card{padding:16px}.pg .big{height:60px;font-size:17px}}
@media(prefers-reduced-motion:reduce){.pg *{animation:none!important;transition:none!important}}
</style>
<script>
window.clearPassSignature=function(button){
  var canvas=button.closest('.pass-signature').querySelector('.pass-signature-canvas');
  var context=canvas.getContext('2d');
  context.clearRect(0,0,canvas.width,canvas.height);
};
window.downloadLibraryPass=function(button){
  var status=button.parentElement.querySelector('.pass-download-status');
  button.disabled=true;
  status.textContent='Preparing your image...';
  try{
    var front=document.querySelector('.library-pass-front');
    var back=document.querySelector('.library-pass-back');
    var qr=front.querySelector('.pass-qr');
    if(!qr.querySelector('canvas,img')){
      if(!window.QRCode)throw new Error('The QR code library is not available. Refresh the page and try again.');
      new QRCode(qr,{text:qr.dataset.code,width:320,height:320,correctLevel:QRCode.CorrectLevel.H});
    }
    var qrImage=qr.querySelector('canvas,img');
    if(!qrImage)throw new Error('The student QR code could not be generated. Refresh the page and try again.');

    var paper=document.createElement('canvas');
    var printDpi=300;
    paper.width=8.5*printDpi;
    paper.height=11*printDpi;
    var ctx=paper.getContext('2d');
    ctx.fillStyle='#fff';
    ctx.fillRect(0,0,paper.width,paper.height);
    var cardWidth=Math.round(3.37*printDpi),cardHeight=Math.round(2.13*printDpi),gap=Math.round(.12*printDpi);
    var startX=(paper.width-cardWidth*2-gap)/2;
    var startY=(paper.height-cardHeight)/2;
    var logo=front.querySelector('.pass-brand img');
    var photo=front.querySelector('.pass-photo');
    var signature=back.querySelector('.pass-signature-canvas');
    function roundedRect(x,y,w,h,r){
      ctx.beginPath();
      ctx.moveTo(x+r,y);
      ctx.arcTo(x+w,y,x+w,y+h,r);
      ctx.arcTo(x+w,y+h,x,y+h,r);
      ctx.arcTo(x,y+h,x,y,r);
      ctx.arcTo(x,y,x+w,y,r);
      ctx.closePath();
    }
    function fitText(text,x,y,maxWidth,size,minSize,color,weight){
      text=String(text||'—');
      ctx.font=(weight||600)+' '+size+'px Arial, sans-serif';
      while(ctx.measureText(text).width>maxWidth&&size>minSize){
        size--;
        ctx.font=(weight||600)+' '+size+'px Arial, sans-serif';
      }
      ctx.fillStyle=color;
      ctx.fillText(text,x,y,maxWidth);
    }
    function drawWrappedText(text,x,y,maxWidth,maxHeight,size,minSize,color,weight){
      text=String(text||'—');
      var lines=[];
      function wrap(fontSize){
        ctx.font=(weight||600)+' '+fontSize+'px Arial, sans-serif';
        var wrapped=[],line='';
        text.split(/\s+/).forEach(function(word){
          var candidate=line?line+' '+word:word;
          if(ctx.measureText(candidate).width<=maxWidth){
            line=candidate;
            return;
          }
          if(line){wrapped.push(line);line='';}
          var part='';
          Array.from(word).forEach(function(character){
            if(part&&ctx.measureText(part+character).width>maxWidth){
              wrapped.push(part);
              part=character;
            }else{
              part+=character;
            }
          });
          line=part;
        });
        if(line)wrapped.push(line);
        return wrapped;
      }
      var fontSize=size;
      for(;fontSize>minSize;fontSize--){
        lines=wrap(fontSize);
        if(lines.length*fontSize*1.15<=maxHeight)break;
      }
      lines=wrap(fontSize);
      ctx.font=(weight||600)+' '+fontSize+'px Arial, sans-serif';
      ctx.fillStyle=color;
      lines.forEach(function(line,index){
        ctx.fillText(line,x,y+fontSize+index*fontSize*1.15,maxWidth);
      });
    }
    function drawCardBase(x,y,alternate){
      ctx.save();
      ctx.shadowColor='rgba(20,65,43,.12)';
      ctx.shadowBlur=14;
      ctx.shadowOffsetY=5;
      roundedRect(x,y,cardWidth,cardHeight,38);
      var gradient=ctx.createLinearGradient(x,y,x+cardWidth,y+cardHeight);
      if(alternate){
        gradient.addColorStop(0,'#f3f8f4');
        gradient.addColorStop(1,'#e5f0e9');
      }else{
        gradient.addColorStop(0,'#e7f4e9');
        gradient.addColorStop(.55,'#f2f7f1');
        gradient.addColorStop(1,'#eaf3ec');
      }
      ctx.fillStyle=gradient;
      ctx.fill();
      ctx.restore();
      ctx.save();
      roundedRect(x+3,y+3,cardWidth-6,cardHeight-6,35);
      ctx.clip();
      var glow=ctx.createRadialGradient(x+cardWidth*.9,y+cardHeight*.8,10,x+cardWidth*.9,y+cardHeight*.8,260);
      glow.addColorStop(0,'rgba(67,160,103,.16)');
      glow.addColorStop(1,'rgba(67,160,103,0)');
      ctx.fillStyle=glow;
      ctx.fillRect(x,y,cardWidth,cardHeight);
      ctx.beginPath();
      ctx.arc(x+cardWidth*.92,y+cardHeight*.85,210,0,Math.PI*2);
      ctx.strokeStyle='rgba(31,122,70,.12)';
      ctx.lineWidth=4;
      ctx.stroke();
      ctx.beginPath();
      ctx.arc(x+cardWidth*.92,y+cardHeight*.85,155,0,Math.PI*2);
      ctx.stroke();
      ctx.fillStyle=alternate?'#287653':'#20804b';
      ctx.fillRect(x,y,12,cardHeight);
      ctx.restore();
      ctx.lineWidth=3;
      ctx.strokeStyle='#b8d5c9';
      roundedRect(x+2,y+2,cardWidth-4,cardHeight-4,36);
      ctx.stroke();
    }
    function drawLogo(x,y,size){
      if(logo&&logo.complete&&logo.naturalWidth){
        ctx.save();
        roundedRect(x,y,size,size,15);
        ctx.clip();
        ctx.fillStyle='#fff';
        ctx.fillRect(x,y,size,size);
        ctx.drawImage(logo,x+5,y+5,size-10,size-10);
        ctx.restore();
      }else{
        ctx.fillStyle='#20804b';
        roundedRect(x,y,size,size,15);
        ctx.fill();
        ctx.fillStyle='#fff';
        ctx.font='bold '+Math.round(size*.65)+'px Arial, sans-serif';
        ctx.textAlign='center';
        ctx.fillText('e',x+size/2,y+size*.72);
        ctx.textAlign='left';
      }
    }
    function drawHeader(x,y,school,subtitle,tag){
      drawLogo(x+48,y+42,80);
      fitText(school,x+145,y+77,560,34,22,'#0f3d26',700);
      fitText(subtitle,x+145,y+111,560,22,16,'#557663',600);
      ctx.fillStyle='rgba(255,255,255,.75)';
      roundedRect(x+cardWidth-240,y+52,190,52,24);
      ctx.fill();
      fitText(tag,x+cardWidth-222,y+86,155,18,14,'#17653a',800);
      ctx.fillStyle='rgba(31,122,70,.22)';
      roundedRect(x+48,y+145,cardWidth-96,2,1);
      ctx.fill();
    }

    var x=startX,y=startY;
    drawCardBase(x,y,false);
    drawHeader(x,y,front.querySelector('.pass-brand span').childNodes[0].textContent.trim(),
      front.querySelector('.pass-brand small').textContent,'LIBRARY PASS');
    var avatarX=x+52,avatarY=y+204,avatarSize=188;
    ctx.beginPath();
    ctx.arc(avatarX+avatarSize/2,avatarY+avatarSize/2,avatarSize/2+8,0,Math.PI*2);
    ctx.fillStyle='rgba(255,255,255,.92)';
    ctx.fill();
    ctx.save();
    ctx.beginPath();
    ctx.arc(avatarX+avatarSize/2,avatarY+avatarSize/2,avatarSize/2,0,Math.PI*2);
    ctx.clip();
    ctx.fillStyle='#d5e9db';
    ctx.fillRect(avatarX,avatarY,avatarSize,avatarSize);
    if(photo&&photo.tagName==='IMG'&&photo.complete&&photo.naturalWidth){
      ctx.drawImage(photo,avatarX,avatarY,avatarSize,avatarSize);
    }else{
      var initials=photo.textContent.trim();
      ctx.fillStyle='#145b36';
      ctx.font='bold 92px Arial, sans-serif';
      ctx.textAlign='center';
      ctx.textBaseline='middle';
      ctx.fillText(initials,avatarX+avatarSize/2,avatarY+avatarSize/2);
      ctx.textAlign='left';
      ctx.textBaseline='alphabetic';
    }
    ctx.restore();
    ctx.beginPath();
    ctx.arc(avatarX+avatarSize/2,avatarY+avatarSize/2,avatarSize/2+5,0,Math.PI*2);
    ctx.strokeStyle='rgba(31,122,70,.24)';
    ctx.lineWidth=4;
    ctx.stroke();
    ctx.fillStyle='#557663';
    ctx.font='bold 20px Arial, sans-serif';
    ctx.fillText('STUDENT NAME',x+280,y+245);
    fitText(front.querySelector('.pass-details h2').textContent,x+280,y+310,440,52,32,'#0f3d26',700);
    ctx.fillStyle='#557663';
    ctx.font='bold 18px Arial, sans-serif';
    ctx.fillText('STUDENT ID',x+280,y+374);
    ctx.fillStyle='rgba(255,255,255,.72)';
    roundedRect(x+268,y+386,390,56,16);
    ctx.fill();
    fitText(front.querySelector('.pass-id').textContent,x+280,y+418,430,38,26,'#0f3d26',700);
    ctx.fillStyle='#23814d';
    ctx.font='bold 14px Arial, sans-serif';
    ctx.fillText('ACTIVE STUDENT',x+280,y+468);
    ctx.fillStyle='#fff';
    roundedRect(x+cardWidth-292,y+178,254,254,20);
    ctx.fill();
    ctx.strokeStyle='rgba(31,122,70,.18)';
    ctx.lineWidth=2;
    roundedRect(x+cardWidth-292,y+178,254,254,20);
    ctx.stroke();
    ctx.drawImage(qrImage,x+cardWidth-280,y+190,230,230);
    ctx.strokeStyle='rgba(31,122,70,.25)';
    ctx.lineWidth=2;
    ctx.beginPath();
    ctx.moveTo(x+48,y+cardHeight-72);
    ctx.lineTo(x+cardWidth-48,y+cardHeight-72);
    ctx.stroke();
    ctx.fillStyle='#557663';
    ctx.font='bold 16px Arial, sans-serif';
    ctx.fillText('STUDENT IDENTIFICATION',x+48,y+cardHeight-42);
    ctx.textAlign='right';
    ctx.fillText('SCAN FOR LIBRARY ACCESS',x+cardWidth-48,y+cardHeight-42);
    ctx.textAlign='left';

    x=startX+cardWidth+gap;
    drawCardBase(x,y,true);
    drawHeader(x,y,back.querySelector('.pass-brand span').childNodes[0].textContent.trim(),
      back.querySelector('.pass-brand small').textContent,'STUDENT PASS');
    var fields=Array.from(back.querySelectorAll('.pass-back-details>div'));
    var fieldPositions=[
      [x+52,y+190,cardWidth-104,88],
      [x+52,y+288,444,40],
      [x+525,y+288,435,40],
      [x+52,y+386,cardWidth-104,42]
    ];
    fields.forEach(function(field,index){
      var position=fieldPositions[index];
      ctx.fillStyle='rgba(255,255,255,.52)';
      roundedRect(position[0]-12,position[1]-28,position[2]+24,position[3]+38,13);
      ctx.fill();
      fitText(field.querySelector('small').textContent,position[0],position[1],position[2],20,15,'#688779',700);
      drawWrappedText(field.querySelector('strong').textContent,position[0],position[1]+8,position[2],position[3],28,14,'#163d32',700);
    });
    var signatureX=x+52,signatureY=y+464,signatureWidth=cardWidth-104,signatureHeight=82;
    ctx.fillStyle='rgba(255,255,255,.48)';
    roundedRect(signatureX-12,signatureY-30,signatureWidth+24,signatureHeight+38,14);
    ctx.fill();
    ctx.fillStyle='#688779';
    ctx.font='bold 18px Arial, sans-serif';
    ctx.fillText('STUDENT SIGNATURE',signatureX,signatureY);
    if(signature)ctx.drawImage(signature,signatureX,signatureY+8,signatureWidth,signatureHeight-8);
    ctx.strokeStyle='#6f9180';
    ctx.lineWidth=2;
    ctx.beginPath();
    ctx.moveTo(signatureX,signatureY+signatureHeight);
    ctx.lineTo(signatureX+signatureWidth,signatureY+signatureHeight);
    ctx.stroke();
    ctx.strokeStyle='rgba(31,122,70,.25)';
    ctx.beginPath();
    ctx.moveTo(x+48,y+cardHeight-72);
    ctx.lineTo(x+cardWidth-48,y+cardHeight-72);
    ctx.stroke();
    ctx.fillStyle='#688779';
    ctx.font='bold 13px Arial, sans-serif';
    fitText(back.querySelector('.pass-back-footer span:first-child').textContent,x+48,y+cardHeight-42,400,13,10,'#688779',700);
    ctx.textAlign='right';
    fitText(back.querySelector('.pass-back-footer span:last-child').textContent,x+cardWidth-48,y+cardHeight-42,430,13,10,'#688779',700);
    ctx.textAlign='left';

    var pngData=paper.toDataURL('image/png');
    var encoded=pngData.split(',')[1];
    if(!encoded)throw new Error('The pass image could not be created.');
    var binary=atob(encoded);
    var bytes=new Uint8Array(binary.length);
    for(var byteIndex=0;byteIndex<binary.length;byteIndex++)bytes[byteIndex]=binary.charCodeAt(byteIndex);
    var phys=new Uint8Array(21);
    var view=new DataView(phys.buffer);
    view.setUint32(0,9);
    phys.set([112,72,89,115],4);
    var pixelsPerMeter=Math.round(printDpi/0.0254);
    view.setUint32(8,pixelsPerMeter);
    view.setUint32(12,pixelsPerMeter);
    phys[16]=1;
    var crc=0xffffffff;
    for(var i=4;i<17;i++){    
      crc^=phys[i];
      for(var bit=0;bit<8;bit++)crc=(crc&1)?(crc>>>1)^0xedb88320:crc>>>1;
    }
    view.setUint32(17,(crc^0xffffffff)>>>0);
    var imageBlob=new Blob([bytes.slice(0,33),phys,bytes.slice(33)],{type:'image/png'});
    var url=URL.createObjectURL(imageBlob);
    var link=document.createElement('a');
    var studentName=front.querySelector('.pass-details h2').textContent.trim().replace(/[^a-z0-9_-]+/gi,'_');
    link.href=url;
    link.download='library-pass-'+(studentName||'student')+'.png';
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(function(){URL.revokeObjectURL(url);},60000);
    status.textContent='Downloaded: both standard-size ID cards on Letter paper. Print at 100% / Actual size, not Fit to page.';
  }catch(error){
    console.error('Could not download the student pass image:',error);
    status.textContent=error.message||'Could not create the pass image. Please try again.';
  }finally{
    button.disabled=false;
  }
};
function initPassSignatures(){
  document.querySelectorAll('.pass-signature-canvas').forEach(function(canvas){
    canvas.width=1200;
    canvas.height=128;
    var context=canvas.getContext('2d');
    context.strokeStyle='#174f37';
    context.lineWidth=4;
    context.lineCap='round';
    context.lineJoin='round';
    var drawing=false;
    function point(event){
      var bounds=canvas.getBoundingClientRect();
      return {
        x:(event.clientX-bounds.left)*canvas.width/bounds.width,
        y:(event.clientY-bounds.top)*canvas.height/bounds.height
      };
    }
    canvas.addEventListener('pointerdown',function(event){
      drawing=true;
      canvas.setPointerCapture(event.pointerId);
      var p=point(event);
      context.beginPath();
      context.moveTo(p.x,p.y);
      event.preventDefault();
    });
    canvas.addEventListener('pointermove',function(event){
      if(!drawing)return;
      var p=point(event);
      context.lineTo(p.x,p.y);
      context.stroke();
      event.preventDefault();
    });
    canvas.addEventListener('pointerup',function(){drawing=false;});
    canvas.addEventListener('pointercancel',function(){drawing=false;});
  });
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initPassSignatures);
else initPassSignatures();
</script>
<?php }