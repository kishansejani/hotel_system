<div x-data x-cloak x-show="$store.toast.visible" x-transition.opacity
     class="fixed inset-x-0 top-4 z-[100] flex justify-center px-4 pointer-events-none">
    <div class="pointer-events-auto max-w-sm rounded-2xl px-4 py-3 text-sm font-medium shadow-lg"
         :class="$store.toast.type === 'error' ? 'bg-red-600 text-white' : 'bg-stone-900 text-white'"
         x-text="$store.toast.msg"></div>
</div>
@if (session('success') || session('error') || $errors->any())
    <script>
        document.addEventListener('alpine:init', () => {
            setTimeout(() => Alpine.store('toast').show(@js(session('error') ?? $errors->first() ?: session('success')), @js(session('error') || $errors->any() ? 'error' : 'success')), 50);
        });
    </script>
@endif
