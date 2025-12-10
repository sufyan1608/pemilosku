@extends('admin.layouts.main')

@section('title')
  <title>Tambah User</title>
@endsection

@section('content')
  <h2 class="my-6 text-2xl font-semibold text-gray-700 dark:text-gray-200">
    Tambah User
  </h2>

  {{-- Notifikasi --}}
  @if (session('success'))
    <div class="p-4 mb-4 text-green-800 rounded-lg bg-green-200">
        {{ session('success') }}
    </div>
  @endif

  @if (session('error'))
    <div class="p-4 mb-4 text-red-800 rounded-lg bg-red-200">
        {{ session('error') }}
    </div>
  @endif

  <form x-data="{ isStudentRadio: {{ old('role_id' !== App\Models\User::STUDENT) ? 'false' : 'true' }} }"
        action="{{ route('admin.users.store') }}"
        method="POST"
        class="p-6 mb-8 bg-white rounded-lg shadow-md dark:bg-gray-800">
    @csrf

    {{-- Nama --}}
    <label for="name" class="block mb-2 text-sm font-medium text-gray-700 dark:text-gray-400">Nama</label>
    <input
      class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-purple-500 focus:border-purple-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-purple-500 dark:focus:border-purple-500"
      name="name" type="text" id="name" value="{{ old('name') }}">
    @error('name')
      <span class="text-xs text-red-600 dark:text-red-400">{{ $message }}</span>
    @enderror

    {{-- Username --}}
    <label for="username" class="block mb-2 mt-4 text-sm font-medium text-gray-700 dark:text-gray-400">Username</label>
    <input
      class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-purple-500 focus:border-purple-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-purple-500 dark:focus:border-purple-500"
      name="username" type="text" id="username" value="{{ old('username') }}">
    @error('username')
      <span class="text-xs text-red-600 dark:text-red-400">{{ $message }}</span>
    @enderror

    {{-- Password --}}
    <label for="password" class="block mb-2 mt-4 text-sm font-medium text-gray-700 dark:text-gray-400">Password</label>
    <input
      class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-purple-500 focus:border-purple-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-purple-500 dark:focus:border-purple-500"
      name="password" type="password" id="password" required>
    @error('password')
      <span class="text-xs text-red-600 dark:text-red-400">{{ $message }}</span>
    @enderror

    {{-- Konfirmasi Password --}}
    <label for="password_confirmation" class="block mb-2 mt-4 text-sm font-medium text-gray-700 dark:text-gray-400">Konfirmasi Password</label>
    <input
      class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-purple-500 focus:border-purple-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-purple-500 dark:focus:border-purple-500"
      name="password_confirmation" type="password" id="password_confirmation" required>

    {{-- Role --}}
    <div class="mt-4 text-sm">
      <span class="text-gray-700 dark:text-gray-400">Role</span>
      <div class="mt-2">
        @foreach ($roles as $id => $role)
          <label class="inline-flex items-center mx-3 text-gray-600 dark:text-gray-400">
            <input @click="isStudentRadio = {{ $role === 'Murid' ? 'true' : 'false' }}"
                   type="radio" name="role_id"
                   value="{{ $id }}"
                   {{ old('role_id') === $id ? 'checked' : '' }} />
            <span class="ml-2">{{ $role }}</span>
          </label>
        @endforeach
      </div>
      @error('role_id')
        <span class="text-xs text-red-600 dark:text-red-400">{{ $message }}</span>
      @enderror
    </div>

    {{-- Kelas --}}
    <div>
      <label x-show.transition="isStudentRadio" for="class"
             class="block mt-4 mb-2 text-sm font-medium text-gray-700 dark:text-gray-400">Kelas</label>

      <input x-show.transition="isStudentRadio"
             class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-purple-500 focus:border-purple-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-purple-500 dark:focus:border-purple-500"
             name="class" type="text" id="class" value="{{ old('class') }}">

      @error('class')
        <span x-show.transition="isStudentRadio" class="text-xs text-red-600 dark:text-red-400">{{ $message }}</span>
      @enderror
    </div>

    {{-- Tombol --}}
    <button type="submit"
      onclick="return window.confirm('Yakin ingin menambah user ini?')"
      class="mt-6 mr-4 text-white bg-purple-700 hover:bg-purple-800 focus:ring-4 focus:outline-none focus:ring-purple-300 font-medium rounded-lg text-sm w-auto px-5 py-2.5 text-center dark:bg-purple-600 dark:hover:bg-purple-700 dark:focus:ring-purple-800">
      Submit
    </button>

    <a href="{{ route('admin.users.index') }}"
       class="mt-6 text-white bg-yellow-700 hover:bg-yellow-800 focus:ring-4 focus:outline-none focus:ring-yellow-300 font-medium rounded-lg text-sm w-auto px-5 py-2.5 text-center dark:bg-yellow-600 dark:hover:bg-yellow-700 dark:focus:ring-yellow-800">
      Kembali
    </a>

  </form>

  {{-- IMPORT USER --}}
  <hr class="my-6 border-gray-500">

  <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-200 mb-4">Import User (CSV / Excel)</h3>

  <form action="{{ route('admin.users.import') }}"
        method="POST"
        enctype="multipart/form-data"
        class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg border border-gray-300 dark:border-gray-600">

    @csrf

    <label class="block mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">Pilih File</label>
    <input type="file" name="file"
           class="block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 dark:bg-gray-600 dark:text-gray-400 dark:border-gray-600">

    @error('file')
      <span class="text-xs text-red-500">{{ $message }}</span>
    @enderror

    <button type="submit"
            class="mt-4 text-white bg-green-700 hover:bg-green-800 px-5 py-2.5 rounded-lg text-sm">
      Import User
    </button>
  </form>

  <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
    * Format file: CSV atau Excel (xlsx). Kolom: name, username, role_id, class
  </p>

@endsection
