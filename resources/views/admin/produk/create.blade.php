@extends('layouts.admin')

@section('title', 'Tambah Produk')
@section('page-title', 'Tambah Produk')

@section('content')
<div class="card">
    <form method="POST" action="{{ route('admin.produk.store') }}">
        @csrf
        @include('admin.produk._form')
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Simpan Produk</button>
            <a class="btn btn-outline" href="{{ route('admin.produk.index') }}">Batal</a>
        </div>
    </form>
</div>
@endsection
