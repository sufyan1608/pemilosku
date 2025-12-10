@extends('admin.layouts.main')

@section('title')
    <title>List Settings</title>
@endsection

@section('search')
<div class="flex justify-center flex-1 lg:mr-32 mb-4">
    <form action="{{ route('admin.settings.index') }}" method="GET"
          class="relative w-full max-w-xl mr-6">
        <button type="submit" class="absolute inset-y-0 flex items-center pl-2 text-gray-500">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd"
                      d="M8 4a4 4 0 100 8 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z"
                      clip-rule="evenodd"></path>
            </svg>
        </button>

        <input type="text" name="search"
               placeholder="Search settings..."
               value="{{ request()->query('search') }}"
               class="w-full h-9 pl-8 pr-3 text-sm text-gray-700 bg-gray-100 rounded-lg dark:bg-gray-700 dark:text-gray-200" />
    </form>
</div>
@endsection

@section('content')

<div class="flex justify-between items-center mb-6">
    <h2 class="text-2xl font-semibold text-gray-700 dark:text-gray-200">
        Settings
    </h2>

    <a href="{{ route('admin.settings.create') }}"
       class="text-white bg-green-600 hover:bg-green-700 px-5 py-2 rounded-lg text-sm font-medium">
        + Tambah
    </a>
</div>

@if (session('success'))
    <div class="p-4 mb-4 text-sm text-green-800 bg-green-100 rounded-lg">
        {{ session('success') }}
    </div>
@endif

<div class="w-full overflow-hidden rounded-lg shadow bg-white dark:bg-gray-800">

    <div class="w-full overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="text-xs font-semibold text-gray-500 uppercase bg-gray-50 dark:bg-gray-700 text-center">
                    <th class="px-4 py-3 text-left">Attribute</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Action</th>
                </tr>
            </thead>

            <tbody class="divide-y dark:divide-gray-700">

                @forelse ($settings as $setting)
                <tr class="text-gray-800 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition">

                    {{-- Attribute --}}
                    <td class="px-4 py-3 font-medium text-left">
                        {{ ucfirst($setting->attribute) }}
                    </td>

                    {{-- Status --}}
                    <td class="px-4 py-3 text-center">
                        @if ($setting->value === 'on')
                            <span class="px-3 py-1 text-xs font-semibold text-green-700 bg-green-100 rounded-full">
                                ACTIVE
                            </span>
                        @else
                            <span class="px-3 py-1 text-xs font-semibold text-red-700 bg-red-100 rounded-full">
                                INACTIVE
                            </span>
                        @endif
                    </td>

                    {{-- Toggle Button --}}
                    <td class="px-4 py-3 flex justify-center">
                        <form action="{{ route('admin.settings.toggle', $setting->attribute) }}" method="POST">
                            @csrf
                            <input type="hidden" name="_method" value="PATCH">

                            @if ($setting->value === 'on')
                                <button type="submit" class="px-4 py-1 text-xs font-bold text-white bg-red-600 rounded hover:bg-red-700">
                                    Turn OFF
                                </button>
                            @else
                                <button type="submit" class="px-4 py-1 text-xs font-bold text-white bg-green-600 rounded hover:bg-green-700">
                                    Turn ON
                                </button>
                            @endif
                        </form>
                    </td>

                </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center py-6 text-gray-500">
                            Tidak ada data
                        </td>
                    </tr>
                @endforelse

            </tbody>
        </table>
    </div>

    <div class="px-4 py-3 border-t bg-gray-50 dark:bg-gray-700">
        {{ $settings->links('admin.layouts.paginator') }}
    </div>

</div>

@endsection
