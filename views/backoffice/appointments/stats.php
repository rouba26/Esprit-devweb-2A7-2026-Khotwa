<?php
ad_open('Medical Network', 'Appointments between members and professionals. Totals only.');
$s=$stats; $t=(int)$s['total']; $completed=(int)$s['termine']; $reports=(int)$s['reports'];
$chart=[];foreach($monthly as $m=>$n)$chart[date('M',mktime(0,0,0,$m,1,$year))]=$n;
$percent=static fn(int $value,int $total):string=>$total?round(100*$value/$total,1).'%':'—';
?>
<form class="flt" method="get" action="index.php">
  <input type="hidden" name="action" value="admin_medical_stats">
  <label><span class="sr">Year</span><select name="year"><?php foreach($yearOptions as $y): ?><option value="<?= (int)$y ?>"<?= $y===$year?' selected':'' ?>><?= (int)$y ?></option><?php endforeach; ?></select></label>
  <label><span class="sr">Consultation mode</span><select name="mode"><option value="">All modes</option><?= ad_options(['presentiel'=>'In person','en_ligne'=>'Online'],$mode) ?></select></label>
  <button class="btn" type="submit">Show</button>
  <a class="do" href="<?= ad_url('admin_medical_stats') ?>">Clear</a>
  <a class="btn btn-go" href="<?= ad_url('admin_medical_stats_csv',['year'=>$year,'mode'=>$mode]) ?>">Export CSV</a>
</form>
<?php ad_nums([['Appointments',$t],['Pending',(int)$s['en_attente']],['Confirmed',(int)$s['confirme']],
    ['Completed',$completed,'',$percent($completed,$t)],['Cancelled',(int)$s['annule'],'',$percent((int)$s['annule'],$t)],
    ['Declined',(int)$s['refuse']],['Consultation reports',$reports,'',$percent($reports,$completed).' · '.t('of completed')]]); ?>
<div class="two">
  <section class="box"><h2>Monthly appointments · <?= $year ?></h2><?php ad_cols($chart,'appointments'); ?></section>
  <div style="display:grid;gap:1.3rem">
    <section class="box"><h2>Online or in person</h2><?php ad_bars([['In person',(int)$s['presentiel']],['Online',(int)$s['en_ligne']]]); ?></section>
    <section class="box"><h2>Most requested professionals</h2><p class="hint">Ranked by appointment count, not patient ratings.</p>
      <?php if(!$topProfessionals): ?><p class="hint">Nothing in this period yet.</p><?php else: ad_bars(array_map(static fn($p)=>[$p['username'].(!empty($p['ville'])?', '.$p['ville']:''),(int)$p['total_rendezvous']],$topProfessionals)); endif; ?>
    </section>
  </div>
</div>
<?php ad_close(); ?>
