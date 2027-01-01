{{-- One championship of the new event form. Needs $championship and $index --}}
<fieldset class="card min-w-0 p-6">
    <legend class="sr-only">{{ __('Championship') }}</legend>
    @include('events.partials.championship', ['prefix' => "championships.$index."])
    <button type="button" class="btn btn-secondary mt-5 text-danger hover:bg-danger-tint" @click="remove($el)" x-show="count > 1">{{ __('Remove championship') }}</button>
</fieldset>
