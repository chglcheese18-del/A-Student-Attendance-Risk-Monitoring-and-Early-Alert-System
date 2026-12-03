<?php require 'includes/core.php'; require_admin();
if(isset($_GET['recalc'])){ $n=refresh_alerts($pdo->query('SELECT id FROM students WHERE is_active=1')->fetchAll(PDO::FETCH_COLUMN)); flash('Rules saved. '.($n?"$n new alert".($n>1?'s':'').' raised.':'Alerts are up to date.')); header('Location: settings.php'); exit; }
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){ csrf_check(); $do=$_POST['do']??'';
 if($do==='rules'){
  $lim=['window_days'=>[7,90],'absent_pts'=>[1,50],'late_pts'=>[0,20],'streak_days'=>[2,10],'streak_bonus'=>[0,50],'mod_at'=>[1,99],'high_at'=>[1,99],'crit_at'=>[1,100]]; $v=[];
  foreach($lim as $k=>[$lo,$hi]){ $v[$k]=(int)($_POST[$k]??0); if($v[$k]<$lo||$v[$k]>$hi)$err="Every value must be a whole number in its allowed range ($k: $lo to $hi)."; }
  if(!$err&&!($v['mod_at']<$v['high_at']&&$v['high_at']<$v['crit_at']))$err='Level cut-offs must increase: Moderate, then High, then Critical.';
  if(!$err){ $u=$pdo->prepare('UPDATE settings SET v=? WHERE k=?'); foreach($v as $k=>$x)$u->execute([$x,$k]); header('Location: settings.php?recalc=1'); exit; }
 }elseif($do==='section'){
  $nm=trim($_POST['name']??''); $t=(int)($_POST['teacher_id']??0)?:null;
  if(strlen($nm)<2)$err='Enter a section name.'; else try{ $pdo->prepare('INSERT INTO sections(name,teacher_id) VALUES(?,?)')->execute([$nm,$t]); flash('Section added.'); header('Location: settings.php'); exit; }catch(PDOException $e){ $err='That section already exists.'; }
 }elseif($do==='assign'){ $pdo->prepare('UPDATE sections SET teacher_id=? WHERE id=?')->execute([(int)($_POST['teacher_id']??0)?:null,(int)$_POST['sec']]); flash('Adviser updated.'); header('Location: settings.php'); exit;
 }elseif($do==='user'){
  $n=trim($_POST['full_name']??''); $un=trim($_POST['username']??''); $pw=$_POST['password']??''; $r=($_POST['role']??'')==='admin'?'admin':'teacher';
  if($n===''||!preg_match('/^[a-zA-Z0-9_.]{3,30}$/',$un)||strlen($pw)<8)$err='Enter a name, a username of 3 to 30 letters or numbers, and a password of at least 8 characters.';
  else try{ $pdo->prepare('INSERT INTO users(full_name,username,password_hash,role) VALUES(?,?,?,?)')->execute([$n,$un,password_hash($pw,PASSWORD_DEFAULT),$r]); flash('Account created.'); header('Location: settings.php'); exit; }catch(PDOException $e){ $err='That username is taken.'; }
 }
}
$c=cfg(); $teachers=$pdo->query("SELECT id,full_name FROM users WHERE role='teacher' AND is_active=1 ORDER BY full_name")->fetchAll();
$secs=$pdo->query('SELECT sc.*,u.full_name adviser,(SELECT COUNT(*) FROM students s WHERE s.section_id=sc.id AND s.is_active=1) n FROM sections sc LEFT JOIN users u ON u.id=sc.teacher_id ORDER BY sc.name')->fetchAll();
$users=$pdo->query('SELECT full_name,username,role FROM users ORDER BY id')->fetchAll();
$tsel=function($sel=0)use($teachers){ $h='<option value="">No adviser</option>'; foreach($teachers as $t)$h.='<option value="'.$t['id'].'"'.($t['id']==$sel?' selected':'').'>'.e($t['full_name']).'</option>'; return $h; };
page_start('Rules and accounts','settings.php'); if($err): ?><div class="msg err" role="alert"><?=e($err)?></div><?php endif; ?>
<div class="cols">
 <section class="panel"><h3>Risk rules</h3><p class="mut sm">Score = absences x points + late arrivals x points + streak bonus. Changing a rule re-checks every student.</p>
 <form method="post" class="form" data-load><?=csrf_field()?><input type="hidden" name="do" value="rules"><div class="g2">
 <?php foreach(['window_days'=>'Days to look back','absent_pts'=>'Points per absence','late_pts'=>'Points per late arrival','streak_days'=>'Absences in a row for bonus','streak_bonus'=>'Streak bonus points','mod_at'=>'Moderate from score','high_at'=>'High from score (raises alert)','crit_at'=>'Critical from score'] as $k=>$t): ?>
 <div><label for="<?=$k?>"><?=$t?></label><input id="<?=$k?>" type="number" name="<?=$k?>" value="<?=$c[$k]?>" required></div><?php endforeach; ?></div>
 <div class="acts"><button class="btn" type="submit">Save rules</button></div></form></section>
 <section class="panel"><h3>Sections</h3>
 <?php foreach($secs as $s): ?><form method="post" class="inl" data-load><?=csrf_field()?><input type="hidden" name="do" value="assign"><input type="hidden" name="sec" value="<?=$s['id']?>">
  <span><b><?=e($s['name'])?></b><small><?=$s['n']?> students</small></span><select name="teacher_id" aria-label="Adviser for <?=e($s['name'])?>"><?=$tsel($s['teacher_id'])?></select><button class="btn ghost" type="submit">Assign</button></form><?php endforeach; ?>
 <form method="post" class="form" data-load><?=csrf_field()?><input type="hidden" name="do" value="section"><h3>Add a section</h3><div class="g2"><div><label for="sn">Section name</label><input id="sn" name="name" required></div><div><label for="st">Adviser</label><select id="st" name="teacher_id"><?=$tsel()?></select></div></div><div class="acts"><button class="btn" type="submit">Add section</button></div></form></section>
</div>
<section class="panel"><h3>Accounts</h3>
 <div class="tablewrap"><table><thead><tr><th>Name</th><th>Username</th><th>Role</th></tr></thead><tbody><?php foreach($users as $u) echo '<tr><td>'.e($u['full_name']).'</td><td class="mono">'.e($u['username']).'</td><td>'.e($u['role']).'</td></tr>'; ?></tbody></table></div>
 <form method="post" class="form" data-load><?=csrf_field()?><input type="hidden" name="do" value="user"><h3>Create an account</h3><div class="g2">
  <div><label for="fn">Full name</label><input id="fn" name="full_name" required></div><div><label for="un">Username</label><input id="un" name="username" required></div>
  <div><label for="pw">Password (8 or more characters)</label><input id="pw" type="password" name="password" minlength="8" required></div><div><label for="rl">Role</label><select id="rl" name="role"><option value="teacher">Teacher</option><option value="admin">Administrator</option></select></div></div>
 <div class="acts"><button class="btn" type="submit">Create account</button></div></form></section>
<?php page_end();
