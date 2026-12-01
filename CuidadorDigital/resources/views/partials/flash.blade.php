@if (request()->hasSession())
    @php
        $flashes = [
            ['key' => 'status', 'type' => 'success'],
            ['key' => 'success', 'type' => 'success'],
            ['key' => 'error', 'type' => 'error'],
            ['key' => 'warning', 'type' => 'warning'],
            ['key' => 'info', 'type' => 'info'],
        ];
        $hasAny = collect($flashes)->contains(fn ($f) => session()->has($f['key']));
    @endphp

    @if ($hasAny)
        <div class="mx-auto w-full max-w-[1600px] space-y-2 px-4 pt-6 sm:px-6 lg:px-8">
            @foreach ($flashes as $flash)
                @if (session()->has($flash['key']))
                    <x-alert :type="$flash['type']">
                        {{ session($flash['key']) }}
                    </x-alert>
                @endif
            @endforeach
        </div>
    @endif
@endif
