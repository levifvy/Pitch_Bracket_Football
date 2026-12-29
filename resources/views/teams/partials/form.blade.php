@csrf
<x-image-field label="Crest" :model="$team" hint="Optional. JPG, PNG or WebP. A square picture looks best." />
<x-field name="name" label="Team name" :value="$team?->name" required maxlength="50" autofocus />
<x-field name="category_id" label="Category" type="select" required>
    <option value="" disabled @selected(! old('category_id', $team?->category_id))>Choose a category</option>
    @foreach ($categories as $category)
        <option value="{{ $category->id }}" @selected(old('category_id', $team?->category_id) == $category->id)>{{ $category->name }}</option>
    @endforeach
</x-field>
<x-field name="description" label="Description" type="textarea" :value="$team?->description" required minlength="10" maxlength="2000" hint="At least 10 characters." />
