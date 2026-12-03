<?php require 'includes/core.php'; require_login();
$stu=my_students(); $ids=array_column($stu,'id'); $rm=risk_map($ids); $total=count($stu);
$cnt=['Low'=>0,'Moderate'=>0,'High'=>0,'Critical'=>0]; foreach($rm as $x)$cnt[$x['level']]++;
$atrisk=$cnt['High']+$cnt['Critical']; $win=cfg()['window_days']; $open=open_alerts();
$today=0; $trend=[];
if($ids){ $in=implode(',',array_map('intval',$ids));
 $today=(int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE att_date=CURDATE() AND student_id IN($in)")->fetchColumn();
 $trend=array_reverse($pdo->query("SELECT att_date d,ROUND(100*SUM(status<>'Absent')/COUNT(*)) r FROM attendance WHERE student_id IN($in) GROUP BY att_date ORDER BY att_date DESC LIMIT 14")->fetchAll()); }
$top=array_values(array_filter($stu,fn($s)=>in_array($rm[$s['id']]['level'],['High','Critical'])));
usort($top,fn($a,$b)=>$rm[$b['id']]['score']<=>$rm[$a['id']]['score']); $top=array_slice($top,0,6);
page_start('Dashboard','dashboard.php');
if(!$total): ?><div class="empty"><h2>No students in your sections yet</h2><p>Add your first student to start monitoring attendance.</p><a class="btn" href="student_form.php">Add a student</a></div>
<?php else: ?>
<section class="hero">
 <p class="hero-k"><?=date('l, F j')?></p>
 <h2><?=$atrisk?'<span data-count="'.$atrisk.'">'.$atrisk.'</span> of '.$total.' students need attention':'No students are at high risk right now'?></h2>
 <p class="hero-s">Risk is based on attendance in the last <?=$win?> days. You have marked <?=$today?> of <?=$total?> students today and <?=$open?> alert<?=$open==1?' is':'s are'?> unresolved.</p>
 <div class="band" role="img" aria-label="Risk levels: <?php foreach($cnt as $k=>$v)echo "$k $v. "; ?>">
  <?php foreach($cnt as $k=>$v) if($v): ?><i class="<?=lv($k)?>" style="flex:<?=$v?>"><b><?=$v?></b></i><?php endif; ?>
 </div>
 <ul class="legend"><?php foreach($cnt as $k=>$v): ?><li class="<?=lv($k)?>"><i></i><?=$k?> <b><?=$v?></b></li><?php endforeach; ?></ul>
</section>
<div class="cols">
 <section class="panel">
  <h3>Students to follow up</h3>
  <?php if(!$top): ?><p class="mut">Nobody has reached high risk. Keep marking attendance daily.</p><?php endif; ?>
  <?php foreach($top as $s): $x=$rm[$s['id']]; ?>
  <a class="rowlink" href="student.php?id=<?=$s['id']?>"><?=gauge($x['score'],$x['level'],56)?>
   <span><b><?=e($s['full_name'])?></b><small><?=e($s['section'])?>. <?=e(alert_reason($x))?></small></span><?=rb($x['level'])?></a>
  <?php endforeach; ?>
  <?php if($open): ?><a class="btn ghost" href="alerts.php">Review <?=$open?> alert<?=$open==1?'':'s'?></a><?php endif; ?>
 </section>
 <section class="panel">
  <h3>Attendance rate, last <?=count($trend)?> school days</h3>
  <?php if(!$trend): ?><p class="mut">No attendance recorded yet.</p><?php else: ?>
  <div class="trend" role="img" aria-label="Daily attendance rate">
   <?php foreach($trend as $t): ?><div class="tc<?=$t['r']<85?' low':''?>" title="<?=e(date('D, M j',strtotime($t['d'])))?>: <?=$t['r']?>%"><i style="height:<?=$t['r']?>%"></i><small><?=date('j',strtotime($t['d']))?></small></div><?php endforeach; ?>
  </div>
  <p class="mut sm">Bars below 85% are shown in coral. Present, late and excused count as attended.</p>
  <?php endif; ?>
 </section>
</div>
<?php endif; page_end();
