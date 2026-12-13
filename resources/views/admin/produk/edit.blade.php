@extends('layouts.admin')

@section('title', 'Edit Produk')
@section('page-title', 'Edit Produk')

@section('content')
<div class="card">
    <form method="POST" action="{{ route('admin.produk.update', $produk) }}">
        @csrf
        @method('PUT')
        @include('admin.produk._form')
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
            <a class="btn btn-outline" href="{{ route('admin.produk.index') }}">Batal</a>
        </div>
    </form>
</div>
@endsection
