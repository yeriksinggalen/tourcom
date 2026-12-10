@extends('tourcom.layout')
@section('title','Ringkasan')
@section('content')
<div class="heading"><div><div class="overline">{{$ws->item->name}} / Ikhtisar</div><h1>Ringkasan studio</h1><p class="muted">Kinerja kampanye dan pekerjaan tim komunikasi destinasi.</p></div><a class="btn" href="{{url('/modul/campaigns')}}">Lihat kampanye <span>↗</span></a></div>
<div class="metricgrid">
@foreach([['Impresi',$data['impressions'],'Tayangan konten','◉'],['Klik',$data['clicks'],'Kunjungan dari konten','↗'],['Pemesanan',$data['bookings'],'Pemesanan teratribusi','▤'],['CTR',$data['ctr'],'Klik ÷ impresi','%']] as [$title,$number,$desc,$icon])
<div class="metric"><div class="metrichead">{{$title}}<span aria-hidden="true">{{$icon}}</span></div><strong>{{$number===null?'—':number_format($number,$title==='CTR'?2:0,',','.').($title==='CTR'?'%':'')}}</strong><small>{{$desc}}</small></div>@endforeach</div>
<div class="dashcols"><section class="chartcard"><div class="charthead"><div><div class="overline light">KINERJA KONTEN</div><h2>Impresi dalam 7 hari</h2></div><span class="legend"><i></i>Impresi</span></div>
@php($peak=max(1,$days->max('value')))
<div class="chart" role="img" aria-label="Grafik impresi berdasarkan tanggal akhir periode. @foreach($days as $d) {{$d['date']}}: {{$d['value']}}. @endforeach">@foreach($days as $d)<div class="barcol"><span>{{number_format($d['value'],0,',','.')}}</span><div class="barspace"><i style="height:{{max(1,round($d['value']/$peak*100))}}%"></i></div><small>{{$d['date']}}</small></div>@endforeach</div><div class="chartnote">Impresi ditampilkan pada tanggal akhir tiap periode laporan.</div></section>
<section class="panel attention"><div class="overline">OPERASIONAL · {{implode(' · ',$ws->roles)}}</div><h2>Perlu ditindaklanjuti</h2>
@foreach($alerts as [$mod,$label,$n,$filter])<a href="{{url('/modul/'.$mod.'?status='.urlencode($filter))}}"><div><span class="signal"></span>{{$label}}</div><b>{{$n}}</b></a>@endforeach</section></div>
<section class="panel"><div class="panelhead"><div><div class="overline">PERENCANAAN</div><h2>Kampanye destinasi</h2></div><a class="textlink" href="{{url('/modul/campaigns')}}">Lihat semua →</a></div>
@if($campaigns->isEmpty())<div class="emptystate">Belum ada kampanye. Mulailah dengan profil destinasi dan kanalnya.</div>@else<div class="scroll"><table><thead><tr><th>Kampanye</th><th>Destinasi</th><th>Periode</th><th>Status</th></tr></thead><tbody>@foreach($campaigns as $c)<tr><td><a href="{{url('/modul/campaigns/'.$c->id)}}">{{$c->name}}</a></td><td>{{$ws->labelById('destinations',$c->destination_id)}}</td><td>{{$c->start_date}} – {{$c->end_date}}</td><td><span class="pill">{{ $c->status }}</span></td></tr>@endforeach</tbody></table></div>@endif</section>
@if($recentMedia->isNotEmpty())
<section class="panel"><div class="panelhead"><div><div class="overline">MATERI VISUAL</div><h2>Poster & konten terbaru</h2></div><a class="textlink" href="{{url('/modul/contents')}}">Kelola konten →</a></div>
<div class="mediagallery">@foreach($recentMedia as $mc)<a class="mediacard" href="{{url('/modul/contents/'.$mc->id)}}"><div class="mediathumb">@if(preg_match('/\.(mp4|webm)$/i',$mc->media_path))<video src="{{asset($mc->media_path)}}" muted preload="metadata"></video>@else<img src="{{asset($mc->media_path)}}" alt="Materi {{$mc->format}}" loading="lazy">@endif<span class="pill mediabadge">{{$mc->format}}</span></div><div class="mediameta"><div class="mediastatus"><span class="pill">{{$mc->status}}</span><small>{{substr($mc->scheduled_at,0,10)}}</small></div><p>{{\Illuminate\Support\Str::limit($mc->caption,68)}}</p></div></a>@endforeach</div></section>
@endif
@endsection
