<div>
    @section('meta_description', __('Have a project in mind or just want to say hello? Fill out the form below and I\'ll get back to you as soon as possible.'))
    <x-section :title="__('GET IN TOUCH')" :eyebrow="__('Contact')" align="center">
        <p class="max-w-xl mx-auto mt-4 text-center text-neo-muted">
            {{ __('Have a project in mind or just want to say hello? Fill out the form below and I\'ll get back to you as soon as possible.') }}
        </p>
    </x-section>

    <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
        @if ($sent)
            <x-card class="text-center py-10">
                <div class="flex h-12 w-12 items-center justify-center border-2 border-neo-text bg-neo-panel-deep mx-auto mb-4">
                    <x-svg-icon name="check" class="w-6 h-6 text-neo-text" />
                </div>
                <h2 class="font-display-heavy text-xl uppercase text-neo-text mb-2">{{ __('MESSAGE SENT') }}</h2>
                <p class="text-neo-muted">{{ __('Thank you for reaching out. I\'ll get back to you soon.') }}</p>
                <x-button variant="ghost" size="sm" wire:click="resetForm" class="mt-6">
                    {{ __('SEND ANOTHER MESSAGE') }}
                </x-button>
            </x-card>
        @else
            <x-card>
                <form wire:submit="submit" class="space-y-5" novalidate>
                    <div class="absolute opacity-0 pointer-events-none" style="height:0;overflow:hidden" aria-hidden="true">
                        <label for="website">{{ __('Website') }}</label>
                        <input type="text" id="website" name="website" wire:model="website" tabindex="-1" autocomplete="off">
                    </div>

                    @if ($errors->has('form'))
                        <div role="alert" class="border-2 border-neo-text bg-neo-panel-deep p-3 sm:p-4 font-mono text-xs font-bold uppercase tracking-wider text-neo-text shadow-neo-sm">
                            {{ $errors->first('form') }}
                        </div>
                    @endif

                    <x-input
                        name="name"
                        :label="__('Full Name')"
                        :placeholder="__('Your Name')"
                        :required="true"
                        wire:model="name"
                        :error="$errors->first('name')"
                    />

                    <x-input
                        name="email"
                        type="email"
                        :label="__('Email Address')"
                        :placeholder="__('Your Email')"
                        :required="true"
                        wire:model="email"
                        :error="$errors->first('email')"
                    />

                    <x-input
                        name="subject"
                        :label="__('Subject')"
                        :placeholder="__('Subject')"
                        wire:model="subject"
                        :error="$errors->first('subject')"
                    />

                    <x-textarea
                        name="message"
                        :label="__('Message')"
                        :placeholder="__('Your message')"
                        :required="true"
                        rows="5"
                        wire:model="message"
                        :error="$errors->first('message')"
                    />

                    @if (filled($turnstileSiteKey))
                        <div
                            x-data="{
                                widgetId: null,
                                siteKey: @js($turnstileSiteKey),
                                pollTimer: null,
                                resetHandler: null,

                                init() {
                                    this.renderWidget();

                                    if (typeof window.turnstile === 'undefined') {
                                        let attempts = 0;

                                        this.pollTimer = setInterval(() => {
                                            attempts++;

                                            if (typeof window.turnstile !== 'undefined') {
                                                clearInterval(this.pollTimer);
                                                this.pollTimer = null;
                                                this.renderWidget();
                                            } else if (attempts >= 100) {
                                                clearInterval(this.pollTimer);
                                                this.pollTimer = null;
                                            }
                                        }, 100);
                                    }

                                    this.resetHandler = () => this.resetWidget();
                                    window.addEventListener('contact-turnstile-reset', this.resetHandler);
                                },

                                renderWidget() {
                                    if (this.widgetId !== null || ! this.$refs.turnstileContainer || typeof window.turnstile === 'undefined') return;

                                    this.widgetId = window.turnstile.render(this.$refs.turnstileContainer, {
                                        sitekey: this.siteKey,
                                        theme: 'dark',
                                        size: 'flexible',
                                        appearance: 'always',
                                        callback: (token) => {
                                            this.$wire.set('captchaToken', token, false);
                                        },
                                        'expired-callback': () => {
                                            this.$wire.set('captchaToken', '', false);
                                            this.resetWidget();
                                        },
                                        'error-callback': () => {
                                            this.$wire.set('captchaToken', '', false);
                                        },
                                    });
                                },

                                resetWidget() {
                                    this.$wire.set('captchaToken', '', false);

                                    if (typeof window.turnstile !== 'undefined' && this.widgetId !== null) {
                                        window.turnstile.reset(this.widgetId);
                                    }
                                },

                                destroy() {
                                    if (this.pollTimer !== null) {
                                        clearInterval(this.pollTimer);
                                        this.pollTimer = null;
                                    }

                                    if (this.resetHandler !== null) {
                                        window.removeEventListener('contact-turnstile-reset', this.resetHandler);
                                        this.resetHandler = null;
                                    }

                                    if (typeof window.turnstile !== 'undefined' && this.widgetId !== null) {
                                        window.turnstile.remove(this.widgetId);
                                    }

                                    this.widgetId = null;
                                },
                            }"
                        >
                            <label class="block mb-1.5 font-mono text-[10px] font-bold uppercase tracking-widest text-neo-muted">
                                {{ __('Security check') }}
                            </label>

                            <div @class([
                                'border-2 bg-neo-panel-deep p-2 sm:p-3 transition-colors duration-150',
                                'border-neo-text' => $errors->has('captchaToken'),
                                'border-neo-line' => ! $errors->has('captchaToken'),
                            ])>
                                <div wire:ignore class="min-h-[65px]">
                                    <div x-ref="turnstileContainer" class="w-full"></div>
                                </div>
                            </div>

                            @if ($errors->first('captchaToken'))
                                <p role="alert" class="mt-1.5 font-mono text-[10px] font-bold uppercase tracking-widest text-neo-text">{{ $errors->first('captchaToken') }}</p>
                            @endif
                        </div>
                    @endif

                    <div class="pt-2">
                        <x-button
                            type="submit"
                            variant="primary"
                            size="lg"
                            class="w-full sm:w-auto"
                            icon="send"
                            wire:loading.attr="disabled"
                            wire:target="submit"
                        >
                            <span wire:loading.remove wire:target="submit">{{ __('SEND MESSAGE') }}</span>
                            <span wire:loading wire:target="submit">{{ __('SENDING...') }}</span>
                        </x-button>
                    </div>
                </form>
            </x-card>
        @endif
    </div>
</div>
