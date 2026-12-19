{{--
    Info kuota Pengunjung (belum login). Tidak tampil sama sekali untuk Wisatawan/Admin.
    $quota  : ['limit' => int, 'remaining' => int] dari App\Services\GuestQuota::summary()
    $action : nama aksi yang dihitung, mis. "generate" / "pencarian"
    $tone   : dark (panel Trip Planner) | light (form Rekomendasi)
--}}
@props(['quota' => null, 'action' => null, 'tone' => 'light'])
@php($action ??= __('pemakaian'))

@if ($quota)
    @php($empty = $quota['remaining'] === 0)
    <div {{ $attributes->class(['guest-quota', 'is-dark' => $tone === 'dark', 'is-empty' => $empty]) }} role="status">
        @if ($empty)
            <strong class="guest-quota-title">{{ __('Kuota pengunjung hari ini habis') }}</strong>
            <p>{{ __('Kamu sudah memakai :count :action gratis hari ini. Login atau daftar sebagai Wisatawan untuk memakai fitur ini tanpa batas dan menyimpan hasilnya.', ['count' => $quota['limit'], 'action' => $action]) }}</p>
            <div class="guest-quota-actions">
                <a class="btn btn-sm {{ $tone === 'dark' ? 'btn-light' : 'btn-dark' }}" href="{{ route('login') }}">Login</a>
                <a class="btn btn-sm {{ $tone === 'dark' ? 'btn-ghost' : 'btn-outline' }}" href="{{ route('register') }}">{{ __('Registrasi') }}</a>
            </div>
        @else
            <div class="guest-quota-meter" aria-hidden="true">
                @for ($i = 0; $i < $quota['limit']; $i++)<span @class(['on' => $i < $quota['remaining']])></span>@endfor
            </div>
            <p>{!! __('Mode pengunjung: sisa :count :action hari ini. :login atau :register untuk tanpa batas.', [
                'count' => '<strong>'.e(__(':remaining dari :limit', ['remaining' => $quota['remaining'], 'limit' => $quota['limit']])).'</strong>',
                'action' => e($action),
                'login' => '<a href="'.e(route('login')).'">Login</a>',
                'register' => '<a href="'.e(route('register')).'">'.e(__('daftar')).'</a>',
            ]) !!}</p>
        @endif
    </div>
@endif
