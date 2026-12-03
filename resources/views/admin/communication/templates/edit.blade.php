<x-layouts.app :title="$template->label().' template'">
    <x-page-header :title="$template->label()" :subtitle="'Sent when: '.$template->when()">
        <x-slot:actions>
            <a href="{{ route('admin.comm.templates.index') }}" class="btn-secondary">All templates</a>
            <form method="POST" action="{{ route('admin.comm.templates.restore', $template) }}" data-confirm="Replace the subject, email body, SMS text and recipients with the defaults?">
                @csrf<button class="btn-secondary">Restore default</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 xl:grid-cols-5">
        <form method="POST" action="{{ route('admin.comm.templates.update', $template) }}" class="card space-y-6 p-6 xl:col-span-3" data-template-form data-preview-url="{{ route('admin.comm.templates.preview', $template) }}">
            @csrf @method('PUT')
            <div class="grid gap-4 sm:grid-cols-3">
                <x-admin.toggle name="email_enabled" label="Send email" :checked="$template->email_enabled" />
                <x-admin.toggle name="sms_enabled" label="Send SMS" :checked="$template->sms_enabled" />
                <x-form.select name="recipients" label="Send to" :options="\App\Services\Communication\Notifications\NotificationEvents::RECIPIENTS" :value="$template->recipients" />
            </div>

            <div class="space-y-4 border-t border-slate-100 pt-6">
                <h2 class="font-semibold text-ink-900">Email</h2>
                <x-form.input name="email_subject" label="Subject" :value="$template->email_subject" required data-var-target />
                <div>
                    <div class="mb-1 flex items-center justify-between">
                        <span class="label mb-0">Body</span>
                        <div class="flex gap-1 rounded-lg bg-slate-100 p-0.5 text-xs" role="tablist">
                            <button type="button" data-editor-mode="visual" class="rounded-md bg-white px-2.5 py-1 font-semibold shadow-sm">Visual</button>
                            <button type="button" data-editor-mode="html" class="rounded-md px-2.5 py-1 text-slate-600">HTML</button>
                        </div>
                    </div>
                    <div data-editor class="overflow-hidden rounded-lg ring-1 ring-slate-300 focus-within:ring-2 focus-within:ring-brand-500">
                        <div data-editor-toolbar class="flex flex-wrap gap-1 border-b border-slate-200 bg-slate-50 p-1.5">
                            @foreach ([['bold', 'B', 'font-bold'], ['italic', 'I', 'italic'], ['underline', 'U', 'underline'], ['insertUnorderedList', '• List', ''], ['insertOrderedList', '1. List', ''], ['formatBlock:h2', 'Heading', ''], ['formatBlock:p', 'Paragraph', ''], ['createLink', 'Link', ''], ['removeFormat', 'Clear', '']] as [$cmd, $label, $cls])
                                <button type="button" data-cmd="{{ $cmd }}" class="rounded px-2 py-1 text-xs text-slate-700 hover:bg-white {{ $cls }}">{{ $label }}</button>
                            @endforeach
                        </div>
                        <div data-editor-visual contenteditable="true" class="prose-email min-h-64 bg-white p-4 text-sm leading-relaxed focus:outline-none"></div>
                        <textarea name="email_body" data-editor-source data-var-target rows="14" class="hidden w-full border-0 bg-white p-4 font-mono text-xs focus:ring-0">{{ old('email_body', $template->email_body) }}</textarea>
                    </div>
                    @error('email_body')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    <p class="mt-1 text-xs text-slate-500">Allowed: headings, paragraphs, bold/italic, lists, links and simple tables. Scripts and styles are removed. Company branding is added around the body automatically.</p>
                </div>
            </div>

            <div class="space-y-2 border-t border-slate-100 pt-6">
                <h2 class="font-semibold text-ink-900">SMS</h2>
                <x-form.textarea name="sms_body" label="Text" :value="$template->sms_body" rows="3" data-var-target maxlength="640" />
                <p class="text-xs text-slate-500" data-sms-counter></p>
            </div>

            <div class="space-y-4 border-t border-slate-100 pt-6" data-wa-section
                 data-wa-templates="{{ json_encode($waTemplates->map(fn ($t) => ['id' => $t->id, 'label' => $t->label(), 'body' => $t->body, 'placeholders' => $t->placeholders(), 'usable' => $t->usable(), 'status' => $t->statusLabel()])->values()) }}"
                 data-wa-variables="{{ json_encode(array_map(fn ($v) => $v[0], \App\Services\Communication\Notifications\NotificationEvents::VARIABLES)) }}"
                 data-wa-samples="{{ json_encode(\App\Services\Communication\Notifications\TemplateRenderer::sampleVariables()) }}"
                 data-wa-selected="{{ json_encode(old('whatsapp_parameters', $template->whatsapp_parameters ?? [])) }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-ink-900">WhatsApp</h2>
                        <p class="text-xs text-slate-500">WhatsApp notifications must use a template <strong>approved in WhatsApp Manager</strong>. Here you only choose which approved template to send and which information fills its parameters; changing this does not edit or approve anything at WhatsApp.</p>
                    </div>
                    <x-admin.toggle name="whatsapp_enabled" label="Send WhatsApp" :checked="$template->whatsapp_enabled" />
                </div>
                @if ($waTemplates->isEmpty())
                    <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-900 ring-1 ring-amber-200">No WhatsApp templates yet. <a href="{{ route('admin.comm.whatsapp.edit') }}" class="font-semibold underline">Sync or add templates</a> in WhatsApp Settings first.</p>
                @endif
                <x-form.select name="whatsapp_template_id" label="Approved WhatsApp template" :options="$waTemplates->mapWithKeys(fn ($t) => [$t->id => $t->label().($t->usable() ? '' : ' — '.$t->statusLabel())])->all()" :value="$template->whatsapp_template_id" placeholder="None" data-wa-template />
                <div data-wa-params class="grid gap-3 sm:grid-cols-2"></div>
                @error('whatsapp_parameters')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                @error('whatsapp_parameters.*')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                <div data-wa-preview-wrap class="hidden">
                    <p class="text-xs font-semibold text-slate-500">Preview with sample data (approved wording from WhatsApp)</p>
                    <p data-wa-preview class="mt-2 whitespace-pre-line rounded-2xl rounded-tl-sm bg-[#dcf8c6] px-3 py-2 text-sm text-slate-800"></p>
                </div>
            </div>

            <p data-unknown-vars class="hidden rounded-lg bg-rose-50 p-3 text-xs text-rose-800 ring-1 ring-rose-200"></p>
            <button class="btn-primary">Save template</button>
        </form>

        <div class="space-y-6 xl:col-span-2">
            <section class="card p-5">
                <h2 class="font-semibold text-ink-900">Variables</h2>
                <p class="mt-1 text-xs text-slate-500">Click to insert at the cursor in the field you last used.</p>
                <ul class="mt-3 space-y-1.5">
                    @foreach (\App\Services\Communication\Notifications\NotificationEvents::VARIABLES as $var => [$desc])
                        @php($ph = '{'.'{'.$var.'}'.'}')
                        <li class="flex items-center justify-between gap-2 text-xs">
                            <button type="button" data-insert-var="{{ $ph }}" class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-slate-800 hover:bg-brand-100">{{ $ph }}</button>
                            <span class="text-right text-slate-500">{{ $desc }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                    <h2 class="font-semibold text-ink-900">Preview (sample data)</h2>
                    <button type="button" data-preview-refresh class="text-xs font-semibold text-brand-700 hover:underline">Refresh</button>
                </div>
                <p class="px-5 pt-3 text-xs text-slate-500">Subject: <strong data-preview-subject class="text-slate-800"></strong></p>
                <iframe data-preview-email sandbox="" title="Email preview" class="mt-2 h-[28rem] w-full border-0 bg-slate-100"></iframe>
                <div class="border-t border-slate-100 p-5">
                    <p class="text-xs font-semibold text-slate-500">SMS</p>
                    <p data-preview-sms class="mt-2 whitespace-pre-line rounded-2xl rounded-bl-sm bg-slate-100 px-3 py-2 text-sm text-slate-800"></p>
                </div>
            </section>
            @include('admin.communication._audit', ['section' => 'templates'])
        </div>
    </div>
</x-layouts.app>
