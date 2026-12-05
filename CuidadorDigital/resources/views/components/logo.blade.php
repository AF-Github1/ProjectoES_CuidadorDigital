@props(['class' => 'h-10 w-10'])

<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <!-- Left C arc forming left heart lobe -->
    <path d="M31 20C28.5 14 21.5 11 15.5 14.5C9.5 18 8.5 26.5 12.5 33.5C16.5 40.5 24 46.5 31 52" stroke="#0F766E" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" />
    <!-- Inner C curl -->
    <path d="M27.5 25.5C25 22.5 20.5 22.5 18.5 25.8C16.5 29.1 18 33.8 21.5 36.2C23.5 37.5 26 37.5 27.5 36" stroke="#0F766E" stroke-width="2.6" stroke-linecap="round" />
    <!-- Right D curve forming right heart lobe -->
    <path d="M33 20C35.5 14 42.5 11 48.5 14.5C54.5 18 55.5 26.5 51.5 33.5C47.5 40.5 40 46.5 33 52" stroke="#0F766E" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" />
    <!-- Vertical stem of D inside heart -->
    <path d="M35.5 22.5V39.5M35.5 22.5H40C44 22.5 46.5 25.8 46.5 31C46.5 36.2 44 39.5 40 39.5H35.5" stroke="#0F766E" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
</svg>
