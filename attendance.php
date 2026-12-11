<?php require 'config.php';require 'Ui2026.PHP';auth();
photo_col($pdo);
$todayStart=date('Y-m-d 00:00:00');
$tomorrowStart=date('Y-m-d 00:00:00',strtotime('+1 day'));
$todayRows=$pdo->prepare("SELECT s.name,s.student_no,s.photo,s.grade,s.section,a.time_in,a.time_out FROM attendance a JOIN students s ON s.id=a.student_id WHERE a.time_in>=? AND a.time_in<? ORDER BY a.id DESC");
$todayRows->execute([$todayStart,$tomorrowStart]);
$rows=$todayRows->fetchAll();
head('Time-In / Time-Out');ui_css();?>
<style>
.attendance-student{display:flex;align-items:center;gap:12px;min-width:190px}
.attendance-student .pav{width:42px;height:42px;font-size:16px}
.attendance-popup[hidden]{display:none}
.attendance-popup{position:fixed;inset:0;z-index:1000;display:grid;place-items:center;padding:20px;background:rgba(8,24,15,.72);backdrop-filter:blur(5px)}
.attendance-popup-card{width:min(100%,440px);padding:30px 24px;text-align:center;background:var(--card);border:1px solid var(--line);border-radius:24px;box-shadow:0 24px 80px rgba(0,0,0,.3);animation:attendance-pop .25s ease-out}
.attendance-popup-card .pav{width:112px;height:112px;margin:0 auto 16px;font-size:42px}
.attendance-popup-card h2{margin:0 0 6px;font-size:25px;color:var(--g)}
.attendance-popup-card p{margin:0 0 20px;color:var(--mute)}
.attendance-popup-card .attendance-popup-name{display:block;margin:0 0 8px;font-size:21px;font-weight:800;overflow-wrap:anywhere}
.attendance-popup-id{display:inline-block;padding:8px 14px;border-radius:999px;background:var(--leaf);color:var(--gd);font-weight:700}
.attendance-popup-close{width:100%;margin-top:22px!important}
.attendance-sound-status{min-height:1em;margin:8px 0 0;text-align:center;color:var(--mute);font-size:12px}
#attendance-sound-enable[hidden]{display:none}
@keyframes attendance-pop{from{opacity:0;transform:translateY(12px) scale(.97)}to{opacity:1;transform:none}}
</style>
<div class="pg">

<div class="card scan">
  <div class="ph"><span class="pico"><?=ic('scan')?></span><div><h3>Library attendance</h3><p>Make sure <b>scan-bridge.py</b> is running; opening this page switches the ESP32 to <b>attendance</b> mode by itself (1 long blink). Then scan a student QR with the GM65. Keep this page open for attendance feedback. Time-Out is available 3 minutes after Time-In.</p></div></div>
  <div class="scanwrap"><?=ic('scan')?><input id="scan" class="big" placeholder="Manual fallback: scan student QR here..." autocomplete="off" autofocus></div>
  <div class="fact"><button id="attendance-sound-enable" type="button" class="ghost" hidden>Enable sound</button></div>
  <p id="attendance-sound-status" class="attendance-sound-status" role="status" aria-live="polite"></p>
  <div id="reader" hidden></div>
  <p id="cam-status" class="cam-status" role="status" aria-live="polite">ESP32 mode: attendance. Scan a student QR with the GM65.</p>
</div>

<div id="log"></div>
<div id="attendance-popup" class="attendance-popup" role="dialog" aria-modal="true" aria-labelledby="attendance-popup-title" hidden>
  <div class="attendance-popup-card">
    <div id="attendance-popup-photo"></div>
    <h2 id="attendance-popup-title"></h2>
    <p id="attendance-popup-message"></p>
    <strong id="attendance-popup-name" class="attendance-popup-name"></strong>
    <span id="attendance-popup-id" class="attendance-popup-id"></span>
    <button id="attendance-popup-close" type="button" class="attendance-popup-close">Continue</button>
  </div>
</div>

<div class="card">
  <div class="ph"><span class="pico"><?=ic('clock')?></span><div><h3>Today's attendance</h3><p><?=date('l, F j, Y')?></p></div><span class="badge" id="attendance-count"><?=count($rows)?> visit<?=count($rows)==1?'':'s'?></span><a class="btn ghost" href="history.php?type=attendance"><?=ic('clock')?>Attendance History</a></div>
  <div class="tw">
  <table id="t">
    <tr><th>Student</th><th>Section</th><th>Time-In</th><th>Time-Out</th><th>Status</th></tr>
    <?php foreach($rows as $r):?>
      <tr data-student-no="<?=h($r['student_no'])?>">
        <td><div class="attendance-student"><?=avatar($r)?><span><?=h($r['name'])?><small class="muted" style="display:block">Student ID: <?=h($r['student_no'])?></small></span></div></td>
        <td class="muted"><?=h($r['grade'].' '.$r['section'])?></td>
        <td><?=h(date('h:i A',strtotime($r['time_in'])))?></td>
        <td><?=$r['time_out']?h(date('h:i A',strtotime($r['time_out']))):'-'?></td>
        <td><span class="pill <?=$r['time_out']?'out':'in'?>"><?=$r['time_out']?'Left':'Inside'?></span></td>
      </tr>
    <?php endforeach;?>
    <?php if(!$rows):?><tr><td colspan="5" class="muted" style="text-align:center;padding:28px">No visits recorded yet today.</td></tr><?php endif;?>
  </table>
  </div>
</div>

</div>
<?php foot('<script src="scan-sound.js" defer></script><script src="scan-mode.js" data-mode="attendance" defer></script><script src="scan-feedback.js" defer></script><script>
let attendancePopupOpen=false;
const attendanceSound=new Audio("assets/applepay.mp3");
attendanceSound.preload="auto";
let attendanceSoundUnlocked=false;
const attendanceSoundStatus=document.getElementById("attendance-sound-status");
const attendanceSoundEnable=document.getElementById("attendance-sound-enable");
function showAttendanceSoundError(error){
  console.error("Attendance sound playback failed:",error);
  // Missing/unsupported mp3: the built-in chime (scan-sound.js) is used instead, no warning needed.
  if(error&&error.name&&error.name!=="NotAllowedError"){
    if(window.ScanSound)ScanSound.play("ok");
    return;
  }
  attendanceSoundStatus.textContent="Click anywhere on this page once to enable scan sounds.";
  attendanceSoundEnable.hidden=false;
}
async function prepareAttendanceAudio(){
  if(attendanceSoundUnlocked)return;
  try{
    attendanceSound.muted=true;
    await attendanceSound.play();
    attendanceSound.pause();
    attendanceSound.currentTime=0;
    attendanceSound.muted=false;
    attendanceSoundUnlocked=true;
    attendanceSoundStatus.textContent="";
    attendanceSoundEnable.hidden=true;
  }catch(error){
    attendanceSound.muted=false;
    showAttendanceSoundError(error);
  }
}
async function playAttendanceSound(){
  try{
    attendanceSound.currentTime=0;
    await attendanceSound.play();
    attendanceSoundUnlocked=true;
    attendanceSoundStatus.textContent="";
    attendanceSoundEnable.hidden=true;
  }catch(error){
    showAttendanceSoundError(error);
  }
}
attendanceSoundEnable.addEventListener("click",playAttendanceSound);
let attendancePopupTimer=null;
function closeAttendancePopup(){
  if(attendancePopupTimer)clearTimeout(attendancePopupTimer);
  attendancePopupTimer=null;
  document.getElementById("attendance-popup").hidden=true;
  attendancePopupOpen=false;
  scan.focus();
  processQueuedScannerAttendance();
}
let attendanceProcessing=false;
const attendanceScannerQueue=[];
function processQueuedScannerAttendance(){
  if(attendancePopupOpen||attendanceProcessing||!attendanceScannerQueue.length)return;
  showAttendanceResult(attendanceScannerQueue.shift());
}
async function processAttendanceRequest(createRequest){
  if(attendancePopupOpen||attendanceProcessing)return;
  attendanceProcessing=true;
  try{
    prepareAttendanceAudio();
    const r=await createRequest();
    if(!r.ok){
      flash(false,r.msg);
      if(r.cooldown_seconds){
        await stopCamera("reader");
        setFaceStatus(r.msg);
        scan.focus();
      }
      return;
    }
    await stopCamera("reader");
    showAttendanceResult(r);
  }catch(error){
    flash(false,error.message||"Could not record attendance.");
    console.error("Attendance request failed:",error);
  }finally{
    attendanceProcessing=false;
    processQueuedScannerAttendance();
  }
}
async function handle(v){
  await processAttendanceRequest(()=>api("attendance",{code:v}));
}
function showAttendanceResult(r){
  playAttendanceSound();
  updateAttendanceTable(r);
  attendancePopupOpen=true;
  const initials=(r.name||"?").trim().charAt(0).toUpperCase();
  const isTimeIn=r.type==="TIME-IN";
  const photo=document.getElementById("attendance-popup-photo");
  photo.innerHTML=r.photo
    ?"<img class=\\"pav\\" src=\\""+esc(r.photo)+"\\" alt=\\""+esc(r.name)+"\\">"
    :"<span class=\\"pav\\" aria-hidden=\\"true\\">"+esc(initials)+"</span>";
  document.getElementById("attendance-popup-title").textContent=isTimeIn?"Welcome to the Library!":"Thank you! Come again.";
  document.getElementById("attendance-popup-message").textContent=isTimeIn?"Have a great time studying.":"See you again soon.";
  document.getElementById("attendance-popup-name").textContent=r.name;
  document.getElementById("attendance-popup-id").textContent="School ID: "+r.student_no;
  const popup=document.getElementById("attendance-popup");
  popup.hidden=false;
  document.getElementById("attendance-popup-close").focus();
  attendancePopupTimer=setTimeout(closeAttendancePopup,2500);
}
function updateAttendanceTable(r){
  const table=document.getElementById("t");
  const activeRow=Array.from(table.querySelectorAll("tr[data-student-no]"))
    .find(row=>row.dataset.studentNo===r.student_no&&row.cells[4].querySelector(".pill.in"));
  if(r.type==="TIME-OUT"&&activeRow){
    activeRow.cells[3].textContent=r.time;
    const status=document.createElement("span");
    status.className="pill out";
    status.textContent="Left";
    activeRow.cells[4].replaceChildren(status);
    return;
  }
  const emptyRow=table.querySelector("tr td[colspan]");
  if(emptyRow)emptyRow.parentElement.remove();
  const row=table.insertRow(1);
  row.dataset.studentNo=r.student_no;
  const studentCell=row.insertCell();
  const identity=document.createElement("div");
  identity.className="attendance-student";
  const avatar=document.createElement(r.photo?"img":"span");
  avatar.className="pav";
  if(r.photo){avatar.src=r.photo;avatar.alt=r.name;}
  else{avatar.setAttribute("aria-hidden","true");avatar.textContent=(r.name||"?").trim().charAt(0).toUpperCase();}
  const details=document.createElement("span");
  details.append(document.createTextNode(r.name));
  const studentId=document.createElement("small");
  studentId.className="muted";
  studentId.style.display="block";
  studentId.textContent="Student ID: "+r.student_no;
  details.appendChild(studentId);
  identity.append(avatar,details);
  studentCell.appendChild(identity);
  const section=row.insertCell();
  section.className="muted";
  section.textContent=[r.grade,r.section].filter(Boolean).join(" ");
  row.insertCell().textContent=r.time;
  row.insertCell().textContent="-";
  const status=document.createElement("span");
  status.className="pill in";
  status.textContent="Inside";
  row.insertCell().appendChild(status);
  const count=table.querySelectorAll("tr[data-student-no]").length;
  document.getElementById("attendance-count").textContent=count+" visit"+(count===1?"":"s");
}
window.addEventListener("eslib-scan-event",event=>{
  const scanEvent=event.detail;
  if(scanEvent.mode!=="attendance"||scanEvent.status!=="ok"||
    !["in","out"].includes(scanEvent.action))return;
  if(scanEvent.age>30)return;
  const result=scanEvent.data;
  if(!result||!["TIME-IN","TIME-OUT"].includes(result.type)||
    !result.name||!result.student_no||!result.time){
    console.error("Attendance scan event is missing display details:",scanEvent);
    return;
  }
  event.preventDefault();
  attendanceScannerQueue.push(result);
  processQueuedScannerAttendance();
});
document.getElementById("attendance-popup-close").onclick=closeAttendancePopup;
bindScanner(scan,handle);
// Scans from the ESP32 are not clicks. Unlock audio on the first click/key press anywhere on the page.
["pointerdown","keydown"].forEach(name=>document.addEventListener(name,()=>{prepareAttendanceAudio();},{capture:true}));

let faceRunning=false;
let faceBusy=false;
let faceMatchLast="";
let faceMatchTime=0;
let faceTimer=null;
let faceGeneration=0;
let faceMatcher=null;

function setFaceStatus(message){
  document.getElementById("cam-status").textContent=message;
}

function stopFaceAttendance(){
  faceGeneration++;
  faceRunning=false;
  faceMatcher=null;
  if(faceTimer){clearInterval(faceTimer);faceTimer=null;}
}

async function startFaceAttendance(video){
  stopFaceAttendance();
  const generation=faceGeneration;
  setFaceStatus("Camera is on. QR works now; loading face recognition...");
  try{
    await loadExternalScript("assets/vendor/face-api/face-api.min.js","faceapi","The local face-recognition library could not be loaded.");
    if(!faceapi.nets.tinyFaceDetector.isLoaded)await faceapi.nets.tinyFaceDetector.loadFromUri("assets/vendor/face-api/model");
    if(!faceapi.nets.faceLandmark68Net.isLoaded)await faceapi.nets.faceLandmark68Net.loadFromUri("assets/vendor/face-api/model");
    if(!faceapi.nets.faceRecognitionNet.isLoaded)await faceapi.nets.faceRecognitionNet.loadFromUri("assets/vendor/face-api/model");

    const r=await api("face_students",{});
    if(!r.ok)throw new Error(r.msg||"Could not load registered faces.");
    if(generation!==faceGeneration)return;

    const labeled=[];
    for(const student of r.students){
      try{
        if(!student.face_descriptor)continue;
        const stored=JSON.parse(student.face_descriptor);
        if(!Array.isArray(stored)||stored.length!==128)continue;
        labeled.push(new faceapi.LabeledFaceDescriptors(String(student.id),[Float32Array.from(stored)]));
      }catch(error){
        console.error("Could not load face profile for "+student.name,error);
      }
    }
    if(!labeled.length){
      setFaceStatus("QR scanner is ready. No student faces are registered yet.");
      return;
    }
    if(generation!==faceGeneration)return;
    faceMatcher=new faceapi.FaceMatcher(labeled,.48);
    faceRunning=true;
    setFaceStatus("Camera is ready for QR and face recognition. Look toward the camera.");

    faceTimer=setInterval(async()=>{
      if(!faceRunning||faceBusy||attendancePopupOpen||attendanceProcessing||video.readyState<2)return;
      faceBusy=true;
      try{
        const detection=await faceapi.detectSingleFace(video,new faceapi.TinyFaceDetectorOptions({inputSize:256,scoreThreshold:.5}))
          .withFaceLandmarks().withFaceDescriptor();
        if(!faceRunning||generation!==faceGeneration)return;
        if(detection){
          const match=faceMatcher.findBestMatch(detection.descriptor);
          if(match.label!=="unknown"){
            const now=Date.now();
            if(match.label===faceMatchLast&&now-faceMatchTime<4000)return;
            faceMatchLast=match.label;faceMatchTime=now;
            const matched=r.students.find(student=>String(student.id)===match.label);
            if(matched){
              setFaceStatus("Recognized "+matched.name+". Recording attendance...");
              await processAttendanceRequest(()=>api("attendance_face",{student_id:match.label}));
            }
          }else{
            setFaceStatus("Camera is ready for QR and face recognition.");
          }
        }
      }catch(error){
        console.error("Face recognition scan failed:",error);
      }finally{
        faceBusy=false;
      }
    },500);
  }catch(error){
    if(generation===faceGeneration){
      faceRunning=false;
      setFaceStatus("QR scanner is ready. Face recognition could not start: "+(error.message||"unknown error"));
      console.error("Face recognition could not start:",error);
    }
  }
}

document.addEventListener("qr-camera-started",event=>{
  if(event.detail.id!=="reader")return;
  const video=event.detail.box.querySelector("video");
  if(video)startFaceAttendance(video);
  else setFaceStatus("QR scanner is ready, but its camera preview is unavailable for face recognition.");
});
document.addEventListener("qr-camera-stopped",event=>{
  if(event.detail.id==="reader")stopFaceAttendance();
});</script>');