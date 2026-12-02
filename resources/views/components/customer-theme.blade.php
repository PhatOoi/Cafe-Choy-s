<script src="{{ asset('js/customer-theme.js') }}"></script>
<link rel="stylesheet" href="{{ asset('css/customer-theme.css') }}">
<style>
    html[data-customer-palette="hello-kitty"] {
        --customer-character: url("{{ asset('images/avatar-presets/hello-kitty.jpg') }}");
    }

    html[data-customer-palette="doraemon"] {
        --customer-character: url("{{ asset('images/avatar-presets/doraemon.jpg') }}");
    }
</style>
