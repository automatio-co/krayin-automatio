@php
    $assets = dirname((new ReflectionClass(\Automatio\Krayin\Panel::class))->getFileName(), 2).'/resources/assets';
@endphp

<v-automatio-panel></v-automatio-panel>

@pushOnce('scripts')
    <style>{!! file_get_contents($assets.'/desk.css') !!}</style>

    <script>{!! file_get_contents($assets.'/desk.js') !!}</script>

    <script
        type="text/x-template"
        id="v-automatio-panel-template"
    >
        <details class="box-shadow rounded-lg border border-gray-300 bg-white dark:border-gray-800 dark:bg-gray-900 dark:text-white">
            <summary class="cursor-pointer p-4 text-base font-semibold">
                @lang('automatio::app.panel.title')
            </summary>

            <div class="flex flex-col gap-3 px-4 pb-4">
                <p class="text-sm text-gray-600 dark:text-gray-300">@lang('automatio::app.panel.intro')</p>

                @if ($ready)
                    @if ($about)
                        <div>
                            <button
                                type="button"
                                class="secondary-button"
                                :title="hint"
                                @click="take"
                            >
                                @lang('automatio::app.panel.take')
                            </button>
                        </div>
                    @endif

                    <div
                        ref="desk"
                        data-url="{{ $url }}"
                        data-fields="{{ json_encode(['_token' => csrf_token()]) }}"
                        data-labels="{{ json_encode($labels) }}"
                        data-draft="{{ $canSave ? 1 : 0 }}"
                    ></div>
                @else
                    <p class="text-sm">
                        @lang('automatio::app.panel.no-key')

                        @if ($canSetUp)
                            <a
                                class="text-brandColor underline"
                                href="{{ route('admin.settings.automatio.index') }}"
                            >@lang('automatio::app.panel.set-up')</a>
                        @else
                            @lang('automatio::app.panel.ask-admin')
                        @endif
                    </p>
                @endif
            </div>
        </details>
    </script>

    <script type="module">
        app.component('v-automatio-panel', {
            template: '#v-automatio-panel-template',

            data() {
                return {
                    about: @json($about),
                    hint: @json(trans('automatio::app.panel.take-info', ['company' => $about])),
                };
            },

            mounted() {
                if (! this.$refs.desk) {
                    return;
                }

                window.AutomatioDesk.start(this.$refs.desk);

                // The note appears in the list below at once, as one made with the button "Note" does.
                this.$refs.desk.addEventListener('automatio:saved', (event) => {
                    this.$emitter.emit('on-activity-added', event.detail.activity);
                });
            },

            methods: {
                take() {
                    const box = this.$refs.desk.querySelector('textarea');

                    if (box.disabled) {
                        return;
                    }

                    box.value = `${box.value.trim()}\n\n${this.about}`;
                    box.focus();
                    box.setSelectionRange(0, 0);
                },
            },
        });
    </script>
@endPushOnce
