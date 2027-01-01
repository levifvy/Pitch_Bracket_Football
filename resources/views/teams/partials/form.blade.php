@csrf
<x-image-field :label="__('Crest')" :model="$team" :hint="__('Optional. JPG, PNG or WebP. A square picture looks best.')" />
<x-field name="name" :label="__('Team name')" :value="$team?->name" required maxlength="50" autofocus />
<x-field name="category_id" :label="__('Category')" type="select" required>
    <option value="" disabled @selected(! old('category_id', $team?->category_id))>{{ __('Choose a category') }}</option>
    @foreach ($categories as $category)
        <option value="{{ $category->id }}" @selected(old('category_id', $team?->category_id) == $category->id)>{{ $category->name }}</option>
    @endforeach
</x-field>
<x-field name="description" :label="__('Description')" type="textarea" :value="$team?->description" :required="! $team?->category->tournament_id" :placeholder="$team?->about()" minlength="10" maxlength="2000" :hint="__('At least 10 characters.')" />
