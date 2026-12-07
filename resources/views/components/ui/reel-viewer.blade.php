{{-- Full-screen reel player in the style of YouTube Shorts. Open with $dispatch('open-reel', url).
     Plays the chosen reel, then the same owner's, then others. A native dialog gives focus trapping and Escape. --}}
@php
    $round = 'flex size-12 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur transition-[background-color,transform] duration-150 hover:bg-white/25 active:scale-95 disabled:opacity-30 max-sm:bg-black/50';
@endphp
<dialog x-data="reelViewer(@js(url('enquiry-store')))" @open-reel.window="load($event.detail)" @close="reset()" @message.window="hear($event)"
        @keydown="key($event)" @wheel.prevent="wheel($event)" aria-label="Reels"
        class="m-0 h-[100dvh] max-h-none w-screen max-w-none overflow-hidden bg-black p-0 text-white backdrop:bg-black">
    <template x-if="current">
        <div class="flex h-full items-center justify-center gap-4 sm:py-4">
            <button type="button" class="{{ $round }} absolute end-3 top-[calc(env(safe-area-inset-top)+1.75rem)] z-30 sm:end-4 sm:top-4" @click="$root.close()" aria-label="Close"><x-ui.icon name="close" class="size-6" /></button>

            {{-- The video frame --}}
            <div class="relative h-full w-full overflow-hidden bg-ink-950 sm:aspect-[9/16] sm:w-auto sm:rounded-2xl">
                <template x-for="reel in [current]" :key="reel.id">
                    <div class="absolute inset-0 flex items-center">
                        <template x-if="reel.embed">
                            <iframe :src="source(reel)" @load="listen($el)" x-init="frame = $el" :title="'Video from ' + reel.name" allow="autoplay; encrypted-media; picture-in-picture" class="size-full"></iframe>
                        </template>
                        <template x-if="! reel.embed && reel.image">
                            <img :src="reel.image" alt="" class="size-full object-contain">
                        </template>
                    </div>
                </template>

                {{-- The thumbnail covers the player until it is really playing, so there is never a black screen. --}}
                <img x-show="isYoutube && ! started && ! stuck" :src="current.image" alt="" class="pointer-events-none absolute inset-0 size-full object-cover">

                {{-- Catches taps and swipes, which an iframe would otherwise swallow. Instagram keeps its own controls. --}}
                <div x-show="isYoutube || ! current.embed" class="absolute inset-0 z-10 touch-none" :class="stuck && 'pointer-events-none'" @click="toggle()"
                     @touchstart.passive="touchY = $event.touches[0].clientY" @touchend="swipe($event)">
                    <span x-show="isYoutube && started && paused" class="absolute inset-0 m-auto flex size-20 items-center justify-center rounded-full bg-black/55"><x-ui.icon name="play" class="size-9" /></span>
                </div>

                <button type="button" x-show="isYoutube && muted && started && ! asking && ! sent" @click="toggleSound()" class="absolute start-3 top-[calc(env(safe-area-inset-top)+1.75rem)] z-20 flex min-h-11 items-center gap-2 rounded-full bg-black/60 px-4 text-sm font-semibold backdrop-blur"><x-ui.icon name="volume-off" class="size-5" />Tap for sound</button>
                <p x-show="! swiped && ! asking && ! sent && items.length > 1" class="pointer-events-none absolute inset-x-0 bottom-40 z-20 text-center text-xs font-medium text-white drop-shadow sm:hidden" aria-hidden="true">Swipe up for the next reel</p>

                {{-- Where we are in this advertiser's reels --}}
                <div x-show="index < ownCount && ownCount > 1" class="absolute inset-x-3 top-[calc(env(safe-area-inset-top)+0.75rem)] z-20 flex gap-1" aria-hidden="true">
                    <template x-for="n in ownCount" :key="n"><span class="h-1 flex-1 rounded-full" :class="n - 1 <= index ? 'bg-white' : 'bg-white/35'"></span></template>
                </div>

                <div class="pointer-events-none absolute inset-x-0 bottom-0 z-20 bg-gradient-to-t from-black/90 via-black/55 to-transparent p-4 pb-[calc(env(safe-area-inset-bottom)+1rem)] pe-20 pt-16 sm:pe-4">
                    <a :href="current.url" class="pointer-events-auto flex items-center gap-2.5">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white font-display font-bold text-ink-900" aria-hidden="true" x-text="current.name.charAt(0)"></span>
                        <span class="min-w-0 truncate font-semibold" x-text="current.name"></span>
                    </a>
                    <p class="mt-2 line-clamp-3 break-words text-sm text-white/90" x-text="current.body"></p>
                    <p class="mt-1 text-xs text-white/70" aria-live="polite" x-text="position"></p>
                </div>

                {{-- Enquiry sheet --}}
                <div x-show="asking || sent" x-transition:enter="transition duration-200 ease-out-strong" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0" @wheel.stop
                     class="absolute inset-x-0 bottom-0 z-30 max-h-full overflow-y-auto rounded-t-2xl bg-white p-4 text-ink-900">
                    <div class="flex items-center justify-between gap-3">
                        <p class="min-w-0 truncate font-display text-display-sm">Enquire with <span x-text="current.name"></span></p>
                        <button type="button" class="btn btn-ghost !px-2.5" @click="asking = false; sent = false" aria-label="Close enquiry form"><x-ui.icon name="close" /></button>
                    </div>
                    <p x-show="sent" role="status" class="mt-3 text-sm font-medium text-verified">Your enquiry has been sent.</p>
                    <form x-show="! sent" x-ref="form" @submit.prevent="send()" class="mt-3 space-y-2">
                        @csrf
                        <input type="hidden" name="type" value="ad"><input type="hidden" name="id" :value="current.adId">
                        <p role="alert" x-show="error" class="field-message" x-text="error"></p>
                        <input name="name" required autocomplete="name" placeholder="Your name" aria-label="Your name" class="field !text-base sm:!text-sm">
                        <input name="email" type="email" required autocomplete="email" placeholder="Email" aria-label="Email" class="field !text-base sm:!text-sm">
                        <input name="phone" type="tel" autocomplete="tel" placeholder="Phone (optional)" aria-label="Phone" class="field !text-base sm:!text-sm">
                        <textarea name="message" required rows="2" placeholder="Message" aria-label="Message" class="field !text-base sm:!text-sm"></textarea>
                        <button type="submit" class="btn btn-primary w-full" :disabled="busy" x-text="busy ? 'Sending...' : 'Send enquiry'"></button>
                    </form>
                </div>
            </div>

            {{-- Action rail: over the video on phones, beside it on larger screens --}}
            <div x-show="! asking && ! sent" class="absolute bottom-[calc(env(safe-area-inset-bottom)+1rem)] end-3 z-20 flex flex-col items-center gap-3 text-xs [text-shadow:0_1px_4px_rgb(0_0_0/0.9)] sm:static sm:self-end sm:pb-2">
                <div class="flex flex-col items-center gap-1"><button type="button" class="{{ $round }}" @click="asking = true" aria-label="Enquire"><x-ui.icon name="mail" class="size-6" /></button><span aria-hidden="true">Enquire</span></div>
                <div class="flex flex-col items-center gap-1"><a :href="current.url" class="{{ $round }}" aria-label="View listing"><x-ui.icon name="store" class="size-6" /></a><span aria-hidden="true">Listing</span></div>
                <div class="flex flex-col items-center gap-1"><button type="button" class="{{ $round }}" @click="share()" aria-label="Share"><x-ui.icon name="send" class="size-6" /></button><span x-text="copied ? 'Copied' : 'Share'">Share</span></div>
                <div x-show="index < items.length - 1" class="flex flex-col items-center gap-1 md:hidden"><button type="button" class="{{ $round }}" @click="go(1)" aria-label="Next reel"><x-ui.icon name="chevron-down" class="size-6" /></button><span aria-hidden="true">Next</span></div>
                <div x-show="isYoutube" class="flex flex-col items-center gap-1"><button type="button" class="{{ $round }}" @click="toggleSound()" :aria-label="muted ? 'Turn sound on' : 'Mute'"><span x-show="! muted"><x-ui.icon name="volume" class="size-6" /></span><span x-show="muted"><x-ui.icon name="volume-off" class="size-6" /></span></button><span x-text="muted ? 'Muted' : 'Sound'">Sound</span></div>
            </div>

            {{-- Up and down --}}
            <div class="absolute end-6 top-1/2 hidden -translate-y-1/2 flex-col gap-4 md:flex">
                <button type="button" class="{{ $round }}" @click="go(-1)" :disabled="index === 0" aria-label="Previous reel"><x-ui.icon name="chevron-down" class="size-6 rotate-180" /></button>
                <button type="button" class="{{ $round }}" @click="go(1)" :disabled="index === items.length - 1" aria-label="Next reel"><x-ui.icon name="chevron-down" class="size-6" /></button>
            </div>
        </div>
    </template>
</dialog>
