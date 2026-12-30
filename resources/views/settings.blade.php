<x-admin::layouts>
    <x-slot:title>
        @lang('automatio::app.settings.title')
    </x-slot>

    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-4 dark:border-gray-800 dark:bg-gray-900">
            <h1 class="text-xl font-bold dark:text-white">@lang('automatio::app.settings.title')</h1>
        </div>

        <div class="box-shadow flex max-w-[720px] flex-col gap-3 rounded-lg border border-gray-300 bg-white p-4 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <p>
                @lang('automatio::app.settings.key-info')

                <a
                    class="text-brandColor underline"
                    href="{{ $keysUrl }}"
                    target="_blank"
                    rel="noopener"
                >@lang('automatio::app.settings.make-key')</a>
            </p>

            @if ($ready)
                <p><strong>@lang('automatio::app.settings.stored')</strong></p>
            @endif

            <form
                method="POST"
                action="{{ route('admin.settings.automatio.store') }}"
                class="flex flex-col gap-2"
            >
                @csrf

                <label
                    class="font-semibold"
                    for="automatio-key"
                >@lang('automatio::app.settings.key')</label>

                <input
                    id="automatio-key"
                    name="api_key"
                    type="text"
                    class="w-full rounded border border-gray-200 px-2.5 py-2 font-mono text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                    autocomplete="off"
                    spellcheck="false"
                    placeholder="aut_..."
                    required
                >

                <div>
                    <button
                        type="submit"
                        class="primary-button"
                    >@lang('automatio::app.settings.save')</button>
                </div>
            </form>

            @if ($ready)
                <form
                    method="POST"
                    action="{{ route('admin.settings.automatio.destroy') }}"
                >
                    @csrf
                    @method('DELETE')

                    <button
                        type="submit"
                        class="secondary-button"
                    >@lang('automatio::app.settings.remove')</button>
                </form>
            @endif

            <p>@lang('automatio::app.settings.who')</p>
            <p>@lang('automatio::app.settings.sent')</p>
        </div>
    </div>
</x-admin::layouts>
