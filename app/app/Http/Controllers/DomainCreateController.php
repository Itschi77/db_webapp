<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DomainCreateController extends Controller
{
    public function create(Request $request)
    {
        $view=session('frontend_mode','classic')==='modern' ? 'modern.domain-create' : 'classic.domain-create';
        return view($view);
    }

    public function store(Request $request)
    {
        $v=$request->validate([
            'domainname'=>['required','string','max:50'],
            'klartextname'=>['nullable','string','max:50'],
            'kundennummer'=>['required','integer','min:1'],
            'authcode'=>['nullable','string','max:50'],
        ]);

        $domain=trim($v['domainname']);
        $klar=trim((string)($v['klartextname'] ?? ''));
        $kid=(int)$v['kundennummer'];
        $auth=(string)($v['authcode'] ?? '');

        $customerExists=DB::connection('sqlsrv_topsnetdb_safe')->table('tblKunde')->where('intID',$kid)->exists();
        if(!$customerExists){
            throw ValidationException::withMessages(['kundennummer'=>'Dieser Kunde existiert nicht in der Kundendatenbank.']);
        }

        $c=DB::connection('sqlsrv_domains');
        if($c->table('tblDomains')->whereRaw('RTRIM(strDomainname)=?',[$domain])->exists()){
            throw ValidationException::withMessages(['domainname'=>'Diese Domain existiert bereits in der Domaindatenbank.']);
        }

        $allgId=$c->transaction(function() use($c,$domain,$klar,$kid,$auth){
            $domainId=(int)$c->table('tblDomains')->insertGetId([
                'strDomainname'=>$domain,
                'strDomainKlartextname'=>$klar,
                'intBesitzerC'=>2,
                'intAdminC'=>2,
                'intTechC1'=>2,
                'intZoneC1'=>2,
                'intDNSServer1'=>3,
                'intDNSServer2'=>13,
                'datRegistriertAm'=>now()->format('Y-m-d H:i:s'),
                'intRegistryID'=>1,
                'UMSTELLUNGintKundenID'=>$kid,
                'boolIstPaketTeil'=>0,
                'strAuthCode'=>$auth,
                'intDNSSEC'=>0,
            ], 'intID');

            $allgId=(int)$c->table('tblAllgemeineDomain')->insertGetId([
                'strTyp'=>'DOMAIN',
                'intDomainID'=>$domainId,
            ], 'intID');

            $fqdn=rtrim($domain,'.').'.';
            $soa='dns.tops.net. guardian.tops.net. ('.now()->format('Ymd').'00 28800 7200 1814400 86400)';
            $rows=[
                [$allgId,$fqdn,'SOA',3600,$soa],
                [$allgId,$fqdn,'NS',3600,'dns.tops.net.'],
                [$allgId,$fqdn,'NS',3600,'ns2.tops.net.'],
            ];
            foreach($rows as $r){
                $c->table('tblDomainEintraege')->insert([
                    'intIDAllgemeineDomain'=>$r[0],'strName'=>$r[1],'strTyp'=>$r[2],
                    'intTTL'=>$r[3],'strAdresse'=>$r[4],'Datum'=>now()->format('Y-m-d H:i:s'),
                ]);
            }
            return $allgId;
        });

        return redirect()->route('domain-eintraege.show',$allgId)
            ->with('status','Domain und Standard-DNS-Einträge wurden angelegt. TTL: 3600. Das DNS-Neueinlesen wurde noch nicht automatisch ausgelöst.');
    }
}
