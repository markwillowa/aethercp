{{--
    Per-section landing images for a pre-registration campaign.
    Each slot accepts a URL or an uploaded image; "Use default" clears it so the theme's bundled image is used.
    Expects: $campaign (PreRegistrationCampaign). Must live inside a multipart/form-data form.
--}}
@php
    $slots = \App\Models\PreRegistrationCampaign::sectionImageSlots();
@endphp

<div id="section-images" class="pt-3 border-t border-slate-800 space-y-3 scroll-mt-24">
    <div class="flex flex-wrap items-end justify-between gap-2">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-cyan-400 block">Section Images</span>
            <p class="text-[10px] text-slate-500 mt-0.5">Paste an image URL or upload a file (JPG, PNG, WebP or GIF, max 5 MB). Empty slots use the theme's default image.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        @foreach($slots as $slotKey => $slot)
            @php
                $s = $slot['section'];
                $f = $slot['field'];
                $current = old("section_images.{$s}.{$f}", $campaign->sectionImage($s, $f));
                $fallback = $slot['fallback'] ? asset($slot['fallback']) : '';
                $errorKey = $errors->first("section_images.{$s}.{$f}") ?: $errors->first("section_image_files.{$s}.{$f}");
            @endphp
            <div class="rounded-xl bg-slate-950 border {{ $errorKey ? 'border-red-500/60' : 'border-slate-800' }} overflow-hidden flex flex-col"
                 x-data="{
                     url: @js((string) $current),
                     fallback: @js($fallback),
                     upload: '',
                     uploadName: '',
                     reset: false,
                     broken: false,
                     get src() { return this.reset ? this.fallback : (this.upload || this.url || this.fallback); },
                     get state() {
                         if (this.reset) return 'default';
                         if (this.upload) return 'upload';
                         return this.url ? 'custom' : 'default';
                     },
                     pick(e) {
                         const file = e.target.files[0];
                         if (this.upload) URL.revokeObjectURL(this.upload);
                         this.upload = file ? URL.createObjectURL(file) : '';
                         this.uploadName = file ? file.name : '';
                         this.broken = false;
                         if (file) this.reset = false;
                     },
                     clearUpload() {
                         if (this.upload) URL.revokeObjectURL(this.upload);
                         this.upload = ''; this.uploadName = '';
                         this.$refs.file.value = '';
                     }
                 }">
                {{-- Preview --}}
                <div class="relative {{ $slot['kind'] === 'character' ? 'h-32 bg-[repeating-conic-gradient(#1e293b_0%_25%,#0f172a_0%_50%)] bg-[length:16px_16px]' : 'h-32 bg-slate-900' }}">
                    <template x-if="src && !broken">
                        <img :src="src" alt="" x-on:error="broken = true" x-on:load="broken = false"
                             class="absolute inset-0 w-full h-full {{ $slot['kind'] === 'character' ? 'object-contain p-2' : 'object-cover' }}">
                    </template>
                    <div x-show="!src || broken" class="absolute inset-0 flex flex-col items-center justify-center gap-1 text-slate-500 text-[10px]">
                        <i data-lucide="image-off" class="w-5 h-5"></i>
                        <span x-text="broken ? 'Image could not be loaded' : 'No image (hidden on page)'"></span>
                    </div>
                    <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider"
                          :class="{
                              'bg-slate-800/90 text-slate-300': state === 'default',
                              'bg-cyan-500/90 text-slate-950': state === 'custom',
                              'bg-amber-400/90 text-slate-950': state === 'upload'
                          }"
                          x-text="state === 'upload' ? 'New upload' : (state === 'custom' ? 'Custom' : 'Default')"></span>
                </div>

                {{-- Controls --}}
                <div class="p-3 space-y-2 flex-1 flex flex-col">
                    <label for="section-img-{{ $s }}-{{ $f }}" class="text-[11px] font-semibold text-slate-200">{{ $slot['label'] }}</label>
                    <input id="section-img-{{ $s }}-{{ $f }}" type="text" inputmode="url"
                           name="section_images[{{ $s }}][{{ $f }}]" x-model="url" @input="broken = false"
                           :disabled="reset || !!upload"
                           placeholder="{{ $slot['fallback'] ? 'https://… (default: ' . basename($slot['fallback']) . ')' : 'https://… (optional)' }}"
                           class="w-full px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-800 text-white text-[11px] disabled:opacity-40">

                    <div class="flex items-center gap-2">
                        <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-[10px] font-semibold text-white cursor-pointer shrink-0">
                            <i data-lucide="upload" class="w-3.5 h-3.5"></i> Upload
                            <input x-ref="file" type="file" name="section_image_files[{{ $s }}][{{ $f }}]"
                                   accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" @change="pick($event)">
                        </label>
                        <span class="text-[10px] text-slate-400 truncate min-w-0" x-show="uploadName" x-text="uploadName"></span>
                        <button type="button" x-show="uploadName" @click="clearUpload()" class="text-[10px] text-slate-400 hover:text-white shrink-0">Remove</button>
                    </div>

                    <label class="mt-auto pt-1 flex items-center gap-1.5 text-[10px] text-slate-400" x-show="url || upload || reset">
                        <input type="checkbox" name="section_images_reset[{{ $s }}][{{ $f }}]" value="1" x-model="reset" @change="if (reset) clearUpload()">
                        {{ $slot['fallback'] ? 'Use theme default image' : 'Remove image' }}
                    </label>

                    @if($errorKey)
                        <p class="text-[10px] text-red-400">{{ $errorKey }}</p>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
