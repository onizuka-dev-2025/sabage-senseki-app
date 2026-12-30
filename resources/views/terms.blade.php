@auth
    <x-layouts::app title="利用規約・プライバシーポリシー" back="settings">
        @include('partials.terms')
    </x-layouts::app>
@else
    <x-layouts::auth title="利用規約・プライバシーポリシー" back>
        @include('partials.terms')
    </x-layouts::auth>
@endauth
