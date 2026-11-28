<select name="category_id" aria-label="Category">
    <option value="">Uncategorized</option>
    @foreach ($categories as $category)
        <option value="{{ $category->id }}" @selected((string) old('category_id', $selected ?? '') === (string) $category->id)>{{ $category->name }}</option>
    @endforeach
</select>
