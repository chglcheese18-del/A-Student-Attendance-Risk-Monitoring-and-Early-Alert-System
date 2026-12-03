<?php
// ===== CONFIG (change DB_PASS only if your MySQL root has a password) =====
const DB_HOST='localhost',DB_NAME='attendance_risk',DB_USER='root',DB_PASS='';
const APP_NAME='Attendance Risk Monitor';
const ST=['Present','Late','Absent','Excused'];
session_start();
try{ $pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); }
catch(PDOException $e){ die('Cannot connect to the database. Start MySQL in XAMPP, then import database.sql in phpMyAdmin.'); }
require __DIR__.'/seed.php';

// ===== Security helpers =====
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function csrf_field(){ if(empty($_SESSION['t']))$_SESSION['t']=bin2hex(random_bytes(16)); return '<input type="hidden" name="_t" value="'.$_SESSION['t'].'">';}
function csrf_check(){ if(!hash_equals($_SESSION['t']??'',$_POST['_t']??'')){http_response_code(419);die('Invalid request token. Go back and try again.');}}
function user(){return $_SESSION['user']??null;}
function require_login(){ if(!user()){header('Location: login.php');exit;}}
function require_admin(){ require_login(); if(user()['role']!=='admin'){http_response_code(403);die('This page is for administrators only.');}}
function flash($m=null){ if($m!==null){$_SESSION['f']=$m;return;} $x=$_SESSION['f']??null; unset($_SESSION['f']); return $x;}

// ===== Risk engine: rule-based and explainable =====
// score = absences x absent_pts + lates x late_pts + streak bonus (consecutive absences), capped at 100
function cfg(){ static $c; global $pdo; if(!$c)$c=array_map('intval',$pdo->query('SELECT k,v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR)); return $c; }
function risk_map(array $ids){ global $pdo; if(!$ids)return []; $c=cfg(); $ids=array_map('intval',$ids);
 $s=$pdo->query('SELECT student_id,status FROM attendance WHERE att_date>=DATE_SUB(CURDATE(),INTERVAL '.$c['window_days'].' DAY) AND student_id IN('.implode(',',$ids).') ORDER BY student_id,att_date DESC');
 $m=[]; foreach($ids as $i)$m[$i]=['P'=>0,'L'=>0,'A'=>0,'E'=>0,'n'=>0,'streak'=>0,'run'=>true];
 foreach($s as $r){ $k=$r['status'][0]; $x=&$m[$r['student_id']]; $x[$k]++; $x['n']++; if($x['run']){ if($k==='A')$x['streak']++; else $x['run']=false; } unset($x); }
 foreach($m as &$x){
  $x['bonus']=$x['streak']>=$c['streak_days']?$c['streak_bonus']:0;
  $x['score']=min(100,$x['A']*$c['absent_pts']+$x['L']*$c['late_pts']+$x['bonus']);
  $x['rate']=$x['n']?round(($x['P']+$x['L']+$x['E'])/$x['n']*100):100;
  $x['level']=$x['score']>=$c['crit_at']?'Critical':($x['score']>=$c['high_at']?'High':($x['score']>=$c['mod_at']?'Moderate':'Low'));
 } return $m; }
function alert_reason($x){ $p=[]; if($x['A'])$p[]=$x['A'].' absence'.($x['A']>1?'s':''); if($x['L'])$p[]=$x['L'].' late arrival'.($x['L']>1?'s':''); if($x['bonus'])$p[]=$x['streak'].' absences in a row';
 return implode(', ',$p).' in the last '.cfg()['window_days'].' days'; }
// Early alert: raised when a student reaches High or Critical and has no unresolved alert yet
function refresh_alerts(array $ids){ global $pdo; $new=0;
 foreach(risk_map($ids) as $sid=>$x){ if($x['level']!=='High'&&$x['level']!=='Critical')continue;
  $o=$pdo->prepare("SELECT id FROM alerts WHERE student_id=? AND status<>'Resolved'"); $o->execute([$sid]); $a=$o->fetchColumn();
  if($a) $pdo->prepare('UPDATE alerts SET level=?,score=?,reason=? WHERE id=?')->execute([$x['level'],$x['score'],alert_reason($x),$a]);
  else{ $pdo->prepare('INSERT INTO alerts(student_id,level,score,reason) VALUES(?,?,?,?)')->execute([$sid,$x['level'],$x['score'],alert_reason($x)]); $new++; }
 } return $new; }

// ===== Data scope: admin sees everything, a teacher sees only their own sections =====
function my_sections(){ global $pdo; $u=user(); if($u['role']==='admin')return $pdo->query('SELECT * FROM sections ORDER BY name')->fetchAll();
 $s=$pdo->prepare('SELECT * FROM sections WHERE teacher_id=? ORDER BY name'); $s->execute([$u['id']]); return $s->fetchAll(); }
function scope_ids(){ return array_map('intval',array_column(my_sections(),'id')); }
function my_students($sec=0){ global $pdo; $ids=scope_ids(); if($sec)$ids=in_array($sec,$ids)?[(int)$sec]:[]; if(!$ids)return [];
 return $pdo->query('SELECT st.*,sc.name section FROM students st JOIN sections sc ON sc.id=st.section_id WHERE st.is_active=1 AND st.section_id IN('.implode(',',$ids).') ORDER BY st.full_name')->fetchAll(); }
function open_alerts(){ global $pdo; $ids=scope_ids(); if(!$ids)return 0;
 return (int)$pdo->query("SELECT COUNT(*) FROM alerts a JOIN students s ON s.id=a.student_id WHERE a.status<>'Resolved' AND s.is_active=1 AND s.section_id IN(".implode(',',$ids).')')->fetchColumn(); }

// ===== View helpers =====
function lv($l){return 'lv-'.strtolower($l);}
function rb($l){return '<span class="rb '.lv($l).'">'.e($l).'</span>';}
function ini($n){ $p=preg_split('/\s+/',trim($n)); return strtoupper(substr($p[0],0,1).(count($p)>1?substr(end($p),0,1):'')); }
function gauge($s,$l,$z=96){ $c=263.9; $d=round($s/100*$c,1);
 return '<svg class="gauge '.lv($l).'" width="'.$z.'" height="'.$z.'" viewBox="0 0 100 100" role="img" aria-label="Risk score '.$s.' out of 100, '.$l.'"><circle class="g-bg" cx="50" cy="50" r="42"/><circle class="g-fg" cx="50" cy="50" r="42" stroke-dasharray="'.$d.' '.$c.'" transform="rotate(-90 50 50)"/><text x="50" y="58" text-anchor="middle" class="g-t">'.$s.'</text></svg>'; }
function icon($n){ $p=['dash'=>'<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
 'cal'=>'<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 10h18M9 15l2 2 4-4"/>',
 'users'=>'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M16 4.5a3.5 3.5 0 010 7M18 14c2.2.6 3.5 2.6 3.5 6"/>',
 'bell'=>'<path d="M6 17v-6a6 6 0 1112 0v6l1.5 2h-15zM10 21h4"/>',
 'set'=>'<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>'][$n];
 return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$p.'</svg>'; }

// ===== Layout =====
function page_start($title,$active='',$shell=true){ global $SHELL; $SHELL=$shell; $u=user(); $f=flash(); $n=($u&&$shell)?open_alerts():0;
 $nav=[['dashboard.php','Dashboard','dash'],['attendance.php','Take attendance','cal'],['students.php','Students','users'],['alerts.php','Early alerts','bell']];
 if($u&&$u['role']==='admin')$nav[]=['settings.php','Rules and accounts','set'];
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($title)?> | <?=APP_NAME?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('sarm-theme')||'light'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Hanken+Grotesk:wght@400;500;700&family=JetBrains+Mono:wght@500;700&display=swap">
<link rel="stylesheet" href="assets/css/style.css">
</head><body class="<?=$shell&&$u?'':'bare'?>">
<?php if($shell&&$u): ?>
<div class="scrim"></div>
<div class="app">
 <aside class="side" id="side">
  <div class="brand"><i><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round"><path d="M3 17l5-6 4 3 8-9"/></svg></i><span>Attendance<br>Risk Monitor</span></div>
  <nav class="nav" aria-label="Main">
   <?php foreach($nav as [$h,$t,$i]): ?><a href="<?=$h?>"<?=$active===$h?' class="on" aria-current="page"':''?>><?=icon($i)?><span><?=$t?></span><?php if($h==='alerts.php'&&$n): ?><b class="cnt"><?=$n?></b><?php endif; ?></a><?php endforeach; ?>
  </nav>
  <div class="who"><span class="av"><?=e(ini($u['name']))?></span><div><b><?=e($u['name'])?></b><small><?=$u['role']==='admin'?'Administrator':'Teacher'?></small></div><a href="logout.php" title="Log out" class="out">Log out</a></div>
 </aside>
 <div class="main">
  <header class="top">
   <button class="iconbtn menu" id="menu" aria-label="Open menu"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
   <h1><?=e($title)?></h1>
   <span class="sp"></span>
   <a class="iconbtn" href="alerts.php" aria-label="<?=$n?> unresolved alerts"><?=icon('bell')?><?php if($n): ?><b class="dot"><?=$n?></b><?php endif; ?></a>
   <button class="iconbtn" id="theme" aria-label="Switch light or dark theme"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M20 14.5A8.5 8.5 0 019.5 4 8.5 8.5 0 1020 14.5z"/></svg></button>
  </header>
  <main id="c">
<?php endif; if($f): ?><div class="toast" role="status"><?=e($f)?></div><?php endif;
}
function page_end(){ global $SHELL; echo ($SHELL?'</main></div></div>':'').'<script src="assets/js/app.js"></script></body></html>'; }

if(!$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()) seed_demo();
