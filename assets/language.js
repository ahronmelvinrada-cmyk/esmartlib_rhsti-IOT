(function(){
  "use strict";

  var pairs=[
    ["Dashboard","Dashboard"],["Students","Mga Mag-aaral"],["Teachers","Mga Guro"],["Books","Mga Libro"],
    ["Borrow","Pahiram"],["Return","Isauli"],["Attendance","Attendance"],["History","Kasaysayan"],
    ["My Account","Aking Account"],["Requests","Mga Kahilingan"],["Password resets","Pag-reset ng Password"],
    ["Settings","Mga Setting"],["My Dashboard","Aking Dashboard"],["My Pass","Aking Pass"],
    ["Booking","Pagpapareserba"],["My Borrowed","Mga Hiniram Ko"],["My History","Kasaysayan Ko"],
    ["My Profile","Aking Profile"],["Teacher Pass","Pass ng Guro"],["Log out","Mag-log out"],
    ["Admin account","Admin account"],["Librarian account","Librarian account"],["Student account","Student account"],
    ["Teacher account","Teacher account"],["Appearance","Hitsura"],["Email Logs","Mga Email Log"],
    ["Test Email","Subukan ang Email"],["Student Profile","Profile ng Mag-aaral"],
    ["Borrow Books (QR Scan)","Pahiram ng Libro (QR Scan)"],["Return Books (QR Scan)","Isauli ang Libro (QR Scan)"],
    ["Time-In / Time-Out","Time-In / Time-Out"],["Books Catalog","Catalog ng mga Libro"],
    ["Library info","Impormasyon ng Library"],["Online book bookings","Online na Pagpapareserba ng Libro"],
    ["Password reset requests","Mga Kahilingan sa Pag-reset ng Password"],
    ["Search","Maghanap"],["Search...","Maghanap..."],["Search students","Maghanap ng mag-aaral"],
    ["Search books","Maghanap ng libro"],["Search title, author or accession no...","Maghanap ng pamagat, may-akda o accession no..."],
    ["Add","Magdagdag"],["Add Student","Magdagdag ng Mag-aaral"],["Add Book","Magdagdag ng Libro"],
    ["Add Teacher","Magdagdag ng Guro"],["Save","I-save"],["Save changes","I-save ang mga pagbabago"],
    ["Save password","I-save ang password"],["Cancel","Kanselahin"],["Delete","Burahin"],["Edit","I-edit"],
    ["Update","I-update"],["Close","Isara"],["Continue","Magpatuloy"],["Continue scanning","Magpatuloy sa pag-scan"],
    ["Submit","Ipasa"],["Send","Ipadala"],["Send reply","Ipadala ang tugon"],["Approve","Aprubahan"],
    ["Decline","Tanggihan"],["Print","I-print"],["Download","I-download"],["Export","I-export"],
    ["Import from CSV","Mag-import mula sa CSV"],["Select all books","Piliin ang lahat ng libro"],
    ["Use Camera","Gamitin ang Camera"],["Choose camera","Pumili ng camera"],["Show password","Ipakita ang password"],
    ["Hide password","Itago ang password"],["Current password","Kasalukuyang password"],
    ["New password","Bagong password"],["Confirm new password","Kumpirmahin ang bagong password"],
    ["Repeat new password","Ulitin ang bagong password"],["Password","Password"],["Username","Username"],
    ["Student ID","Student ID"],["Student ID Number","Student ID Number"],["Full name","Buong pangalan"],
    ["Name","Pangalan"],["Email address","Email address"],["Gender","Kasarian"],["Grade","Baitang"],
    ["Track","Track"],["Strand","Strand"],["Section","Seksyon"],["Role","Role"],["Librarian","Librarian"],
    ["Admin","Admin"],["Teacher","Guro"],["Student","Mag-aaral"],["Book","Libro"],["Author","May-akda"],
    ["Category","Kategorya"],["Quantity","Dami"],["Available","Available"],["Borrowed","Hiniram"],
    ["Status","Status"],["Date","Petsa"],["Time-In","Time-In"],["Time-Out","Time-Out"],
    ["Requested","Petsa ng Kahilingan"],["Message","Mensahe"],["Reply / action","Tugon / aksyon"],
    ["Actions","Mga Aksyon"],["Select","Pumili"],["All","Lahat"],["Pending","Nakabinbin"],
    ["Approved","Naaprubahan"],["Declined","Tinanggihan"],["Returned","Naibalik"],["Overdue","Lampas sa takdang araw"],
    ["Inside","Nasa loob"],["Left","Umalis"],["Accepted","Tinanggap"],["Failed","Nabigo"],
    ["No records found.","Walang nahanap na record."],["No records yet.","Wala pang record."],
    ["No students found.","Walang nahanap na mag-aaral."],["No books found.","Walang nahanap na libro."],
    ["No visits recorded yet today.","Wala pang naitalang pagbisita ngayong araw."],
    ["No email records yet.","Wala pang email record."],["No booking requests in this view.","Walang booking request sa view na ito."],
    ["No borrow history recorded yet.","Wala pang naitalang kasaysayan ng paghiram."],
    ["No matching students.","Walang tumutugmang mag-aaral."],["Try a different search or add a new book above.","Subukan ang ibang paghahanap o magdagdag ng bagong libro sa itaas."],
    ["Forgot password?","Nakalimutan ang password?"],["Back to sign in","Bumalik sa pag-login"],
    ["Confirm password","Kumpirmahin ang password"],["Enter your Student ID number","Ilagay ang iyong Student ID number"],
    ["Last name, First name, Middle name","Apelyido, Pangalan, Gitnang pangalan"],
    ["Use numbers only, without dashes or symbols.","Numero lamang ang gamitin, walang gitling o simbolo."],
    ["RHSTI school logo","Logo ng RHSTI"],["School information","Impormasyon ng paaralan"],
    ["Account navigation","Pag-navigate sa account"],["Account options","Mga opsyon ng account"],
    ["Request a reset code","Humiling ng reset code"],["Reset password","I-reset ang password"],
    ["Six-digit code from admin","Anim na digit na code mula sa admin"],["Forgot password","Nakalimutan ang password"],
    ["Change password","Palitan ang password"],["Set your new password","Magtakda ng bagong password"],
    ["Create student account","Gumawa ng student account"],["Create Account","Gumawa ng Account"],
    ["Enter your school details and create a password for your account.","Ilagay ang impormasyon sa paaralan at gumawa ng password para sa iyong account."],
    ["Enter your student ID","Ilagay ang iyong Student ID"],["Enter your password","Ilagay ang iyong password"],
    ["Register Student","Irehistro ang Mag-aaral"],["Register","Magparehistro"],["Sign in","Mag-login"],
    ["Your school library, one scan away.","Nasa isang scan lang ang school library mo."],
    ["Borrow, return and time-in with a QR code. Everything the library needs, in one clean dashboard.","Magpahiram, magsauli at mag-time-in gamit ang QR code. Nasa iisang maayos na dashboard ang kailangan ng library."],
    ["QR borrow & return","QR na pagpapahiram at pagsasauli"],["Scan the student, then the book. Done.","I-scan ang mag-aaral, kasunod ang libro. Tapos na."],
    ["Library attendance","Attendance sa library"],["Automatic time-in and time-out.","Awtomatikong pagtatala ng time-in at time-out."],
    ["Live dashboard","Live na dashboard"],["Overdue alerts and weekly activity.","Mga alerto sa overdue at lingguhang aktibidad."],
    ["Home","Home"],["Your username is your Student ID. Ask the library staff if something is wrong.","Ang username mo ay ang iyong Student ID. Magtanong sa library staff kung may problema."],
    ["Open my teacher pass","Buksan ang teacher pass ko"],["Today's attendance","Attendance ngayong araw"],
    ["Attendance History","Kasaysayan ng Attendance"],["Borrow books","Magpahiram ng libro"],
    ["Use a USB scanner (cursor stays in the box) or the camera.","Gumamit ng USB scanner (panatilihin ang cursor sa kahon) o camera."],
    ["Scan each book QR","I-scan ang QR ng bawat libro"],["Scan a student QR or teacher pass to begin.","I-scan ang QR ng mag-aaral o teacher pass para magsimula."],
    ["All History","Lahat ng Kasaysayan"],["Borrow History","Kasaysayan ng Paghiram"],
    ["Book details","Detalye ng Libro"],["Copies","Mga Kopya"],["Add many books at once.","Magdagdag ng maraming libro nang sabay-sabay."],
    ["Download Book Records (Excel)","I-download ang mga Record ng Libro (Excel)"],
    ["Library attendance scan","Pag-scan ng library attendance"],["First scan = Time-In, next scan = Time-Out.","Unang scan = Time-In, susunod na scan = Time-Out."],
    ["For your security, please replace your temporary password before continuing.","Para sa iyong seguridad, palitan muna ang pansamantalang password bago magpatuloy."],
    ["Choose a new password for your account.","Pumili ng bagong password para sa iyong account."],
    ["At least 8 characters, with a letter and a number. Do not use your ID or share your password.","Hindi bababa sa 8 character, na may letra at numero. Huwag gamitin ang ID mo o ibahagi ang password."],
    ["Forgot password?","Nakalimutan ang password?"],["Request a one-time reset code from the administrator. The code expires after 10 minutes.","Humingi ng one-time reset code sa administrator. Mag-e-expire ang code pagkalipas ng 10 minuto."],
    ["Username / Student ID","Username / Student ID"],["Request a reset code","Humiling ng reset code"],
    ["Book Request Approved","Naaprubahan ang Kahilingan sa Libro"],["Book Request Update","Update sa Kahilingan sa Libro"],
    ["Previous reply:","Naunang tugon:"],["shown","ipinakita"],["records","mga record"],["record","record"],
    ["Active loans","Mga Aktibong Hiram"],["Library visits today","Mga pagbisita sa library ngayong araw"],
    ["Available vs. borrowed","Available at hiniram"],["Current copy status, including reserved copies.","Kasalukuyang status ng mga kopya, kasama ang mga nakareserba."],
    ["Clear search","I-clear ang paghahanap"],["Search results for","Mga resulta ng paghahanap para sa"],
    ["Manage Students","Pamahalaan ang mga Mag-aaral"],["My Account","Aking Account"],["Library Management System","Library Management System"],
    ["Total Book Titles","Kabuuang Pamagat ng Libro"],["Total Book Copies","Kabuuang Kopya ng Libro"],
    ["Registered Students","Mga Rehistradong Mag-aaral"],["Registered Teachers","Mga Rehistradong Guro"],
    ["Available Books","Mga Available na Libro"],["Books Currently Borrowed","Mga Kasalukuyang Hiniram na Libro"],
    ["Overdue Books","Mga Lampas na sa Takdang Araw"],["Scanned Today","Na-scan Ngayong Araw"],
    ["Library Visits Today","Mga Pagbisita sa Library Ngayong Araw"],["Pending Requests","Mga Nakabinbing Kahilingan"],
    ["unique titles in the catalog","natatanging pamagat sa catalog"],["copies recorded in inventory","mga kopyang nasa imbentaryo"],
    ["student library accounts","mga library account ng mag-aaral"],["teacher library accounts","mga library account ng guro"],
    ["available after approved reservations","available matapos ibawas ang mga aprubadong reserbasyon"],
    ["active borrowing transactions","mga aktibong transaksyon ng paghiram"],["need follow-up today","kailangang asikasuhin ngayong araw"],
    ["borrow and return transactions","mga transaksyon ng paghiram at pagsasauli"],
    ["waiting for staff review","naghihintay ng pagsusuri ng staff"],["unique titles","natatanging pamagat"],
    ["Add Student","Magdagdag ng Mag-aaral"],["Register student","Irehistro ang Mag-aaral"],
    ["Add student","Magdagdag ng mag-aaral"],["Add new student","Magdagdag ng bagong mag-aaral"],
    ["Student details","Detalye ng Mag-aaral"],["Student information","Impormasyon ng Mag-aaral"],
    ["Student ID Number","Student ID Number"],["School / library","Paaralan / library"],
    ["Library name","Pangalan ng library"],["School name","Pangalan ng paaralan"],
    ["Save library info","I-save ang impormasyon ng library"],["Library info saved.","Na-save ang impormasyon ng library."],
    ["Names shown across the system.","Mga pangalang ipinapakita sa buong system."],
    ["Add staff account","Magdagdag ng staff account"],["Create an admin or librarian login.","Gumawa ng admin o librarian na login."],
    ["Staff accounts","Mga Staff Account"],["No staff accounts found.","Walang nahanap na staff account."],
    ["Profile","Profile"],["Account settings","Mga setting ng account"],["Personal information","Personal na impormasyon"],
    ["Current password","Kasalukuyang password"],["New password","Bagong password"],
    ["Repeat new password","Ulitin ang bagong password"],["Change Password","Palitan ang Password"],
    ["Change password","Palitan ang password"],["Update profile","I-update ang profile"],
    ["Save profile","I-save ang profile"],["Save changes","I-save ang mga pagbabago"],
    ["Manage account","Pamahalaan ang account"],["Account status","Status ng account"],
    ["Active","Aktibo"],["Inactive","Hindi aktibo"],["Deactivate","I-deactivate"],["Activate","I-activate"],
    ["Book requests","Mga Kahilingan sa Libro"],["Book requests","Mga Kahilingan sa Libro"],
    ["Password resets","Mga Pag-reset ng Password"],["Reset requests","Mga Kahilingan sa Reset"],
    ["No password reset requests.","Walang kahilingan sa pag-reset ng password."],
    ["Pending requests","Mga nakabinbing kahilingan"],["All requests","Lahat ng kahilingan"],
    ["Waiting for staff","Naghihintay sa staff"],["No booking requests yet.","Wala pang kahilingan sa pagpapareserba."],
    ["Student bookings","Mga Pagpapareserba ng Mag-aaral"],["Online book bookings","Online na Pagpapareserba ng Libro"],
    ["Book Request Approved","Naaprubahan ang Kahilingan sa Libro"],["Book Request Update","Update sa Kahilingan sa Libro"],
    ["Add to booking","Idagdag sa pagpapareserba"],["Request book","Humiling ng libro"],
    ["Cancel request","Kanselahin ang kahilingan"],["Reply to student","Sumagot sa mag-aaral"],
    ["Your request has been submitted.","Naipadala na ang iyong kahilingan."],
    ["No books available.","Walang available na libro."],["No books found.","Walang nahanap na libro."],
    ["No students found.","Walang nahanap na mag-aaral."],["No teachers found.","Walang nahanap na guro."],
    ["No records found","Walang nahanap na record"],["No records yet","Wala pang record"],
    ["Showing","Ipinapakita"],["of","sa"],["Previous","Nakaraan"],["Next","Susunod"],
    ["First","Una"],["Last","Huli"],["All statuses","Lahat ng status"],["Filter","I-filter"],
    ["Sort by","Ayusin ayon sa"],["Clear","I-clear"],["Reset","I-reset"],
    ["Upload","I-upload"],["Choose file","Pumili ng file"],["Browse","Mag-browse"],
    ["Photo","Larawan"],["Profile photo","Larawan sa profile"],["Remove photo","Alisin ang larawan"],
    ["Download QR","I-download ang QR"],["Print QR","I-print ang QR"],["Show QR code","Ipakita ang QR code"],
    ["Import books","Mag-import ng mga libro"],["Export records","I-export ang mga record"],
    ["Email send logs","Mga log ng pagpapadala ng email"],["Email sending logs","Mga log ng pagpapadala ng email"],
    ["Email","Email"],["Recipient","Tatanggap"],["Subject","Paksa"],["Type","Uri"],
    ["Accepted","Tinanggap"],["Failed","Nabigo"],["Records","Mga Record"],["Date","Petsa"],
    ["Choose Grade","Pumili ng Baitang"],["Select Grade","Pumili ng Baitang"],
    ["Select a book","Pumili ng libro"],["Select a student","Pumili ng mag-aaral"],
    ["Select all","Piliin lahat"],["Select all books","Piliin lahat ng libro"],
    ["Male","Lalaki"],["Female","Babae"],["Unknown","Hindi alam"],
    ["Borrowed","Hiniram"],["Returned","Naibalik"],["Available","Available"],
    ["Approved","Naaprubahan"],["Pending","Nakabinbin"],["Declined","Tinanggihan"],
    ["Overdue","Lampas sa takdang araw"],["Complete","Kumpleto"],["Issued","Naipahiram"],
    ["Returned late","Naibalik nang huli"],["No due date","Walang takdang petsa"],
    ["Today","Ngayong araw"],["Yesterday","Kahapon"],["This week","Ngayong linggo"],
    ["This month","Ngayong buwan"],["Date range","Saklaw ng petsa"],
    ["Dashboard","Dashboard"],["Current month","Kasalukuyang buwan"],["Prior month","Nakaraang buwan"],
    ["Recent activity","Kamakailang aktibidad"],["Top books","Mga Nangungunang Libro"],
    ["Popular books","Mga Sikat na Libro"],["Low stock","Kaunti na lang ang stock"],
    ["Inventory","Imbentaryo"],["Library activity","Aktibidad sa Library"],
    ["Available vs. borrowed","Available at hiniram"],["Current copy status, including reserved copies.","Kasalukuyang status ng mga kopya, kasama ang mga nakareserba."],
    ["Search results","Mga resulta ng paghahanap"],["Search results for","Mga resulta ng paghahanap para sa"],
    ["Clear search","I-clear ang paghahanap"],["No matching students.","Walang tumutugmang mag-aaral."],
    ["Please wait","Maghintay lamang"],["Loading...","Naglo-load..."],["Loading","Naglo-load"],
    ["Please try again.","Pakisubukang muli."],["An error occurred.","Nagkaroon ng error."],
    ["Could not save your changes.","Hindi na-save ang iyong mga pagbabago."],
    ["Are you sure?","Sigurado ka ba?"],["This action cannot be undone.","Hindi na mababawi ang aksyong ito."],
    ["Confirm","Kumpirmahin"],["Yes","Oo"],["No","Hindi"],["OK","OK"],
    ["Sign in with your school library account.","Mag-login gamit ang iyong school library account."],
    ["Official library system of","Opisyal na library system ng"],
    ["For enrolled students and library staff only. Never share your password with anyone.","Para lamang ito sa mga naka-enroll na mag-aaral at library staff. Huwag ibahagi ang iyong password kaninuman."],
    ["Create student account","Gumawa ng student account"],
    ["Enter your school details and create a password for your account.","Ilagay ang impormasyon sa paaralan at gumawa ng password para sa iyong account."],
    ["Numbers only; no dashes or symbols.","Numero lamang; walang gitling o simbolo."],
    ["Use at least 8 characters, including a letter and a number.","Gumamit ng hindi bababa sa 8 character, kasama ang letra at numero."],
    ["Student registered successfully. Sign in using your Student ID and the password you created.","Matagumpay na nagparehistro. Mag-login gamit ang Student ID at password na ginawa mo."],
    ["That email address is already registered to another account.","Nagamit na ang email address na iyan sa ibang account."],
    ["Enter a valid email address for library notifications.","Maglagay ng wastong email address para sa mga abiso ng library."],
    ["Student ID and full name are required.","Kailangan ang Student ID at buong pangalan."],
    ["Student ID must contain numbers only, without dashes or symbols.","Numero lamang ang maaaring laman ng Student ID, walang gitling o simbolo."],
    ["Choose Grade 11 or Grade 12.","Pumili ng Grade 11 o Grade 12."],
    ["Password must be at least 8 characters.","Dapat hindi bababa sa 8 character ang password."],
    ["Password must contain at least one letter and one number.","Dapat may kahit isang letra at isang numero ang password."],
    ["The passwords do not match.","Hindi magkatugma ang mga password."],
    ["That Student ID is already registered or its username is already in use.","Nakapagparehistro na ang Student ID na iyan o ginagamit na ang username."],
    ["Could not register the student. Please try again.","Hindi nairehistro ang mag-aaral. Pakisubukang muli."],
    ["Your registration session expired. Refresh the page and try again.","Nag-expire ang registration session. I-refresh ang page at subukang muli."],
    ["This account has been deactivated. Please contact library staff.","Na-deactivate ang account na ito. Makipag-ugnayan sa library staff."],
    ["Invalid username/Student ID or password.","Mali ang username/Student ID o password."],
    ["This student account has been deactivated. Please contact library staff.","Na-deactivate ang student account na ito. Makipag-ugnayan sa library staff."],
    ["This teacher account has been deactivated. Please contact library staff.","Na-deactivate ang teacher account na ito. Makipag-ugnayan sa library staff."],
    ["Too many failed attempts. Please try again in 10 minutes.","Masyadong maraming maling pagtatangka. Subukan muli pagkalipas ng 10 minuto."],
    ["Password updated. You can now sign in with your new password.","Na-update na ang password. Maaari ka nang mag-login gamit ang bagong password."],
    ["At least 8 characters, including a letter and a number.","Hindi bababa sa 8 character, na may letra at numero."],
    ["Home","Home"],
    ["Welcome to the RHSTI Library","Maligayang pagdating sa RHSTI Library"],
    ["What can you do here?","Ano ang puwedeng gawin dito?"],
    ["Main library services you can access with your account.","Mga pangunahing serbisyo ng library na maa-access sa pamamagitan ng account mo."],
    ["Library books","Mga libro sa library"],["QR transactions","Mga transaksyon sa QR"],
    ["Track your borrowed and returned books and review your loan information.","Subaybayan ang mga hiniram at isinauling libro at tingnan ang iyong loan information."],
    ["The library staff use QR scanning to process book borrowing and returns faster.","Gumagamit ang library staff ng QR scanning para mapabilis ang pagproseso ng borrow at return."],
    ["The system records library visits and helps staff manage attendance.","Itinatala ng system ang library visits at nagbibigay-daan sa staff na pamahalaan ang attendance."],
    ["How to create a student account","Paano gumawa ng student account"],
    ["Register before signing in. Student registration is for students; teacher and staff accounts are provided by library staff.","Mag-register muna bago mag-login. Para ito sa mga mag-aaral; ang teacher at staff account ay ibinibigay ng library staff."],
    ["Open Register","Buksan ang Register"],["Enter your school details","Ilagay ang school details"],
    ["Prepare your Student ID number (numbers only), full name, active email, and Grade 11 or Grade 12. You may also enter your track, strand, and section.","Ihanda ang Student ID number (numero lamang), buong pangalan, aktibong email, at Grade 11 o Grade 12. Maaari ring ilagay ang track, strand, at section."],
    ["Create a password","Gumawa ng password"],
    ["Use at least 8 characters, including at least one letter and one number. Enter it again in the confirmation field.","Gumamit ng hindi bababa sa 8 character na may kahit isang letra at isang numero. Ilagay ulit ito sa confirmation field."],
    ["Sign in to your account","Mag-login sa account"],
    ["After registering, return to Sign in. Use your Student ID number as your username and the password you created.","Pagkatapos mag-register, bumalik sa Sign in. Gamitin ang Student ID number bilang username at ang password na ginawa mo."],
    ["Note:","Paalala:"],["Ready to get started?","Handa ka na bang magsimula?"],
    ["Sign in if you already have an account, or create a student account.","Mag-login kung mayroon ka nang account, o gumawa ng student account."],
    ["Register as a student","Register bilang student"],["School library system","School library system"],
    ["School / library","Paaralan / library"],["School Library","School Library"],
    ["Teacher and staff accounts are created by authorized staff.","Ang teacher at staff account ay ginagawa ng awtorisadong staff."],
    ["Create account","Gumawa ng account"],["View the guide","Tingnan ang gabay"],
    ["One account can use each email address. If you are not a student or registration does not work, contact the library staff. Teacher and staff accounts are created by authorized staff.","Isang account lang ang maaaring gumamit ng isang email address. Kung hindi ka mag-aaral o hindi gumana ang registration, makipag-ugnayan sa library staff. Ang teacher at staff account ay ginagawa ng awtorisadong staff."],
    ["Only one account can use an email address. If you are not a student or registration does not work, contact the library staff. Teacher and staff accounts are created by authorized staff.","Isang account lang ang maaaring gumamit ng isang email address. Kung hindi ka mag-aaral o hindi gumana ang registration, makipag-ugnayan sa library staff. Ang teacher at staff account ay ginagawa ng awtorisadong staff."],
    ["Back to students","Bumalik sa mga mag-aaral"],["Student not found","Hindi nahanap ang mag-aaral"],
    ["This student may have been deleted.","Maaaring nabura na ang mag-aaral na ito."],
    ["Student information","Impormasyon ng mag-aaral"],["View only. Only an admin can edit.","View only. Admin lang ang maaaring mag-edit."],
    ["Change the details, then save.","Baguhin ang mga detalye, pagkatapos ay i-save."],
    ["Currently borrowed","Kasalukuyang hiniram"],["Borrowing history","Kasaysayan ng paghiram"],
    ["Attendance (last 30)","Attendance (huling 30)"],["No borrowed books.","Walang hiniram na libro."],
    ["No returned books yet.","Wala pang naibalik na libro."],["No visits recorded yet.","Wala pang naitalang pagbisita."],
    ["Return on or before the due date.","Isauli sa o bago ang takdang petsa."],
    ["Search name or Student ID...","Maghanap ayon sa pangalan o Student ID..."],
    ["Download CSV template","I-download ang CSV template"],
    ["Try another name, Student ID, or section filter.","Subukan ang ibang pangalan, Student ID, o filter ng seksyon."],
    ["Deactivated","Na-deactivate"],["Activate","I-activate"],["Deactivate","I-deactivate"],
    ["Download","I-download"],["Download History (Excel)","I-download ang Kasaysayan (Excel)"],
    ["All borrowed books and their return status.","Lahat ng hiniram na libro at status ng pagsasauli."],
    ["No borrower scanned yet.","Wala pang borrower na na-scan."],
    ["Use a USB scanner (cursor stays in the box) or the camera.","Gumamit ng USB scanner (panatilihin ang cursor sa kahon) o camera."],
    ["Scan student QR or teacher pass","I-scan ang QR ng mag-aaral o teacher pass"],
    ["Scan each book QR","I-scan ang QR ng bawat libro"],["New Borrower","Bagong Borrower"],
    ["Continue scanning","Magpatuloy sa pag-scan"],["All History","Lahat ng Kasaysayan"],
    ["Download History (Excel)","I-download ang Kasaysayan (Excel)"],
    ["Return a book","Magsauli ng libro"],["Scan the book QR to record the return and update availability.","I-scan ang QR ng libro para itala ang pagsasauli at i-update ang availability."],
    ["All returned books.","Lahat ng naibalik na libro."],["All Return History","Lahat ng Kasaysayan ng Pagsasauli"],
    ["No returns recorded yet.","Wala pang naitalang pagsasauli."],["On time","Nasa takdang oras"],["Late","Huli"],
    ["Borrower ID","ID ng borrower"],["Borrower","Borrower"],["Borrowed","Hiniram"],
    ["Due","Takdang petsa"],["Returned","Naibalik"],["No due date","Walang takdang petsa"],
    ["Date & Time","Petsa at Oras"],["Grade / Section","Baitang / Seksyon"],
    ["Details","Mga Detalye"],["Search borrower, ID, or book","Maghanap ng borrower, ID, o libro"],
    ["Attendance includes time-in and time-out.","Kasama sa attendance ang time-in at time-out."],
    ["Today's attendance","Attendance ngayong araw"],["Today's attendance","Attendance ngayong araw"],
    ["Student scans their QR. First scan = Time-In, next scan = Time-Out.","Ini-scan ng mag-aaral ang QR niya. Unang scan = Time-In, kasunod = Time-Out."],
    ["Choose camera","Pumili ng camera"],["No history records found.","Walang nahanap na kasaysayan."],
    ["Student booking requests","Mga kahilingan sa pagpapareserba ng mag-aaral"],
    ["Review student messages, reply, and approve or decline bookings.","Suriin ang mga mensahe ng mag-aaral, sumagot, at aprubahan o tanggihan ang pagpapareserba."],
    ["No booking requests in this view.","Walang kahilingan sa pagpapareserba sa view na ito."],
    ["Reply / action","Tugon / aksyon"],["Previous reply:","Naunang tugon:"],
    ["No message","Walang mensahe"],["Send reply","Ipadala ang tugon"],["Approve","Aprubahan"],["Decline","Tanggihan"],
    ["Pending requests","Mga nakabinbing kahilingan"],
    ["Generate a one-time code only after confirming the user's identity.","Gumawa lamang ng one-time code pagkatapos makumpirma ang pagkakakilanlan ng user."],
    ["Give this code to","Ibigay ang code na ito kay"],
    ["This code is shown once and expires at","Isang beses lamang ipapakita ang code na ito at mag-e-expire ito sa"],
    ["Do not share it with anyone else.","Huwag itong ibahagi kaninuman."],
    ["No recent reset requests.","Walang kamakailang kahilingan sa pag-reset."],["Generate code","Gumawa ng code"],
    ["Email sending history","Kasaysayan ng pagpapadala ng email"],
    ["Latest 300 email attempts from ESMARTLIB.","Pinakabagong 300 pagtatangka sa pagpapadala ng email mula sa ESMARTLIB."],
    ["Recipient","Tatanggap"],["Subject","Paksa"],["No email records yet.","Wala pang email record."],
    ["Test Brevo Email","Subukan ang Brevo Email"],
    ["Send a test message to verify your SMTP configuration.","Magpadala ng test message para tiyakin ang SMTP configuration."],
    ["Send test email","Magpadala ng test email"],
    ["This page is available to administrators only. Do not enter your SMTP key here.","Para lamang ito sa mga administrator. Huwag ilagay dito ang iyong SMTP key."],
    ["View email sending logs","Tingnan ang mga log ng pagpapadala ng email"],
    ["Register teacher","Irehistro ang Guro"],["Create a teacher account and library pass. Only library staff can view this directory.","Gumawa ng teacher account at library pass. Library staff lamang ang makakakita sa direktoryong ito."],
    ["Teacher ID","Teacher ID"],["Teacher passes","Mga Teacher Pass"],
    ["Teachers can sign in to display their own pass. Scan the pass, then scan each book QR.","Maaaring mag-login ang mga guro para ipakita ang sarili nilang pass. I-scan ang pass, pagkatapos ay ang QR ng bawat libro."],
    ["No teachers have been registered.","Wala pang gurong nairehistro."],
    ["Password change required","Kailangang palitan ang password"],["Your library account and borrowing activity at a glance.","Buod ng iyong library account at aktibidad sa paghiram."],
    ["Account active","Aktibo ang account"],["Personal library account","Personal na library account"],
    ["Show your digital pass to library staff to borrow a book. Your teacher loans have no item limit and no due date.","Ipakita ang iyong digital pass sa library staff para humiram ng libro. Walang limitasyon sa dami at walang takdang petsa ang hiram ng guro."],
    ["View my ID pass","Tingnan ang ID pass ko"],["Teacher library pass","Library pass ng guro"],
    ["Present this QR at the library desk","Ipakita ang QR na ito sa library desk"],
    ["Books currently borrowed","Mga kasalukuyang hiniram na libro"],["Total borrowing records","Kabuuang borrowing record"],
    ["Teacher loan policy","Patakaran sa paghiram ng guro"],["No limit · No due date","Walang limitasyon · Walang takdang petsa"],
    ["Download ID","I-download ang ID"],["My borrowed books","Mga hiniram kong libro"],
    ["Track your active and returned library books.","Subaybayan ang mga aktibo at naibalik mong libro sa library."],
    ["Date borrowed","Petsa ng paghiram"],["Due date","Takdang petsa"],["Date returned","Petsa ng pagsasauli"],
    ["No borrowing records yet. Your book loans will appear here.","Wala pang borrowing record. Lalabas dito ang mga hiniram mong libro."],
    ["Max books per student","Pinakamaraming libro bawat mag-aaral"],
    ["Used by Borrow and the student dashboard once connected in config.php.","Ginagamit ng Pahiram at student dashboard kapag nakakonekta na sa config.php."],
    ["Update password","I-update ang password"],["Password (6+ chars)","Password (6+ character)"],
    ["Librarians can borrow, return, record attendance and view students. Only admins can edit or delete.","Maaaring magpahiram at magsauli ng libro, magtala ng attendance, at tumingin ng mag-aaral ang mga librarian. Admin lamang ang maaaring mag-edit o magbura."],
    ["Role","Role"],["Librarian","Librarian"],["Admin","Admin"],["You","Ikaw"],
    ["Reply to student","Sumagot sa mag-aaral"],["No booking requests yet.","Wala pang kahilingan sa pagpapareserba."],
    ["Show QR code for","Ipakita ang QR code para sa"],
    ["Book details","Detalye ng Libro"],["No unreserved copy is available for booking right now.","Walang available na kopyang hindi nakareserba para sa booking ngayon."],
    ["No pending requests","Walang nakabinbing kahilingan"],["All requests are up to date.","Napapanahon ang lahat ng kahilingan."],
    ["Low-stock alerts","Mga alerto sa kaunting stock"],["Titles with one or fewer available copies.","Mga pamagat na may isa o mas kaunting available na kopya."],
    ["Inventory looks good","Maayos ang imbentaryo"],["No titles are running low.","Walang pamagat na paubos na."],
    ["Most active users","Pinakaaktibong mga user"],["Ranked by recorded borrowing activity.","Nakaayos ayon sa naitalang aktibidad ng paghiram."],
    ["No activity yet","Wala pang aktibidad"],["User activity will appear here.","Lalabas dito ang aktibidad ng mga user."],
    ["Overdue books","Mga overdue na libro"],["Open loans past their due date.","Mga bukas na hiram na lagpas na sa takdang petsa."],
    ["All clear!","Lahat ay maayos!"],["item","item"],["items","mga item"],["left","natitira"],
    ["Borrow transactions","Mga transaksyon ng paghiram"],["No due date","Walang takdang petsa"],
    ["Click “Create account” or “Register” on the login page.","Pindutin ang “Gumawa ng account” o “Register” sa login page."],
    ["Only one account can use an email address. If you are not a student or registration does not work, contact the library staff. Teacher and staff accounts are created by authorized staff.","Isang account lang ang maaaring gumamit ng isang email address. Kung hindi ka mag-aaral o hindi gumana ang registration, makipag-ugnayan sa library staff. Ang teacher at staff account ay ginagawa ng awtorisadong staff."]
  ];

  var enToFil=Object.create(null),filToEn=Object.create(null);
  pairs.forEach(function(pair){enToFil[pair[0]]=pair[1];if(!filToEn[pair[1]])filToEn[pair[1]]=pair[0];});
  var textState=new WeakMap(),attributeState=new WeakMap();
  var language='fil';

  function translated(value){
    var dictionary=language==='fil'?enToFil:filToEn;
    if(Object.prototype.hasOwnProperty.call(dictionary,value))return dictionary[value];
    var count=value.match(/^(\d+)\s+(student|students|teacher|teachers|book|books|record|records|visit|visits|shown|active)$/i);
    if(count){
      var words=language==='fil'
        ?{student:'mag-aaral',students:'mag-aaral',teacher:'guro',teachers:'guro',book:'libro',books:'libro',record:'record',records:'mga record',visit:'pagbisita',visits:'mga pagbisita',shown:'ipinakita',active:'aktibo'}
        :{student:'student',students:'students',teacher:'teacher',teachers:'teachers',book:'book',books:'books',record:'record',records:'records',visit:'visit',visits:'visits',shown:'shown',active:'active'};
      return count[1]+' '+words[count[2].toLowerCase()];
    }
    if(language==='en'){
      var homeIntro=value.match(/^Gamitin ang (.+) para mas madaling makita at mapamahalaan ang mga serbisyo ng school library—mula sa paghiram at pagsasauli ng libro hanggang sa library attendance\.$/);
      if(homeIntro)return "Use "+homeIntro[1]+" to access and manage school library services—from borrowing and returning books to library attendance.";
      var schoolIntro=value.match(/^Ang (.+) ay library system para sa mga mag-aaral, guro, at kawani ng paaralan\. Para sa seguridad, student account lamang ang maaaring gawin sa public registration; ang teacher at staff account ay ibinibigay ng library staff\.$/);
      if(schoolIntro)return schoolIntro[1]+" is the school library system for students, teachers, and staff. For security, only students can register publicly; teacher and staff accounts are provided by library staff.";
    }
    return value;
  }

  function translateText(node){
    if(!node.parentElement||node.parentElement.closest('script,style,noscript,svg,[data-no-translate]'))return;
    var current=node.nodeValue,state=textState.get(node);
    var source=state&&current===state.rendered?state.source:current;
    var match=source.match(/^(\s*)([\s\S]*?)(\s*)$/);
    if(!match)return;
    var result=match[1]+translated(match[2])+match[3];
    if(result!==current)node.nodeValue=result;
    textState.set(node,{source:source,rendered:result});
  }

  function translateAttribute(element,name){
    var state=attributeState.get(element);
    if(!state){state={};attributeState.set(element,state);}
    var current=element.getAttribute(name);
    var item=state[name];
    var source=item&&current===item.rendered?item.source:current;
    if(source===null)return;
    var result=translated(source);
    if(result!==current)element.setAttribute(name,result);
    state[name]={source:source,rendered:result};
  }

  function translateRoot(root){
    var walker=document.createTreeWalker(root,NodeFilter.SHOW_TEXT);
    var node;
    while((node=walker.nextNode()))translateText(node);
    if(root.nodeType===Node.ELEMENT_NODE){
      ["placeholder","title","aria-label","alt"].forEach(function(name){if(root.hasAttribute(name))translateAttribute(root,name);});
      root.querySelectorAll("[placeholder],[title],[aria-label],[alt]").forEach(function(element){
        ["placeholder","title","aria-label","alt"].forEach(function(name){if(element.hasAttribute(name))translateAttribute(element,name);});
      });
    }else if(root===document){
      document.querySelectorAll("title,[placeholder],[title],[aria-label],[alt]").forEach(function(element){
        ["placeholder","title","aria-label","alt"].forEach(function(name){if(element.hasAttribute(name))translateAttribute(element,name);});
      });
    }
  }

  function applyLanguage(next){
    language=next==='en'?'en':'fil';
    document.documentElement.lang=language;
    translateRoot(document);
    document.querySelectorAll("[data-language-select]").forEach(function(select){select.value=language;});
  }

  function initialize(){
    if(!document.querySelector("[data-language-select]")){
      var wrapper=document.createElement("label");
      wrapper.className="language-switcher";
      wrapper.innerHTML='<span class="language-switcher-label">Language / Wika</span><select data-language-select aria-label="Language / Wika"><option value="fil">Filipino</option><option value="en">English</option></select>';
      var target=document.querySelector(".who-actions");
      if(target){wrapper.classList.add("language-switcher--compact");target.insertBefore(wrapper,target.firstChild);}
      else if(document.querySelector(".home-actions"))document.querySelector(".home-actions").insertBefore(wrapper,document.querySelector(".home-actions").firstChild);
      else if(document.querySelector(".home-link"))document.querySelector(".home-link").appendChild(wrapper);
      else if(document.querySelector(".recovery-card"))document.querySelector(".recovery-card").insertBefore(wrapper,document.querySelector(".recovery-card").firstChild);
      else if(document.querySelector(".card"))document.querySelector(".card").insertBefore(wrapper,document.querySelector(".card").firstChild);
      else{wrapper.classList.add("language-switcher--floating");document.body.appendChild(wrapper);}
    }
    var saved='fil';
    try{
      var value=localStorage.getItem('esmartlib-language');
      if(value==='en'||value==='fil')saved=value;
    }catch(error){console.error('Could not read the saved language preference:',error);}
    applyLanguage(saved);
    document.querySelectorAll("[data-language-select]").forEach(function(select){
      select.addEventListener("change",function(){
        var next=select.value==='en'?'en':'fil';
        try{localStorage.setItem('esmartlib-language',next);}
        catch(error){console.error('Could not save the language preference:',error);}
        applyLanguage(next);
      });
    });
    var observer=new MutationObserver(function(records){
      records.forEach(function(record){
        record.addedNodes.forEach(function(node){
          if(node.nodeType===Node.TEXT_NODE)translateText(node);
          else if(node.nodeType===Node.ELEMENT_NODE)translateRoot(node);
        });
        if(record.type==='characterData')translateText(record.target);
      });
    });
    observer.observe(document.body,{subtree:true,childList:true,characterData:true});
  }

  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initialize);
  else initialize();
})();
