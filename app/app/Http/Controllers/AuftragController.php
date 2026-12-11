<?php

namespace App\Http\Controllers;

use App\Models\Kunde;
use App\Models\Rechnungsanschrift;
use App\Models\Zahlungsbedingung;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuftragController extends Controller
{
    public function all(Request $request)
    {
        $query = DB::connection('sqlsrv_accountings')->table('tblAuftrag as a');
        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($builder) use ($q) {
                \App\Support\CaseInsensitiveSearch::whereLike($builder, 'a.strBeschreibung', "%{$q}%");
                if (ctype_digit($q)) $builder->orWhere('a.intAufNr', (int)$q)->orWhere('a.intKID', (int)$q);
            });
        }
        $auftraege = $query->orderByDesc('a.intAufNr')->paginate(100)->withQueryString();
        $kunden = Kunde::whereIn('intID', collect($auftraege->items())->pluck('intKID')->unique()->values())->get()->keyBy('intID');
        $mode = session('frontend_mode', 'classic');
        return view($mode.'.auftraege.all', compact('auftraege','kunden'));
    }

    public function chooseCustomer(Request $request)
    {
        $query = Kunde::query();
        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($builder) use ($q) {
                \App\Support\CaseInsensitiveSearch::whereLike($builder, 'strName', "%{$q}%");
                \App\Support\CaseInsensitiveSearch::whereLike($builder, 'strOrt', "%{$q}%", 'or');
                \App\Support\CaseInsensitiveSearch::whereLike($builder, 'strPLZ', "%{$q}%", 'or');
                if (ctype_digit($q)) {
                    $builder->orWhere('intID', (int) $q);
                }
            });
        }
        $kunden = $query->orderBy('strName')->paginate(50)->withQueryString();
        $mode = session('frontend_mode', 'classic');
        return view($mode.'.auftraege.choose-customer', compact('kunden'));
    }

    public function index(int $kunde)
    {
        $kunde = Kunde::findOrFail($kunde);
        $auftraege = DB::connection('sqlsrv_accountings')->table('tblAuftrag')->where('intKID',$kunde->intID)->orderByDesc('intAufNr')->get();
        $mode = session('frontend_mode', 'classic');
        return view($mode.'.auftraege.index', compact('kunde','auftraege'));
    }

    public function show(int $kunde, int $auftrag)
    {
        [$kunde,$auftrag] = $this->findOrder($kunde,$auftrag);
        $positionen = DB::connection('sqlsrv_accountings')->table('tblAuftragPos as p')
            ->leftJoin('BETAtblAbrechnungsArt as aa','aa.intID','=','p.intAbrechnungsArt')
            ->leftJoin('tblProduktGruppe as pg','pg.intID','=','p.intProduktGruppe')
            ->leftJoin('tblDatevBezeichnungen as dv','dv.intID','=','p.intDatevBezeichnungsID')
            ->where('p.intAufNr',$auftrag->intAufNr)
            ->orderBy('p.intID')
            ->select('p.*','aa.intEinheiten as abrechnungEinheiten','aa.strDimension as abrechnungDimension','pg.strBezeichnung as produktgruppeLabel','dv.strDatevKontierung as datevKonto','dv.stDatevBezeichnung as datevLabel')
            ->get();
        $a = DB::connection('sqlsrv_accountings');
        $tarifMaps = [
            1 => $a->table('tblStaffelgruppe')->pluck('strBezeichnung','intID'),
            2 => $a->table('tblLinearStaffel')->pluck('strBezeichnung','intID'),
            3 => $a->table('tblZeittarife')->pluck('strTarifname','intID'),
            4 => $a->table('tblBandbreiteStaffel')->pluck('strBezeichnung','intID'),
            5 => DB::connection('sqlsrv_domains')->table('tblDomainKonditionen')->pluck('strKonditionsName','intID'),
            6 => $a->table('tblBereichsStaffel')->pluck('strBezeichnung','intID'),
        ];
        foreach ($positionen as $p) {
            $p->tarifLabel = ((int)$p->intStaffelTyp === 0 || !$p->intStaffelgruppe)
                ? 'Kein Tarif'
                : ($tarifMaps[(int)$p->intStaffelTyp][(int)$p->intStaffelgruppe] ?? ('#'.$p->intStaffelgruppe));
        }
        $rechnungsanschrift = $auftrag->intAnschriftID ? Rechnungsanschrift::find($auftrag->intAnschriftID) : null;
        $zahlungsbedingung = $auftrag->intZahlungsbedingungID ? Zahlungsbedingung::find($auftrag->intZahlungsbedingungID) : null;
        $letztesRechnungsdatum = DB::connection('sqlsrv_accountings')->table('tblRechnung')->where('intAufNr',$auftrag->intAufNr)->max('datRechnungsDatum');
        $abrechnungsLabels = [2=>'Einmalig',1=>'Monatlich',6=>'3 Monate',3=>'6 Monate',4=>'Jährlich',5=>'2-jährig'];

        $ticketSubject = trim($kunde->strName.' : '.($auftrag->strBeschreibung ?? ''));
        $ticketBody = trim((string)($auftrag->strBeschreibung ?? ''))."\r\n\r\n";
        $ticketBody .= 'Auftragsnummer: '.$auftrag->intAufNr."\r\n";
        $ticketBody .= 'Kundennummer: '.$kunde->intID."\r\n\r\n";
        $ticketBody .= "Accountingfähige AuftragPOS\r\n---------------------------------------------------------------------------------------------------------------\r\n";
        foreach ($positionen->where('boolIstAnbindung', 1) as $p) {
            $ticketBody .= $p->intID.'  '.str_replace(["\r","\n"], ' ', (string)$p->strBeschreibung)."\r\n";
        }
        $ticketBody .= "\r\nAuftragPOS\r\n---------------------------------------------------------------------------------------------------------------\r\n";
        foreach ($positionen->where('boolIstAnbindung', 0) as $p) {
            $ticketBody .= $p->intID.'  '.str_replace(["\r","\n"], ' ', (string)$p->strBeschreibung)."\r\n";
        }
        $ticketMailto = 'mailto:helpdesk@tops.net?subject='.rawurlencode($ticketSubject).'&body='.rawurlencode($ticketBody);

        $mode = session('frontend_mode', 'classic');
        return view($mode.'.auftraege.show', compact('kunde','auftrag','positionen','rechnungsanschrift','zahlungsbedingung','letztesRechnungsdatum','ticketMailto','abrechnungsLabels'));
    }

    public function create(Request $request, int $kunde)
    {
        $kunde = Kunde::findOrFail($kunde);
        $auftrag = (object)['datErfassungsdatum'=>date('Y-m-d'),'datFakturierAb'=>date('Y-m-d'),'strAngenommenVon'=>$this->currentAdIdentity($request),'boolPapierrechnung'=>1,'boolEmailRechnung'=>0,'boolLastschriftErzeugen'=>0,'boolDauerlastschrift'=>0,'boolRechnungstool'=>0,'boolVoraus'=>0,'boolDomainrechnung'=>0,'boolSponsoring'=>0,'boolEingefroren'=>0,'intSkonto1Tage'=>0,'intSkonto2Tage'=>0,'intSkonto3Tage'=>0,'dezSkonto1Prozent'=>0,'dezSkonto2Prozent'=>0,'dezSkonto3Prozent'=>0];
        return $this->orderForm($kunde,$auftrag,null);
    }

    public function edit(int $kunde, int $auftrag)
    {
        [$kunde,$auftrag] = $this->findOrder($kunde,$auftrag);
        return $this->orderForm($kunde,$auftrag,$auftrag->intAufNr);
    }

    public function store(Request $request, int $kunde)
    {
        $kunde = Kunde::findOrFail($kunde);
        $data = $this->validateOrder($request,$kunde->intID);
        $data += ['strAngenommenVon'=>$this->currentAdIdentity($request),'rowguid'=>(string)Str::uuid()];
        $id = DB::connection('sqlsrv_accountings')->table('tblAuftrag')->insertGetId($data,'intAufNr');
        return redirect()->route('kunden.auftraege.show',[$kunde->intID,$id])->with('status','Auftrag angelegt.');
    }

    public function update(Request $request, int $kunde, int $auftrag)
    {
        [$kunde,$existing] = $this->findOrder($kunde,$auftrag);
        $data = $this->validateOrder($request,$kunde->intID);
        DB::connection('sqlsrv_accountings')->table('tblAuftrag')->where('intAufNr',$existing->intAufNr)->update($data);
        return redirect()->route('kunden.auftraege.show',[$kunde->intID,$existing->intAufNr])->with('status','Auftrag gespeichert.');
    }

    public function createPosition(int $kunde, int $auftrag)
    {
        [$kunde,$auftrag] = $this->findOrder($kunde,$auftrag);
        $position = (object)['intMenge'=>1,'datFakturierAb'=>date('Y-m-d'),'datFakturierBis'=>'2029-12-31','fRabattInProzent'=>0,'intMwstsatz'=>19,'datMindeslaufzeitEnde'=>date('Y-m-d'),'datWiedervorlageVertrieb'=>date('Y-m-d',strtotime('-90 days')),'txtWiedervorlageVertrieb'=>''];
        return $this->positionForm($kunde,$auftrag,$position,null);
    }

    public function editPosition(int $kunde, int $auftrag, int $position)
    {
        [$kunde,$auftrag] = $this->findOrder($kunde,$auftrag);
        $position = DB::connection('sqlsrv_accountings')->table('tblAuftragPos')->where('intAufNr',$auftrag->intAufNr)->where('intID',$position)->first();
        abort_unless($position,404);
        return $this->positionForm($kunde,$auftrag,$position,$position->intID);
    }

    public function storePosition(Request $request, int $kunde, int $auftrag)
    {
        [$kunde,$auftrag] = $this->findOrder($kunde,$auftrag);
        $data = $this->validatePosition($request,$auftrag->intAufNr,true);
        $now = now();
        $data += ['intAufNr'=>$auftrag->intAufNr,'rowguid'=>(string)Str::uuid(),'strErstelltVon'=>'WEBAPP','datErstelltAm'=>$now,'datMindeslaufzeitEnde'=>$request->input('datMindeslaufzeitEnde',$now),'datWiedervorlageVertrieb'=>$request->input('datWiedervorlageVertrieb',$now->copy()->subDays(90)),'txtWiedervorlageVertrieb'=>$request->input('txtWiedervorlageVertrieb','')];
        DB::connection('sqlsrv_accountings')->table('tblAuftragPos')->insert($data);
        return redirect()->route('kunden.auftraege.show',[$kunde->intID,$auftrag->intAufNr])->with('status','Auftragsposition angelegt.');
    }

    public function updatePosition(Request $request, int $kunde, int $auftrag, int $position)
    {
        [$kunde,$auftrag] = $this->findOrder($kunde,$auftrag);
        $exists = DB::connection('sqlsrv_accountings')->table('tblAuftragPos')->where('intAufNr',$auftrag->intAufNr)->where('intID',$position)->exists();
        abort_unless($exists,404);
        $data = $this->validatePosition($request,$auftrag->intAufNr,false);
        DB::connection('sqlsrv_accountings')->table('tblAuftragPos')->where('intID',$position)->update($data);
        return redirect()->route('kunden.auftraege.show',[$kunde->intID,$auftrag->intAufNr])->with('status','Auftragsposition gespeichert.');
    }

    private function orderForm(Kunde $kunde, object $auftrag, ?int $id)
    {
        $anschriften = Rechnungsanschrift::where('intKID',$kunde->intID)->orderBy('strName')->get();
        $zahlungsbedingungen = Zahlungsbedingung::orderBy('strBezeichnung')->get();
        $mode = session('frontend_mode','classic');
        return view($mode.'.auftraege.form', compact('kunde','auftrag','id','anschriften','zahlungsbedingungen'));
    }

    private function positionForm(Kunde $kunde, object $auftrag, object $position, ?int $id)
    {
        $produkte = DB::connection('sqlsrv_accountings')->table('tblProdukt as p')
            ->leftJoin('tblMwstSchluessel as ms','ms.intID','=','p.intMwstSchluesselID')
            ->where('p.boolProduktInaktiv',0)
            ->orderBy('p.strKuerzel')
            ->select('p.*','ms.intSchluessel as produktMwstSatz')
            ->get();
        $a = DB::connection('sqlsrv_accountings');
        $abrechnungsarten = $a->table('BETAtblAbrechnungsArt')->whereIn('intID',[1,2,3,4,5,6])->get()->keyBy('intID');
        $abrechnungsLabels = [2=>'Einmalig',1=>'Monatlich',6=>'3 Monate',3=>'6 Monate',4=>'Jährlich',5=>'2-jährig'];
        $produktgruppen = $a->table('tblProduktGruppe')->orderBy('strBezeichnung')->get();
        $datev = $a->table('tblDatevBezeichnungen')->orderBy('strDatevKontierung')->get();
        $mwstSaetze = $a->table('tblMwstSchluessel')->orderByDesc('intSchluessel')->get();
        $tarife = [
            1 => $a->table('tblStaffelgruppe')->orderBy('strBezeichnung')->get()->map(fn($x)=>(object)['intID'=>$x->intID,'label'=>$x->strBezeichnung]),
            2 => $a->table('tblLinearStaffel')->orderBy('strBezeichnung')->get()->map(fn($x)=>(object)['intID'=>$x->intID,'label'=>$x->strBezeichnung]),
            3 => $a->table('tblZeittarife')->orderBy('strTarifname')->get()->map(fn($x)=>(object)['intID'=>$x->intID,'label'=>$x->strTarifname]),
            4 => $a->table('tblBandbreiteStaffel')->orderBy('strBezeichnung')->get()->map(fn($x)=>(object)['intID'=>$x->intID,'label'=>$x->strBezeichnung]),
            5 => DB::connection('sqlsrv_domains')->table('tblDomainKonditionen')->orderBy('strKonditionsName')->get()->map(fn($x)=>(object)['intID'=>$x->intID,'label'=>$x->strKonditionsName]),
            6 => $a->table('tblBereichsStaffel')->orderBy('strBezeichnung')->get()->map(fn($x)=>(object)['intID'=>$x->intID,'label'=>$x->strBezeichnung]),
        ];
        $mode = session('frontend_mode','classic');
        return view($mode.'.auftraege.position-form', compact('kunde','auftrag','position','id','produkte','abrechnungsarten','abrechnungsLabels','produktgruppen','datev','tarife','mwstSaetze'));
    }

    private function validateOrder(Request $request, int $kid): array
    {
        $v=$request->validate(['strBeschreibung'=>'nullable|string|max:255','datErfassungsdatum'=>'required|date','datFakturierAb'=>'required|date','datStorniereAb'=>'nullable|date','intAnschriftID'=>'required|integer','intZahlungsbedingungID'=>'required|integer','strAbrechnungshinweis'=>'nullable|string|max:255','datErstesQuartal'=>['nullable','regex:/^(0[1-9]|[12][0-9]|3[01])\.(0[1-9]|1[0-2])\.$/'],'datZweitesQuartal'=>['nullable','regex:/^(0[1-9]|[12][0-9]|3[01])\.(0[1-9]|1[0-2])\.$/'],'datDrittesQuartal'=>['nullable','regex:/^(0[1-9]|[12][0-9]|3[01])\.(0[1-9]|1[0-2])\.$/'],'datViertesQuartal'=>['nullable','regex:/^(0[1-9]|[12][0-9]|3[01])\.(0[1-9]|1[0-2])\.$/'],'intSkonto1Tage'=>'required|integer|min:0','intSkonto2Tage'=>'required|integer|min:0','intSkonto3Tage'=>'required|integer|min:0','dezSkonto1Prozent'=>'required|numeric|min:0','dezSkonto2Prozent'=>'required|numeric|min:0','dezSkonto3Prozent'=>'required|numeric|min:0']);
        abort_unless(Rechnungsanschrift::where('intID',$v['intAnschriftID'])->where('intKID',$kid)->exists(),422);
        abort_unless(Zahlungsbedingung::where('intID',$v['intZahlungsbedingungID'])->exists(),422);
        $v['intKID']=$kid;
        foreach (['datErfassungsdatum','datFakturierAb','datStorniereAb'] as $dateField) {
            if (!empty($v[$dateField])) {
                $v[$dateField] = date('Ymd', strtotime($v[$dateField]));
            }
        }
        foreach(['boolPapierrechnung','boolEmailRechnung','boolLastschriftErzeugen','boolDauerlastschrift','boolRechnungstool','boolVoraus','boolDomainrechnung','boolSponsoring'] as $f) $v[$f]=$request->boolean($f)?1:0;
        $v['boolEingefroren']=$request->boolean('boolEingefroren')?1:0;
        if ($v['boolVoraus']) $v['boolRechnungstool']=1;
        $v['intRechnungsEmpfaenger']=null;
        return $v;
    }

    private function validatePosition(Request $request, int $aufnr, bool $creating): array
    {
        $request->merge([
            'fEndpreis' => $this->normalizeGermanDecimal($request->input('fEndpreis')),
            'fRabattInProzent' => $this->normalizeGermanDecimal($request->input('fRabattInProzent')),
        ]);
        $v=$request->validate(['intProduktID'=>'required|integer','intAbrechnungsArt'=>'required|integer|in:1,2,3,4,5,6','intProduktGruppe'=>'required|integer','intDatevBezeichnungsID'=>'required|integer','intMwstsatz'=>'required|numeric|in:0,1,7,16,19','intStaffelTyp'=>'required|integer|in:0,1,2,3,4,5,6','intStaffelgruppe'=>'nullable|integer','intMenge'=>'required|numeric','strBeschreibung'=>'required|string|max:8000','fEndpreis'=>'required|numeric','datFakturierAb'=>'nullable|date','datFakturierBis'=>'nullable|date','fRabattInProzent'=>'required|numeric','datMindeslaufzeitEnde'=>'required|date','datWiedervorlageVertrieb'=>'required|date','txtWiedervorlageVertrieb'=>'nullable|string|max:8000']);
        foreach (['datFakturierAb','datFakturierBis','datMindeslaufzeitEnde','datWiedervorlageVertrieb'] as $dateField) {
            if (!empty($v[$dateField])) {
                $v[$dateField] = date('Ymd', strtotime($v[$dateField]));
            }
        }
        $a=DB::connection('sqlsrv_accountings');
        $produkt=$a->table('tblProdukt')->where('intID',$v['intProduktID'])->where('boolProduktInaktiv',0)->first();
        abort_unless($produkt,422);
        abort_unless($a->table('tblProduktGruppe')->where('intID',$v['intProduktGruppe'])->exists(),422);
        abort_unless($a->table('tblDatevBezeichnungen')->where('intID',$v['intDatevBezeichnungsID'])->exists(),422);
        if ($v['intStaffelgruppe'] !== null) {
            $tarifExists = match ((int)$v['intStaffelTyp']) {
                1 => $a->table('tblStaffelgruppe')->where('intID',$v['intStaffelgruppe'])->exists(),
                2 => $a->table('tblLinearStaffel')->where('intID',$v['intStaffelgruppe'])->exists(),
                3 => $a->table('tblZeittarife')->where('intID',$v['intStaffelgruppe'])->exists(),
                4 => $a->table('tblBandbreiteStaffel')->where('intID',$v['intStaffelgruppe'])->exists(),
                5 => DB::connection('sqlsrv_domains')->table('tblDomainKonditionen')->where('intID',$v['intStaffelgruppe'])->exists(),
                6 => $a->table('tblBereichsStaffel')->where('intID',$v['intStaffelgruppe'])->exists(),
                default => false,
            };
            abort_unless($tarifExists,422);
        }
        if ((int)$v['intStaffelTyp'] === 0) $v['intStaffelgruppe'] = null;
        $v += ['intMengenSchluessel'=>$produkt->intMengenSchluessel,'boolIstAnbindung'=>$produkt->boolIstAnbindung,'strKuerzel'=>$produkt->strKuerzel,'txtInfo'=>null,'datVorberechnenBis'=>null,'fDomainRabattEinrichtungProzent'=>null,'fDomainRabattRegulaer'=>null];
        $v['txtWiedervorlageVertrieb']=$v['txtWiedervorlageVertrieb'] ?? '';
        return $v;
    }

    private function currentAdIdentity(Request $request): string
    {
        $principal = trim((string) $request->attributes->get('ad_principal', ''));
        $username = trim((string) $request->attributes->get('ad_username', ''));
        if (str_contains($principal, '\\')) return $principal;
        if ($username === '') return '';
        if (str_contains($principal, '@')) {
            $domain = strtoupper(explode('.', substr(strrchr($principal, '@'), 1))[0] ?? '');
            if ($domain !== '') return $domain.'\\'.$username;
        }
        return $username;
    }

    private function normalizeGermanDecimal(mixed $value): mixed
    {
        if (!is_string($value)) return $value;
        $value = trim($value);
        if ($value === '') return $value;
        if (str_contains($value, ',')) {
            return str_replace(',', '.', str_replace('.', '', $value));
        }
        return $value;
    }

    private function findOrder(int $kunde, int $auftrag): array
    {
        $kunde=Kunde::findOrFail($kunde);
        $auftrag=DB::connection('sqlsrv_accountings')->table('tblAuftrag')->where('intKID',$kunde->intID)->where('intAufNr',$auftrag)->first();
        abort_unless($auftrag,404);
        return [$kunde,$auftrag];
    }
}
