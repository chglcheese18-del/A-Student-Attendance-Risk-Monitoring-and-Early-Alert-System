<?php require 'includes/core.php'; require_login();
$id=(int)($_GET['id']??0); $secs=my_sections(); $sec=scope_ids();
$d=['student_no'=>'','full_name'=>'','section_id'=>$secs[0]['id']??'','guardian_name'=>'','guardian_contact'=>'','is_active'=>1];
if($id){ $s=$pdo->prepare('SELECT * FROM students WHERE id=?'); $s->execute([$id]); $r=$s->fetch(); if(!$r||!in_array($r['section_id'],$sec))die('Student not found.'); $d=$r; }
$err=[];
if($_SERVER['REQUEST_METHOD']==='POST'){ csrf_check();
 foreach(['student_no','full_name','section_id','guardian_name','guardian_contact'] as $k)$d[$k]=trim($_POST[$k]??'');
 $d['is_active']=$id?(isset($_POST['is_active'])?1:0):1;
 if(!preg_match('/^[A-Za-z0-9\-]{3,20}$/',$d['student_no']))$err[]='Student number must be 3 to 20 letters, numbers or dashes.';
 if(strlen($d['full_name'])<3)$err[]='Enter the full name.';
 if(!in_array($d['section_id'],$sec))$err[]='Choose one of your sections.';
 if($d['guardian_contact']!==''&&!preg_match('/^[0-9+\-\s]{7,20}$/',$d['guardian_contact']))$err[]='Guardian contact looks invalid.';
 if(!$err){ $u=$pdo->prepare('SELECT COUNT(*) FROM students WHERE student_no=? AND id<>?'); $u->execute([$d['student_no'],$id]); if($u->fetchColumn())$err[]='That student number is already used.'; }
 if(!$err){ $f=[$d['student_no'],$d['full_name'],$d['section_id'],$d['guardian_name'],$d['guardian_contact']];
  if($id){ $pdo->prepare('UPDATE students SET student_no=?,full_name=?,section_id=?,guardian_name=?,guardian_contact=?,is_active=? WHERE id=?')->execute([...$f,$d['is_active'],$id]); flash('Student updated.'); }
  else{ $pdo->prepare('INSERT INTO students(student_no,full_name,section_id,guardian_name,guardian_contact) VALUES(?,?,?,?,?)')->execute($f); $id=(int)$pdo->lastInsertId(); flash('Student added.'); }
  header("Location: student.php?id=$id"); exit; } }
page_start($id?'Edit student':'Add student','students.php'); ?>
<?php if($err): ?><div class="msg err" role="alert"><?php foreach($err as $m) echo '<div>'.e($m).'</div>'; ?></div><?php endif; ?>
<form method="post" class="form" data-load><?=csrf_field()?>
 <div class="g2"><div><label for="a">Student number</label><input id="a" name="student_no" value="<?=e($d['student_no'])?>" maxlength="20" required></div>
 <div><label for="b">Section</label><select id="b" name="section_id"><?php foreach($secs as $s) echo '<option value="'.$s['id'].'"'.($s['id']==$d['section_id']?' selected':'').'>'.e($s['name']).'</option>'; ?></select></div></div>
 <label for="c">Full name</label><input id="c" name="full_name" value="<?=e($d['full_name'])?>" maxlength="100" required>
 <div class="g2"><div><label for="g">Guardian name</label><input id="g" name="guardian_name" value="<?=e($d['guardian_name'])?>" maxlength="100"></div>
 <div><label for="h">Guardian contact number</label><input id="h" name="guardian_contact" value="<?=e($d['guardian_contact'])?>" maxlength="20"></div></div>
 <?php if($id): ?><label class="chk"><input type="checkbox" name="is_active"<?=$d['is_active']?' checked':''?>> Student is active (uncheck to stop monitoring)</label><?php endif; ?>
 <div class="acts"><button class="btn" type="submit">Save student</button><a class="btn ghost" href="students.php">Cancel</a></div>
</form>
<?php page_end();
