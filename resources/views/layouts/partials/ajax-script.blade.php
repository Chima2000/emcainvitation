<link rel="stylesheet" href="{{ asset('admin/assets/css/emca-swal.css') }}?v={{ filemtime(public_path('admin/assets/css/emca-swal.css')) }}">
<script src="{{ asset('admin/assets/libs/sweetalert2/sweetalert2.all.min.js') }}?v={{ filemtime(public_path('admin/assets/libs/sweetalert2/sweetalert2.all.min.js')) }}"></script>
<script src="{{ asset('admin/assets/js/emca-swal-runtime.js') }}?v={{ filemtime(public_path('admin/assets/js/emca-swal-runtime.js')) }}"></script>
<script
    src="{{ asset('admin/assets/js/emca-ajax.js') }}?v={{ filemtime(public_path('admin/assets/js/emca-ajax.js')) }}"
    data-error="{{ __('Something went wrong. Please try again.') }}"
    data-offline="{{ __('We could not reach the server. Check your connection and try again.') }}"
    data-expired="{{ __('Your session expired. Reloading the page…') }}"
    data-throttled="{{ __('Too many attempts. Wait a moment and try again.') }}"
    data-forbidden="{{ __('You are not allowed to do that.') }}"
    data-close="{{ __('Close') }}"
></script>
