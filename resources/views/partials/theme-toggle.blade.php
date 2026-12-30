<button type="button" class="btn-icone btn-tema" @click="$store.theme.toggle()" :aria-label="$store.theme.label()" :title="$store.theme.label()">
    <span x-show="$store.theme.value !== 'dark'"><x-icon name="moon" /></span>
    <span x-show="$store.theme.value === 'dark'" x-cloak><x-icon name="sun" /></span>
</button>
