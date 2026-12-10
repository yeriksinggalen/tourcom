@extends('tourcom.layout')
@section('title',\App\TourCom\Catalog::TITLES[$module])
@section('content')
<a class="back" href="{{url('/modul/'.$module)}}">← {{\App\TourCom\Catalog::TITLES[$module]}}</a>
@php($summary=\App\TourCom\Display::listing($ws,$module,$row))
<div class="heading"><div><div class="overline">{{\App\TourCom\Catalog::TITLES[$module]}} · #{{$row->id}}</div><h1 class="recordtitle">{{$summary[0]}}</h1></div><div class="links">
@if($ws->write($module) && !in_array($module,['evaluations','ethics_reviews','metric_records']) && !($module==='contents' && $row->status==='Terbit') && !($module==='memberships' && $row->user_id===auth()->id()))<a class="secondary" href="{{url('/modul/'.$module.'/'.$row->id.'/ubah')}}">{{$module==='memberships'?'Ubah peran':'Ubah data'}}</a>@endif
@if($ws->canDelete($module) && !($module==='contents' && $row->status==='Terbit'))<form method="post" onsubmit="return confirm('Hapus data ini secara permanen?')" action="{{url('/modul/'.$module.'/'.$row->id)}}">@csrf @method('DELETE')<button class="secondary" style="color:#873819;border-color:#e9b8a3">Hapus data</button></form>@endif
@if($module==='evaluations')<a class="btn" href="{{url('/laporan/'.$row->id.'/csv')}}">Ekspor laporan ↓</a>@endif</div></div>
@if($module==='contents' && $contentPreview)
<section class="panel"><div class="panelhead"><div><div class="overline">PRATINJAU KONTEN · {{strtoupper($contentPreview->platform)}}</div><h2>Mockup {{$row->format}}</h2></div><span class="pill">{{$row->status}}</span></div>
<div class="socialpreview">
    <div class="socialvisual">
        @if(!empty($row->media_path))
            @if(preg_match('/\.(mp4|webm)$/i',$row->media_path))
                <video src="{{asset($row->media_path)}}" controls></video>
            @else
                <img src="{{asset($row->media_path)}}" alt="Visual {{$row->format}} untuk {{$contentPreview->handle}}">
            @endif
        @else
            <div class="socialplaceholder"><span>🖼️</span><p>Belum ada poster atau media visual terlampir.</p>@if($ws->write('contents') && $row->status!=='Terbit')<a class="secondary" href="{{url('/modul/contents/'.$row->id.'/ubah')}}">Unggah media →</a>@endif</div>
        @endif
    </div>
    <div class="socialcopy">
        <div class="socialheader"><span class="avatar">{{mb_strtoupper(mb_substr($contentPreview->handle,0,1))}}</span><div><b>{{$contentPreview->handle}}</b><small>{{$contentPreview->platform}} · {{$contentPreview->peso}} · {{$contentPreview->campaign}}</small></div></div>
        <p class="socialcaption">{{$row->caption}}</p>
        <div class="socialcta"><span>CTA:</span> {{$row->cta}}</div>
        <div class="socialmeta"><span>Jadwal: {{substr($row->scheduled_at,0,16)}} WIB</span> · <span>Pembuat: {{$contentPreview->author}}</span></div>
        @if(!empty($row->media_path))<a class="secondary" href="{{asset($row->media_path)}}" download style="margin-top:12px">Unduh materi ↓</a>@endif
    </div>
</div></section>
@endif
<section class="panel"><div class="panelhead"><h2>Rincian</h2>@if(isset($row->status))<span class="pill">{{$row->status}}</span>@endif</div><dl class="details">
@php($values=(array)$row)
@if($module==='decision_actions')@php($values+=json_decode($row->criteria_scores,true)) @foreach(json_decode($row->criteria_weights,true) as $k=>$v)@php($values['w_'.$k]=$v)@endforeach @endif
@if($module==='memberships')@php($values['name']=$summary[0])@php($values['email']=$summary[1])@endif
@foreach(\App\TourCom\Catalog::fields($module) as $key=>$f)
@continue(in_array($key,['password','media'],true))
@php($v=$values[$key]??null)
<div><dt>{{$f['label']}}</dt><dd>@if($v===null || $v==='')—@elseif(str_starts_with($f['type'],'@')){{$ws->labelById(substr($f['type'],1),$v)}}@elseif($f['type']==='check'){{$v?'Terpenuhi':'Belum terpenuhi'}}@elseif($f['type']==='metric'){{\App\TourCom\Catalog::METRICS[$v]}}@elseif($f['type']==='direction'){{$v==='min'?'Minimal':'Maksimal'}}@elseif(in_array($f['type'],['money','target','count','rating','score'])){{\App\TourCom\Display::num($v)}}@else{{$v}}@endif</dd></div>@endforeach
@if($module==='contents')<div><dt>Versi naskah</dt><dd>{{$row->revision}}</dd></div><div><dt>Publikasi manual (WIB)</dt><dd>{{$row->published_at??'Belum dipublikasikan'}}</dd></div>@endif
@if($module==='interactions')<div><dt>Status SLA saat ini</dt><dd>{{\App\TourCom\Display::sla($row)}}</dd></div>@endif
@if($module==='metric_records')<div><dt>Sumber data</dt><dd>{{$row->data_source}}</dd></div>@endif
@if($module==='decision_actions')<div><dt>Skor prioritas tertimbang</dt><dd>{{\App\TourCom\Display::num($row->priority_score)}} / 5</dd></div>@endif
</dl></section>
@if($module==='contents')<section class="panel"><div class="panelhead"><h2>Audit dan publikasi</h2><div class="links">
@if($row->status==='Draf' && $ws->write('contents'))<form method="post" action="{{url('/konten/'.$row->id.'/ajukan')}}">@csrf<button class="btn">Ajukan audit</button></form>@endif
@if($row->status==='Menunggu audit' && $ws->write('ethics_reviews') && $row->author_id!==auth()->id())<a class="btn" href="{{url('/modul/ethics_reviews/baru?content_id='.$row->id)}}">Tinjau konten</a>@endif
@if($row->status==='Disetujui' && $ws->write('contents'))<form method="post" action="{{url('/konten/'.$row->id.'/terbit')}}">@csrf<button class="btn">Catat sudah terbit</button></form>@endif</div></div>
@if($row->status==='Menunggu audit' && $row->author_id===auth()->id())<p class="muted">Reviewer lain perlu memeriksa versi ini.</p>@endif
@forelse($reviews as $v)<p><span class="pill">{{$v->decision}}</span> Versi {{$v->revision}} · {{$v->reviewed_at}} · {{$v->notes}}</p>@empty<p class="muted">Belum ada keputusan audit.</p>@endforelse</section>@endif
@if($module==='interactions' && $ws->write('incidents'))<a class="btn" href="{{url('/modul/incidents/baru?interaction_id='.$row->id.'&destination_id='.$ws->row('channels',$row->channel_id)->destination_id)}}">Eskalasi ke insiden →</a>@endif
@if($module==='campaigns')<section class="panel"><div class="panelhead"><h2>Indikator kampanye</h2>@if($ws->write('evaluations'))<a class="textlink" href="{{url('/modul/evaluations/baru?campaign_id='.$row->id)}}">Buat evaluasi →</a>@endif</div><dl class="details">@foreach(\App\TourCom\Catalog::METRICS as $key=>$label)<div><dt>{{$label}}</dt><dd>{{\App\TourCom\Display::num($kpis[$key])}}</dd></div>@endforeach</dl><p class="muted">Jangkauan dijumlahkan antarperiode dan konten. ROAS = pendapatan ÷ biaya. ROI pemasaran = (pendapatan − biaya) ÷ biaya × 100%. Rasio tanpa penyebut ditampilkan sebagai garis.</p></section>@endif
@if($module==='evaluations')<section class="panel"><div class="panelhead"><h2>Hasil terhadap target</h2>@if($ws->write('decision_actions'))<a class="textlink" href="{{url('/modul/decision_actions/baru?evaluation_id='.$row->id)}}">Tambah tindakan →</a>@endif</div><div class="scroll"><table><thead><tr><th>Indikator</th><th>Target</th><th>Aktual</th><th>Capaian (%)</th><th>Keputusan</th></tr></thead><tbody>@foreach($results as $res)@php($t=$ws->row('campaign_targets',$res->campaign_target_id))<tr><td>{{\App\TourCom\Catalog::METRICS[$t->metric]}}</td><td>{{$t->direction==='min'?'≥':'≤'}} {{\App\TourCom\Display::num($t->target_value)}}</td><td>{{\App\TourCom\Display::num($res->actual_value)}}</td><td>{{\App\TourCom\Display::num($res->achievement_pct)}}</td><td>{{$res->status}}</td></tr>@endforeach</tbody></table></div></section>@endif
@if($module==='memberships' && $row->user_id!==auth()->id())<div class="links" style="margin-top:14px">
<form method="post" onsubmit="return confirm('Cabut peran ini dari workspace?')" action="{{url('/anggota/'.$row->id.'/cabut')}}">@csrf<button class="secondary">Cabut peran ini</button></form>
@if($ws->has('Administrator'))<form method="post" onsubmit="return confirm('Reset kata sandi pengguna ini ke 123456789?')" action="{{url('/anggota/'.$row->id.'/reset-sandi')}}">@csrf<button class="secondary" style="color:#873819;border-color:#e9b8a3">Reset kata sandi</button></form>@endif
</div>@endif
@endsection
