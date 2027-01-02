@auth
    @component('layouts.app', ['title' => 'Official Docs & Resources', 'heading' => 'Official Docs & Resources'])
        @include('resources._content')
    @endcomponent
@else
    @component('layouts.guest', ['title' => 'Official Docs & Resources'])
        <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:py-14">
            @include('resources._content')
        </section>
    @endcomponent
@endauth
