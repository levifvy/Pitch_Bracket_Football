{{-- Opened from app.js by any form with a data-confirm attribute --}}
<dialog id="confirm-dialog" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl p-6 shadow-xl" aria-labelledby="confirm-title">
    <form method="dialog">
        <h2 id="confirm-title" class="display text-2xl text-brand-950">Please confirm</h2>
        <p data-confirm-message class="mt-2 text-gray-600"></p>
        <div class="mt-6 flex justify-end gap-2">
            <button value="cancel" class="btn btn-secondary">Cancel</button>
            <button value="accept" class="btn btn-danger" data-confirm-accept>Delete</button>
        </div>
    </form>
</dialog>
