<?php
declare(strict_types=1);

final class MedicalStatsController
{
    public function show(bool $export = false): void
    {
        UserController::requireRole('admin');
        $db=Database::getConnexion();
        $current=(int)date('Y');
        $requested=filter_var($_GET['year']??$current,FILTER_VALIDATE_INT);
        $year=$requested && $requested>=2000 && $requested<=$current+5 ? $requested : $current;
        $mode=is_string($_GET['mode']??null) && in_array($_GET['mode'],['presentiel','en_ligne'],true)?$_GET['mode']:'';
        $params=[sprintf('%04d-01-01',$year),sprintf('%04d-01-01',$year+1)];
        $where='a.date_rdv>=? AND a.date_rdv<?';
        if($mode!==''){$where.=' AND a.mode=?';$params[]=$mode;}
        $query=static function(string $sql) use ($db,$params): PDOStatement {
            $stmt=$db->prepare($sql);$stmt->execute($params);return $stmt;
        };
        $stats=$query("SELECT COUNT(*) total,
            COUNT(CASE WHEN a.statut='en_attente' THEN 1 END) en_attente,
            COUNT(CASE WHEN a.statut='confirme' THEN 1 END) confirme,
            COUNT(CASE WHEN a.statut='termine' THEN 1 END) termine,
            COUNT(CASE WHEN a.statut='annule' THEN 1 END) annule,
            COUNT(CASE WHEN a.statut='refuse' THEN 1 END) refuse,
            COUNT(CASE WHEN a.mode='presentiel' THEN 1 END) presentiel,
            COUNT(CASE WHEN a.mode='en_ligne' THEN 1 END) en_ligne,
            COUNT(c.id) reports
            FROM appointments a LEFT JOIN consultations c ON c.appointment_id=a.id WHERE $where")->fetch(PDO::FETCH_ASSOC);
        $monthly=array_fill(1,12,0);
        foreach($query("SELECT MONTH(a.date_rdv) AS month_no, COUNT(*) AS total FROM appointments a WHERE $where GROUP BY MONTH(a.date_rdv)")->fetchAll(PDO::FETCH_ASSOC) as $row)
            $monthly[(int)$row['month_no']]=(int)$row['total'];
        if($export){
            require_once __DIR__.'/MedicalAudit.php';
            MedicalAudit::record('M2_STATS_EXPORT','year',$year,$mode);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="khotwa-medical-'.$year.'.csv"');
            header('Cache-Control: no-store');
            $out=fopen('php://output','w');
            fputcsv($out,['year','mode','metric','value'],',','"','');
            foreach($stats as $metric=>$value)fputcsv($out,[$year,$mode?:'all',$metric,(int)$value],',','"','');
            foreach($monthly as $month=>$value)fputcsv($out,[$year,$mode?:'all',sprintf('month_%02d',$month),$value],',','"','');
            fclose($out);return;
        }
        $topProfessionals=$query("SELECT u.username,u.ville,COUNT(*) AS total_rendezvous
            FROM appointments a JOIN users u ON u.id=a.professional_id
            WHERE $where GROUP BY u.id,u.username,u.ville ORDER BY total_rendezvous DESC,u.username,u.id LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        $yearOptions=range($current+1,max(2000,$current-5));
        foreach($db->query("SELECT DISTINCT YEAR(date_rdv) FROM appointments ORDER BY YEAR(date_rdv) DESC")->fetchAll(PDO::FETCH_COLUMN) as $y)
            if((int)$y>=2000&&(int)$y<=$current+5)$yearOptions[]=(int)$y;
        $yearOptions[]=$year;$yearOptions=array_unique($yearOptions);rsort($yearOptions);
        require __DIR__.'/../views/backoffice/appointments/stats.php';
    }
}
