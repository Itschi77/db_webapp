<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kundenordner auswählen</title>
<style>
*{box-sizing:border-box}body{margin:0;font:14px Segoe UI,Arial;background:#f4f6f8;color:#1f2937}
.page{max-width:850px;margin:auto;padding:24px}.card{background:#fff;border-radius:10px;box-shadow:0 2px 8px #0001;padding:20px}
.path{font-family:Consolas,monospace;background:#f8fafc;border:1px solid #dbe2ea;padding:10px;border-radius:6px;margin:10px 0 16px;word-break:break-all}
.toolbar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}.button,button{padding:8px 12px;border:1px solid #b8c1cc;border-radius:6px;background:#fff;color:#111827;text-decoration:none;cursor:pointer}.primary{background:#0369a1;color:#fff;border-color:#0369a1}
.list{border:1px solid #dbe2ea;border-radius:7px;overflow:hidden}.folder{display:flex;align-items:center;gap:9px;padding:10px 12px;border-bottom:1px solid #edf0f4;text-decoration:none;color:#1f2937}.folder:last-child{border-bottom:0}.folder:hover{background:#f7faff}
.warning{padding:12px;border:1px solid #f0c36a;background:#fff7dc;border-radius:7px}
</style>
</head>
<body><div class="page"><div class="card">
<h2>Kundenordner auswählen</h2>
<div>{{ $kunde->strName }} (#{{ $kunde->intID }})</div>
<div class="path">{{ $windowsPath }}</div>
@if(!$available)
<div class="warning"><strong>Freigabe derzeit nicht verfügbar.</strong><br>JANUS erwartet den read-only Mount unter <code>/mnt/kamino-safe</code>, entsprechend <code>\\kamino\Safe</code>.</div>
@else
<div class="toolbar">
@if($parent !== null)<a class="button" href="{{ route('kunden.folder-picker',[$kunde->intID,'path'=>$parent]) }}">⬆ Eine Ebene höher</a>@endif
<button class="primary" type="button" onclick="chooseFolder(@js($windowsPath))">Diesen Ordner auswählen</button>
<button class="button" type="button" onclick="window.close()">Abbrechen</button>
</div>
<div class="list">
@forelse($folders as $folder)
<a class="folder" href="{{ route('kunden.folder-picker',[$kunde->intID,'path'=>trim($relative.'/'.$folder,'/')]) }}">📁 {{ $folder }}</a>
@empty
<div class="folder">Keine Unterordner vorhanden.</div>
@endforelse
</div>
@endif
</div></div>
<script>
function chooseFolder(path){
  if(window.opener && !window.opener.closed){
    if(typeof window.opener.janusFolderSelected==='function'){
      window.opener.janusFolderSelected(path);
    }else{
      const input=window.opener.document.querySelector('[name="strIntranetFolderPath"]');
      if(input){input.value=path;input.dispatchEvent(new Event('change',{bubbles:true}));}
    }
  }
  window.close();
}
</script>
</body></html>