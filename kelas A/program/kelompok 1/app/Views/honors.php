<?php
$total=array_sum(array_column($honors,'nominal_rupiah'));
$unpaid=array_sum(array_map(fn($r)=>$r['status']==='BELUM_DIBAYAR'?$r['nominal_rupiah']:0,$honors));
$admin=$actor['peran']==='ADMIN_MASTER'; $byTeacher=[];
foreach($honors as $row){$key=$row['mentor_id'];$byTeacher[$key]??=['nama'=>$row['mentor_nama'],'sesi'=>0,'total'=>0,'belum'=>0];$byTeacher[$key]['sesi']++;$byTeacher[$key]['total']+=$row['nominal_rupiah'];if($row['status']==='BELUM_DIBAYAR')$byTeacher[$key]['belum']+=$row['nominal_rupiah'];}
?>
<section class="work-section" aria-labelledby="honors-title">
 <div class="page-heading"><div><h1 id="honors-title"><?= $admin?'Rekap honor':'Honor pribadi' ?></h1><p>Pembayaran operasional internal untuk sesi terverifikasi. Layanan mahasiswa tetap gratis.</p></div></div>
 <dl class="balances"><div><dt>Total honor</dt><dd><?= e(rupiah($total)) ?></dd></div><div><dt>Belum dibayar</dt><dd><?= e(rupiah($unpaid)) ?></dd></div><div><dt>Sudah dibayar</dt><dd><?= e(rupiah($total-$unpaid)) ?></dd></div></dl>
 <section class="panel list-panel" aria-label="Daftar honor">
 <form class="filter-row" action="<?= e(url('/honor')) ?>" method="get">
  <div class="field"><label for="status">Status pembayaran</label><select id="status" name="status"><option value="">Semua status</option><?php foreach(['BELUM_DIBAYAR','SUDAH_DIBAYAR'] as $s): ?><option value="<?= e($s) ?>"<?= $status===$s?' selected':'' ?>><?= e(label_status($s)) ?></option><?php endforeach ?></select></div>
  <?php if($admin): ?><div class="field"><label for="dosen_id">Dosen</label><select name="dosen_id" id="dosen_id"><option value="">Semua dosen</option><?php foreach($teachers as $t): ?><option value="<?= (int)$t['id'] ?>"<?= (string)($filters['dosen_id']??'')===(string)$t['id']?' selected':'' ?>><?= e($t['nama']) ?></option><?php endforeach ?></select></div><?php endif ?>
  <div class="field"><label for="dari">Sesi mulai tanggal</label><input type="date" name="dari" id="dari" value="<?= e($filters['dari']??'') ?>"></div>
  <div class="field"><label for="sampai">Sesi sampai tanggal</label><input type="date" name="sampai" id="sampai" value="<?= e($filters['sampai']??'') ?>"></div>
  <button class="button button--secondary">Saring honor</button><a class="text-link" href="<?= e(url('/honor')) ?>">Hapus saringan</a>
 </form>
 <?php $honorRows=$honors; require __DIR__.'/components/honor-table.php'; ?>
 </section>
 <?php if($admin && $byTeacher): ?><section class="panel list-panel"><div class="panel-heading"><h2>Ringkasan per dosen</h2></div><div class="table-wrap" tabindex="0"><table><thead><tr><th>Dosen</th><th>Sesi selesai</th><th>Total honor</th><th>Belum dibayar</th><th>Sudah dibayar</th></tr></thead><tbody><?php foreach($byTeacher as $t): ?><tr><td><?= e($t['nama']) ?></td><td><?= (int)$t['sesi'] ?></td><td><?= e(rupiah($t['total'])) ?></td><td><?= e(rupiah($t['belum'])) ?></td><td><?= e(rupiah($t['total']-$t['belum'])) ?></td></tr><?php endforeach ?></tbody></table></div></section><?php endif ?>
</section>
