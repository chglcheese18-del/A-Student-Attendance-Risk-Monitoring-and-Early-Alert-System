<?php require 'includes/core.php'; require_login();
$stu=my_students(); $rm=risk_map(array_column($stu,'id')); $secs=my_sections();
page_start('Students','students.php'); ?>
<div class="bar">
 <label class="grow"><span class="sr">Search students</span><input id="q" type="search" placeholder="Search by name or student number"></label>
 <label><span class="sr">Section</span><select id="fs"><option value="">All sections</option><?php foreach($secs as $s) echo '<option>'.e($s['name']).'</option>'; ?></select></label>
 <label><span class="sr">Risk level</span><select id="fl"><option value="">All risk levels</option><?php foreach(['Low','Moderate','High','Critical'] as $l) echo "<option>$l</option>"; ?></select></label>
 <a class="btn" href="student_form.php">Add student</a>
</div>
<p class="mut sm">Showing <b id="shown"><?=count($stu)?></b> of <?=count($stu)?> students</p>
<div class="tablewrap"><table id="tbl"><thead><tr><th>Student</th><th>Section</th><th class="r">Attendance</th><th class="r">Absences</th><th>Risk</th></tr></thead><tbody>
<?php foreach($stu as $s): $x=$rm[$s['id']]; ?>
<tr data-t="<?=e(strtolower($s['full_name'].' '.$s['student_no']))?>" data-s="<?=e($s['section'])?>" data-l="<?=$x['level']?>">
 <td><a class="who2" href="student.php?id=<?=$s['id']?>"><span class="av"><?=e(ini($s['full_name']))?></span><span><b><?=e($s['full_name'])?></b><small class="mono"><?=e($s['student_no'])?></small></span></a></td>
 <td><?=e($s['section'])?></td><td class="r mono"><?=$x['rate']?>%</td><td class="r mono"><?=$x['A']?></td><td><?=rb($x['level'])?> <span class="mono sc"><?=$x['score']?></span></td></tr>
<?php endforeach; ?></tbody></table>
<p id="none" class="empty-s" hidden>No students match. Clear the search or filters.</p></div>
<?php page_end();
