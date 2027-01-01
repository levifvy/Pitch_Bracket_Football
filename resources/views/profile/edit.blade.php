<x-app-layout :title="__('Profile')">
    <div class="mx-auto max-w-2xl">
        <x-page-header :title="__('Profile')" />
        <div class="space-y-6">
            @foreach (['update-profile-information-form', 'update-password-form', 'delete-user-form'] as $form)
                <div class="card p-6 sm:p-8">@include("profile.partials.$form")</div>
            @endforeach
        </div>
    </div>
</x-app-layout>
