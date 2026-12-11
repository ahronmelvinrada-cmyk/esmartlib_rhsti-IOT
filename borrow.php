<?php
require 'config.php';
require 'Ui2026.PHP';
auth();
ensure_teacher_schema($pdo);
$historyLimit=(($_GET['download']??'')==='history')?'':' LIMIT 200';
$history=$pdo->query("SELECT COALESCE(s.student_no,t.teacher_no) AS borrower_no,
  COALESCE(s.name,t.name) AS borrower_name,CASE WHEN r.teacher_id IS NULL THEN 'Student' ELSE 'Teacher' END AS borrower_type,
  b.title,r.borrowed_at,r.due_date,r.returned_at
  FROM borrowings r
  LEFT JOIN students s ON s.id=r.student_id
  LEFT JOIN teachers t ON t.id=r.teacher_id
  JOIN books b ON b.id=r.book_id
  ORDER BY r.borrowed_at DESC,r.id DESC".$historyLimit)->fetchAll();
if (($_GET['download'] ?? '') === 'history') {
  require_once 'export_helper.php';
  $exportRows=[];
  foreach($history as $r){
    $returned=!empty($r['returned_at']);
    $late=!empty($r['due_date'])&&($returned
      ? substr($r['returned_at'],0,10)>$r['due_date']
      : $r['due_date']<date('Y-m-d'));
    $status=$returned?($late?'Returned late':'Returned'):($late?'Overdue':'Borrowed');
    $exportRows[]=[
      $r['borrower_no'],$r['borrower_name'].' ('.$r['borrower_type'].')',$r['title'],
      'Borrowed: '.date('M j, Y · h:i A',strtotime($r['borrowed_at'])),
      $r['due_date']?'Due: '.date('M j, Y',strtotime($r['due_date'])):'',
      $returned?'Returned: '.date('M j, Y · h:i A',strtotime($r['returned_at'])):'',$status
    ];
  }
  export_excel_download('Borrow_History',
    ['Borrower ID','Borrower','Book','Borrowed','Due','Returned','Status'],$exportRows);
}
head('Borrow Books (QR Scan)');
ui_css();
?>
<style>
.pg .steps{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin:0 0 18px}
.pg .step{display:inline-flex;align-items:center;gap:10px;padding:8px 16px 8px 8px;border-radius:999px;background:#f1f5f3;color:var(--mute);font-weight:700;font-size:13px;transition:all .3s}
.pg .step i{width:26px;height:26px;border-radius:50%;background:#dfe8e2;color:var(--mute);display:grid;place-items:center;font-style:normal;font-size:13px}
.pg .step.on{background:var(--leaf);color:var(--gd)}
.pg .step.on i{background:var(--g);color:#fff}
.pg .step.done i{background:#10b981;color:#fff}
.pg .whocard{display:flex;align-items:center;gap:16px;flex-wrap:wrap}
.pg .av{width:56px;height:56px;border-radius:18px;background:linear-gradient(135deg,#2a9d5c,var(--g));color:#fff;display:grid;place-items:center;font-size:22px;font-weight:800;flex:none;overflow:hidden}
.pg .av img{width:100%;height:100%;object-fit:cover}
.pg .av.off{background:#e3eae5;color:var(--mute)}
.pg .whocard .nm{font-size:18px;font-weight:800;letter-spacing:-.02em;line-height:1.2}
.pg .whocard .sub{color:var(--mute);font-size:13px;margin-top:2px}
.pg .loans{margin-left:auto;text-align:center;background:var(--leaf);border-radius:16px;padding:10px 20px}
.pg .loans b{display:block;font-size:26px;line-height:1;font-weight:800;color:var(--gd)}
.pg .loans small{color:var(--mute);font-size:12px;font-weight:600}
.pg .history-heading{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.pg .history-heading .ph{margin:0}
.pg .history-heading .badge{margin-left:auto}
.pg .print-heading{display:none}
.pg .pill{display:inline-block}
.pg #reader{position:relative}
.pg .borrow-face-overlay-wrap{position:absolute;z-index:5;overflow:hidden;pointer-events:none}
.pg .borrow-face-overlay{position:absolute;inset:0;width:100%;height:100%;pointer-events:none}
@media print{
  .pg>.noprint{display:none!important}
  .pg .print-history{display:block!important;overflow:visible!important;border:0!important;padding:0!important;break-inside:auto!important}
  .pg .print-history .ph{display:none!important}
  .pg .print-history .tw{overflow:visible!important;margin:0;padding:0}
  .pg .print-heading{display:block!important;margin:0 0 14px}
  .pg .print-heading h2{margin:0;font-size:20px}
  .pg .print-history table{width:100%;min-width:0;font-size:10px;border-collapse:collapse;border-spacing:0}
  .pg .print-history th,.pg .print-history td{padding:6px;border:1px solid #999}
  .pg .print-history th{background:#eee!important;color:#111!important}
  .pg .print-history .pill{background:transparent!important;color:#111!important;padding:0}
  .pg .print-history tr{break-inside:avoid}
}
</style>
<div class="pg">

<div class="card scan noprint">
  <div class="ph"><span class="pico"><?=ic('books')?></span><div><h3>Borrow books</h3><p>Run <b>scan-bridge.py</b>; opening this page switches the ESP32 to <b>borrow</b> mode by itself (2 long blinks). Scan the student QR or teacher pass first, then scan each book QR with the GM65. Keep this page open for results.</p></div></div>
  <div class="steps">
    <span class="step on" id="s1"><i>1</i>Scan student QR or teacher pass</span>
    <span class="step" id="s2"><i>2</i>Scan each book QR</span>
  </div>
  <div class="scanwrap"><?=ic('scan')?><input id="scan" class="big" placeholder="Manual fallback: scan QR here..." autocomplete="off" autofocus></div>
  <div class="fact">
    <button id="reset" type="button" class="ghost"><?=ic('user')?>New Borrower</button>
  </div>
  <p id="tx-live" class="tx-live" role="status" aria-live="polite">Connecting to the scanner feed...</p>
  <p id="cam-status" class="cam-status" role="status" aria-live="polite">ESP32 borrow mode: scan an ID first, then a book.</p>
</div>

<div class="card noprint" id="who"><div class="whocard"><div class="av off"><?=ic('user')?></div><div><div class="nm">No borrower scanned yet.</div><div class="sub">Scan a student QR or teacher pass to begin.</div></div></div></div>

<div id="log" class="noprint"></div>
<div class="card print-history">
  <div class="history-heading">
    <div class="ph"><span class="pico"><?=ic('history')?></span><div><h3>Borrow History</h3><p>All borrowed books and their return status.</p></div></div>
    <span class="badge" id="history-count"><?=count($history)?> record<?=count($history)==1?'':'s'?></span>
    <a class="btn ghost noprint" href="history.php?type=borrow"><?=ic('history')?>All History</a>
    <a class="btn ghost noprint" href="?download=history"><?=ic('download')?>Download History (Excel)</a>
  </div>
  <div class="print-heading">
    <h2>Borrow History</h2>
    <div>Printed <?=h(date('M j, Y · h:i A'))?></div>
  </div>
  <div class="tw">
    <table>
      <tr><th>Borrower ID</th><th>Borrower</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Status</th></tr>
      <tbody id="history-rows">
      <?php foreach($history as $r):
        $returned=!empty($r['returned_at']);
        $late=!empty($r['due_date'])&&($returned
          ? substr($r['returned_at'],0,10)>$r['due_date']
          : $r['due_date']<date('Y-m-d'));
        $status=$returned?($late?'Returned late':'Returned'):($late?'Overdue':'Borrowed');
        $statusClass=$late?'late':($returned?'ok':'out');
      ?>
      <tr>
        <td><?=h($r['borrower_no'])?></td>
        <td><?=h($r['borrower_name'])?> <small class="muted">(<?=h($r['borrower_type'])?>)</small></td>
        <td><?=h($r['title'])?></td>
        <td class="muted"><?=h(date('M j, Y · h:i A',strtotime($r['borrowed_at'])))?></td>
        <td class="muted"><?= $r['due_date']?h(date('M j, Y',strtotime($r['due_date']))):'—' ?></td>
        <td><?= $returned?h(date('M j, Y · h:i A',strtotime($r['returned_at']))):'—' ?></td>
        <td><span class="pill <?=$statusClass?>"><?=h($status)?></span></td>
      </tr>
      <?php endforeach;?>
      <?php if(!$history):?><tr><td colspan="7" class="muted" style="text-align:center;padding:28px">No borrow history recorded yet.</td></tr><?php endif;?>
      </tbody>
    </table>
  </div>
</div>

</div>
<?php foot('<script src="scan-sound.js" defer></script><script src="scan-mode.js" data-mode="borrow" defer></script><script src="scan-tx.js" data-mode="borrow" defer></script><script>
let borrower=null;
const EMPTY=\'<div class="whocard"><div class="av off">?</div><div><div class="nm">No borrower scanned yet.</div><div class="sub">Scan a student QR or teacher pass to begin.</div></div></div>\';
function steps(on){s1.className="step"+(on?" done":" on");s2.className="step"+(on?" on":"");}
async function handle(v){
  ScanTx.unlock();
 const isBookCode=v.startsWith("BOOK:")||v.startsWith("BK:");
 if(v.startsWith("STU:")||v.startsWith("TCH:")||!borrower&&!isBookCode){const r=await api("student",{code:v});flash(r.ok,r.msg);if(!r.ok)ScanTx.sound("error");
  if(r.ok){borrower=(r.borrower_type==="teacher"?"TCH:":"STU:")+r.borrower_code;
   var profilePhoto=r.profile&&r.profile.photo;
   var validProfilePhoto=profilePhoto&&/^(uploads\\/students|uploads\\/teachers)\\//.test(profilePhoto)&&profilePhoto.indexOf("..")===-1;
   var borrowerAvatar=validProfilePhoto
     ?\'<img src="\'+esc(profilePhoto)+\'" alt="\'+esc(r.profile.name||"Borrower profile")+\'">\'
     :esc((r.student.name||"?").trim().charAt(0).toUpperCase());
   who.innerHTML=\'<div class="whocard"><div class="av">\'+borrowerAvatar+\'</div><div><div class="nm">\'+esc(r.student.name)+\'</div><div class="sub">\'+esc(r.borrower_type==="teacher"?"Teacher pass · ":"Student ID · ")+esc(r.borrower_code)+\'</div></div><div class="loans"><b>\'+esc(String(r.active))+\'</b><small>Active loans</small></div></div>\';
   steps(true);
   ScanTx.sound("identified");ScanTx.popup({kind:"info",title:"Borrower identified",message:"Ready to scan books for this borrower.",name:(r.profile&&r.profile.name)||r.student.name,id:r.borrower_code,photo:validProfilePhoto?profilePhoto:""});}return;}
 if(!borrower){flash(false,"Scan a student QR or teacher pass first.");return;}
 const r=await api("borrow",{student:borrower,code:v});
 flash(r.ok,r.ok?"QR SCAN COMPLETE — "+r.msg:r.msg);
 if(!r.ok)ScanTx.sound("error");
 if(r.ok){
  const body=document.getElementById("history-rows");
  const empty=body.querySelector("td[colspan]");
  if(empty)empty.parentElement.remove();
  const row=document.createElement("tr");
  const values=[
   [r.student_no,""],[r.student_name+" ("+(r.borrower_type==="teacher"?"Teacher":"Student")+")",""],[r.title,""],
   [r.borrowed_display,"muted"],[r.due_display,"muted"],["—",""],
   ["Borrowed","pill out"]
  ];
  values.forEach(([value,className])=>{const cell=document.createElement("td");cell.textContent=value;cell.className=className;row.appendChild(cell);});
  body.prepend(row);
  const count=body.querySelectorAll("tr").length;
  document.getElementById("history-count").textContent=count+" record"+(count===1?"":"s");
  ScanTx.sound("ok");ScanTx.popup({kind:"ok",title:"Book borrowed",message:"Loan recorded successfully.",name:(r.profile&&r.profile.name)||r.student_name,id:r.student_no,photo:(r.profile&&r.profile.photo)||"",detail:r.title,detail2:r.due_display?"Due "+r.due_display:"No due date"});
 }}
let borrowFaceGeneration=0;
let borrowFaceTimer=null;
let borrowFaceBusy=false;
let borrowFaceStatusMode="";
function setBorrowFaceStatus(message,mode){
 document.getElementById("cam-status").textContent=message;
 borrowFaceStatusMode=mode||"";
}
function stopBorrowFaceReader(){
 borrowFaceGeneration++;
 if(borrowFaceTimer){clearInterval(borrowFaceTimer);borrowFaceTimer=null;}
 document.querySelectorAll("#reader .borrow-face-overlay-wrap").forEach(element=>element.remove());
}
async function startBorrowFaceReader(video,box){
 stopBorrowFaceReader();
 const generation=borrowFaceGeneration;
 const overlayWrap=document.createElement("div");
 overlayWrap.className="borrow-face-overlay-wrap";
 const overlay=document.createElement("canvas");
 overlay.className="borrow-face-overlay";
 const context=overlay.getContext("2d");
 overlayWrap.appendChild(overlay);
 box.appendChild(overlayWrap);
 const positionOverlay=()=>{
  const readerRect=box.getBoundingClientRect(),videoRect=video.getBoundingClientRect();
  overlayWrap.style.left=(videoRect.left-readerRect.left)+"px";
  overlayWrap.style.top=(videoRect.top-readerRect.top)+"px";
  overlayWrap.style.width=videoRect.width+"px";
  overlayWrap.style.height=videoRect.height+"px";
 };
 positionOverlay();
 setBorrowFaceStatus("QR camera is ready. Loading student face recognition...","loading");
 try{
  await loadExternalScript("assets/vendor/face-api/face-api.min.js","faceapi","The local face-recognition library could not be loaded.");
  const modelLoads=[];
  if(!faceapi.nets.tinyFaceDetector.isLoaded)modelLoads.push(faceapi.nets.tinyFaceDetector.loadFromUri("assets/vendor/face-api/model"));
  if(!faceapi.nets.faceLandmark68Net.isLoaded)modelLoads.push(faceapi.nets.faceLandmark68Net.loadFromUri("assets/vendor/face-api/model"));
  if(!faceapi.nets.faceRecognitionNet.isLoaded)modelLoads.push(faceapi.nets.faceRecognitionNet.loadFromUri("assets/vendor/face-api/model"));
  await Promise.all(modelLoads);
  const response=await api("face_students",{});
  if(!response.ok)throw new Error(response.msg||"Could not load registered faces.");
  if(generation!==borrowFaceGeneration)return;
  const labeled=[];
  for(const student of response.students||[]){
   try{
    const descriptor=JSON.parse(student.face_descriptor||"null");
    if(Array.isArray(descriptor)&&descriptor.length===128){
     labeled.push(new faceapi.LabeledFaceDescriptors(String(student.id),[Float32Array.from(descriptor)]));
    }
   }catch(error){console.error("Could not read the face profile for "+student.name,error);}
  }
  if(!labeled.length){
   setBorrowFaceStatus("QR works as usual. No student faces are registered yet.","no-profiles");
   return;
  }
  if(generation!==borrowFaceGeneration)return;
  const matcher=new faceapi.FaceMatcher(labeled,.48);
  setBorrowFaceStatus("Scan a borrower QR or let a registered student look at the camera.","ready");
  borrowFaceTimer=setInterval(async()=>{
   if(generation!==borrowFaceGeneration||borrowFaceBusy||window.scanFeedbackOpen||borrower||video.readyState<2)return;
   borrowFaceBusy=true;
   try{
    const result=await faceapi.detectSingleFace(video,new faceapi.TinyFaceDetectorOptions({inputSize:256,scoreThreshold:.5})
     ).withFaceLandmarks().withFaceDescriptor();
    if(generation!==borrowFaceGeneration||!video.isConnected)return;
    positionOverlay();
    const detection=result?result.detection:null;
    const width=video.clientWidth,height=video.clientHeight;
    if(width&&height){
     if(overlay.width!==width||overlay.height!==height){overlay.width=width;overlay.height=height;}
     context.clearRect(0,0,width,height);
     context.lineWidth=Math.max(3,width*.006);
     context.lineCap="round";
     context.strokeStyle=detection?"#50f0b5":"rgba(255,255,255,.82)";
     if(detection){
      const scale=Math.max(width/video.videoWidth,height/video.videoHeight);
      const offsetX=(video.videoWidth*scale-width)/2,offsetY=(video.videoHeight*scale-height)/2;
      const faceBox=detection.box;
      const x=faceBox.x*scale-offsetX,y=faceBox.y*scale-offsetY,w=faceBox.width*scale,h=faceBox.height*scale;
      const corner=Math.min(w,h)*.2;
      context.beginPath();
      context.moveTo(x,y+corner);context.lineTo(x,y);context.lineTo(x+corner,y);
      context.moveTo(x+w-corner,y);context.lineTo(x+w,y);context.lineTo(x+w,y+corner);
      context.moveTo(x+w,y+h-corner);context.lineTo(x+w,y+h);context.lineTo(x+w-corner,y+h);
      context.moveTo(x+corner,y+h);context.lineTo(x,y+h);context.lineTo(x,y+h-corner);
      context.stroke();
     }else{
      context.setLineDash([12,10]);
      context.beginPath();context.ellipse(width*.5,height*.48,width*.23,height*.36,0,0,Math.PI*2);context.stroke();
      context.setLineDash([]);
     }
    }
    if(result){
     const match=matcher.findBestMatch(result.descriptor);
     if(match.label!=="unknown"){
      const student=response.students.find(person=>String(person.id)===match.label);
      if(student){
       setBorrowFaceStatus("Face recognized: "+student.name+". Loading borrower details...","recognized");
       await handle("STU:"+student.student_no);
      }
     }else if(borrowFaceStatusMode!=="unknown"){
      setBorrowFaceStatus("Face not registered. Scan a student QR or teacher pass.","unknown");
     }
    }else if(borrowFaceStatusMode!=="ready"){
     setBorrowFaceStatus("Scan a borrower QR or let a registered student look at the camera.","ready");
    }
   }catch(error){
    if(generation===borrowFaceGeneration){
     setBorrowFaceStatus("QR scanning remains available; face reading failed: "+(error.message||"unknown error"),"error");
     console.error("Borrow face recognition failed:",error);
    }
   }finally{borrowFaceBusy=false;}
  },500);
 }catch(error){
  if(generation===borrowFaceGeneration){
   setBorrowFaceStatus("QR scanning remains available; face reader could not start: "+(error.message||"unknown error"),"error");
   console.error("Borrow face reader could not start:",error);
  }
 }
}
document.addEventListener("qr-camera-started",event=>{
 if(event.detail.id!=="reader")return;
 const video=event.detail.box.querySelector("video");
 if(video)startBorrowFaceReader(video,event.detail.box);
 else setBorrowFaceStatus("QR camera is ready, but face preview is unavailable.","error");
});
document.addEventListener("qr-camera-stopped",event=>{
 if(event.detail.id==="reader")stopBorrowFaceReader();
});
bindScanner(scan,handle);
reset.onclick=()=>{borrower=null;ScanTx.clearBorrower();scan.focus();};
</script>');