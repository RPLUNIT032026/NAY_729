<?php
// Integration test for a separate MySQL database, with no running worker.
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../server/core.php';
if (query('SELECT DATABASE()')->fetchColumn() !== 'smart_parking_test') {
    exit("Gunakan salinan konfigurasi yang mengarah ke smart_parking_test.\n");
}
function check(bool $pass, string $msg): void {
    if (!$pass) throw new RuntimeException($msg);
}
function slotState(string $id): array {
    return query('SELECT * FROM slots WHERE id=?',[$id])->fetch();
}
command('reset',[]);
$before=(int)query("SELECT COALESCE(SUM(entries),0) FROM daily_reports WHERE report_date=CURDATE()")->fetchColumn();
command('enter',['slot'=>'C-03']);
check(slotState('C-03')['status']==='occupied','Kendaraan gagal masuk');
command('repair',['slot'=>'C-04']);
$duration=strtotime(slotState('C-04')['repair_until'])-time();
check($duration>=299 && $duration<=420,'Durasi perbaikan keliru');
foreach ([['enter','C-04'],['repair','C-05']] as [$cmd,$id]) {
    try {command($cmd,['slot'=>$id]); throw new RuntimeException('Konflik slot diterima');}
    catch(InputError $e){check($e->getCode()===409,'Kode konflik keliru');}
}
query("UPDATE slots SET repair_until=NOW() WHERE id='C-04'");
tick();
check(slotState('C-04')['status']==='empty','Perbaikan tidak selesai saat dijeda');
command('exit',['slot'=>'C-03']);
$count=(int)query('SELECT COUNT(*) FROM events')->fetchColumn();
command('reset',[]);
check((int)query('SELECT COUNT(*) FROM events')->fetchColumn()===$count,'Riwayat hilang');
check((int)query('SELECT SUM(entries) FROM daily_reports WHERE report_date=CURDATE()')->fetchColumn()===$before+1,'Rekap harian salah');
command('start',[]);
tick();
check((int)query('SELECT COUNT(*) FROM events')->fetchColumn()>$count,'Worker gagal');
command('pause',[]);
echo "Uji transisi, konflik, perbaikan, rekap dan reset selesai.\n";
