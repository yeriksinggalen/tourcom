@extends('tourcom.layout')
@section('title',\App\TourCom\Catalog::TITLES[$module])
@section('content')
<a class="back" href="{{url('/modul/'.$module)}}">← {{\App\TourCom\Catalog::TITLES[$module]}}</a>
<div class="heading"><div><div class="overline">{{$row?'Perubahan data':'Entri baru'}}</div><h1>{{\App\TourCom\Catalog::TITLES[$module]}}</h1><p class="muted">{{\App\TourCom\Catalog::HELP[$module]}}</p></div></div>
<form method="post" enctype="multipart/form-data" class="panel recordform" action="{{url('/modul/'.$module.($row?'/'.$row->id:''))}}">@csrf @if($row)@method('PUT')@endif
<div class="formgrid">@foreach($fields as $key=>$f)
@continue($module==='memberships' && $row && $key==='password')
@php($v=$f['type']==='password'?'':old($key,$values[$key]??''))
<div class="field {{in_array($f['type'],['textarea','check','file'])?'wide':''}}">
@if($f['type']==='check')<label class="check"><input type="checkbox" name="{{$key}}" value="1" @checked($v)> {{$f['label']}}</label>
@else<label for="{{$key}}">{{$f['label']}} @if($f['optional'])<small>(opsional)</small>@endif</label>
@if(str_starts_with($f['type'],'@')||in_array($f['type'],['opsi','metric','direction']))
@php($choices=$options[$key]??match($f['type']){'metric'=>\App\TourCom\Catalog::METRICS,'direction'=>['min'=>'Minimal (semakin tinggi semakin baik)','max'=>'Maksimal (semakin rendah semakin baik)'],default=>array_combine($f['choices'],$f['choices'])})
<select id="{{$key}}" name="{{$key}}" @required(!$f['optional'])><option value="">Pilih…</option>@foreach($choices as $a=>$l)<option value="{{$a}}" @if($module==='contents' && $key==='campaign_channel_id' && isset($campaignMap['campaign_channels'][$a])) data-campaign="{{$campaignMap['campaign_channels'][$a]}}" @endif @if($module==='contents' && $key==='persona_id' && isset($campaignMap['personas'][$a])) data-campaign="{{$campaignMap['personas'][$a]}}" @endif @selected((string)$v===(string)$a)>{{$l}}</option>@endforeach</select>
@if(!$choices && str_starts_with($f['type'],'@') && !$f['optional'])<small class="hint">Belum ada pilihan yang memenuhi syarat.</small>@endif
@elseif($f['type']==='file')
@if($row && !empty($row->media_path))<div class="currentmedia">@if(preg_match('/\.(mp4|webm)$/i',$row->media_path))<video src="{{asset($row->media_path)}}" controls class="mediapreview"></video>@else<img src="{{asset($row->media_path)}}" alt="Media saat ini" class="mediapreview">@endif<label class="check" style="margin-top:8px"><input type="checkbox" name="remove_media" value="1"> Hapus media terlampir</label></div>@endif
<input id="{{$key}}" name="{{$key}}" type="file" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm">
@elseif($f['type']==='textarea')<textarea id="{{$key}}" name="{{$key}}" rows="3" @required(!$f['optional'])>{{$v}}</textarea>@if($module==='contents' && $key==='caption')<small class="muted" id="caption-counter">0 karakter</small>@endif
@else
@php($type=in_array($f['type'],['count','money','target','rating','score'])?'number':$f['type'])
<input id="{{$key}}" name="{{$key}}" type="{{$type}}" value="{{$type==='datetime-local'?substr(str_replace(' ','T',$v??''),0,16):$v}}" @if($module==='memberships' && $row && $key==='email') readonly @endif @required(!$f['optional']) @if($type==='password') autocomplete="new-password" minlength="8" @endif @if($type==='number') min="{{$f['type']==='rating'?1:0}}" step="{{match($f['type']){'money'=>'0.01','target'=>'0.0001',default=>'1'} }}" @if(in_array($f['type'],['rating','score'])) max="{{$f['type']==='rating'?5:100}}" @endif @endif>
@endif @endif @error($key)<small class="hint">{{$message}}</small>@enderror</div>@endforeach</div>
@if($module==='decision_actions')<div class="weighthint muted" id="weight-total" style="margin-top:12px">Total bobot: 100%</div>@endif
<div class="formactions"><button class="btn">Simpan {{ $module==='evaluations'?'evaluasi':'data' }} <span>→</span></button><a class="secondary" href="{{url('/modul/'.$module)}}">Kembali</a></div></form>
<script>
(() => {
    const ch = document.getElementById('campaign_channel_id');
    const persona = document.getElementById('persona_id');
    if (ch && persona) {
        const filterPersonas = () => {
            const selected = ch.options[ch.selectedIndex];
            const campId = selected ? selected.getAttribute('data-campaign') : null;
            Array.from(persona.options).forEach(opt => {
                if (!opt.value) return;
                const optCamp = opt.getAttribute('data-campaign');
                const match = !campId || optCamp === campId;
                opt.hidden = !match;
                opt.disabled = !match;
                if (!match && opt.selected) persona.value = '';
            });
        };
        ch.addEventListener('change', filterPersonas);
        filterPersonas();
    }
    const caption = document.getElementById('caption');
    const counter = document.getElementById('caption-counter');
    if (caption && counter) {
        const updateCount = () => { counter.textContent = caption.value.length + ' karakter'; };
        caption.addEventListener('input', updateCount);
        updateCount();
    }
    const weightTotal = document.getElementById('weight-total');
    if (weightTotal) {
        const inputs = ['w_impact', 'w_urgency', 'w_feasibility'].map(id => document.getElementById(id)).filter(Boolean);
        const updateSum = () => {
            const sum = inputs.reduce((acc, el) => acc + (parseInt(el.value || '0', 10) || 0), 0);
            weightTotal.textContent = 'Total bobot: ' + sum + '% / 100%';
            weightTotal.style.color = sum === 100 ? 'var(--green)' : '#873819';
        };
        inputs.forEach(el => el.addEventListener('input', updateSum));
        updateSum();
    }
})();
</script>
@endsection
