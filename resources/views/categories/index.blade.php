@extends('layouts.app', ['title' => 'Categories'])

@section('content')
<section class="card">
    <h1>Categories</h1>
    <p class="muted small">Deleting a category keeps its entries, as uncategorized.</p>

    @forelse ($categories as $category)
        <div class="cat-row">
            <form id="cat-{{ $category->id }}" method="POST" action="{{ route('categories.update', $category->id) }}">
                @csrf
                @method('PUT')
            </form>
            <input form="cat-{{ $category->id }}" type="color" name="color" value="{{ $category->color }}" aria-label="Color for {{ $category->name }}">
            <input form="cat-{{ $category->id }}" type="text" name="name" value="{{ $category->name }}" maxlength="50" required aria-label="Name">
            <button form="cat-{{ $category->id }}" type="submit" class="btn small">Save</button>
            <form method="POST" action="{{ route('categories.destroy', $category->id) }}" x-data
                  @submit="if (!confirm(@js('Delete “'.$category->name.'”? Its '.$category->entries_count.' entries will become uncategorized.'))) $event.preventDefault()">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn icon ghost" aria-label="Delete {{ $category->name }}">✕</button>
            </form>
        </div>
    @empty
        <p class="muted">No categories yet.</p>
    @endforelse
</section>

<section class="card">
    <h2>Add category</h2>
    <form method="POST" action="{{ route('categories.store') }}" class="cat-add">
        @csrf
        <input type="color" name="color" value="{{ old('color', '#4f8cff') }}" aria-label="Color">
        <input type="text" name="name" value="{{ old('name') }}" maxlength="50" required placeholder="Name" aria-label="Name">
        <button type="submit" class="btn primary">Add</button>
    </form>
</section>
@endsection
