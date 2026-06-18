@if(session('success'))
<div class="alert alert-success border-0 shadow-sm d-flex gap-2 align-items-start">
    <i class="las la-check-circle fs-4"></i>
    <div><strong>Berhasil.</strong><br>{!! nl2br(e(session('success'))) !!}</div>
</div>
@endif
@if(session('warning'))
<div class="alert alert-warning border-0 shadow-sm d-flex gap-2 align-items-start">
    <i class="las la-exclamation-circle fs-4"></i>
    <div><strong>Perhatian.</strong><br>{!! nl2br(e(session('warning'))) !!}</div>
</div>
@endif
@if(session('info'))
<div class="alert alert-info border-0 shadow-sm d-flex gap-2 align-items-start">
    <i class="las la-info-circle fs-4"></i>
    <div><strong>Informasi.</strong><br>{!! nl2br(e(session('info'))) !!}</div>
</div>
@endif
@if(session('error'))
<div class="alert alert-danger border-0 shadow-sm d-flex gap-2 align-items-start">
    <i class="las la-exclamation-triangle fs-4"></i>
    <div><strong>Gagal Diproses.</strong><br>{!! nl2br(e(session('error'))) !!}</div>
</div>
@endif
