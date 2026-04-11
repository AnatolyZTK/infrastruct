<script lang="ts">
	import { useRegisterSW } from 'virtual:pwa-register/svelte';
	import favicon from '$lib/assets/favicon.svg';

	let { children } = $props();

	const { needRefresh, updateServiceWorker } = useRegisterSW({
		immediate: true
	});
</script>

<svelte:head>
	<link rel="icon" href={favicon} type="image/svg+xml" />
	<link rel="apple-touch-icon" href="/icons/pwa-192.png" sizes="192x192" />
</svelte:head>

{#if $needRefresh}
	<div class="pwa-toasts" aria-live="polite">
		<div class="toast action">
			<span>Доступна новая версия</span>
			<button type="button" onclick={() => updateServiceWorker(true)}>Обновить</button>
		</div>
	</div>
{/if}

<main>{@render children()}</main>

<style>
	.pwa-toasts {
		position: fixed;
		bottom: max(12px, env(safe-area-inset-bottom));
		left: 50%;
		transform: translateX(-50%);
		z-index: 9999;
		display: flex;
		flex-direction: column;
		gap: 8px;
		max-width: min(420px, calc(100vw - 24px));
		pointer-events: none;
	}
	.toast {
		margin: 0;
		padding: 10px 14px;
		border-radius: 10px;
		font-size: 0.875rem;
		box-shadow: 0 4px 20px rgba(0, 0, 0, 0.35);
		pointer-events: auto;
	}
	.toast.action {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 12px;
		background: #1a2e24;
		border: 1px solid #2a5c45;
		color: #e6fff1;
	}
	.toast.action button {
		background: #1f8f4f;
		border: none;
		color: #fff;
		padding: 6px 12px;
		border-radius: 6px;
		cursor: pointer;
		font-weight: 600;
		flex-shrink: 0;
	}
	:global(body) {
		margin: 0;
		font-family: 'Inter', system-ui, -apple-system, sans-serif;
		background: #0f1f1a;
		color: #dfe9e4;
	}
	main {
		min-height: 100vh;
		min-height: 100dvh;
	}
</style>
