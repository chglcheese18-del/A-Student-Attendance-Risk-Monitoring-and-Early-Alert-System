<?php require 'includes/core.php'; require_login();
$id=(int)($_GET['id']??0);
$s=$pdo->prepare('SELECT st.*,sc.name section FROM students st JOIN sections sc ON sc.id=st.section_id WHERE st.id=?'); $s->execute([$id]); $st=$s->fetch();
if(!$st||!in_array($st['section_id'],scope_ids()))die('Student not found.');
$x=risk_map([$id])[$id]; $c=cfg();
$rec=$pdo->prepare('SELECT att_date,status FROM attendance WHERE student_id=? AND att_date>=DATE_SUB(CURDATE(),INTERVAL '.$c['window_days'].' DAY) ORDER BY att_date'); $rec->execute([$id]); $rec=$rec->fetchAll();
$al=$pdo->prepare('SELECT * FROM alerts WHERE student_id=? ORDER BY id DESC'); $al->execute([$id]); $al=$al->fetchAll();
page_start($st['full_name'],'students.php'); ?>
<div class="phead"><span class="av big"><?=e(ini($st['full_name']))?></span>
 <div><p class="mut"><span class="mono"><?=e($st['student_no'])?></span>. <?=e($st['section'])?>. Guardian: <?=e($st['guardian_name']?:'not recorded')?> <?=e($st['guardian_contact'])?></p></div>
 <span class="sp"></span><a class="btn ghost" href="student_form.php?id=<?=$id?>">Edit student</a></div>
<div class="cols">
 <section class="panel center"><?=gauge($x['score'],$x['level'],150)?><p class="big"><?=rb($x['level'])?></p>
  <p class="mut sm">How the score is worked out</p>
  <ul class="calc"><li><span><?=$x['A']?> absences x <?=$c['absent_pts']?></span><b><?=$x['A']*$c['absent_pts']?></b></li>
  <li><span><?=$x['L']?> late arrivals x <?=$c['late_pts']?></span><b><?=$x['L']*$c['late_pts']?></b></li>
  <li><span>Streak bonus (<?=$x['streak']?> absent in a row, bonus at <?=$c['streak_days']?>)</span><b><?=$x['bonus']?></b></li>
  <li class="tot"><span>Risk score, capped at 100</span><b><?=$x['score']?></b></li></ul></section>
 <section class="panel">
  <h3>Last <?=$c['window_days']?> days</h3>
  <div class="facts"><div><b class="mono"><?=$x['rate']?>%</b><small>attendance</small></div><div><b class="mono"><?=$x['P']?></b><small>present</small></div><div><b class="mono"><?=$x['L']?></b><small>late</small></div><div><b class="mono"><?=$x['A']?></b><small>absent</small></div><div><b class="mono"><?=$x['E']?></b><small>excused</small></div></div>
  <div class="strip" role="img" aria-label="Attendance history"><?php foreach($rec as $r): ?><i class="d-<?=strtolower($r['status'])?>" title="<?=e(date('D, M j',strtotime($r['att_date'])).': '.$r['status'])?>"></i><?php endforeach; ?></div>
  <ul class="legend sm"><li class="lv-low"><i></i>Present</li><li class="lv-moderate"><i></i>Late</li><li class="lv-critical"><i></i>Absent</li><li class="x"><i></i>Excused</li></ul>
  <h3>Alerts for this student</h3>
  <?php if(!$al) echo '<p class="mut">No alerts so far.</p>'; foreach($al as $a): ?>
  <a class="rowlink" href="alerts.php?f=all#a<?=$a['id']?>"><span><b><?=e($a['status'])?></b><small><?=e($a['reason'])?>. Raised <?=e(date('M j, Y',strtotime($a['created_at'])))?></small></span><?=rb($a['level'])?></a><?php endforeach; ?>
 </section>
</div>
<?php page_end();
