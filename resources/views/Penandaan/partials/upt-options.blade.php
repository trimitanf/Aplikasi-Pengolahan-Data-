@php($selectedUpt = \App\Models\DataMentahPenandaan::uptKey($filters['upt'] ?? ''))
<option value="">Semua UPT</option>
@foreach ($upts as $key => $upt)
    <option value="{{ $upt }}" @selected($selectedUpt === (string) $key)>{{ $upt }}</option>
@endforeach
