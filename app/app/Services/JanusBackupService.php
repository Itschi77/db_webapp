<?php

namespace App\Services;

use App\Models\AdminBackupRun;
use App\Models\AdminBackupSetting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class JanusBackupService
{
    public function __construct(private readonly JanusDbBackupRemoteService $remoteDbBackup)
    {
    }

    public function settings(): AdminBackupSetting
    {
        return AdminBackupSetting::firstOrCreate([], [
            'db_weekdays' => [1,2,3,4,5,6,7],
            'webapp_weekdays' => [1,2,3,4,5,6,7],
        ]);
    }

    public function status(): array
    {
        $settings = $this->settings();
        return [
            'settings' => $settings,
            'current' => AdminBackupRun::where('status','running')->latest('id')->first()
                ?: AdminBackupRun::where('status','queued')->oldest('id')->first(),
            'lastDb' => AdminBackupRun::where('type','db')->latest('id')->first(),
            'lastWebapp' => AdminBackupRun::where('type','webapp')->latest('id')->first(),
            'next_db' => $this->nextRun('db', $settings),
            'next_webapp' => $this->nextRun('webapp', $settings),
        ];
    }
    public function testTarget(): array
    {
        $s = $this->settings();

        $this->remoteDbBackup->test($s->smb_share, $s->db_directory);

        $this->smb($s, ['mkdir "'.$s->webapp_directory.'"'], true);
        $probe = 'janus_write_test_'.bin2hex(random_bytes(4)).'.txt';
        $local = sys_get_temp_dir().'/'.$probe;
        file_put_contents($local, 'JANUS webapp backup write test '.now()->toIso8601String());

        try {
            $this->smb($s, [
                'cd "'.$s->webapp_directory.'"',
                'put "'.$local.'" "'.$probe.'"',
                'del "'.$probe.'"',
            ]);
        } finally {
            @unlink($local);
        }

        return [
            'ok'=>true,
            'message'=>'DB-Ziel direkt von janus-db sowie Webapp-Ziel direkt von janus erfolgreich geprüft.',
        ];
    }

    public function execute(AdminBackupRun $run): void
    {
        $run->update(['status'=>'running','progress'=>1,'phase'=>'Vorbereitung','started_at'=>now(),'message'=>'Backup wird vorbereitet.']);
        try {
            if ($run->type === 'db') {
                $this->backupDatabases($run);
            } else {
                $this->backupWebapp($run);
                $this->cleanup('webapp');
            }
            $run->update(['status'=>'completed','progress'=>100,'phase'=>'Abgeschlossen','finished_at'=>now(),'message'=>'Backup erfolgreich abgeschlossen.']);
        } catch (Throwable $e) {
            $run->update(['status'=>'failed','phase'=>'Fehler','finished_at'=>now(),'message'=>$e->getMessage()]);
            Log::error('JANUS backup failed', ['run_id'=>$run->id,'type'=>$run->type,'error'=>$e->getMessage()]);
            throw $e;
        }
    }
    private function backupDatabases(AdminBackupRun $run): void
    {
        $s = $this->settings();

        $run->update([
            'phase'=>'Remote-Backup auf janus-db starten',
            'progress'=>2,
            'message'=>'PostgreSQL-Dumps werden direkt von janus-db nach ALDERAAN geschrieben.',
        ]);

        $this->remoteDbBackup->backup(
            $s->smb_share,
            $s->db_directory,
            (int) $s->db_retention_days,
            $run
        );
    }
    private function backupWebapp(AdminBackupRun $run): void
    {
        $s=$this->settings();
        $tmp=storage_path('app/backups/run-'.$run->id);
        if (!is_dir($tmp) && !mkdir($tmp,0770,true) && !is_dir($tmp)) throw new RuntimeException('Temporärer Backupordner konnte nicht erstellt werden.');

        $internal=$tmp.'/dbapp_internal.dump';
        $run->update(['phase'=>'Webapp-Systemdatenbank sichern','progress'=>10]);
        $this->pgDump(config('database.default'),$internal,fn()=>null);

        $archive=$tmp.'/JANUS_Webapp_'.now('Europe/Berlin')->format('Ymd_His').'.tar.gz';
        $run->update(['phase'=>'Webapp-Dateien archivieren','progress'=>30]);
        $process=new Process([
            'tar','-czf',$archive,
            '--exclude=app/vendor','--exclude=app/node_modules','--exclude=app/.git',
            '--exclude=app/storage/logs/*','--exclude=app/storage/framework/cache/*',
            '-C','/srv/dbapp','app','compose.yml','docker','data',
            '-C',$tmp,'dbapp_internal.dump',
        ]);
        $process->setTimeout(7200);
        $process->start();
        while ($process->isRunning()) {
            clearstatcache(true,$archive);
            $bytes=is_file($archive)?filesize($archive):0;
            $run->update(['progress'=>min(75,30+(int)min(45,$bytes/10485760)),'bytes_written'=>$bytes]);
            usleep(750000);
        }
        if (!$process->isSuccessful()) throw new RuntimeException('Webapp-Archiv fehlgeschlagen: '.trim($process->getErrorOutput()));

        $size=filesize($archive) ?: 0;
        $run->update(['expected_bytes'=>$size,'bytes_written'=>$size,'phase'=>'Übertragung zum Backupserver','progress'=>80]);
        $this->smb($s,['mkdir "'.$s->webapp_directory.'"'],true);
        $this->smb($s,['cd "'.$s->webapp_directory.'"','put "'.$archive.'" "'.basename($archive).'"']);
        $run->update(['progress'=>98]);
        $this->removeTree($tmp);
    }
    private function pgDump(string $connection, string $file, callable $tick): void
    {
        $cfg=config('database.connections.'.$connection);
        if (($cfg['driver'] ?? null)!=='pgsql') throw new RuntimeException('Backupquelle '.$connection.' ist keine PostgreSQL-Verbindung.');
        $process=new Process(['pg_dump','-Fc','--no-owner','--no-acl','-h',(string)$cfg['host'],'-p',(string)($cfg['port']??5432),'-U',(string)$cfg['username'],'-d',(string)$cfg['database'],'-f',$file]);
        $process->setEnv(['PGPASSWORD'=>(string)$cfg['password']]);
        $process->setTimeout(14400);
        $process->start();
        while($process->isRunning()){ $tick(); usleep(750000); }
        if(!$process->isSuccessful()) throw new RuntimeException('pg_dump für '.$cfg['database'].' fehlgeschlagen: '.trim($process->getErrorOutput()));
    }

    private function smb(AdminBackupSetting $s, array $commands, bool $ignoreExists=false): string
    {
        $cmd=implode('; ',array_merge(['prompt OFF'], $commands));
        $process=new Process(['smbclient',$s->smb_share,'-A',$s->credentials_path,'-c',$cmd]);
        $process->setTimeout(7200);
        $process->run();
        $out=trim($process->getOutput()."\n".$process->getErrorOutput());
        if(!$process->isSuccessful() && !($ignoreExists && str_contains($out,'NT_STATUS_OBJECT_NAME_COLLISION'))) {
            throw new RuntimeException('SMB-Zugriff fehlgeschlagen: '.$out);
        }
        return $out;
    }
    private function cleanup(string $type): void
    {
        $s=$this->settings();
        $dir=$type==='db'?$s->db_directory:$s->webapp_directory;
        $days=(int)($type==='db'?$s->db_retention_days:$s->webapp_retention_days);
        if($days<1) return;
        $out=$this->smb($s,['cd "'.$dir.'"','ls']);
        $prefix=$type==='db'?'JANUS_DB_':'JANUS_Webapp_';
        $cutoff=now('Europe/Berlin')->subDays($days);
        foreach(preg_split('/\R/',$out) as $line){
            $pattern = $type === 'db'
                ? '/('.preg_quote($prefix,'/').'(\d{8})_(\d{6})_[^\s]+\.dump)/'
                : '/('.preg_quote($prefix,'/').'(\d{8})_(\d{6})\.tar\.gz)/';
            if(!preg_match($pattern,$line,$m)) continue;
            try {
                $date=CarbonImmutable::createFromFormat('Ymd_His',$m[2].'_'.$m[3],'Europe/Berlin');
            } catch (\Throwable) {
                continue;
            }
            if($date->lt($cutoff)) $this->smb($s,['cd "'.$dir.'"','del "'.$m[1].'"']);
        }
    }

    public function due(string $type, AdminBackupSetting $s): bool
    {
        $enabled=$type==='db'?$s->db_enabled:$s->webapp_enabled;
        if(!$enabled) return false;
        $days=$type==='db'?($s->db_weekdays??[]):($s->webapp_weekdays??[]);
        $time=$type==='db'?$s->db_time:$s->webapp_time;
        $now=now('Europe/Berlin');
        if(!in_array($now->dayOfWeekIso,array_map('intval',$days),true) || $now->format('H:i')!==$time) return false;
        return !AdminBackupRun::where('type',$type)->where('created_at','>=',now()->startOfMinute())->exists();
    }
    private function nextRun(string $type, AdminBackupSetting $s): ?CarbonImmutable
    {
        if(!($type==='db'?$s->db_enabled:$s->webapp_enabled)) return null;
        $days=array_map('intval',$type==='db'?($s->db_weekdays??[]):($s->webapp_weekdays??[]));
        $time=$type==='db'?$s->db_time:$s->webapp_time;
        [$h,$m]=array_map('intval',explode(':',$time));
        $base=CarbonImmutable::now('Europe/Berlin');
        for($i=0;$i<8;$i++){
            $candidate=$base->startOfDay()->addDays($i)->setTime($h,$m);
            if(in_array($candidate->dayOfWeekIso,$days,true) && $candidate->isFuture()) return $candidate;
        }
        return null;
    }

    private function removeTree(string $dir): void
    {
        if(!is_dir($dir)) return;
        foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir,\FilesystemIterator::SKIP_DOTS),\RecursiveIteratorIterator::CHILD_FIRST) as $file){
            $file->isDir()?@rmdir($file->getPathname()):@unlink($file->getPathname());
        }
        @rmdir($dir);
    }
}
