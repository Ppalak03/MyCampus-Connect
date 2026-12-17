<?php
require_once __DIR__ . '/../config/bootstrap.php';
header('Cache-Control: no-store');
$method=api_method();
$path=parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$segments=array_values(array_filter(explode('/', trim($path,'/'))));
$apiPosition=array_search('api',$segments,true);
$parts=($apiPosition===false)?[]:array_slice($segments,$apiPosition+1);
$resource=$parts[0] ?? '';
$id=isset($parts[1]) && ctype_digit($parts[1]) ? (int)$parts[1] : null;
try {
  $pdo=db();
  if ($resource==='auth' && ($parts[1] ?? '')==='login' && $method==='POST') {
    $d=body_json(); $email=clean_string($d['email']??'',190); $pass=(string)($d['password']??'');
    $q=$pdo->prepare("SELECT id,name,email,password,role,department,semester,roll_no FROM users WHERE email=?");
    $q->execute([$email]); $u=$q->fetch();
    if (!$u || !password_verify($pass,$u['password'])) json_response(['error'=>'Invalid email or password'],401);
    unset($u['password']); session_regenerate_id(true); $_SESSION['user']=$u;
    json_response(['message'=>'Login successful','user'=>$u]);
  }
  if ($resource==='auth' && ($parts[1] ?? '')==='logout' && $method==='POST') { $_SESSION=[]; session_destroy(); json_response(['message'=>'Logged out']); }
  if ($resource==='auth' && ($parts[1] ?? '')==='me' && $method==='GET') json_response(['user'=>require_login()]);
  if ($resource==='dashboard' && $method==='GET') {
    $u=require_login();
    $students=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
    $courses=(int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
    $notices=(int)$pdo->query("SELECT COUNT(*) FROM notices")->fetchColumn();
    if ($u['role']==='student') {
      $q=$pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id=?"); $q->execute([$u['id']]); $records=(int)$q->fetchColumn();
      $q=$pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id=? AND status='Present'"); $q->execute([$u['id']]); $present=(int)$q->fetchColumn();
    } else { $records=(int)$pdo->query("SELECT COUNT(*) FROM attendance")->fetchColumn(); $present=(int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE status='Present'")->fetchColumn(); }
    json_response(['stats'=>['students'=>$students,'courses'=>$courses,'notices'=>$notices,'attendance_records'=>$records,'present_records'=>$present]]);
  }
  if ($resource==='students') {
    if ($method==='GET') {
      $u=require_login();
      if ($id) {
        if ($u['role']==='student' && $u['id']!==$id) json_response(['error'=>'Forbidden'],403);
        $q=$pdo->prepare("SELECT id,name,email,role,department,semester,roll_no,created_at FROM users WHERE id=? AND role='student'"); $q->execute([$id]); $row=$q->fetch();
        if (!$row) json_response(['error'=>'Student not found'],404); json_response(['student'=>$row]);
      }
      require_role(['admin','faculty']);
      $rows=$pdo->query("SELECT id,name,email,department,semester,roll_no,created_at FROM users WHERE role='student' ORDER BY name")->fetchAll();
      json_response(['students'=>$rows]);
    }
    if ($method==='POST') {
      require_role(['admin']); $d=body_json();
      $name=clean_string($d['name']??'',120); $email=clean_string($d['email']??'',190); $password=(string)($d['password']??'');
      $dept=clean_string($d['department']??'MCA',100); $sem=(int)($d['semester']??1); $roll=clean_string($d['roll_no']??'',40);
      if (!$name || !valid_email($email) || strlen($password)<8 || $sem<1 || $sem>8) json_response(['error'=>'Provide a name, valid email, password of at least 8 characters and semester from 1 to 8'],422);
      try { $q=$pdo->prepare("INSERT INTO users(name,email,password,role,department,semester,roll_no) VALUES(?,?,?,'student',?,?,?)"); $q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$dept,$sem,$roll]); }
      catch(PDOException $e) { if ($e->getCode()==='23000') json_response(['error'=>'Email already exists'],409); throw $e; }
      json_response(['message'=>'Student registered successfully','studentId'=>(int)$pdo->lastInsertId(),'status'=>'success'],201);
    }
    if ($method==='PUT' && $id) {
      require_role(['admin']); $d=body_json(); $q=$pdo->prepare("SELECT id FROM users WHERE id=? AND role='student'"); $q->execute([$id]); if(!$q->fetch()) json_response(['error'=>'Student not found'],404);
      $name=clean_string($d['name']??'',120); $email=clean_string($d['email']??'',190); $dept=clean_string($d['department']??'',100); $sem=(int)($d['semester']??1); $roll=clean_string($d['roll_no']??'',40);
      if(!$name || !valid_email($email) || $sem<1 || $sem>8) json_response(['error'=>'Invalid student details'],422);
      $q=$pdo->prepare("UPDATE users SET name=?,email=?,department=?,semester=?,roll_no=? WHERE id=?"); $q->execute([$name,$email,$dept,$sem,$roll,$id]); json_response(['message'=>'Student details updated successfully']);
    }
    if ($method==='DELETE' && $id) { require_role(['admin']); $q=$pdo->prepare("DELETE FROM users WHERE id=? AND role='student'"); $q->execute([$id]); if(!$q->rowCount()) json_response(['error'=>'Student not found'],404); json_response(['message'=>'Student record deleted successfully']); }
  }
  if ($resource==='courses') {
    require_login();
    if($method==='GET') json_response(['courses'=>$pdo->query("SELECT * FROM courses ORDER BY department,semester,code")->fetchAll()]);
    if($method==='POST') { require_role(['admin']); $d=body_json(); $code=clean_string($d['code']??'',30); $title=clean_string($d['title']??'',150); $dept=clean_string($d['department']??'',100); $sem=(int)($d['semester']??1); $faculty=clean_string($d['faculty']??'',120); if(!$code||!$title||!$dept||$sem<1||$sem>8) json_response(['error'=>'Complete all required course fields'],422); $q=$pdo->prepare("INSERT INTO courses(code,title,department,semester,faculty) VALUES(?,?,?,?,?)"); try{$q->execute([$code,$title,$dept,$sem,$faculty]);}catch(PDOException $e){if($e->getCode()==='23000')json_response(['error'=>'Course code already exists'],409);throw $e;} json_response(['message'=>'Course created','id'=>(int)$pdo->lastInsertId()],201); }
    if($id && $method==='PUT') { require_role(['admin']); $d=body_json(); $q=$pdo->prepare("UPDATE courses SET code=?,title=?,department=?,semester=?,faculty=? WHERE id=?"); $q->execute([clean_string($d['code']??'',30),clean_string($d['title']??'',150),clean_string($d['department']??'',100),(int)($d['semester']??1),clean_string($d['faculty']??'',120),$id]); json_response(['message'=>'Course updated']); }
    if($id && $method==='DELETE') { require_role(['admin']); $q=$pdo->prepare("DELETE FROM courses WHERE id=?"); $q->execute([$id]); json_response(['message'=>'Course deleted']); }
  }
  if ($resource==='attendance') {
    $u=require_login();
    if($method==='GET') {
      if($u['role']==='student') $sid=$u['id']; else $sid=$id;
      if($sid) { $q=$pdo->prepare("SELECT a.id,a.student_id,a.course_id,a.attendance_date,a.status,c.code,c.title AS course,u.name AS student_name FROM attendance a JOIN courses c ON c.id=a.course_id JOIN users u ON u.id=a.student_id WHERE a.student_id=? ORDER BY a.attendance_date DESC"); $q->execute([$sid]); json_response(['attendance'=>$q->fetchAll()]); }
      require_role(['admin','faculty']);
      $rows=$pdo->query("SELECT a.id,a.student_id,a.course_id,a.attendance_date,a.status,c.code,c.title AS course,u.name AS student_name FROM attendance a JOIN courses c ON c.id=a.course_id JOIN users u ON u.id=a.student_id ORDER BY a.attendance_date DESC LIMIT 300")->fetchAll(); json_response(['attendance'=>$rows]);
    }
    if($method==='POST') { $actor=require_role(['admin','faculty']); $d=body_json(); $sid=(int)($d['student_id']??0); $cid=(int)($d['course_id']??0); $date=clean_string($d['date']??date('Y-m-d'),10); $status=clean_string($d['status']??'Present',10); if(!$sid||!$cid||!in_array($status,['Present','Absent','Late'],true)) json_response(['error'=>'Invalid attendance details'],422); try{$q=$pdo->prepare("INSERT INTO attendance(student_id,course_id,attendance_date,status,marked_by) VALUES(?,?,?,?,?)");$q->execute([$sid,$cid,$date,$status,$actor['id']]);}catch(PDOException $e){if($e->getCode()==='23000')json_response(['error'=>'Attendance for this student, course and date already exists'],409);throw $e;} json_response(['message'=>'Attendance saved','id'=>(int)$pdo->lastInsertId()],201); }
    if($id && $method==='PUT') { $actor=require_role(['admin','faculty']); $d=body_json(); $status=clean_string($d['status']??'',10); if(!in_array($status,['Present','Absent','Late'],true))json_response(['error'=>'Invalid status'],422); $q=$pdo->prepare("UPDATE attendance SET status=? WHERE id=?");$q->execute([$status,$id]);json_response(['message'=>'Attendance updated']);}
    if($id && $method==='DELETE') { require_role(['admin','faculty']); $q=$pdo->prepare("DELETE FROM attendance WHERE id=?");$q->execute([$id]);json_response(['message'=>'Attendance deleted']);}
  }
  if ($resource==='notices') {
    require_login();
    if($method==='GET') json_response(['notices'=>$pdo->query("SELECT n.id,n.title,n.content,n.category,n.created_at,u.name AS author FROM notices n LEFT JOIN users u ON u.id=n.posted_by ORDER BY n.created_at DESC")->fetchAll()]);
    if($method==='POST') { $actor=require_role(['admin','faculty']); $d=body_json(); $title=clean_string($d['title']??'',180); $content=clean_string($d['content']??'',5000); $cat=clean_string($d['category']??'General',60); if(!$title||!$content)json_response(['error'=>'Title and content are required'],422); $q=$pdo->prepare("INSERT INTO notices(title,content,category,posted_by) VALUES(?,?,?,?)");$q->execute([$title,$content,$cat,$actor['id']]);json_response(['message'=>'Notice published','id'=>(int)$pdo->lastInsertId()],201);}
    if($id && $method==='PUT') { $actor=require_role(['admin','faculty']); $d=body_json(); $q=$pdo->prepare("UPDATE notices SET title=?,content=?,category=? WHERE id=?");$q->execute([clean_string($d['title']??'',180),clean_string($d['content']??'',5000),clean_string($d['category']??'General',60),$id]);json_response(['message'=>'Notice updated']);}
    if($id && $method==='DELETE') { require_role(['admin','faculty']); $q=$pdo->prepare("DELETE FROM notices WHERE id=?");$q->execute([$id]);json_response(['message'=>'Notice deleted']);}
  }
  json_response(['error'=>'Endpoint not found','path'=>$path],404);
} catch(Throwable $e) {
  error_log((string)$e);
  json_response(['error'=>'Server error. Check PHP error log and database configuration.'],500);
}
