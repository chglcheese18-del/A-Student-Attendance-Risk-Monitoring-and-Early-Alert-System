<?php require 'includes/core.php'; require_login();
$secs=my_sections(); $sid=(int)($_GET['sec']??$_POST['sec']??($secs[0]['id']??0)); $okSec=in_array($sid,scope_ids());
$date=$_GET['date']??$_POST['date']??date('Y-m-d'); $dt=DateTime::createFromFormat('Y-m-d',$date);
if(!$dt||$dt->format('Y-m-d')!==$date||$date>date('Y-m-d'))$date=date('Y-m-d');
$stu=$okSec?my_students($sid):[];
if($_SERVER['REQUEST_METHOD']==='POST'&&$okSec){ csrf_check();
 $q=$pdo->prepare('INSERT INTO attendance(student_id,att_date,status,marked_by) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status),marked_by=VALUES(marked_by)'); $n=0;
 foreach($stu as $s){ $v=$_POST['s'][$s['id']]??''; if(in_array($v,ST,true)){ $q->execute([$s['id'],$date,$v,user()['id']]); $n++; } }
 $new=refresh_alerts(array_column($stu,'id'));
 flash("Saved $n attendance mark".($n==1?'':'s').'.'.($new?" $new new early alert".($new>1?'s':'').' raised.':''));
 header("Location: attendance.php?sec=$sid&date=$date"); exit; }
$cur=[]; if($stu){ $r=$pdo->prepare('SELECT student_id,status FROM attendance WHERE att_date=? AND student_id IN('.implode(',',array_map('intval',array_column($stu,'id'))).')'); $r->execute([$date]); $cur=$r->fetchAll(PDO::FETCH_KEY_PAIR); }
$rm=risk_map(array_column($stu,'id'));
$lab=['Present'=>['P','resent'],'Late'=>['L','ate'],'Absent'=>['A','bsent'],'Excused'=>['E','xcused']];
page_start('Take attendance','attendance.php');
if(!$secs): ?><div class="empty"><h2>No sections assigned to you</h2><p>Ask an administrator to assign you to a section.</p></div><?php else: ?>
<form class="bar" method="get"><label>Section <select name="sec" data-auto><?php foreach($secs as $s) echo '<option value="'.$s['id'].'"'.($s['id']==$sid?' selected':'').'>'.e($s['name']).'</option>'; ?></select></label>
 <label>Date <input type="date" name="date" value="<?=e($date)?>" max="<?=date('Y-m-d')?>" data-auto></label></form>
<?php if(!$stu): ?><div class="empty"><h2>No students in this section</h2><a class="btn" href="student_form.php">Add a student</a></div><?php else: ?>
<form method="post" id="att" data-load><?=csrf_field()?><input type="hidden" name="sec" value="<?=$sid?>"><input type="hidden" name="date" value="<?=e($date)?>">
 <div class="livebar" aria-live="polite"><div class="prog"><i id="prog"></i></div>
  <p><span class="chip lv-low"><i></i>Present <b data-c="Present">0</b></span><span class="chip lv-moderate"><i></i>Late <b data-c="Late">0</b></span><span class="chip lv-critical"><i></i>Absent <b data-c="Absent">0</b></span><span class="chip x"><i></i>Excused <b data-c="Excused">0</b></span><span class="chip n">Not marked <b data-c="none">0</b></span></p>
  <button type="button" class="btn ghost" id="allp">Mark everyone present</button></div>
 <?php foreach($stu as $s): $x=$rm[$s['id']]; $c=$cur[$s['id']]??''; ?>
 <div class="arow" data-s="<?=$c?>"><span class="av"><?=e(ini($s['full_name']))?></span>
  <div class="nm"><b><?=e($s['full_name'])?></b><small><span class="mono"><?=e($s['student_no'])?></span> <?=rb($x['level'])?></small></div>
  <fieldset class="seg" role="radiogroup"><legend class="sr">Attendance for <?=e($s['full_name'])?></legend>
  <?php foreach($lab as $k=>[$a,$b]): ?><label class="o-<?=strtolower($k)?>"><input type="radio" name="s[<?=$s['id']?>]" value="<?=$k?>"<?=$c===$k?' checked':''?>><span><i><?=$a?></i><u><?=$b?></u></span></label><?php endforeach; ?></fieldset></div>
 <?php endforeach; ?>
 <div class="savebar"><button class="btn" type="submit">Save attendance</button></div>
</form>
<?php endif; endif; page_end();
