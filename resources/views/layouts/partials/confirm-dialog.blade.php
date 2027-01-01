{{-- Opened from app.js by any form with a data-confirm attribute --}}
<dialog id="confirm-dialog" data-delete="{{ __('Delete') }}" data-continue="{{ __('Continue') }}" data-lost="{{ __('The changes you\'ve made to the players below aren\'t saved and will be lost.') }}" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl p-6 shadow-xl" aria-labelledby="confirm-title">
    <form method="dialog">
        <h2 id="confirm-title" class="display text-2xl text-heading">{{ __('Please confirm') }}</h2>
        <p data-confirm-message class="mt-2 text-gray-600"></p>
        <div class="mt-6 flex justify-end gap-2">
            <button value="cancel" class="btn btn-secondary">{{ __('Cancel') }}</button>
            <button value="accept" class="btn btn-danger" data-confirm-accept>{{ __('Delete') }}</button>
        </div>
    </form>
</dialog>
