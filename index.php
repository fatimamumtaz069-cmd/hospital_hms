<?php
session_start();

// ─── DB CONNECTION ───────────────────────────────────────────
$host = "sql105.infinityfree.com";
$user = "if0_41963081";
$pass = "ufBZfXxZS.JOGp90";
$db = "if0_41963081_hospital_db";

$conn = new mysqli("sql105.infinityfree.com", "if0_41963081", "ufBZfXxZS.JOGp90", "if0_41963081_hospital_db", 3306);
if ($conn->connect_error) {
    die("<div style='padding:30px;color:red;font-size:16px;'>❌ Database Connection Failed: " . $conn->connect_error . "</div>");
}

// ─── LOGIN / LOGOUT ──────────────────────────────────────────
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: ?page=login");
    exit;
}
if (isset($_POST['do_login'])) {
    $u = $_POST['username'] ?? '';
    $p = $_POST['password'] ?? '';
    if ($u === 'admin' && $p === 'admin123') {
        $_SESSION['logged_in'] = true;
        header("Location: ?page=home");
        exit;
    } else {
        $login_error = "❌ Wrong username or password!";
    }
}
$page = $_GET['page'] ?? 'home';
if (!isset($_SESSION['logged_in']) && $page !== 'login') {
    header("Location: ?page=login");
    exit;
}

// ─── FORM SUBMISSIONS ────────────────────────────────────────
$success = '';

// Add Doctor
if (isset($_POST['add_doctor'])) {
    $n  = $conn->real_escape_string($_POST['name']);
    $sp = $conn->real_escape_string($_POST['specialization']);
    $ph = $conn->real_escape_string($_POST['phone']);
    $em = $conn->real_escape_string($_POST['email']);
    $ex = (int)$_POST['experience'];
    $conn->query("INSERT INTO Doctors (name,specialization,phone,email,experience_years) VALUES ('$n','$sp','$ph','$em',$ex)");
    $success = "✅ Doctor added successfully!";
}
// Delete Doctor
if (isset($_GET['del_doc'])) {
    $conn->query("DELETE FROM Doctors WHERE doctor_id=" . (int)$_GET['del_doc']);
    header("Location: ?page=doctors"); exit;
}

// Add Patient
if (isset($_POST['add_patient'])) {
    $n  = $conn->real_escape_string($_POST['name']);
    $ag = (int)$_POST['age'];
    $gn = $conn->real_escape_string($_POST['gender']);
    $ph = $conn->real_escape_string($_POST['phone']);
    $ad = $conn->real_escape_string($_POST['address']);
    $bg = $conn->real_escape_string($_POST['blood_group']);
    $conn->query("INSERT INTO Patients (name,age,gender,phone,address,blood_group) VALUES ('$n',$ag,'$gn','$ph','$ad','$bg')");
    $success = "✅ Patient added successfully!";
}
// Delete Patient
if (isset($_GET['del_pat'])) {
    $conn->query("DELETE FROM Patients WHERE patient_id=" . (int)$_GET['del_pat']);
    header("Location: ?page=patients"); exit;
}

// Book Appointment
if (isset($_POST['book_apt'])) {
    $pid  = (int)$_POST['patient_id'];
    $did  = (int)$_POST['doctor_id'];
    $dt   = $conn->real_escape_string($_POST['apt_date']);
    $tm   = $conn->real_escape_string($_POST['apt_time']);
    $nt   = $conn->real_escape_string($_POST['notes']);
    $conn->query("INSERT INTO Appointments (patient_id,doctor_id,appointment_date,appointment_time,status,notes) VALUES ($pid,$did,'$dt','$tm','Scheduled','$nt')");
    $success = "✅ Appointment booked successfully!";
}
// Update Appointment Status
if (isset($_POST['upd_status'])) {
    $aid = (int)$_POST['apt_id'];
    $st  = $conn->real_escape_string($_POST['new_status']);
    $conn->query("UPDATE Appointments SET status='$st' WHERE appointment_id=$aid");
    header("Location: ?page=appointments"); exit;
}

// Add Medicine
if (isset($_POST['add_med'])) {
    $n  = $conn->real_escape_string($_POST['name']);
    $tp = $conn->real_escape_string($_POST['type']);
    $pr = (float)$_POST['price'];
    $sq = (int)$_POST['stock'];
    $ex = $conn->real_escape_string($_POST['expiry']);
    $conn->query("INSERT INTO Medicines (name,type,price,stock_qty,expiry_date) VALUES ('$n','$tp',$pr,$sq,'$ex')");
    $success = "✅ Medicine added successfully!";
}
// Delete Medicine
if (isset($_GET['del_med'])) {
    $conn->query("DELETE FROM Medicines WHERE medicine_id=" . (int)$_GET['del_med']);
    header("Location: ?page=medicines"); exit;
}

// Add Bill
if (isset($_POST['add_bill'])) {
    $pid  = (int)$_POST['patient_id'];
    $aid  = (int)$_POST['appointment_id'];
    $mid  = (int)$_POST['medicine_id'];
    $mq   = (int)$_POST['medicine_qty'];
    $cf   = (float)$_POST['consultation_fee'];
    $mc   = (float)$_POST['medicine_cost'];
    $tot  = $cf + $mc;
    $ps   = $conn->real_escape_string($_POST['payment_status']);
    $conn->query("INSERT INTO Bills (patient_id,appointment_id,medicine_id,medicine_qty,consultation_fee,medicine_cost,total_amount,payment_status) VALUES ($pid,$aid,$mid,$mq,$cf,$mc,$tot,'$ps')");
    $success = "✅ Bill added successfully!";
}

// ─── FETCH COUNTS ────────────────────────────────────────────
$cnt_doc = $conn->query("SELECT COUNT(*) c FROM Doctors")->fetch_assoc()['c'];
$cnt_pat = $conn->query("SELECT COUNT(*) c FROM Patients")->fetch_assoc()['c'];
$cnt_apt = $conn->query("SELECT COUNT(*) c FROM Appointments")->fetch_assoc()['c'];
$cnt_med = $conn->query("SELECT COUNT(*) c FROM Medicines")->fetch_assoc()['c'];
$cnt_bil = $conn->query("SELECT COUNT(*) c FROM Bills")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hospital Management System</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Arial,sans-serif;}
body{background:#eef2f7;min-height:100vh;}

/* ── HEADER ── */
.header{background:linear-gradient(135deg,#0a0a2e,#0d47a1);color:white;padding:16px 30px;display:flex;align-items:center;justify-content:space-between;}
.header h1{font-size:22px;letter-spacing:.5px;}
.header p{font-size:11px;opacity:.6;margin-top:2px;}
.logout button{background:#ff5252;color:white;border:none;padding:8px 18px;border-radius:8px;cursor:pointer;font-size:13px;font-weight:600;}
.logout button:hover{background:#e53935;}

/* ── NAV ── */
.nav{background:#0d47a1;display:flex;justify-content:center;padding:10px;gap:5px;flex-wrap:wrap;}
.nav a{color:white;text-decoration:none;padding:7px 13px;border-radius:20px;background:rgba(255,255,255,.12);font-size:12px;transition:.2s;}
.nav a:hover,.nav a.act{background:#1a73e8;}

/* ── LAYOUT ── */
.cont{max-width:1200px;margin:25px auto;padding:0 20px;}

/* ── CARDS ── */
.cards{display:flex;gap:15px;flex-wrap:wrap;margin-bottom:25px;}
.card{background:white;border-radius:14px;padding:22px;flex:1;min-width:140px;text-align:center;box-shadow:0 4px 15px rgba(0,0,0,.07);border-top:4px solid #0d47a1;transition:.2s;}
.card:hover{transform:translateY(-3px);box-shadow:0 8px 25px rgba(13,71,161,.15);}
.card h2{font-size:38px;color:#0d47a1;font-weight:700;}
.card p{color:#777;font-size:12px;margin-top:4px;}

/* ── TABLE ── */
table{width:100%;background:white;border-radius:14px;border-collapse:collapse;box-shadow:0 4px 15px rgba(0,0,0,.07);overflow:hidden;margin-bottom:25px;}
th{background:#0d47a1;color:white;padding:12px 14px;text-align:left;font-size:12px;letter-spacing:.3px;}
td{padding:10px 14px;border-bottom:1px solid #f0f0f0;font-size:12px;color:#444;}
tr:last-child td{border-bottom:none;}
tr:hover td{background:#f8fbff;}

/* ── BADGES ── */
.badge{padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;}
.paid,.completed{background:#e8f5e9;color:#2e7d32;}
.unpaid,.cancelled{background:#ffebee;color:#c62828;}
.partial,.scheduled{background:#e3f2fd;color:#1565c0;}

/* ── SECTION ── */
.sec{margin-bottom:25px;}
h3{margin-bottom:14px;color:#0d47a1;font-size:17px;font-weight:700;}

/* ── BOX / FORM ── */
.box{background:white;border-radius:14px;padding:25px;box-shadow:0 4px 15px rgba(0,0,0,.07);margin-bottom:20px;}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:15px;}
.form-grid.three{grid-template-columns:1fr 1fr 1fr;}
.fg{display:flex;flex-direction:column;}
.fg label{color:#555;font-size:12px;font-weight:600;margin-bottom:5px;}
.fg input,.fg select,.fg textarea{padding:10px 13px;border:2px solid #e8e8e8;border-radius:8px;font-size:13px;outline:none;color:#333;transition:.2s;}
.fg input:focus,.fg select:focus,.fg textarea:focus{border-color:#0d47a1;}
.btn-sub{background:linear-gradient(135deg,#0d47a1,#1a73e8);color:white;border:none;padding:12px 30px;border-radius:10px;font-size:14px;cursor:pointer;font-weight:600;margin-top:15px;transition:.2s;}
.btn-sub:hover{opacity:.9;transform:translateY(-1px);}
.btn-del{background:#ff5252;color:white;border:none;padding:5px 12px;border-radius:6px;cursor:pointer;font-size:11px;font-weight:600;}
.btn-del:hover{background:#e53935;}

/* ── SUCCESS ── */
.success{background:#e8f5e9;color:#2e7d32;padding:12px 18px;border-radius:10px;margin-bottom:20px;font-size:13px;border-left:4px solid #2e7d32;}

/* ── ER DIAGRAM ── */
.er-wrap{display:flex;gap:15px;flex-wrap:wrap;justify-content:center;margin-bottom:25px;}
.er-ent{border:2px solid #0d47a1;border-radius:10px;overflow:hidden;min-width:170px;flex:1;}
.er-head{background:#0d47a1;color:white;padding:10px;text-align:center;font-weight:700;font-size:13px;}
.er-f{padding:6px 12px;border-bottom:1px solid #eee;font-size:11px;color:#333;}
.er-f.pk{color:#0d47a1;font-weight:700;background:#e3f2fd;}
.er-f.fk{color:#e65100;font-weight:600;background:#fff3e0;}
.er-f.uq{color:#6a1b9a;background:#f3e5f5;}
.rel-box{background:#f8fbff;border-radius:10px;padding:20px;margin-bottom:20px;}
.rel-box h4{color:#0d47a1;margin-bottom:12px;font-size:14px;font-weight:700;}
.rel-item{display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #eee;font-size:12px;color:#555;}

/* ── DFD ── */
.dfd-box{background:#f8fbff;border-radius:10px;padding:20px;margin-bottom:20px;}
.dfd-box h4{color:#0d47a1;margin-bottom:15px;font-size:14px;font-weight:700;}
.dfd-level{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:15px;}
.dfd-ext{background:#fff9c4;border:2px solid #f9a825;padding:10px 15px;border-radius:5px;font-size:11px;font-weight:700;color:#e65100;text-align:center;min-width:100px;}
.dfd-proc{background:#e3f2fd;border:2px solid #0d47a1;padding:10px 15px;border-radius:50px;font-size:11px;font-weight:700;color:#0d47a1;text-align:center;min-width:120px;}
.dfd-store{background:#e8f5e9;border-top:2px solid #2e7d32;border-bottom:2px solid #2e7d32;padding:10px 15px;font-size:11px;font-weight:700;color:#2e7d32;text-align:center;min-width:120px;}
.dfd-arrow{font-size:20px;color:#666;}

/* ── CONSTRAINTS ── */
.cons-item{display:flex;align-items:flex-start;gap:10px;padding:10px 0;border-bottom:1px solid #f0f0f0;font-size:12px;}
.cons-badge{padding:3px 10px;border-radius:20px;font-size:10px;font-weight:700;white-space:nowrap;}
.pk-b{background:#e3f2fd;color:#0d47a1;}
.fk-b{background:#fff3e0;color:#e65100;}
.uq-b{background:#f3e5f5;color:#6a1b9a;}
.ck-b{background:#e8f5e9;color:#2e7d32;}
.df-b{background:#fce4ec;color:#880e4f;}

/* ── LOGIN PAGE ── */
.login-wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#0a0a2e,#0d47a1);}
.login-box{background:white;border-radius:20px;padding:40px;width:360px;box-shadow:0 20px 60px rgba(0,0,0,.3);}
.login-box h2{color:#0d47a1;margin-bottom:5px;font-size:22px;}
.login-box p{color:#888;font-size:12px;margin-bottom:25px;}
.login-box .fg{margin-bottom:15px;}
.login-error{background:#ffebee;color:#c62828;padding:10px 14px;border-radius:8px;font-size:12px;margin-bottom:15px;border-left:3px solid #c62828;}

/* ── HISTORY ── */
.hist-card{background:white;border-radius:14px;padding:20px;margin-bottom:15px;box-shadow:0 4px 15px rgba(0,0,0,.07);border-left:4px solid #0d47a1;}
.hist-card h4{color:#0d47a1;font-size:15px;margin-bottom:10px;}
.hist-row{display:flex;flex-wrap:wrap;gap:15px;}
.hist-item{font-size:12px;color:#555;}<br>
.hist-item b{color:#333;}
</style>
</head>
<body>

<?php if ($page === 'login'): ?>
<!-- ════════════════════════════════════════ LOGIN PAGE ══ -->
<div class="login-wrap">
  <div class="login-box">
    <h2>🏥 HMS Login</h2>
    <p>Hospital Management System</p>
    <?php if (!empty($login_error)): ?>
      <div class="login-error"><?= $login_error ?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="fg">
        <label>👤 Username</label>
        <input type="text" name="username" placeholder="admin" required>
      </div>
      <div class="fg">
        <label>🔒 Password</label>
        <input type="password" name="password" placeholder="admin123" required>
      </div>
      <button class="btn-sub" name="do_login" style="width:100%">Login →</button>
    </form>
    <p style="margin-top:15px;font-size:11px;color:#aaa;text-align:center;">Username: admin | Password: admin123</p>
  </div>
</div>

<?php else: ?>
<!-- ════════════════════════════════════════ HEADER ══ -->
<div class="header">
  <div>
    <h1>🏥 Hospital Management System</h1>
    <p>City Care Hospital — Professional Management System</p>
  </div>
  <div class="logout">
    <form method="POST"><button name="logout">🚪 Logout</button></form>
  </div>
</div>

<!-- ════════════════════════════════════════ NAV ══ -->
<div class="nav">
  <a href="?page=home"         <?= $page=='home'?'class="act"':'' ?>>🏠 Home</a>
  <a href="?page=doctors"      <?= $page=='doctors'?'class="act"':'' ?>>👨‍⚕️ Doctors</a>
  <a href="?page=patients"     <?= $page=='patients'?'class="act"':'' ?>>🤒 Patients</a>
  <a href="?page=book"         <?= $page=='book'?'class="act"':'' ?>>📝 Book Appointment</a>
  <a href="?page=appointments" <?= $page=='appointments'?'class="act"':'' ?>>📅 Appointments</a>
  <a href="?page=medicines"    <?= $page=='medicines'?'class="act"':'' ?>>💊 Medicines</a>
  <a href="?page=bills"        <?= $page=='bills'?'class="act"':'' ?>>💰 Bills</a>
  <a href="?page=history"      <?= $page=='history'?'class="act"':'' ?>>📋 Patient History</a>
  <a href="?page=er"           <?= $page=='er'?'class="act"':'' ?>>📊 ER Diagram</a>
  <a href="?page=dfd"          <?= $page=='dfd'?'class="act"':'' ?>>🔄 DFD</a>
  <a href="?page=constraints"  <?= $page=='constraints'?'class="act"':'' ?>>🔒 Constraints</a>
</div>

<div class="cont">
<?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>

<?php
// ════════════════════════════════════════════════════════════
//  HOME
// ════════════════════════════════════════════════════════════
if ($page === 'home'):
  $apts = $conn->query("SELECT a.*,p.name pname,d.name dname,d.specialization FROM Appointments a JOIN Patients p ON a.patient_id=p.patient_id JOIN Doctors d ON a.doctor_id=d.doctor_id ORDER BY a.appointment_date DESC LIMIT 10");
?>
<div class="cards">
  <div class="card"><h2><?= $cnt_doc ?></h2><p>👨‍⚕️ Doctors</p></div>
  <div class="card"><h2><?= $cnt_pat ?></h2><p>🤒 Patients</p></div>
  <div class="card"><h2><?= $cnt_apt ?></h2><p>📅 Appointments</p></div>
  <div class="card"><h2><?= $cnt_med ?></h2><p>💊 Medicines</p></div>
  <div class="card"><h2><?= $cnt_bil ?></h2><p>💰 Bills</p></div>
</div>
<div class="sec">
  <h3>📋 Recent Appointments</h3>
  <table>
    <tr><th>Patient</th><th>Doctor</th><th>Specialization</th><th>Date</th><th>Time</th><th>Notes</th><th>Status</th></tr>
    <?php while($r=$apts->fetch_assoc()): ?>
    <tr>
      <td><b><?= htmlspecialchars($r['pname']) ?></b></td>
      <td><?= htmlspecialchars($r['dname']) ?></td>
      <td><?= htmlspecialchars($r['specialization']) ?></td>
      <td><?= $r['appointment_date'] ?></td>
      <td><?= $r['appointment_time'] ?></td>
      <td><?= htmlspecialchars($r['notes']) ?></td>
      <td><span class="badge <?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
    </tr>
    <?php endwhile; ?>
  </table>
</div>

<?php
// ════════════════════════════════════════════════════════════
//  DOCTORS
// ════════════════════════════════════════════════════════════
elseif ($page === 'doctors'):
  $docs = $conn->query("SELECT * FROM Doctors ORDER BY doctor_id DESC");
?>
<div class="box">
  <h3>➕ Add New Doctor</h3>
  <form method="POST">
    <div class="form-grid">
      <div class="fg"><label>Full Name</label><input name="name" placeholder="Dr. Ahmed Ali" required></div>
      <div class="fg"><label>Specialization</label><input name="specialization" placeholder="Cardiologist" required></div>
      <div class="fg"><label>Phone</label><input name="phone" placeholder="03001234567" required></div>
      <div class="fg"><label>Email</label><input name="email" placeholder="doctor@hospital.com"></div>
      <div class="fg"><label>Experience (Years)</label><input name="experience" type="number" min="0" value="0" required></div>
    </div>
    <button class="btn-sub" name="add_doctor">➕ Add Doctor</button>
  </form>
</div>
<div class="sec">
  <h3>👨‍⚕️ All Doctors</h3>
  <table>
    <tr><th>#</th><th>Name</th><th>Specialization</th><th>Phone</th><th>Email</th><th>Experience</th><th>Action</th></tr>
    <?php while($r=$docs->fetch_assoc()): ?>
    <tr>
      <td><?= $r['doctor_id'] ?></td>
      <td><b><?= htmlspecialchars($r['name']) ?></b></td>
      <td><?= htmlspecialchars($r['specialization']) ?></td>
      <td><?= $r['phone'] ?></td>
      <td><?= $r['email'] ?></td>
      <td><?= $r['experience_years'] ?> yrs</td>
      <td><a href="?page=doctors&del_doc=<?= $r['doctor_id'] ?>" onclick="return confirm('Delete this doctor?')"><button class="btn-del">🗑 Delete</button></a></td>
    </tr>
    <?php endwhile; ?>
  </table>
</div>

<?php
// ════════════════════════════════════════════════════════════
//  PATIENTS
// ════════════════════════════════════════════════════════════
elseif ($page === 'patients'):
  $pats = $conn->query("SELECT * FROM Patients ORDER BY patient_id DESC");
?>
<div class="box">
  <h3>➕ Add New Patient</h3>
  <form method="POST">
    <div class="form-grid">
      <div class="fg"><label>Full Name</label><input name="name" placeholder="Ali Hassan" required></div>
      <div class="fg"><label>Age</label><input name="age" type="number" min="1" max="149" required></div>
      <div class="fg"><label>Gender</label>
        <select name="gender"><option>Male</option><option>Female</option><option>Other</option></select>
      </div>
      <div class="fg"><label>Phone</label><input name="phone" placeholder="03011234567" required></div>
      <div class="fg"><label>Address</label><input name="address" placeholder="Lahore"></div>
      <div class="fg"><label>Blood Group</label>
        <select name="blood_group"><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>AB+</option><option>AB-</option><option>O+</option><option>O-</option></select>
      </div>
    </div>
    <button class="btn-sub" name="add_patient">➕ Add Patient</button>
  </form>
</div>
<div class="sec">
  <h3>🤒 All Patients</h3>
  <table>
    <tr><th>#</th><th>Name</th><th>Age</th><th>Gender</th><th>Phone</th><th>Address</th><th>Blood</th><th>Registered</th><th>Action</th></tr>
    <?php while($r=$pats->fetch_assoc()): ?>
    <tr>
      <td><?= $r['patient_id'] ?></td>
      <td><b><?= htmlspecialchars($r['name']) ?></b></td>
      <td><?= $r['age'] ?></td>
      <td><?= $r['gender'] ?></td>
      <td><?= $r['phone'] ?></td>
      <td><?= htmlspecialchars($r['address']) ?></td>
      <td><span class="badge scheduled"><?= $r['blood_group'] ?></span></td>
      <td><?= $r['date_registered'] ?></td>
      <td><a href="?page=patients&del_pat=<?= $r['patient_id'] ?>" onclick="return confirm('Delete this patient?')"><button class="btn-del">🗑 Delete</button></a></td>
    </tr>
    <?php endwhile; ?>
  </table>
</div>

<?php
// ════════════════════════════════════════════════════════════
//  BOOK APPOINTMENT
// ════════════════════════════════════════════════════════════
elseif ($page === 'book'):
  $pats = $conn->query("SELECT patient_id,name FROM Patients ORDER BY name");
  $docs = $conn->query("SELECT doctor_id,name,specialization FROM Doctors ORDER BY name");
?>
<div class="box">
  <h3>📝 Book New Appointment</h3>
  <form method="POST">
    <div class="form-grid">
      <div class="fg"><label>Select Patient</label>
        <select name="patient_id" required>
          <option value="">-- Select Patient --</option>
          <?php while($r=$pats->fetch_assoc()): ?>
          <option value="<?= $r['patient_id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="fg"><label>Select Doctor</label>
        <select name="doctor_id" required>
          <option value="">-- Select Doctor --</option>
          <?php while($r=$docs->fetch_assoc()): ?>
          <option value="<?= $r['doctor_id'] ?>"><?= htmlspecialchars($r['name']) ?> — <?= $r['specialization'] ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="fg"><label>Date</label><input name="apt_date" type="date" required></div>
      <div class="fg"><label>Time</label><input name="apt_time" type="time" required></div>
      <div class="fg" style="grid-column:1/-1"><label>Notes / Disease</label>
        <textarea name="notes" rows="3" placeholder="Describe symptoms..."></textarea>
      </div>
    </div>
    <button class="btn-sub" name="book_apt">📝 Book Appointment</button>
  </form>
</div>

<?php
// ════════════════════════════════════════════════════════════
//  APPOINTMENTS
// ════════════════════════════════════════════════════════════
elseif ($page === 'appointments'):
  $apts = $conn->query("SELECT a.*,p.name pname,d.name dname,d.specialization FROM Appointments a JOIN Patients p ON a.patient_id=p.patient_id JOIN Doctors d ON a.doctor_id=d.doctor_id ORDER BY a.appointment_date DESC");
?>
<div class="sec">
  <h3>📅 All Appointments</h3>
  <table>
    <tr><th>#</th><th>Patient</th><th>Doctor</th><th>Specialization</th><th>Date</th><th>Time</th><th>Notes</th><th>Status</th><th>Update</th></tr>
    <?php while($r=$apts->fetch_assoc()): ?>
    <tr>
      <td><?= $r['appointment_id'] ?></td>
      <td><b><?= htmlspecialchars($r['pname']) ?></b></td>
      <td><?= htmlspecialchars($r['dname']) ?></td>
      <td><?= $r['specialization'] ?></td>
      <td><?= $r['appointment_date'] ?></td>
      <td><?= $r['appointment_time'] ?></td>
      <td><?= htmlspecialchars(substr($r['notes'],0,40)) ?>...</td>
      <td><span class="badge <?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
      <td>
        <form method="POST" style="display:flex;gap:5px;">
          <input type="hidden" name="apt_id" value="<?= $r['appointment_id'] ?>">
          <select name="new_status" style="padding:4px;font-size:11px;border-radius:5px;border:1px solid #ddd;">
            <option <?= $r['status']=='Scheduled'?'selected':'' ?>>Scheduled</option>
            <option <?= $r['status']=='Completed'?'selected':'' ?>>Completed</option>
            <option <?= $r['status']=='Cancelled'?'selected':'' ?>>Cancelled</option>
          </select>
          <button class="btn-sub" name="upd_status" style="padding:4px 10px;margin:0;font-size:11px;">✔</button>
        </form>
      </td>
    </tr>
    <?php endwhile; ?>
  </table>
</div>

<?php
// ════════════════════════════════════════════════════════════
//  MEDICINES
// ════════════════════════════════════════════════════════════
elseif ($page === 'medicines'):
  $meds = $conn->query("SELECT * FROM Medicines ORDER BY medicine_id DESC");
?>
<div class="box">
  <h3>➕ Add New Medicine</h3>
  <form method="POST">
    <div class="form-grid three">
      <div class="fg"><label>Medicine Name</label><input name="name" placeholder="Panadol" required></div>
      <div class="fg"><label>Type</label>
        <select name="type"><option>Tablet</option><option>Syrup</option><option>Inhaler</option><option>Injection</option><option>Powder</option><option>Capsule</option><option>Cream</option></select>
      </div>
      <div class="fg"><label>Price (PKR)</label><input name="price" type="number" step="0.01" min="1" required></div>
      <div class="fg"><label>Stock Quantity</label><input name="stock" type="number" min="0" value="0" required></div>
      <div class="fg"><label>Expiry Date</label><input name="expiry" type="date" required></div>
    </div>
    <button class="btn-sub" name="add_med">➕ Add Medicine</button>
  </form>
</div>
<div class="sec">
  <h3>💊 All Medicines</h3>
  <table>
    <tr><th>#</th><th>Name</th><th>Type</th><th>Price</th><th>Stock</th><th>Expiry</th><th>Action</th></tr>
    <?php while($r=$meds->fetch_assoc()): ?>
    <tr>
      <td><?= $r['medicine_id'] ?></td>
      <td><b><?= htmlspecialchars($r['name']) ?></b></td>
      <td><?= $r['type'] ?></td>
      <td>PKR <?= number_format($r['price'],2) ?></td>
      <td><?php
        $cls = $r['stock_qty'] < 50 ? 'unpaid' : ($r['stock_qty'] < 150 ? 'scheduled' : 'paid');
        echo "<span class='badge $cls'>{$r['stock_qty']}</span>";
      ?></td>
      <td><?= $r['expiry_date'] ?></td>
      <td><a href="?page=medicines&del_med=<?= $r['medicine_id'] ?>" onclick="return confirm('Delete?')"><button class="btn-del">🗑</button></a></td>
    </tr>
    <?php endwhile; ?>
  </table>
</div>

<?php
// ════════════════════════════════════════════════════════════
//  BILLS
// ════════════════════════════════════════════════════════════
elseif ($page === 'bills'):
  $bills = $conn->query("SELECT b.*,p.name pname FROM Bills b JOIN Patients p ON b.patient_id=p.patient_id ORDER BY b.bill_id DESC");
  $pats  = $conn->query("SELECT patient_id,name FROM Patients ORDER BY name");
  $apts  = $conn->query("SELECT appointment_id,appointment_date FROM Appointments ORDER BY appointment_date DESC");
  $meds  = $conn->query("SELECT medicine_id,name,price FROM Medicines ORDER BY name");
?>
<div class="box">
  <h3>➕ Add New Bill</h3>
  <form method="POST">
    <div class="form-grid">
      <div class="fg"><label>Patient</label>
        <select name="patient_id" required>
          <option value="">-- Select --</option>
          <?php while($r=$pats->fetch_assoc()): ?>
          <option value="<?= $r['patient_id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="fg"><label>Appointment</label>
        <select name="appointment_id">
          <option value="1">-- Select --</option>
          <?php while($r=$apts->fetch_assoc()): ?>
          <option value="<?= $r['appointment_id'] ?>">Apt #<?= $r['appointment_id'] ?> — <?= $r['appointment_date'] ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="fg"><label>Medicine</label>
        <select name="medicine_id">
          <option value="1">-- Select --</option>
          <?php while($r=$meds->fetch_assoc()): ?>
          <option value="<?= $r['medicine_id'] ?>"><?= htmlspecialchars($r['name']) ?> (PKR <?= $r['price'] ?>)</option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="fg"><label>Medicine Qty</label><input name="medicine_qty" type="number" min="1" value="1"></div>
      <div class="fg"><label>Consultation Fee (PKR)</label><input name="consultation_fee" type="number" step="0.01" value="0" required></div>
      <div class="fg"><label>Medicine Cost (PKR)</label><input name="medicine_cost" type="number" step="0.01" value="0" required></div>
      <div class="fg"><label>Payment Status</label>
        <select name="payment_status"><option>Unpaid</option><option>Paid</option><option>Partial</option></select>
      </div>
    </div>
    <button class="btn-sub" name="add_bill">💰 Generate Bill</button>
  </form>
</div>
<div class="sec">
  <h3>💰 All Bills</h3>
  <table>
    <tr><th>#</th><th>Patient</th><th>Consultation</th><th>Medicine Cost</th><th>Total</th><th>Date</th><th>Status</th></tr>
    <?php while($r=$bills->fetch_assoc()): ?>
    <tr>
      <td><?= $r['bill_id'] ?></td>
      <td><b><?= htmlspecialchars($r['pname']) ?></b></td>
      <td>PKR <?= number_format($r['consultation_fee'],2) ?></td>
      <td>PKR <?= number_format($r['medicine_cost'],2) ?></td>
      <td><b>PKR <?= number_format($r['total_amount'],2) ?></b></td>
      <td><?= $r['bill_date'] ?></td>
      <td><span class="badge <?= strtolower($r['payment_status']) ?>"><?= $r['payment_status'] ?></span></td>
    </tr>
    <?php endwhile; ?>
  </table>
</div>

<?php
// ════════════════════════════════════════════════════════════
//  PATIENT HISTORY
// ════════════════════════════════════════════════════════════
elseif ($page === 'history'):
  $pats = $conn->query("SELECT patient_id,name FROM Patients ORDER BY name");
  $sel_pat = isset($_GET['pid']) ? (int)$_GET['pid'] : 0;
  $hist = null;
  if ($sel_pat) {
    $hist = $conn->query("SELECT p.name pname,p.age,p.blood_group,p.gender,d.name dname,d.specialization,a.appointment_date,a.appointment_time,a.status apt_status,a.notes,m.name mname,b.total_amount,b.payment_status FROM Patients p JOIN Appointments a ON p.patient_id=a.patient_id JOIN Doctors d ON a.doctor_id=d.doctor_id LEFT JOIN Bills b ON b.appointment_id=a.appointment_id LEFT JOIN Medicines m ON b.medicine_id=m.medicine_id WHERE p.patient_id=$sel_pat ORDER BY a.appointment_date DESC");
  }
?>
<div class="box">
  <h3>📋 Patient History</h3>
  <form method="GET" style="display:flex;gap:15px;align-items:flex-end;">
    <input type="hidden" name="page" value="history">
    <div class="fg" style="flex:1;">
      <label>Select Patient</label>
      <select name="pid">
        <option value="">-- Select Patient --</option>
        <?php while($r=$pats->fetch_assoc()): ?>
        <option value="<?= $r['patient_id'] ?>" <?= $sel_pat==$r['patient_id']?'selected':'' ?>><?= htmlspecialchars($r['name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <button class="btn-sub" style="margin-top:0;">🔍 View History</button>
  </form>
</div>
<?php if ($hist && $hist->num_rows > 0):
  $first = true;
  while($r=$hist->fetch_assoc()):
    if ($first): $first=false; ?>
    <div class="hist-card">
      <h4>👤 <?= htmlspecialchars($r['pname']) ?> &nbsp;|&nbsp; Age: <?= $r['age'] ?> &nbsp;|&nbsp; <?= $r['gender'] ?> &nbsp;|&nbsp; Blood: <span class="badge scheduled"><?= $r['blood_group'] ?></span></h4>
    </div>
    <?php endif; ?>
    <div class="hist-card">
      <div class="hist-row">
        <div class="hist-item">📅 <b>Date:</b> <?= $r['appointment_date'] ?> <?= $r['appointment_time'] ?></div>
        <div class="hist-item">👨‍⚕️ <b>Doctor:</b> <?= htmlspecialchars($r['dname']) ?> (<?= $r['specialization'] ?>)</div>
        <div class="hist-item">🔖 <b>Status:</b> <span class="badge <?= strtolower($r['apt_status']) ?>"><?= $r['apt_status'] ?></span></div>
        <div class="hist-item">📝 <b>Notes:</b> <?= htmlspecialchars($r['notes']) ?></div>
        <?php if ($r['mname']): ?>
        <div class="hist-item">💊 <b>Medicine:</b> <?= htmlspecialchars($r['mname']) ?></div>
        <div class="hist-item">💰 <b>Bill:</b> PKR <?= number_format($r['total_amount'],2) ?> — <span class="badge <?= strtolower($r['payment_status']) ?>"><?= $r['payment_status'] ?></span></div>
        <?php endif; ?>
      </div>
    </div>
  <?php endwhile;
elseif ($sel_pat): ?>
  <div class="box" style="color:#888;text-align:center;padding:40px;">No records found for this patient.</div>
<?php endif; ?>

<?php
// ════════════════════════════════════════════════════════════
//  ER DIAGRAM
// ════════════════════════════════════════════════════════════
elseif ($page === 'er'): ?>
<h3>📊 Entity Relationship Diagram</h3>
<div class="er-wrap">
  <div class="er-ent">
    <div class="er-head">👨‍⚕️ Doctors</div>
    <div class="er-f pk">🔑 doctor_id (PK)</div>
    <div class="er-f">name</div>
    <div class="er-f">specialization</div>
    <div class="er-f uq">📧 phone (UQ)</div>
    <div class="er-f uq">📧 email (UQ)</div>
    <div class="er-f">experience_years</div>
  </div>
  <div class="er-ent">
    <div class="er-head">🤒 Patients</div>
    <div class="er-f pk">🔑 patient_id (PK)</div>
    <div class="er-f">name</div>
    <div class="er-f">age</div>
    <div class="er-f">gender</div>
    <div class="er-f uq">📧 phone (UQ)</div>
    <div class="er-f">address</div>
    <div class="er-f">blood_group</div>
    <div class="er-f">date_registered</div>
  </div>
  <div class="er-ent">
    <div class="er-head">📅 Appointments</div>
    <div class="er-f pk">🔑 appointment_id (PK)</div>
    <div class="er-f fk">🔗 patient_id (FK)</div>
    <div class="er-f fk">🔗 doctor_id (FK)</div>
    <div class="er-f">appointment_date</div>
    <div class="er-f">appointment_time</div>
    <div class="er-f">status</div>
    <div class="er-f">notes</div>
  </div>
  <div class="er-ent">
    <div class="er-head">💊 Medicines</div>
    <div class="er-f pk">🔑 medicine_id (PK)</div>
    <div class="er-f">name</div>
    <div class="er-f">type</div>
    <div class="er-f">price</div>
    <div class="er-f">stock_qty</div>
    <div class="er-f">expiry_date</div>
  </div>
  <div class="er-ent">
    <div class="er-head">💰 Bills</div>
    <div class="er-f pk">🔑 bill_id (PK)</div>
    <div class="er-f fk">🔗 patient_id (FK)</div>
    <div class="er-f fk">🔗 appointment_id (FK)</div>
    <div class="er-f fk">🔗 medicine_id (FK)</div>
    <div class="er-f">consultation_fee</div>
    <div class="er-f">medicine_cost</div>
    <div class="er-f">total_amount</div>
    <div class="er-f">payment_status</div>
  </div>
</div>
<div class="rel-box">
  <h4>🔗 Relationships</h4>
  <div class="rel-item">👨‍⚕️ <b>Doctors</b> → has many → 📅 <b>Appointments</b> &nbsp;(One-to-Many)</div>
  <div class="rel-item">🤒 <b>Patients</b> → has many → 📅 <b>Appointments</b> &nbsp;(One-to-Many)</div>
  <div class="rel-item">📅 <b>Appointments</b> → has one → 💰 <b>Bills</b> &nbsp;(One-to-One)</div>
  <div class="rel-item">💊 <b>Medicines</b> → referenced in → 💰 <b>Bills</b> &nbsp;(One-to-Many)</div>
  <div class="rel-item">🤒 <b>Patients</b> → has many → 💰 <b>Bills</b> &nbsp;(One-to-Many)</div>
</div>

<?php
// ════════════════════════════════════════════════════════════
//  DFD
// ════════════════════════════════════════════════════════════
elseif ($page === 'dfd'): ?>
<h3>🔄 Data Flow Diagram</h3>
<div class="dfd-box">
  <h4>Level 0 — Context Diagram</h4>
  <div class="dfd-level">
    <div><div class="dfd-ext">👤 Patient</div></div>
    <div class="dfd-arrow">→</div>
    <div><div class="dfd-proc">🏥 Hospital Management System</div></div>
    <div class="dfd-arrow">→</div>
    <div><div class="dfd-ext">👨‍⚕️ Doctor</div></div>
  </div>
  <div class="dfd-level">
    <div><div class="dfd-ext">🏦 Admin</div></div>
    <div class="dfd-arrow">↕</div>
    <div><div class="dfd-proc">🏥 Hospital Management System</div></div>
    <div class="dfd-arrow">→</div>
    <div><div class="dfd-ext">💊 Pharmacy</div></div>
  </div>
</div>
<div class="dfd-box">
  <h4>Level 1 — Main Processes</h4>
  <div class="dfd-level">
    <div><div class="dfd-ext">👤 Patient</div></div>
    <div class="dfd-arrow">→</div>
    <div><div class="dfd-proc">1.0 Register Patient</div></div>
    <div class="dfd-arrow">→</div>
    <div><div class="dfd-store">D1: Patients</div></div>
  </div>
  <div class="dfd-level">
    <div><div class="dfd-ext">👤 Patient</div></div>
    <div class="dfd-arrow">→</div>
    <div><div class="dfd-proc">2.0 Book Appointment</div></div>
    <div class="dfd-arrow">→</div>
    <div><div class="dfd-store">D2: Appointments</div></div>
  </div>
  <div class="dfd-level">
    <div><div class="dfd-ext">👨‍⚕️ Doctor</div></div>
    <div class="dfd-arrow">→</div>
    <div><div class="dfd-proc">3.0 Manage Medicines</div></div>
    <div class="dfd-arrow">→</div>
    <div><div class="dfd-store">D3: Medicines</div></div>
  </div>
  <div class="dfd-level">
    <div><div class="dfd-store">D2: Appointments</div></div>
    <div class="dfd-arrow">→</div>
    <div><div class="dfd-proc">4.0 Generate Bill</div></div>
    <div class="dfd-arrow">→</div>
    <div><div class="dfd-store">D4: Bills</div></div>
  </div>
  <div class="dfd-level">
    <div><div class="dfd-store">D4: Bills</div></div>
    <div class="dfd-arrow">→</div>
    <div><div class="dfd-proc">5.0 Payment Processing</div></div>
    <div class="dfd-arrow">→</div>
    <div><div class="dfd-ext">👤 Patient</div></div>
  </div>
</div>

<?php
// ════════════════════════════════════════════════════════════
//  CONSTRAINTS
// ════════════════════════════════════════════════════════════
elseif ($page === 'constraints'): ?>
<h3>🔒 Database Constraints</h3>
<div class="box">
  <h4 style="color:#0d47a1;margin-bottom:15px;">📋 Doctors Table</h4>
  <div class="cons-item"><span class="cons-badge pk-b">PRIMARY KEY</span><span><b>doctor_id</b> — Unique ID for each doctor (Auto Increment)</span></div>
  <div class="cons-item"><span class="cons-badge uq-b">UNIQUE</span><span><b>phone</b> — No two doctors can have same phone</span></div>
  <div class="cons-item"><span class="cons-badge uq-b">UNIQUE</span><span><b>email</b> — No two doctors can have same email</span></div>
  <div class="cons-item"><span class="cons-badge ck-b">CHECK</span><span><b>experience_years >= 0</b> — Experience cannot be negative</span></div>
  <div class="cons-item"><span class="cons-badge df-b">NOT NULL</span><span><b>name, specialization, phone</b> — These fields are required</span></div>
</div>
<div class="box">
  <h4 style="color:#0d47a1;margin-bottom:15px;">🤒 Patients Table</h4>
  <div class="cons-item"><span class="cons-badge pk-b">PRIMARY KEY</span><span><b>patient_id</b> — Unique ID for each patient</span></div>
  <div class="cons-item"><span class="cons-badge uq-b">UNIQUE</span><span><b>phone</b> — No two patients can have same phone</span></div>
  <div class="cons-item"><span class="cons-badge ck-b">CHECK</span><span><b>age > 0 AND age &lt; 150</b> — Age must be valid</span></div>
  <div class="cons-item"><span class="cons-badge df-b">DEFAULT</span><span><b>date_registered = CURRENT_DATE</b> — Auto sets today's date</span></div>
  <div class="cons-item"><span class="cons-badge df-b">ENUM</span><span><b>gender</b> — Only 'Male', 'Female', 'Other' allowed</span></div>
</div>
<div class="box">
  <h4 style="color:#0d47a1;margin-bottom:15px;">📅 Appointments Table</h4>
  <div class="cons-item"><span class="cons-badge pk-b">PRIMARY KEY</span><span><b>appointment_id</b> — Unique appointment ID</span></div>
  <div class="cons-item"><span class="cons-badge fk-b">FOREIGN KEY</span><span><b>patient_id → Patients(patient_id)</b> — Must exist in Patients</span></div>
  <div class="cons-item"><span class="cons-badge fk-b">FOREIGN KEY</span><span><b>doctor_id → Doctors(doctor_id)</b> — Must exist in Doctors</span></div>
  <div class="cons-item"><span class="cons-badge df-b">DEFAULT</span><span><b>status = 'Scheduled'</b> — New appointments are Scheduled by default</span></div>
  <div class="cons-item"><span class="cons-badge df-b">ENUM</span><span><b>status</b> — Only 'Scheduled', 'Completed', 'Cancelled' allowed</span></div>
</div>
<div class="box">
  <h4 style="color:#0d47a1;margin-bottom:15px;">💊 Medicines Table</h4>
  <div class="cons-item"><span class="cons-badge pk-b">PRIMARY KEY</span><span><b>medicine_id</b> — Unique medicine ID</span></div>
  <div class="cons-item"><span class="cons-badge ck-b">CHECK</span><span><b>price > 0</b> — Price must be positive</span></div>
  <div class="cons-item"><span class="cons-badge ck-b">CHECK</span><span><b>stock_qty >= 0</b> — Stock cannot be negative</span></div>
  <div class="cons-item"><span class="cons-badge df-b">DEFAULT</span><span><b>stock_qty = 0</b> — Default stock is zero</span></div>
</div>
<div class="box">
  <h4 style="color:#0d47a1;margin-bottom:15px;">💰 Bills Table</h4>
  <div class="cons-item"><span class="cons-badge pk-b">PRIMARY KEY</span><span><b>bill_id</b> — Unique bill ID</span></div>
  <div class="cons-item"><span class="cons-badge fk-b">FOREIGN KEY</span><span><b>patient_id → Patients(patient_id)</b></span></div>
  <div class="cons-item"><span class="cons-badge fk-b">FOREIGN KEY</span><span><b>appointment_id → Appointments(appointment_id)</b></span></div>
  <div class="cons-item"><span class="cons-badge fk-b">FOREIGN KEY</span><span><b>medicine_id → Medicines(medicine_id)</b></span></div>
  <div class="cons-item"><span class="cons-badge ck-b">CHECK</span><span><b>total_amount > 0</b> — Bill must have positive amount</span></div>
  <div class="cons-item"><span class="cons-badge df-b">ENUM</span><span><b>payment_status</b> — Only 'Paid', 'Unpaid', 'Partial' allowed</span></div>
</div>

<?php endif; ?>
</div><!-- /cont -->
<?php endif; ?>
</body>
</html>
