<?php
require_once __DIR__ . '/config/bootstrap.php';
try {
    $pdo = db();
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
      id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL,
      email VARCHAR(190) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL,
      role ENUM('admin','faculty','student') NOT NULL DEFAULT 'student',
      department VARCHAR(100) DEFAULT NULL, semester TINYINT DEFAULT NULL,
      roll_no VARCHAR(40) DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS courses (
      id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(30) NOT NULL UNIQUE,
      title VARCHAR(150) NOT NULL, department VARCHAR(100) NOT NULL,
      semester TINYINT NOT NULL, faculty VARCHAR(120) DEFAULT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
      id INT AUTO_INCREMENT PRIMARY KEY, student_id INT NOT NULL, course_id INT NOT NULL,
      attendance_date DATE NOT NULL, status ENUM('Present','Absent','Late') NOT NULL DEFAULT 'Present',
      marked_by INT DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY unique_attendance (student_id, course_id, attendance_date),
      CONSTRAINT fk_att_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
      CONSTRAINT fk_att_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
      CONSTRAINT fk_att_marker FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS notices (
      id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(180) NOT NULL,
      content TEXT NOT NULL, category VARCHAR(60) NOT NULL DEFAULT 'General',
      posted_by INT DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      CONSTRAINT fk_notice_user FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB");
    $q=$pdo->prepare("SELECT id FROM users WHERE email=?");
    $q->execute(['admin@campusconnect.local']);
    if (!$q->fetch()) {
        $q=$pdo->prepare("INSERT INTO users(name,email,password,role,department) VALUES(?,?,?,?,?)");
        $q->execute(['Campus Administrator','admin@campusconnect.local',password_hash('Admin@123', PASSWORD_DEFAULT),'admin','Administration']);
    }
    $count=(int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
    if ($count===0) {
        $pdo->exec("INSERT INTO courses(code,title,department,semester,faculty) VALUES
        ('MCA101','Web Technology','MCA',1,'Prof. A. Kulkarni'),
        ('MCA102','Data Structures and Algorithms','MCA',1,'Prof. S. Patil'),
        ('MCA103','Database Management Systems','MCA',1,'Prof. R. Joshi')");
    }
    $count=(int)$pdo->query("SELECT COUNT(*) FROM notices")->fetchColumn();
    if ($count===0) {
        $admin=(int)$pdo->query("SELECT id FROM users WHERE email='admin@campusconnect.local'")->fetchColumn();
        $q=$pdo->prepare("INSERT INTO notices(title,content,category,posted_by) VALUES(?,?,?,?)");
        $q->execute(['Welcome to Campus Connect','Welcome! Please check this portal regularly for academic updates, attendance and campus announcements.','General',$admin]);
    }
    echo '<!doctype html><html><head><meta charset="utf-8"><title>Campus Connect Setup</title><link rel="stylesheet" href="assets/css/style.css"></head><body class="setup-page"><main class="setup-card"><div class="brand-mark">CC</div><h1>Setup completed</h1><p>Database tables and starter records are ready.</p><div class="credentials"><b>Admin login</b><br>admin@campusconnect.local<br>Password: Admin@123</div><p class="warning">Change this password after signing in, then delete setup.php.</p><a class="btn primary" href="index.php">Go to Campus Connect</a></main></body></html>';
} catch (Throwable $e) {
    http_response_code(500);
    echo '<h2>Setup failed</h2><p>'.htmlspecialchars($e->getMessage()).'</p><p>Check config/database.php and import database/schema.sql in phpMyAdmin.</p>';
}
